<?php

namespace App\Filament\Resources\Leads\Actions;

use App\Models\Lead;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Livewire\Component;

/** Aksi keputusan pendaftaran (hasil Sprint Review 1): Setujui, Tolak + alasan, Chat WA. */
class LeadActions
{
    public static function approve(): Action
    {
        return Action::make('approve')
            ->label('Setujui')
            ->icon(Heroicon::OutlinedCheckCircle)
            ->color('primary')
            ->visible(fn (Lead $record) => auth()->user()->can('decide', Lead::class) && ($record->status?->canBeApproved() ?? false))
            ->requiresConfirmation()
            ->modalHeading('Setujui pendaftaran?')
            ->modalDescription('Siswa dan orang tua akan bisa membuat akun lewat halaman Cek Status.')
            ->modalSubmitActionLabel('Ya, setujui')
            ->action(function (Lead $record, Component $livewire) {
                $record->approve(auth()->user());
                Notification::make()->title('Pendaftaran disetujui')->success()->send();
                self::refreshCounts($livewire);
            });
    }

    public static function reject(): Action
    {
        return Action::make('reject')
            ->label('Tolak')
            ->icon(Heroicon::OutlinedXCircle)
            ->color('danger')
            ->visible(fn (Lead $record) => auth()->user()->can('decide', Lead::class) && ($record->status?->canBeRejected() ?? false))
            ->modalHeading('Tolak pendaftaran')
            ->modalDescription('Alasan penolakan akan terlihat oleh orang tua di halaman Cek Status.')
            ->schema([
                Textarea::make('rejection_reason')
                    ->label('Alasan penolakan')
                    ->required()
                    ->maxLength(500)
                    ->rows(3),
            ])
            ->modalSubmitActionLabel('Tolak')
            ->action(function (Lead $record, array $data, Component $livewire) {
                $record->reject(auth()->user(), $data['rejection_reason']);
                Notification::make()->title('Pendaftaran ditolak')->success()->send();
                self::refreshCounts($livewire);
            });
    }

    /** Angka di menu dan lonceng ikut berubah tanpa memuat ulang halaman. */
    private static function refreshCounts(Component $livewire): void
    {
        $livewire->dispatch('refresh-sidebar');
        $livewire->dispatch('refresh-topbar');
    }

    public static function whatsapp(): Action
    {
        return Action::make('whatsapp')
            ->label('Chat WA')
            ->icon(Heroicon::OutlinedChatBubbleLeftRight)
            ->color('gray')
            ->url(fn (Lead $record) => $record->whatsappUrl(), shouldOpenInNewTab: true);
    }
}
