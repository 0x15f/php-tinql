# Changelog

## 1.0.0 — 2026-12-05

First stable release of the independent PHP TinQL engine.

- Parser, immutable AST, canonical printing, JSON import/export, and structured errors.
- In-process matching and minimal spans for TinQL's Boolean, phrase, proximity, relation, quorum, positional, and boost operators.
- Unicode 16.0 analysis, original offsets, configurable long-token/grapheme behavior, whitespace mode, and all 18 production-compatible Snowball stemmers.
- Rust-dialect whole-token regex translation and document-expanded term weights.
- Short-circuit Boolean evaluation, dictionary lookup, linear term phrase/proximity checks, and native ASCII fuzzy distance, checked against the full evaluator.
- Versioned production TIN 1.0.6 regressions, strict disposable SQL reference tests, Unicode conformance, and independent regex comparisons.
- PHP 8.2–8.5 CI, reproducible generated resources, and verified tag releases.
