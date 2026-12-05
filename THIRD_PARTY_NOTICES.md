# Third-party notices

Original PHP TinQL code is licensed under the [MIT license](LICENSE).

## Snowball

`resources/snowball/` contains PHP generated from the official Snowball algorithms and the official PHP runtime. Copyright and BSD license terms are retained in [resources/snowball/COPYING](resources/snowball/COPYING). The exact sources, revisions, and namespace/PHP compatibility adaptations are recorded in [provenance](docs/provenance.md) and `resources/snowball/manifest.json`.

## Unicode

`resources/unicode/` contains derived Unicode 16.0.0 data. The official segmentation test data under `tests/fixtures/graphemes.json` and `tests/fixtures/word-breaks.json` is also derived from that release. These files are distributed under [Unicode License V3](resources/unicode/LICENSE).

## Development dependencies

Composer and Cargo development dependencies retain their own licenses and are not bundled in release archives. The Rust regex oracle is only used to produce compatibility fixtures.
