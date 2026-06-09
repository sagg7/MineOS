<?php

namespace App\Filament\Resources\Users\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class UserForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->label(__('panel.resources.users.fields.name'))
                    ->required()
                    ->maxLength(255),
                TextInput::make('email')
                    ->label(__('panel.resources.users.fields.email'))
                    ->email()
                    ->required()
                    ->unique(ignoreRecord: true)
                    ->maxLength(255),
                TextInput::make('password')
                    ->label(__('panel.resources.users.fields.password'))
                    ->password()
                    ->revealable()
                    ->required(fn (string $operation): bool => $operation === 'create')
                    ->dehydrated(fn (?string $state): bool => filled($state))
                    ->maxLength(255),
                Toggle::make('is_active')
                    ->label(__('panel.resources.users.fields.is_active'))
                    ->default(true)
                    ->required(),
                Select::make('preferred_locale')
                    ->label(__('panel.resources.users.fields.preferred_locale'))
                    ->options([
                        'es' => __('panel.profile.locales.es'),
                        'en' => __('panel.profile.locales.en'),
                    ])
                    ->default('es')
                    ->required(),
                Select::make('preferred_theme')
                    ->label(__('panel.resources.users.fields.preferred_theme'))
                    ->options([
                        'light' => __('panel.profile.themes.light'),
                        'dark' => __('panel.profile.themes.dark'),
                        'system' => __('panel.profile.themes.system'),
                    ])
                    ->default('system')
                    ->required(),
                Select::make('roles')
                    ->label(__('panel.resources.users.fields.roles'))
                    ->relationship('roles', 'label')
                    ->multiple()
                    ->preload()
                    ->searchable(),
            ]);
    }
}
