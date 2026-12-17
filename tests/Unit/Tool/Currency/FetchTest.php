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

namespace Tests\Sylius\McpServerPlugin\Unit\Tool\Currency;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Sylius\McpServerPlugin\Tool\Currency\Fetch;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

final class FetchTest extends TestCase
{
    private const BASE_URI = 'https://shop.example.com/api/v2/shop/';

    public function testFetchesTheCurrencyByCode(): void
    {
        self::assertSame('https://shop.example.com/api/v2/shop/currencies/EUR', $this->requestedUrl('EUR'));
    }

    #[DataProvider('provideMaliciousCodes')]
    public function testDoesNotLetTheCodeLeaveTheCurrencyResource(string $code): void
    {
        $url = $this->requestedUrl($code);

        self::assertStringStartsWith('/api/v2/shop/currencies/', (string) parse_url($url, \PHP_URL_PATH), $url);
        self::assertNull(parse_url($url, \PHP_URL_QUERY), $url);
    }

    /** @return iterable<string, array{string}> */
    public static function provideMaliciousCodes(): iterable
    {
        yield 'path outside the shop api' => ['../../../../internal/secret?x=1'];
        yield 'admin api' => ['../../admin/administrators'];
        yield 'other shop resource' => ['../orders'];
        yield 'injected query' => ['EUR?itemsPerPage=1000'];
    }

    private function requestedUrl(string $code): string
    {
        $requestedUrl = null;
        $httpClient = new MockHttpClient(
            static function (string $method, string $url) use (&$requestedUrl): MockResponse {
                $requestedUrl = $url;

                return new MockResponse('{}');
            },
            self::BASE_URI,
        );

        (new Fetch($httpClient))($code);

        self::assertIsString($requestedUrl);

        return $requestedUrl;
    }
}
