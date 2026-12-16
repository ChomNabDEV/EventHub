<?php

namespace App\Services;

use App\Models\BillingPayment;
use App\Models\SubscriptionPlan;
use App\Models\User;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;

class PayWayGateway
{
    /** Create a server-side ABA KHQR payment request for a subscription invoice. */
    public function createTransactionId(): string
    {
        // ABA QR API transaction IDs are limited to 20 characters.
        return strtoupper(Str::random(20));
    }

    public function createSubscriptionQr(BillingPayment $payment, SubscriptionPlan $plan, User $payer, string $tranId): array
    {
        [$merchantId, $apiKey, $baseUrl, $callbackUrl] = $this->credentials();

        $currency = strtoupper((string) $payment->currency);
        $amount = $this->formatAmount((float) $payment->amount, $currency);
        $lifetime = max(3, min(120, (int) config('payway.lifetime_minutes', 10)));
        if ($tranId === '' || strlen($tranId) > 20) {
            throw new RuntimeException('ABA PayWay transaction ID must be between 1 and 20 characters.');
        }
        $reqTime = now('UTC')->format('YmdHis');

        $nameParts = preg_split('/\s+/', trim((string) $payer->name), 2) ?: [''];
        $firstName = mb_substr((string) ($nameParts[0] ?? ''), 0, 20);
        $lastName = mb_substr((string) ($nameParts[1] ?? ''), 0, 20);
        $email = mb_substr((string) $payer->email, 0, 50);

        $items = base64_encode(json_encode([
            [
                'name' => mb_substr('EventHub '.$plan->name.' subscription', 0, 100),
                'quantity' => 1,
                'price' => (float) $amount,
            ],
        ], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));

        $callbackEncoded = base64_encode($callbackUrl);
        $returnParams = json_encode([
            'billing_payment_id' => $payment->id,
            'organization_id' => $payment->organization_id,
            'subscription_id' => $payment->subscription_id,
        ], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);

        // Keep this field order exactly aligned with ABA's current QR API signing specification.
        $fields = [
            'req_time' => $reqTime,
            'merchant_id' => $merchantId,
            'tran_id' => $tranId,
            'amount' => $amount,
            'items' => $items,
            'first_name' => $firstName,
            'last_name' => $lastName,
            'email' => $email,
            'phone' => '',
            'purchase_type' => 'purchase',
            'payment_option' => (string) config('payway.payment_option', 'abapay_khqr'),
            'callback_url' => $callbackEncoded,
            'return_deeplink' => '',
            'currency' => $currency,
            'custom_fields' => '',
            'return_params' => $returnParams,
            'payout' => '',
            'lifetime' => (string) $lifetime,
            'qr_image_template' => (string) config('payway.qr_image_template', 'template3_color'),
            'credit_narration' => '',
            'debit_narration' => '',
            'extra_response_fields' => [],
        ];

        $signingString = implode('', [
            $fields['req_time'],
            $fields['merchant_id'],
            $fields['tran_id'],
            $fields['amount'],
            $fields['items'],
            $fields['first_name'],
            $fields['last_name'],
            $fields['email'],
            $fields['phone'],
            $fields['purchase_type'],
            $fields['payment_option'],
            $fields['callback_url'],
            $fields['return_deeplink'],
            $fields['currency'],
            $fields['custom_fields'],
            $fields['return_params'],
            $fields['payout'],
            $fields['lifetime'],
            $fields['qr_image_template'],
            $fields['credit_narration'],
            $fields['debit_narration'],
            implode(',', $fields['extra_response_fields']),
        ]);

        $payload = $fields;
        $payload['hash'] = base64_encode(hash_hmac('sha512', $signingString, $apiKey, true));

        $response = Http::acceptJson()
            ->timeout((int) config('payway.timeout_seconds', 15))
            ->post($baseUrl.'/api/payment-gateway/v1/payments/generate-qr', $payload);

        $body = $this->decodeSuccessfulResponse($response, 'QR generation');
        $gatewayCode = (string) data_get($body, 'status.code', '');

        if ($gatewayCode !== '0') {
            throw new RuntimeException('ABA PayWay rejected the QR request: '.(string) data_get($body, 'status.message', 'Unknown gateway response.'));
        }

        $qrString = (string) data_get($body, 'qrString', '');
        $qrImage = (string) data_get($body, 'qrImage', '');

        if ($qrString === '' || $qrImage === '') {
            throw new RuntimeException('ABA PayWay returned an incomplete QR response.');
        }

        return [
            'transaction_id' => $tranId,
            'qr_string' => $qrString,
            'qr_image' => $qrImage,
            'deeplink' => (string) data_get($body, 'abapay_deeplink', ''),
            'checkout_qr_url' => (string) data_get($body, 'checkout_qr_url', ''),
            'expires_at' => now()->addMinutes($lifetime),
        ];
    }

    /** Ask ABA's Check Transaction API for authoritative payment status. */
    public function checkTransaction(string $tranId): array
    {
        [$merchantId, $apiKey, $baseUrl] = $this->credentials();
        $reqTime = now('UTC')->format('YmdHis');
        $signingString = $reqTime.$merchantId.$tranId;

        $payload = [
            'req_time' => $reqTime,
            'merchant_id' => $merchantId,
            'tran_id' => $tranId,
            'hash' => base64_encode(hash_hmac('sha512', $signingString, $apiKey, true)),
        ];

        $response = Http::acceptJson()
            ->timeout((int) config('payway.timeout_seconds', 15))
            ->post($baseUrl.'/api/payment-gateway/v1/payments/check-transaction-2', $payload);

        $body = $this->decodeSuccessfulResponse($response, 'transaction verification');
        $gatewayCode = (string) data_get($body, 'status.code', '');

        if (! in_array($gatewayCode, ['00', '0'], true)) {
            throw new RuntimeException('ABA PayWay could not verify this transaction: '.(string) data_get($body, 'status.message', 'Unknown gateway response.'));
        }

        $returnedId = (string) (data_get($body, 'data.transaction_id') ?? data_get($body, 'status.tran_id') ?? '');
        if ($returnedId !== '' && ! hash_equals($tranId, $returnedId)) {
            throw new RuntimeException('ABA PayWay returned a different transaction ID.');
        }

        $data = data_get($body, 'data');
        if (! is_array($data)) {
            throw new RuntimeException('ABA PayWay returned an invalid transaction status response.');
        }

        return $data;
    }

    private function credentials(): array
    {
        $merchantId = trim((string) config('payway.merchant_id'));
        $apiKey = trim((string) config('payway.api_key'));
        $baseUrl = rtrim(trim((string) config('payway.base_url')), '/');
        $callbackUrl = trim((string) config('payway.callback_url'));

        if ($merchantId === '' || $apiKey === '' || $baseUrl === '') {
            throw new RuntimeException('ABA PayWay is not configured. Add PAYWAY_MERCHANT_ID, PAYWAY_API_KEY and PAYWAY_BASE_URL to your .env file.');
        }

        if (! str_starts_with($baseUrl, 'https://')) {
            throw new RuntimeException('ABA PayWay base URL must use HTTPS.');
        }

        if ($callbackUrl === '' || ! str_starts_with($callbackUrl, 'https://')) {
            throw new RuntimeException('PAYWAY_CALLBACK_URL must be a public HTTPS URL. For local testing, use an HTTPS tunnel such as ngrok.');
        }

        return [$merchantId, $apiKey, $baseUrl, $callbackUrl];
    }

    private function formatAmount(float $amount, string $currency): string
    {
        if ($currency === 'USD') {
            if ($amount < 0.01) {
                throw new RuntimeException('ABA PayWay requires a minimum payment of USD 0.01.');
            }

            return number_format($amount, 2, '.', '');
        }

        if ($currency === 'KHR') {
            if ($amount < 100 || floor($amount) !== $amount) {
                throw new RuntimeException('ABA PayWay requires KHR payments to be whole numbers of at least 100៛.');
            }

            return (string) (int) $amount;
        }

        throw new RuntimeException('ABA PayWay supports USD and KHR for KHQR payments.');
    }

    private function decodeSuccessfulResponse(Response $response, string $operation): array
    {
        if (! $response->successful()) {
            throw new RuntimeException("ABA PayWay {$operation} request failed with HTTP {$response->status()}.");
        }

        $body = $response->json();
        if (! is_array($body)) {
            throw new RuntimeException("ABA PayWay returned an invalid response during {$operation}.");
        }

        return $body;
    }
}
