<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class PaymentGatewayService
{
    /**
     * Membuat transaksi Midtrans Snap dan mengembalikan token + redirect_url.
     */
    public function createMidtransSnap(array $orderData): array
    {
        $serverKey = (string) config('services.midtrans.server_key');
        $snapUrl   = (string) config('services.midtrans.snap_url', 'https://app.midtrans.com/snap/v1/transactions');

        $payload = [
            'transaction_details' => [
                'order_id'     => (string) $orderData['order_code'],
                'gross_amount' => (int) round((float) $orderData['amount']),
            ],
            'customer_details' => [
                'first_name' => (string) ($orderData['customer_name'] ?? 'Pelanggan Jajanan Hits'),
                'email'      => (string) ($orderData['customer_email'] ?? 'customer@jajanan-hits.local'),
                'phone'      => (string) ($orderData['customer_phone'] ?? '081234567890'),
            ],
            'enabled_payments' => $orderData['enabled_payments'] ?? [
                'gopay',
                'qris',
                'bca_va',
                'bni_va',
                'bri_va',
                'echannel',
                'permata_va',
                'cimb_va',
            ],
        ];

        $response = Http::withBasicAuth($serverKey, '')
            ->acceptJson()
            ->contentType('application/json')
            ->timeout(30)
            ->post($snapUrl, $payload);

        if ($response->failed()) {
            Log::error('Midtrans Snap creation failed', [
                'status' => $response->status(),
                'body'   => $response->body(),
            ]);

            throw new \RuntimeException('Gagal membuat transaksi Midtrans: ' . $response->body());
        }

        return $response->json();
    }

    /**
     * Mengecek status transaksi Midtrans berdasarkan order_id.
     */
    public function checkMidtransStatus(string $orderId): array
    {
        $serverKey = (string) config('services.midtrans.server_key');
        $coreUrl   = rtrim((string) config('services.midtrans.core_url', 'https://api.midtrans.com/v2'), '/');

        $response = Http::withBasicAuth($serverKey, '')
            ->acceptJson()
            ->timeout(30)
            ->get("{$coreUrl}/{$orderId}/status");

        if ($response->failed()) {
            Log::error('Midtrans status check failed', [
                'order_id' => $orderId,
                'status'   => $response->status(),
                'body'     => $response->body(),
            ]);

            throw new \RuntimeException('Gagal mengecek status Midtrans: ' . $response->body());
        }

        return $response->json();
    }

    /**
     * Memverifikasi signature SHA-512 notifikasi/webhook Midtrans.
     */
    public function verifyMidtransSignature(string $orderId, string $statusCode, string $grossAmount, string $signatureKey): bool
    {
        $serverKey = (string) config('services.midtrans.server_key');
        $raw       = $orderId . $statusCode . $grossAmount . $serverKey;
        $expected  = hash('sha512', $raw);

        return hash_equals($expected, $signatureKey);
    }

    /**
     * Membuat sesi checkout DOKU menggunakan HMAC-SHA256 signature.
     */
    public function createDokuCheckout(array $orderData): array
    {
        $clientId  = (string) config('services.doku.client_id');
        $secretKey = (string) config('services.doku.secret_key');
        $baseUrl   = rtrim((string) config('services.doku.base_url', 'https://api-sandbox.doku.com'), '/');
        $path      = '/' . ltrim((string) config('services.doku.checkout_path', '/checkout/v1/payment'), '/');

        $requestId = 'REQ-' . strtoupper(uniqid());
        $timestamp = gmdate('Y-m-d\TH:i:s\Z');

        $body = [
            'order' => [
                'invoice_number' => (string) $orderData['order_code'],
                'amount'         => (int) round((float) $orderData['amount']),
                'currency'       => 'IDR',
                'callback_url'   => (string) ($orderData['callback_url'] ?? url('/')),
            ],
            'payment' => [
                'payment_due_date' => 60,
            ],
            'customer' => [
                'name'  => (string) ($orderData['customer_name'] ?? 'Pelanggan Jajanan Hits'),
                'email' => (string) ($orderData['customer_email'] ?? 'customer@jajanan-hits.local'),
                'phone' => (string) ($orderData['customer_phone'] ?? '081234567890'),
            ],
        ];

        $jsonBody = json_encode($body, JSON_UNESCAPED_SLASHES);
        $digest   = base64_encode(hash('sha256', $jsonBody, true));

        $signString = "Client-Id:{$clientId}\n"
                    . "Request-Id:{$requestId}\n"
                    . "Request-Timestamp:{$timestamp}\n"
                    . "Request-Target:{$path}\n"
                    . "Digest:{$digest}";

        $signature = 'HMACSHA256=' . base64_encode(hash_hmac('sha256', $signString, $secretKey, true));

        $response = Http::withHeaders([
            'Client-Id'         => $clientId,
            'Request-Id'        => $requestId,
            'Request-Timestamp' => $timestamp,
            'Signature'       => $signature,
            'Content-Type'      => 'application/json',
            'Accept'            => 'application/json',
        ])->withBody($jsonBody, 'application/json')
            ->timeout(30)
            ->post($baseUrl . $path);

        if ($response->failed()) {
            Log::error('DOKU Checkout creation failed', [
                'status' => $response->status(),
                'body'   => $response->body(),
            ]);

            throw new \RuntimeException('Gagal membuat transaksi DOKU: ' . $response->body());
        }

        return $response->json();
    }
}