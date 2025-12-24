<?php

namespace App\Filament\Resources;

use App\Filament\Resources\PropertyResource\Pages;
use App\Models\Central\Tenant;
use App\Models\Property;
use App\Enums\PropertyAccessLevel;
use App\Enums\PropertyRelationshipType;
use App\Enums\TenantRole;
use Filament\Forms;
use Filament\Infolists\Infolist;
use Filament\Infolists\Components\Section;
use Filament\Infolists\Components\TextEntry;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Forms\Get;
use Filament\Forms\Set;
use Filament\Forms\Components\Repeater;
use Filament\Resources\Resource;
use Filament\Tables;
use Illuminate\Database\Eloquent\Builder;

class PropertyResource extends Resource
{
    protected static ?string $model = Property::class;
    protected static ?string $navigationIcon = 'heroicon-o-home-modern';
    protected static ?string $navigationGroup = 'Setup';

    /**
     * Apply global scope to only show properties the user has access to through tenants
     */
    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery();

        $user = auth()->user();

        $userTenantIds = $user->tenants()
            ->wherePivot('active', true)
            ->pluck('tenants.id');

        if ($userTenantIds->isEmpty()) {
            return $query->whereRaw('1 = 0');
        }

        $query->whereHas('tenants', function ($q) use ($userTenantIds) {
            $q->whereIn('tenant_id', $userTenantIds);
        });

        return $query;
    }

    public static function form(Forms\Form $form): Forms\Form
    {
        $user = auth()->user();

        // Tenants the user can manage (owner or ops_manager role)
        $availableTenants = $user->tenants()
            ->wherePivot('active', true)
            ->wherePivotIn('role', [
                TenantRole::Owner->value,
                TenantRole::OpsManager->value,
            ])
            ->orderBy('tenants.name')
            ->pluck('tenants.name', 'tenants.id');

        return $form->schema([
            Forms\Components\Section::make('Property Information')
                ->schema([
                    Forms\Components\TextInput::make('name')
                        ->required()
                        ->maxLength(255)
                        ->columnSpan(2)
                        ->live(onBlur: true)
                        ->afterStateUpdated(function (?string $state, Set $set, Get $get) {
                            // Auto-fill code only if empty
                            if (filled($get('code'))) {
                                return;
                            }
                            $set('code', Property::makeCodeFromName($state));
                        }),

                    Forms\Components\TextInput::make('code')
                        ->maxLength(50)
                        ->unique(ignoreRecord: true)
                        ->helperText('Auto-generated from name (you can edit).'),

                    Forms\Components\TextInput::make('paging_board')
                        ->maxLength(255),
                ])
                ->columns(2),

            Forms\Components\Section::make('Tenant Access')
                ->schema([
                    Repeater::make('tenant_links')
                        ->label('Tenants with access')
                        ->dehydrated(true)
                        ->schema([
                            Forms\Components\Select::make('tenant_id')
                                ->label('Tenant')
                                ->options($availableTenants)
                                ->searchable()
                                ->required()
                                ->distinct()
                                ->disableOptionsWhenSelectedInSiblingRepeaterItems()
                                ->reactive(),

                            Forms\Components\Select::make('relationship_type')
                                ->options(PropertyRelationshipType::options())
                                ->required()
                                ->default(PropertyRelationshipType::Agency->value ?? 'agency'),

                            Forms\Components\Select::make('access_level')
                                ->options(PropertyAccessLevel::options())
                                ->default(PropertyAccessLevel::Ops->value ?? 'ops')
                                ->required(),
                        ])
                        ->columns(3)
                        ->defaultItems(0)
                        ->addActionLabel('Add Tenant')
                        ->reorderable(false)
                        ->collapsible()
                        ->itemLabel(fn (array $state): ?string =>
                        $state['tenant_id']
                            ? (Tenant::find($state['tenant_id'])?->name . ' (' . ($state['relationship_type'] ?? 'N/A') . ')')
                            : null
                        )

                        // ✅ Hydrate from pivot on Edit/View
                        ->afterStateHydrated(function (Repeater $component): void {
                            $livewire = $component->getLivewire();

                            $record = method_exists($livewire, 'getRecord')
                                ? $livewire->getRecord()
                                : ($livewire->record ?? null);

                            if (! $record) {
                                return;
                            }

                            // Don't overwrite if already has state (e.g. user editing)
                            if (! empty($component->getState())) {
                                return;
                            }

                            $rows = $record->tenants()
                                ->get(['tenants.id'])
                                ->map(fn ($tenant) => [
                                    'tenant_id' => (string) $tenant->id,
                                    'relationship_type' => $tenant->pivot->relationship_type,
                                    'access_level' => $tenant->pivot->access_level,
                                ])
                                ->values()
                                ->all();

                            $component->state($rows);
                        }),
                ])
                ->collapsed()
                ->description('Define which tenants have access to this property')
                ->visible(fn ($record) =>
                    $record === null || auth()->user()->can('manageTenantAccess', $record)
                ),
        ]);
    }

    public static function infolist(Infolist $infolist): Infolist
    {
        return $infolist
            ->schema([
                Section::make('Property Information')
                    ->schema([
                        TextEntry::make('name'),
                        TextEntry::make('code')->badge(),
                        TextEntry::make('paging_board')->placeholder('-'),
                        TextEntry::make('created_at')->dateTime()->since(),
                    ])
                    ->columns(2),

                Section::make('Tenants with access')
                    ->schema([
                        RepeatableEntry::make('tenants')
                            ->label('')
                            ->schema([
                                TextEntry::make('name')
                                    ->label('Tenant'),

                                TextEntry::make('pivot.relationship_type')
                                    ->label('Relationship')
                                    ->badge(),

                                TextEntry::make('pivot.access_level')
                                    ->label('Access level')
                                    ->badge(),
                            ])
                            ->columns(3),
                    ])
                    ->collapsible(),
            ]);
    }


    public static function table(Tables\Table $table): Tables\Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->searchable()
                    ->sortable()
                    ->weight('bold'),

                Tables\Columns\TextColumn::make('code')
                    ->searchable()
                    ->sortable()
                    ->badge(),

                Tables\Columns\TextColumn::make('paging_board')
                    ->limit(30)
                    ->toggleable(),

                Tables\Columns\TextColumn::make('tenants_count')
                    ->counts('tenants')
                    ->label('Tenants')
                    ->badge()
                    ->color('info'),

                Tables\Columns\TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index'  => Pages\ListProperties::route('/'),
            'create' => Pages\CreateProperty::route('/create'),
            'edit'   => Pages\EditProperty::route('/{record}/edit'),
        ];
    }

    public static function canViewAny(): bool
    {
        logger()->debug('PropertyResource canViewAny', [
            'user_id' => auth()->id(),
            'auth' => auth()->check(),
            'tenant_id' => session('tenant_id'),
            'property_id' => session('property_id'),
            'tenant_initialized' => (bool) tenant(),
        ]);

        return parent::canViewAny();
    }
}
