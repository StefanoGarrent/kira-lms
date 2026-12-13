<?php

namespace App\Filament\Resources\Users\Schemas;

use App\Enums\UserRole;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class UserForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(2)
            ->components([
                TextInput::make('name')->label('Nama')->required()->maxLength(100),
                TextInput::make('email')->label('Email')->email()->required()->unique(ignoreRecord: true),
                Select::make('role')
                    ->label('Peran')
                    ->options(UserRole::staffOptions())
                    ->required(),
                Toggle::make('is_active')
                    ->label('Akun aktif')
                    ->default(true)
                    ->inline(false),
                TextInput::make('password')
                    ->label(fn (string $operation) => $operation === 'create' ? 'Kata sandi awal' : 'Kata sandi baru (kosongkan bila tidak diganti)')
                    ->password()
                    ->revealable()
                    ->minLength(8)
                    ->required(fn (string $operation) => $operation === 'create')
                    ->dehydrated(fn (?string $state) => filled($state)),
            ]);
    }
}
