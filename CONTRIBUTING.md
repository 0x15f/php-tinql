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

## Commits and local hooks

Install Composer dependencies, then run `npm ci` with Node.js 24+ to install the development-only tooling and activate Husky. The pre-commit hook lints staged PHP, formats supported staged files with Prettier, then runs PHPStan, Pint in check mode, and the PHP tests. The commit-msg hook enforces Conventional Commits through commitlint. CI also checks PR titles, because the squash commit becomes the release input.

Use `fix(parser): handle empty input` for patches, `feat(renderer): add streaming` for features, and `feat(api)!: change the render contract` (or a `BREAKING CHANGE:` footer) for breaking changes. Other types include `docs`, `test`, `refactor`, `perf`, `build`, `ci`, `chore`, `style`, and `revert`. Squash merge with a conventional PR title; preserve breaking-change footers in the squash message. Ordinary commits on a feature branch are checked locally; existing history is not rewritten.

## Releases

After verified changes reach `main`, Release Please opens or updates a release PR containing `CHANGELOG.md`, `VERSION`, and the release manifest. Review and squash merge that PR to create a verified stable `vMAJOR.MINOR.PATCH` release with a source ZIP and `SHA256SUMS`. Features bump minor, fixes bump patch, and breaking changes bump major. Composer versions come from Git tags; no `version` field is added to `composer.json`.

The release workflow runs the existing PHP CI before creating a draft, uploads assets directly, then publishes it. It explicitly dispatches CI for bot-created release PRs, since `GITHUB_TOKEN` events do not start further workflows. GitHub Actions must be allowed to create pull requests in the repository Actions settings. No personal access token is required. Existing published releases remain unchanged. If asset publication fails, rerun the Release workflow on its tag; manual stable tags on `main` use the same verification and packaging path.
