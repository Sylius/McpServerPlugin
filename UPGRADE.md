# UPGRADE FROM `0.3.x` TO `0.4.0`

> [!IMPORTANT]
> Set `SYLIUS_MCP_SERVER_API_SHOP_BASE_URI` (and `SYLIUS_MCP_SERVER_SHOP_URL` if needed) **before** updating.
> Without it, all tools call `https://localhost:8000/api/v2/shop/` and stop working on any other host.

1. The Shop API base URI is no longer derived from the `Host` header of the incoming MCP request. It is always read from
   the `SYLIUS_MCP_SERVER_API_SHOP_BASE_URI` environment variable, which defaults to `https://localhost:8000/api/v2/shop/`.
   Set it explicitly in every environment where the default does not point to your shop:

    ```dotenv
    SYLIUS_MCP_SERVER_API_SHOP_BASE_URI=https://myshop.example.com/api/v2/shop/
    ```

1. The `checkout_url` returned by `complete_checkout` is no longer built from the incoming request either. It uses the new
   `SYLIUS_MCP_SERVER_SHOP_URL` environment variable and falls back to the origin of the API base URI when it is empty.
   Set it when the API base URI is an internal address that the customer's browser cannot reach:

    ```dotenv
    SYLIUS_MCP_SERVER_SHOP_URL=https://myshop.example.com
    ```

1. As a consequence, one MCP server works with the single channel resolved for the configured host. Shops relying on
   hostname-based channels being picked from the request host are no longer served per channel.

1. Requests to hosts other than the shop's origin (for example product images) are sent through Symfony's
   `NoPrivateNetworkHttpClient` and cannot reach private network addresses. Hosts that have to stay reachable can be listed
   in the `sylius_mcp_server.http_client.private_network_allowed_hosts` parameter:

    ```yaml
    parameters:
        sylius_mcp_server.http_client.private_network_allowed_hosts: ['media.internal']
    ```

1. `Sylius\McpServerPlugin\HttpClient\RequestAwareShopApiClient` has been removed and replaced by
   `Sylius\McpServerPlugin\HttpClient\ShopApiHttpClient`. The `sylius_mcp_server.http_client.api_shop` and
   `sylius_mcp_server.http_client.api_shop_merge_patch` service ids are unchanged.

1. The `Sylius\McpServerPlugin\Tool\Order\Complete` constructor signature has changed:

    ```diff
    public function __construct(
    -   private RequestStack $requestStack,
    +   private string $shopBaseUri,
    +   private string $shopUrl = '',
    )
    ```

1. `symfony/http-client` (`^6.4.51 || ^7.4.24 || ^8.1.12`) and `symfony/http-foundation` (`^6.4.41 || ^7.4.13 || ^8.0.13`) are now required
   directly, at versions containing the security fixes of `NoPrivateNetworkHttpClient` and `IpUtils`.
