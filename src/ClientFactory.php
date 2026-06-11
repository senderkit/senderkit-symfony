<?php

declare(strict_types=1);

namespace SenderKit\Symfony;

use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestFactoryInterface;
use Psr\Http\Message\StreamFactoryInterface;
use SenderKit\Client;

/**
 * @internal Lazily validates configuration when the client is first resolved.
 */
final class ClientFactory
{
    public static function create(
        string $apiKey,
        string $baseUrl,
        int $timeoutMs,
        int $maxRetries,
        ?ClientInterface $httpClient = null,
        ?RequestFactoryInterface $requestFactory = null,
        ?StreamFactoryInterface $streamFactory = null,
    ): Client {
        if ($apiKey === '') {
            throw new \RuntimeException(
                'SenderKit API key is not configured. Set SENDERKIT_API_KEY '
                . '(config key "senderkit.api_key" in config/packages/senderkit.yaml).',
            );
        }

        return new Client(
            apiKey: $apiKey,
            baseUrl: $baseUrl,
            timeoutMs: $timeoutMs,
            maxRetries: $maxRetries,
            httpClient: $httpClient,
            requestFactory: $requestFactory,
            streamFactory: $streamFactory,
        );
    }
}
