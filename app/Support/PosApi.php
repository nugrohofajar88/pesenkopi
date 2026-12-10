<?php

namespace App\Support;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

/**
 * Klien ke endpoint PUBLIK simple-pos-backoffice (/api/public/*) - situs ini
 * (pesenkopi) sepenuhnya BFF server-side, tidak ada panggilan API dari browser
 * sama sekali, jadi tidak ada isu CORS. Tidak perlu token - endpoint publik
 * memang didesain tanpa auth (lihat routes/api.php di simple-pos-backoffice).
 */
class PosApi
{
    /** Menu aktif, nested (kategori->produk->modifier). */
    public function menu(): array
    {
        return $this->request('GET', '/public/menu')['data'] ?? [];
    }

    /**
     * Hitung & format pesanan tamu jadi pesan WA siap-kirim - TIDAK membuat order
     * apa pun di backend (lihat AGENTS.md simple-pos-backoffice: order baru masuk
     * sistem cuma kalau admin input manual, setelah nego lewat chat WA). $payload
     * sudah dlm bentuk snake_case sesuai validasi PublicOrderController::store().
     *
     * @return array{subtotal:int,total:int,whatsappUrl:?string}
     */
    public function buildOrderMessage(array $payload): array
    {
        return $this->request('POST', '/public/orders', ['json' => $payload])['data'] ?? [];
    }

    protected function request(string $method, string $uri, array $options = []): array
    {
        $response = $this->client()->send($method, ltrim($uri, '/'), $options);

        return $this->decode($response);
    }

    protected function client(): PendingRequest
    {
        return Http::acceptJson()
            ->baseUrl(rtrim((string) config('services.pos_api.base_url'), '/').'/')
            ->timeout(15)
            ->asJson();
    }

    protected function decode(Response $response): array
    {
        if ($response->successful()) {
            return $response->json();
        }

        $body = $response->json();
        $message = data_get($body, 'message', 'Permintaan ke server gagal.');
        $errors = data_get($body, 'errors', []);

        throw new PosApiException($response->status(), $message, is_array($errors) ? $errors : []);
    }
}
