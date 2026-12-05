An independent MIT PHP TinQL parser and in-process matcher targeting production PlanetScale TIN 1.0.6.

Includes the full operator family, immutable AST and canonical output, minimal spans with original offsets, Unicode 16.0 tokenization, all 18 bundled Snowball stemmers, Rust-dialect regex translation, and document-expanded term weights. No Lead implementation, grammar, or test fixtures were ported.

Validation includes 2,614 matching cases checked against hosted TIN and a pinned disposable reference image, additional production tokenizer/stemmer/offset regressions, official Unicode conformance, 5,280 Rust regex comparisons, and 6,259 optimized-versus-full-evaluator checks. See the repository compatibility notes for production documentation differences and explicit regex resource limits.

Requires PHP 8.2+, intl, and mbstring. Until Packagist registration, install through the VCS repository as described in the README. The attached ZIP contains the runtime source and licensed generated resources; SHA256SUMS covers that ZIP.
