<?php

declare(strict_types=1);

namespace TinQL\Internal;

use TinQL\Ast\Kind;
use TinQL\Ast\Node;
use TinQL\Document;
use TinQL\EvaluationOptions;

/** Avoid materializing spans when only document membership is needed. */
final class BooleanEvaluator
{
    private readonly Budget $budget;
    private ?Evaluator $spans = null;

    public function __construct(private readonly Document $document, private readonly EvaluationOptions $options)
    {
        $this->budget = new Budget($options->maxOperations);
    }

    public function matches(Node $node): bool
    {
        $this->budget->charge();
        $data = $node->data;
        $children = $node->children;
        switch ($node->kind) {
            case Kind::MatchAll:
                return true;
            case Kind::Term:
                return $this->document->occurrences($data['text']) !== [];
            case Kind::Boost:
                return $this->matches($children[0]);
            case Kind::Binary:
                switch ($data['operator']) {
                    case 'AND': return $this->matches($children[0]) && $this->matches($children[1]);
                    case 'OR': return $this->matches($children[0]) || $this->matches($children[1]);
                    case 'AND NOT': return $this->matches($children[0]) && !$this->matches($children[1]);
                }
                break;
            case Kind::Alternatives:
            case Kind::Minimum:
                $needed = $node->kind === Kind::Alternatives ? 1 : match ($data['mode']) {
                    'ALL' => count($children),
                    'PERCENT' => (int) ceil(count($children) * $data['value'] / 100),
                    default => $data['value'],
                };
                if ($needed === 0) {
                    return true;
                }
                $remaining = count($children);
                foreach ($children as $child) {
                    if ($this->matches($child) && --$needed === 0) {
                        return true;
                    }
                    if (--$remaining < $needed) {
                        return false;
                    }
                }
                return false;
            case Kind::Regex:
            case Kind::Fuzzy:
            case Kind::Range:
                foreach ($this->document->dictionary() as $term => $_) {
                    $this->budget->charge();
                    $term = (string) $term;
                    if (match ($node->kind) {
                        Kind::Regex => Regex::matches($data['pattern'], $term, $this->budget),
                        Kind::Fuzzy => Fuzzy::matches($data['text'], $term, $data['prefix'], $data['distance'], $this->budget),
                        Kind::Range => ($data['lower'] === null || strcmp($term, $data['lower']) >= 0) && ($data['upper'] === null || strcmp($term, $data['upper']) <= 0),
                    }) {
                        return true;
                    }
                }
                return false;
        }
        $quick = SpanPredicate::matches($node, $this->document, $this->budget);
        if ($quick !== null) {
            return $quick;
        }
        $this->spans ??= new Evaluator($this->document, $this->options, $this->budget);
        return $this->spans->evaluate($node)->matched;
    }
}
