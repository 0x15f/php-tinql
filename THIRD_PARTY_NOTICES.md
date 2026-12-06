# Third-party notices

Original PHP TinQL code is licensed under the [MIT license](LICENSE).

## Snowball

`resources/snowball/` contains PHP generated from the official Snowball algorithms and the official PHP runtime. Copyright and BSD license terms are retained in [resources/snowball/COPYING](resources/snowball/COPYING). The exact sources, revisions, and namespace/PHP compatibility adaptations are recorded in [provenance](docs/provenance.md) and `resources/snowball/manifest.json`.

## Unicode

`resources/unicode/` contains derived Unicode 16.0.0 data. The official segmentation test data under `tests/fixtures/graphemes.json` and `tests/fixtures/word-breaks.json` is also derived from that release. These files are distributed under [Unicode License V3](resources/unicode/LICENSE).

## Development dependencies

Composer and Cargo development dependencies retain their own licenses and are not bundled in release archives. The Rust regex oracle is only used to produce compatibility fixtures.

## Fluent query API

The fluent builder and search-text compiler were adapted from the author’s MIT-licensed `laravel-planetscale-tin` package. The original notice follows.

The MIT License (MIT)

Copyright (c) 0x15f <jake@uselayers.com>

Permission is hereby granted, free of charge, to any person obtaining a copy
of this software and associated documentation files (the "Software"), to deal
in the Software without restriction, including without limitation the rights
to use, copy, modify, merge, publish, distribute, sublicense, and/or sell
copies of the Software, and to permit persons to whom the Software is
furnished to do so, subject to the following conditions:

The above copyright notice and this permission notice shall be included in
all copies or substantial portions of the Software.

THE SOFTWARE IS PROVIDED "AS IS", WITHOUT WARRANTY OF ANY KIND, EXPRESS OR
IMPLIED, INCLUDING BUT NOT LIMITED TO THE WARRANTIES OF MERCHANTABILITY,
FITNESS FOR A PARTICULAR PURPOSE AND NONINFRINGEMENT. IN NO EVENT SHALL THE
AUTHORS OR COPYRIGHT HOLDERS BE LIABLE FOR ANY CLAIM, DAMAGES OR OTHER
LIABILITY, WHETHER IN AN ACTION OF CONTRACT, TORT OR OTHERWISE, ARISING FROM,
OUT OF OR IN CONNECTION WITH THE SOFTWARE OR THE USE OR OTHER DEALINGS IN
THE SOFTWARE.
