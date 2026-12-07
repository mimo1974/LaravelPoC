<x-layout>
    <h1 class="text-2xl font-semibold">Welcome, {{ auth()->user()->name }}</h1>

    <form method="POST" action="{{ route('logout') }}">
        @csrf
        <button type="submit" class="rounded border border-gray-300 px-4 py-2 hover:bg-gray-100">Log out</button>
    </form>
</x-layout>
