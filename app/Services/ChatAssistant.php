<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use RuntimeException;

class ChatAssistant
{
    public const MAX_QUESTION_LENGTH = 800;

    public function __construct(private MistralAIService $mistral)
    {
    }

    public function answer(string $question, int $userId): string
    {
        if (mb_strlen($question) > self::MAX_QUESTION_LENGTH) {
            return 'Reduce tu pregunta a 800 caracteres para que pueda responder.';
        }

        $normalized = preg_replace('/[^a-z0-9 ]+/', '', strtolower(Str::ascii($question)));
        $help = match (trim($normalized)) {
            'soporte', 'soporte tecnico', 'crear ticket', 'como crear un ticket' => ['soporte.tickets.create', 'Puedes registrar un ticket de soporte aquí: '],
            'mis tickets', 'ver mis tickets' => ['soporte.tickets.index', 'Consulta tus tickets de soporte aquí: '],
            'mi perfil', 'ver mi perfil', 'cambiar mi contrasena' => ['profile.index', 'Puedes gestionar tu perfil y contraseña aquí: '],
            default => null,
        };
        if ($help && Route::has($help[0])) {
            return $help[1] . route($help[0], [], false);
        }

        if (config('chat.provider') !== 'openai') {
            return $this->mistral->answerChat($question);
        }

        $key = config('chat.openai_api_key');
        if (!is_string($key) || $key === '') {
            throw new RuntimeException('El proveedor de IA no está configurado.', 401);
        }

        if (!$this->reserveOpenAiRequest($userId)) {
            return 'Se alcanzó el límite diario de la prueba de IA. Vuelve mañana o escribe «soporte» para recibir ayuda local.';
        }

        $response = Http::withToken($key)->connectTimeout(4)->timeout(20)
            ->post('https://api.openai.com/v1/responses', [
                'model' => 'gpt-4.1-nano',
                'instructions' => 'Eres el asistente de MejoraSoft. Responde en español, brevemente. No afirmes que consultaste el ERP. No inventes rutas, permisos ni datos.',
                'input' => $question,
                'max_output_tokens' => 128,
                'store' => false,
            ]);

        if (!$response->successful()) {
            throw new RuntimeException('La API de OpenAI no devolvió una respuesta válida.', $response->status());
        }

        $text = collect($response->json('output', []))
            ->where('type', 'message')
            ->flatMap(fn (array $item) => $item['content'] ?? [])
            ->where('type', 'output_text')
            ->pluck('text')
            ->implode("\n");

        if (trim($text) === '') {
            return 'No pude generar una respuesta de texto. Intenta con una pregunta breve o escribe «soporte».';
        }
        return trim($text);
    }

    private function reserveOpenAiRequest(int $userId): bool
    {
        $date = now('UTC')->toDateString();
        $buckets = ['demo' => 60, 'user:' . $userId => 10];

        return DB::transaction(function () use ($date, $buckets) {
            $table = DB::table('chat_openai_daily_usage');
            $table->insertOrIgnore(array_map(fn ($bucket) => [
                'usage_date' => $date,
                'bucket' => $bucket,
                'requests' => 0,
            ], array_keys($buckets)));

            $counts = (clone $table)->where('usage_date', $date)->whereIn('bucket', array_keys($buckets))
                ->orderBy('bucket')->lockForUpdate()->pluck('requests', 'bucket');

            foreach ($buckets as $bucket => $limit) {
                if ($counts[$bucket] >= $limit) {
                    return false;
                }
            }

            $table->where('usage_date', $date)->whereIn('bucket', array_keys($buckets))->increment('requests');
            return true;
        }, 3);
    }
}
