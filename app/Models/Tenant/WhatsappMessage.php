<?php

namespace App\Models\Tenant;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class WhatsappMessage extends Model
{
    protected $table = 'whatsapp_messages';

    protected $fillable = [
        'whatsapp_channel_id',
        'direction',
        'provider_message_id',
        'status',
        'message',
        'payload',
        'related_type',
        'related_id',
    ];

    protected $casts = [
        'payload' => 'array',
    ];

    public function channel(): BelongsTo
    {
        return $this->belongsTo(WhatsappChannel::class, 'whatsapp_channel_id');
    }

    public function related(): MorphTo
    {
        return $this->morphTo();
    }
}
