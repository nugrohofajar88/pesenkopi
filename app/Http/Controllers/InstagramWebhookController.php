<?php

namespace App\Http\Controllers;

use App\Models\InstagramMention;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;

class InstagramWebhookController extends Controller
{
    /**
     * Verifikasi awal dari Meta waktu daftar webhook di App Dashboard.
     */
    public function verify(Request $request): Response
    {
        $mode = $request->query('hub_mode');
        $token = (string) $request->query('hub_verify_token', '');
        $challenge = (string) $request->query('hub_challenge', '');

        if ($mode === 'subscribe' && hash_equals((string) config('services.instagram.verify_token'), $token)) {
            return response($challenge, 200)->header('Content-Type', 'text/plain');
        }

        return response('Forbidden', 403);
    }

    /**
     * Event masuk tiap akun @nafcaff di-mention. Harus cepat (Meta retry kalau
     * lambat/gagal) - cuma validasi signature + insert ke DB, tanpa proses berat.
     */
    public function receive(Request $request): JsonResponse
    {
        $secret = config('services.instagram.app_secret');

        if ($secret) {
            $signature = (string) $request->header('X-Hub-Signature-256', '');
            $expected = 'sha256='.hash_hmac('sha256', $request->getContent(), $secret);

            if (! hash_equals($expected, $signature)) {
                Log::warning('Instagram webhook: signature tidak cocok, event ditolak.');

                return response()->json(['error' => 'invalid signature'], 403);
            }
        }

        $entries = $request->input('entry', []);

        foreach ($entries as $entry) {
            foreach ($entry['changes'] ?? [] as $change) {
                if (($change['field'] ?? null) !== 'mentions') {
                    continue;
                }

                InstagramMention::create([
                    'ig_account_id' => $entry['id'] ?? null,
                    'media_id' => $change['value']['media_id'] ?? null,
                    'comment_id' => $change['value']['comment_id'] ?? null,
                    'event_time' => $entry['time'] ?? null,
                    'payload' => $change,
                ]);
            }
        }

        return response()->json(['status' => 'ok']);
    }

    /**
     * Ditarik dari cronjob eksternal tiap jam. Mention yang dikembalikan langsung
     * ditandai processed_at supaya pull berikutnya cuma dapat yang baru.
     */
    public function unread(Request $request): JsonResponse
    {
        $token = (string) $request->query('token', '');

        if (! hash_equals((string) config('services.instagram.unread_token'), $token)) {
            return response()->json(['error' => 'unauthorized'], 403);
        }

        $mentions = InstagramMention::whereNull('processed_at')->orderBy('id')->get();

        InstagramMention::whereIn('id', $mentions->pluck('id'))->update(['processed_at' => now()]);

        return response()->json([
            'mentions' => $mentions->map(fn (InstagramMention $mention): array => [
                'id' => $mention->id,
                'ig_account_id' => $mention->ig_account_id,
                'media_id' => $mention->media_id,
                'comment_id' => $mention->comment_id,
                'event_time' => $mention->event_time,
                'created_at' => $mention->created_at?->toIso8601String(),
            ])->values(),
        ]);
    }
}
