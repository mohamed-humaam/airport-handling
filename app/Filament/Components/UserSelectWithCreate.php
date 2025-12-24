<?php

namespace App\Filament\Components;

use App\Models\User;
use Filament\Forms\Components\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Get;
use Filament\Forms\Set;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Hash;

class UserSelectWithCreate
{
    public static function make(string $name = 'user_id'): Select
    {
        return Select::make($name)
            ->label('User')
            ->options(fn () => User::query()->orderBy('name')->pluck('name', 'id'))
            ->searchable()
            ->preload()
            ->createOptionForm([
                TextInput::make('name')
                    ->required()
                    ->maxLength(255),

                TextInput::make('email')
                    ->email()
                    ->required()
                    ->unique(User::class, 'email')
                    ->maxLength(255),

                TextInput::make('password')
                    ->password()
                    ->required()
                    ->minLength(8)
                    ->maxLength(255)
                    ->dehydrateStateUsing(fn ($state) => Hash::make($state)),

                TextInput::make('password_confirmation')
                    ->password()
                    ->required()
                    ->same('password')
                    ->dehydrated(false),
            ])
            ->createOptionUsing(function (array $data) {
                $user = User::create([
                    'name' => $data['name'],
                    'email' => $data['email'],
                    'password' => $data['password'],
                ]);

                Notification::make()
                    ->title('User created successfully')
                    ->success()
                    ->send();

                return $user->id;
            })
            ->createOptionModalHeading('Create New User')
            ->createOptionAction(function (Action $action) {
                return $action
                    ->modalWidth('md')
                    ->modalSubmitActionLabel('Create User');
            });
    }
}
