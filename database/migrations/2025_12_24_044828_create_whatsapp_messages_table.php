<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('whatsapp_messages', function (Blueprint $table) {
            $table->id();

            $table->foreignId('whatsapp_channel_id')->constrained()->cascadeOnDelete();

            $table->string('direction')->index();
            // inbound | outbound

            $table->string('provider_message_id')->nullable();
            $table->string('status')->default('queued')->index();
            // queued | sent | failed | delivered | read

            $table->morphs('related');
            // arrival_job / arrival_transfer

            $table->text('message');
            $table->json('payload')->nullable();

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('whatsapp_messages');
    }
};
