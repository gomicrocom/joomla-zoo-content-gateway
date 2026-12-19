<?php
// SPDX-License-Identifier: GPL-3.0-or-later
declare(strict_types=1);

namespace Gomicrocom\Component\Zoocontentgateway\Administrator\Simulation;
use Gomicrocom\Component\Zoocontentgateway\Administrator\Profile\ProfileDraft;
use Gomicrocom\Component\Zoocontentgateway\Administrator\Profile\ScopeCatalog;

/** Administrator-facing diagnostics only. Cannot change a simulation decision. */
final class SimulationDetails
{
    public function describe(SimulationRequest $request, SimulationReport $report, ProfileDraft $profile,
        ScopeCatalog $catalog, array $choices): array
    {
        $scope = $profile->scope($request->target);
        if ($scope === null || ($report->checks['scope_current'] ?? false) !== true) return [];
        $details = [];
        foreach ([
            'categories' => [$request->categories, $scope->categories, $choices['categories']],
            'previous_categories' => [$request->previousCategories, $scope->categories, $choices['categories']],
            'fields' => [$request->fields, $scope->fields, $choices['fields']],
        ] as $check => [$requested, $allowed, $labels]) {
            if (($report->checks[$check] ?? null) !== false) continue;
            foreach ($requested as $value) {
                if (!in_array($value, $allowed, true)) {
                    $details[$check][] = ($labels[$value]['label'] ?? (string) $value);
                }
            }
        }
        if (($report->checks['relation_target_categories'] ?? null) === false
            && ($report->checks['relation_selected'] ?? false) === true && $request->relation !== null) {
            [, $app, $kind, $target] = explode(':', $request->relation);
            if ($kind === 'item') {
                $targetScope = $profile->scope($app . ':' . $target);
                $targetChoices = $catalog->choices($app . ':' . $target);
                $allowed = $targetScope?->categories ?? [];
                foreach ($request->relationCategories as $entry) {
                    [$entryApp, $cat] = explode(':', $entry);
                    if ($entryApp !== $app || !in_array((int) $cat, $allowed, true)) {
                        $details['relation_target_categories'][] = $entryApp === $app
                            ? ($targetChoices['categories'][(int) $cat]['label'] ?? $entry) : $entry;
                    }
                }
            } elseif ($kind === 'category' && !in_array((int) $target, $scope->categories, true)) {
                $details['relation_target_categories'][] = $choices['relations'][$request->relation]['label'] ?? $request->relation;
            }
        }
        return $details;
    }
}
