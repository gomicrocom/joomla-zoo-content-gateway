# ZOO Content Gateway

**Secure AI-powered content management for Joomla & ZOO**

ZOO Content Gateway is an open-source project to make structured website content accessible to AI assistants through a controlled, adaptive gateway.

A website administrator should configure access once, then manage everyday content through natural language in a compatible AI client. The gateway, not the AI, validates requests, enforces permissions and maintains data integrity.

## Project status

Early planning and development. No installable release or public API is available yet. Do not deploy unfinished code to production.

The first milestone is an installable, read-only Joomla extension that discovers ZOO applications, item types, elements, categories and relation capabilities. The reference installation is book1.info; development and write tests take place in an isolated environment before production use.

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

## License

Original project code is intended to be licensed under **GPL-3.0-or-later**. See [LICENSE](LICENSE) for the GPL version 3 text. Third-party components retain their own applicable licenses. Joomla and ZOO are separate projects; this project is not an official product of either.
