# Project instructions

Read README.md, ROADMAP.md, ARCHITECTURE.md, SECURITY.md and USABILITY.md before implementing changes.

- The active development milestone is 0.2.0: administrator-only access profiles, with 0.2.0-dev.4 limited to inactive drafts, explicit scopes, hypothetical access simulation and local client structure projection. Discovery remains read-only; no public API, profile activation, or ZOO content mutation. Outstanding 0.1.0 isolated acceptance gates remain required.
- Do not assume undocumented ZOO element storage or Joomla API behavior; inspect the relevant runtime/source and official documentation. Do not redistribute proprietary vendor code.
- Keep security, reliability, adaptability and usability equally important. Fail closed on unknown data or authorization.
- Do not commit credentials, production dumps, private installation configuration or customer content. Use synthetic fixtures.
- Keep source and documentation in English; plan German and English UI localization.
- Add tests, especially negative cases, and report untested compatibility honestly.
- Do not deploy or perform production writes without explicit authorization and successful isolated tests.
- Original project code is GPL-3.0-or-later; use SPDX identifiers for source files.
