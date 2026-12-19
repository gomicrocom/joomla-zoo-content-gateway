# ZOO Content Gateway

**Secure AI-powered content management for Joomla & ZOO**

ZOO Content Gateway is an open-source project to make structured website content accessible to AI assistants through a controlled, adaptive gateway.

A website administrator should configure access once, then manage everyday content through natural language in a compatible AI client. The gateway, not the AI, validates requests, enforces permissions and maintains data integrity.

## Project status

Development previews are available through GitHub Actions; no stable release or public API is available. Do not deploy unfinished code to production.

The 0.1.0-dev.2 preview has passed reference discovery and manual access-denial checks. Isolated lifecycle and data-integrity acceptance remain outstanding. The 0.2.0 development milestone adds access profiles before the import engine. The first preview stores **inactive profile drafts only**; the second adds explicit discovered app/type scopes and local image destination drafts; the third evaluates hypothetical requests against these inactive drafts with a permanently blocked execution result; the fourth adds a local, scope-filtered AI structure preview and more specific refusal diagnostics. No ZOO mutation or public API is introduced. The reference installation is book1.info; install and write tests must take place in an isolated environment before production use.

## Principles

- **Security:** least privilege, deny by default, independently authorized operations.
- **Reliability:** deterministic validation, idempotency, auditable changes and defined recovery.
- **Adaptability:** discover existing content structures; map supported element types through adapters.
- **Usability:** configure once, then use natural language for routine authorized work.

> The AI understands the intention. The Gateway enforces the rules. The human remains in control.

> Never trust the AI. Trust only validated and authorized operations.

> Complexity belongs in the software, not in the user experience.

## Proposed architecture

A Joomla administration component exposes local schema discovery. A reusable import engine will handle validation, field mapping, relations and media. A later authenticated HTTPS API and optional MCP integration will expose narrow capabilities to compatible AI clients. An optional isolated worker will support hardened deployments.

The target reference stack is Joomla 6.2, ZOO 4.1 and PHP 8.3. Compatibility must be verified against actual installations; these are development targets, not current supported versions.

## Documentation

- [Roadmap](ROADMAP.md)
- [Architecture](ARCHITECTURE.md)
- [Security and threat model](SECURITY.md)
- [Usability](USABILITY.md)
- [Contributing](CONTRIBUTING.md)
- [Changelog](CHANGELOG.md)
- [Access profile preview](docs/profiles/preview.md)
- [Scope preview](docs/profiles/scopes-preview.md)
- [First profile runtime observations](docs/profiles/reference-test-dev1.md)
- [Scope runtime observations](docs/profiles/reference-test-dev2.md)
- [Access simulation preview](docs/profiles/simulation-preview.md)
- [Simulation runtime observations](docs/profiles/reference-test-dev3.md)
- [First client connection design](docs/connection/first-connection.md)

## License

Original project code is intended to be licensed under **GPL-3.0-or-later**. See [LICENSE](LICENSE) for the GPL version 3 text. Third-party components retain their own applicable licenses. Joomla and ZOO are separate projects; this project is not an official product of either.
