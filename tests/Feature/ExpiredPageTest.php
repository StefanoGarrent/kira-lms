<?php

namespace Tests\Feature;

use Illuminate\Session\TokenMismatchException;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/** Sesi yang sudah berakhir (419). Token tidak diperiksa saat tes, jadi kesalahannya dibuat langsung. */
class ExpiredPageTest extends TestCase
{
    private function expireAt(string $uri): void
    {
        Route::post($uri, fn () => throw new TokenMismatchException);
    }

    /** Klik ganda pada "Keluar": kiriman kedua datang setelah sesinya berakhir. */
    public function test_logging_out_twice_ends_on_the_login_page(): void
    {
        foreach (['/keluar', '/panel/logout'] as $uri) {
            $this->expireAt($uri);
            $this->post($uri)->assertRedirect(route('login'));
        }
    }

    public function test_other_forms_explain_what_happened(): void
    {
        $this->expireAt('/formulir-uji');

        $this->post('/formulir-uji')->assertStatus(419)
            ->assertSee(['Halaman ini sudah kedaluwarsa', 'Kembali'])->assertDontSee('Page Expired');
        $this->postJson('/formulir-uji')->assertStatus(419)->assertHeader('content-type', 'application/json');
    }
}
