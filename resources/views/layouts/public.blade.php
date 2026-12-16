<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>{{ $title ?? 'KIRA Academy' }} · KIRA Academy</title>
    <link rel="icon" type="image/png" href="{{ asset('images/kira-symbol.png') }}">
    @vite(['resources/css/app.css'])
</head>
<body class="min-h-screen bg-aqua font-body text-ink antialiased">
    <header class="bg-white shadow-sm">
        <div class="mx-auto flex max-w-3xl items-center justify-between px-4 py-3">
            <a href="{{ config('kira.landing_url') }}" class="inline-flex">
                <img src="{{ asset('images/kira-logo.png') }}" alt="KIRA Academy" class="h-9 w-auto">
            </a>
            @auth
                <form method="POST" action="{{ route('logout') }}" class="flex items-center gap-3 text-sm">
                    @csrf
                    <span class="hidden text-ink/70 sm:inline">{{ auth()->user()->name }}</span>
                    <button type="submit" class="rounded-full border border-ink/20 px-4 py-1.5 font-medium hover:bg-aqua">Keluar</button>
                </form>
            @endauth
        </div>
    </header>

    <main class="mx-auto max-w-3xl px-4 py-8">
        @yield('content')
    </main>

    <footer class="py-8 text-center text-sm text-ink/60">
        &copy; {{ date('Y') }} KIRA Academy &middot; PT Tirta Widya Pradipta
    </footer>
</body>
</html>
