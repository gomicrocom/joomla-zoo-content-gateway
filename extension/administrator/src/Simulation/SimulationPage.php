<?php
// SPDX-License-Identifier: GPL-3.0-or-later
declare(strict_types=1);

namespace Gomicrocom\Component\Zoocontentgateway\Administrator\Simulation;

defined('_JEXEC') or die;

use Gomicrocom\Component\Zoocontentgateway\Administrator\Discovery\ZooAdapter;
use Gomicrocom\Component\Zoocontentgateway\Administrator\Profile\ProfileDraft;
use Gomicrocom\Component\Zoocontentgateway\Administrator\Profile\ProfileStore;
use Gomicrocom\Component\Zoocontentgateway\Administrator\Profile\ScopeCatalog;
use Gomicrocom\Component\Zoocontentgateway\Administrator\Profile\ScopeDraft;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Session\Session;
use Joomla\Database\DatabaseInterface;

/** Super User-only local dry-run. No save method or item query in this route. */
final class SimulationPage
{
    public const URL = 'index.php?option=com_zoocontentgateway&view=simulation';

    public static function profileUrl(int $id): string
    {
        return self::URL . '&profile_id=' . $id;
    }

    public function render($app, $user): void
    {
        $input = $app->getInput();
        $method = strtoupper($input->getMethod());
        if (!$app->isClient('administrator') || !$user || $user->guest
            || !$user->authorise('core.admin') || !$user->authorise('core.manage', 'com_zoocontentgateway')) {
            throw new \RuntimeException(Text::_('JERROR_ALERTNOAUTHOR'),403);
        }
        if (!in_array($method,['GET','POST'],true)) {
            throw new \RuntimeException(Text::_('COM_ZOOCONTENTGATEWAY_PROFILE_METHOD'),405);
        }
        if ($method === 'POST' && !Session::checkToken('post')) {
            throw new \RuntimeException(Text::_('JINVALID_TOKEN'),403);
        }

        try {
            $id = ProfileDraft::parseId($input->get->getRaw('profile_id'));
            if ($id < 1) throw new \InvalidArgumentException('Invalid profile');
        } catch (\InvalidArgumentException $e) {
            throw new \RuntimeException(Text::_('COM_ZOOCONTENTGATEWAY_PROFILE_INVALID'),400);
        }
        try {
            $store = new ProfileStore(Factory::getContainer()->get(DatabaseInterface::class));
            $profile = $store->find($id);
        } catch (\Throwable $e) {
            throw new \RuntimeException(Text::_('COM_ZOOCONTENTGATEWAY_PROFILE_STORAGE_ERROR'),500);
        }
        if ($profile === null) throw new \RuntimeException(Text::_('COM_ZOOCONTENTGATEWAY_PROFILE_NOT_FOUND'),404);

        $catalog = null;
        $targets = [];
        $target = $operation = null;
        $choices = $request = $report = $scope = null;
        $relationCategories = [];
        $relationCategoryDraftTypes = [];
        $deniedDetails = [];
        $error = null;

        try {
            $catalog = new ScopeCatalog((new ZooAdapter())->discover($user));
            $targets = $catalog->targets();
        } catch (\Throwable $e) {
            $error = 'COM_ZOOCONTENTGATEWAY_SCOPE_DISCOVERY_ERROR';
        }
        if ($method === 'POST') {
            try {
                $request = SimulationRequest::fromForm($input->post->getRaw('simulation'));
                $target = $request->target;
                $operation = $request->operation;
                $report = $catalog === null
                    ? SimulationReport::rejected('verification_failed')
                    : (new PolicySimulator())->evaluate($profile,$catalog,$request,JPATH_ROOT);
            } catch (\Throwable $e) {
                $request = null;
                $report = SimulationReport::rejected('request_invalid');
            }
        } elseif ($catalog !== null) {
            $rawTarget = $input->get->getRaw('target',null);
            $rawOperation = $input->get->getRaw('operation',null);
            if ($rawTarget !== null || $rawOperation !== null) {
                try {
                    ScopeDraft::target($rawTarget);
                    if (!is_string($rawOperation) || !in_array($rawOperation,SimulationRequest::OPERATIONS,true)) {
                        throw new \InvalidArgumentException('Unknown operation');
                    }
                    $target = $rawTarget;
                    $operation = $rawOperation;
                } catch (\InvalidArgumentException $e) {
                    $error = 'COM_ZOOCONTENTGATEWAY_SIM_INVALID';
                }
            }
        }
        if ($catalog !== null && $target !== null && $operation !== null && isset($targets[$target])
            && in_array($operation,SimulationRequest::OPERATIONS,true)) {
            try {
                $choices = $catalog->choices($target);
                $scope = $profile->scope($target);
                // Display all discovered categories of native item-relation targets for positive and negative dry runs.
                if (in_array($operation,['content.read','content.create','content.update'],true)) {
                    foreach (array_keys($choices['relations']) as $token) {
                        [, $relatedApp, $kind, $relatedType] = explode(':',$token);
                        if ($kind !== 'item') continue;
                        $relatedKey = $relatedApp . ':' . $relatedType;

                        $related = $catalog->choices($relatedKey);
                        $configuredTarget = $profile->scope($relatedKey);
                        $targetSelected = in_array($token, $scope?->relations ?? [], true);
                        // The same app/category can be a target of multiple types. Show approval only for exact types.
                        foreach ($related['categories'] as $categoryId => $category) {
                            if ($targetSelected && $configuredTarget !== null
                                && in_array($categoryId, $configuredTarget->categories, true)) {
                                $relationCategoryDraftTypes[$relatedApp . ':' . $categoryId][$relatedKey] =
                                    $related['identity'][2];
                            }
                            $relationCategories[$relatedApp . ':' . $categoryId] =
                                $related['identity'][0]['label'] . ' — ' . $category['label'];
                        }
                    }
                    asort($relationCategories,SORT_NATURAL | SORT_FLAG_CASE);
                }
                if ($request !== null && $scope !== null && $report !== null) {
                    $deniedDetails = (new SimulationDetails())->describe($request, $report, $profile, $catalog, $choices);
                }
            } catch (\Throwable $e) {
                $choices = null;
                $error = 'COM_ZOOCONTENTGATEWAY_SCOPE_DISCOVERY_ERROR';
            }
        }
        require JPATH_ADMINISTRATOR . '/components/com_zoocontentgateway/tmpl/simulation/default.php';
    }
}
