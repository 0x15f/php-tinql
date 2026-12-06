<?php

declare(strict_types=1);

namespace TinQL;

use TinQL\Internal\Analyzer;

final readonly class Document
{
    /** @var array<string, list<Token>> */
    private array $dictionary;
    /** Total token bytes; computed once for bounded execution-plan admission. */
    public int $termBytes;
    /** @internal Dense, bounded token stream used by compiled native plans. */
    public ?string $searchStream;
    /** @internal @var array<int, int> */
    public array $streamStarts;
    /** @internal @var array<int, int> */
    public array $streamEnds;
    /** @param list<Token> $tokens */
    private function __construct(public array $tokens, public int $positionCount, public TokenizerOptions $options)
    {
        $dictionary = [];
        $bytes = 0;
        foreach ($tokens as $token) {
            $dictionary[$token->term][] = $token;
            $bytes += strlen($token->term);
        }
        $this->dictionary = $dictionary;
        $this->termBytes = $bytes;
        $stream = '';
        $starts = $ends = [];
        if (count($tokens) <= 64 && $bytes <= 1024) {
            foreach ($tokens as $i => $token) {
                if ($token->position !== $i || str_contains($token->term, "\0")) {
                    $stream = null;
                    $starts = $ends = [];
                    break;
                }
                // NUL-NUL only starts a header; terms contain no NUL.
                $starts[strlen($stream)] = $i;
                $stream .= "\0\0".chr($i + 1)."\0".$token->term;
                $ends[strlen($stream)] = $i;
            }
        } else {
            $stream = null;
        }
        $this->searchStream = $stream === null ? null : $stream."\0";
        $this->streamStarts = $starts;
        $this->streamEnds = $ends;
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
    /** Opaque, bounded native-PCRE subject; null for documents requiring the full evaluator. */
    public function toPcreSubject(): ?string
    {
        return $this->searchStream;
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
