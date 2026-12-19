<?php
// SPDX-License-Identifier: GPL-3.0-or-later
declare(strict_types=1);

namespace Gomicrocom\Component\Zoocontentgateway\Administrator\Connection;

defined('_JEXEC') or die;

use Gomicrocom\Component\Zoocontentgateway\Administrator\Discovery\ZooAdapter;
use Gomicrocom\Component\Zoocontentgateway\Administrator\Profile\ProfileDraft;
use Gomicrocom\Component\Zoocontentgateway\Administrator\Profile\ProfileStore;
use Gomicrocom\Component\Zoocontentgateway\Administrator\Profile\ScopeCatalog;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\Database\DatabaseInterface;

final class ClientPreviewPage
{
    public static function profileUrl(int $id): string
    {
        return 'index.php?option=com_zoocontentgateway&view=clientpreview&profile_id=' . $id;
    }

    public function render($app, $user): void
    {
        if (!$app->isClient('administrator') || !$user || $user->guest
            || !$user->authorise('core.admin') || !$user->authorise('core.manage', 'com_zoocontentgateway')) {
            throw new \RuntimeException(Text::_('JERROR_ALERTNOAUTHOR'), 403);
        }
        $input = $app->getInput();
        if (strtoupper($input->getMethod()) !== 'GET') {
            throw new \RuntimeException(Text::_('COM_ZOOCONTENTGATEWAY_PROFILE_METHOD'), 405);
        }
        try {
            $id = ProfileDraft::parseId($input->get->getRaw('profile_id'));
            if ($id < 1) throw new \InvalidArgumentException('Invalid profile');
        } catch (\InvalidArgumentException $e) {
            throw new \RuntimeException(Text::_('COM_ZOOCONTENTGATEWAY_PROFILE_INVALID'), 400);
        }
        try {
            $profile = (new ProfileStore(Factory::getContainer()->get(DatabaseInterface::class)))->find($id);
        } catch (\Throwable $e) {
            throw new \RuntimeException(Text::_('COM_ZOOCONTENTGATEWAY_PROFILE_STORAGE_ERROR'), 500);
        }
        if ($profile === null) throw new \RuntimeException(Text::_('COM_ZOOCONTENTGATEWAY_PROFILE_NOT_FOUND'), 404);

        $document = null;
        $json = null;
        try {
            $catalog = new ScopeCatalog((new ZooAdapter())->discover($user));
            $document = (new ClientSchemaPreview())->build($profile, $catalog, JPATH_ROOT);
            $json = json_encode($document, JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        } catch (\Throwable $e) {
            $document = null;
            $json = null;
        }
        require JPATH_ADMINISTRATOR . '/components/com_zoocontentgateway/tmpl/clientpreview/default.php';
    }
}
