<?php

namespace App\Models;

use App\Models\Central\Tenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Str;

class Property extends Model
{
    protected $fillable = ['name', 'code', 'logo', 'paging_board'];

    /**
     * Default code: "Dhiffushi Inn" -> "DI", "Dhiffushi" -> "DHI"
     */
    public static function makeCodeFromName(?string $name): string
    {
        $name = trim((string) $name);
        if ($name === '') {
            return '';
        }

        $words = preg_split('/\s+/', $name, -1, PREG_SPLIT_NO_EMPTY);

        // initials
        $initials = collect($words)
            ->map(fn ($w) => Str::upper(Str::substr(preg_replace('/[^A-Za-z]/', '', $w), 0, 1)))
            ->implode('');

        // If one word, take first 3 letters (Dhiffushi -> DHI)
        if (count($words) === 1) {
            $clean = preg_replace('/[^A-Za-z]/', '', $words[0]);
            return Str::upper(Str::substr($clean, 0, 3));
        }

        return Str::upper($initials);
    }

    protected static function booted(): void
    {
        // Auto-generate code if missing
        static::saving(function (Property $property) {
            if (blank($property->code) && filled($property->name)) {
                $property->code = static::makeCodeFromName($property->name);
            }
        });
    }

    public function tenants(): BelongsToMany
    {
        return $this->belongsToMany(Tenant::class, 'property_tenant')
            ->using(PropertyTenant::class)
            ->withPivot(['relationship_type', 'access_level'])
            ->withTimestamps();
    }
}
