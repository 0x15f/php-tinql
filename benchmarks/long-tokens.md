# Long Unicode source-word scaling — 2026-12-05

Tracks #15. Baseline: v1.0.1 (`a15d4b3`); after: the single-pass offset mapping and streaming grapheme patch. PHP 8.4.7, Darwin arm64, CLI OPcache disabled. Each size has three samples after a warm-up document. The raw JSON retains ranges, token counts, peak allocated memory and complete token-output hashes.

Before the fix, each output chunk re-segmented the full original word and normalized from its beginning. The patch streams source graphemes once, retains the current grapheme for shared-source scalar chunks, and advances monotonically through normalized boundaries. Grapheme classification and normalized lengths have bounded per-iteration/per-piece caches; UTF-8 input is decoded in byte blocks of at most 64 KiB. The whole source word and normalized term still exist, and analysis remains proportional to input size.

| Source bytes | Before median (range), ms | After median (range), ms |
| ---: | ---: | ---: |
| 4,096 | 104.5 (91.6–114.0) | 6.3 (6.3–10.2) |
| 8,192 | 270.9 (262.6–408.7) | 12.7 (12.5–12.8) |
| 16,384 | 1284.8 (1107.9–1580.2) | 25.6 (25.0–30.1) |

The small-input token hashes are identical. These measurements show the removed superlinear growth; baseline host variation is visible in the ranges. Large baseline runs were deliberately avoided after the small reproductions confirmed the repeated rescans.

After-only bulk measurements use a word of repeated `é`, normalized to `e` with the default 256-byte split policy:

| Source bytes | Median (range), ms | Output tokens | Peak allocated memory |
| ---: | ---: | ---: | ---: |
| 250,000 | 428.2 (392.5–441.3) | 489 | 14.0MiB |
| 500,000 | 816.3 (778.6–871.6) | 977 | 22.0MiB |
| 1,000,000 | 1500.2 (1492.3–1542.2) | 1,954 | 40.0MiB |

Doubling input produces roughly doubled work in this range. These are local timings, not a wall-clock guarantee. Runtime regressions assert exact offsets and content for the 1 MB split/truncate inputs without timing thresholds. They also retain 594 baseline output cases across normalization, tokenizer, long-token and stemmer configurations; the 1,093 official grapheme cases and cross-buffer Indic, ZWJ, RI, CRLF and combining-mark boundaries are checked separately.

```sh
# On the fixed checkout, for practical bulk scaling:
php -d opcache.enable_cli=0 benchmarks/long-tokens.php
# Compare the same small inputs against a v1.0.1 checkout's autoloader:
php -d opcache.enable_cli=0 benchmarks/long-tokens.php --sizes=2048,4096,8192 --autoload=/path/to/v1.0.1/vendor/autoload.php
php -d opcache.enable_cli=0 benchmarks/long-tokens.php --sizes=2048,4096,8192
```

Install each checkout's dependencies independently. The baseline comparison uses the same benchmark script and authored input, without sharing an autoloader between implementations. The PHP CI job has a ten-minute outer timeout so a severe future scaling regression cannot consume the default multi-hour job limit.
