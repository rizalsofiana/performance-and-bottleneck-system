<?php

namespace App\Http\Controllers;

use App\Models\VoiceQueryLog;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Proxy voice command: browser (Web Speech API) -> Laravel -> webhook n8n.
 *
 * Kontrak request ke n8n: { transcript, user_id, role, department }
 * Kontrak response yang diharapkan dari n8n:
 *   { parsed_intent, query_params, results: [...], result_count }
 */
class VoiceQueryController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'transcript' => ['required', 'string', 'max:500'],
        ]);

        $user = $request->user();
        $webhookUrl = config('services.n8n.voice_webhook_url');

        if (empty($webhookUrl)) {
            return response()->json([
                'message' => 'URL webhook n8n belum dikonfigurasi (N8N_VOICE_WEBHOOK_URL).',
            ], 500);
        }

        try {
            $response = Http::timeout(15)->post($webhookUrl, [
                'transcript' => $validated['transcript'],
                'user_id' => $user->id,
                'role' => $user->role,
                'department' => $user->employee?->department,
            ]);
        } catch (ConnectionException $e) {
            Log::warning('Gagal menghubungi webhook n8n voice command.', ['error' => $e->getMessage()]);

            return response()->json([
                'message' => 'Tidak dapat menghubungi server n8n. Pastikan n8n aktif dan workflow sudah di-listen/activate.',
            ], 503);
        }

        if ($response->failed()) {
            Log::warning('Webhook n8n voice command mengembalikan error.', [
                'status' => $response->status(),
                'body' => $response->body(),
            ]);

            return response()->json([
                'message' => 'n8n gagal memproses perintah suara (status '.$response->status().'). Pastikan workflow sudah di-Activate.',
            ], 502);
        }

        $payload = $response->json() ?? [];
        $results = $payload['results'] ?? [];
        $resultCount = is_countable($results) ? count($results) : null;

        VoiceQueryLog::create([
            'user_id' => $user->id,
            'raw_transcript' => $validated['transcript'],
            'parsed_intent' => $payload['parsed_intent'] ?? null,
            'query_params' => $payload['query_params'] ?? null,
            'result_count' => $resultCount,
            'created_at' => now(),
        ]);

        return response()->json([
            'parsed_intent' => $payload['parsed_intent'] ?? null,
            'query_params' => $payload['query_params'] ?? null,
            'results' => $results,
            'result_count' => $resultCount,
        ]);
    }
}
