# Implementation provenance

Author: Jake Casto. Package: `0x15f/php-tinql`. License: MIT.

This implementation and its tests were independently authored from behavioral documentation and black-box observations. Lead implementation files, parser grammar files, and upstream test fixtures were not read, downloaded as source, translated, or incorporated. The public container was used solely through SQL interfaces and startup metadata; no implementation files were inspected inside it.

## Specification baseline

The public [PlanetScale TinQL guide](https://github.com/planetscale/lead/tree/e3ed2f4ce1388167b0254a0c0c706a61d0a37d83/tinql/docs/src), inspected on December 5, 2026. The `main` revision recorded that day was `e3ed2f4ce1388167b0254a0c0c706a61d0a37d83`.

Read chapters: summary, terms, keywords, phrases, boolean operators, alternatives, proximity, span relations, positional filters, boost, precedence, and the parser-internals documentation addendum. The introduction and recipes chapters still need a complete example audit. Upstream documentation prose is not vendored here.

Unicode segmentation is independently expressed from [Unicode UAX #29](https://www.unicode.org/reports/tr29/). ICU executes those rules; its locale word dictionaries are not used. Regex portability decisions refer to the [Rust regex syntax documentation](https://docs.rs/regex/latest/regex/). Snowball integration uses the public [php-stemmer API documentation](https://github.com/wamania/php-stemmer), with the MIT dependency line `^3.0`.

## Black-box reference

`planetscale/lead:pg18`, digest `sha256:ebb795acccd7f7bdabc009ca9490b73c4dbb216f61bc4ebcc4d95e284cc96b76`, tested locally on December 5, 2026. Public SQL function signatures and `tin.tokenize` outputs were used to check the tokenizer defaults and behavior. No hosted TIN instance was queried.

## Project identity

This is an independent project. Naming it after the language describes its intended compatibility; it makes no claim of PlanetScale affiliation, endorsement, trademark permission, or production compatibility. The MIT license applies to this project's original files. Third-party libraries keep their own licenses.
