# Changelog

## [1.4.0](https://github.com/0x15f/php-tinql/compare/v1.3.0...v1.4.0) (2026-12-29)


### Features

* add compact prepared query sets for selective matching ([#60](https://github.com/0x15f/php-tinql/issues/60)) ([30eb3df](https://github.com/0x15f/php-tinql/commit/30eb3df987c08128da5a2a4c5311f368ac9577cb))

## [1.3.0](https://github.com/0x15f/php-tinql/compare/v1.2.0...v1.3.0) (2026-12-06)


### Features

* **performance:** compile reusable native PCRE query plans ([#49](https://github.com/0x15f/php-tinql/issues/49)) ([ef56e52](https://github.com/0x15f/php-tinql/commit/ef56e520be9603a543951f49f5b654461130be6a))


### Performance Improvements

* **builder:** reuse validated immutable AST compositions ([#50](https://github.com/0x15f/php-tinql/issues/50)) ([237abfa](https://github.com/0x15f/php-tinql/commit/237abfa9f304894018f9b8aa778f69bcc571fbb2))

## [1.2.0](https://github.com/0x15f/php-tinql/compare/v1.1.0...v1.2.0) (2026-12-06)


### Features

* **scout:** add optional Laravel Scout driver ([#45](https://github.com/0x15f/php-tinql/issues/45)) ([bba824b](https://github.com/0x15f/php-tinql/commit/bba824b2d7cba9c3f65df9a5e9cb0baa0fb8780c))


### Bug Fixes

* **fuzzy:** bound custom-token work before allocation ([#37](https://github.com/0x15f/php-tinql/issues/37)) ([09919d0](https://github.com/0x15f/php-tinql/commit/09919d050f6b784dcbbdafedfce468e593fee415))
* **parser:** match TIN empty-query semantics ([#43](https://github.com/0x15f/php-tinql/issues/43)) ([6c5b8cd](https://github.com/0x15f/php-tinql/commit/6c5b8cd5f9460c7fe79970ea7f14e9bfc5c7b25f))
* **regex:** enforce expanded-byte limits incrementally ([#39](https://github.com/0x15f/php-tinql/issues/39)) ([36d8693](https://github.com/0x15f/php-tinql/commit/36d8693950cea96f9feb26b1491518402fdea95b))
* **serialization:** roundtrip valid queries within explicit limits ([#40](https://github.com/0x15f/php-tinql/issues/40)) ([131ab2a](https://github.com/0x15f/php-tinql/commit/131ab2aca52baba864eaca83d5b374258f4abacb))

## [1.1.0](https://github.com/0x15f/php-tinql/compare/v1.0.1...v1.1.0) (2026-12-06)


### Features

* **builder:** add immutable fluent TinQL queries ([#27](https://github.com/0x15f/php-tinql/issues/27)) ([92b08a7](https://github.com/0x15f/php-tinql/commit/92b08a74d375372591ce2d2c5ab0ed68cc30dc7b))
* **laravel:** add optional Eloquent and query builder integration ([#31](https://github.com/0x15f/php-tinql/issues/31)) ([fca66c5](https://github.com/0x15f/php-tinql/commit/fca66c520d2f89e153536923c889325627756f3d))


### Bug Fixes

* **parser:** match TIN grouped comma alternatives ([#33](https://github.com/0x15f/php-tinql/issues/33)) ([82a6274](https://github.com/0x15f/php-tinql/commit/82a627428182920f88254ec7968667c84700e7b2))
* **printer:** preserve boost precision across PHP settings ([#30](https://github.com/0x15f/php-tinql/issues/30)) ([3a45e15](https://github.com/0x15f/php-tinql/commit/3a45e15376632415eeab636a4fcaf3c7e168375f))
* **regex:** enforce aggregate matching budgets ([#17](https://github.com/0x15f/php-tinql/issues/17)) ([b92b339](https://github.com/0x15f/php-tinql/commit/b92b33913efbd3e6d3f5c82384afbaf4c7fdf510))
* **tokenizer:** stream long Unicode token offsets ([#16](https://github.com/0x15f/php-tinql/issues/16)) ([dba9da5](https://github.com/0x15f/php-tinql/commit/dba9da5879eca707efe9a138e51a39d8a4f55932))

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
