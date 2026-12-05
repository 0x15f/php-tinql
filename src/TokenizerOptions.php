<?php

declare(strict_types=1);

namespace TinQL;
final readonly class TokenizerOptions
{
    public function __construct(
        public bool $caseFold = true,
        public bool $accentFold = true,
        public int $maxTokenBytes = 256,
        public string $longTokenPolicy = 'split',
        public ?string $stemmer = null,
        public bool $preservePositionGaps = true,
        public bool $emoji = true,
    ) {
        if ($maxTokenBytes < 4 || !in_array($longTokenPolicy, ['split', 'discard', 'truncate', 'error'], true)) { throw new \InvalidArgumentException('Invalid tokenizer options.'); }
        if ($stemmer !== null && !class_exists(\Wamania\Snowball\StemmerFactory::class)) { throw new \InvalidArgumentException('Install wamania/php-stemmer to enable Snowball stemming.'); }
        if ($stemmer !== null) { \Wamania\Snowball\StemmerFactory::create($stemmer); }
    }
}
