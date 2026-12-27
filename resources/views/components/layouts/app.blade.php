<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ $title ?? 'Veloa — Pendamping latihan endurance' }}</title>
        <meta name="description" content="{{ $description ?? 'Veloa membantu kamu merencanakan, menjalani, dan memantau latihan endurance secara mandiri.' }}">

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="min-h-screen bg-surface font-sans text-ink antialiased">
        {{ $slot }}
    </body>
</html>
