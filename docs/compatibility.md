# Compatibility status

Status: pre-release; full parity is not established. The language target is the public guide revision in [provenance](provenance.md), rather than a claimed hosted TIN release number.

## Implemented surfaces

All operator families have parsing, canonical printing, and evaluation paths. Analysis includes Unicode default word boundaries, emoji, lowercase/accent normalization, normalized-byte long-token splitting, gap preservation, a custom-token API, and optional Snowball integration. Spans retain original character and byte offsets.

## Reference disagreements

The first strict run compared 94 authored cases plus 500 generated query/document pairs against the recorded Lead image. It found six disagreements. The PHP behavior below follows the public guide; these cases remain release blockers for a claim of Lead parity.

| Query | Document | PHP | Lead |
| --- | --- | --- | --- |
| `*` | empty string | true | false |
| `AT LEAST 0 OF [tea cake]` | empty string | true | false |
| `"cake _ cake"` | `fox fox cake tea tea cake cake cake` | true | false |
| `"red _ fox"` | `red red fox red` | true | false |
| `"red _ fox"` | `red cake cake red fox fox` | true | false |
| `"tea _ cake"` | `fox red fox tea cake cake cake tea red` | true | false |

For example, `"red _ fox"` has a valid match at positions 1 and 3 in one-based notation in `red red fox red`. The intervening repeated `red` should not prevent that match. The PHP evaluator enumerates candidate phrase positions instead of committing to the nearest occurrence. This explanation is an inference from the outputs and the documented exact-gap rule; Lead internals were not inspected.

The expanded run compares 614 cases and reports 11 disagreements representing seven distinct query/document pairs (four phrase cases occur in both the authored and generated corpus). The additional distinct case is `AT LEAST 2 OF [a a b] WITHIN 1` against `a`: PHP returns true and Lead returns false. Repeated alternatives count separately at document level; their interaction with span width needs further specification and hosted TIN verification. This case is unresolved rather than asserted to be an upstream bug.

The default tokenizer also passed 512 independent comparisons, including generated Unicode/punctuation inputs, against that image.

The differential command intentionally fails on every disagreement. These are recorded observations, not an allowlist. See the committed reference report for the latest run; generated test additions may discover more differences.

## Regex

Accepted: literal Unicode, dot, ordinary/noncapturing groups, alternation, ordinary/lazy repetition, ASCII ranges, supported Unicode general categories, `\d`/`\D`, `\w`/`\W`, `\s`/`\S`, word boundaries outside classes, hexadecimal escapes, and whole-term anchors. Unicode shorthand classes are expanded to explicit properties/sets to avoid PCRE's different defaults.

Rejected: lookaround, backreferences, recursion, PCRE verbs/directives, atomic groups, possessive quantifiers, inline flags, named groups, nested/set-operation classes, some shorthand complements within classes, unsupported escapes/properties, and syntax that cannot be translated confidently. Some of these rejected forms are valid in Rust regex; extending the portable subset is still required for full syntax parity. User-authored lookaround is rejected even though the translator internally emits fixed-width boundary assertions for `\b`/`\B`.

PCRE limits bound backtracking/depth, but do not reproduce Rust regex's linear-time algorithm. Limit failures are exceptions. Unicode property versions vary across runtimes and need a versioned corpus.

## Remaining work before v1

- Audit every guide example, including introduction/recipes, with an independent behavioral test and a coverage ledger. The current authored corpus covers feature families, not every published example.
- Expand reference testing to nested Boolean/span combinations, all postfix-order cases, percentages on small documents, invalid syntax/error offsets, and token/span offsets. The current SQL comparison primarily checks Boolean results.
- Resolve the recorded Lead disagreements, and run the same corpus on a hosted TIN test branch. No hosted TIN compatibility is currently asserted.
- Validate every tokenizer configuration against documented TIN index options. The current PHP options cover a useful analysis surface, not every TIN tokenizer mode. Unicode data versions can cause boundary differences.
- Extend Snowball to all 18 TIN languages and establish version parity. The optional `^3.0` adapter supports the languages its dependency implements and rejects others.
- Complete regex syntax parity or explicitly scope a release's regex contract.
- Add document-dictionary expansion for per-term weights of wildcard/regex/fuzzy/range leaves. `weights()` currently exposes normalized literal and fuzzy-base terms only.
- Validate original offsets for normalization expansions plus long-token splitting with stemming. The ordinary nonstemmed split path has offset regressions; unusual stemmed long-token offsets are not yet guaranteed.
- Harden operational cost accounting for very long caller-supplied tokens. Operation limits count node visits, dictionary candidates, span combinations, and token hits; they are not a wall-clock deadline.
- Run supported PHP versions in CI and measure a representative larger corpus before making performance guarantees.

The package excludes corpus scoring, highlight rendering, indexing, and storage by design.
