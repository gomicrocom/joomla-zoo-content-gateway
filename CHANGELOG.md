# Changelog

## Unreleased

- Established project vision, architectural boundaries, security requirements, usability principles and planned milestones.
- Defined 0.1.0 as an installable administrator-only discovery extension without a public API or ZOO content mutation.

- Added provisional administrator-only 0.1.0-dev.1 source, native ZOO adapter, normalized discovery export, English/German view, build script and PHP test/CI configuration.
- The package structure and XML were checked locally; GitHub Actions run #1 passed PHP lint, field normalization tests and development ZIP build/upload. Joomla installation/runtime acceptance tests remain pending.

- 0.1.0-dev.2: resolve native current-application relation selectors, distinguish explicit and context-default targets, preserve allowed type hints and report relation cardinality. Added regression tests for denied and malformed targets. Runtime verification pending.

- 0.2.0-dev.1: add an administrator-only profile draft list/editor in English and German, six explicit planned operation flags (no delete), strict draft validation, versioned profile storage in a component-owned MySQL/MariaDB table, and optimistic revision checks. Add install/update/uninstall SQL for that table only. No active scopes, actual authorization, public API, credentials, ZOO writes or media operations. Isolated Joomla runtime acceptance is pending.

- 0.2.0-dev.2: add separate app/type scope editor with explicit category/field/relations choices, administrator-specified existing raster-image subdirectories, version-two policy JSON with backward reading of version-one drafts, fingerprint review checks and revision-safe scoped edits. Fix active navigation contrast. No profile activation or ZOO writes. See scope preview for limitations; actual Joomla acceptance pending.

- 0.2.0-dev.3: add a local Super User-only access simulation route and deterministic draft matcher. Check profile revision, discovery catalog and selected metadata fingerprints, explicit operation/app/type/category/field/relation/media scopes, and hypothetical before/after category membership. Report individual refusals and permanently block effective execution. Add synthetic policy and gate tests. No new database schema or ZOO content operations; actual Joomla acceptance pending.

- 0.2.0-dev.4: local scope-filtered AI structure preview, concrete category/field refusal diagnostics and type-specific relation target category annotations. Still no public route or effective grants. Record reference simulation results and propose staged first authenticated metadata connection.

No stable software release has been published.
