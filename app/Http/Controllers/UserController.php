<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(): View
    {
        return view('usuarios.index', [
            'usuarios' => User::query()->orderByDesc('is_active')->orderBy('name')->get(),
            'modulos' => $this->modulos((array) config('modules')),
            'conHistorial' => $this->idsConHistorial(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->guardar($request, new User());

        return redirect()->route('users.index')->with('ok', 'Usuario creado.');
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $esPropio = (int) $request->user()->getAuthIdentifier() === (int) $user->id;

        if ($esPropio && ($request->input('role') !== 'admin' || ! $request->boolean('is_active'))) {
            return back()->withInput()->withErrors([
                'role' => 'No puede desactivarse ni quitarse el rol de administradora.',
            ]);
        }

        $this->guardar($request, $user);

        return redirect()->route('users.index')->with('ok', 'Usuario actualizado.');
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        if ((int) $request->user()->getAuthIdentifier() === (int) $user->id) {
            return back()->with('error', 'No puede eliminar su propio usuario.');
        }

        if (in_array((int) $user->id, $this->idsConHistorial(), true)) {
            return back()->with('error', 'Este usuario tiene registros. Desactívelo en vez de eliminarlo.');
        }

        $user->delete();

        return redirect()->route('users.index')->with('ok', 'Usuario eliminado.');
    }

    private function idsConHistorial(): array
    {
        $relaciones = DB::table('information_schema.KEY_COLUMN_USAGE')
            ->where('TABLE_SCHEMA', DB::getDatabaseName())
            ->where('REFERENCED_TABLE_NAME', 'users')
            ->get(['TABLE_NAME as tabla', 'COLUMN_NAME as columna']);

        $ids = [];

        foreach ($relaciones as $rel) {
            foreach (DB::table($rel->tabla)->whereNotNull($rel->columna)->distinct()->pluck($rel->columna) as $id) {
                $ids[(int) $id] = (int) $id;
            }
        }

        return array_values($ids);
    }

    private function guardar(Request $request, User $user): void
    {
        $claves = array_keys($this->modulos((array) config('modules')));

        $datos = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'string', 'max:150', Rule::unique('users', 'email')->ignore($user->id)],
            'password' => [$user->exists ? 'nullable' : 'required', 'string'],
            'role' => ['required', Rule::in(['admin', 'cajero'])],
            'permissions' => ['required_if:role,cajero', 'array'],
            'permissions.*' => [Rule::in($claves)],
        ], [
            'name.required' => 'Escriba el nombre.',
            'name.max' => 'El nombre es demasiado largo.',
            'email.required' => 'Escriba el usuario.',
            'email.email' => 'El correo no es válido.',
            'email.max' => 'El usuario es demasiado largo.',
            'email.unique' => 'Ese usuario ya existe.',
            'password.required' => 'Escriba una contraseña.',
            'password.min' => 'La contraseña debe tener al menos 8 caracteres.',
            'role.required' => 'Escoja el rol.',
            'role.in' => 'El rol no es válido.',
            'permissions.required_if' => 'Escoja al menos un módulo para la cajera.',
            'permissions.*.in' => 'Hay un módulo que no es válido.',
        ]);

        $esAdmin = $datos['role'] === 'admin';

        $user->name = $datos['name'];
        $user->email = mb_strtolower($datos['email']);
        $user->role = $datos['role'];
        $user->is_active = $request->boolean('is_active');
        $user->can_discount = ! $esAdmin && $request->boolean('can_discount');
        $user->permissions = $esAdmin ? null : array_values($datos['permissions']);

        if (isset($datos['password'])) {
            $user->password = Hash::make($datos['password']);
        }

        $user->save();
    }

    private function modulos(array $items): array
    {
        $lista = [];

        foreach ($items as $clave => $valor) {
            if (! is_array($valor)) {
                continue;
            }

            if (isset($valor['label'], $valor['route'])) {
                $lista[$clave] = $valor['label'];
            } else {
                $lista += $this->modulos($valor);
            }
        }

        return $lista;
    }
}