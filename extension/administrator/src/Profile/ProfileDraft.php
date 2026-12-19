<?php
// SPDX-License-Identifier: GPL-3.0-or-later
namespace Gomicrocom\Component\Zoocontentgateway\Administrator\Profile;

/**
 * Version-one draft intent only. There is deliberately no authorization or activation API.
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
        public readonly array $operations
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

    public function policyJson(): string
    {
        return json_encode([
            'schema_version' => 1,
            'state' => 'draft',
            'operation_intents' => $this->operations,
            'scopes' => [],
        ], JSON_THROW_ON_ERROR);
    }

    /** Reject malformed, unknown or unexpectedly activated stored policies. */
    public static function fromRow(array $row): self
    {
        $policy = json_decode($row['policy_json'], false, 16, JSON_THROW_ON_ERROR);
        if (!($policy instanceof \stdClass) || count(get_object_vars($policy)) !== 4
            || ($policy->schema_version ?? null) !== 1
            || ($policy->state ?? null) !== 'draft'
            || ($policy->scopes ?? null) !== []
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
        return $draft;
    }
}
