<?php
// SPDX-License-Identifier: GPL-3.0-or-later
declare(strict_types=1);

namespace Gomicrocom\Component\Zoocontentgateway\Administrator\Discovery;

final class FieldNormalizer
{
    private const CONTENT = ['text', 'textarea', 'select', 'image', 'gallery', 'download', 'media',
        'relateditems', 'relatedcategories', 'group', 'date', 'link', 'email', 'country'];
    private const SYSTEM = ['itemaccess', 'itemauthor', 'itemcategory', 'itemprimarycategory',
        'itemcreated', 'itemfrontpage', 'itemmodified', 'itemname', 'itempublish_down',
        'itempublish_up', 'itemsearchable', 'itemstate', 'itemtag', 'itemhits'];
    private const PRESENTATION = ['itemcommentslink', 'itemedit', 'itemlink', 'itemprint',
        'itemprevnext', 'rating', 'socialbuttons', 'socialbookmarks', 'googlemaps'];

    /** Only allowlisted, logical metadata; no descriptions, defaults, paths or raw settings. */
    public function normalize(string $id, array $config, array $allowedApps, int $depth = 0, ?int $sourceApp = null): array
    {
        if ($depth > 8) {
            throw new \UnexpectedValueException('Element nesting limit exceeded');
        }
        $kind = self::label($config['type'] ?? null, 'unknown');
        $classification = in_array($kind, self::CONTENT, true) ? 'content'
            : (in_array($kind, self::SYSTEM, true) ? 'system'
                : (in_array($kind, self::PRESENTATION, true) ? 'presentation' : 'unknown'));
        $result = [
            'id' => self::label($id, 'unknown'),
            'label' => self::label($config['name'] ?? null, $id),
            'kind' => $kind,
            'classification' => $classification,
            'metadata_status' => $classification === 'unknown' ? 'unsupported' : 'partial',
            'repeatable' => null, 'multiple' => null, 'required' => null,
            'options' => null, 'children' => null, 'relation' => null, 'media' => null,
        ];
        if ($classification !== 'content') {
            return $result;
        }
        $result['repeatable'] = self::flag($config['repeatable'] ?? null);
        $result['multiple'] = self::flag($config['multiple'] ?? $config['multiselect'] ?? null);
        if ($kind === 'select' && is_array($config['option'] ?? null)) {
            $options = [];
            foreach ($config['option'] as $option) {
                if (is_array($option) && isset($option['name'], $option['value'])
                    && is_string($option['name']) && $option['name'] !== ''
                    && (is_string($option['value']) || is_int($option['value'])
                        || is_float($option['value']) || is_bool($option['value']))) {
                    $options[] = ['label' => $option['name'], 'value' => $option['value']];
                }
            }
            $result['options'] = $options;
        }
        if ($kind === 'group' && is_array($config['element'] ?? null)) {
            $result['children'] = [];
            foreach ($config['element'] as $childId => $child) {
                if (!is_array($child)) {
                    throw new \UnexpectedValueException('Invalid group child');
                }
                $result['children'][] = $this->normalize((string) $childId, $child, $allowedApps, $depth + 1, $sourceApp);
            }
        }
        if (in_array($kind, ['relateditems', 'relatedcategories'], true)) {
            $rawTarget = $config['app_id'] ?? null;
            // Native selectors use the current application for an empty item target;
            // category selection and validation are scoped to the source application.
            $useContext = $kind === 'relatedcategories' || in_array($rawTarget, [null, '', 0, '0'], true);
            $target = $useContext ? $sourceApp : (
                is_int($rawTarget) || is_string($rawTarget)
                    ? filter_var($rawTarget, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]])
                    : false
            );
            $authorizedTarget = is_int($target) && $target > 0 && in_array($target, $allowedApps, true);
            $targets = null;
            if ($authorizedTarget && $kind === 'relateditems') {
                $configuredTypes = $config['selectable_types'] ?? [];
                // Empty options mean no explicit type restriction. Malformed lists are unknown.
                if ($configuredTypes === '') {
                    $configuredTypes = [];
                }
                if (is_array($configuredTypes)) {
                    $valid = array_filter($configuredTypes, static fn ($v) => is_string($v) && $v !== '');
                    if (count($valid) === count($configuredTypes)) {
                        $targets = array_values(array_unique($valid));
                    }
                }
            }
            $result['multiple'] = $kind === 'relateditems' ? true
                : self::flag($config['multiselect'] ?? '0');
            $result['relation'] = [
                'kind' => $kind === 'relateditems' ? 'item' : 'category',
                'target_application_id' => $authorizedTarget ? $target : null,
                'selectable_types' => $targets,
                'target_status' => $authorizedTarget ? ($useContext ? 'context_default' : 'configured') : 'unresolved',
            ];
        }
        if (in_array($kind, ['image', 'gallery', 'media', 'download'], true)) {
            $hint = !empty($config['upload_directory']) || !empty($config['directory']);
            $result['media'] = [
                'destination_status' => $hint ? 'configured_hint' : 'unconfigured',
                'destination_id' => null, 'allowed_extensions' => null, 'max_bytes' => null,
            ];
        }
        return $result;
    }

    public static function flag(mixed $value): ?bool
    {
        return match ($value) {
            true, 1, '1' => true,
            false, 0, '0' => false,
            default => null,
        };
    }

    public static function label(mixed $value, string $fallback): string
    {
        return is_string($value) && trim($value) !== '' ? $value : $fallback;
    }
}
