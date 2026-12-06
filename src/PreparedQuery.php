<?php

declare(strict_types=1);

namespace TinQL;

use TinQL\Ast\Node;
use TinQL\Internal\{BooleanEvaluator, Evaluator, NativePlan, LiteralPredicate};

/** A reusable analyzer-specific execution plan. Serialize only into trusted application caches. */
final readonly class PreparedQuery
{
    private ?NativePlan $spanPlan;
    private ?NativePlan $membershipPlan;
    private string $key;
    private ?string $literal;
    private ?LiteralPredicate $dictionary;

    /** @internal Use Query::prepare() to lower syntax nodes into an execution plan. */
    public function __construct(private Node $root, public TokenizerOptions $options)
    {
        $this->literal = $root->kind === \TinQL\Ast\Kind::Term ? $root->data['text'] : null;
        $this->dictionary = $this->literal === null ? LiteralPredicate::compile($root) : null;
        $this->spanPlan = NativePlan::compile($root);
        $this->membershipPlan = $this->spanPlan ?? NativePlan::membership($root);
        $this->key = $options->cacheKey();
    }

    /** Native PCRE for Document::toPcreSubject(), or null when the rule needs the full evaluator. */
    public function toPcre(): ?string
    {
        return $this->membershipPlan?->nativePattern();
    }

    /** Lowest-overhead callable for many rules sharing an already analyzed document. */
    public function matcher(): \Closure
    {
        if ($this->literal !== null) {
            $literal = $this->literal;
            return function (Document $document) use ($literal): bool {
                $document = $this->document($document);
                return $document->occurrences($literal) !== [];
            };
        }
        if ($this->dictionary !== null) {
            return function (Document $document): bool {
                $document = $this->document($document);
                return $document->tokens !== [] && $this->dictionary->matches($document);
            };
        }
        $pattern = $this->membershipPlan?->nativePattern();
        if ($pattern !== null) {
            return function (Document $document) use ($pattern): bool {
                if ($document->searchStream !== null && $document->options->cacheKey() === $this->key && (int) ini_get('pcre.backtrack_limit') >= 100000 && (int) ini_get('pcre.recursion_limit') >= 1000) {
                    $result = preg_match($pattern, $document->searchStream);
                    if ($result === false) {
                        return (new BooleanEvaluator($document, new EvaluationOptions()))->matches($this->root);
                    }
                    return $result === 1;
                }
                return $this->matches($document);
            };
        }
        return $this->matches(...);
    }

    private function document(Document|string $document): Document
    {
        if (is_string($document)) {
            return Document::analyze($document, $this->options);
        }
        if ($document->options !== $this->options && $document->options->cacheKey() !== $this->key) {
            throw new \InvalidArgumentException('Prepared query and document must use the same tokenizer options.');
        }
        return $document;
    }

    public function matches(Document|string $document, ?EvaluationOptions $limits = null): bool
    {
        $document = $this->document($document);
        if ($limits === null && $this->literal !== null) {
            return $document->occurrences($this->literal) !== [];
        }
        if ($document->tokens === []) {
            return false;
        }
        if ($limits === null && $this->dictionary !== null) {
            return $this->dictionary->matches($document);
        }
        if ($limits === null && $this->membershipPlan !== null && $this->membershipPlan->accepts($document)) {
            $matched = $this->membershipPlan->matches($document);
            if ($matched !== null) {
                return $matched;
            }
        }
        return (new BooleanEvaluator($document, $limits ?? new EvaluationOptions()))->matches($this->root);
    }

    /** @return list<Span> */
    public function spans(Document|string $document, ?EvaluationOptions $limits = null): array
    {
        $document = $this->document($document);
        if ($document->tokens === []) {
            return [];
        }
        if ($limits === null && $this->literal !== null) {
            $tokens = $document->occurrences($this->literal);
            if (count($tokens) <= 10000) {
                $spans = [];
                $stream = $this->root->streamIdentity().':';
                foreach ($tokens as $token) {
                    $spans[] = new Span($token->position, $token->position, $token->startOffset, $token->endOffset, $token->startByte, $token->endByte, [$stream.$token->position.':'.$token->position => true]);
                }
                return $spans;
            }
        }
        if ($limits === null && $this->spanPlan !== null && $this->spanPlan->accepts($document)) {
            $spans = $this->spanPlan->spans($document);
            if ($spans !== null) {
                return $spans;
            }
        }
        return (new Evaluator($document, $limits ?? new EvaluationOptions()))->evaluate($this->root, spanContext: true)->spans;
    }
}
