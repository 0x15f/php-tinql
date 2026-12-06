# Provenance

Original implementation: Jake Casto, `0x15f/php-tinql`, MIT license.

The parser, AST, analysis rules, query compiler, regex translator, evaluators, and project-specific tests were independently authored from public behavioral documentation and black-box observations. During the original PHP implementation, Lead implementation files, parser grammar, and upstream test fixtures were not read, translated, or incorporated. Later Lead contributions are developed separately in an upstream fork; no Lead source or fixtures are imported into this package. PHP compatibility corrections continue to use public documentation and independently authored SQL probes. The public container was accessed through SQL interfaces and startup metadata only.

## Public specifications

The production references are PlanetScale's [TinQL documentation](https://planetscale.com/docs/postgres/search/tinql), [index options](https://planetscale.com/docs/postgres/search/reference/indexes), and [highlighting documentation](https://planetscale.com/docs/postgres/search/highlighting), inspected December 5, 2026. The public [Lead language guide](https://github.com/planetscale/lead/tree/e3ed2f4ce1388167b0254a0c0c706a61d0a37d83/tinql/docs/src) supplied the initial language specification, including precedence and parser behavior. All guide chapters, including introduction and recipes, were read; the feature coverage ledger is in [validation](validation.md). Documentation prose is not vendored.

Regex behavior refers to the public [Rust regex syntax](https://docs.rs/regex/1.12.2/regex/#syntax). A small independent oracle invokes its public API against this project's authored patterns. It is a development tool, not a PHP runtime dependency.

## Reference observations

Hosted PlanetScale TIN reported extension version **1.0.6**. The committed snapshots were captured December 5, 2026 using read-only expressions over authored literal text, plus catalog metadata. No application tables or customer data were used. Server credentials and account identifiers are not part of this project.

The disposable reference image is `planetscale/lead:pg18@sha256:ebb795acccd7f7bdabc009ca9490b73c4dbb216f61bc4ebcc4d95e284cc96b76`. SQL comparison remains strict: a disagreement fails the test rather than being allowlisted.

## Bundled third-party material

Unicode data is official **Unicode 16.0.0**, under Unicode License V3. `scripts/generate-unicode.py` verifies the official UCD archive checksum and produces the compact data plus official segmentation fixtures. Source checksums and generated hashes are recorded in `resources/unicode/manifest.json`. The segmentation algorithms and regex translator are this project's own code.

Snowball code is generated from official **Snowball 2.0.0 algorithms** using the official **3.2.1 compiler and PHP runtime**. French uses official revision `697c2944b54301a5984b1b86c1b48dc10dfdcbb7`; Russian uses `5c72f83b84443b9fca04feaa9bc69382694dd4c9`. These retain the older production-compatible diaeresis/yo behavior. The generated PHP receives only namespace isolation and removal of PHP 8.3 typed class constants for PHP 8.2 support. No Lead source is involved.

`scripts/generate-stemmers.py --check` downloads checksum-pinned official inputs, rebuilds the compiler, and verifies every bundled generated file. Full input URLs, revisions, adaptations, and output hashes are in `resources/snowball/manifest.json`. The code retains its BSD license; it is not relicensed as original MIT code. Sampled official Snowball vocabularies were used locally for additional comparison, but those vocabulary files are not distributed.

See [THIRD_PARTY_NOTICES](../THIRD_PARTY_NOTICES.md) for retained licenses. This project claims no PlanetScale affiliation or endorsement.

## Fluent query API

`TinQuery`, `TinQueryCompiler`, and `TinQueryMode` adapt the author’s existing MIT-licensed Laravel integration API. The core version has no Laravel dependency, validates generated syntax with this package’s parser, and fixes literal escaping and boost precision. Its license notice is retained in `THIRD_PARTY_NOTICES.md`. This API work uses no Lead source.

## Optional Laravel integration

The provider and database helpers follow the author’s existing MIT-licensed Laravel TinQL integration API, with bound parameters, Laravel grammar quoting, a fixed TIN operator, and no required framework runtime dependencies. Auto-discovery follows the optional-provider pattern in `0x15f/php-liquid`; its implementation was written here without copying that package’s source.

## Optional Scout adapter

The Scout adapter follows the author’s MIT-licensed `laravel-scout-planetscale-tin-driver` workflow: separate tables populated from `toSearchableArray()`, with the same query-mode and model-hook concepts. The retained author license notice covers the adapted Scout trait-method declarations. The implementation uses fixed storage, explicit ownership checks, typed JSON filters, relevance ordering, and bounded model-hydration batches. Scout’s public Engine and Builder interfaces are the integration contract. No Lead source or fixtures are used.
