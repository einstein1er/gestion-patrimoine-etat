<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AuditTransportController extends Controller
{
    private function autoriser(Request $request): void
    {
        $cle = config('audit-transport.cle');

        abort_unless(
            is_string($cle)
            && $cle !== ''
            && hash_equals($cle, (string) $request->header('X-Audit-Key')),
            403
        );
    }

    public function lots(Request $request)
    {
        $this->autoriser($request);

        $lignes = DB::table('audit_outbox')
            ->whereNull('exported_at')
            ->orderBy('created_at')
            ->limit(100)
            ->get()
            ->map(fn ($ligne) => [
                'id' => $ligne->id,
                'created_at' => $ligne->created_at,
                'payload' => json_decode(
                    $ligne->payload,
                    true,
                    512,
                    JSON_THROW_ON_ERROR
                ),
            ]);

        return response()->json(['data' => $lignes]);
    }

    public function acquitter(Request $request)
    {
        $this->autoriser($request);

        $donnees = $request->validate([
            'ids' => ['required', 'array', 'max:100'],
            'ids.*' => ['required', 'uuid'],
        ]);

        DB::table('audit_outbox')
            ->whereIn('id', $donnees['ids'])
            ->whereNull('exported_at')
            ->update(['exported_at' => gmdate('Y-m-d H:i:s')]);

        return response()->json(['message' => 'Événements acquittés.']);
    }
}
