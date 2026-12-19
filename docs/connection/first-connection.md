# First client connection — staged design

## Stage A: local projection (0.2.0-dev.4)

The Super User-only AI structure preview exercises the prospective disclosure
boundary independently of simulation. It returns a local preview, not
authorization. Explicitly requires structure.read intent and matching current
fingerprints for every stored scope. It emits only selected app/type pairs,
categories, fields and independently scoped relations. Only explicitly scoped
category ancestors are disclosed, and unselected target item types are omitted.
It does not emit item content, field choice options, paths, raw configuration,
media destination IDs, profile names, fingerprints, or write capabilities.
No external route, credentials, effective grants or database changes.

The projection is a conservative first contract, not the final schema:
field choice values, requiredness and element adapter semantics still need
validation against actual ZOO source and carefully selected fixtures.

## Stage B: first authenticated interface (proposed 0.3.0 development)

Do not ship or enable an externally reachable API while the outstanding
isolated lifecycle and integrity tests remain open. The first authenticated
route should expose scoped structural metadata only, not actual items, media
or mutation operations.

Proposed flow: the administrator explicitly approves a separate read-only
connection with a binding to an exact profile revision, scope fingerprint
and dedicated identity, and an explicit expiry. Editing the profile or
changing selected metadata invalidates that connection; never auto-expand.
Client capability choices are restricted to implemented operations. No
Super User credentials, no generic dispatch, no client-supplied role/identity
assertion, no raw filesystem locations. Separate issuance, renewal, revocation
and emergency disable paths. No secrets in chat, links, logs or screenshots.

Prefer Joomla's documented Web Services routing and preserve its component
ACL checks if the exact reference installation supports the chosen integration.
A distinct least-privilege account and explicit component/API permissions
must not grant unrelated API or administration privileges. The gateway must
also independently validate connection binding on every request. Do not
assume core Joomla authentication alone enforces a ZOO scope.

For compatible AI clients, evaluate a maintained OAuth authorization server
and the supported client protocol before selecting the integration. Follow
RFC 9700 including authorization-code + PKCE, exact redirect URI validation,
issuer/audience checks and expiry/revocation requirements. Do not implement
an ad hoc OAuth server. A revocable temporary integration credential may be
considered for a controlled test client only, with a documented threat model,
server-side digest storage, expiration, rate limits and no production enablement.

Use HTTPS, explicit allowed HTTP methods, bounded requests and responses,
no-store, generic external errors, rate limits and redacted audit events.
Never accept tokens in URL parameters. Verify trusted proxy handling.
Apply denial before discovery or storage of item data. Test no credentials,
wrong client/scope/revision/audience, expired or revoked access, traversal,
oversized requests, throttling, stale profile/metadata and unchanged database.
Validate client compatibility; a REST endpoint alone does not connect ChatGPT.

## Primary references to verify during implementation

- Joomla Programmers Documentation, Web Services API:
  https://manual.joomla.org/docs/next/web-services-api/ (upcoming documentation;
  verify against actual Joomla 6.2.2 before implementation)
- OWASP REST Security Cheat Sheet:
  https://cheatsheetseries.owasp.org/cheatsheets/REST_Security_Cheat_Sheet.html
- IETF RFC 9700, OAuth 2.0 Security BCP:
  https://www.rfc-editor.org/rfc/rfc9700.html
