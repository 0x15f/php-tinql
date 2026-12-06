# Compatibility

The release target is **production PlanetScale TIN 1.0.6**, checked December 5, 2026. The same 2,614 independently authored query/document cases pass against hosted TIN and the pinned public Lead container. Hosted fixtures also cover tokenizer configurations, all 18 stemmers, offsets, and additional span composition cases. No known matching disagreements remain in those corpora. Finite tests do not establish equivalence for every possible input.

## Production semantics and documentation differences

The original seven Lead disagreements were also reproduced on hosted TIN. The package follows the observed production results, with permanent regressions:

| Input | TIN 1.0.6 behavior |
| --- | --- |
| `*` on an empty document | false |
| `AT LEAST 0 OF [tea cake]` on an empty document | false |
| Exact-gap phrases with repeated candidate words (four minimized cases) | Minimal ordered candidates are selected before gap/slop checks. For example, `"red _ fox"` on `red red fox red` is false. |
| `AT LEAST 2 OF [a a b] WITHIN 1` on `a` | false; repeated occurrences of the same operand stream cannot reuse one event in span context |

Other observed details matter when composing operators:

- Document quorum counts repeated items separately. `AT LEAST 2 OF [a a]` matches `a`, while adding `WITHIN 1` makes it false.
- Different operand streams may use the same physical token: `ALL OF [a* a] WITHIN 1` matches `a`. Boosts and single-word phrase wrappers retain their operand's identity.
- Every span-producing expression reduces its candidates to minimal intervals. Consequently, `("a b" OR a) ENCLOSES b` does not match `a b`.
- Document-level `AND NOT` excludes a document; inside a span expression it filters candidate spans using `NOT ENCLOSES` semantics.
- `IN WORDS A TO B` is one-based in TIN 1.0.6, although the current web guide describes it as zero-based. Returned token positions remain zero-based.
- Relative windows (`IN LAST`, percentage bounds, and `IN MIDDLE`) use emitted token count, even when discarded tokens leave preserved position gaps. For example, after discarding `massive` with a four-byte token limit, `b IN LAST 1 WORDS` does not match `a massive b`: the window ends at position 1, while `b` retains position 2. Absolute `b IN WORDS 3 TO 3` still matches. `Document::positionCount` and original offsets retain their original meaning.
- Multi-token fuzzy literals such as `e-mail~1` are rewritten into phrases, with fuzziness on the final token. The web guide describes a stricter error.
- Comma-separated alternatives work in production. `* NOT ENCLOSES spam` is rejected because match-all is not a span operand, despite a web-guide example using it.

These observations describe the checked server version. They are not assertions about server implementation internals. See the versioned fixtures under `tests/fixtures/` and `tests/reference/tin-1.0.6-disagreements.json` for the actual inputs and results.

### Commas inside grouped alternatives

Production TIN1.0.6 treats a bare comma-bearing term in an alternatives list as
separate alternatives, including when parentheses surround that term:
`[(red,blue)]` behaves like `[red blue]`. The same applies to quorum lists.
A comma between two ASCII digits stays part of the term, as in `1,000`.
When the comma-bearing term is part of a larger expression or carries a boost,
it retains its literal term meaning: `[(red,blue)^2]` requires the analyzed
phrase `red blue`. The canonical printer retains parentheses around these
atoms so writing and reparsing the query preserves that distinction. Empty
comma pieces are ignored; a comma-only operand still matches no terms.
These cases are covered by 183 independently authored production comparisons.

### Empty queries

Empty or whitespace-only source is a valid no-match query in production TIN.
The parser represents it as an alternatives root with no children and prints
an empty canonical string. It matches no document, emits no spans, and has no
weights. Explicit empty lists, quoted phrases, and parenthesized expression
fragments remain syntax errors. The search-text compiler’s blank-to-`*` rule
is a separate search-box policy; raw mode preserves TIN’s no-match behavior.

## Regex

The independent regex parser implements the public Rust regex dialect, including scoped flags `i m s R U u x`, named groups, Unicode properties/scripts/ages, simple case folding, shorthand complements, word-boundary variants, hexadecimal escapes, lazy repetition, and class union/intersection/difference/symmetric difference. Captures are accepted but are not exposed by a Boolean text matcher. Matching is anchored around the complete raw pattern, as TIN does.

TIN's query literal lexer does not accept every standalone Rust regex spelling. In particular, unescaped nested closing brackets terminate the query literal: `MATCHES [a-f--[aeiou]]` is rejected. Use a flat equivalent such as `MATCHES [a-f--aeiou]`. Escape a literal `]`. This frontend constraint is tested against hosted TIN separately from the 5,280 standalone Rust-oracle comparisons.

Backreferences, user-authored lookaround, recursion, atomic groups, and PCRE verbs are rejected. A spelling like `a++` is interpreted as nested repetition under Rust syntax, not as PCRE possessive repetition. Generated PCRE may use internal fixed-width assertions to implement documented boundaries.

Resource differences are explicit: regex nesting is limited to 64, expanded output to 200,000 bytes, and a repetition bound to 65,535. PCRE execution uses a match limit of at most 100,000 and depth limit 1,000. Public evaluations reserve an initially smaller per-call match allowance from their shared operation budget as described below. The expanded-byte cap is reserved incrementally across all active groups, before retaining atoms, branch separators/wrappers and repetition/group rewrites; nested output is counted once. Oversized input can therefore raise the existing limit error before a later syntax error, rather than collecting unbounded expanded atoms first. These restrictions can reject large otherwise-valid Rust patterns. PCRE is bounded here but does not inherit Rust regex's linear-time guarantee. Execution failures raise a limit exception.

### Aggregate regex and wildcard work

`matches()`, `spans()` and `weights()` debit the same evaluation budget for regex work, including compiled wildcards and Boolean evaluation delegated to the span evaluator. Existing node, dictionary and span charges still apply. Before a regex call, the budget also reserves:

- The expanded compiled representation's bytes before analyzing its logical size on a cache miss.
- Every subject byte, covering input scans/UTF-8 checks independently of backtracking.
- A PCRE match-counter allowance: round `max(128, 2 × (subjectBytes + 1) × logicalAtoms)` up to a power of two, saturating at the existing 100,000 ceiling. Arithmetic saturates before multiplication. Generated classes count as one logical atom, so a Unicode property expansion does not multiply every subject byte by its expanded representation size.
- The representation's bytes before preparing a new counter-limited pattern variant. Quantization bounds the number of variants per program.

The prepared pattern encodes exactly the counter allowance already debited. Only a PCRE backtracking-limit error can trigger a retry: double the allowance, up to the existing 100,000 ceiling or a stricter host `pcre.backtrack_limit`, and debit each new attempt in full, including its subject bytes. This lets a costly single candidate finish when the aggregate budget permits. Depth/JIT-stack/UTF-8/compilation errors throw immediately. Per-evaluation metadata/prepared-pattern payloads are bounded by 128 variants and 2,000,000 bytes. FIFO program eviction charges analysis/copying again on reuse; costs do not depend on process-global cache warmth. A separate logical-size cache is also bounded by 128 programs and 2,000,000 representation bytes; its warmth never changes evaluation debits. The existing separate compilation-cache bounds are unchanged.

These are conservative admission units, not observed CPU instructions or elapsed time. PHP exposes no consumed-PCRE-counter API. [PCRE2 documents](https://www.pcre.org/current/doc/html/pcre2api.html) an internal matching counter, counted differently under JIT; it does not account for every operation inside a character-class lookup or optimized loop. Package patterns are outer-anchored, avoiding the counter's unanchored per-position restart. Host PCRE settings can impose stricter limits. No global INI setting is changed.

Intentional resource-limit changes: very small budgets can now reject even a successful short regex/wildcard; repeated cheap clauses share the aggregate allowance; and backtracking-heavy scans pay for each failed attempt and can exhaust the aggregate budget far sooner. Raising `maxOperations` permits more attempts and candidates, while retaining the original 100,000 per-attempt ceiling and any stricter host limit. Limit failures always throw `LimitException`, never become silent nonmatches. Ordinary 1,500-term regex, wildcard and Unicode-property dictionary scans are regression-tested with defaults. Parse/compile limits remain separate from evaluation budgets; this accounting is not a wall-clock deadline or Rust's linear-time guarantee.

## Fuzzy matching resources

Fuzzy candidates are length-checked before scalar-array allocation. UTF-8 byte bounds can reject an impossible difference without scanning a custom token; actual scalar lengths are checked before allocating DP state. Comparisons that proceed beyond those cheap checks charge input bytes when an operand exceeds 4KiB. This threshold is above normally emitted token sizes, so existing ordinary-token DP admission boundaries are unchanged. Large `Document::fromTokens()` inputs may now raise `LimitException` earlier instead of exhausting PHP memory. A guaranteed nonmatch can still return false without spending a scan allowance.

Dynamic-programming work is reserved before allocation using the existing ASCII rectangle/Unicode band cost, with overflow-safe arithmetic. Unicode columns use the shorter operand; oversized row operands stream through bounded UTF-8 blocks instead of becoming full scalar arrays. Fixed prefixes and edit distance retain the same meaning. Increasing `maxOperations` can admit a large viable candidate without requiring whole-token scalar storage. These are operation/input-work admissions, not elapsed-time or exact-memory guarantees; caller-owned token storage and requested output still consume memory.

## Analysis and scope

Unicode properties and boundary rules are pinned to 16.0.0. The package passes the official 1,093 grapheme and 1,826 word-boundary cases. This avoids relying on the host PCRE Unicode version or ICU locale dictionaries. ICU remains a required runtime dependency for executing the explicit word rules and canonical normalization.

Snowball algorithms are pinned to the production-compatible versions described in [provenance](provenance.md). French and Russian use earlier official revisions for behavior that differs from newer Snowball releases. Stemming occurs before accent folding; pattern literals skip stemming.

The API returns minimal spans and original offsets. It does not reproduce `tin.highlight`'s rendered output or its query-term witness selection. It does not implement indexes, SQL planning, BM25, or storage.
