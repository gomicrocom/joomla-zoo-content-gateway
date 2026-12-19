<?php
// SPDX-License-Identifier: GPL-3.0-or-later
declare(strict_types=1);

namespace Gomicrocom\Component\Zoocontentgateway\Administrator\Simulation;

use Gomicrocom\Component\Zoocontentgateway\Administrator\Profile\ProfileDraft;
use Gomicrocom\Component\Zoocontentgateway\Administrator\Profile\ScopeCatalog;
use Gomicrocom\Component\Zoocontentgateway\Administrator\Profile\ScopeDraft;

/**
 * Pure prospective policy check for a hypothetical single-item request.
 * Never authenticates a client, loads an item, issues a grant, or performs a write.
 * An eventual execution authorizer must obtain real source/target item state itself.
 */
final class PolicySimulator
{
    public function evaluate(ProfileDraft $profile, ScopeCatalog $catalog, SimulationRequest $request, string $root): SimulationReport
    {
        try {
            return $this->check($profile,$catalog,$request,$root);
        } catch (\Throwable $e) {
            return SimulationReport::rejected('verification_failed');
        }
    }

    private function check(ProfileDraft $profile, ScopeCatalog $catalog, SimulationRequest $r, string $root): SimulationReport
    {
        $c = [];
        $c['profile_revision'] = $profile->id > 0 && $profile->revision === $r->revision;
        $supported = in_array($r->operation, ProfileDraft::OPERATIONS, true);
        $c['operation_supported'] = $supported;
        $c['operation_planned'] = $supported && in_array($r->operation, $profile->operations, true);
        $c['target_discovered'] = isset($catalog->targets()[$r->target]);
        if (!$c['target_discovered']) return new SimulationReport($c);

        $choices = $catalog->choices($r->target);
        $c['catalog_current'] = hash_equals($choices['catalog_fingerprint'], $r->catalogFingerprint);
        $scope = $profile->scope($r->target);
        $c['scope_configured'] = $scope !== null;
        if ($scope === null) return new SimulationReport($c);
        $c['scope_current'] = $catalog->matches($scope,$root);
        if (!$c['scope_current']) return new SimulationReport($c);

        $hasRelation = $r->relation !== null;
        $hasMedia = $r->mediaField !== null || $r->destination !== null;
        $hasFieldsOrRelation = $r->fields !== [] || $hasRelation;
        $hasCategory = $r->categories !== [];
        // A request must not combine independent operations or silently interpret empty lists as all.
        $c['request_shape'] = match ($r->operation) {
            'structure.read' => ($hasCategory || $hasFieldsOrRelation) && $r->previousCategories === []
                && $r->relationCategories === [] && !$hasMedia,
            'content.read', 'content.create' => $hasCategory && $hasFieldsOrRelation
                && $r->previousCategories === [] && !$hasMedia,
            'content.update' => $hasCategory && $r->previousCategories !== []
                && ($hasFieldsOrRelation || $r->previousCategories !== $r->categories) && !$hasMedia,
            'content.publish' => $hasCategory && !$hasFieldsOrRelation && $r->previousCategories === []
                && $r->relationCategories === [] && !$hasMedia,
            'media.upload' => $hasCategory && !$hasFieldsOrRelation && $r->previousCategories === []
                && $r->relationCategories === [] && $r->mediaField !== null && $r->destination !== null,
            default => false,
        };
        $c['categories'] = self::subset($r->categories, $scope->categories);
        if ($r->operation === 'content.update' || $r->previousCategories !== []) {
            $c['previous_categories'] = $r->previousCategories !== []
                && self::subset($r->previousCategories,$scope->categories);
        }
        $c['fields'] = self::subset($r->fields,$scope->fields);

        if (!$hasRelation && $r->relationCategories !== []) {
            $c['relation_target_categories'] = false;
        }
        if ($hasRelation) {
            $c['relation_selected'] = in_array($r->relation,$scope->relations,true) && isset($choices['relations'][$r->relation]);
            if ($c['relation_selected']) {
                [, $app, $kind, $target] = explode(':',$r->relation);
                $appId = ProfileDraft::parseId($app);
                if ($kind === 'category') {
                    // Native relatedcategories are source-app scoped. A separate exact category allowlist is required.
                    $c['relation_target_scope'] = $appId === $scope->applicationId;
                    $c['relation_target_categories'] = $r->relationCategories === []
                        && in_array(ProfileDraft::parseId($target),$scope->categories,true);
                } else {
                    $targetScope = $profile->scope($appId . ':' . $target);
                    $c['relation_target_scope'] = $targetScope !== null && $catalog->matches($targetScope,$root);
                    if ($r->operation !== 'structure.read') {
                        $c['relation_target_read'] = in_array('content.read',$profile->operations,true);
                        $allowed = $targetScope === null ? [] : array_map(
                            static fn (int $id): string => $appId . ':' . $id,
                            $targetScope->categories
                        );
                        // Hypothetical full category membership. Actual membership is never taken from a future client.
                        $c['relation_target_categories'] = $r->relationCategories !== []
                            && self::subset($r->relationCategories,$allowed);
                    } else {
                        $c['relation_target_categories'] = $r->relationCategories === [];
                    }
                }
            }
        }
        if ($hasMedia) {
            $c['media_field'] = $r->mediaField !== null && in_array($r->mediaField,$scope->fields,true)
                && isset($choices['media'][$r->mediaField]);
            $c['media_destination'] = false;
            foreach ($scope->media as $destination) {
                if ($destination['field_id'] === $r->mediaField
                    && $r->destination !== null && hash_equals($destination['destination_id'],$r->destination)) {
                    // scope_current already checked the existing directory from trusted configuration.
                    $c['media_destination'] = true;
                }
            }
        }
        return new SimulationReport($c);
    }

    private static function subset(array $requested, array $allowed): bool
    {
        foreach ($requested as $value) {
            if (!in_array($value,$allowed,true)) return false;
        }
        return true;
    }
}
