<?php

declare(strict_types=1);

namespace TinQL\Internal;
use TinQL\{Token, TokenizerOptions};
use TinQL\Exception\LimitException;
/** Unicode default boundaries, without ICU's language dictionaries. */
final class Analyzer
{
    private ?object $stemmer;
    private static ?\IntlRuleBasedBreakIterator $prototype = null;
    public function __construct(public readonly TokenizerOptions $options = new TokenizerOptions())
    {
        $this->stemmer = $options->stemmer === null ? null : \Wamania\Snowball\StemmerFactory::create($options->stemmer);
    }
    public function normalize(string $term): string
    {
        // Per-code-point lowercase avoids full-fold expansions such as sharp-s -> ss.
        if ($this->options->caseFold) { $term = implode('', array_map(static fn (string $c): string => mb_strtolower($c, 'UTF-8'), mb_str_split($term, 1, 'UTF-8'))); }
        if ($this->options->accentFold) {
            $term = \Normalizer::normalize($term, \Normalizer::FORM_D);
            $term = preg_replace('/\p{M}+/u', '', $term);
            $term = \Normalizer::normalize($term, \Normalizer::FORM_C);
        }
        return $this->stemmer?->stem($term) ?? $term;
    }
    /** @return array{tokens: list<Token>, positions: int, altered: bool} */
    public function analyze(string $text): array
    {
        if (!mb_check_encoding($text, 'UTF-8')) { throw new \InvalidArgumentException('Document must be UTF-8.'); }
        $iterator = $this->iterator(); $iterator->setText($text);
        $tokens = []; $position = 0; $charOffset = 0; $start = 0; $altered = false;
        foreach ($iterator as $end) {
            if ($end === 0) { continue; }
            $piece = substr($text, $start, $end - $start); $length = mb_strlen($piece, 'UTF-8');
            $isWord = preg_match('/[\p{L}\p{N}]/u', $piece) === 1;
            $isEmoji = $this->options->emoji && preg_match('/\p{Extended_Pictographic}|\p{Regional_Indicator}|[#*0-9]\x{FE0F}?\x{20E3}/u', $piece) === 1;
            if ($isWord || $isEmoji) {
                $term = $this->normalize($piece); $tooLong = strlen($term) > $this->options->maxTokenBytes;
                if ($tooLong) {
                    $altered = true;
                    if ($this->options->longTokenPolicy === 'error') { throw new LimitException('Long token encountered.'); }
                    if ($this->options->longTokenPolicy === 'discard') { if ($this->options->preservePositionGaps) { ++$position; } }
                    else {
                        $chunks = $this->chunks($term);
                        if ($this->options->longTokenPolicy === 'truncate') { $chunks = [$chunks[0]]; }
                        $consumed = 0;
                        foreach ($chunks as $chunk) {
                            // Map normalization back onto original grapheme boundaries.
                            [$loChar, $hiChar, $loByte, $hiByte] = $this->originalOffsets($piece, $consumed, $consumed + strlen($chunk));
                            $tokens[] = new Token($chunk, $position++, $charOffset + $loChar, $charOffset + $hiChar, $start + $loByte, $start + $hiByte);
                            $consumed += strlen($chunk);
                        }
                    }
                } elseif ($term !== '') { $tokens[] = new Token($term, $position++, $charOffset, $charOffset + $length, $start, $end); }
                elseif ($this->options->preservePositionGaps) { ++$position; }
            }
            $charOffset += $length; $start = $end;
        }
        return ['tokens' => $tokens, 'positions' => $position, 'altered' => $altered];
    }
    /** @return list<string> */
    private function chunks(string $term): array
    {
        $chunks = []; $chunk = '';
        foreach (mb_str_split($term, 1, 'UTF-8') as $char) {
            if (strlen($chunk) + strlen($char) > $this->options->maxTokenBytes) { $chunks[] = $chunk; $chunk = ''; }
            $chunk .= $char;
        }
        if ($chunk !== '') { $chunks[] = $chunk; } return $chunks;
    }
    private function originalOffsets(string $piece, int $lo, int $hi): array
    {
        preg_match_all('/\X/u', $piece, $matches, PREG_OFFSET_CAPTURE);
        $normalized = 0; $charOffset = 0; $beginChar = null; $beginByte = null; $endChar = 0; $endByte = 0;
        foreach ($matches[0] as [$grapheme, $byte]) {
            $length = mb_strlen($grapheme, 'UTF-8'); $next = $normalized + strlen($this->normalize($grapheme));
            if ($beginChar === null && $next > $lo) { $beginChar = $charOffset; $beginByte = $byte; }
            if ($normalized < $hi) { $endChar = $charOffset + $length; $endByte = $byte + strlen($grapheme); }
            $charOffset += $length; $normalized = $next;
            if ($normalized >= $hi) { break; }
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
            self::$prototype = new \IntlRuleBasedBreakIterator($rules);
        }
        return clone self::$prototype;
    }
}
