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

use Symfony\Component\HttpClient\Response\JsonMockResponse;
use Symfony\Component\HttpClient\Response\MockResponse;
use Symfony\Contracts\HttpClient\ResponseInterface;

final class RecordingMockResponseFactory
{
    /** @var array<string, MockResponse> */
    private array $responses = [];

    /** @var string[] */
    private array $requestedUrls = [];

    public function respondTo(string $url, MockResponse $response): void
    {
        $this->responses[$url] = $response;
    }

    /**
     * @return string[]
     */
    public function requestedUrls(): array
    {
        return $this->requestedUrls;
    }

    /**
     * @param array<string, mixed> $options
     */
    public function __invoke(string $method, string $url, array $options = []): ResponseInterface
    {
        $this->requestedUrls[] = $url;

        return $this->responses[$url] ?? new JsonMockResponse();
    }
}
