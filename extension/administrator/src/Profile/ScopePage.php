<?php
// SPDX-License-Identifier: GPL-3.0-or-later
declare(strict_types=1);

namespace Gomicrocom\Component\Zoocontentgateway\Administrator\Profile;

defined('_JEXEC') or die;

use Gomicrocom\Component\Zoocontentgateway\Administrator\Discovery\ZooAdapter;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Session\Session;
use Joomla\Database\DatabaseInterface;

/** Local Super User scope editor. No API endpoints or ZOO writes. */
final class ScopePage
{
    public const URL = 'index.php?option=com_zoocontentgateway&view=scopes';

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
            throw new \RuntimeException(Text::_('JERROR_ALERTNOAUTHOR'), 403);
        }
        if (!in_array($method, ['GET', 'POST'], true)) {
            throw new \RuntimeException(Text::_('COM_ZOOCONTENTGATEWAY_PROFILE_METHOD'), 405);
        }
        if ($method === 'POST' && !Session::checkToken('post')) {
            throw new \RuntimeException(Text::_('JINVALID_TOKEN'), 403);
        }

        try {
            $id = ProfileDraft::parseId($input->get->getRaw('profile_id'));
            if ($id < 1) {
                throw new \InvalidArgumentException('Missing profile');
            }
        } catch (\InvalidArgumentException $e) {
            throw new \RuntimeException(Text::_('COM_ZOOCONTENTGATEWAY_PROFILE_INVALID'), 400);
        }
        try {
            $store = new ProfileStore(Factory::getContainer()->get(DatabaseInterface::class));
            $profile = $store->find($id);
        } catch (\Throwable $e) {
            throw new \RuntimeException(Text::_('COM_ZOOCONTENTGATEWAY_PROFILE_STORAGE_ERROR'), 500);
        }
        if ($profile === null) {
            throw new \RuntimeException(Text::_('COM_ZOOCONTENTGATEWAY_PROFILE_NOT_FOUND'), 404);
        }
        $catalog = null;
        $error = null;
        try {
            $catalog = new ScopeCatalog((new ZooAdapter())->discover($user));
        } catch (\Throwable $e) {
            // Discovery failure never creates permissive defaults.
            $error = 'COM_ZOOCONTENTGATEWAY_SCOPE_DISCOVERY_ERROR';
        }

        if ($method === 'POST') {
            $saved = false;
            try {
                $form = $input->post->getRaw('scope');
                if (!is_array($form) || !isset($form['action'], $form['revision'], $form['target'], $form['complete'])
                    || $form['complete'] !== '1') {
                    throw new \InvalidArgumentException('Invalid or truncated form');
                }
                $revision = ProfileDraft::parseId($form['revision']);
                ScopeDraft::target($form['target']);
                $key = $form['target'];
                if ($revision !== $profile->revision) {
                    $error = 'COM_ZOOCONTENTGATEWAY_PROFILE_CONFLICT';
                } elseif ($form['action'] === 'remove') {
                    if (array_diff(array_keys($form), ['action','revision','target','complete'])
                        || $profile->scope($key) === null) {
                        throw new \InvalidArgumentException('Invalid scope removal');
                    }
                    $saved = $store->saveScopes($profile->replaceScope($key, null), (int) $user->id);
                    if (!$saved) {
                        $error = 'COM_ZOOCONTENTGATEWAY_PROFILE_CONFLICT';
                    }
                } elseif ($form['action'] === 'save') {
                    if (array_diff(array_keys($form), ['action','revision','target','catalog','categories','fields','relations','media','complete'])
                        || $catalog === null) {
                        throw new \InvalidArgumentException('Invalid scope form');
                    }
                    $choices = $catalog->choices($key);
                    if (!hash_equals($choices['catalog_fingerprint'], ScopeDraft::hashValue($form['catalog'] ?? null))) {
                        $error = 'COM_ZOOCONTENTGATEWAY_SCOPE_CHANGED';
                    } else {
                        $scope = $catalog->create($key, $choices,
                            array_key_exists('categories', $form) ? $form['categories'] : [],
                            array_key_exists('fields', $form) ? $form['fields'] : [],
                            array_key_exists('relations', $form) ? $form['relations'] : [],
                            array_key_exists('media', $form) ? $form['media'] : [],
                            JPATH_ROOT);
                        $saved = $store->saveScopes($profile->replaceScope($key, $scope), (int) $user->id);
                        if (!$saved) {
                            $error = 'COM_ZOOCONTENTGATEWAY_PROFILE_CONFLICT';
                        }
                    }
                } else {
                    throw new \InvalidArgumentException('Unknown scope action');
                }
            } catch (\InvalidArgumentException $e) {
                $error = 'COM_ZOOCONTENTGATEWAY_SCOPE_INVALID';
            } catch (\Throwable $e) {
                $error = 'COM_ZOOCONTENTGATEWAY_PROFILE_SAVE_ERROR';
            }
            if ($saved) {
                $app->enqueueMessage(Text::_('COM_ZOOCONTENTGATEWAY_SCOPE_SAVED'), 'success');
                $app->redirect(self::profileUrl($id), 303);
                return;
            }
            // Refresh latest state after a rejected attempt; never preselect failed input.
            try {
                $profile = $store->find($id);
            } catch (\Throwable $e) {
                $profile = null;
            }
            if ($profile === null) {
                throw new \RuntimeException(Text::_('COM_ZOOCONTENTGATEWAY_PROFILE_STORAGE_ERROR'), 500);
            }
        }

        $targets = $catalog?->targets() ?? [];
        $target = null;
        $choices = null;
        $selected = null;
        $stale = false;
        if ($method === 'GET' && $catalog !== null) {
            $rawTarget = $input->get->getRaw('target', null);
            if ($rawTarget !== null) {
                try {
                    ScopeDraft::target($rawTarget);
                    $target = $rawTarget;
                    $choices = $catalog->choices($target);
                    $selected = $profile->scope($target);
                    if ($selected !== null && !$catalog->matches($selected, JPATH_ROOT)) {
                        $stale = true;
                        // Require a new explicit selection after any relevant drift.
                        $selected = null;
                    }
                } catch (\Throwable $e) {
                    $error = 'COM_ZOOCONTENTGATEWAY_SCOPE_INVALID';
                    $choices = $selected = null;
                    $target = null;
                }
            }
        }
        $scopeStatus = [];
        foreach ($profile->scopes as $scope) {
            $scopeStatus[$scope->key()] = $catalog !== null && $catalog->matches($scope, JPATH_ROOT);
        }
        require JPATH_ADMINISTRATOR . '/components/com_zoocontentgateway/tmpl/scopes/default.php';
    }
}
