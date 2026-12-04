<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('chat_openai_daily_usage', function (Blueprint $table) {
            $table->date('usage_date');
            $table->string('bucket', 40);
            $table->unsignedSmallInteger('requests');
            $table->primary(['usage_date', 'bucket']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('chat_openai_daily_usage');
    }
};
