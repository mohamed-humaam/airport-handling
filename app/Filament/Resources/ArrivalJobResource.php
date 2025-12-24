<?php

namespace App\Filament\Resources;

use App\Enums\ArrivalJobStatus;
use App\Enums\ArrivalType;
use App\Filament\Resources\ArrivalJobResource\Pages;
use App\Models\Property; // Central model
use App\Models\Tenant\ArrivalJob; // Tenant model
use App\Enums\ArrivalTransferStatus;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class ArrivalJobResource extends Resource
{
    protected static ?string $model = ArrivalJob::class;

    protected static ?string $navigationIcon = 'heroicon-o-paper-airplane';
    protected static ?string $navigationGroup = 'Operations';

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make('Job Information')
                ->schema([
                    Forms\Components\Select::make('property_id')
                        ->label('Property')
                        ->options(fn () => self::getPropertyOptionsForCurrentTenant())
                        ->searchable()
                        ->preload()
                        ->required()
                        ->default(fn () => session('property_id'))
                        ->createOptionForm([
                            Forms\Components\TextInput::make('name')->required()->maxLength(255),
                            Forms\Components\TextInput::make('code')->maxLength(50),
                            Forms\Components\TextInput::make('paging_board')->maxLength(255),
                        ])
                        ->createOptionUsing(function (array $data) {
                            // Create central property
                            $property = Property::create([
                                'name' => $data['name'],
                                'code' => $data['code'] ?? null,
                                'paging_board' => $data['paging_board'] ?? null,
                            ]);

                            // Attach to current tenant
                            if (tenant('id')) {
                                $property->tenants()->attach(tenant('id'), [
                                    'relationship_type' => 'agency', // or owner/partner
                                    'access_level'      => 'ops',    // full/ops/view
                                ]);
                            }

                            // Set session (nice UX)
                            session(['property_id' => $property->id]);

                            return $property->id;
                        })
                        ->afterStateUpdated(fn ($state) => session(['property_id' => $state])),

                    Forms\Components\Select::make('type')
                        ->label('Arrival Type')
                        ->options(ArrivalType::options())
                        ->required(),

                    Forms\Components\Select::make('status')
                        ->label('Status')
                        ->options(ArrivalJobStatus::options())
                        ->required()
                        ->default(ArrivalJobStatus::Expected->value),

                    Forms\Components\DateTimePicker::make('arrival_at')
                        ->label('Arrival Date/Time')
                        ->seconds(false)
                        ->required(),

                    Forms\Components\TextInput::make('flight_no')
                        ->label('Flight / Transfer No.')
                        ->maxLength(50),

                    Forms\Components\TextInput::make('lead_guest_name')
                        ->label('Lead Guest Name')
                        ->maxLength(255),

                    Forms\Components\TextInput::make('pax')
                        ->label('PAX')
                        ->numeric()
                        ->minValue(1),

                    Forms\Components\Textarea::make('remarks')
                        ->label('Remarks')
                        ->rows(3)
                        ->columnSpanFull(),
                ])
                ->columns(2),

            Forms\Components\Section::make('Transfers')
                ->description('Plan and track transfer steps for this arrival job.')
                ->schema([
                    Forms\Components\Repeater::make('transfers')
                        ->relationship('transfers') // ArrivalJob::transfers()
                        ->defaultItems(0)
                        ->reorderable(false)
                        ->collapsed()
                        ->addActionLabel('Add Transfer')
                        ->schema([
                            Forms\Components\Select::make('status')
                                ->label('Transfer Status')
                                ->options(ArrivalTransferStatus::options())
                                ->required()
                                ->default(ArrivalTransferStatus::Planned->value),

                            Forms\Components\TextInput::make('mode')
                                ->label('Mode (e.g. Speedboat/Seaplane)')
                                ->maxLength(100),

                            Forms\Components\TextInput::make('from')
                                ->label('From')
                                ->maxLength(255),

                            Forms\Components\TextInput::make('to')
                                ->label('To')
                                ->maxLength(255),

                            Forms\Components\DateTimePicker::make('depart_at')
                                ->label('Depart At')
                                ->seconds(false),

                            Forms\Components\DateTimePicker::make('arrive_at')
                                ->label('Arrive At')
                                ->seconds(false),

                            Forms\Components\Textarea::make('note')
                                ->label('Note')
                                ->rows(2)
                                ->columnSpanFull(),
                        ])
                        ->columns(2)
                        ->itemLabel(function (array $state): ?string {
                            $mode = $state['mode'] ?? 'Transfer';
                            $from = $state['from'] ?? null;
                            $to   = $state['to'] ?? null;

                            $route = trim(($from ? $from : '') . ($to ? " → {$to}" : ''));
                            return $route ? "{$mode} ({$route})" : $mode;
                        }),
                ])
                ->collapsed(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('arrival_at')
                    ->label('Arrival')
                    ->dateTime()
                    ->sortable(),

                Tables\Columns\TextColumn::make('property_id')
                    ->label('Property')
                    ->formatStateUsing(function ($state) {
                        if (! $state) return '—';
                        return Property::find($state)?->name ?? '—';
                    })
                    ->searchable(),

                Tables\Columns\TextColumn::make('lead_guest_name')
                    ->label('Lead Guest')
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('flight_no')
                    ->label('Flight/No.')
                    ->searchable(),

                Tables\Columns\TextColumn::make('type')
                    ->badge(),

                Tables\Columns\TextColumn::make('status')
                    ->badge(),

                Tables\Columns\TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('arrival_at', 'desc')
            ->actions([
                Tables\Actions\ViewAction::make(),
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index'  => Pages\ListArrivalJobs::route('/'),
            'create' => Pages\CreateArrivalJob::route('/create'),
            'edit'   => Pages\EditArrivalJob::route('/{record}/edit'),
        ];
    }

    /**
     * Central property options filtered by current tenant access
     */
    protected static function getPropertyOptionsForCurrentTenant(): array
    {
        $tenantId = tenant('id');

        if (! $tenantId) {
            return [];
        }

        return Property::query()
            ->whereHas('tenants', fn ($q) => $q->where('tenant_id', $tenantId))
            ->orderBy('name')
            ->pluck('name', 'id')
            ->toArray();
    }
}
