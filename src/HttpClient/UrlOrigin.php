<?php

/*
 * This file is part of the Sylius package.
 *
 * (c) Sylius Sp. z o.o.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace Sylius\McpServerPlugin\HttpClient;

final class UrlOrigin
{
    private const DEFAULT_PORTS = ['http' => 80, 'https' => 443];

    public static function of(string $url): ?string
    {
        $parts = parse_url($url);
        if ($parts === false || !isset($parts['scheme'], $parts['host'])) {
            return null;
        }

        $scheme = strtolower($parts['scheme']);
        $port = $parts['port'] ?? null;
        $portSuffix = $port !== null && $port !== (self::DEFAULT_PORTS[$scheme] ?? null) ? ':' . $port : '';

        return sprintf('%s://%s%s', $scheme, strtolower($parts['host']), $portSuffix);
    }
}
