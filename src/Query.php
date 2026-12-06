<?php

declare(strict_types=1);

namespace TinQL;

use TinQL\Ast\{Node, Kind};
use TinQL\Internal\{Analyzer, Compiler, BooleanEvaluator, Evaluator};

final class Query implements \Stringable, \JsonSerializable
{
    /** @var array<string, Node> */
    private array $compiled = [];
    /** @var array<string, PreparedQuery> */
    private array $prepared = [];
    private ?string $printed = null;
    private bool $sourceVerified = false;
    public function __construct(
        private readonly Node $root,
        private readonly ParserOptions $parserOptions = new ParserOptions(),
        private readonly ?string $source = null,
    ) {
    }
    public function ast(): Node
    {
        return $this->root;
    }
    public function toString(): string
    {
        return $this->printed ??= $this->root->toString();
    }
    private function serializedQuery(): string
    {
        $canonical = $this->toString();
        if (strlen($canonical) <= $this->parserOptions->maxQueryBytes || $this->source === null) {
            return $canonical;
        }
        if (!$this->sourceVerified) {
            $original = TinQL::parse($this->source, $this->parserOptions);
            if (!$this->root->equals($original->ast())) {
                throw new \InvalidArgumentException('Original source differs from the query AST.');
            }
            $this->sourceVerified = true;
        }
        return $this->source;
    }
    public function __toString(): string
    {
        return $this->toString();
    }
    public function matches(Document|string $document, ?EvaluationOptions $options = null): bool
    {
        $document = is_string($document) ? Document::analyze($document) : $document;
        if ($options !== null || $document->searchStream === null) {
            $compiled = $this->compile($document->options);
            return $document->tokens !== [] && (new BooleanEvaluator($document, $options ?? new EvaluationOptions()))->matches($compiled);
        }
        return $this->prepare($document->options)->matches($document, $options);
    }
    /** @return list<Span> */
    public function spans(Document|string $document, ?EvaluationOptions $options = null): array
    {
        $document = is_string($document) ? Document::analyze($document) : $document;
        if ($options !== null || $document->searchStream === null) {
            $compiled = $this->compile($document->options);
            return $document->tokens === [] ? [] : (new Evaluator($document, $options ?? new EvaluationOptions()))->evaluate($compiled, spanContext: true)->spans;
        }
        return $this->prepare($document->options)->spans($document, $options);
    }
    public function prepare(TokenizerOptions $options = new TokenizerOptions()): PreparedQuery
    {
        $key = $options->cacheKey();
        if (!isset($this->prepared[$key])) {
            if (count($this->prepared) >= 16) {
                array_shift($this->prepared);
            }
            $this->prepared[$key] = new PreparedQuery($this->compile($options), $options);
        }
        return $this->prepared[$key];
    }
    public function compile(TokenizerOptions $options = new TokenizerOptions()): Node
    {
        $key = $options->cacheKey();
        if (!isset($this->compiled[$key])) {
            if (count($this->compiled) >= 16) {
                array_shift($this->compiled);
            }
            $this->compiled[$key] = (new Compiler(new Analyzer($options)))->compile($this->root);
        }
        return $this->compiled[$key];
    }
    /** Literal weights without a document; dictionary-expanded weights with one. */
    public function weights(Document|TokenizerOptions $analysis = new TokenizerOptions(), EvaluationOptions $limits = new EvaluationOptions()): array
    {
        $document = $analysis instanceof Document ? $analysis : null;
        $root = $this->compile($document === null ? $analysis : $document->options);
        $weights = [];
        $budget = new \TinQL\Internal\Budget($limits->maxOperations);
        $add = static function (string $term, float $weight) use (&$weights, $limits): void {
            $sum = ($weights[$term] ?? 0.0) + $weight;
            if (!is_finite($sum)) {
                throw new \TinQL\Exception\LimitException('Combined term weight exceeds the float range.');
            }
            $weights[$term] = $sum;
            if (count($weights) > $limits->maxSpans) {
                throw new \TinQL\Exception\LimitException('Weight expansion limit exceeded.');
            }
        };
        $walk = function (Node $node, float $weight) use (&$walk, $budget, $document, $add): void {
            $budget->charge();
            if ($node->kind === Kind::Boost) {
                $weight *= $node->data['factor'];
                if (!is_finite($weight)) {
                    throw new \TinQL\Exception\LimitException('Combined boost exceeds the float range.');
                }
            }
            if ($node->kind === Kind::Term) {
                $add($node->data['text'], $weight);
            } elseif ($document !== null && in_array($node->kind, [Kind::Regex, Kind::Fuzzy, Kind::Range], true)) {
                $d = $node->data;
                foreach ($document->dictionary() as $term => $tokens) {
                    $budget->charge();
                    $term = (string) $term;
                    $matches = match ($node->kind) {
                        Kind::Regex => \TinQL\Internal\Regex::matches($d['pattern'], $term, $budget),
                        Kind::Fuzzy => \TinQL\Internal\Fuzzy::matches($d['text'], $term, $d['prefix'], $d['distance'], $budget),
                        Kind::Range => ($d['lower'] === null || strcmp($term, $d['lower']) >= 0) && ($d['upper'] === null || strcmp($term, $d['upper']) <= 0),
                    };
                    if ($matches) {
                        $add($term, $weight);
                    }
                }
            }
            foreach ($node->children as $index => $child) {
                if ($index === 1 && $node->kind === Kind::Binary && ($node->data['operator'] === 'AND NOT' || str_starts_with($node->data['operator'], 'NOT '))) {
                    continue;
                }
                $walk($child, $weight);
            }
        };
        $walk($root, 1.0);
        ksort($weights, SORT_STRING);
        return $weights;
    }
    public function jsonSerialize(): array
    {
        return ['version' => 1, 'query' => $this->serializedQuery(), 'implicitOperator' => $this->parserOptions->implicitOperator, 'ast' => $this->root];
    }
    public function __serialize(): array
    {
        $encoded = $this->serializedQuery();
        $key = $encoded === $this->toString() ? 'query' : 'source';
        return [$key => $encoded, 'options' => get_object_vars($this->parserOptions)];
    }
    public function __unserialize(array $data): void
    {
        $encoded = $data['query'] ?? $data['source'] ?? null;
        if (!is_string($encoded) || (isset($data['query']) && isset($data['source'])) || (isset($data['source']) && !isset($data['options']))) {
            throw new \InvalidArgumentException('Invalid serialized query.');
        }
        $options = $data['options'] ?? [];
        if (!is_array($options) || array_diff(array_keys($options), ['implicitOperator', 'maxQueryBytes', 'maxDepth', 'maxNodes']) !== []) {
            throw new \InvalidArgumentException('Invalid serialized parser options.');
        }
        $this->parserOptions = new ParserOptions(...$options);
        $this->source = $encoded;
        $this->root = TinQL::parse($this->source, $this->parserOptions)->ast();
        $this->compiled = [];
        $this->prepared = [];
        $this->printed = null;
        $this->sourceVerified = false;
    }
}
