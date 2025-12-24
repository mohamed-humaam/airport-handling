<?php

namespace App\Models\Tenant;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class WhatsappChannel extends Model
{
    protected $table = 'whatsapp_channels';

    protected $fillable = [
        'name',
        'group_id',
        'property_id',
        'active',
    ];

    protected $casts = [
        'active' => 'boolean',
    ];

    public function messages(): HasMany
    {
        return $this->hasMany(WhatsappMessage::class, 'whatsapp_channel_id');
    }
}
