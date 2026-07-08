<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no">
    <title>{{ config('app.name', 'Sajian') }} &mdash; Pesan Online</title>
    <link rel="icon" href="/favicon.ico" sizes="any">
    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        html, body { overscroll-behavior: none; }
    </style>
</head>
<body class="min-h-screen bg-canvas text-ink antialiased">
    <livewire:online-menu />

    @fluxScripts
</body>
</html>
