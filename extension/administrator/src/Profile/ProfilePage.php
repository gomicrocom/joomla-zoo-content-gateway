<?php
// SPDX-License-Identifier: GPL-3.0-or-later
namespace Gomicrocom\Component\Zoocontentgateway\Administrator\Profile;

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Session\Session;
use Joomla\Database\DatabaseInterface;

/** Called only after the administrator-only gate in DisplayController. */
final class ProfilePage
{
    public const URL = 'index.php?option=com_zoocontentgateway&view=profiles';

    public function render($app, $user): void
    {
        $input = $app->getInput();
        $method = strtoupper($input->getMethod());

        // Defense in depth: do not rely on the caller or on the presence of a button.
        if (!$app->isClient('administrator') || !$user || $user->guest
            || !$user->authorise('core.admin') || !$user->authorise('core.manage', 'com_zoocontentgateway')) {
            throw new \RuntimeException(Text::_('JERROR_ALERTNOAUTHOR'), 403);
        }
        if (!in_array($method, ['GET', 'POST'], true)) {
            throw new \RuntimeException(Text::_('COM_ZOOCONTENTGATEWAY_PROFILE_METHOD'), 405);
        }
        // Every POST to this page requires a valid token before opening storage.
        if ($method === 'POST' && !Session::checkToken('post')) {
            throw new \RuntimeException(Text::_('JINVALID_TOKEN'), 403);
        }
        $draft = null;
        $profiles = [];
        $error = null;
        $store = null;
        if ($method === 'POST') {
            try {
                $draft = ProfileDraft::fromForm($input->post->getRaw('profile'));
            } catch (\InvalidArgumentException $e) {
                // Do not echo the raw input or exception text.
                $error = 'COM_ZOOCONTENTGATEWAY_PROFILE_INVALID';
            }

            if ($draft !== null) {
                $saved = false;
                try {
                    $store = new ProfileStore(Factory::getContainer()->get(DatabaseInterface::class));
                    $saved = $store->save($draft, (int) $user->id);
                    if (!$saved) {
                        $error = 'COM_ZOOCONTENTGATEWAY_PROFILE_CONFLICT';
                    }
                } catch (\Throwable $e) {
                    $error = 'COM_ZOOCONTENTGATEWAY_PROFILE_SAVE_ERROR';
                }
                if ($saved) {
                    $app->enqueueMessage(Text::_('COM_ZOOCONTENTGATEWAY_PROFILE_SAVED'), 'success');
                    $app->redirect(self::URL, 303);
                    return;
                }
            }
        }

        try {
            $store ??= new ProfileStore(Factory::getContainer()->get(DatabaseInterface::class));
            $profiles = $store->all();
        } catch (\Throwable $e) {
            $error = 'COM_ZOOCONTENTGATEWAY_PROFILE_STORAGE_ERROR';
            // Fail closed on invalid stored data or a missing table.
            $draft = null;
            $profiles = [];
            require JPATH_ADMINISTRATOR . '/components/com_zoocontentgateway/tmpl/profiles/default.php';
            return;
        }

        if ($method === 'GET') {
            $rawId = $input->get->getRaw('profile_id', null);
            if ($rawId !== null) {
                try {
                    $id = ProfileDraft::parseId($rawId);
                } catch (\InvalidArgumentException $e) {
                    throw new \RuntimeException(Text::_('COM_ZOOCONTENTGATEWAY_PROFILE_INVALID'), 400);
                }
                try {
                    $draft = $id === 0 ? ProfileDraft::blank() : $store->find($id);
                } catch (\Throwable $e) {
                    $error = 'COM_ZOOCONTENTGATEWAY_PROFILE_STORAGE_ERROR';
                    $draft = null;
                }
                if ($draft === null && $error === null) {
                    throw new \RuntimeException(Text::_('COM_ZOOCONTENTGATEWAY_PROFILE_NOT_FOUND'), 404);
                }
            }
        }

        require JPATH_ADMINISTRATOR . '/components/com_zoocontentgateway/tmpl/profiles/default.php';
    }
}
