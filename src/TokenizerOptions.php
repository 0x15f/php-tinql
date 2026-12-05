<?php

declare(strict_types=1);

namespace TinQL;

final readonly class TokenizerOptions
{
    private string $key;

    public function __construct(
        public bool $caseFold = true,
        public bool $accentFold = true,
        public int $maxTokenBytes = 256,
        public string $longTokenPolicy = 'split',
        public ?string $stemmer = null,
        public bool $preservePositionGaps = true,
        public string $graphemes = 'emoji',
        public string $tokenizer = 'unicode',
    ) {
        if ($maxTokenBytes < 4 || $maxTokenBytes > 2692
            || !in_array($longTokenPolicy, ['split', 'discard', 'truncate'], true)
            || !in_array($graphemes, ['emoji', 'retain', 'discard'], true)
            || !in_array($tokenizer, ['unicode', 'whitespace'], true)) {
            throw new \InvalidArgumentException('Invalid tokenizer options.');
        }
        if ($stemmer !== null && (!$caseFold || !isset(Internal\Stemmer::LANGUAGES[$stemmer]))) {
            throw new \InvalidArgumentException('Stemming requires case folding and a supported two-letter language code.');
        }
        $this->key = implode(':', [(int) $caseFold, (int) $accentFold, $maxTokenBytes, $longTokenPolicy, $stemmer ?? '', (int) $preservePositionGaps, $graphemes, $tokenizer]);
    }

    public function cacheKey(): string
    {
        return $this->key;
    }

    public function withoutStemming(): self
    {
        return $this->stemmer === null ? $this : new self($this->caseFold, $this->accentFold, $this->maxTokenBytes, $this->longTokenPolicy, null, $this->preservePositionGaps, $this->graphemes, $this->tokenizer);
    }
}
