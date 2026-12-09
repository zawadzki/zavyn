# Contributing to Zavyn

Thank you for helping. Zavyn is a small, free project, so focused changes are the easiest to review and merge.

## What is welcome

- Bug reports with steps to reproduce (WordPress and PHP version, which Zavyn plugins are active, what you expected).
- Fixes for bugs, accessibility problems, PHP or WordPress compatibility, and translations.
- Small improvements to existing features, documentation and tests.
- New features: open an issue first, so we can agree on the scope before you write the code.

Security problems are not reported in issues: see [SECURITY.md](SECURITY.md).

## Set up

You need PHP 8.1 or newer with Composer, Node.js with pnpm 9 (`npx pnpm@9` works without installing it) and, for the
smoke test and the demo, Docker.

```sh
composer install
npx pnpm@9 install
npx pnpm@9 build
```

The four plugins are in `packages/` (`core`, `security`, `admin-theme`, `content-builder`). Front-end sources are in
each package's `assets/src`; `npx pnpm@9 build` compiles them into `assets/dist`, which is committed. `scripts/demo.sh
start single` gives you a local site with the plugins (see the [README](README.md#demo)).

## Before you open a pull request

Run the gate and make sure it passes:

```sh
scripts/check.sh                        # quick: changed PHP files, tsc, build, self-tests, PHPUnit, readme and docs checks
scripts/check.sh --all --php81 --smoke  # full: every PHP file, PHP 8.1 in Docker and the live WordPress smoke test
```

- Add or update a test for what you change: a PHPUnit test in `tests/unit`, an assert-based self-test in
  `scripts/*-selftest.php`, or a step in the smoke test (`scripts/smoke/`).
- Keep the existing style: `declare(strict_types=1)`, small final classes, WordPress escaping and sanitizing at the
  edges, `.editorconfig` for whitespace. No new dependency for a few lines of code.
- User-facing text goes through the plugin's text domain. When you change strings, regenerate the plugin's `.pot`
  (`wp i18n make-pot . languages/zavyn-<plugin>.pot --ignore-domain` in the package folder) and update the Polish
  `.po` and `.mo` if you can.
- Add a line under `## [Unreleased]` in `CHANGELOG.md` for anything a site owner would notice.
- The plugins must not call external services on their own. `scripts/privacy-selftest.php` fails on a new outbound
  call or external host; if one is really needed, add it there with its reason and describe it in the readme's
  External services section.

## Commits and review

- One focused change per pull request, with a short description of what and why, and how you tested it.
- Commit messages follow [Conventional Commits](https://www.conventionalcommits.org/): `fix(security): ...`,
  `feat(core): ...`, `docs: ...`, `test: ...`, `chore: ...`.
- A maintainer reviews every pull request. Expect questions; changes are merged once the gate passes and the review
  is done.

## Licence

By contributing you agree that your contribution is licensed under GPL-2.0-or-later, the licence of the project.
