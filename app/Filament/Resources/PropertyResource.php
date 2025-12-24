<?php

namespace App\Filament\Resources;

use App\Filament\Components\UserSelectWithCreate;
use App\Filament\Resources\PropertyResource\Pages;
use App\Models\Central\Tenant;
use App\Models\Property;
use App\Enums\PropertyAccessLevel;
use App\Enums\PropertyRelationshipType;
use Filament\Forms;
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

        // Get tenant IDs the user has access to
        $userTenantIds = $user->tenants()
            ->wherePivot('active', true)
            ->pluck('tenants.id'); // Specify table name to avoid ambiguity

        if ($userTenantIds->isEmpty()) {
            // User has no tenant access, return empty query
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

        // Get tenants the user can manage (owner or ops_manager role)
        $availableTenants = $user->tenants()
            ->wherePivot('active', true)
            ->wherePivotIn('role', ['owner', 'ops_manager'])
            ->orderBy('tenants.name') // Specify table name
            ->pluck('tenants.name', 'tenants.id'); // Specify table name for both

        return $form->schema([
            Forms\Components\Section::make('Property Information')
                ->schema([
                    Forms\Components\TextInput::make('name')
                        ->required()
                        ->maxLength(255)
                        ->columnSpan(2),

                    Forms\Components\TextInput::make('code')
                        ->maxLength(50)
                        ->unique(ignoreRecord: true),

                    Forms\Components\TextInput::make('paging_board')
                        ->maxLength(255),
                ])
                ->columns(2),

            Forms\Components\Section::make('Tenant Access')
                ->schema([
                    Forms\Components\Repeater::make('tenant_links')
                        ->label('Tenants with access')
                        ->dehydrated(false)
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
                                ->default('agency'),

                            Forms\Components\Select::make('access_level')
                                ->options(PropertyAccessLevel::options())
                                ->default('ops')
                                ->required(),
                        ])
                        ->columns(3)
                        ->defaultItems(0)
                        ->addActionLabel('Add Tenant')
                        ->reorderable(false)
                        ->collapsible()
                        ->itemLabel(fn (array $state): ?string =>
                        $state['tenant_id']
                            ? Tenant::find($state['tenant_id'])?->name . ' (' . ($state['relationship_type'] ?? 'N/A') . ')'
                            : null
                        ),
                ])
                ->collapsed()
                ->description('Define which tenants have access to this property')
                ->visible(fn ($record) =>
                    $record === null || auth()->user()->can('manageTenantAccess', $record)
                ),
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
            ->filters([
                // Add filters if needed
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
