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
        $serverKey = trim((string) config('services.midtrans.server_key'));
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
        $serverKey = trim((string) config('services.midtrans.server_key'));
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
        $serverKey = trim((string) config('services.midtrans.server_key'));
        $raw       = $orderId . $statusCode . $grossAmount . $serverKey;
        $expected  = hash('sha512', $raw);

        return hash_equals($expected, $signatureKey);
    }
}