<x-layout>
    <h1 class="text-2xl font-semibold">{{ config('app.name') }}</h1>

    @if (session('error'))
        <p role="alert" class="text-red-700">{{ session('error') }}</p>
    @endif

    @auth
        <a href="{{ route('dashboard') }}" class="block underline">Go to dashboard</a>
    @else
        @foreach ($providers as $key => $label)
            <a href="{{ route('auth.redirect', $key) }}" class="block rounded border border-gray-300 px-4 py-2 hover:bg-gray-100">
                Continue with {{ $label }}
            </a>
        @endforeach
    @endauth
</x-layout>
