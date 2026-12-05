# Contributing

Implement behavior independently from the public TinQL documentation. Do not copy Lead implementation code, its grammar, or its fixtures into this MIT project. Keep independently authored reproductions small and explain their expected behavior.

Run `composer test`, `composer fuzz`, and `composer lint`. Add a regression when changing parsing, analysis, or span evaluation. Parser changes must preserve structural AST roundtrips. Matching changes need both positive and negative examples, including original offsets when relevant.

Run `composer differential` against an isolated Lead database for behavioral changes. Record the reference version/image digest, input, and result for disagreements. The differential command must retain its nonzero exit on disagreements. Do not add an allowlist to obtain a passing release check.

Before v1, complete the compatibility checklist and repeat the same corpus against a hosted TIN test branch. Publishing the GitHub repository, Packagist registration, and release tags are separate release actions.
