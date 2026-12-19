# Development preview

Version 0.2.0-dev.1 is a Joomla administrator-only development preview, not a production release. It has no public API, no ZOO content writes and no media uploads. It creates and writes only its own profile table using MySQL/MariaDB installer SQL; uninstall removes that table and profile drafts. It limits discovery to Joomla super administrators who have the component management permission and can manage the individual ZOO application.

Build from the repository root with `python3 tools/build.py`. Run PHP 8.3 syntax checks on every PHP file and execute `php tests/field-normalizer.php`, `php tests/profile-draft.php` and `php tests/profile-page-gates.php` before installing. Verify exact Joomla/ZOO compatibility on an isolated copy, not production.

Install the built ZIP using the Joomla extension manager. Open Components → ZOO Content Gateway, expand applications and download the metadata JSON. Verify the output against schemas/discovery.schema.json. Check missing ZOO, access denial for non-super-administrators, unknown/custom fields, unresolved relation targets and compare the actual application/category/type counts. Verify uninstall leaves ZOO and its content intact. Display currently lists categories with parent identifiers rather than a nested tree. The relation metadata describes native selection scope and cardinality, not write authorization; media metadata is partial; no destination approval or effective runtime validation is implemented.

See [profile preview test instructions](profiles/preview.md) for the new storage and UI checks.

Known open questions: Joomla administrator-only manifest integration, exact runtime metadata array shapes, native ZOO initialization events and authorization behavior. These need actual Joomla execution; no release claim is made until verified. The component follows the documented Joomla MVC service-provider approach (https://manual.joomla.org/docs/next/building-extensions/components/component-development-tutorial/step01-basic-component/) and explicit ACL checks (https://manual.joomla.org/docs/next/general-concepts/acl/acl-permissions/).
