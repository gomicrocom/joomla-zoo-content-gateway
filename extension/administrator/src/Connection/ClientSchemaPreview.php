<?php
// SPDX-License-Identifier: GPL-3.0-or-later
declare(strict_types=1);

namespace Gomicrocom\Component\Zoocontentgateway\Administrator\Connection;

use Gomicrocom\Component\Zoocontentgateway\Administrator\Profile\ProfileDraft;
use Gomicrocom\Component\Zoocontentgateway\Administrator\Profile\ScopeCatalog;

/** Local hypothetical response only. Never authenticates or authorizes an external caller. */
final class ClientSchemaPreview
{
    public function build(ProfileDraft $profile, ScopeCatalog $catalog, string $root): array
    {
        if ($profile->id < 1 || $profile->revision < 1 || $profile->scopes === []
            || !in_array('structure.read', $profile->operations, true)) {
            throw new \InvalidArgumentException('No structure read draft');
        }
        // Fail the entire preview if a stored scope cannot be revalidated.
        foreach ($profile->scopes as $scope) {
            if (!$catalog->matches($scope, $root)) {
                throw new \UnexpectedValueException('Stale scope');
            }
        }

        $scopes = [];
        foreach ($profile->scopes as $scope) {
            $choices = $catalog->choices($scope->key());
            $categories = [];
            foreach ($scope->categories as $id) {
                // Never expose the label or ID of an unselected parent.
                $trail = $choices['categories'][$id]['metadata'];
                $leaf = $trail[array_key_last($trail)];
                $parent = $leaf['parent_id'];
                $categories[] = ['id' => $id, 'label' => $leaf['label'],
                    'parent_id' => in_array($parent, $scope->categories, true) ? $parent : null];
            }
            $fields = [];
            foreach ($scope->fields as $id) {
                $field = $choices['fields'][$id];
                // Whitelist individual properties. Do not copy raw discovery objects.
                $fields[] = ['id' => $id, 'label' => $field['label'], 'kind' => $field['kind'],
                    'repeatable' => self::flag($field['repeatable'] ?? null),
                    'multiple' => self::flag($field['multiple'] ?? null),
                    'required' => self::flag($field['required'] ?? null)];
            }
            $relations = [];
            foreach ($scope->relations as $token) {
                [$field, $app, $kind, $target] = explode(':', $token);
                if ($kind === 'item') {
                    $targetScope = $profile->scope($app . ':' . $target);
                    if ($targetScope === null || $targetScope->categories === []) continue;
                    $relations[] = ['field_id' => $field, 'label' => $choices['relation_fields'][$field],
                        'kind' => 'item', 'target_application_id' => (int) $app, 'target_type' => $target,
                        'target_category_ids' => $targetScope->categories];
                } elseif ($kind === 'category' && (int) $app === $scope->applicationId
                    && in_array((int) $target, $scope->categories, true)) {
                    $relations[] = ['field_id' => $field, 'label' => $choices['relation_fields'][$field],
                        'kind' => 'category', 'target_application_id' => (int) $app, 'target_category_id' => (int) $target];
                }
            }
            $scopes[] = ['application_id' => $scope->applicationId, 'application_label' => $choices['identity'][0]['label'],
                'type' => $scope->typeAlias, 'type_label' => $choices['identity'][2],
                'categories' => $categories, 'fields' => $fields, 'relations' => $relations];
        }

        // No content, options, paths, destination IDs, raw metadata, client identities or write operations.
        $document = ['schema_version' => '0.1.0', 'preview' => true, 'effective_access' => false,
            'operation' => 'structure.read', 'scopes' => $scopes];
        if (strlen(json_encode($document, JSON_THROW_ON_ERROR)) > 262144) {
            throw new \UnexpectedValueException('Preview exceeds size limit');
        }
        return $document;
    }

    private static function flag(mixed $value): ?bool
    {
        return is_bool($value) ? $value : null;
    }
}
