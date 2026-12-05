<?php

declare(strict_types=1);

namespace TinQL;
use TinQL\Ast\{Node, Kind};
use TinQL\Internal\{Analyzer, Compiler, Evaluator};
final class Query implements \Stringable, \JsonSerializable
{
    /** @var array<string, Node> */
    private array $compiled = [];
    public function __construct(private readonly Node $root) {}
    public function ast(): Node { return $this->root; }
    public function toString(): string { return $this->root->toString(); }
    public function __toString(): string { return $this->toString(); }
    public function matches(Document|string $document, EvaluationOptions $options = new EvaluationOptions()): bool
    {
        $document = is_string($document) ? Document::analyze($document) : $document;
        return (new Evaluator($document, $options))->evaluate($this->compile($document->options))->matched;
    }
    /** @return list<Span> */
    public function spans(Document|string $document, EvaluationOptions $options = new EvaluationOptions()): array
    {
        $document = is_string($document) ? Document::analyze($document) : $document;
        return (new Evaluator($document, $options))->evaluate($this->compile($document->options))->spans;
    }
    public function compile(TokenizerOptions $options = new TokenizerOptions()): Node
    {
        $key = json_encode($options, JSON_THROW_ON_ERROR);
        if (!isset($this->compiled[$key])) {
            if (count($this->compiled) >= 16) { array_shift($this->compiled); }
            $this->compiled[$key] = (new Compiler(new Analyzer($options)))->compile($this->root);
        }
        return $this->compiled[$key];
    }
    /** Per normalized term; negative/filtering branches contribute no weight. @return array<string, float> */
    public function weights(TokenizerOptions $options = new TokenizerOptions()): array
    {
        $weights = []; $analyzer = new Analyzer($options);
        $walk = function (Node $n, float $weight) use (&$walk, &$weights, $analyzer): void {
            if ($n->kind === Kind::Boost) { $weight *= $n->data['factor']; }
            if (in_array($n->kind, [Kind::Term, Kind::Literal, Kind::Fuzzy], true)) {
                foreach ($analyzer->analyze($n->data['text'])['tokens'] as $token) { $weights[$token->term] = ($weights[$token->term] ?? 0.0) + $weight; }
            }
            foreach ($n->children as $i => $child) {
                if ($i === 1 && $n->kind === Kind::Binary && ($n->data['operator'] === 'AND NOT' || str_starts_with($n->data['operator'], 'NOT '))) { continue; }
                $walk($child, $weight);
            }
        };
        $walk($this->root, 1.0); ksort($weights); return $weights;
    }
    public function jsonSerialize(): array { return ['version' => 1, 'query' => $this->toString(), 'ast' => $this->root]; }
    public function __serialize(): array { return ['query' => $this->toString()]; }
    public function __unserialize(array $data): void
    {
        if (!isset($data['query']) || !is_string($data['query'])) { throw new \InvalidArgumentException('Invalid serialized query.'); }
        $this->root = TinQL::parse($data['query'])->ast(); $this->compiled = [];
    }
}
