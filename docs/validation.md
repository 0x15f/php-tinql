# Local validation — December 5, 2026

- PHP 8.4.7, macOS; Composer metadata validates strictly.
- Behavioral/API suite: 535 checks passed.
- Fuzzing: 2,000 generated AST roundtrips/evaluations and 5,000 malformed-input probes passed.
- Syntax checks: every source and test PHP file passed `php -l`.
- Default tokenizer: 512 comparisons against the pinned Lead image, zero disagreements.
- Query matching: 614 comparisons, 11 disagreements across seven distinct query/document pairs. Strict differential testing exits 1; see [reference report](reference-report.json) and [compatibility](compatibility.md).
- Optional English Snowball stemming and stemmed wildcard checks passed with `wamania/php-stemmer` 3.x.
- A small warm-query benchmark over one short shared document measured about 6.6 microseconds/check for 60,000 evaluations. This is a local diagnostic, not a performance guarantee.

Other PHP versions are configured in CI but were not run locally. No hosted TIN database was queried. No repository or Composer release was published. The temporary local reference container was stopped after testing.
