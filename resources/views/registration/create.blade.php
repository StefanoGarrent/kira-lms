@extends('layouts.public', ['title' => 'Formulir Pendaftaran', 'width' => 'max-w-4xl'])

{{-- Tampilan sesuai mockup yang disetujui Stefano, 22 Des 2026 (Panduan Gaya Tampilan LMS KIRA). --}}
@php
    $steps = [['data-anak', 'Data anak'], ['data-orang-tua', 'Orang tua'], ['persetujuan', 'Persetujuan']];
@endphp

@section('hero')
    <x-page-hero :back="route('registration.start')" eyebrow="Pendaftaran calon siswa" title="Daftarkan anak di KIRA Academy">
        Admin KIRA Academy akan memeriksa pendaftaran Anda. Hasilnya bisa dilihat di halaman
        <a href="{{ route('status.show') }}" class="font-semibold text-white underline">Cek Status</a>
        dengan email yang Anda isi.
    </x-page-hero>
@endsection

@section('content')
    <nav data-form-steps aria-label="Bagian formulir" class="sticky top-[4.5rem] z-10 -mt-15 mb-6 rounded-full border border-teal/10 bg-white px-3 py-2.5 shadow-lg shadow-teal/10 sm:px-6">
        <ol class="flex items-center gap-2 text-sm sm:gap-3">
            @foreach ($steps as $i => [$id, $text])
                @if ($i > 0)
                    <li aria-hidden="true" class="h-0.5 min-w-3 flex-1 rounded-full bg-teal/15"></li>
                @endif
                <li>
                    <a href="#{{ $id }}" @if ($i === 0) aria-current="step" @endif aria-label="{{ $i + 1 }}. {{ $text }}"
                       class="group flex items-center gap-2 rounded-full text-ink/70 focus:outline-none focus-visible:ring-2 focus-visible:ring-teal/40 aria-[current=step]:font-semibold aria-[current=step]:text-ink">
                        <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-[#dff4f1] text-sm font-semibold text-teal-dark transition group-aria-[current=step]:bg-teal group-aria-[current=step]:text-white">{{ $i + 1 }}</span>
                        <span class="hidden whitespace-nowrap group-aria-[current=step]:inline sm:inline">{{ $text }}</span>
                    </a>
                </li>
            @endforeach
        </ol>
    </nav>

    @if ($errors->any())
        <div class="mb-6 flex items-start gap-3 rounded-2xl border border-red-200 bg-[#fde8e8] p-4 text-sm text-[#9b1c1c]" role="alert">
            <x-heroicon-o-exclamation-triangle class="h-5 w-5 shrink-0" aria-hidden="true" />
            Ada isian yang perlu diperbaiki. Silakan cek bagian yang ditandai merah.
        </div>
    @endif

    <form method="POST" action="{{ route('registration.store') }}" class="space-y-6" novalidate>
        @csrf

        {{-- Kolom jebakan bot: tidak terlihat oleh manusia --}}
        <div class="hidden" aria-hidden="true">
            <label for="website">Website</label>
            <input type="text" id="website" name="website" tabindex="-1" autocomplete="off">
        </div>

        <x-form-card id="data-anak" title="Data anak" icon="academic-cap" subtitle="Isi sesuai data anak yang akan belajar">
            <div class="grid gap-5 sm:grid-cols-2">
                <x-field name="child_name" label="Nama lengkap anak" icon="user" placeholder="Nama lengkap" autocomplete="off" />
                <x-field name="child_birth_date" label="Tanggal lahir anak" icon="calendar" type="date" />
                <x-field name="child_school" label="Nama sekolah" icon="building-library" placeholder="SD Negeri 01 Menteng" autocomplete="off"
                         hint='Tulis "Homeschooling" bila tidak bersekolah formal.' />
                <x-field name="child_grade" label="Kelas di sekolah" icon="book-open" :options="$grades" placeholder="Pilih kelas" />
            </div>
            <x-field name="child_email" label="Email anak" icon="envelope" type="email" placeholder="nama.anak@email.com" autocomplete="off"
                     hint="Dipakai anak untuk masuk ke LMS. Harus berbeda dari email orang tua." />

            <fieldset @error('entry_class') aria-describedby="entry_class-error" @enderror>
                <legend class="text-sm font-medium text-ink">Kelas yang diminati</legend>
                <div class="mt-2 grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-5">
                    @foreach ($entryClasses as $class)
                        @php [$name, $level] = $class->cardText(); @endphp
                        <label class="relative flex cursor-pointer flex-col items-center rounded-2xl border border-teal/25 bg-white px-2 py-4 text-center transition hover:bg-aqua/40 has-[:checked]:border-teal has-[:checked]:bg-aqua/60 has-[:checked]:ring-1 has-[:checked]:ring-teal has-[:focus-visible]:ring-2 has-[:focus-visible]:ring-teal/50 max-sm:last:col-span-2">
                            <input type="radio" name="entry_class" value="{{ $class->value }}" class="sr-only" @checked(old('entry_class') === $class->value)>
                            <x-dynamic-component :component="$class->icon()" class="h-7 w-7 text-teal" aria-hidden="true" />
                            <span class="mt-2 text-sm font-medium">{{ $name }}</span>
                            <span class="text-xs text-ink/60">{{ $level }}</span>
                        </label>
                    @endforeach
                </div>
                @error('entry_class') <p id="entry_class-error" class="mt-1.5 text-sm text-red-600">{{ $message }}</p> @enderror
            </fieldset>
        </x-form-card>

        <x-form-card id="data-orang-tua" title="Data orang tua / wali" icon="users" tone="orange" subtitle="Admin menghubungi Anda lewat WhatsApp">
            <div class="grid gap-5 sm:grid-cols-2">
                <x-field name="parent_name" label="Nama orang tua / wali" icon="user" placeholder="Nama lengkap" autocomplete="name" />
                <x-field name="parent_domicile" label="Domisili" icon="map-pin" placeholder="Menteng, Jakarta Pusat" autocomplete="off"
                         hint="Kecamatan dan kota tempat tinggal saat ini." />
                <x-field name="parent_whatsapp" label="Nomor WhatsApp" icon="phone" type="tel" inputmode="tel" placeholder="0812xxxxxxxx" autocomplete="tel" />
                <x-field name="parent_email" label="Email orang tua" icon="envelope" type="email" placeholder="nama@email.com" autocomplete="email" />
            </div>

            <fieldset @error('source') aria-describedby="source-error" @enderror>
                <legend class="text-sm font-medium text-ink">Dari mana Anda mengetahui KIRA?</legend>
                <div class="mt-2 flex flex-wrap gap-2">
                    @foreach ($sources as $value => $text)
                        <label class="relative cursor-pointer rounded-full border border-teal/25 bg-white px-4 py-2.5 text-sm transition hover:bg-aqua/40 has-[:checked]:border-teal has-[:checked]:bg-teal has-[:checked]:text-white has-[:focus-visible]:ring-2 has-[:focus-visible]:ring-teal/50 has-[:focus-visible]:ring-offset-2">
                            <input type="radio" name="source" value="{{ $value }}" class="sr-only" @checked(old('source') === $value)>
                            {{ $text }}
                        </label>
                    @endforeach
                </div>
                @error('source') <p id="source-error" class="mt-1.5 text-sm text-red-600">{{ $message }}</p> @enderror
                <div id="source-note-wrap" class="mt-5">
                    <x-field name="source_note" label="Keterangan" icon="pencil-square" placeholder="Nama sekolah atau sumber lain" autocomplete="off" />
                </div>
            </fieldset>

            <x-field name="referral_code" label="Kode referral (opsional)" icon="ticket" :required="false" maxlength="30" placeholder="SALES01"
                     autocomplete="off" autocapitalize="characters" hint="Isi bila Anda mendapat kode dari sales KIRA. Kosongkan bila tidak ada." />
        </x-form-card>

        <x-form-card id="persetujuan" title="Persetujuan" icon="shield-check">
            <div>
                <label class="flex cursor-pointer items-start gap-3 rounded-2xl bg-aqua/60 p-4">
                    <input type="checkbox" name="consent" value="1" class="mt-0.5 size-5 shrink-0 accent-teal" @checked(old('consent'))
                           @error('consent') aria-invalid="true" aria-describedby="consent-error" @enderror>
                    <span class="text-sm">
                        Saya setuju KIRA Academy menyimpan dan mengolah data di atas untuk keperluan pendaftaran dan
                        komunikasi kelas.
                    </span>
                </label>
                @error('consent') <p id="consent-error" class="mt-1.5 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>

            <button type="submit" data-disable-on-submit class="flex w-full items-center justify-center gap-2 rounded-full bg-teal px-6 py-4 text-lg font-semibold text-white shadow-lg shadow-teal/30 transition hover:bg-teal-dark focus:outline-none focus:ring-4 focus:ring-teal/40 disabled:opacity-70">
                <span>Kirim Pendaftaran</span>
                <x-heroicon-o-arrow-right class="h-5 w-5" aria-hidden="true" />
            </button>
        </x-form-card>
    </form>

    <script>
        (function () {
            const form = document.querySelector('form[action="{{ route('registration.store') }}"]');

            // Tampilkan kolom keterangan hanya untuk "Kerja sama sekolah" dan "Lainnya".
            const wrap = document.getElementById('source-note-wrap');
            const needsNote = ['kerja_sama_sekolah', 'lainnya'];
            const syncNote = () => {
                wrap.hidden = !needsNote.includes(form.querySelector('[name="source"]:checked')?.value);
            };
            form.addEventListener('change', syncNote);
            syncNote();

            // Penunjuk langkah mengikuti bagian yang sedang dibuka atau diisi.
            const sections = [...document.querySelectorAll('[data-form-section]')];
            const links = [...document.querySelectorAll('[data-form-steps] a')];
            const setStep = (id) => links.forEach((a) => {
                a.hash === '#' + id ? a.setAttribute('aria-current', 'step') : a.removeAttribute('aria-current');
            });
            const syncStep = () => {
                const atEnd = innerHeight + scrollY >= document.documentElement.scrollHeight - 4;
                const passed = sections.filter((s) => s.getBoundingClientRect().top < innerHeight * 0.4);
                setStep((atEnd ? sections.at(-1) : passed.at(-1) ?? sections[0]).id);
            };
            addEventListener('scroll', syncStep, { passive: true });
            form.addEventListener('focusin', (e) => {
                const section = e.target.closest('[data-form-section]');
                if (section) setStep(section.id);
            });
            syncStep();

            // Cegah kirim ganda: tombol dimatikan setelah formulir dikirim.
            const button = form.querySelector('[data-disable-on-submit]');
            const text = button.querySelector('span');
            const label = text.textContent;
            form.addEventListener('submit', () => {
                button.disabled = true;
                text.textContent = 'Mengirim...';
            });
            // Halaman dibuka lagi lewat tombol Back: aktifkan kembali tombol kirim.
            window.addEventListener('pageshow', () => {
                button.disabled = false;
                text.textContent = label;
                syncNote();
            });
        })();
    </script>
@endsection
