<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Conversation;
use App\Models\Message;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Http;
use App\Events\MessageSent;
use App\Jobs\AnswerAssistantMessage;
use App\Services\ChatAssistant;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Illuminate\Validation\Rules\File;

class ChatController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    /**
     * Obtener usuarios con contador de mensajes no leídos
     */
    public function getUsers()
    {
        try {
            $currentUserId = Auth::id();
            
            $unread = Message::query()->where('recipient_id', $currentUserId)
                ->where('is_read', false)->where('is_deleted_for_recipient', false)
                ->selectRaw('user_id, count(*) as unread_count')->groupBy('user_id');

            $users = User::query()->where('users.id', '!=', $currentUserId)
                ->leftJoinSub($unread, 'unread', 'unread.user_id', '=', 'users.id')
                ->select('users.id', 'users.name', 'users.email')
                ->selectRaw('COALESCE(unread.unread_count, 0) as unread_count')
                ->orderByDesc('unread_count')->orderBy('users.name')->get();

            foreach ($users as $user) {
                $user->is_assistant = $user->email === AnswerAssistantMessage::ACCOUNT;
            }

            return response()->json($users)->header('Cache-Control', 'private, no-store');
            
        } catch (\Exception $e) {
            Log::error('getUsers error: ' . $e->getMessage());
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    /**
     * Obtener mensajes de una conversación específica
     */
    public function getMessages(Request $request, int $userId)
    {
        $cursor = $request->validate([
            'before' => ['nullable', 'integer', 'min:1', 'prohibits:after'],
            'after' => ['nullable', 'integer', 'min:1'],
        ]);
        $viewer = Auth::id();
        $limit = 30;
        $forward = isset($cursor['after']);
        $query = Message::query()
            ->where(function ($pair) use ($viewer, $userId) {
                $pair->where(function ($sent) use ($viewer, $userId) {
                    $sent->where('user_id', $viewer)->where('recipient_id', $userId)
                        ->where('is_deleted_for_sender', false);
                })->orWhere(function ($received) use ($viewer, $userId) {
                    $received->where('user_id', $userId)->where('recipient_id', $viewer)
                        ->where('is_deleted_for_recipient', false);
                });
            });

        $assistantStatus = $this->enhancedChat()
            ? (clone $query)->where('user_id', $viewer)->whereNotNull('assistant_status')->latest('id')->value('assistant_status')
            : null;

        if ($forward) {
            $query->where('id', '>', $cursor['after']);
        } elseif (isset($cursor['before'])) {
            $query->where('id', '<', $cursor['before']);
        }

        $columns = ['id', 'message', 'user_id', 'recipient_id', 'is_read', 'read_at', 'created_at'];
        if ($this->enhancedChat()) {
            array_push($columns, 'attachment_name', 'attachment_mime', 'assistant_status');
        }
        $rows = $query->orderBy('id', $forward ? 'asc' : 'desc')->limit($limit + 1)->get($columns);
        $page = $rows->take($limit);
        $messages = ($forward ? $page : $page->reverse())->values();

        return response()->json([
            'messages' => $messages,
            'has_more' => $rows->count() > $limit,
            'oldest_id' => $messages->first()?->id,
            'newest_id' => $messages->last()?->id,
            'assistant_status' => $assistantStatus,
        ])->header('Cache-Control', 'private, no-store');
    }

    /**
     * Enviar mensaje y actualizar contadores
     */
    public function sendMessage(Request $request)
    {
        $data = $request->validate([
            'recipient_id' => ['required', 'integer', 'exists:users,id', 'not_in:' . Auth::id()],
            'message' => ['nullable', 'required_without:attachment', 'string', 'max:5000'],
            'attachment' => ['nullable', File::types(['jpg', 'jpeg', 'png', 'webp', 'pdf', 'docx', 'xlsx', 'pptx', 'txt'])->max(2048)],
        ]);
        $sender = Auth::user();
        $recipient = User::findOrFail($data['recipient_id']);
        $assistant = $recipient->email === AnswerAssistantMessage::ACCOUNT;
        $enhanced = $this->enhancedChat();
        $file = $request->file('attachment');

        if ($assistant && !$enhanced) {
            abort(503, 'El asistente aún no está habilitado para esta instalación.');
        }
        if ($assistant && mb_strlen($data['message'] ?? '') > ChatAssistant::MAX_QUESTION_LENGTH) {
            throw ValidationException::withMessages(['message' => 'La pregunta al asistente admite hasta 800 caracteres.']);
        }
        if ($file && ($assistant || !$enhanced)) {
            throw ValidationException::withMessages(['attachment' => 'Los adjuntos solo están disponibles entre usuarios de Demo.']);
        }

        $path = $file?->store('private-chat', 'local');
        if ($file && !$path) {
            abort(503, 'No se pudo guardar el adjunto.');
        }
        try {
            [$message, $conversation] = DB::transaction(function () use ($data, $sender, $recipient, $assistant, $file, $path) {
                [$first, $second] = [min($sender->id, $recipient->id), max($sender->id, $recipient->id)];
                $conversation = Conversation::query()->where(function ($query) use ($first, $second) {
                    $query->where(['user_one_id' => $first, 'user_two_id' => $second])
                        ->orWhere(['user_one_id' => $second, 'user_two_id' => $first]);
                })->orderBy('id')->first()
                    ?? Conversation::firstOrCreate(['user_one_id' => $first, 'user_two_id' => $second]);

                $message = new Message([
                    'conversation_id' => $conversation->id,
                    'user_id' => $sender->id,
                    'recipient_id' => $recipient->id,
                    'message' => $data['message'] ?? '',
                    'is_read' => false,
                ]);
                if ($file) {
                    $message->attachment_path = $path;
                    $message->attachment_name = mb_strcut(basename(str_replace('\\', '/', $file->getClientOriginalName())), 0, 200);
                    $message->attachment_mime = $file->getMimeType();
                }
                if ($assistant) {
                    $message->assistant_status = 'pending';
                }
                $message->save();
                $conversation->update(['last_message_at' => now()]);

                if ($assistant) {
                    AnswerAssistantMessage::dispatch($message->id)->onConnection('database')->onQueue('chat-ai')->beforeCommit();
                }

                return [$message, $conversation];
            });
        } catch (\Throwable $exception) {
            if ($path) {
                Storage::disk('local')->delete($path);
            }
            throw $exception;
        }

        if (!$assistant) {
            try {
                broadcast(new MessageSent($message, $conversation, $sender))->toOthers();
            } catch (\Throwable) {
                Log::warning('Chat: notificación en tiempo real no disponible.', ['message_id' => $message->id]);
            }
        }

        return response()->json([
            'success' => true,
            'id' => $message->id,
            'message' => $message->message,
            'user_id' => $message->user_id,
            'recipient_id' => $message->recipient_id,
            'created_at' => $message->created_at,
            'attachment_name' => $message->attachment_name,
            'attachment_mime' => $message->attachment_mime,
            'assistant_status' => $message->assistant_status,
        ], $assistant ? 202 : 201);
    }

    public function attachment(int $messageId)
    {
        abort_unless($this->enhancedChat(), 404);
        $message = Message::findOrFail($messageId);
        $viewer = (int) Auth::id();
        $canRead = ($viewer === (int) $message->user_id && !$message->is_deleted_for_sender)
            || ($viewer === (int) $message->recipient_id && !$message->is_deleted_for_recipient);

        abort_unless($canRead && $message->attachment_path && Storage::disk('local')->exists($message->attachment_path), 404);
        $headers = ['Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff'];
        if (in_array($message->attachment_mime, ['image/jpeg', 'image/png', 'image/webp'], true)) {
            return Storage::disk('local')->response($message->attachment_path, $message->attachment_name, $headers);
        }

        return Storage::disk('local')->download($message->attachment_path, $message->attachment_name, $headers);
    }

    public function windowPreference(Request $request)
    {
        abort_unless($this->enhancedChat(), 404);
        $key = ['user_id' => Auth::id()];

        if ($request->isMethod('PUT')) {
            $size = $request->validate([
                'width' => ['required', 'integer', 'min:320', 'max:1200'],
                'height' => ['required', 'integer', 'min:340', 'max:1000'],
            ]);

            DB::table('chat_window_preferences')->upsert(
                [$key + $size], ['user_id'], ['width', 'height']
            );
        }

        return response()->json(DB::table('chat_window_preferences')->where($key)->first(['width', 'height']))
            ->header('Cache-Control', 'private, no-store');
    }

    private function enhancedChat(): bool
    {
        return !config('control_center.tenant_login');
    }

    /**
     * Marcar mensajes como leídos y obtener contadores actualizados
     */
    public function markAsRead(Request $request, $userId)
    {
        $input = $request->validate(['through' => ['nullable', 'integer', 'min:1']]);
        try {
            $currentUserId = Auth::id();
            
            $conversation = Conversation::where(function($q) use ($currentUserId, $userId) {
                $q->where('user_one_id', $currentUserId)
                  ->where('user_two_id', $userId);
            })->orWhere(function($q) use ($currentUserId, $userId) {
                $q->where('user_one_id', $userId)
                  ->where('user_two_id', $currentUserId);
            })->first();
            
            if ($conversation) {
                $updated = Message::where('conversation_id', $conversation->id)
                    ->where('recipient_id', $currentUserId)
                    ->where('user_id', $userId)
                    ->where('is_read', false)
                    ->when(isset($input['through']), fn ($query) => $query->where('id', '<=', $input['through']))
                    ->update([
                        'is_read' => true,
                        'read_at' => now()
                    ]);
                
                $conversation->updateLastReadAt($currentUserId);
                
                $totalUnread = $this->getTotalUnreadCount($currentUserId);
                
                return response()->json([
                    'success' => true,
                    'updated' => $updated,
                    'total_unread' => $totalUnread
                ]);
            }
            
            return response()->json([
                'success' => false,
                'message' => 'Conversación no encontrada'
            ]);
            
        } catch (\Exception $e) {
            Log::error('markAsRead error: ' . $e->getMessage());
            return response()->json([
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Obtener contador total de mensajes no leídos del usuario
     */
    public function getTotalUnreadCount($userId = null)
    {
        try {
            $currentUserId = $userId ?? Auth::id();
            
            $conversations = Conversation::where('user_one_id', $currentUserId)
                ->orWhere('user_two_id', $currentUserId)
                ->pluck('id');
            
            $totalUnread = Message::whereIn('conversation_id', $conversations)
                ->where('recipient_id', $currentUserId)
                ->where('is_read', false)
                ->count();
            
            if ($userId === null) {
                return response()->json(['total_unread' => $totalUnread]);
            }
            
            return $totalUnread;
            
        } catch (\Exception $e) {
            Log::error('getTotalUnreadCount error: ' . $e->getMessage());
            if ($userId === null) {
                return response()->json(['error' => $e->getMessage()], 500);
            }
            return 0;
        }
    }

    /**
     * Obtener últimas conversaciones con resumen
     */
    public function getConversations()
    {
        try {
            $currentUserId = Auth::id();
            
            $conversations = Conversation::where('user_one_id', $currentUserId)
                ->orWhere('user_two_id', $currentUserId)
                ->with(['messages' => function($q) {
                    $q->latest()->limit(1);
                }])
                ->orderBy('last_message_at', 'desc')
                ->get();
            
            $result = [];
            foreach ($conversations as $conv) {
                $otherUserId = $conv->user_one_id == $currentUserId ? $conv->user_two_id : $conv->user_one_id;
                $otherUser = User::find($otherUserId);
                
                $unreadCount = Message::where('conversation_id', $conv->id)
                    ->where('recipient_id', $currentUserId)
                    ->where('is_read', false)
                    ->count();
                
                $lastMessage = $conv->messages->first();
                
                $result[] = [
                    'user_id' => $otherUserId,
                    'user_name' => $otherUser->name,
                    'user_email' => $otherUser->email,
                    'last_message' => $lastMessage ? $lastMessage->message : null,
                    'last_message_at' => $lastMessage ? $lastMessage->created_at : null,
                    'unread_count' => $unreadCount
                ];
            }
            
            return response()->json($result);
            
        } catch (\Exception $e) {
            Log::error('getConversations error: ' . $e->getMessage());
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    /**
     * Transcribe un audio enviado desde el chat de voz usando la API de Mistral.
     * Envía el archivo de audio a Mistral con contexto de vocabulario del ERP.
     */
    public function transcribir(Request $request)
    {
        $request->validate([
            'audio' => 'required|file|max:10240', // 10MB max
        ]);

        $fullPath = null;

        try {
            // 1. Guardar el archivo de audio temporalmente
            $path = $request->file('audio')->store('temp-audios');
            $fullPath = storage_path('app/' . $path);

            if (!file_exists($fullPath)) {
                throw new \Exception('No se pudo guardar el archivo de audio');
            }

            // 2. Enviar el audio a la API de Mistral
            $apiKey = config('chat.mistral_api_key');
            if (!$apiKey) {
                throw new \Exception('MISTRAL_API_KEY no está configurada en .env');
            }

            $response = Http::withHeaders([
                'Authorization' => 'Bearer ' . $apiKey,
                'Accept' => 'application/json',
            ])->timeout(120)->attach(
                'file', file_get_contents($fullPath), basename($fullPath)
            )->post('https://api.mistral.ai/v1/audio/transcriptions', [
                'model' => 'voxtral-mini-latest',
                'language' => 'es',
                'prompt' => 'Conversación en español sobre un sistema ERP de construcción. Términos: presupuesto, cotización, estimación, proyecto, cliente, factura, micrófono, funcionamiento.',
            ]);

            if (!$response->successful()) {
                throw new \Exception('Error API Mistral: ' . $response->body());
            }

            $data = $response->json();
            $texto = trim($data['text'] ?? '');

            if (empty($texto)) {
                throw new \Exception('Mistral no devolvió texto transcrito');
            }

            return response()->json([
                'success' => true,
                'texto' => $texto
            ]);

        } catch (\Exception $e) {
            Log::error('Error en transcripción con Mistral: ' . $e->getMessage());

            return response()->json([
                'success' => false,
                'error' => $e->getMessage()
            ], 500);

        } finally {
            if ($fullPath && file_exists($fullPath)) {
                @unlink($fullPath);
            }
        }
    }
}