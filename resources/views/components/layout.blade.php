<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="flex min-h-screen items-center justify-center bg-gray-50 p-6 text-gray-900">
    <main class="w-full max-w-sm space-y-4 rounded-lg bg-white p-8 text-center shadow">
        {{ $slot }}
    </main>
</body>
</html>
