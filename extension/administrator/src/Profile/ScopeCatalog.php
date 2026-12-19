<?php
// SPDX-License-Identifier: GPL-3.0-or-later
declare(strict_types=1);

namespace Gomicrocom\Component\Zoocontentgateway\Administrator\Profile;

/** Builds draft choices exclusively from the current, already access-filtered discovery document. */
final class ScopeCatalog
{
    private array $apps = [];
    private const FIELDS = ['text', 'textarea', 'select', 'date', 'link', 'email', 'country', 'image', 'gallery'];
    private const SYSTEM_FIELDS = ['itemname', 'itemtag'];

    public function __construct(array $document)
    {
        if (($document['schema_version'] ?? null) !== '0.1.0' || !is_array($document['applications'] ?? null)) {
            throw new \UnexpectedValueException('Invalid discovery version');
        }
        foreach ($document['applications'] as $app) {
            $id = $app['id'];
            if (!is_int($id) || $id < 1 || $id > 2147483647 || isset($this->apps[$id])) {
                throw new \UnexpectedValueException('Ambiguous application');
            }
            $categories = [];
            foreach ($app['categories'] as $category) {
                $categoryId = $category['id'];
                if (!is_int($categoryId) || $categoryId < 1 || $categoryId > 2147483647 || isset($categories[$categoryId])) {
                    throw new \UnexpectedValueException('Ambiguous category');
                }
                $categories[$categoryId] = $category;
            }
            $types = [];
            foreach ($app['types'] as $type) {
                $alias = ScopeDraft::identifier($type['alias']);
                if (isset($types[$alias])) {
                    throw new \UnexpectedValueException('Ambiguous type');
                }
                $fields = [];
                foreach ($type['fields'] as $field) {
                    $fieldId = ScopeDraft::identifier($field['id']);
                    if (isset($fields[$fieldId])) {
                        throw new \UnexpectedValueException('Ambiguous field');
                    }
                    $fields[$fieldId] = $field;
                }
                ksort($fields, SORT_STRING);
                $types[$alias] = ['label' => $type['label'], 'alias' => $alias, 'fields' => $fields];
            }
            ksort($types, SORT_STRING);
            ksort($categories, SORT_NUMERIC);
            $this->apps[$id] = [
                'identity' => ['id' => $id, 'alias' => $app['alias'], 'group' => $app['definition_group'], 'label' => $app['label']],
                'categories' => $categories, 'types' => $types,
            ];
        }
        ksort($this->apps, SORT_NUMERIC);
    }

    public function targets(): array
    {
        $targets = [];
        foreach ($this->apps as $id => $app) {
            foreach ($app['types'] as $type) {
                $targets[$id . ':' . $type['alias']] = $app['identity']['label'] . ' — ' . $type['label'];
            }
        }
        return $targets;
    }

    private function categoryTrail(int $app, int $id): array
    {
        $chain = [];
        $visited = [];
        while (true) {
            if (isset($visited[$id]) || !isset($this->apps[$app]['categories'][$id]) || count($chain) >= 64) {
                throw new \UnexpectedValueException('Incomplete category ancestry');
            }
            $visited[$id] = true;
            $category = $this->apps[$app]['categories'][$id];
            $chain[] = $category;
            $id = $category['parent_id'];
            if ($id === null) {
                return array_reverse($chain);
            }
            if (!is_int($id) || $id < 1) {
                throw new \UnexpectedValueException('Invalid category ancestry');
            }
        }
    }

    private function categoryChoice(int $appId, int $id): array
    {
        $trail = $this->categoryTrail($appId, $id);
        return [
            'label' => implode(' / ', array_column($trail, 'label')),
            'metadata' => $trail,
        ];
    }

    /** Separate relation choices by individual field and explicit target type/category. */
    private function relationChoices(string $fieldId, array $field): array
    {
        $r = $field['relation'] ?? null;
        if (!is_array($r) || !in_array($r['target_status'] ?? null, ['configured','context_default'], true)) {
            return [];
        }
        $appId = $r['target_application_id'] ?? null;
        if (!is_int($appId) || !isset($this->apps[$appId])) {
            return [];
        }
        $targetApp = $this->apps[$appId];
        $choices = [];
        if ($field['kind'] === 'relateditems' && ($r['kind'] ?? null) === 'item' && is_array($r['selectable_types'] ?? null)) {
            foreach ($targetApp['types'] as $type) {
                $alias = $type['alias'];
                if ($r['selectable_types'] !== [] && !in_array($alias, $r['selectable_types'], true)) {
                    continue;
                }
                $choices[$fieldId . ':' . $appId . ':item:' . $alias] = [
                    'label' => $targetApp['identity']['label'] . ' — ' . $type['label'],
                    'field' => $fieldId,
                    'metadata' => [$field, $targetApp['identity'], $alias, $type['label']],
                ];
            }
        } elseif ($field['kind'] === 'relatedcategories' && ($r['kind'] ?? null) === 'category') {
            foreach ($targetApp['categories'] as $id => $category) {
                $choice = $this->categoryChoice($appId, $id);
                $choices[$fieldId . ':' . $appId . ':category:' . $id] = [
                    'label' => $targetApp['identity']['label'] . ' — ' . $choice['label'],
                    'field' => $fieldId,
                    'metadata' => [$field, $targetApp['identity'], $choice['metadata']],
                ];
            }
        }
        return $choices;
    }

    public function choices(string $key): array
    {
        [$appId, $alias] = ScopeDraft::target($key);
        if (!isset($this->apps[$appId]['types'][$alias])) {
            throw new \InvalidArgumentException('Target not discovered');
        }
        $app = $this->apps[$appId];
        $type = $app['types'][$alias];
        $identity = [$app['identity'], $type['alias'], $type['label']];
        $categories = $fields = $relations = $media = $blocked = $relationFields = [];
        foreach ($app['categories'] as $id => $category) {
            $categories[$id] = $this->categoryChoice($appId, $id);
        }
        foreach ($type['fields'] as $storedId => $field) {
            $fieldId = (string) $storedId;
            $kind = $field['kind'];
            $class = $field['classification'];
            if ($class === 'content' && in_array($kind, ['relateditems','relatedcategories'], true)) {
                $options = $this->relationChoices($fieldId, $field);
                if ($options !== []) {
                    $relations += $options;
                    $relationFields[$fieldId] = $field['label'];
                    continue;
                }
            } elseif (
                ($class === 'content' && in_array($kind, self::FIELDS, true))
                || ($class === 'system' && in_array($kind, self::SYSTEM_FIELDS, true))
            ) {
                $fields[$fieldId] = $field;
                if (in_array($kind, ['image','gallery'], true)) {
                    $media[$fieldId] = $field;
                }
                continue;
            }
            $blocked[$fieldId] = $field;
        }
        ksort($relations, SORT_STRING);
        $choices = [
            'identity' => $identity,
            'categories' => $categories, 'fields' => $fields, 'relations' => $relations,
            'media' => $media, 'blocked' => $blocked, 'relation_fields' => $relationFields,
        ];
        // Detect any change in the rendered choices between GET and POST.
        $choices['catalog_fingerprint'] = ScopeDraft::digest($choices);
        return $choices;
    }

    /** Use current choices, not client metadata, to assemble a policy. */
    public function create(string $key, array $choices, mixed $categories, mixed $fields, mixed $relations,
        mixed $media, string $root): ScopeDraft
    {
        // Even internal callers cannot supply a substituted catalog.
        $current = $this->choices($key);
        if ($choices !== $current) {
            throw new \InvalidArgumentException('Catalog changed');
        }
        [$appId, $alias] = ScopeDraft::target($key);
        $categoryIds = ScopeDraft::categories($categories, true);
        $fieldIds = ScopeDraft::identifiers($fields);
        $relationIds = ScopeDraft::identifiers($relations, true);
        if (!is_array($media) || count($media) > ScopeDraft::MAX_SELECTION) {
            throw new \InvalidArgumentException('Invalid media destinations');
        }
        $selected = ['identity' => $current['identity'], 'categories' => [], 'fields' => [], 'relations' => [], 'media' => []];
        foreach ($categoryIds as $id) {
            $selected['categories'][$id] = $current['categories'][$id]['metadata'] ?? throw new \InvalidArgumentException('Unknown category');
        }
        foreach ($fieldIds as $id) {
            $selected['fields'][$id] = $current['fields'][$id] ?? throw new \InvalidArgumentException('Unknown field');
        }
        foreach ($relationIds as $id) {
            $selected['relations'][$id] = $current['relations'][$id]['metadata'] ?? throw new \InvalidArgumentException('Unknown relation');
        }
        $destinations = [];
        foreach ($media as $rawId => $path) {
            $id = ScopeDraft::identifier((string) $rawId);
            if (!isset($current['media'][$id]) || !is_string($path)) {
                throw new \InvalidArgumentException('Unknown media field');
            }
            if ($path === '') {
                continue;
            }
            if (!in_array($id, $fieldIds, true)) {
                throw new \InvalidArgumentException('Media field not selected');
            }
            $path = MediaDestination::verify($root, $path);
            $entry = ['field_id' => $id, 'relative_path' => $path, 'destination_id' => MediaDestination::id($key, $id, $path)];
            $destinations[$id] = (object) $entry;
            $selected['media'][$id] = $entry;
        }
        ksort($destinations, SORT_STRING);
        ksort($selected['media'], SORT_STRING);
        return ScopeDraft::fromStored((object) [
            'application_id' => $appId, 'type_alias' => $alias,
            'categories' => $categoryIds, 'fields' => $fieldIds, 'relations' => $relationIds,
            'media' => array_values($destinations), 'fingerprint' => ScopeDraft::digest($selected),
        ]);
    }

    /** Only chosen identities are compared. Additions outside the scope do not approve anything. */
    public function matches(ScopeDraft $scope, string $root): bool
    {
        try {
            $key = $scope->key();
            $media = array_column($scope->media, 'relative_path', 'field_id');
            $fresh = $this->create($key, $this->choices($key), array_map('strval', $scope->categories),
                $scope->fields, $scope->relations, $media, $root);
            return hash_equals($scope->fingerprint, $fresh->fingerprint);
        } catch (\Throwable $e) {
            return false;
        }
    }
}
