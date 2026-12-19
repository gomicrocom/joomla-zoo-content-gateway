<?php
// SPDX-License-Identifier: GPL-3.0-or-later
namespace Gomicrocom\Component\Zoocontentgateway\Administrator\Controller;

defined('_JEXEC') or die;

use Gomicrocom\Component\Zoocontentgateway\Administrator\Discovery\ZooAdapter;
use Gomicrocom\Component\Zoocontentgateway\Administrator\Connection\ClientPreviewPage;
use Gomicrocom\Component\Zoocontentgateway\Administrator\Profile\ProfilePage;
use Gomicrocom\Component\Zoocontentgateway\Administrator\Profile\ScopePage;
use Gomicrocom\Component\Zoocontentgateway\Administrator\Simulation\SimulationPage;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Controller\BaseController;
use Joomla\CMS\Session\Session;

final class DisplayController extends BaseController
{
    public function display($cachable = false, $urlparams = [])
    {
        $app = Factory::getApplication();
        $user = $app->getIdentity();
        // Deliberately restricted to super administrators during the development milestone.
        if (!$app->isClient('administrator') || !$user || $user->guest
            || !$user->authorise('core.admin') || !$user->authorise('core.manage', 'com_zoocontentgateway')) {
            throw new \RuntimeException(Text::_('JERROR_ALERTNOAUTHOR'), 403);
        }
        $app->setHeader('Cache-Control', 'private, no-store', true);
        $view = $app->getInput()->get->getCmd('view', '');
        if ($view === 'clientpreview') {
            (new ClientPreviewPage())->render($app, $user);
            return $this;
        }
        if ($view === 'simulation') {
            (new SimulationPage())->render($app, $user);
            return $this;
        }
        if ($view === 'scopes') {
            (new ScopePage())->render($app, $user);
            return $this;
        }
        if ($view === 'profiles') {
            (new ProfilePage())->render($app, $user);
            return $this;
        }
        $download = $app->getInput()->post->getInt('download', 0) === 1;
        if ($download && !Session::checkToken('post')) {
            throw new \RuntimeException(Text::_('JINVALID_TOKEN'), 403);
        }

        $document = null;
        $json = null;
        $error = !is_file(JPATH_ADMINISTRATOR . '/components/com_zoo/config.php') ? 'missing' : null;
        if (!$error) {
            try {
                $document = (new ZooAdapter())->discover($user);
                $json = json_encode($document, JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
            } catch (\Throwable $e) {
                // Never expose raw exceptions, credentials or absolute paths.
                $document = $json = null;
                $error = 'discovery';
            }
        }

        if ($download && $json !== null) {
            $app->setHeader('Content-Type', 'application/json; charset=utf-8', true);
            $app->setHeader('Content-Disposition', 'attachment; filename="zoo-discovery.json"', true);
            $app->setHeader('X-Content-Type-Options', 'nosniff', true);
            $app->sendHeaders();
            echo $json . "\n";
            $app->close();
        }

        require JPATH_ADMINISTRATOR . '/components/com_zoocontentgateway/tmpl/discovery/default.php';
        return $this;
    }
}
