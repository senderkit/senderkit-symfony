<?php

declare(strict_types=1);

namespace SenderKit\Symfony\Tests;

use SenderKit\Symfony\SenderKitBundle;
use Symfony\Bundle\FrameworkBundle\FrameworkBundle;
use Symfony\Bundle\FrameworkBundle\Kernel\MicroKernelTrait;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\HttpKernel\Kernel;
use Symfony\Component\Routing\Loader\Configurator\RoutingConfigurator;

final class TestKernel extends Kernel
{
    use MicroKernelTrait;

    public function registerBundles(): iterable
    {
        return [new FrameworkBundle(), new SenderKitBundle()];
    }

    public function getCacheDir(): string
    {
        return sys_get_temp_dir() . '/senderkit-symfony-tests/cache';
    }

    public function getLogDir(): string
    {
        return sys_get_temp_dir() . '/senderkit-symfony-tests/log';
    }

    protected function configureContainer(ContainerConfigurator $container): void
    {
        $container->extension('framework', [
            'secret' => 'test',
            'test' => true,
            'http_method_override' => false,
            'handle_all_throwables' => true,
            'http_client' => [],
        ]);
        $container->extension('senderkit', [
            'api_key' => 'sk_test_bundle',
            'webhook_secret' => 'whsec_bundle',
        ]);
    }

    protected function configureRoutes(RoutingConfigurator $routes): void
    {
    }
}
