<?php

namespace App\Filament\Pages\Auth;

use Filament\Auth\Pages\EditProfile;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Schema;

/**
 * Ganti kata sandi staf di panel (22 Des 2026). Nama dan email tidak diubah di sini;
 * perubahannya lewat Super Admin di Kelola User.
 */
class GantiKataSandi extends EditProfile
{
    protected static ?string $title = 'Ganti kata sandi';

    protected static ?string $slug = 'kata-sandi';

    protected string $view = 'filament.pages.ganti-kata-sandi';

    public function form(Schema $schema): Schema
    {
        return $schema->inlineLabel(false)->components([
            $this->getCurrentPasswordFormComponent(),
            $this->getPasswordFormComponent(),
            $this->getPasswordConfirmationFormComponent(),
        ]);
    }

    protected function getCurrentPasswordFormComponent(): Component
    {
        return parent::getCurrentPasswordFormComponent()
            ->label('Kata sandi sekarang')
            ->belowContent(null)
            ->visible(true)
            ->validationMessages(['current_password' => 'Kata sandi sekarang tidak cocok.']);
    }

    protected function getPasswordFormComponent(): Component
    {
        return parent::getPasswordFormComponent()
            ->label('Kata sandi baru (minimal 8 karakter)')
            ->required()
            ->minLength(8);
    }

    protected function getPasswordConfirmationFormComponent(): Component
    {
        return parent::getPasswordConfirmationFormComponent()
            ->label('Ulangi kata sandi baru')
            ->visible(true);
    }

    protected function getSavedNotificationTitle(): ?string
    {
        return 'Kata sandi berhasil diganti.';
    }
}
