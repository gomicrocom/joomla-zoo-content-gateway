# Roadmap

Milestones are planned, not released. Advance only when the acceptance criteria are satisfied.

## 0.1.0 — Discovery Engine

First installable Joomla administrator extension; no content writes and no public API.

- Inspect actual Joomla/ZOO versions and supported integration mechanisms.
- Discover applications, item types, element identifiers and supported metadata, category hierarchy, relation definitions, and media constraints where explicitly available.
- Distinguish known, unknown, unsupported and manually configured values. Never infer a writable media destination from an existing item alone.
- Provide a machine-readable, versioned schema export and a readable administrator view.
- Enforce administrator ACL and redact secrets, private content and absolute filesystem paths.
- Verify install, upgrade and uninstall on an isolated reference installation. Uninstall must never remove ZOO content or media.
- Verify discovery against representative recipe, quote, comic and editorial types.
- No mutation of existing ZOO content, no network access by discovery, and no external endpoint.

## 0.2.0 — Access Profile Engine

Introduce a separate authorization profile milestone before any content import.

- 0.2.0-dev.1: administrator-only inactive profile drafts, explicit operation intents, versioned storage, create/list/edit, deny-effective-by-default. No credentials or activation.
- 0.2.0-dev.2: explicit allowlists selected from discovery for applications, types, categories, fields, relations and administrator-approved media destination identifiers. New discoveries never expand existing scopes.
- 0.2.0-dev.3: deterministic fail-closed policy evaluation and simulation; test missing, stale, unknown and cross-scope inputs. No content writes.
- 0.2.0-dev.4: local prospective client schema projection, explicit disclosure tests and usability diagnostics.
- 0.2.0: isolated install/update/uninstall, permission-denial, validation, persistence and data-integrity acceptance tests. No external endpoint. Activation is gated on verified enforcement and later authentication.

## Proposed 0.3.0 — First authenticated structure access

After isolated acceptance, introduce a disabled-by-default, explicitly approved read-only connection and a narrowly scoped metadata interface. No item access or content mutation. See [first connection design](docs/connection/first-connection.md). Verify identity, profile binding, revocation, expiry, audit, rate limits and actual client compatibility.

## Proposed 0.4.0 — Universal Import Engine and Secure Content API

Versioned import profiles and packages; element adapters; preflight; explicit create/update semantics; duplicate detection; relation resolution; media staging and recovery; machine-readable reports. First end-to-end recipe test: filled baked apple (Gefüllter Ofenapfel), using verified quantities and an original image. Test only in an isolated copy until approved.

### Secure Content API extension

Narrow typed operations, per-object/field/category authorization, scoped revocable credentials, replay protection, rate limits, audit trail, approval policy and independent execution validation. No generic filesystem, SQL or command access.

## 0.5.0 — AI Connectivity

Verify compatible clients and authentication, schema discovery, media transfer, status reporting and an end-to-end client workflow. Evaluate MCP as an adapter; do not make the core dependent on one AI vendor.

## 0.6.0 — Joomla Integration

Setup wizard, English and German localization, permission presets, safe media policy configuration, diagnostics, updates and optional hardened worker deployment.

## 0.9.0 — Public Beta

Compatibility matrix based on tested versions, negative and adversarial security tests, performance tests, recovery drills, install/update documentation and independent security review before stable release.

## 1.0.0 — Stable Release

An administrator installs and authorizes a compatible client. The user submits a recipe link, the client discovers the schema and prepares verified content and media, the gateway imports a draft, and the client reports the verified outcome. Authorized publication can be requested from the client; high-risk actions require independent approval. No routine SSH, FTP, GitHub, manual JSON or Joomla backend workflow is required. All operations are traceable; access is revocable.

A production release requires verified installation, security, integrity, recovery and usability acceptance criteria.
