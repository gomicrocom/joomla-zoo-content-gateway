# Access Profile Engine — 0.2.0-dev.1

This preview is an intermediate step, not an authorization engine. All records are inactive drafts, even when an operation is checked. No access is granted to an external client.

## Scope and storage

- Joomla administrator session, Super Users permission and component manage permission required for both reads and writes. Every profile POST requires a valid Joomla CSRF token.
- Profile name and optional one-line description; unique name; explicit six-operation intent list. Every operation starts unchecked. Deletion and activation are not implemented.
- Version 1 policy JSON always contains state "draft" and empty scopes. Unknown stored policy versions, non-draft state and non-empty scopes are rejected. There is no activation control or authorization API.
- Only the new component-owned table `#__zoocontentgateway_profiles` is written. It stores the policy, identity, optimistic revision, last editor and UTC update time (not a full audit history). Updates compare the submitted revision atomically in SQL. No ZOO/application/category/element database writes, file writes or media transfers.
- Installation and upgrade use idempotent MySQL/MariaDB CREATE TABLE SQL, following Joomla's manifest/schema migration convention. Uninstall removes **this table and its profile drafts only**. Back up before testing. Other database engines are not supported by this preview.
- No private reference configuration is included; no profile is created automatically.

## Isolated acceptance checklist (not yet executed)

Use a clone of the reference installation with verified database and file backups. Do not install this preview or uninstall the existing component on the production reference website merely to test lifecycle behavior.

1. Test both clean installation and update from 0.1.0-dev.2; in the latter case the installer must create the profile table without altering any ZOO tables. Verify the version and old discovery/export.
2. Open Components → ZOO Content Gateway → Access profiles. Confirm the empty list, no external route and absence of any activation control. Create a profile with all boxes unchecked and verify persistence after reloading.
3. Edit the name/description and planned operations; save and reload. Verify the status remains inactive, the revision increments, and no ZOO item or media changes. Confirm a duplicate profile name is rejected. Test a second independent profile.
4. Open the same profile in two browser tabs, save a change in one, then try saving the old revision from the second. The earlier saved data must be retained and the stale edit refused; reopening should show the new revision.
5. Test an ordinary administrator, a logged-out session and a direct frontend request; both listing and saving must be denied. As Super User, remove the hidden form token using DevTools Elements and submit; expect rejection with unchanged table data. Reload after the test.
6. In an isolated test harness, submit malformed operation values, unknown keys, activation attempts, an invalid identifier and a forged revision; check the persisted record is unaffected. Check that corrupt stored policies fail closed. No UI can enable real access.
7. Reinstall/upgrade the same version and verify profile data survives. Uninstall only on the isolated copy and verify the profile table has been removed while ZOO tables, media and item counts are unchanged. Reinstall to verify the empty draft list.
8. Confirm the prior discovery/schema acceptance and verify the outstanding baseline tests from [the first reference test](../discovery/first-reference-test.md).

Automated tests run in CI and cover pure validation, fail-closed policy decoding, ACL and CSRF gate control flow using stubs, and package build. These tests do not execute the Joomla installer, real database API or browser UI. Do not call this a stable release.

## References

- [Joomla manifest SQL install, update and uninstall](https://manual.joomla.org/docs/next/building-extensions/install-update/installation/manifest/#sql)
- [Joomla input](https://manual.joomla.org/docs/next/general-concepts/input/)
- [Joomla database queries and binding](https://manual.joomla.org/docs/next/general-concepts/database/insert-data/)
