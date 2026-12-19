# Security policy and threat model

Status: design requirements, not an assurance of security. No public endpoint or write capability should be enabled before its security gates pass.

## Security invariants

- Deny by default. No Joomla superuser credentials for AI clients; no generic SQL, shell, filesystem, arbitrary URL fetching or administrative configuration tools.
- Authenticate and authorize every request, including each affected application, type, item, category, field, relationship and destination. Enforce limits on the server, not in client prompts.
- Use TLS and scoped, revocable credentials; validate issuer, audience, expiry and intended client where applicable. Evaluate standards-compliant OAuth for compatible MCP clients. Never log bearer tokens or accept token passthrough.
- Treat all received data and external content as untrusted, including prompt injection. Restrict write permissions to the user's stated scope. Sensitive bulk, destructive or permission-changing operations require independent server-side approval; bind approvals to exact immutable plans.
- Sanitize permitted rich HTML using an allowlist; parameterize queries and use verified ZOO persistence mechanisms.

## Media

Use administrator-controlled destination identifiers, not client-supplied target paths. Default to raster JPEG, PNG and WebP; enforce file-size, decoded-pixel and processing limits; verify actual type, decode and re-encode with maintained libraries. Stage outside the web root, reject executable/active content by default, validate canonical paths, reject symlinks and traversal, use collision-safe server-generated names, and prevent execution in media directories. No overwrites or deletion by default. PDF and other formats require a separate policy. Malware scanning and re-encoding reduce risk but cannot prove a file harmless.

## Isolation and resilience

Standard Joomla mode shares its process permissions; application authorization is not OS isolation. Offer hardened deployment with a separate ingress identity, isolated queue and non-public worker that revalidates authorization and content. Give each identity the minimum required filesystem and database access.

Cap request size, item count, media processing, rate and concurrency. Use idempotency, optimistic concurrency, durable operation journals and verified recovery. Record actor, scope, operation, result, time and correlation ID without unnecessary sensitive content. Provide revocation and emergency disable controls.

## Release gates

Test unauthorized access (including cross-app/category/field/relation), expired/revoked credentials, misleading content and prompt injection, malformed/oversized inputs, path traversal and symlinks, forged file types, image decode limits, SQL injection, XSS, replay, duplicate and concurrent imports, partial failure and recovery. Verify install/upgrade/uninstall and avoid production write tests until isolated tests pass. Review dependencies and perform independent security review before declaring stable.

## Vulnerability reporting

Do not disclose exploitable details, credentials or private installation data in public issues. Use a private vulnerability report if the repository enables it; otherwise request a confidential reporting channel from the maintainer without sharing vulnerability details publicly. The maintainer must establish a private reporting channel before public beta.
