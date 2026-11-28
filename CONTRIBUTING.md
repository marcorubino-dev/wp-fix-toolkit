# Contributing

Thank you for your interest in WP Fix Toolkit.

This repository is an early-stage engineering project focused on contracts and safety foundations for controlled WordPress operations. Proposed changes should preserve that focus.

## Before opening an issue

Include:

- PHP and Composer versions.
- The commit or branch you tested.
- Exact reproduction steps.
- Expected and actual behavior.
- Relevant exception messages or test output, with secrets and private data removed.

For security-sensitive reports, do not publish exploitable details or sensitive information in a public issue. Contact the maintainer privately before disclosure.

## Before proposing a change

Discuss substantial changes in an issue before opening a pull request. In particular, coordinate proposals affecting:

- Approval identity, expiry, or consumption.
- Action registration and version resolution.
- Execution ordering and retry behavior.
- Verification semantics and outcome classification.
- Audit events and persistence contracts.
- Compatibility requirements.

Explain the problem, proposed contract changes, failure modes, and migration implications.

## Engineering expectations

- Keep validation, approval, execution, verification, and audit responsibilities distinct.
- Fail closed when authorization or approval cannot be established.
- Do not treat a successful method return as proof that the site state is correct.
- Preserve explicit and conservative handling of unknown outcomes.
- Avoid silent retries of operations with uncertain effects.
- Do not claim atomicity across WordPress, third-party plugins, external services, and database operations.
- Keep contracts typed, narrow, and independently testable.
- Avoid introducing production claims for process-local or test-only implementations.

## Tests and validation

Install development dependencies and run:

```bash
composer install
composer validate --no-check-publish
composer test
```

The GitHub Actions workflow runs the configured unit test suite across its PHP matrix. Describe any additional tests and any limitations of your local environment.

## Pull requests

A pull request should include:

1. The problem and motivation.
2. The contracts or components changed.
3. Relevant failure scenarios considered.
4. Tests performed and their results.
5. Compatibility implications and remaining limitations.

Keep each change focused. Do not combine unrelated refactoring with behavior changes.

## Scope and review

The project is not yet a production-ready repair plugin. Contributions should not imply that a production administrative interface, durable approval storage, or a catalogue of safe repair actions exists.

The maintainer may request changes, defer a proposal, or close a contribution that does not fit the current design direction. Opening a pull request does not imply acceptance or a release commitment.

Licensing and contributor terms for submitted contributions will be clarified with the maintainer as needed; please do not assume that opening a pull request changes the license of your work.
