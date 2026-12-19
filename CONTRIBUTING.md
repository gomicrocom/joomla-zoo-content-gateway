# Contributing

Development documentation and source identifiers use English; interface localization should begin with English and German.

- Discuss significant architecture changes in an issue or decision record before implementation.
- Use verified Joomla/ZOO integration mechanisms; document assumptions and test applicable versions.
- Keep the core independent of any AI vendor or transport.
- Include tests for positive and negative behavior, especially authorization and malformed data.
- Use synthetic fixtures or explicitly sanitized authorized examples. Never commit real website credentials, database dumps, private configuration or proprietary vendor source.
- Keep original source under GPL-3.0-or-later; retain third-party notices and check that redistribution is permitted.
- Prefer focused changes with clear commit messages and reviewable pull requests.
- Never deploy unreviewed code to production; test on an isolated installation first.
- Report vulnerabilities privately as described in SECURITY.md.

Before a release, record verified compatibility and test results, update documentation and changelog, and test the exact installation artifact.
