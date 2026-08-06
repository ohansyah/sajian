<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Cek Status Pesanan - {{ config('app.name', 'Sajian') }}</title>
    <link rel="icon" href="/favicon.ico" sizes="any">
    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-canvas text-ink antialiased">
    <main class="mx-auto max-w-2xl px-4 py-12">
        <div class="mb-8 text-center">
            <h1 class="text-[26px] font-[540] leading-[1.35] tracking-[-0.26px] text-ink">
                {{ __('Cek Status Pesanan') }}
            </h1>
            <p class="mt-2 text-[18px] font-[320] leading-[1.45] tracking-[-0.26px] text-ink/60">
                {{ __('Masukkan nomor invoice dan nomor HP yang terdaftar untuk melihat status pesanan Anda (7 hari terakhir)') }}
            </p>
        </div>
        <livewire:order-tracker :id="$invoice ?? null" />
    </main>
</body>
</html>
