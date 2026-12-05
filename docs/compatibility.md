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

## Regex

The independent regex parser implements the public Rust regex dialect, including scoped flags `i m s R U u x`, named groups, Unicode properties/scripts/ages, simple case folding, shorthand complements, word-boundary variants, hexadecimal escapes, lazy repetition, and class union/intersection/difference/symmetric difference. Captures are accepted but are not exposed by a Boolean text matcher. Matching is anchored around the complete raw pattern, as TIN does.

TIN's query literal lexer does not accept every standalone Rust regex spelling. In particular, unescaped nested closing brackets terminate the query literal: `MATCHES [a-f--[aeiou]]` is rejected. Use a flat equivalent such as `MATCHES [a-f--aeiou]`. Escape a literal `]`. This frontend constraint is tested against hosted TIN separately from the 5,280 standalone Rust-oracle comparisons.

Backreferences, user-authored lookaround, recursion, atomic groups, and PCRE verbs are rejected. A spelling like `a++` is interpreted as nested repetition under Rust syntax, not as PCRE possessive repetition. Generated PCRE may use internal fixed-width assertions to implement documented boundaries.

Resource differences are explicit: regex nesting is limited to 64, expanded output to 200,000 bytes, and a repetition bound to 65,535. PCRE execution uses match limit 100,000 and depth limit 1,000. These restrictions can reject large otherwise-valid Rust patterns. PCRE is bounded here but does not inherit Rust regex's linear-time guarantee. Execution failures raise a limit exception.

## Analysis and scope

Unicode properties and boundary rules are pinned to 16.0.0. The package passes the official 1,093 grapheme and 1,826 word-boundary cases. This avoids relying on the host PCRE Unicode version or ICU locale dictionaries. ICU remains a required runtime dependency for executing the explicit word rules and canonical normalization.

Snowball algorithms are pinned to the production-compatible versions described in [provenance](provenance.md). French and Russian use earlier official revisions for behavior that differs from newer Snowball releases. Stemming occurs before accent folding; pattern literals skip stemming.

The API returns minimal spans and original offsets. It does not reproduce `tin.highlight`'s rendered output or its query-term witness selection. It does not implement indexes, SQL planning, BM25, or storage.
