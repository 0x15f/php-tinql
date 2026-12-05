<?php

declare(strict_types=1);

namespace TinQL;

use InvalidArgumentException;

use function array_map;
use function implode;
use function preg_split;
use function trim;

/** Converts search text to TinQL without a framework dependency. */
class TinQueryCompiler
{
    public function __construct(
        private readonly TinQueryMode $defaultMode = TinQueryMode::Terms,
    ) {
    }

    /**
     * Compile a raw string. The mode may be given explicitly (as a
     * {@see TinQueryMode} or its string value); when null the configured
     * default mode is used.
     */
    public function compileString(string $query, TinQueryMode|string|null $mode = null): string
    {
        if (!mb_check_encoding($query, 'UTF-8')) {
            throw new InvalidArgumentException('Search text must be valid UTF-8.');
        }
        if (strlen($query) > 65536) {
            throw new \TinQL\Exception\LimitException('Search text exceeds query construction limits.');
        }
        $expression = match ($this->resolveMode($mode)) {
            TinQueryMode::Raw => $query,
            TinQueryMode::Phrase => $this->compilePhrase($query),
            TinQueryMode::Terms => $this->compileTerms($query),
        };
        TinQL::parse($expression);
        return $expression;
    }

    public function defaultMode(): TinQueryMode
    {
        return $this->defaultMode;
    }

    protected function resolveMode(TinQueryMode|string|null $mode): TinQueryMode
    {
        if ($mode === null) {
            return $this->defaultMode;
        }

        if ($mode instanceof TinQueryMode) {
            return $mode;
        }

        if (($resolved = TinQueryMode::tryFrom($mode)) !== null) {
            return $resolved;
        }

        throw new InvalidArgumentException(
            'The tin query mode must be a TinQueryMode or one of: terms, phrase, raw.'
        );
    }

    protected function compileTerms(string $query): string
    {
        $tokens = preg_split('/\s+/u', trim($query), -1, PREG_SPLIT_NO_EMPTY) ?: [];

        if ($tokens === []) {
            // An empty search matches every document in the index.
            return '*';
        }

        return implode(' ', array_map(
            static fn (string $token): string => \TinQL\Internal\TermEscaper::term($token),
            $tokens,
        ));
    }

    protected function compilePhrase(string $query): string
    {
        $trimmed = (string) preg_replace('/^\s+|\s+$/u', '', $query);

        if ($trimmed === '') {
            return '*';
        }

        return \TinQL\Internal\TermEscaper::phrase($trimmed);
    }
}
