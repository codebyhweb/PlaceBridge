<?php

namespace app\services;

use app\models\PaymentSetting;

/**
 * Paystack server-side integration.
 *
 * The mode is controlled by payment_settings.payment_mode:
 *   manual → no online payment is offered
 *   online → only Paystack is offered
 *   both   → Paystack + manual (office) recording
 *
 * Nothing is marked paid client-side: the redirect-back handler always asks
 * Paystack for the transaction state before a payment is confirmed.
 */
class PaystackService
{
    private static function secret(): ?string
    {
        $key = PaymentSetting::get('paystack_secret_key');
        return $key !== null && trim($key) !== '' ? trim($key) : null;
    }

    private static function baseUrl(): string
    {
        $url = PaymentSetting::get('paystack_base_url', 'https://api.paystack.co');
        return rtrim((string) $url, '/');
    }

    public static function enabled(): bool
    {
        return PaymentSetting::onlineAllowed() && self::secret() !== null;
    }

    /**
     * Initialise a transaction. Returns the Paystack response data
     * (authorization_url, access_code, reference) or an error array.
     *
     * @return array{ok: bool, data?: array, error?: string}
     */
    public static function initialize(array $payload): array
    {
        if (!self::enabled()) {
            return ['ok' => false, 'error' => 'Online payment is not enabled.'];
        }
        $response = self::request('POST', '/transaction/initialize', $payload);
        if (!($response['ok'] ?? false)) {
            return $response;
        }
        $body = $response['body'];
        if (empty($body['status'])) {
            return ['ok' => false, 'error' => (string) ($body['message'] ?? 'Paystack rejected the transaction.')];
        }
        return ['ok' => true, 'data' => (array) ($body['data'] ?? [])];
    }

    /**
     * Verify a transaction by reference. The amount is compared with what the
     * student is expected to pay, so a forged callback cannot underpay.
     *
     * @return array{ok: bool, data?: array, error?: string}
     */
    public static function verify(string $reference, ?float $expectedAmountNaira = null): array
    {
        if (!self::enabled()) {
            return ['ok' => false, 'error' => 'Online payment is not enabled.'];
        }
        $response = self::request('GET', '/transaction/verify/' . rawurlencode($reference));
        if (!($response['ok'] ?? false)) {
            return $response;
        }
        $body = $response['body'];
        if (empty($body['status'])) {
            return ['ok' => false, 'error' => (string) ($body['message'] ?? 'Verification failed.')];
        }
        $data = (array) ($body['data'] ?? []);
        if (($data['status'] ?? '') !== 'success') {
            return ['ok' => false, 'error' => 'The transaction was not successful (' . (string) ($data['status'] ?? 'unknown') . ').'];
        }

        if ($expectedAmountNaira !== null) {
            $paid = ((int) ($data['amount'] ?? 0)) / 100;
            // Allow a 1 naira tolerance for rounding.
            if ($paid + 1 < $expectedAmountNaira) {
                return ['ok' => false, 'error' => 'The amount paid (₦' . number_format($paid, 2) . ') is less than the expected ₦' . number_format($expectedAmountNaira, 2) . '.'];
            }
        }

        return ['ok' => true, 'data' => $data];
    }

    /**
     * Minimal HTTP client (no cURL dependency assumed).
     *
     * @return array{ok: bool, body: array, error?: string}
     */
    private static function request(string $method, string $path, array $payload = []): array
    {
        $url = self::baseUrl() . $path;
        $headers = [
            'Authorization: Bearer ' . self::secret(),
            'Content-Type: application/json',
            'Accept: application/json',
        ];

        $context = stream_context_create([
            'http' => [
                'method' => $method,
                'header' => implode("\r\n", $headers),
                'timeout' => 20,
                'ignore_errors' => true,
                'content' => $method === 'POST' ? json_encode($payload) : '',
            ],
        ]);

        $raw = @file_get_contents($url, false, $context);
        if ($raw === false) {
            return ['ok' => false, 'body' => [], 'error' => 'Could not reach Paystack. Check your internet connection.'];
        }
        $decoded = json_decode($raw, true);
        if (!is_array($decoded)) {
            return ['ok' => false, 'body' => [], 'error' => 'Unexpected response from Paystack.'];
        }
        return ['ok' => true, 'body' => $decoded];
    }

    /** Build the absolute callback URL for the current host. */
    public static function callbackUrl(string $reference): string
    {
        $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
        return $scheme . '://' . $host . '/portal/payment/callback?reference=' . rawurlencode($reference);
    }
}
