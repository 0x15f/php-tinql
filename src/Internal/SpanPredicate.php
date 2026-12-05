<?php

declare(strict_types=1);

namespace TinQL\Internal;

use TinQL\Ast\Kind;
use TinQL\Ast\Node;
use TinQL\Document;

/** Membership shortcuts whose interval predicates preserve minimal-span semantics. */
final class SpanPredicate
{
    public static function matches(Node $node, Document $document, Budget $budget, int $width = PHP_INT_MAX): ?bool
    {
        if ($node->kind === Kind::Boost) {
            return self::matches($node->children[0], $document, $budget, $width);
        }
        if ($node->kind === Kind::Within) {
            return self::matches($node->children[0], $document, $budget, min($width, $node->data['width']));
        }
        if ($node->kind === Kind::Term) {
            return $width >= 1 && $document->occurrences($node->data['text']) !== [];
        }
        if ($node->kind === Kind::Binary && in_array($node->data['operator'], ['THEN', 'NEAR'], true)
            && $node->children[0]->kind === Kind::Term && $node->children[1]->kind === Kind::Term) {
            $left = $document->occurrences($node->children[0]->data['text']);
            $right = $document->occurrences($node->children[1]->data['text']);
            $gap = min($node->data['distance'], $width - 2);
            if ($gap < 0) {
                return false;
            }
            return self::ordered($left, $right, $gap, $budget)
                || ($node->data['operator'] === 'NEAR' && self::ordered($right, $left, $gap, $budget));
        }
        if ($node->kind === Kind::Phrase) {
            $lists = [];
            foreach ($node->children as $child) {
                // Explicit gaps are tested after minimalization in TIN, so use the full evaluator.
                if ($child->kind !== Kind::Term) {
                    return null;
                }
                $tokens = $document->occurrences($child->data['text']);
                if (!$tokens) {
                    return false;
                }
                $lists[] = $tokens;
            }
            if (!$lists) {
                return false;
            }
            $limit = min($width, count($lists) + $node->data['slop']);
            $indices = array_fill(0, count($lists), 0);
            foreach ($lists[0] as $first) {
                $position = $first->position;
                for ($stage = 1; $stage < count($lists); ++$stage) {
                    while (isset($lists[$stage][$indices[$stage]]) && $lists[$stage][$indices[$stage]]->position <= $position) {
                        $budget->charge();
                        ++$indices[$stage];
                    }
                    if (!isset($lists[$stage][$indices[$stage]])) {
                        return false;
                    }
                    $budget->charge();
                    $position = $lists[$stage][$indices[$stage]]->position;
                }
                if ($position - $first->position + 1 <= $limit) {
                    return true;
                }
            }
            return false;
        }
        return null;
    }

    private static function ordered(array $left, array $right, int $gap, Budget $budget): bool
    {
        $index = 0;
        foreach ($left as $token) {
            while (isset($right[$index]) && $right[$index]->position <= $token->position) {
                $budget->charge();
                ++$index;
            }
            if (!isset($right[$index])) {
                return false;
            }
            $budget->charge();
            if ($right[$index]->position - $token->position - 1 <= $gap) {
                return true;
            }
        }
        return false;
    }
}
