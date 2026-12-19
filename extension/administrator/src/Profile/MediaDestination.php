<?php
// SPDX-License-Identifier: GPL-3.0-or-later
declare(strict_types=1);

namespace Gomicrocom\Component\Zoocontentgateway\Administrator\Profile;

/** A local draft destination, not a filesystem write grant. */
final class MediaDestination
{
    public static function syntax(mixed $path): string
    {
        if (!is_string($path) || strlen($path) > 240
            || !preg_match('~\Aimages/(?:[A-Za-z0-9_-][A-Za-z0-9_. -]*/)*[A-Za-z0-9_-][A-Za-z0-9_. -]*\z~D', $path)) {
            throw new \InvalidArgumentException('Invalid image destination');
        }
        foreach (explode('/', $path) as $part) {
            if (str_ends_with($part, '.') || str_ends_with($part, ' ')) {
                throw new \InvalidArgumentException('Ambiguous image destination');
            }
        }
        return $path;
    }

    /** Read-only existence and canonical containment check; repeat at every future use. */
    public static function verify(string $root, mixed $path): string
    {
        $path = self::syntax($path);
        clearstatcache(true);
        $canonicalRoot = realpath($root);
        if ($canonicalRoot === false) {
            throw new \InvalidArgumentException('Invalid site root');
        }
        $current = $canonicalRoot;
        foreach (explode('/', $path) as $part) {
            $current .= DIRECTORY_SEPARATOR . $part;
            if (is_link($current) || !is_dir($current) || realpath($current) !== $current) {
                throw new \InvalidArgumentException('Missing or unsafe image directory');
            }
        }
        return $path;
    }

    public static function id(string $key, string $field, string $path): string
    {
        return hash('sha256', json_encode([$key, $field, $path], JSON_THROW_ON_ERROR));
    }
}
