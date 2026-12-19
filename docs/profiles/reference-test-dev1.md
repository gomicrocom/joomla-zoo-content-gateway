# Reference runtime observations — 0.2.0-dev.1

Date: 2026-12-19. Joomla 6.2.2 / ZOO 4.1.68 reference installation. The administrator reported creating a complete site and database backup before upgrading the live reference installation. This was not an isolated lifecycle test.

- The upgraded component displayed all six previously detected application instances, and both navigation routes rendered.
- The administrator created an inactive draft with three operation intents. It appeared in the list at revision 1 with a successful save message.
- Editing its description preserved the three-intent count and advanced the revision to 2.
- On a later two-tab test, the first edit was saved and the stale edit was refused with the expected conflict warning. The saved first edit remained visible with revision 5; the administrator confirmed additional successful saves explained the revision count. Opening/cancelling did not increment revision.
- A user with only the Administrator role received 403 when opening the profile route.
- As Super User, a tokenless submission to the profile route displayed 403 with the invalid-security-token message. The post-rejection revision was requested but not explicitly reported.
- The active navigation button had poor contrast in the dark administration theme; correct this in the next preview.

No private profile data or raw screenshots are included. These observations do not establish complete security or data integrity. Clean install, same-version reinstall, uninstall, full post-operation data-integrity comparison, duplicate-name and malformed-request runtime tests, and logged-out/frontend checks against the new profile route remain outstanding. Keep all profiles inactive and do not enable content writes or external access.
