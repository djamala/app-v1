<?php

namespace App\Http\Controllers;

use App\Services\SyncService;
use Illuminate\Http\Request;

class SyncController extends Controller
{
    public function synchroniser(Request $request, SyncService $syncService)
    {
        $request->validate([
            'ventes' => 'required|array',
        ]);

        $rapport = $syncService->synchroniserVentes($request->input('ventes'));

        return redirect()
            ->route('caisse.index')
            ->with('rapport', $rapport);
    }
}
