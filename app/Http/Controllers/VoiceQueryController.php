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
        $startedAt = microtime(true);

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
                'department' => $user->employee?->departmentRecord?->name ?? $user->employee?->department,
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

        // n8n bisa membalas 2 bentuk:
        // 1. Array polos hasil query SQL langsung: [{...}, {...}]
        // 2. Object berbungkus: { parsed_intent, query_params, results: [...] }
        // Normalisasi di sini agar frontend selalu menerima bentuk yang konsisten.
        if (is_array($payload) && array_is_list($payload)) {
            $results = $payload;
            $parsedIntent = null;
            $queryParams = null;
        } else {
            $results = $payload['results'] ?? $payload['data'] ?? [];
            $parsedIntent = $payload['parsed_intent'] ?? null;
            $queryParams = $payload['query_params'] ?? null;
        }

        $resultCount = is_countable($results) ? count($results) : null;
        $executionMs = (int) round((microtime(true) - $startedAt) * 1000);

        VoiceQueryLog::create([
            'user_id' => $user->id,
            'raw_transcript' => $validated['transcript'],
            'parsed_intent' => $parsedIntent,
            'query_params' => $queryParams,
            'result_count' => $resultCount,
            'execution_ms' => $executionMs,
            'status' => 'success',
            'created_at' => now(),
        ]);

        return response()->json([
            'parsed_intent' => $parsedIntent,
            'query_params' => $queryParams,
            'results' => $results,
            'result_count' => $resultCount,
        ]);
    }
}
