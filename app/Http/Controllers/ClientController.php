<?php

namespace App\Http\Controllers;

use App\Models\Client;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class ClientController extends Controller
{
    public function index(Request $request)
    {
        $search = trim((string) $request->query('q', ''));
        $filter = $request->query('estado') === 'inactivos' ? 'inactivos' : 'activos';

        $clients = Client::query()
            ->where('is_active', $filter === 'activos')
            ->when($search !== '', fn ($q) => $q->where(fn ($w) => $w
                ->where('name', 'like', "%{$search}%")
                ->orWhere('phone', 'like', "%{$search}%")))
            ->orderBy('name')
            ->paginate(30)
            ->withQueryString();

        return view('clientes.index', [
            'clients'       => $clients,
            'search'        => $search,
            'filter'        => $filter,
            'activeCount'   => Client::where('is_active', true)->count(),
            'inactiveCount' => Client::where('is_active', false)->count(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $data['user_id'] = $request->user()->id;

        Client::create($data);

        return back()->with('ok', 'Cliente guardado.');
    }

    public function update(Request $request, Client $client)
    {
        $client->update($this->validated($request, $client));

        return back()->with('ok', 'Cambios guardados.');
    }

    public function toggle(Client $client)
    {
        $client->update(['is_active' => ! $client->is_active]);

        return back()->with('ok', $client->is_active ? 'Cliente activado.' : 'Cliente desactivado.');
    }

    private function validated(Request $request, ?Client $client = null): array
    {
        $data = $request->validate([
            'name'         => ['required', 'string', 'max:120'],
            'phone'        => ['nullable', 'string', 'max:20'],
            'note'         => ['nullable', 'string', 'max:255'],
            'credit_limit' => ['nullable', 'integer', 'min:0', 'max:10000000'],
        ], [
            'name.required'        => 'Escribe el nombre del cliente.',
            'credit_limit.integer' => 'El límite debe ser un número sin decimales.',
            'credit_limit.min'     => 'El límite no puede ser negativo.',
            'credit_limit.max'     => 'El límite es demasiado alto.',
            'max'                  => 'El texto es demasiado largo.',
        ]);

        $data['name'] = trim($data['name']);
        $data['phone'] = preg_replace('/\D+/', '', (string) ($data['phone'] ?? '')) ?: null;

        // Solo la administradora define el límite de fiado
        if ($request->user()->role !== 'admin') {
            unset($data['credit_limit']);
        }

        if (! $request->boolean('confirmar')) {
            $repeated = Client::query()
                ->when($client, fn ($q) => $q->whereKeyNot($client->id))
                ->where(function ($q) use ($data) {
                    $q->where('name', $data['name']);

                    if ($data['phone']) {
                        $q->orWhere('phone', $data['phone']);
                    }
                })
                ->first();

            if ($repeated) {
                throw ValidationException::withMessages([
                    'duplicado' => "Ya existe \"{$repeated->name}\""
                        . ($repeated->phone ? " ({$repeated->phone})" : '')
                        . ($repeated->is_active ? '.' : ', está inactivo.'),
                ]);
            }
        }

        return $data;
    }
}