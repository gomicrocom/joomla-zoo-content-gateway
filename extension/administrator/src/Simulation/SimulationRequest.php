<?php
// SPDX-License-Identifier: GPL-3.0-or-later
declare(strict_types=1);

namespace Gomicrocom\Component\Zoocontentgateway\Administrator\Simulation;

use Gomicrocom\Component\Zoocontentgateway\Administrator\Profile\ProfileDraft;
use Gomicrocom\Component\Zoocontentgateway\Administrator\Profile\ScopeDraft;

/** A hypothetical request, never an assertion about actual item state or identity. */
final class SimulationRequest
{
    public const OPERATIONS = [...ProfileDraft::OPERATIONS, 'content.delete'];

    private function __construct(
        public readonly string $operation,
        public readonly string $target,
        public readonly int $revision,
        public readonly string $catalogFingerprint,
        public readonly array $categories,
        public readonly array $previousCategories,
        public readonly array $fields,
        public readonly ?string $relation,
        public readonly array $relationCategories,
        public readonly ?string $mediaField,
        public readonly ?string $destination
    ) {}

    public static function fromForm(mixed $form): self
    {
        $keys = ['operation','target','revision','catalog','categories','previous_categories','fields',
            'relation','relation_categories','media_field','destination','complete'];
        if (!is_array($form) || array_diff(array_keys($form), $keys)
            || !isset($form['operation'], $form['target'], $form['revision'], $form['catalog'], $form['complete'])
            || $form['complete'] !== '1') {
            throw new \InvalidArgumentException('Invalid or incomplete simulation');
        }
        $operation = ScopeDraft::identifier($form['operation']);
        ScopeDraft::target($form['target']);
        $revision = ProfileDraft::parseId($form['revision']);
        if ($revision < 1) {
            throw new \InvalidArgumentException('Invalid revision');
        }
        $categories = ScopeDraft::categories(self::value($form,'categories',[]), true);
        $previous = ScopeDraft::categories(self::value($form,'previous_categories',[]), true);
        $fields = ScopeDraft::identifiers(self::value($form,'fields',[]));

        $relation = self::value($form,'relation','');
        if ($relation !== '') {
            $relation = ScopeDraft::identifiers([$relation], true)[0];
        }
        // The app prefix prevents selecting a target category from another app with a coincident ID.
        $relationCategories = self::value($form,'relation_categories',[]);
        if (!is_array($relationCategories) || !array_is_list($relationCategories)
            || count($relationCategories) > ScopeDraft::MAX_SELECTION) {
            throw new \InvalidArgumentException('Invalid relation category list');
        }
        $targetCategories = [];
        foreach ($relationCategories as $entry) {
            if (!is_string($entry) || substr_count($entry, ':') !== 1 || strlen($entry) > 21) {
                throw new \InvalidArgumentException('Invalid scoped relation category');
            }
            [$app,$cat] = explode(':',$entry,2);
            if (ProfileDraft::parseId($app) < 1 || ProfileDraft::parseId($cat) < 1
                || in_array($entry, $targetCategories, true)) {
                throw new \InvalidArgumentException('Invalid or duplicate relation category');
            }
            $targetCategories[] = $entry;
        }
        sort($targetCategories, SORT_STRING);

        $mediaField = self::value($form,'media_field','');
        $destination = self::value($form,'destination','');
        if ($mediaField !== '') $mediaField = ScopeDraft::identifier($mediaField);
        if ($destination !== '') $destination = ScopeDraft::hashValue($destination);
        return new self($operation, $form['target'], $revision, ScopeDraft::hashValue($form['catalog']),
            $categories, $previous, $fields, $relation === '' ? null : $relation, $targetCategories,
            $mediaField === '' ? null : $mediaField, $destination === '' ? null : $destination);
    }

    private static function value(array $form, string $name, mixed $default): mixed
    {
        return array_key_exists($name,$form) ? $form[$name] : $default;
    }
}
