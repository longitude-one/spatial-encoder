# Contributing

## Before starting

For a bug report, include a minimal reproducer, the expected behavior,
and your PHP and dependency versions.

Discuss significant changes in a GitHub issue before implementing them.
Public API, compatibility, architecture, and unresolved standards decisions
require maintainer approval.

## Development

Work on a dedicated branch and keep each contribution focused.

- Follow the configured coding standards.
- Cover behavior changes with tests and add regression tests for bug fixes.
- Update documentation when usage or behavior changes.
- Preserve supported PHP and dependency versions.
- Do not weaken tests or quality rules to make checks pass.

See [Tests](tests/README.md) and [Quality tools](quality/README.md)
for setup and commands.

## Before committing

```bash
composer test
composer quality
git diff --check
```

Review your changes and stage only files related to the contribution.
Do not commit dependencies, local lockfiles, caches, or generated reports.

Use Conventional Commits, with an optional scope:

```text
fix(parser): handle empty input
docs: clarify installation
```

Use the commit types configured in [.versionrc.json](quality/commit-and-tag-version/.versionrc.json).
Run release tooling from the repository root. Start by previewing the release:

```bash
commit-and-tag-version --config quality/commit-and-tag-version/.versionrc.cjs --skip.tag --dry-run
```

With the maintainer's authorization, prepare the release commit, then validate
and tag that exact commit:

```bash
commit-and-tag-version --config quality/commit-and-tag-version/.versionrc.cjs --skip.tag
node quality/commit-and-tag-version/tag-release.cjs
```

The tagging command needs Git, Node.js, PHP 8.4 or newer with `pdo_mysql`, Composer,
Docker with Buildx, and network access. It runs both round-trip suites from the
integration project's current `main` against the local candidate and the other
library's highest published v1 version, including prereleases. The candidate
can stay local throughout validation. Each attempt writes its own JSON evidence
under `build/release/`, recording the candidate, counterpart, resolved dependencies,
suite revision, and environment.

If preparation fails, resolve it before running the tagging command. If the
gate fails, is interrupted, or reports missing evidence, do not publish. If the
release commit already exists, resolve the issue and rerun only the tagging
command to validate the current candidate again. If the candidate changes,
ensure the resulting release commit still has the prepared version and validate
it again. A successful attempt creates the local annotated tag at the tested SHA.

Check that the tag points to the reported candidate before publishing, then
push the release commit and its specific tag through the existing GitHub
publication process. Do not tag manually, repoint a release tag, or push other
tags as part of this release.

## Submitting a pull request

Run the complete checks from the repository root:

```bash
composer check
```

Resolve failures before submitting. In the pull request:

- Link the related issue and explain what changed and why.
- Report the checks performed and their results.
- Highlight compatibility changes and any remaining limitations.

Keep checks passing when updating the pull request.
Contributions require successful CI checks and independent review before merge.
