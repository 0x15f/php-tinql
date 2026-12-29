<?php

declare(strict_types=1);

namespace TinQL;

use TinQL\Ast\{Kind, Node};
use TinQL\Internal\{LiteralPredicate, NativePlan};

/**
 * A compact, ordered collection for workloads where few rules match each document.
 * Like PreparedQuery, native serialization is for trusted application caches only.
 */
final class PreparedQuerySet
{
    /** @var list<string> */
    private array $plans = [];
    /** @var array<string|int, list<int>> */
    private array $postings = [];
    /** @var array<int, true> */
    private array $always = [];
    private bool $compressed;

    /** @param iterable<Query> $queries Input order defines zero-based rule IDs. */
    public function __construct(iterable $queries, private readonly TokenizerOptions $options = new TokenizerOptions())
    {
        $this->compressed = function_exists('gzdeflate') && function_exists('gzinflate');
        foreach ($queries as $query) {
            if (!$query instanceof Query) {
                throw new \InvalidArgumentException('Expected an iterable of TinQL queries.');
            }
            $id = count($this->plans);
            $plan = serialize($query->prepare($options));
            if ($this->compressed) {
                $plan = gzdeflate($plan, 1);
                if ($plan === false) {
                    throw new \RuntimeException('Failed to compress a prepared query.');
                }
            }
            $this->plans[] = $plan;
            // Index the analyzer's terms, including stemming and case folding.
            $terms = $this->anchors($query->compile($options));
            if ($terms === []) {
                $this->always[$id] = true;
            }
            foreach ($terms as $term => $_) {
                $this->postings[$term][] = $id;
            }
        }
    }

    /**
     * Candidates may include false positives. Use matches() or spans() on the
     * yielded plan with this same document to decide whether it matches.
     *
     * @return \Generator<int, PreparedQuery>
     */
    public function candidates(Document $document): \Generator
    {
        if ($document->options->cacheKey() !== $this->options->cacheKey()) {
            throw new \InvalidArgumentException('Prepared queries and document must use the same tokenizer options.');
        }
        if ($this->compressed && !function_exists('gzinflate')) {
            throw new \RuntimeException('This prepared query set needs zlib. Rebuild it on the current runtime.');
        }
        $ids = $this->always;
        foreach ($document->dictionary() as $term => $_) {
            foreach ($this->postings[$term] ?? [] as $id) {
                $ids[$id] = true;
            }
        }
        ksort($ids, SORT_NUMERIC);
        foreach ($ids as $id => $_) {
            $bytes = $this->plans[$id];
            yield $id => $this->restore($bytes);
        }
    }

    private function restore(string $bytes): PreparedQuery
    {
        $raw = $this->compressed ? gzinflate($bytes) : $bytes;
        $plan = $raw === false ? null : unserialize($raw, ['allowed_classes' => [
            PreparedQuery::class, TokenizerOptions::class, Node::class, Kind::class,
            LiteralPredicate::class, NativePlan::class,
        ]]);
        if (!$plan instanceof PreparedQuery) {
            throw new \UnexpectedValueException('Invalid cached prepared query.');
        }
        return $plan;
    }

    /**
     * At least one returned term must occur for a match. An empty set means
     * we cannot establish a necessary condition, so never prune on it.
     *
     * @return array<string|int, true>
     */
    private function anchors(Node $node): array
    {
        if ($node->kind === Kind::Term) {
            return [$node->data['text'] => true];
        }
        if (in_array($node->kind, [Kind::Boost, Kind::Position, Kind::Within], true)) {
            return $this->anchors($node->children[0]);
        }
        $op = $node->kind === Kind::Binary ? $node->data['operator'] : null;
        if ($node->kind === Kind::Alternatives || $op === 'OR') {
            $terms = [];
            foreach ($node->children as $child) {
                $branch = $this->anchors($child);
                if ($branch === []) {
                    return [];
                }
                $terms += $branch;
            }
            return $terms;
        }
        if ($op === 'AND NOT' || ($op !== null && str_starts_with($op, 'NOT '))) {
            return $this->anchors($node->children[0]);
        }
        if ($node->kind !== Kind::Phrase && !in_array($op, ['AND', 'NEAR', 'THEN'], true)) {
            return [];
        }
        // Any required child suffices. Prefer short posting lists so common
        // words in a family of phrases don't select the entire family.
        $best = [];
        $cost = PHP_INT_MAX;
        foreach ($node->children as $child) {
            $branch = $this->anchors($child);
            if ($branch === []) {
                continue;
            }
            $size = 0;
            foreach ($branch as $term => $_) {
                $size += 1 + count($this->postings[$term] ?? []);
            }
            if ($size < $cost) {
                $best = $branch;
                $cost = $size;
            }
        }
        return $best;
    }
}
