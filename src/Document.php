<?php

declare(strict_types=1);

namespace TinQL;

use TinQL\Internal\Analyzer;

final readonly class Document
{
    /** @var array<string, list<Token>> */
    private array $dictionary;
    /** @param list<Token> $tokens */
    private function __construct(public array $tokens, public int $positionCount, public TokenizerOptions $options)
    {
        $dictionary = [];
        foreach ($tokens as $token) {
            $dictionary[$token->term][] = $token;
        }
        $this->dictionary = $dictionary;
    }
    public static function analyze(string $text, TokenizerOptions $options = new TokenizerOptions()): self
    {
        $result = (new Analyzer($options))->analyze($text);
        return new self($result['tokens'], $result['positions'], $options);
    }
    /** Caller-supplied terms must already be normalized using the given options. @param list<Token> $tokens */
    public static function fromTokens(array $tokens, ?int $positionCount = null, TokenizerOptions $options = new TokenizerOptions()): self
    {
        $last = null;
        foreach ($tokens as $token) {
            if (!$token instanceof Token || ($last !== null && ($token->position <= $last->position || $token->startOffset < $last->startOffset || $token->endOffset < $last->endOffset || $token->startByte < $last->startByte || $token->endByte < $last->endByte))) {
                throw new \InvalidArgumentException('Tokens must have strictly increasing positions and nondecreasing original offsets.');
            }
            $last = $token;
        }
        $minimum = $last === null ? 0 : $last->position + 1;
        $positionCount ??= $minimum;
        if ($positionCount < $minimum) {
            throw new \InvalidArgumentException('positionCount cannot exclude a token.');
        }
        return new self(array_values($tokens), $positionCount, $options);
    }
    /** @return array<string, list<Token>> */
    public function dictionary(): array
    {
        return $this->dictionary;
    }
    /** @return list<Token> */
    public function occurrences(string $term): array
    {
        return $this->dictionary[$term] ?? [];
    }
}
