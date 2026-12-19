<?php
// SPDX-License-Identifier: GPL-3.0-or-later
namespace Gomicrocom\Component\Zoocontentgateway\Administrator\Profile;

/**
 * Versioned draft intent and explicit scopes only. There is deliberately no authorization or activation API.
 */
final class ProfileDraft
{
    public const OPERATIONS = [
        'structure.read', 'content.read', 'content.create',
        'content.update', 'content.publish', 'media.upload',
    ];

    private function __construct(
        public readonly int $id,
        public readonly int $revision,
        public readonly string $name,
        public readonly string $description,
        public readonly array $operations,
        public readonly array $scopes = []
    ) {}

    public static function blank(): self
    {
        return new self(0, 0, '', '', []);
    }

    public static function parseId(mixed $value): int
    {
        if (!is_string($value) || !preg_match('/\A(?:0|[1-9][0-9]{0,9})\z/D', $value)
            || (float) $value > 2147483647) {
            throw new \InvalidArgumentException('Invalid identifier');
        }
        return (int) $value;
    }

    public static function fromForm(mixed $form): self
    {
        if (!is_array($form)
            || array_diff(array_keys($form), ['id', 'revision', 'name', 'description', 'operations'])
            || !isset($form['id'], $form['revision'], $form['name'], $form['description'])) {
            throw new \InvalidArgumentException('Invalid profile form');
        }

        $id = self::parseId($form['id']);
        $revision = self::parseId($form['revision']);
        if (($id === 0) !== ($revision === 0)) {
            throw new \InvalidArgumentException('Invalid revision');
        }
        $name = self::validateText($form['name'], 120, false);
        $description = self::validateText($form['description'], 500, true);
        $operations = self::validateOperations(array_key_exists('operations', $form) ? $form['operations'] : []);
        return new self($id, $revision, $name, $description, $operations);
    }

    private static function validateText(mixed $value, int $max, bool $optional): string
    {
        if (!is_string($value) || strlen($value) > $max * 4
            || !preg_match('/\A[^\p{C}<>]*\z/uD', $value)) {
            throw new \InvalidArgumentException('Invalid profile text');
        }
        $value = trim($value);
        if ((!$optional && $value === '')
            || !preg_match('/\A.{0,' . $max . '}\z/uD', $value)) {
            throw new \InvalidArgumentException('Invalid profile text length');
        }
        return $value;
    }

    private static function validateOperations(mixed $operations): array
    {
        if (!is_array($operations) || !array_is_list($operations) || count($operations) > count(self::OPERATIONS)) {
            throw new \InvalidArgumentException('Invalid operation list');
        }
        $seen = [];
        foreach ($operations as $operation) {
            if (!is_string($operation) || !in_array($operation, self::OPERATIONS, true)
                || in_array($operation, $seen, true)) {
                throw new \InvalidArgumentException('Unknown or duplicate operation');
            }
            $seen[] = $operation;
        }
        // Canonical order, independent of checkbox submission order.
        return array_values(array_intersect(self::OPERATIONS, $seen));
    }

    public function withScopes(array $scopes): self
    {
        if (!array_is_list($scopes) || count($scopes) > ScopeDraft::MAX_SCOPES) {
            throw new \InvalidArgumentException('Too many scopes');
        }
        $byKey = [];
        foreach ($scopes as $scope) {
            if (!($scope instanceof ScopeDraft) || isset($byKey[$scope->key()])) {
                throw new \InvalidArgumentException('Invalid or duplicate scope');
            }
            $byKey[$scope->key()] = $scope;
        }
        ksort($byKey, SORT_STRING);
        return new self($this->id, $this->revision, $this->name, $this->description, $this->operations, array_values($byKey));
    }

    public function scope(string $key): ?ScopeDraft
    {
        foreach ($this->scopes as $scope) {
            if ($scope->key() === $key) {
                return $scope;
            }
        }
        return null;
    }

    public function replaceScope(string $key, ?ScopeDraft $replacement): self
    {
        ScopeDraft::target($key);
        if ($replacement !== null && $replacement->key() !== $key) {
            throw new \InvalidArgumentException('Scope target mismatch');
        }
        $scopes = array_values(array_filter($this->scopes, static fn ($s) => $s->key() !== $key));
        if ($replacement !== null) {
            $scopes[] = $replacement;
        }
        return $this->withScopes($scopes);
    }

    public function policyJson(): string
    {
        $json = json_encode([
            'schema_version' => 2,
            'state' => 'draft',
            'operation_intents' => $this->operations,
            'scopes' => array_map(static fn (ScopeDraft $scope) => $scope->toArray(), $this->scopes),
        ], JSON_THROW_ON_ERROR);
        // Existing database column is TEXT. Refuse oversized policies without truncation.
        if (strlen($json) > 60000) {
            throw new \InvalidArgumentException('Profile exceeds storage limit');
        }
        return $json;
    }

    /** Accept version-one empty drafts without migration writes; reject all other unknown shapes. */
    public static function fromRow(array $row): self
    {
        $policy = json_decode($row['policy_json'], false, 32, JSON_THROW_ON_ERROR);
        if (!($policy instanceof \stdClass) || count(get_object_vars($policy)) !== 4
            || !in_array($policy->schema_version ?? null, [1, 2], true)
            || ($policy->state ?? null) !== 'draft'
            || !is_array($policy->scopes ?? null) || !array_is_list($policy->scopes)
            || count($policy->scopes) > ScopeDraft::MAX_SCOPES
            || ($policy->schema_version === 1 && $policy->scopes !== [])
            || !property_exists($policy, 'operation_intents')) {
            throw new \UnexpectedValueException('Unsupported stored profile');
        }
        $draft = self::fromForm([
            'id' => (string) $row['id'],
            'revision' => (string) $row['revision'],
            'name' => $row['name'],
            'description' => $row['description'],
            'operations' => $policy->operation_intents,
        ]);
        if ($draft->id === 0 || $draft->revision === 0) {
            throw new \UnexpectedValueException('Invalid stored identity');
        }
        return $draft->withScopes(array_map([ScopeDraft::class, 'fromStored'], $policy->scopes));
    }
}
