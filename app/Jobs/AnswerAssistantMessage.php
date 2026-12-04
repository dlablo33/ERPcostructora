<?php

namespace App\Jobs;

use App\Events\MessageSent;
use App\Models\Message;
use App\Services\ChatAssistant;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

class AnswerAssistantMessage implements ShouldQueue
{
    use Dispatchable, Queueable;

    public const ACCOUNT = 'ia@mejorasoft.com';
    public int $tries = 3;
    public int $timeout = 30;
    public array $backoff = [10, 30];

    public function __construct(public int $messageId)
    {
    }

    public function handle(ChatAssistant $assistant): void
    {
        $question = Message::with(['conversation', 'recipient'])->find($this->messageId);
        if (!$question || $question->assistant_status !== 'pending' || $question->recipient?->email !== self::ACCOUNT) {
            return;
        }

        try {
            $answer = $assistant->answer($question->message, $question->user_id);
        } catch (\RuntimeException $exception) {
            if (!in_array($exception->getCode(), [401, 402, 403, 429], true)) {
                throw $exception;
            }

            $this->markFailed((int) $exception->getCode());
            return;
        }
        $reply = DB::transaction(function () use ($question, $answer) {
            $current = Message::lockForUpdate()->find($question->id);
            if (!$current || $current->assistant_status !== 'pending') {
                return null;
            }

            $reply = new Message([
                'conversation_id' => $question->conversation_id,
                'user_id' => $question->recipient_id,
                'recipient_id' => $question->user_id,
                'message' => $answer,
                'is_read' => false,
            ]);
            $reply->reply_to_message_id = $question->id;
            $reply->save();
            $current->forceFill(['assistant_status' => 'answered'])->save();
            $question->conversation->update(['last_message_at' => now()]);

            return $reply;
        });

        if ($reply) {
            try {
                broadcast(new MessageSent($reply, $question->conversation, $question->recipient));
            } catch (Throwable) {
                Log::warning('Chat IA: aviso en tiempo real no disponible.', ['message_id' => $reply->id]);
            }
        }
    }

    public function failed(?Throwable $exception): void
    {
        $this->markFailed($exception?->getCode());
    }

    private function markFailed(int|string|null $code): void
    {
        Message::whereKey($this->messageId)->where('assistant_status', 'pending')
            ->update(['assistant_status' => 'failed']);
        Log::warning('Chat IA: respuesta no disponible.', ['message_id' => $this->messageId, 'code' => $code]);
    }
}
