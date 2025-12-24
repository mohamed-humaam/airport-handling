<?php

namespace App\Filament\Pages\Ops;

use App\Models\Tenant\ArrivalJob;
use Filament\Pages\Page;
use Livewire\Attributes\Url;

class ArrivalsBoard extends Page
{
    protected static ?string $navigationIcon  = 'heroicon-o-queue-list';
    protected static ?string $navigationGroup = 'Ops';
    protected static ?string $title = 'Arrivals Board';
    protected static string $view = 'filament.pages.ops.arrivals-board';
    protected static ?string $slug = 'ops/arrivals-board';

    protected ?string $maxContentWidth = 'full';

    public string $tz = 'Indian/Maldives';

    #[Url(as: 'date')]
    public ?string $date = null;

    public ?string $search = null;

    public array $rows = [];

    public function mount(): void
    {
        if (blank($this->date)) {
            $this->date = now($this->tz)->toDateString();
        }

        $this->refreshData();
    }

    public function updated($prop): void
    {
        if (in_array($prop, ['date', 'search'], true)) {
            $this->refreshData();
        }
    }

    public function refreshData(): void
    {
        $propertyId = (int) session('property_id');

        $q = ArrivalJob::query()
            ->where('arrival_date', $this->date)
            ->where('property_id', $propertyId)
            ->orderBy('arrival_time');

        if ($s = trim((string) $this->search)) {
            $q->where(function ($w) use ($s) {
                $w->where('guest_name', 'like', "%{$s}%")
                    ->orWhere('remarks', 'like', "%{$s}%")
                    ->orWhere('room_no', 'like', "%{$s}%");
            });
        }

        $this->rows = $q->get()->toArray();
    }
}
