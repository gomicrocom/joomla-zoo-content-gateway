# Type definition findings

Status: observations from a private reference installation; not a specification of all ZOO versions. Original configuration files, identifiers, paths, option values and private metadata are deliberately excluded.

## Observed structure

- Type definitions are JSON objects with a display name and an element map keyed by identifiers. Additional top-level metadata may exist.
- Application definition directory and type alias form a definition identity; neither the type alias nor element identifier alone is globally unique. Runtime identity additionally requires the application instance ID.
- Standard item metadata and computed/presentation elements coexist with content elements. Discover and classify them, but never infer write authorization from their presence.
- Element parameter sets vary by element type. Some booleans are represented as strings ("0"/"1"); absent is distinct from false.
- Select options can be an object with numeric string keys; labels and stored option values are separate, and values may be strings that look like numbers. Preserve their types.
- Repeating text/textarea and repeating groups are distinct. Group child definitions can have numeric keys and their own element type. Recurse through supported metadata and preserve order, but distinguish metadata discovery from supported persistence.
- Related-item definitions may provide app_id, selectable_types and ordering; these keys can be absent or empty. Actual defaults and target restrictions need runtime verification. Related-category elements use a separate configuration shape.
- Media configuration can specify directory, upload_directory, upload extensions and maximum upload size. These are hints, not an approved destination or authorization. Units and defaults must be verified against the runtime.
- Custom elements and unknown metadata must be handled without assuming a compatible storage format.

## Discovery contract requirements

1. Resolve instance -> application definition -> type via verified ZOO mechanisms; do not treat all installed definition directories as active applications.
2. Return logical identity, labels, supported element kind, multiplicity, allowed options and relation/media hints where known. Report unknown and unsupported explicitly.
3. Do not treat field descriptions as executable validation rules. Requiredness and stored-value encoding must be established from actual element behavior or explicit administrator policy.
4. Allowlist metadata per element kind. Never dump complete configs: some element types have credential-bearing parameters, and custom descriptions may contain sensitive or untrusted text. Redact unknown parameters; do not expose absolute paths or internal credentials.
5. Distinguish content fields, system metadata and computed/display-only elements. A future write adapter must explicitly support a field and independently authorize it.
6. Build synthetic fixtures for alias/identifier collisions, string booleans, numeric-key option objects, repeatable groups, absent relation targets, custom types, media hints and sensitive unknown keys.

## Planned implementation order

- First: normalized read-only metadata for core item fields, text, textarea, select, image and related items/categories, while detecting all other element types.
- Next: nested groups, links, date, gallery, download/media and further element types as validated.
- Later: content import adapters; no content persistence belongs to milestone 0.1.0.

## Still to establish

Runtime application instance mapping, category hierarchy, actual related-item semantics, Joomla ACL integration, requiredness, storage formats, media units and effective upload constraints. Type definitions alone cannot establish these. Inspect the existing importers and the installed ZOO integration APIs before implementing production behavior.
