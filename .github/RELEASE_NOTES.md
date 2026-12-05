Performance and compatibility update for the independent PHP TinQL engine.

- Bounded per-document tokenizer memoization speeds up repeated ASCII/Unicode analysis and stemming while preserving original offsets.
- Dense span output avoids redundant normalization without changing operation/span limits.
- Relative position filters now match production TIN 1.0.6 when discarded tokens leave preserved gaps, backed by 56 new production cases.
- Optional OPcache-backed Unicode tables reduce warm-request work and request-local memory; JSON remains the fallback for unsuitable caches. Cold compilation is slower, especially in fresh CLI processes.
- The corrected, expanded benchmark retains raw samples, configuration, checksums, and tradeoffs in `benchmarks/README.md`. Complete public outputs agree over 23,526 profiling comparisons, including limit exceptions.

All changes were tracked in separate issues and PRs. PHP 8.2–8.5 CI includes production regressions, Unicode and regex checks, strict disposable SQL comparisons, generated-resource checks, optional cache selection, and source-archive installation.

Install or update through Packagist with `composer require 0x15f/php-tinql` or `composer update 0x15f/php-tinql`. The attached source ZIP includes licensed generated resources; SHA256SUMS covers the ZIP.
