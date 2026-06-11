<?php

declare(strict_types=1);

namespace SenderKit\Symfony\Tests;

use PHPUnit\Framework\TestCase;
use SenderKit\Exception\SignatureVerificationException;
use SenderKit\Symfony\Webhook\RequestVerifier;
use SenderKit\Webhook\WebhookVerifier;
use Symfony\Component\HttpFoundation\Request;

final class RequestVerifierTest extends TestCase
{
    private const SECRET = 'whsec_sf';

    private function signedRequest(string $body, string $secret = self::SECRET): Request
    {
        $t = time();
        $mac = hash_hmac('sha256', $t . '.' . $body, $secret);

        return Request::create('/webhook', 'POST', server: [
            'HTTP_X_SENDERKIT_SIGNATURE' => "t={$t},v1={$mac}",
            'HTTP_X_SENDERKIT_EVENT' => 'message.delivered',
            'HTTP_X_SENDERKIT_DELIVERY' => 'del_9',
            'CONTENT_TYPE' => 'application/json',
        ], content: $body);
    }

    public function test_verifies_request_with_explicit_secret(): void
    {
        $event = (new RequestVerifier(new WebhookVerifier()))
            ->verify($this->signedRequest('{"id":"msg_9"}'), self::SECRET);

        $this->assertSame('message.delivered', $event->type);
        $this->assertSame('del_9', $event->deliveryId);
        $this->assertSame('msg_9', $event->payload['id']);
    }

    public function test_falls_back_to_configured_secret(): void
    {
        $verifier = new RequestVerifier(new WebhookVerifier(), configuredSecret: self::SECRET);
        $event = $verifier->verify($this->signedRequest('{"id":"msg_9"}'));

        $this->assertSame('msg_9', $event->payload['id']);
    }

    public function test_no_secret_anywhere_throws(): void
    {
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessageMatches('/SENDERKIT_WEBHOOK_SECRET/');
        (new RequestVerifier(new WebhookVerifier()))->verify($this->signedRequest('{}'));
    }

    public function test_tampered_body_throws(): void
    {
        $request = $this->signedRequest('{"id":"original"}', 'whsec_other');
        $this->expectException(SignatureVerificationException::class);
        (new RequestVerifier(new WebhookVerifier(), configuredSecret: self::SECRET))->verify($request);
    }
}
