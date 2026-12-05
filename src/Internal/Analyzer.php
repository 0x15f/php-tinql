<?php

declare(strict_types=1);

namespace TinQL\Internal;

use TinQL\{Token, TokenizerOptions};
use TinQL\Internal\Regex\Unicode;

/** Unicode default boundaries, without ICU's language dictionaries. */
final class Analyzer
{
    private ?object $stemmer;
    private static ?\IntlRuleBasedBreakIterator $prototype = null;
    public function __construct(public readonly TokenizerOptions $options = new TokenizerOptions())
    {
        $this->stemmer = $options->stemmer === null ? null : Stemmer::create($options->stemmer);
    }
    public function normalize(string $term): string
    {
        if ($this->options->caseFold) {
            $term = Unicode::lower($term);
        }
        $term = $this->stemmer?->stemWord($term) ?? $term;
        if ($this->options->accentFold) {
            $term = Unicode::foldAccents($term);
        }
        return $term;
    }
    /** @return array{tokens: list<Token>, positions: int, altered: bool} */
    public function analyze(string $text, bool $applyLongTokenPolicy = true): array
    {
        if (!mb_check_encoding($text, 'UTF-8')) {
            throw new \InvalidArgumentException('Document must be UTF-8.');
        }
        if ($this->options->tokenizer === 'whitespace') {
            preg_match_all('/\S+|\s+/u', $text, $parts, PREG_OFFSET_CAPTURE);
            $ends = [0];
            foreach ($parts[0] as [$part, $byte]) {
                $ends[] = $byte + strlen($part);
            }
            $iterator = $ends;
        } else {
            $iterator = $this->iterator();
            $iterator->setText($text);
        }
        $tokens = [];
        $position = 0;
        $charOffset = 0;
        $start = 0;
        $altered = false;
        // Per-analysis only: bound retained source and normalized strings even for
        // adversarial documents with many distinct or oversized tokens.
        $pieces = [];
        foreach ($iterator as $end) {
            if ($end === 0) {
                continue;
            }
            $piece = substr($text, $start, $end - $start);
            if (isset($pieces[$piece])) {
                [$length, $term] = $pieces[$piece];
            } else {
                $length = mb_strlen($piece, 'UTF-8');
                $term = null;
                if (!preg_match('/^\s/u', $piece)) {
                    [$isWord, $isEmoji, $isSymbol] = Unicode::classify($piece);
                    if ($isWord || ($isEmoji && $this->options->graphemes === 'emoji') || ($isSymbol && $this->options->graphemes === 'retain') || $this->options->tokenizer === 'whitespace') {
                        $term = $this->normalize($piece);
                    }
                }
                if (count($pieces) < 256 && strlen($piece) <= 1024 && ($term === null || strlen($term) <= 1024)) {
                    $pieces[$piece] = [$length, $term];
                }
            }
            if ($term !== null) {
                $tooLong = $applyLongTokenPolicy && strlen($term) > $this->options->maxTokenBytes;
                if ($tooLong) {
                    $altered = true;
                    if ($this->options->longTokenPolicy === 'discard') {
                        if ($this->options->preservePositionGaps) {
                            ++$position;
                        }
                    } else {
                        $chunks = $this->chunks($term);
                        if (!$chunks && $this->options->preservePositionGaps) {
                            ++$position;
                        }
                        $consumed = 0;
                        foreach ($chunks as $chunk) {
                            // Map normalization back onto original grapheme boundaries.
                            [$loChar, $hiChar, $loByte, $hiByte] = $this->originalOffsets($piece, $consumed, $consumed + strlen($chunk));
                            $tokens[] = new Token($chunk, $position++, $charOffset + $loChar, $charOffset + $hiChar, $start + $loByte, $start + $hiByte);
                            $consumed += strlen($chunk);
                        }
                    }
                } elseif ($term !== '') {
                    $tokens[] = new Token($term, $position++, $charOffset, $charOffset + $length, $start, $end);
                } elseif ($this->options->preservePositionGaps) {
                    ++$position;
                }
            }
            $charOffset += $length;
            $start = $end;
        }
        return ['tokens' => $tokens, 'positions' => $position, 'altered' => $altered];
    }
    /** @return list<string> */
    private function chunks(string $term): array
    {
        $chunks = [];
        $chunk = '';
        $max = $this->options->maxTokenBytes;
        if (!preg_match('/[\x80-\xff]/', $term)) {
            return $this->options->longTokenPolicy === 'truncate' ? [substr($term, 0, $max)] : str_split($term, $max);
        }
        foreach (Graphemes::split($term) as $grapheme) {
            if (strlen($chunk) + strlen($grapheme) <= $max) {
                $chunk .= $grapheme;
                continue;
            }
            if ($this->options->longTokenPolicy === 'truncate') {
                break;
            }
            if ($chunk !== '') {
                $chunks[] = $chunk;
                $chunk = '';
            }
            if (strlen($grapheme) <= $max) {
                $chunk = $grapheme;
                continue;
            }
            // A single oversized grapheme falls back to UTF-8-safe scalar chunks.
            foreach (mb_str_split($grapheme, 1, 'UTF-8') as $char) {
                if (strlen($chunk) + strlen($char) > $max) {
                    $chunks[] = $chunk;
                    $chunk = '';
                }
                $chunk .= $char;
            }
        }
        if ($chunk !== '') {
            $chunks[] = $chunk;
        }
        return $chunks;
    }
    private function originalOffsets(string $piece, int $lo, int $hi): array
    {
        // With stemming, TIN conservatively attributes every chunk to its source word.
        if ($this->stemmer !== null) {
            return [0, mb_strlen($piece, 'UTF-8'), 0, strlen($piece)];
        }
        if (!preg_match('/[\x80-\xff]/', $piece)) {
            return [$lo, $hi, $lo, $hi];
        }
        $segments = Graphemes::split($piece);
        $normalized = 0;
        $charOffset = 0;
        $beginChar = null;
        $beginByte = null;
        $endChar = 0;
        $endByte = 0;
        $byte = 0;
        foreach ($segments as $grapheme) {
            $length = mb_strlen($grapheme, 'UTF-8');
            $next = $normalized + strlen($this->normalize($grapheme));
            if ($beginChar === null && $next > $lo) {
                $beginChar = $charOffset;
                $beginByte = $byte;
            }
            if ($normalized < $hi) {
                $endChar = $charOffset + $length;
                $endByte = $byte + strlen($grapheme);
            }
            $charOffset += $length;
            $normalized = $next;
            $byte += strlen($grapheme);
            if ($normalized >= $hi) {
                break;
            }
        }
        return [$beginChar ?? 0, $endChar, $beginByte ?? 0, $endByte];
    }
    private function iterator(): \IntlRuleBasedBreakIterator
    {
        if (self::$prototype === null) {
            // An independent expression of UAX #29 WB3..WB16 in ICU's rule language.
            // No dictionary tailorings: Han/Hiragana and complex-context scripts break by default.
            $rules = <<<'RULES'
!!chain;
$CR=[\p{Word_Break=CR}];
$LF=[\p{Word_Break=LF}];
$NL=[\p{Word_Break=Newline}];
$E=[\p{Word_Break=Extend}\p{Word_Break=Format}\p{Word_Break=ZWJ}];
$A=[\p{Word_Break=ALetter}\p{Word_Break=Hebrew_Letter}];
$H=[\p{Word_Break=Hebrew_Letter}];
$N=[\p{Word_Break=Numeric}];
$K=[\p{Word_Break=Katakana}];
$X=[\p{Word_Break=ExtendNumLet}];
$ML=[\p{Word_Break=MidLetter}\p{Word_Break=MidNumLet}\p{Word_Break=Single_Quote}];
$MN=[\p{Word_Break=MidNum}\p{Word_Break=MidNumLet}\p{Word_Break=Single_Quote}];
$SQ=[\p{Word_Break=Single_Quote}];
$DQ=[\p{Word_Break=Double_Quote}];
$RI=[\p{Word_Break=Regional_Indicator}];
$P=[\p{Extended_Pictographic}];
$Z=[\p{Word_Break=ZWJ}];
$W=[\p{Word_Break=WSegSpace}];
$CR $LF;
$Z $P;
$W $W;
^$E+;
[^$CR $LF $NL $E] $E*;
$A $E* $A;
$A $E* $ML $E* $A;
$H $E* $SQ;
$H $E* $DQ $E* $H;
$N $E* $N;
$A $E* $N;
$N $E* $A;
$N $E* $MN $E* $N;
$K $E* $K;
[$A $N $K $X] $E* $X;
$X $E* [$A $N $K];
^$RI $E* $RI;
.;
RULES;
            foreach (['CR','LF','Newline','Extend','Format','ZWJ','ALetter','Hebrew_Letter','Numeric','Katakana','ExtendNumLet','MidLetter','MidNumLet','Single_Quote','MidNum','Double_Quote','Regional_Indicator','WSegSpace'] as $property) {
                $rules = str_replace('\p{Word_Break=' . $property . '}', Unicode::icuWordBreak($property), $rules);
            }
            $rules = str_replace('\p{Extended_Pictographic}', Unicode::icuPictographic(), $rules);
            self::$prototype = new \IntlRuleBasedBreakIterator($rules);
        }
        return clone self::$prototype;
    }
}
