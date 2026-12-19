<?php
// SPDX-License-Identifier: GPL-3.0-or-later

// Lightweight stubs test control flow before storage. They are not Joomla runtime tests.
namespace Joomla\CMS {
    final class Factory {
        public static function getContainer(): never {
            throw new \LogicException('Storage was accessed before authorization');
        }
    }
}
namespace Joomla\CMS\Language {
    final class Text { public static function _(string $key): string { return $key; } }
}
namespace Joomla\CMS\Session {
    final class Session {
        public static bool $valid = false;
        public static int $checks = 0;
        public static function checkToken(string $method): bool {
            self::$checks++;
            if ($method !== 'post') { throw new \LogicException('Wrong token source'); }
            return self::$valid;
        }
    }
}
namespace {
    define('_JEXEC', 1);
    require __DIR__ . '/../extension/administrator/src/Profile/ProfilePage.php';
    require __DIR__ . '/../extension/administrator/src/Profile/ScopePage.php';
    require __DIR__ . '/../extension/administrator/src/Simulation/SimulationPage.php';
    use Gomicrocom\Component\Zoocontentgateway\Administrator\Profile\ProfilePage;
    use Joomla\CMS\Session\Session;

    final class FakeApp {
        public function __construct(private string $method, private bool $admin = true) {}
        public function isClient(string $client): bool { return $client === 'administrator' && $this->admin; }
        public function getInput(): self { return $this; }
        public function getMethod(): string { return $this->method; }
    }
    final class FakeUser {
        public function __construct(public bool $guest, private bool $admin, private bool $manage = true) {}
        public function authorise(string $action, ?string $asset = null): bool {
            return match ($action) {
                'core.admin' => $this->admin,
                'core.manage' => $this->manage && $asset === 'com_zoocontentgateway',
                default => false,
            };
        }
    }
    foreach ([new ProfilePage(), new \Gomicrocom\Component\Zoocontentgateway\Administrator\Profile\ScopePage(), new \Gomicrocom\Component\Zoocontentgateway\Administrator\Simulation\SimulationPage()] as $page) {
    Session::$checks = 0;
    $super = new FakeUser(false, true);
    $denied = static function ($app, $user, int $expected) use ($page): void {
        try { $page->render($app, $user); }
        catch (\RuntimeException $e) {
            if ($e->getCode() === $expected) { return; }
            throw $e;
        }
        throw new \LogicException('Expected rejection ' . $expected);
    };
    $denied(new FakeApp('GET', false), $super, 403);
    $denied(new FakeApp('GET'), null, 403);
    $denied(new FakeApp('GET'), new FakeUser(true, true), 403);
    $denied(new FakeApp('POST'), new FakeUser(false, false), 403);
    $denied(new FakeApp('POST'), new FakeUser(false, true, false), 403);
    if (Session::$checks !== 0) { throw new \LogicException('Token checked before ACL'); }
    $denied(new FakeApp('DELETE'), $super, 405);
    $denied(new FakeApp('POST'), $super, 403);
    if (Session::$checks !== 1) { throw new \LogicException('Token check missing'); }
    }
    echo "Profile, scope and simulation page denial tests passed\n";
}
