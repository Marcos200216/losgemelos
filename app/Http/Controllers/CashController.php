<?php

namespace App\Http\Controllers;

use App\Models\CashMovement;
use App\Models\CashSession;
use App\Services\CashService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class CashController extends Controller
{
    public function index(CashService $cash): View
    {
        $session = $cash->current();

        return view('caja.index', [
            'session' => $session,
            'summary' => $session ? $cash->summary($session) : null,
            'movements' => $session
                ? $session->movements()->with('user')->orderByDesc('id')->get()
                : collect(),
            'history' => CashSession::with(['user', 'closer'])
                ->where('status', 'closed')
                ->orderByDesc('closed_at')
                ->limit(30)
                ->get(),
        ]);
    }

    public function open(Request $request, CashService $cash): RedirectResponse
    {
        $data = $request->validate([
            'opening_amount' => ['required', 'integer', 'min:0', 'max:9999999'],
            'token' => ['required', 'string', 'max:60'],
        ], [
            'opening_amount.required' => 'Escribe con cuánto efectivo abres (puede ser 0).',
            'opening_amount.integer' => 'El efectivo inicial va en colones, sin puntos ni decimales.',
            'opening_amount.min' => 'El efectivo inicial no puede ser negativo.',
            'opening_amount.max' => 'El efectivo inicial es demasiado alto.',
        ]);

        // El candado evita que dos personas abran caja al mismo tiempo
        Cache::lock('caja-abrir', 10)->block(5, function () use ($request, $cash, $data) {
            if ($cash->current()) {
                $this->fail('Ya hay una caja abierta.');
            }

            $this->once($request);

            CashSession::create([
                'user_id' => $request->user()->id,
                'opened_at' => now(),
                'opening_amount' => $data['opening_amount'],
                'status' => 'open',
            ]);
        });

        return back()->with('ok', 'Caja abierta.');
    }

    public function movement(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'cash_session_id' => ['required', 'integer'],
            'type' => ['required', 'in:in,out'],
            'currency' => ['required', 'in:CRC,USD'],
            'amount' => ['required', 'numeric', 'decimal:0,2', 'gt:0', 'max:9999999'],
            'reason' => ['required', 'string', 'max:200'],
            'token' => ['required', 'string', 'max:60'],
        ], [
            'amount.required' => 'Escribe el monto.',
            'amount.numeric' => 'El monto debe ser un número.',
            'amount.decimal' => 'El monto admite máximo 2 decimales.',
            'amount.gt' => 'El monto debe ser mayor a cero.',
            'amount.max' => 'El monto es demasiado alto.',
            'reason.required' => 'Escribe el motivo.',
            'reason.max' => 'El motivo es muy largo.',
        ]);

        DB::transaction(function () use ($request, $data) {
            $session = $this->lockOpen((int) $data['cash_session_id']);
            if ($data['type'] === 'out') {
                app(CashService::class)->ensureFunds($session->id, (float) $data['amount'], 'caja', $data['currency']);
            }

            $this->once($request);

            CashMovement::create([
                'cash_session_id' => $session->id,
                'user_id' => $request->user()->id,
                'type' => $data['type'],
                'currency' => $data['currency'],
                'amount' => $data['amount'],
                'reason' => trim($data['reason']),
            ]);
        });

        return back()->with('ok', $data['type'] === 'in' ? 'Ingreso registrado.' : 'Retiro registrado.');
    }

    public function close(Request $request, CashService $cash): RedirectResponse
    {
        $data = $request->validate([
            'cash_session_id' => ['required', 'integer'],
            'counted_cash' => ['required', 'integer', 'min:0', 'max:99999999'],
            'counted_usd' => ['nullable', 'numeric', 'decimal:0,2', 'min:0', 'max:999999'],
            'notes' => ['nullable', 'string', 'max:500'],
            'token' => ['required', 'string', 'max:60'],
        ], [
            'counted_cash.required' => 'Cuenta los colones y escribe el total (puede ser 0).',
            'counted_cash.integer' => 'Los colones van sin puntos ni decimales.',
            'counted_cash.min' => 'El conteo no puede ser negativo.',
            'counted_usd.numeric' => 'Los dólares deben ser un número.',
            'counted_usd.min' => 'El conteo no puede ser negativo.',
            'notes.max' => 'La nota es muy larga.',
        ]);

        DB::transaction(function () use ($request, $cash, $data) {
            $session = $this->lockOpen((int) $data['cash_session_id']);
            $summary = $cash->summary($session);

            $counted = (float) $data['counted_cash'];
            $countedUsd = (float) ($data['counted_usd'] ?? 0);
            $diff = round($counted - $summary['expected_cash'], 2);
            $diffUsd = round($countedUsd - $summary['expected_usd'], 2);
            $notes = trim((string) ($data['notes'] ?? ''));

            if ((abs($diff) >= 0.5 || abs($diffUsd) >= 0.01) && $notes === '') {
                $parts = [];
                if (abs($diff) >= 0.5) {
                    $parts[] = ($diff < 0 ? 'faltan ' : 'sobran ') . '₡' . number_format(abs($diff), 0, ',', '.');
                }
                if (abs($diffUsd) >= 0.01) {
                    $parts[] = ($diffUsd < 0 ? 'faltan ' : 'sobran ') . '$' . number_format(abs($diffUsd), 2, ',', '.');
                }
                $this->fail('No cuadra: ' . implode(' y ', $parts) . '. Vuelve a contar o escribe una nota.');
            }

            $this->once($request);

            $session->update([
                'closed_by' => $request->user()->id,
                'closed_at' => now(),
                'expected_cash' => $summary['expected_cash'],
                'counted_cash' => $counted,
                'difference' => $diff,
                'expected_usd' => $summary['expected_usd'],
                'counted_usd' => $countedUsd,
                'notes' => $notes === '' ? null : $notes,
                'status' => 'closed',
            ]);
        });

                $id = (int) $data['cash_session_id'];

        dispatch(function () use ($id) {
            app(\App\Services\AvisoService::class)->cierreDeCaja($id);
        })->afterResponse();
        return back()->with('ok', 'Caja cerrada.');
    }

    private function lockOpen(int $id): CashSession
    {
        $session = CashSession::lockForUpdate()->find($id);

        if (! $session || ! $session->isOpen()) {
            $this->fail('Esa caja ya está cerrada. Actualiza la página.');
        }

        return $session;
    }

    private function once(Request $request): void
    {
        if (! Cache::add('once:cash:' . $request->input('token'), true, 3600)) {
            $this->fail('Eso ya se registró. Revisa antes de repetirlo.');
        }
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['caja' => $message]);
    }
}