<?php

declare(strict_types=1);

namespace SenderKit\Symfony\Tests;

use SenderKit\Client;
use SenderKit\Webhook\WebhookVerifier;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

final class BundleTest extends KernelTestCase
{
    protected static function getKernelClass(): string
    {
        return TestKernel::class;
    }

    protected function tearDown(): void
    {
        // Booting the kernel leaves a global exception handler registered, which
        // PHPUnit 11 flags as a risky test. Pop it — but only for the tests that
        // actually booted, and only the exception handler (the kernel doesn't
        // leave a stray error handler, so restoring that would remove PHPUnit's).
        $booted = static::$kernel !== null;

        parent::tearDown();

        if ($booted) {
            restore_exception_handler();
        }
    }

    public function test_kernel_boots_and_container_resolves_client(): void
    {
        self::bootKernel();
        $client = static::getContainer()->get(Client::class);

        $this->assertInstanceOf(Client::class, $client);
        $this->assertSame('test', $client->mode);
    }

    public function test_webhook_verifier_service_registered(): void
    {
        self::bootKernel();
        $this->assertInstanceOf(WebhookVerifier::class, static::getContainer()->get(WebhookVerifier::class));
    }

    public function test_webhook_secret_parameter_set(): void
    {
        self::bootKernel();
        $this->assertSame('whsec_bundle', static::getContainer()->getParameter('senderkit.webhook_secret'));
    }

    public function test_psr18_client_service_wired(): void
    {
        self::bootKernel();
        $psr18 = static::getContainer()->get('senderkit.psr18_client');
        $this->assertInstanceOf(\Symfony\Component\HttpClient\Psr18Client::class, $psr18);

        $inner = (new \ReflectionProperty($psr18, 'client'))->getValue($psr18);
        $this->assertNotInstanceOf(\Symfony\Component\HttpClient\NativeHttpClient::class, $inner);
        $this->assertSame(static::getContainer()->get('http_client'), $inner);
    }

    public function test_missing_api_key_throws_actionable_error(): void
    {
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessageMatches('/SENDERKIT_API_KEY/');
        \SenderKit\Symfony\ClientFactory::create('', 'https://api.senderkit.com', 30000, 2);
    }

    public function test_request_verifier_service_registered(): void
    {
        self::bootKernel();
        $this->assertInstanceOf(
            \SenderKit\Symfony\Webhook\RequestVerifier::class,
            static::getContainer()->get(\SenderKit\Symfony\Webhook\RequestVerifier::class),
        );
    }
}
