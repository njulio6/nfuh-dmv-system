<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Demo Data Cleanup</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-zinc-100 dark:bg-zinc-950 min-h-screen py-10 px-4">
<div class="max-w-3xl mx-auto space-y-6">

    <div class="bg-zinc-900 text-white rounded-2xl p-6 shadow-xl">
        <p class="text-xs font-bold uppercase tracking-wider text-amber-400 mb-1">Maintenance Tool</p>
        <h1 class="text-xl font-black">Demo Data Cleanup (incomplete transactions only)</h1>
        <p class="text-zinc-400 text-sm mt-2">
            Removes pending / in-progress savings, loan, repayment and Njangi records.
            Members, users, roles, settings, cycles, sessions and all completed transactions are kept.
        </p>
    </div>

    @if(session('error'))
        <div class="bg-red-100 border border-red-300 text-red-800 rounded-xl p-4 text-sm font-semibold">
            {{ session('error') }}
        </div>
    @endif

    @if(isset($result) && $result)
        <div class="bg-emerald-50 border border-emerald-300 rounded-2xl p-6 space-y-4">
            <h2 class="font-bold text-emerald-900">Cleanup completed successfully</h2>

            <table class="w-full text-sm bg-white rounded-xl overflow-hidden">
                <tbody class="divide-y divide-zinc-100">
                    @foreach($result['deleted'] as $label => $count)
                        <tr><td class="py-2 px-4 text-zinc-600">{{ $label }}</td><td class="py-2 px-4 text-right font-bold">{{ $count }}</td></tr>
                    @endforeach
                    <tr><td class="py-2 px-4 text-zinc-600">Ledger snapshot rows corrected</td><td class="py-2 px-4 text-right font-bold">{{ $result['ledger_rows_corrected'] }}</td></tr>
                    <tr><td class="py-2 px-4 text-zinc-600">Proof files removed</td><td class="py-2 px-4 text-right font-bold">{{ $result['proof_files_removed'] }}</td></tr>
                </tbody>
            </table>

            <div class="text-sm {{ $result['ledger_mismatches_remaining'] === 0 ? 'text-emerald-700 font-bold' : 'text-red-700 font-bold' }}">
                Reconciliation check:
                @if($result['ledger_mismatches_remaining'] === 0)
                    all member balances tie to their ledgers. Zero discrepancies.
                @else
                    {{ $result['ledger_mismatches_remaining'] }} mismatches remain, please run the reconcile command!
                @endif
            </div>

            <table class="w-full text-sm bg-white rounded-xl overflow-hidden">
                <thead class="bg-zinc-50 text-zinc-500 uppercase text-xs font-bold"><tr><th class="py-2 px-4 text-left">Records kept</th><th class="py-2 px-4 text-right">Count</th></tr></thead>
                <tbody class="divide-y divide-zinc-100">
                    @foreach($result['to_keep'] as $label => $count)
                        <tr><td class="py-2 px-4 text-zinc-600">{{ $label }}</td><td class="py-2 px-4 text-right font-bold">{{ $count }}</td></tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @else
        <div class="bg-white dark:bg-zinc-900 border border-zinc-200 rounded-2xl p-6 space-y-4">
            <h2 class="font-bold text-zinc-900 dark:text-white">Preview: rows that will be DELETED</h2>
            <table class="w-full text-sm">
                <tbody class="divide-y divide-zinc-100 dark:divide-zinc-800">
                    @foreach($preview['to_delete'] as $label => $count)
                        <tr>
                            <td class="py-2 px-2 text-zinc-600 dark:text-zinc-300">{{ $label }}</td>
                            <td class="py-2 px-2 text-right font-bold {{ $count > 0 ? 'text-red-600' : 'text-zinc-400' }}">{{ $count }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            <p class="text-xs text-zinc-500">Current ledger mismatches (will be fixed automatically): {{ $preview['ledger_mismatches_now'] }}</p>
        </div>

        <div class="bg-white dark:bg-zinc-900 border border-zinc-200 rounded-2xl p-6 space-y-4">
            <h2 class="font-bold text-zinc-900 dark:text-white">Records that will be KEPT</h2>
            <table class="w-full text-sm">
                <tbody class="divide-y divide-zinc-100 dark:divide-zinc-800">
                    @foreach($preview['to_keep'] as $label => $count)
                        <tr>
                            <td class="py-2 px-2 text-zinc-600 dark:text-zinc-300">{{ $label }}</td>
                            <td class="py-2 px-2 text-right font-bold text-emerald-600">{{ $count }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="bg-white dark:bg-zinc-900 border-2 border-red-200 rounded-2xl p-6 space-y-4">
            <h2 class="font-bold text-zinc-900 dark:text-white">Confirm and execute cleanup</h2>
            <p class="text-xs text-zinc-500">This permanently deletes the rows listed above. Make sure you have downloaded a fresh database backup first.</p>
            <form action="{{ route('system.demo-cleanup.execute', ['open' => 'KhulJaChimChim']) }}" method="POST" class="space-y-4">
                @csrf
                <input type="hidden" name="open" value="KhulJaChimChim">
                <input
                    type="password"
                    name="secret_code"
                    required
                    autocomplete="off"
                    placeholder="Enter secret confirmation code..."
                    class="w-full px-4 py-3 rounded-xl border border-zinc-300 bg-zinc-50 text-zinc-900 text-sm font-mono focus:ring-2 focus:ring-red-500 focus:border-red-500"
                >
                <button
                    type="submit"
                    onclick="return confirm('Run the cleanup now? Deleted rows cannot be recovered without the backup.')"
                    class="w-full inline-flex items-center justify-center gap-2 px-6 py-3 rounded-xl text-sm font-bold bg-red-600 hover:bg-red-700 text-white shadow-lg"
                >
                    Execute Cleanup
                </button>
            </form>
        </div>
    @endif

</div>
</body>
</html>
