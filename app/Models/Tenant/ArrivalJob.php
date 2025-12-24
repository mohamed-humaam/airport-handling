<?php

namespace App\Models\Tenant;

use App\Enums\ArrivalJobStatus;
use App\Models\Central\Tenant;
use App\Models\Property;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class ArrivalJob extends Model
{
    protected $table = 'arrival_jobs';

    protected $fillable = [
        'guest_name',
        'pax',
        'room_no',
        'arrival_type',
        'arrival_flight_id',
        'arrival_date',
        'arrival_time',
        'property_id',
        'created_by_tenant_id',
        'managed_by_tenant_id',
        'status',
        'received_by_id',
        'received_time',
        'onboarded_by_id',
        'onboarded_time',
        'remarks',
    ];

    protected $casts = [
        'arrival_date' => 'date',
        'received_time' => 'datetime',
        'onboarded_time' => 'datetime',
    ];

    public function property(): BelongsTo
    {
        return $this->belongsTo(Property::class);
    }

    public function transfers(): HasMany
    {
        return $this->hasMany(ArrivalTransfer::class, 'arrival_job_id');
    }

    public function latestTransfer(): HasOne
    {
        return $this->hasOne(ArrivalTransfer::class, 'arrival_job_id')->latestOfMany();
    }

    public function createdByTenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class, 'created_by_tenant_id');
    }

    public function managedByTenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class, 'managed_by_tenant_id');
    }

    public function receivedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'received_by_id');
    }

    public function onboardedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'onboarded_by_id');
    }

    // ---- Status helpers ----
    public function markArrived(?User $user = null): void
    {
        $this->forceFill([
            'status' => ArrivalJobStatus::Arrived->value,
            'received_by_id' => $user?->id ?? auth()->id(),
            'received_time' => now(),
        ])->save();
    }

    public function markOnboarded(?User $user = null): void
    {
        $this->forceFill([
            'status' => ArrivalJobStatus::Onboarded->value,
            'onboarded_by_id' => $user?->id ?? auth()->id(),
            'onboarded_time' => now(),
        ])->save();

        // later: dispatch WhatsApp outbound message here
    }

    public function markNoShow(): void
    {
        $this->forceFill([
            'status' => ArrivalJobStatus::NoShow->value,
        ])->save();
    }
}
