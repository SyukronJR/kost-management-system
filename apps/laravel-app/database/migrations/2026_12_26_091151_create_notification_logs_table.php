<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notification_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('invoice_id')->constrained()->cascadeOnDelete();
            $table->string('channel', 20)->default('webhook');
            $table->string('reminder_type', 10); // H-3, H-0, OVERDUE
            $table->string('status', 20)->default('pending'); // pending, sent, failed
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->timestamp('next_retry_at')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->text('last_error')->nullable();
            $table->timestamps();

            $table->unique(['invoice_id', 'reminder_type', 'channel'], 'notif_unique_target');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notification_logs');
    }
};