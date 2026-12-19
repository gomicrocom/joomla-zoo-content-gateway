# ZOO adapter: source review and discovery contract

Status: design confirmed against supplied installed source files, not yet exercised in a running Joomla administrator request. No third-party source is included.

## Read-only native entry points

- Existing sitemap integration uses the ZOO bootstrap at JPATH_ADMINISTRATOR/components/com_zoo/config.php and App::getInstance('zoo'). Verify the Joomla administrator context before using it.
- ApplicationHelper::getApplications() enumerates persisted application instances through the application table. Application::getGroup() resolves the definition group; Application::getTypes() enumerates types in that definition and returns Type objects keyed by alias. Type::getName() provides the display name.
- CategoryTable::getAll(application ID, published flag, item count flag, user) obtains scoped categories; Application::getCategories() and getCategoryTree() are convenience methods that cache results without distinguishing every filter. Do not reuse differently filtered cached results across scopes. Avoid item counts for discovery. The category table exposes ID, parent, name, alias and publication state.
- Type exposes configured metadata through its configuration and getElementConfig(identifier). Its getCoreElementsConfig() loads core definitions and dispatches an event. getElements()/getCoreElements() instantiate element classes, and unavailable custom elements may be omitted. Prefer inspecting configuration metadata without instantiating element objects. Keep configured but unsupported fields visible.
- Application table find() filters by canManage() in administrator context. This is not sufficient for gateway authorization on its own; enforce explicit Joomla component ACL and application management checks. Do not expose discovery through a public endpoint.

Application/category initialization and core configuration events can invoke installed extension listeners. Read-only intent is not proof that arbitrary plugins are side-effect-free. Test on an isolated copy with the actual extensions installed.

## Proposed adapter boundary

The following are Gateway-owned logical operations, not vendor API names:

- listApplications(): authorized instance references (integer ID, alias, label, definition group).
- listTypes(application ID): type aliases and labels scoped to the authorized instance.
- listFields(application ID, type alias): normalized metadata including known, partial or unsupported status.
- listCategories(application ID): flat authorized category list with parent IDs.
- discover(): assemble the versioned export only from authorized data.

The adapter must resolve application IDs and type aliases from enumerated objects, never from caller-supplied paths. Avoid raw vendor configuration serialization. The normalized JSON document is defined by [discovery.schema.json](../../schemas/discovery.schema.json); [synthetic example](../../examples/discovery.example.json). This is a provisional 0.1.0 contract, not an API endpoint. Missing information uses null or an explicit status, never a false certainty. For media, export only policy identifiers and verified constraints; a configured path is not approval. Do not expose actual media paths to a future remote client by default. Known metadata does not imply writable field support.

Schema validation is structural, not authorization. The adapter must separately check cross-reference scopes, uniqueness, hierarchy cycles and semantic consistency. The local administrator view should display clear warnings for incomplete discovery, unknown types or unresolved relations.

## Verification remaining

Confirm administrator bootstrap and extension compatibility, data-object access shape, category access restrictions, core configuration event effects, relation default behavior, requiredness, media limit units, and install/upgrade/uninstall. No working Joomla component or production integration is claimed by this document. First implementation must focus on local administrator access only; no content writes, public routing or external requests.

## Relation selector semantics (dev.2)

Source inspection confirms that an empty related-item application selection uses the source type's application; related-category selection and submission validation use the source application. Item selection accepts multiple IDs; category selection uses `multiselect` (default false). Explicit allowed target IDs and context defaults are separate statuses. Unknown or unauthorized targets remain unresolved, and an explicit unauthorized target never falls back to the source. An empty type list means no explicit type restriction, not permission to relate arbitrary items. The native item submission validator checks types but does not independently enforce the target application in the inspected method; the future importer must enforce application, type, ACL and concrete item identity itself. Item and category values are lists under `item` and `category` respectively; persistence must still be verified separately. No vendor code or production configuration is included.
