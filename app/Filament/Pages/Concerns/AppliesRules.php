<?php

namespace App\Filament\Pages\Concerns;

use Closure;
use Filament\Support\Exceptions\Halt;
use Filament\Notifications\Notification;
use Illuminate\Support\Arr;
use Illuminate\Validation\ValidationException;

/** Menjalankan aturan bisnis dari aksi panel dan menampilkan penolakannya di kolom yang tepat. */
trait AppliesRules
{
    /** @param list<string> $fields Kolom di formulir aksi; pesan untuk kunci lain tampil sebagai notifikasi. */
    protected function apply(Closure $callback, string $success, array $fields = []): void
    {
        try {
            $callback();
        } catch (ValidationException $e) {
            $errors = $e->errors();

            if (! array_diff(array_keys($errors), $fields)) {
                $path = 'mountedActions.'.array_key_last($this->mountedActions).'.data.';
                throw ValidationException::withMessages(Arr::mapWithKeys($errors, fn ($messages, $key) => [$path.$key => $messages]));
            }

            Notification::make()->title(Arr::first(Arr::flatten($errors)))->danger()->send();

            throw new Halt;
        }

        Notification::make()->title($success)->success()->send();
        // Angka di menu ikut berubah tanpa memuat ulang halaman.
        $this->dispatch('refresh-sidebar');
    }
}
