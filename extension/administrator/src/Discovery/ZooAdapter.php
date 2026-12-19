<?php
// SPDX-License-Identifier: GPL-3.0-or-later
declare(strict_types=1);

namespace Gomicrocom\Component\Zoocontentgateway\Administrator\Discovery;

defined('_JEXEC') or die;

final class ZooAdapter
{
    public function discover(object $user): array
    {
        $bootstrap = JPATH_ADMINISTRATOR . '/components/com_zoo/config.php';
        if (!is_file($bootstrap)) {
            throw new \RuntimeException('ZOO unavailable');
        }
        require_once $bootstrap;
        $zoo = \App::getInstance('zoo');
        $instances = $zoo->application->getApplications();
        if (!is_array($instances)) {
            throw new \UnexpectedValueException('Invalid application list');
        }
        $allowed = [];
        foreach ($instances as $instance) {
            if ($instance->canManage($user) && (int) $instance->id > 0) {
                $allowed[(int) $instance->id] = $instance;
            }
        }
        $applicationIds = array_keys($allowed);
        $normalizer = new FieldNormalizer();
        $applications = [];

        foreach ($allowed as $appId => $instance) {
            $categories = [];
            // No item counts or item content. Only one category filter per request.
            foreach ($instance->getCategories(false, false, $user) as $category) {
                if ((int) $category->application_id !== $appId || (int) $category->id < 1) {
                    continue;
                }
                $categories[] = [
                    'id' => (int) $category->id,
                    'label' => FieldNormalizer::label($category->name, (string) $category->id),
                    'alias' => FieldNormalizer::label($category->alias, (string) $category->id),
                    'parent_id' => (int) $category->parent > 0 ? (int) $category->parent : null,
                    'published' => FieldNormalizer::flag($category->published),
                ];
            }
            $types = [];
            foreach ($instance->getTypes() as $alias => $type) {
                // Read configuration via Type's inspected accessor; do not construct element objects.
                $configured = $type->elements;
                $core = $type->getCoreElementsConfig();
                if ($configured === null) {
                    $configured = [];
                }
                if (!is_array($configured) || !is_array($core)) {
                    throw new \UnexpectedValueException('Unsupported type metadata shape');
                }
                $fields = [];
                foreach ($configured + $core as $elementId => $config) {
                    if (!is_array($config)) {
                        throw new \UnexpectedValueException('Unsupported element metadata shape');
                    }
                    $fields[] = $normalizer->normalize((string) $elementId, $config, $applicationIds, sourceApp: $appId);
                }
                $types[] = [
                    'alias' => (string) $alias,
                    'label' => FieldNormalizer::label($type->getName(), (string) $alias),
                    'fields' => $fields,
                ];
            }
            $applications[] = [
                'id' => $appId, 'label' => FieldNormalizer::label($instance->name, (string) $appId),
                'alias' => FieldNormalizer::label($instance->alias, (string) $appId),
                'definition_group' => FieldNormalizer::label($instance->getGroup(), 'unknown'),
                'categories' => $categories, 'types' => $types,
            ];
        }
        return ['schema_version' => '0.1.0', 'applications' => $applications];
    }
}
