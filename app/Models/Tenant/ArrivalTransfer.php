<?php

namespace App\Models\Tenant;

use App\Enums\ArrivalTransferStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ArrivalTransfer extends Model
{
    protected $table = 'arrival_transfers';

    protected $fillable = [
        'arrival_job_id',
        'transfer_type',
        'transfer_ref',
        'transfer_flight_id',
        'planned_date',
        'planned_time',
        'status',
        'missed_reason',
        'changed_from_transfer_id',
        'created_by_tenant_id',
    ];

    protected $casts = [
        'planned_date' => 'date',
    ];

    public function job(): BelongsTo
    {
        return $this->belongsTo(ArrivalJob::class, 'arrival_job_id');
    }

    public function previous(): BelongsTo
    {
        return $this->belongsTo(self::class, 'changed_from_transfer_id');
    }

    public function markMissed(?string $reason = null): void
    {
        $this->forceFill([
            'status' => ArrivalTransferStatus::Missed->value,
            'missed_reason' => $reason,
        ])->save();

        // later: WhatsApp "missed transfer" message
    }
}
