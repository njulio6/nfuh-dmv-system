<?php

namespace App\Http\Controllers;

use App\Services\DemoCleanupService;
use App\Services\DemonstrationResetService;
use Illuminate\Http\Request;

class DemoCleanupController extends Controller
{
    protected DemoCleanupService $cleanupService;

    protected DemonstrationResetService $resetService;

    public function __construct(DemoCleanupService $cleanupService, DemonstrationResetService $resetService)
    {
        $this->cleanupService = $cleanupService;
        $this->resetService = $resetService;
    }

    protected function verifyOpenToken(Request $request): void
    {
        $token = $request->query('open') ?? $request->input('open') ?? session('demo_cleanup_auth');

        if ($token !== DemonstrationWipeController::OPEN_TOKEN) {
            abort(404);
        }

        session(['demo_cleanup_auth' => DemonstrationWipeController::OPEN_TOKEN]);
    }

    /**
     * Show the dry-run preview page; nothing is changed until confirm + secret code.
     */
    public function show(Request $request)
    {
        $this->verifyOpenToken($request);

        $preview = $this->cleanupService->preview();

        return view('system.demo_cleanup', [
            'preview' => $preview,
            'result' => session('cleanup_result'),
        ]);
    }

    /**
     * Confirmed execution: requires the secret confirmation code.
     */
    public function execute(Request $request)
    {
        $this->verifyOpenToken($request);

        $request->validate([
            'secret_code' => ['required', 'string'],
        ]);

        if (!$this->resetService->verifySecretCode($request->secret_code)) {
            return redirect()->route('system.demo-cleanup', ['open' => DemonstrationWipeController::OPEN_TOKEN])
                ->with('error', 'Invalid secret confirmation code. Nothing was changed.');
        }

        try {
            $result = $this->cleanupService->execute();

            return redirect()->route('system.demo-cleanup', ['open' => DemonstrationWipeController::OPEN_TOKEN])
                ->with('cleanup_result', $result);
        } catch (\Throwable $e) {
            return redirect()->route('system.demo-cleanup', ['open' => DemonstrationWipeController::OPEN_TOKEN])
                ->with('error', 'Cleanup failed and was rolled back: ' . $e->getMessage());
        }
    }
}
