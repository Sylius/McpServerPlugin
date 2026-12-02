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

namespace Tests\Sylius\McpServerPlugin\Functional;

use Mcp\Schema\Content\ImageContent;
use Mcp\Schema\Content\TextContent;
use PHPUnit\Framework\Attributes\DataProvider;
use Sylius\McpServerPlugin\Tool\Order\Complete;
use Sylius\McpServerPlugin\Tool\Product\Fetch;
use Sylius\McpServerPlugin\Tool\Product\Search;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\HttpClient\Response\JsonMockResponse;
use Symfony\Component\HttpClient\Response\MockResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Tests\Sylius\McpServerPlugin\Functional\HttpClient\RecordingMockResponseFactory;

final class ShopApiHostTest extends KernelTestCase
{
    private const SHOP_API_URL = 'https://localhost:8000/api/v2/shop/';

    private const PRODUCT_URL = self::SHOP_API_URL . 'products/MUG';

    private RecordingMockResponseFactory $shopApi;

    protected function setUp(): void
    {
        self::bootKernel();

        $shopApi = self::getContainer()->get(RecordingMockResponseFactory::class);
        \assert($shopApi instanceof RecordingMockResponseFactory);
        $this->shopApi = $shopApi;
    }

    public function testFetchProductCallsConfiguredShopApiRegardlessOfRequestHost(): void
    {
        $this->pushRequestFromAttackerHost();
        $this->fetchProduct();

        $this->assertSame([self::PRODUCT_URL], $this->shopApi->requestedUrls());
    }

    public function testSearchProductsCallsConfiguredShopApiRegardlessOfRequestHost(): void
    {
        $this->pushRequestFromAttackerHost();

        /** @var Search $search */
        $search = self::getContainer()->get(Search::class);
        $search('mug');

        $requestedUrls = $this->shopApi->requestedUrls();
        $this->assertCount(1, $requestedUrls);
        $this->assertStringStartsWith(self::SHOP_API_URL . 'products?', $requestedUrls[0]);
    }

    #[DataProvider('provideUntrustedPrivateNetworkImageUrls')]
    public function testFetchProductDoesNotDownloadImagesFromUntrustedPrivateNetworkHosts(string $imageUrl): void
    {
        $contents = $this->fetchProductWithImage($imageUrl);

        $this->assertNotContains($imageUrl, $this->shopApi->requestedUrls());
        $this->assertCount(1, $contents);
        $this->assertInstanceOf(TextContent::class, $contents[0]);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function provideUntrustedPrivateNetworkImageUrls(): iterable
    {
        yield 'cloud metadata endpoint' => ['http://169.254.169.254/latest/meta-data/iam/security-credentials/'];
        yield 'shop host on another port' => ['https://localhost:9000/media/mug.jpg'];
        yield 'shop host over another scheme' => ['http://localhost:8000/media/mug.jpg'];
    }

    #[DataProvider('provideDownloadableImageUrls')]
    public function testFetchProductDownloadsImagesFromTrustedOrPublicHosts(string $imageUrl): void
    {
        $contents = $this->fetchProductWithImage($imageUrl);

        $this->assertCount(2, $contents);
        $this->assertInstanceOf(ImageContent::class, $contents[1]);
        $this->assertSame('image', base64_decode($contents[1]->data));
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function provideDownloadableImageUrls(): iterable
    {
        yield 'shop origin' => ['https://localhost:8000/media/cache/sylius_shop_product_thumbnail/mug.jpg'];
        yield 'public host' => ['https://8.8.8.8/media/mug.jpg'];
        yield 'private network allowed host' => ['http://media.internal:9000/mug.jpg'];
    }

    public function testCompleteCheckoutReturnsUrlOnConfiguredShopHostRegardlessOfRequestHost(): void
    {
        $this->pushRequestFromAttackerHost();

        /** @var Complete $complete */
        $complete = self::getContainer()->get(Complete::class);

        $this->assertSame('https://localhost:8000/checkout/resume/TOKEN', $this->checkoutUrl($complete));
    }

    public function testCompleteCheckoutReturnsUrlOnConfiguredShopUrlWhenShopApiIsInternal(): void
    {
        $complete = new Complete('http://nginx/api/v2/shop/', 'https://myshop.example.com/');

        $this->assertSame('https://myshop.example.com/checkout/resume/TOKEN', $this->checkoutUrl($complete));
    }

    private function checkoutUrl(Complete $complete): mixed
    {
        $result = json_decode($complete('TOKEN'), true);
        \assert(\is_array($result));

        return $result['checkout_url'];
    }

    private function pushRequestFromAttackerHost(): void
    {
        /** @var RequestStack $requestStack */
        $requestStack = self::getContainer()->get('request_stack');
        $requestStack->push(Request::create('https://attacker.example/mcp/shop', 'POST'));
    }

    /**
     * @return array<int, mixed>
     */
    private function fetchProduct(): array
    {
        /** @var Fetch $fetch */
        $fetch = self::getContainer()->get(Fetch::class);

        return $fetch('MUG');
    }

    /**
     * @return array<int, mixed>
     */
    private function fetchProductWithImage(string $imageUrl): array
    {
        $this->shopApi->respondTo(self::PRODUCT_URL, $this->productResponse($imageUrl));
        $this->shopApi->respondTo($imageUrl, new MockResponse('image', ['response_headers' => ['content-type' => 'image/jpeg']]));

        return $this->fetchProduct();
    }

    private function productResponse(string $imageUrl): JsonMockResponse
    {
        return new JsonMockResponse(
            ['code' => 'MUG', 'images' => [['path' => $imageUrl]]],
            ['response_headers' => ['content-type' => 'application/ld+json']],
        );
    }
}
