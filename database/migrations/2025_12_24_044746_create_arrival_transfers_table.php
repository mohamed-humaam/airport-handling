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
        Schema::create('arrival_transfers', function (Blueprint $table) {
            $table->id();

            $table->foreignId('arrival_job_id')->constrained()->cascadeOnDelete();

            $table->string('transfer_type')->index();
            // speedboat | seaplane | domestic_flight | other

            $table->string('transfer_ref')->nullable();
            $table->foreignId('transfer_flight_id')->nullable();

            $table->date('planned_date')->index();
            $table->string('planned_time')->nullable();

            $table->string('status')->default('planned')->index();
            // planned | departed | boarded | missed | changed | cancelled | completed

            $table->text('missed_reason')->nullable();

            $table->foreignId('changed_from_transfer_id')->nullable();
            $table->uuid('created_by_tenant_id')->index();

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('arrival_transfers');
    }
};
