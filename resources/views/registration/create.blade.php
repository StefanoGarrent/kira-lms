@extends('layouts.public', ['title' => 'Formulir Pendaftaran', 'width' => 'max-w-4xl'])

@php
    $input = 'mt-1 block w-full rounded-xl border border-ink/15 bg-white px-4 py-3 text-base text-ink shadow-sm focus:border-teal focus:outline-none focus:ring-2 focus:ring-teal/30';
    $label = 'block text-sm font-medium text-ink';
    $error = 'mt-1 text-sm text-red-600';
@endphp

@section('hero')
    <x-page-hero :back="route('registration.start')" eyebrow="Pendaftaran calon siswa" title="Daftarkan anak di KIRA Academy">
        Isi data di bawah ini. Admin KIRA Academy akan memeriksa pendaftaran Anda. Hasilnya bisa dilihat di
        halaman <a href="{{ route('status.show') }}" class="font-semibold text-white underline">Cek Status</a>
        dengan email yang Anda isi.
    </x-page-hero>
    <ol class="mt-6 flex flex-wrap gap-x-6 gap-y-2 text-sm font-medium text-white/90">
        <li>① Data anak</li>
        <li>② Data orang tua</li>
        <li>③ Persetujuan &amp; kirim</li>
    </ol>
@endsection

@section('content')
    <div class="rounded-3xl bg-white p-6 shadow-lg shadow-teal/10 sm:p-8 lg:p-10">
        @if ($errors->any())
            <div class="mb-8 rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-700" role="alert">
                Ada isian yang perlu diperbaiki. Silakan cek bagian yang ditandai merah.
            </div>
        @endif

        <form method="POST" action="{{ route('registration.store') }}" class="space-y-10" novalidate>
            @csrf

            {{-- Kolom jebakan bot: tidak terlihat oleh manusia --}}
            <div class="hidden" aria-hidden="true">
                <label for="website">Website</label>
                <input type="text" id="website" name="website" tabindex="-1" autocomplete="off">
            </div>

            <fieldset class="space-y-5">
                <legend class="text-lg font-semibold text-teal-dark">① Data anak</legend>

                <div class="grid gap-5 sm:grid-cols-2">
                    <div>
                        <label for="child_name" class="{{ $label }}">Nama lengkap anak</label>
                        <input id="child_name" name="child_name" type="text" value="{{ old('child_name') }}" class="{{ $input }}" autocomplete="off" required>
                        @error('child_name') <p class="{{ $error }}">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="child_birth_date" class="{{ $label }}">Tanggal lahir anak</label>
                        <input id="child_birth_date" name="child_birth_date" type="date" value="{{ old('child_birth_date') }}" class="{{ $input }}" required>
                        @error('child_birth_date') <p class="{{ $error }}">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div class="grid gap-5 sm:grid-cols-2">
                    <div>
                        <label for="child_school" class="{{ $label }}">Sekolah <span class="text-ink/50">(opsional)</span></label>
                        <input id="child_school" name="child_school" type="text" value="{{ old('child_school') }}" class="{{ $input }}">
                        @error('child_school') <p class="{{ $error }}">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="child_grade" class="{{ $label }}">Kelas di sekolah</label>
                        <select id="child_grade" name="child_grade" class="{{ $input }}" required>
                            <option value="">Pilih kelas</option>
                            @foreach ($grades as $grade)
                                <option value="{{ $grade }}" @selected(old('child_grade') === $grade)>{{ $grade }}</option>
                            @endforeach
                        </select>
                        @error('child_grade') <p class="{{ $error }}">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div>
                    <label for="child_email" class="{{ $label }}">Email anak</label>
                    <input id="child_email" name="child_email" type="email" value="{{ old('child_email') }}" class="{{ $input }}" autocomplete="off" required>
                    <p class="mt-1 text-sm text-ink/60">Wajib diisi, dipakai anak untuk masuk ke LMS. Harus berbeda dari email orang tua.</p>
                    @error('child_email') <p class="{{ $error }}">{{ $message }}</p> @enderror
                </div>

                <div>
                    <span class="{{ $label }}">Kelas yang diminati</span>
                    <div class="mt-2 grid gap-2 sm:grid-cols-2 lg:grid-cols-3">
                        @foreach ($entryClasses as $value => $text)
                            <label class="flex cursor-pointer items-center gap-3 rounded-xl border border-ink/15 bg-white px-4 py-3 has-[:checked]:border-teal has-[:checked]:bg-aqua">
                                <input type="radio" name="entry_class" value="{{ $value }}" class="accent-teal" @checked(old('entry_class') === $value)>
                                <span>{{ $text }}</span>
                            </label>
                        @endforeach
                    </div>
                    @error('entry_class') <p class="{{ $error }}">{{ $message }}</p> @enderror
                </div>
            </fieldset>

            <fieldset class="space-y-5">
                <legend class="text-lg font-semibold text-teal-dark">② Data orang tua / wali</legend>

                <div>
                    <label for="parent_name" class="{{ $label }}">Nama orang tua / wali</label>
                    <input id="parent_name" name="parent_name" type="text" value="{{ old('parent_name') }}" class="{{ $input }}" autocomplete="name" required>
                    @error('parent_name') <p class="{{ $error }}">{{ $message }}</p> @enderror
                </div>

                <div class="grid gap-5 sm:grid-cols-2">
                    <div>
                        <label for="parent_whatsapp" class="{{ $label }}">Nomor WhatsApp</label>
                        <input id="parent_whatsapp" name="parent_whatsapp" type="tel" inputmode="tel" placeholder="0812xxxxxxxx" value="{{ old('parent_whatsapp') }}" class="{{ $input }}" autocomplete="tel" required>
                        @error('parent_whatsapp') <p class="{{ $error }}">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="parent_email" class="{{ $label }}">Email orang tua</label>
                        <input id="parent_email" name="parent_email" type="email" value="{{ old('parent_email') }}" class="{{ $input }}" autocomplete="email" required>
                        @error('parent_email') <p class="{{ $error }}">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div>
                    <label for="source" class="{{ $label }}">Dari mana Anda mengetahui KIRA?</label>
                    <select id="source" name="source" class="{{ $input }}" required>
                        <option value="">Pilih salah satu</option>
                        @foreach ($sources as $value => $text)
                            <option value="{{ $value }}" @selected(old('source') === $value)>{{ $text }}</option>
                        @endforeach
                    </select>
                    @error('source') <p class="{{ $error }}">{{ $message }}</p> @enderror
                </div>

                <div id="source-note-wrap">
                    <label for="source_note" class="{{ $label }}">Keterangan <span class="text-ink/50">(nama sekolah atau sumber lain)</span></label>
                    <input id="source_note" name="source_note" type="text" value="{{ old('source_note') }}" class="{{ $input }}">
                    @error('source_note') <p class="{{ $error }}">{{ $message }}</p> @enderror
                </div>
            </fieldset>

            <div>
                <p class="mb-3 text-lg font-semibold text-teal-dark">③ Persetujuan</p>
                <label class="flex items-start gap-3 rounded-xl bg-aqua p-4">
                    <input type="checkbox" name="consent" value="1" class="mt-1 size-5 accent-teal" @checked(old('consent'))>
                    <span class="text-sm">
                        Saya setuju KIRA Academy menyimpan dan mengolah data di atas untuk keperluan pendaftaran dan
                        komunikasi kelas.
                    </span>
                </label>
                @error('consent') <p class="{{ $error }}">{{ $message }}</p> @enderror
            </div>

            <button type="submit" data-disable-on-submit class="w-full rounded-full bg-gradient-to-br from-orange-soft to-orange px-6 py-4 text-lg font-semibold text-white shadow-lg shadow-orange/30 transition hover:brightness-105 focus:outline-none focus:ring-4 focus:ring-orange/40">
                Kirim Pendaftaran
            </button>
        </form>
    </div>

    <script>
        // Tampilkan kolom keterangan hanya untuk "Kerja sama sekolah" dan "Lainnya".
        (function () {
            const source = document.getElementById('source');
            const wrap = document.getElementById('source-note-wrap');
            const needsNote = ['kerja_sama_sekolah', 'lainnya'];
            const sync = () => { wrap.hidden = !needsNote.includes(source.value); };
            source.addEventListener('change', sync);
            sync();

            // Cegah kirim ganda: tombol dimatikan setelah formulir dikirim.
            const form = source.form;
            const button = form.querySelector('[data-disable-on-submit]');
            const label = button.textContent;
            form.addEventListener('submit', () => {
                button.disabled = true;
                button.textContent = 'Mengirim...';
            });
            // Halaman dibuka lagi lewat tombol Back: aktifkan kembali tombol kirim.
            window.addEventListener('pageshow', () => {
                button.disabled = false;
                button.textContent = label;
            });
        })();
    </script>
@endsection
