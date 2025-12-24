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
        Schema::create('arrival_jobs', function (Blueprint $table) {
            $table->id();

            // Identity
            $table->string('guest_name')->index();
            $table->integer('pax')->default(1);
            $table->string('room_no')->nullable();

            // Arrival source
            $table->string('arrival_type')->index();
            // international | domestic | speedboat | seaplane | other

            $table->foreignId('arrival_flight_id')->nullable();
            $table->date('arrival_date')->index();
            $table->string('arrival_time')->nullable();

            // Property (GLOBAL)
            $table->unsignedBigInteger('property_id')->index();

            // Ownership & responsibility
            $table->uuid('created_by_tenant_id')->index();
            $table->uuid('managed_by_tenant_id')->nullable()->index();

            // Status
            $table->string('status')->default('expected')->index();
            // expected | arrived | onboarded | no_show | cancelled

            // Ops tracking
            $table->foreignId('received_by_id')->nullable();
            $table->dateTime('received_time')->nullable();

            $table->foreignId('onboarded_by_id')->nullable();
            $table->dateTime('onboarded_time')->nullable();

            $table->text('remarks')->nullable();

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('arrival_jobs');
    }
};
