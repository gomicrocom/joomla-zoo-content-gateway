# Explicit scope drafts — 0.2.0-dev.2

This version builds on 0.2.0-dev.1. All profiles and scopes remain inactive.
No credentials, external endpoint, authorization evaluator, ZOO item writes,
media upload, directory creation, or publication is implemented.

## Administration workflow

1. Open Access profiles. Create or choose an existing inactive draft.
2. Choose Configure scope and explicitly select a discovered application/type pair.
3. Select categories individually (no recursion, no uncategorized fallback).
4. Select fields individually. Content field kinds are conservative: text, textarea,
   select, date, link, email, country, image and gallery; core item name and tag
   are planned field choices, not automatic permission to create tags or change
   protected system attributes. Complex nested groups, unsupported custom and
   presentation elements, state/access/author controls, and non-raster media
   are not selectable.
5. Select individual native relation targets. Item choices are explicit target
   application/type pairs, constrained by discovered native type restrictions.
   Category choices are explicit target application/category pairs. A future
   evaluator must require independently authorized target scopes and check each
   actual target item/category; these choices alone do not grant target access.
6. Optionally enter an existing relative images/ subdirectory for a selected
   image/gallery field. A local administrator must specify each path; discovery
   hints never become writable destinations. Only straightforward ASCII path
   components are accepted, no root-wide images selection, traversal, symlinks,
   missing directories, absolute paths or URL schemes. No filesystem write or
   upload is attempted. Future media processing must revalidate canonical
   containment, execution policy, write permissions, races, format and size.
7. Save. The scope appears with counts and review status. A profile may have
   independent scopes for different app/type pairs. Removing a scope removes
   only draft configuration. General profile editing preserves scopes.

## Storage and structure drift

The existing component-owned table is unchanged. The policy JSON schema evolves
from 1 to 2; version-one empty drafts are read as empty scopes and rewritten only
on an explicit save. Unknown versions/states/shapes are rejected. Version-two
scopes contain explicit lists of category IDs, element IDs, relation choices,
media destination records and a SHA-256 fingerprint of their selected normalized
discovery metadata (including category ancestry, app/type identity and relation
target identity). Relation choice keys include source field, target app, relation
kind and explicit target type alias/category ID. Media destination IDs derive
from the scoped field and relative path. The path stays in local admin
configuration, never an external API.

Only IDs expressly selected are stored. No automatic expansion when new
categories/types/fields are discovered. A full rendered-catalog fingerprint
rejects outdated form saves. The stored fingerprint checks selected metadata
only; if it no longer matches or a directory is invalid, the UI indicates
review required and does not preselect stale values. A changed label also
triggers review. This is an optimistic metadata check, not a guarantee against
all underlying ZOO changes, especially those not yet normalized by discovery.
The future evaluator and import engine must independently revalidate per request.

Policy limits: up to 24 app/type scopes, 800 entries per selection list and
60,000 serialized bytes to fit the existing TEXT storage. Missing end-of-form
marker rejects a truncated POST. Optimistic profile revision checks apply to
scope saves/removals and general profile edits. The new scope route requires
Super User and component permission; every POST checks the Joomla token before
opening storage.

## Acceptance checklist (not yet executed)

- Upgrade isolated 0.2.0-dev.1 installation with saved draft. Verify version-one
  profile remains available without migration writes, and the prior discovery
  and profile edit work. The first successful save writes version two.
- Choose a synthetic test type and save one explicit category, field, native
  relation and existing image directory. Reload and check exact selections
  and profile revision. Confirm categories/fields not selected are absent.
- Add a second app/type scope, modify profile description, and verify both
  scopes are preserved. Remove one scope; check only that scope is gone.
- Verify a category under an unselected parent is not automatically granted,
  new fields/categories are not auto-selected, and selected metadata changes
  cause review required. Test a stale form and two-tab conflict.
- Deny disallowed fields, unknown categories, forbidden cross-app relations,
  unresolved targets, malformed/oversized/truncated inputs, forged destinations,
  arbitrary/relative traversal/symlink paths, and tokenless or unauthorized
  profile/scope requests. Check no rejected save increments revision.
- In an isolated copy only, check clean install/update/reinstall/uninstall,
  data integrity and unchanged ZOO item and media counts.
- Dark and light mode visual checks; verify long category lists and relation
  accordions. Neither checkbox nor destination selection activates permission.

Automated synthetic tests exercise validation, selected versus unselected
metadata drift, path existence and symlink rejection, legacy policy reading,
serialization, and administrator/token denial control flow with stubs. Actual
Joomla runtime and database behavior for this preview remain to be verified.

References: [PHP realpath](https://www.php.net/manual/en/function.realpath.php),
[PHP is_link](https://www.php.net/manual/en/function.is-link.php).
