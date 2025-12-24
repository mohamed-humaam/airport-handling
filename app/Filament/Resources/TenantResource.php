<?php

namespace App\Filament\Resources;

use App\Filament\Components\UserSelectWithCreate;
use App\Filament\Resources\TenantResource\Pages;
use App\Models\Central\Tenant;
use App\Enums\TenantRole;
use App\Enums\TenantType;
use Filament\Forms;
use Filament\Forms\Get;
use Filament\Forms\Set;
use Filament\Resources\Resource;
use Filament\Tables;
use Illuminate\Database\Eloquent\Builder;

class TenantResource extends Resource
{
    protected static ?string $model = Tenant::class;
    protected static ?string $navigationIcon = 'heroicon-o-building-office-2';
    protected static ?string $navigationGroup = 'Setup';

    /**
     * Apply global scope to only show tenants the user has access to
     */
    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery();

        $user = auth()->user();

        // Only show tenants the user has access to
        $query->whereHas('users', function ($q) use ($user) {
            $q->where('user_id', $user->id);
        });

        return $query;
    }

    public static function form(Forms\Form $form): Forms\Form
    {
        return $form->schema([
            Forms\Components\TextInput::make('name')
                ->required()
                ->live(onBlur: true)
                ->afterStateUpdated(function (?string $state, Set $set, Get $get) {
                    if (filled($get('slug'))) return;
                    $set('slug', Tenant::makeSlugFromName($state));
                }),

            Forms\Components\TextInput::make('slug')
                ->required()
                ->unique(ignoreRecord: true)
                ->helperText('Auto-generated from name. You can change it (e.g. fmtm).'),

            Forms\Components\Select::make('type')
                ->options(TenantType::options())
                ->required(),

            Forms\Components\TextInput::make('timezone')
                ->default('Indian/Maldives')
                ->required(),

            Forms\Components\Toggle::make('active')
                ->default(true),

            Forms\Components\Section::make('User Assignments')
                ->schema([
                    Forms\Components\Repeater::make('userAssignments')
                        ->relationship('memberships')
                        ->schema([
                            UserSelectWithCreate::make('user_id')
                                ->required()
                                ->distinct()
                                ->disableOptionsWhenSelectedInSiblingRepeaterItems(),

                            Forms\Components\Select::make('role')
                                ->options(TenantRole::options())
                                ->required()
                                ->default('viewer'),

                            Forms\Components\Toggle::make('active')
                                ->default(true)
                                ->inline(false),
                        ])
                        ->columns(3)
                        ->defaultItems(0)
                        ->addActionLabel('Add User')
                        ->reorderable(false)
                        ->collapsible()
                        ->itemLabel(fn (array $state): ?string =>
                        $state['user_id']
                            ? \App\Models\User::find($state['user_id'])?->name . ' (' . ($state['role'] ?? 'N/A') . ')'
                            : null
                        )
                        ->visible(fn ($record) =>
                            $record === null || auth()->user()->can('manageUsers', $record)
                        ),
                ])
                ->collapsed()
                ->description('Assign users to this tenant with specific roles'),
        ])->columns(2);
    }

    public static function table(Tables\Table $table): Tables\Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('slug')
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('type')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'agency' => 'info',
                        'property_owner' => 'success',
                        'hybrid' => 'warning',
                        default => 'gray',
                    }),

                Tables\Columns\IconColumn::make('active')
                    ->boolean(),

                Tables\Columns\TextColumn::make('users_count')
                    ->counts('users')
                    ->label('Users')
                    ->badge()
                    ->color('success'),

                Tables\Columns\TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('type')
                    ->options(TenantType::options()),
                Tables\Filters\TernaryFilter::make('active'),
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
            'index'  => Pages\ListTenants::route('/'),
            'create' => Pages\CreateTenant::route('/create'),
            'edit'   => Pages\EditTenant::route('/{record}/edit'),
        ];
    }
}
