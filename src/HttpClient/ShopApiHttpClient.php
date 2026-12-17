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

use Symfony\Component\HttpClient\AsyncDecoratorTrait;
use Symfony\Component\HttpClient\NoPrivateNetworkHttpClient;
use Symfony\Component\HttpClient\Response\AsyncResponse;
use Symfony\Contracts\HttpClient\HttpClientInterface;
use Symfony\Contracts\HttpClient\ResponseInterface;
use Symfony\Contracts\Service\ResetInterface;

final class ShopApiHttpClient implements HttpClientInterface, ResetInterface
{
    use AsyncDecoratorTrait;

    private NoPrivateNetworkHttpClient $publicNetworkClient;

    private readonly ?string $shopOrigin;

    /** @var string[] */
    private readonly array $privateNetworkAllowedHosts;

    /**
     * @param string[] $privateNetworkAllowedHosts
     */
    public function __construct(
        HttpClientInterface $client,
        string $shopBaseUri,
        array $privateNetworkAllowedHosts,
    ) {
        $this->client = $client;
        $this->publicNetworkClient = new NoPrivateNetworkHttpClient($client);
        $this->shopOrigin = UrlOrigin::of($shopBaseUri);
        $this->privateNetworkAllowedHosts = array_map('strtolower', $privateNetworkAllowedHosts);
    }

    public function request(string $method, string $url, array $options = []): ResponseInterface
    {
        if ($this->mayReachPrivateNetwork($url)) {
            return new AsyncResponse($this->client, $method, $url, $options);
        }

        return $this->publicNetworkClient->request($method, $url, $options);
    }

    public function withOptions(array $options): static
    {
        $clone = clone $this;
        $clone->client = $this->client->withOptions($options);
        $clone->publicNetworkClient = new NoPrivateNetworkHttpClient($clone->client);

        return $clone;
    }

    public function reset(): void
    {
        $this->publicNetworkClient->reset();
    }

    private function mayReachPrivateNetwork(string $url): bool
    {
        $parts = parse_url($url);
        if ($parts === false) {
            return false;
        }

        if (!isset($parts['host'])) {
            return !isset($parts['scheme']);
        }

        return UrlOrigin::of($url) === $this->shopOrigin ||
            \in_array(strtolower($parts['host']), $this->privateNetworkAllowedHosts, true);
    }
}
