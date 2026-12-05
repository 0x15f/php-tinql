# Changelog

## 1.0.1 — 2026-12-05

- Reuse classification, normalization, and stemming for recurring source pieces with a bounded per-document cache; preserve every occurrence's positions and original offsets (#7).
- Avoid redundant hashing/sorting of minimal spans and temporary comparator arrays while retaining exact operation and span limits (#8).
- Resolve relative position windows from emitted token count, matching TIN 1.0.6 when discarded tokens leave preserved gaps. Add 56 production regressions; absolute ranges and source coordinates are unchanged (#10).
- Share generated Unicode arrays through optional OPcache, with JSON fallbacks for unavailable, restricted, blacklisted, stale, undersized, or memory-constrained caches. Retain deterministic generation and licenses (#11).
- Correct the width benchmark and retain broad OPcache-on/off, request/process, memory, and semantic profiles. Warm workloads improve substantially; cold compilation is slower, and the report states that tradeoff (#12).

## 1.0.0 — 2026-12-05

First stable release of the independent PHP TinQL engine.

- Parser, immutable AST, canonical printing, JSON import/export, and structured errors.
- In-process matching and minimal spans for TinQL's Boolean, phrase, proximity, relation, quorum, positional, and boost operators.
- Unicode 16.0 analysis, original offsets, configurable long-token/grapheme behavior, whitespace mode, and all 18 production-compatible Snowball stemmers.
- Rust-dialect whole-token regex translation and document-expanded term weights.
- Short-circuit Boolean evaluation, dictionary lookup, linear term phrase/proximity checks, and native ASCII fuzzy distance, checked against the full evaluator.
- Versioned production TIN 1.0.6 regressions, strict disposable SQL reference tests, Unicode conformance, and independent regex comparisons.
- PHP 8.2–8.5 CI, reproducible generated resources, and verified tag releases.
