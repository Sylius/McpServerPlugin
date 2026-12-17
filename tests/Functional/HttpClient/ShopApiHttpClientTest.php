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

namespace Tests\Sylius\McpServerPlugin\Functional\HttpClient;

use PHPUnit\Framework\TestCase;
use Sylius\McpServerPlugin\HttpClient\ShopApiHttpClient;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

final class ShopApiHttpClientTest extends TestCase
{
    private const SHOP_API_URL = 'https://localhost:8000/api/v2/shop/';

    public function testStreamsResponsesFromShopOriginAndPublicHostsTogether(): void
    {
        $client = new ShopApiHttpClient(
            new MockHttpClient([new MockResponse('shop'), new MockResponse('public')], self::SHOP_API_URL),
            self::SHOP_API_URL,
            [],
        );

        $shopResponse = $client->request('GET', 'products');
        $publicResponse = $client->request('GET', 'https://8.8.8.8/media/mug.jpg');

        $contents = [];
        foreach ($client->stream([$shopResponse, $publicResponse]) as $response => $chunk) {
            if ($chunk->isLast()) {
                $contents[$response->getInfo('url')] = $response->getContent();
            }
        }

        $this->assertSame([
            self::SHOP_API_URL . 'products' => 'shop',
            'https://8.8.8.8/media/mug.jpg' => 'public',
        ], $contents);
    }

    public function testStreamsSingleResponseFromPublicHost(): void
    {
        $client = new ShopApiHttpClient(new MockHttpClient([new MockResponse('public')]), self::SHOP_API_URL, []);

        $response = $client->request('GET', 'https://8.8.8.8/media/mug.jpg');

        $streamed = '';
        foreach ($client->stream($response) as $chunk) {
            $streamed .= $chunk->getContent();
        }

        $this->assertSame('public', $streamed);
    }
}
