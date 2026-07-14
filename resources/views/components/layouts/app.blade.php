<!DOCTYPE html>
<html lang="pt-BR" class="dark">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'Dojo' }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @fluxAppearance
</head>
<body class="min-h-screen bg-zinc-50 text-zinc-800 antialiased dark:bg-zinc-900 dark:text-zinc-100">
    <div class="mx-auto max-w-4xl px-4 py-6 sm:py-10">
        <header class="mb-8 flex items-center justify-between">
            <a href="{{ route('dashboard') }}" class="flex items-center gap-2 text-xl font-bold tracking-tight">
                <span class="text-2xl">🥋</span>
                <span>Dojo</span>
            </a>
            <flux:button href="{{ route('dashboard') }}" variant="ghost" size="sm" icon="home">
                Início
            </flux:button>
        </header>

        <main>
            {{ $slot }}
        </main>

        <footer class="mt-16 text-center text-xs text-zinc-400 dark:text-zinc-600">
            Dojo · sua academia de PHP
        </footer>
    </div>
    @fluxScripts
</body>
</html>
