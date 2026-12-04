<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('messages', function (Blueprint $table) {
            $table->string('attachment_path')->nullable();
            $table->string('attachment_name')->nullable();
            $table->string('attachment_mime', 120)->nullable();
            $table->string('assistant_status', 16)->nullable();
            $table->foreignId('reply_to_message_id')->nullable()->unique()->constrained('messages')->nullOnDelete();
            $table->index(['user_id', 'recipient_id', 'id'], 'messages_pair_cursor_index');
        });
    }

    public function down(): void
    {
        Schema::table('messages', function (Blueprint $table) {
            $table->dropForeign(['reply_to_message_id']);
            $table->dropUnique(['reply_to_message_id']);
            $table->dropIndex('messages_pair_cursor_index');
            $table->dropColumn(['attachment_path', 'attachment_name', 'attachment_mime', 'assistant_status', 'reply_to_message_id']);
        });
    }
};
