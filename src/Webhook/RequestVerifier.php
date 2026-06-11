<?php

declare(strict_types=1);

namespace SenderKit\Symfony\Webhook;

use SenderKit\Exception\SignatureVerificationException;
use SenderKit\Webhook\WebhookEvent;
use SenderKit\Webhook\WebhookVerifier;
use Symfony\Component\HttpFoundation\Request;

final class RequestVerifier
{
    public function __construct(
        private readonly WebhookVerifier $verifier,
        private readonly ?string $configuredSecret = null,
    ) {
    }

    /**
     * Verify a SenderKit webhook from a Symfony Request.
     *
     * @param string|null $secret Overrides the bundle-configured webhook secret.
     *
     * @throws \RuntimeException              If no webhook secret is configured anywhere.
     * @throws SignatureVerificationException If the signature does not match.
     */
    public function verify(Request $request, ?string $secret = null, int $toleranceSeconds = 300): WebhookEvent
    {
        $secret ??= $this->configuredSecret;
        if ($secret === null || $secret === '') {
            throw new \RuntimeException(
                'No SenderKit webhook secret configured. Set SENDERKIT_WEBHOOK_SECRET '
                . '(config key "senderkit.webhook_secret") or pass $secret explicitly.',
            );
        }

        return $this->verifier->verify(
            rawBody: (string) $request->getContent(),
            signatureHeader: (string) $request->headers->get('X-SenderKit-Signature', ''),
            secret: $secret,
            toleranceSeconds: $toleranceSeconds,
            eventType: $request->headers->get('X-SenderKit-Event'),
            deliveryId: $request->headers->get('X-SenderKit-Delivery'),
        );
    }
}
