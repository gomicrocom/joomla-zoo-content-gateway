# First reference installation test — 0.1.0-dev.1

Date: 2026-12-19

## Observed results

- The administrator installed and opened the component in the reference Joomla 6.2.2 installation; the German UI and application list rendered.
- The administrator successfully downloaded a JSON discovery document.
- The exported document validated without errors against the checked-in Draft 2020-12 JSON schema.
- Comparing it with the corresponding private type-definition archive: six application instances, nine scoped types, 267 top-level fields. Every configured field identifier and kind was present; no additional fields or duplicate field IDs within a type. Display labels matched, and all ten select fields retained their option labels and values.
- The export includes 554 categories. Category IDs were unique within each application, every non-null parent resolved within the application, and no parent cycle was found. Category completeness has not yet been checked against an independent live database count.
- All 90 content-field repeatability and multiplicity checks matched the supplied metadata (90 checks each).
- Twelve relation definitions were detected: one explicit authorized target, eleven unresolved. Six unresolved relations have configured type hints, but the current adapter deliberately suppresses them without a verified target application. Verify ZOO's default target behavior before resolving them.
- Twenty media definitions exposed configured-hint status only; no approved destination or verified byte limit was inferred.
- One custom element was flagged unsupported. All other fields are marked partial in this preview. No claim of import or persistence support follows from discovery.

## Outstanding

Verify native relation defaults, media policy and limit semantics. Perform isolated permission-denial, direct frontend/API access attempts, CSRF denial and uninstall/upgrade checks; verify no ZOO content mutations. Verify category completeness independently. Do not enable write permissions or external routing.

No raw export, private field identifiers, category names, paths, or vendor source included here. These are observations from a single test installation, not a general compatibility or security guarantee.

## Second reference export — 0.1.0-dev.2

Date: 2026-12-19. The administrator installed the update and supplied a fresh export. Validation against the revised JSON schema produced zero errors. All six application instances, nine scoped types, 267 top-level fields and 554 categories were preserved. All twelve relation definitions match the corresponding private source configurations and inspected native selector semantics: eleven context-default targets and one explicit target; cardinality and type hints matched expectations. A full document comparison found 41 leaf changes, all confined to relation metadata and cardinality; no other differences. This confirms metadata discovery, not relation import or permission enforcement.

Outstanding acceptance tests: denied administrator access, unauthenticated and frontend/API access, CSRF protection for export, category completeness against an independent count, effective media constraints, install/upgrade/uninstall checks on an isolated copy, and verification of no ZOO-content mutations. The update and successful export are observed; do not claim stable release or complete security testing yet.

## Access-control checks — 0.1.0-dev.2

Date: 2026-12-19. Administrator-provided screenshots show a 404 (invalid display controller) for the frontend component request and a 403 (no permission) for an authenticated Joomla user assigned only the Administrator group, not Super Users. No discovery metadata was displayed in either tested response. The component menu is visible to the restricted administrator; the actual operation is denied. These checks do not prove that all routes or sessions are protected. Logged-out administrator access, tokenless export rejection, and isolated uninstall/upgrade and data-integrity tests remain pending.

## Export token and logged-out access checks — 0.1.0-dev.2

Date: 2026-12-19. With an authenticated Super User session, the administrator submitted the normal export form after removing its hidden CSRF token in the browser. The Joomla error page displayed 403 and explicitly reported an invalid security token; no JSON export was received. Earlier manual fetch probes returned 200 HTML and were inconclusive; the actual form submission is the evidence for token rejection. The administrator also confirmed that opening the direct backend component URL in an unauthenticated incognito session displayed the Joomla login form. Together with the successful normal export and previous denied-access checks, these results complete the planned manual browser access checks for this preview. They do not establish comprehensive route or API security. Isolated uninstall/upgrade and data-integrity tests, independent category count and effective media constraints remain outstanding. Do not uninstall on the live reference installation merely to test cleanup.
