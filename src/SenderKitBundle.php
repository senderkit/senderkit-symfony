<?php

declare(strict_types=1);

namespace SenderKit\Symfony;

use SenderKit\Client;
use SenderKit\Symfony\Webhook\RequestVerifier;
use SenderKit\Webhook\WebhookVerifier;
use Symfony\Component\Config\Definition\Builder\ArrayNodeDefinition;
use Symfony\Component\Config\Definition\Configurator\DefinitionConfigurator;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\HttpClient\Psr18Client;
use Symfony\Component\HttpKernel\Bundle\AbstractBundle;

use function Symfony\Component\DependencyInjection\Loader\Configurator\param;
use function Symfony\Component\DependencyInjection\Loader\Configurator\service;

final class SenderKitBundle extends AbstractBundle
{
    protected string $extensionAlias = 'senderkit';

    public function configure(DefinitionConfigurator $definition): void
    {
        $rootNode = $definition->rootNode();
        // Symfony 6.4 types rootNode() as the base NodeDefinition; narrow for static analysis.
        assert($rootNode instanceof ArrayNodeDefinition);

        // Per-statement style: Symfony 6.4's fluent chain loses type information
        // after end(), which static analysis rejects.
        $children = $rootNode->children();
        $children->scalarNode('api_key')->defaultValue('');
        $children->scalarNode('base_url')->defaultValue('https://api.senderkit.com');
        $children->integerNode('timeout_ms')->defaultValue(30000);
        $children->integerNode('max_retries')->defaultValue(2);
        $children->scalarNode('webhook_secret')->defaultNull();
    }

    /** @param array<string,mixed> $config */
    public function loadExtension(array $config, ContainerConfigurator $container, ContainerBuilder $builder): void
    {
        $container->parameters()->set('senderkit.webhook_secret', $config['webhook_secret']);

        $services = $container->services();

        $client = $services->set('senderkit.client', Client::class)
            ->factory([ClientFactory::class, 'create'])
            ->arg('$apiKey', $config['api_key'])
            ->arg('$baseUrl', $config['base_url'])
            ->arg('$timeoutMs', $config['timeout_ms'])
            ->arg('$maxRetries', $config['max_retries']);

        if (class_exists(Psr18Client::class)) {
            // Psr18Client implements PSR-18 client AND PSR-17 factories.
            // Wire the framework's http_client so proxies, SSL settings, and
            // max_host_connections configured by the app are respected.
            $services->set('senderkit.psr18_client', Psr18Client::class)
                ->arg('$client', service('http_client')->nullOnInvalid())
                ->public();
            $client
                ->arg('$httpClient', service('senderkit.psr18_client'))
                ->arg('$requestFactory', service('senderkit.psr18_client'))
                ->arg('$streamFactory', service('senderkit.psr18_client'));
        }

        $services->alias(Client::class, 'senderkit.client')->public();

        $services->set('senderkit.webhook_verifier', WebhookVerifier::class);
        $services->alias(WebhookVerifier::class, 'senderkit.webhook_verifier')->public();

        $services->set('senderkit.request_verifier', RequestVerifier::class)
            ->arg('$verifier', service('senderkit.webhook_verifier'))
            ->arg('$configuredSecret', param('senderkit.webhook_secret'));
        $services->alias(RequestVerifier::class, 'senderkit.request_verifier')->public();
    }
}
