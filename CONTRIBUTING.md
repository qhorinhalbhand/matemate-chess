# Contributing to MateMate Chess

Read [the platform checklist](docs/platform.md). Use Joomla 6.2.2 and the newest stable 6.x with behaviour/compat6 disabled in disposable tests. Keep both database jobs and all upgrade tests.

Use [Discussions](https://github.com/qhorinhalbhand/matemate-chess/discussions) for design questions, Issues for reproducible bugs and [SECURITY.md](SECURITY.md) for private reports. Use synthetic or strictly anonymised examples. No production exports, secrets or screenshots with player information.

1. Read [AGENTS.md](AGENTS.md) and [architecture](docs/technical.md). Branch from reviewed main. Add a failing regression test first.
2. Keep tournament rules and published results intact. Check permissions, CSRF, escaping and data minimisation. Include German and English strings. Keep fresh SQL and additive versioned migrations consistent.
3. In a clean checkout with the latest PHP 8.5 patch, SQLite, XML, ZIP, mbstring and Python 3.10+, run the following in Bash.

```bash
set -e
find com_matemate tests -name '*.php' -print0 | xargs -0 -n1 php -l
for test in tests/*.php; do php "$test"; done
python3 tests/release.py
python3 tools/build.py
```

For browser and rating reference tests use a virtual environment, install tools/requirements.txt and run the commands in [.github/workflows/ci.yml](.github/workflows/ci.yml). Integration tests write data. Use a fresh disposable Joomla and database for each version, never a live site. See [release procedure](docs/github.md).

4. Submit a scoped PR with changes, risks, test versions and results, skipped checks and migration notes. Do not publish packages from a branch. By submitting code you agree to distribute it under [GPL-2.0-or-later](LICENSE.txt). Preserve third-party attribution and include licence information for any additions.
