# Access simulation — 0.2.0-dev.3

This preview introduces a local, deterministic dry-run checker for the current
inactive draft. It is not the production authorizer. It cannot grant effective
access, issue a token, read actual ZOO item contents, or perform an import.
No profile or database changes are made by a simulation; no media writes.

## Use

Open Access profiles → Access simulation on an existing profile (or from the
profile's scope screen). Pick an actual discovered application/type pair and
an operation. Select the hypothetical categories/fields/target and run the
simulation. Values outside the selected scope are available for negative tests.
The result displays each evaluated check and either a match to the inactive
draft or a refusal. The actual execution remains blocked in both cases.

## Prospective model

The request is an explicit hypothetical single-item operation, or a subset of
metadata for structure reads. Every request is evaluated against a freshly
discovered catalog and the stored profile read from the component's own table.

- Exact revision, supported operation, selected operation intent, discovered
  application/type, rendered-catalog fingerprint, saved scope and selected
  metadata fingerprint must all match. Missing, stale or unknown states deny.
- Every selected source category and field must be explicitly present in the
  source scope. No ancestor inheritance, wildcard or empty-list-as-all.
- Content create/read require an explicit nonempty category set and one or more
  requested fields or a relation. Structure read is restricted to an explicitly
  requested nonempty metadata subset (categories, fields or relation).
- Content update requires both the complete hypothetical before/after category
  membership, plus a field/relation change or category change. Both sets must
  be within scope. Publication is a separate operation and accepts no
  field/relationship/media edits; deletion is unsupported.
- One optional relation per simulation. The exact native source-field/target
  choice must be stored and currently available. Item relations also require
  a current independent target app/type scope; non-metadata operations require
  target read intent and a nonempty full hypothetical category set for the
  target item, all within the target scope. Category relations require an
  explicit selected target category in the same app's source scope. There is
  no implicit target item access.
- Media upload is separately checked. It requires source item categories,
  selected image/gallery field, explicit upload operation intent and exact
  stored destination ID for that field in the scope. The current scope check
  revalidates the configured local directory. No client path is accepted and
  no content format, file size, writability or upload processing is verified.
- A malformed, incomplete, oversized, stale or unsupported request cannot
  match. Unknown checks cannot pass. The result type has a constant false
  effective-access flag. Every POST is token-protected and the route is
  Super User-only; no generic endpoint or public API.

The category lists are hypothetical complete memberships entered by the
administrator for test purposes. They MUST NOT later be accepted as proof
of an existing item's categories, state, identity, ownership or visibility.
Production item reads, updates, publication and relation resolution must
independently retrieve actual state, validate full old/new memberships, verify
actual access and client identity, confirm content validity, and recheck
preconditions at commit. A matching draft is not a valid recipe or a permission
to upload/publish. Activation is intentionally absent.

## Acceptance tests

1. Upgrade an isolated installation preserving a version-two profile and
   its revision. Verify no schema changes and unchanged old profile features.
2. Simulate draft creation with one selected category and field. Expect
   draft match, execution blocked. Compare revision before/after.
3. With the same draft simulate unselected category, field, application/type,
   and separate publication/delete operations. Expect refusal with a specific
   failed check. Test empty lists.
4. Simulate an exact approved relation, with all target item categories selected
   in the independent scope. Then try an unapproved target/category. For
   metadata-only relation requests do not supply hypothetical item categories.
5. Test an exact approved media destination, then a mismatched or unknown
   destination ID. Upload operation must also be selected in the draft.
6. Open a simulation form; change profile settings in another tab; old
   revision must be refused. Change selected discovery metadata on the
   isolated copy and reopen; stale scope must be refused.
7. Deny direct route access without Super User permission, and submit a
   tokenless POST as Super User. Confirm no revision or content change.
8. Finish isolated installation lifecycle and data-integrity tests from
   the earlier milestones.

CI includes synthetic positive and negative tests for these policy rules,
including fake database preservation tests and controller gate stubs.
They do not run Joomla or inspect actual items. No claim of production
security, authorization completeness or full UI acceptance is made.
