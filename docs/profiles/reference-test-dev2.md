# Reference runtime observations — 0.2.0-dev.2

Date: 2026-12-19. Joomla 6.2.2 / ZOO 4.1.68, live reference installation.

- Update retained all six detected applications and the existing inactive profile.
- The active navigation control was readable in the dark admin theme.
- The scope form displayed the actual application's category ancestry, field labels and kinds.
- An explicit one-category/six-field scope was saved and displayed with zero relation and image destinations and matching-structure status. The administrator confirmed the subsequent exact relation target save (one relation) and existing image-directory configuration (one destination).
- A traversal-shaped invalid relative directory was refused. Reopening the scope showed the original valid directory unchanged. The revision after that rejected save was not explicitly reported.
- Editing and saving general profile settings retained the scope counts (1 category, 6 fields, 1 relation and 1 image destination).

These were configuration-only checks. No external access or content authorization was activated. The observed outcome is not proof of actual content or media authorization enforcement, nor a complete security audit. No installation-specific category identifiers, filesystem paths, user content or screenshots are included.

Outstanding: isolated install/reinstall/upgrade/uninstall and ZOO data-integrity comparison; a second independent scope, explicit scope removal, metadata-drift and stale-form tests; unauthorized scope endpoint and tokenless scope POST runtime tests; other malformed/cross-scope/path tests. Automated tests cover synthetic cases, not all actual Joomla behavior. Keep the branches as previews, and no ZOO/FS writes.
