# Contributing

Use public PlanetScale TinQL documentation and independently authored black-box tests. Do not copy Lead implementation code, its grammar, or its test fixtures into this project. Keep reproductions small and record the checked server version when behavior differs from documentation.

Install PHP 8.2+, `intl`, `mbstring`, and Composer, then run:

```sh
composer install
composer verify
```

`composer format` applies PSR-12 formatting to project PHP files. Generated Snowball files are excluded. PHPStan checks the runtime source without a suppression baseline. Matching changes should pass both the production snapshots and optimized-versus-full-evaluator comparisons. Parser changes must preserve AST roundtrips. Offset changes need original-source examples.

For live comparison, supply a disposable Postgres database with the `tin` extension:

```sh
TINQL_REFERENCE_DSN='pgsql:host=127.0.0.1;port=5432;dbname=tinql' \
TINQL_REFERENCE_USER=postgres TINQL_REFERENCE_PASSWORD=local-password \
composer differential
```

`composer tokenizer-reference` uses the same connection. Both tools query authored literals, not application tables. Any disagreement fails. CI starts its own pinned disposable reference container; it never selects a hosted database automatically.

Generated Unicode and Snowball files must be reproducible with the scripts in `scripts/`. The Unicode generator requires the official 16.0.0 UCD.zip; the Snowball generator verifies and downloads its own pinned inputs. Python 3.12+ and a C compiler are needed. Rust 1.85+ is used to rebuild the standalone regex oracle with `cargo build --release --locked --manifest-path tools/regex-oracle/Cargo.toml`.

Release tags use `vMAJOR.MINOR.PATCH`. Update the changelog and `.github/RELEASE_NOTES.md`, merge to main, and wait for CI. Pushing a tag reruns all CI jobs before creating a release with a source ZIP and SHA-256 checksum. A failed verification cannot publish the release. Existing published assets are left unchanged on reruns.
