# Contributing to PQC Tracker

Thanks for helping. Bug reports, fixes and new features are all welcome, on GitHub at
[TekStacks/PQC-Tracker](https://github.com/TekStacks/PQC-Tracker).

## Reporting a bug or asking for a feature

Open an issue on [GitHub](https://github.com/TekStacks/PQC-Tracker/issues). For a bug, say which version you run (the
footer shows it once you sign in), what you did, what you expected and what happened instead. Logs and screenshots
help; remove anything private from them first, such as host names, addresses and scan results.

Search the open issues before you file, and add to an existing one rather than opening a second.

A security problem never goes in a public issue. [SECURITY.md](SECURITY.md) says how to report one privately.

## Submitting a change

1. For anything larger than a small fix, open an issue first and say what you plan, so nobody builds the same thing
   twice and the approach is agreed before you spend the time.
2. Fork the repository and make your change on a branch of your fork.
3. Match the style of the code around your change, and format the PHP with `vendor/bin/pint`.
4. Keep each commit to one change with a one line subject.
5. Open a pull request against `main`. Say what it changes and why, and link the issue it addresses.

## The contributor license agreement

Before a pull request can be merged, its author signs the [contributor license agreement](CLA.md) (CLA), once. The first
time you open a pull request, a bot comments on it with a link to the agreement and the sentence to reply with;
replying with that sentence signs it, and covers every later pull request too.

The agreement grants Lithium Holdings, LLC, which holds the copyright in PQC Tracker, a copyright license to your
contribution and a patent license to any of your patents it needs, with the right to relicense your contribution under
other terms. You keep the copyright in your work. If you contribute on behalf of your employer, the
[corporate version of the agreement](CLA-CORPORATE.md) is signed by someone who can sign for them.

## What happens next

The test suite is not part of this repository. A maintainer reads the change, then either takes it into the
development repository, where the tests run, or replies with what should change. A change taken in arrives here with
the next release.

## License

By contributing you agree that your contribution is licensed under the GNU Affero General Public License, version 3
or later, as the rest of PQC Tracker is.
