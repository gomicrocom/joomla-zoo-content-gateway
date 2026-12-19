# Usability requirements

Complexity belongs in the software, not in the user experience.

## First-run experience

1. Install through Joomla's regular extension manager.
2. Show detected environment and compatibility; explain actionable problems without requiring command-line knowledge.
3. Choose ZOO applications and permission presets (read-only, draft editor, authorized publisher, expert-defined). Defaults are restrictive.
4. Review discovered schema and explicitly approve suggested media destinations. Test access and safety without touching existing content.
5. Connect a compatible AI client using its supported secure authorization flow and test the connection.

A connection may require renewal or administrator action after revocation or configuration changes. One-time setup is a design goal, not a promise for every client.

## Everyday work

Routine authorized read and draft creation should not require additional gateway confirmation. Publication requires an explicit user request and appropriate scope. High-risk bulk edits and destructive actions require an independent approval step. Never silently expand permissions. Do not require users to manually transfer JSON, media files or run shell commands for routine supported workflows.

Return clear success and failure states, item names/IDs where allowed, links where safe, and actionable explanations. Never report an import as complete before verification. Missing ingredient quantities, unsupported fields or ambiguous relations trigger meaningful feedback, not silent guesses.

Provide accessible, Joomla-native administration views, English and German localization, diagnostics and an expert mode. Test with a user unfamiliar with PHP, JSON, MCP or GitHub; observe steps, errors and recovery rather than merely counting clicks.
