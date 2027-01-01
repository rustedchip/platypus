<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('telegram_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ticket_id')->nullable()->constrained('tickets')->nullOnDelete();
            $table->unsignedBigInteger('update_id')->unique();
            $table->string('chat_id')->index();
            $table->unsignedBigInteger('message_id')->nullable();
            $table->string('from_username')->nullable();
            $table->string('from_name')->nullable();
            $table->string('type')->default('text');
            $table->text('body')->nullable();
            $table->json('payload');
            $table->timestamp('message_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('telegram_messages');
    }
};
