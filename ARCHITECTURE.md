# Architecture (proposed)

## Boundaries

The AI is an untrusted client, not a privileged execution environment. The same deterministic core serves a local administrator/CLI workflow and future authenticated adapters. No model dependency belongs in the import engine.

```mermaid
flowchart TD
  Admin[Local Joomla administrator] --> Core[Gateway core]
  AI[Compatible AI client] --> API[Future HTTPS / MCP adapter]
  API --> Policy[Authentication and authorization]
  Policy --> Core
  Core --> Discovery[Schema discovery]
  Core --> Import[Import and validation engine]
  Import --> Adapters[Element adapters and relation resolver]
  Import --> Media[Media staging and validation]
  Discovery --> Zoo[ZOO integration]
  Adapters --> Zoo
  Media --> Dest[Approved media destinations]
  Core --> Audit[Audit and recovery]
```

## Discovery

Prefer supported Joomla and ZOO APIs. Where necessary, read only specific trusted configuration files through a constrained local adapter. Expose logical metadata: application and type identifiers, stable element identifiers, display names, actual types, supported constraints, category hierarchy and relation targets where available. Unsupported/custom elements are explicitly marked, not guessed. Discovery never executes arbitrary paths or exposes raw PHP, secrets or private item content.

## Profiles and packages

The profile lifecycle starts with inactive, administrator-managed drafts. The first preview stores only a unique name, optional description, explicit operation intents, schema version, empty scopes, optimistic revision and last editor/time in a component-owned table. It provides no credential, effective scope, activation or authorization evaluator. The second preview adds explicit app/type scopes, selected field/category identifiers, exact native relation targets and local image directory definitions. These remain inactive and distinct from import mapping and effective operation authorization. A schema change never expands a scope automatically. The third preview introduces a pure hypothetical evaluator with per-check results and a permanently false effective-access flag. It does not inspect existing items or issue authorization; a later execution authorizer must independently obtain proven item state, client identity and all execution preconditions. The fourth preview exposes a local, explicitly projected prospective read-only schema to the administrator. It never grants access; future authenticated adapters must independently verify connection binding and enforce the disclosure boundary.

A versioned profile maps logical fields to actual ZOO elements, category/identity rules, relation target scopes and administrator-approved media destinations. Profiles are installation configuration, never implicitly changed by an incoming package. Schema fingerprints prevent writes against stale mappings.

A package contains a manifest, structured items and uploaded media references, with content digests (SHA-256). Identity uses a scoped stable alias or external ID, with ambiguity rejected. Distinguish omitted fields from explicit clearing. New items default to unpublished; updates require authorization and a matching version/precondition. Missing categories and relations fail by default rather than creating them implicitly.

## Execution

1. Parse and bound the request; authenticate and authorize its full scope.
2. Validate schema version, element adapters, references, media and duplicates.
3. Produce a change plan without writes to ZOO content; bind any approval to the exact plan, actor and expiry.
4. Recheck authorization and preconditions at execution. Stage media outside the web root.
5. Save validated items, relations and category associations via verified ZOO mechanisms; coordinate media promotion with database changes.
6. Verify committed state and return actual IDs, status and audit reference.

Database and filesystem changes are not a single atomic transaction: use a durable journal, compensation and recovery procedures. Define what is reversible and avoid overwriting unrelated concurrent changes. Retry with an idempotency key; prevent duplicate concurrent imports.

## Deployment

Standard mode runs within Joomla's existing process/security boundary. It is not OS-isolated. The optional hardened mode separates a public adapter and private import worker by OS identity and a bounded queue. The public process has no production database credentials or media write access; the worker independently validates each request. Implementation and actual hosting permissions must be verified.

## Repository boundaries

Public code, schemas and synthetic fixtures belong here. Real installation configuration, content packages, secrets, database extracts and private reports remain local or in a separately authorized private repository.

Initial implementation decisions (Joomla package structure, ZOO APIs, adapter serialization, client authentication and media transfer) remain open until verified against the actual runtime and vendor documentation.
