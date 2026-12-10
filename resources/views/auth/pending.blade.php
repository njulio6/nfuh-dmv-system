<x-guest-layout>
    <div class="flex flex-col items-center text-center gap-5 py-6">
        <div class="w-16 h-16 rounded-2xl bg-amber-500/10 text-amber-600 dark:text-amber-400 flex items-center justify-center">
            <svg xmlns="http://www.w3.org/2000/svg" width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <circle cx="12" cy="12" r="10"></circle>
                <polyline points="12 6 12 12 16 14"></polyline>
            </svg>
        </div>

        <div class="flex flex-col gap-2">
            <h1 class="text-xl font-bold text-zinc-950 dark:text-white font-display">Membership Application Pending</h1>
            <p class="text-sm text-zinc-500 dark:text-zinc-400 leading-relaxed max-w-sm">
                Thank you for registering, {{ auth()->user()->name }}. Your application is now with the General Secretary for review. You will be able to access the member portal once your membership is approved.
            </p>
        </div>

        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <x-premium-button type="submit" variant="secondary" class="w-full py-3 rounded-xl font-bold">
                Log Out
            </x-premium-button>
        </form>
    </div>
</x-guest-layout>
