<?php

namespace App\Filament\Resources\Users\Schemas;

use App\Enums\UserRole;
use App\Models\User;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

class UserForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Section::make('Data akun')
                    ->icon(Heroicon::OutlinedUserCircle)
                    ->description('Nama, email untuk masuk, dan peran')
                    ->extraAttributes(['class' => 'kira-section'])
                    ->columns(2)
                    ->schema([
                        TextInput::make('name')->label('Nama')->required()->maxLength(100),
                        TextInput::make('email')->label('Email')->email()->required()->unique(ignoreRecord: true),
                        // Peran akun siswa & orang tua tidak bisa diubah (tersambung ke data pendaftaran).
                        Select::make('role')
                            ->label('Peran')
                            ->options(fn (?User $record) => $record && ! $record->role?->isStaff()
                                ? UserRole::options()
                                : UserRole::staffOptions())
                            ->disabled(fn (?User $record) => $record && ! $record->role?->isStaff())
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
                    ]),
            ]);
    }
}
