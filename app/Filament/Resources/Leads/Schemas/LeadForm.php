<?php

namespace App\Filament\Resources\Leads\Schemas;

use App\Enums\EntryClass;
use App\Enums\LeadSource;
use App\Enums\LeadStatus;
use App\Http\Requests\StoreRegistrationRequest;
use App\Models\Lead;
use App\Support\PhoneNumber;
use Closure;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

class LeadForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Data anak')
                    ->icon(Heroicon::OutlinedAcademicCap)
                    ->description('Isi sesuai data anak yang akan belajar')
                    ->extraAttributes(['class' => 'kira-section'])
                    ->columns(2)
                    ->schema([
                        TextInput::make('child_name')->label('Nama lengkap anak')->required()->maxLength(100),
                        DatePicker::make('child_birth_date')
                            ->label('Tanggal lahir anak')
                            ->required()
                            ->maxDate(now()->subYears(StoreRegistrationRequest::MIN_AGE))
                            ->minDate(now()->subYears(StoreRegistrationRequest::MAX_AGE + 1)->addDay()),
                        TextInput::make('child_school')->label('Nama sekolah')->maxLength(150),
                        Select::make('child_grade')
                            ->label('Kelas di sekolah')
                            ->options(array_combine(StoreRegistrationRequest::GRADES, StoreRegistrationRequest::GRADES))
                            ->required(),
                        TextInput::make('child_email')
                            ->label('Email anak')
                            ->email()
                            ->maxLength(150)
                            ->different('parent_email')
                            ->helperText('Dipakai anak untuk masuk ke LMS.'),
                        Select::make('entry_class')
                            ->label('Kelas yang diminati')
                            ->options(EntryClass::options())
                            ->required(),
                    ]),
                Section::make('Data orang tua / wali')
                    ->icon(Heroicon::OutlinedUsers)
                    ->description('Dihubungi lewat WhatsApp')
                    ->extraAttributes(['class' => 'kira-section kira-section-orange'])
                    ->columns(2)
                    ->schema([
                        TextInput::make('parent_name')->label('Nama orang tua / wali')->required()->maxLength(100),
                        // Tidak wajib di panel: pendaftar dari formulir lama belum punya domisili.
                        TextInput::make('parent_domicile')
                            ->label('Domisili')
                            ->placeholder('Contoh: Menteng, Jakarta Pusat')
                            ->helperText('Kecamatan dan kota.')
                            ->maxLength(150),
                        TextInput::make('parent_whatsapp')
                            ->label('Nomor WhatsApp')
                            ->tel()
                            ->required()
                            ->rule(fn () => function (string $attribute, $value, Closure $fail) {
                                if (PhoneNumber::normalize((string) $value) === null) {
                                    $fail('Nomor WhatsApp tidak valid.');
                                }
                            })
                            ->dehydrateStateUsing(fn (?string $state) => $state ? PhoneNumber::normalize($state) : $state),
                        TextInput::make('parent_email')->label('Email orang tua')->email()->maxLength(150),
                        Select::make('source')
                            ->label('Dari mana mengetahui KIRA')
                            ->options(LeadSource::options())
                            ->required()
                            ->live(),
                        TextInput::make('source_note')
                            ->label('Keterangan kanal (nama sekolah / sumber lain)')
                            ->maxLength(150)
                            ->required(fn (Get $get) => LeadSource::tryFrom((string) $get('source'))?->needsNote() ?? false),
                        TextInput::make('referral_code')
                            ->label('Kode referral')
                            ->helperText('Kode dari sales, bila ada.')
                            ->maxLength(30),
                    ]),
                Section::make('Status')
                    ->icon(Heroicon::OutlinedShieldCheck)
                    ->description('Keputusan pendaftaran dan akun')
                    ->extraAttributes(['class' => 'kira-section'])
                    ->columnSpanFull()
                    ->schema([
                        Select::make('status')
                            ->label('Status')
                            ->options(fn (?Lead $record) => self::statusOptions($record))
                            ->default(LeadStatus::New->value)
                            // Direktur mengoreksi isi data, bukan keputusan pendaftarannya.
                            ->disabled(fn (?Lead $record) => ! auth()->user()->can('decide', Lead::class) || self::isManagedAsStudent($record))
                            ->helperText(fn (?Lead $record) => self::isManagedAsStudent($record) ? "Siswa resmi {$record->student->number}. Statusnya diatur dari menu Siswa." : null)
                            ->required(),
                        Checkbox::make('consent_confirmed')
                            ->label('Orang tua sudah menyetujui data anak disimpan dan diolah KIRA Academy')
                            ->accepted()
                            ->dehydrated(false)
                            ->visibleOn('create'),
                    ]),
            ]);
    }

    private static function isManagedAsStudent(?Lead $record): bool
    {
        return $record?->student !== null && in_array($record->status, [LeadStatus::Enrolled, LeadStatus::Dropped], true);
    }

    /** Terdaftar hanya didapat lewat konfirmasi jadwal kelas. @return array<string, string> */
    private static function statusOptions(?Lead $record): array
    {
        return collect(LeadStatus::options())
            ->when($record?->status !== LeadStatus::Enrolled, fn ($options) => $options->except(LeadStatus::Enrolled->value))
            ->all();
    }
}
