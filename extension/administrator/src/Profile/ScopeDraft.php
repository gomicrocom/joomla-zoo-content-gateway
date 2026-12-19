<?php
// SPDX-License-Identifier: GPL-3.0-or-later
declare(strict_types=1);

namespace Gomicrocom\Component\Zoocontentgateway\Administrator\Profile;

/** An explicit draft scope. No wildcard or inherited permission exists. */
final class ScopeDraft
{
    public const MAX_SELECTION = 800;
    public const MAX_SCOPES = 24;

    private function __construct(
        public readonly int $applicationId,
        public readonly string $typeAlias,
        public readonly array $categories,
        public readonly array $fields,
        public readonly array $relations,
        public readonly array $media,
        public readonly string $fingerprint
    ) {}

    public static function identifier(mixed $value): string
    {
        if (!is_string($value) || !preg_match('/\A[A-Za-z0-9_.-]{1,128}\z/D', $value)
            || in_array($value, ['.', '..', 'unknown'], true)) {
            throw new \InvalidArgumentException('Invalid scope identifier');
        }
        return $value;
    }

    public static function target(mixed $key): array
    {
        if (!is_string($key) || strlen($key) > 140 || substr_count($key, ':') !== 1) {
            throw new \InvalidArgumentException('Invalid scope target');
        }
        [$id, $type] = explode(':', $key, 2);
        $id = ProfileDraft::parseId($id);
        if ($id < 1) {
            throw new \InvalidArgumentException('Invalid application');
        }
        return [$id, self::identifier($type)];
    }

    public function key(): string
    {
        return $this->applicationId . ':' . $this->typeAlias;
    }

    public static function digest(mixed $value): string
    {
        return hash('sha256', json_encode($value, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    }

    public static function hashValue(mixed $value): string
    {
        if (!is_string($value) || !preg_match('/\A[a-f0-9]{64}\z/D', $value)) {
            throw new \InvalidArgumentException('Invalid fingerprint');
        }
        return $value;
    }

    public static function categories(mixed $values, bool $fromForm = false): array
    {
        self::requireList($values);
        $result = [];
        foreach ($values as $value) {
            $id = $fromForm ? ProfileDraft::parseId($value) : $value;
            if (!is_int($id) || $id < 1 || $id > 2147483647 || in_array($id, $result, true)) {
                throw new \InvalidArgumentException('Invalid or duplicate category');
            }
            $result[] = $id;
        }
        sort($result, SORT_NUMERIC);
        return $result;
    }

    public static function identifiers(mixed $values, bool $relation = false): array
    {
        self::requireList($values);
        $result = [];
        foreach ($values as $value) {
            if ($relation) {
                if (!is_string($value) || strlen($value) > 280 || substr_count($value, ':') !== 3) {
                    throw new \InvalidArgumentException('Invalid relation choice');
                }
                [$field, $app, $kind, $target] = explode(':', $value);
                self::identifier($field);
                if (ProfileDraft::parseId($app) < 1 || !in_array($kind, ['item', 'category'], true)) {
                    throw new \InvalidArgumentException('Invalid relation target');
                }
                if ($kind === 'item') {
                    self::identifier($target);
                } elseif (ProfileDraft::parseId($target) < 1) {
                    throw new \InvalidArgumentException('Invalid relation category');
                }
            } else {
                self::identifier($value);
            }
            if (in_array($value, $result, true)) {
                throw new \InvalidArgumentException('Duplicate scope choice');
            }
            $result[] = $value;
        }
        sort($result, SORT_STRING);
        return $result;
    }

    private static function requireList(mixed $values): void
    {
        if (!is_array($values) || !array_is_list($values) || count($values) > self::MAX_SELECTION) {
            throw new \InvalidArgumentException('Invalid or oversized scope selection');
        }
    }

    public static function fromStored(mixed $value): self
    {
        if (!($value instanceof \stdClass) || count(get_object_vars($value)) !== 7
            || !isset($value->application_id, $value->type_alias, $value->categories,
                $value->fields, $value->relations, $value->media, $value->fingerprint)
            || !is_int($value->application_id) || $value->application_id < 1
            || $value->application_id > 2147483647) {
            throw new \InvalidArgumentException('Invalid stored scope');
        }
        $type = self::identifier($value->type_alias);
        $key = $value->application_id . ':' . $type;
        $categories = self::categories($value->categories);
        $fields = self::identifiers($value->fields);
        $relations = self::identifiers($value->relations, true);
        self::requireList($value->media);
        $media = [];
        foreach ($value->media as $entry) {
            if (!($entry instanceof \stdClass) || count(get_object_vars($entry)) !== 3
                || !isset($entry->field_id, $entry->relative_path, $entry->destination_id)) {
                throw new \InvalidArgumentException('Invalid stored media destination');
            }
            $field = self::identifier($entry->field_id);
            $path = MediaDestination::syntax($entry->relative_path);
            if (!in_array($field, $fields, true) || isset($media[$field])
                || $entry->destination_id !== MediaDestination::id($key, $field, $path)) {
                throw new \InvalidArgumentException('Invalid stored media target');
            }
            $media[$field] = ['field_id' => $field, 'relative_path' => $path, 'destination_id' => $entry->destination_id];
        }
        ksort($media, SORT_STRING);
        return new self($value->application_id, $type, $categories, $fields, $relations, array_values($media),
            self::hashValue($value->fingerprint));
    }

    public function toArray(): array
    {
        return [
            'application_id' => $this->applicationId,
            'type_alias' => $this->typeAlias,
            'categories' => $this->categories,
            'fields' => $this->fields,
            'relations' => $this->relations,
            'media' => $this->media,
            'fingerprint' => $this->fingerprint,
        ];
    }
}
