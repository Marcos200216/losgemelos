<?php

namespace App\Http\Controllers;

use App\Models\Category;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class CategoryController extends Controller
{
    /** Reglas de validación (crear y editar). */
    private function reglas(?Category $category = null): array
    {
        return [
            'name'      => [
                'required', 'string', 'max:80',
                Rule::unique('categories', 'name')->ignore($category?->id),
            ],
            'icon'      => ['nullable', 'string', 'max:60', 'regex:/^[a-z0-9-]+$/'],
            'color'     => ['nullable', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }

    private function mensajes(): array
    {
        return [
            'name.required' => 'Escribe el nombre de la categoría.',
            'name.max'      => 'El nombre no puede pasar de 80 letras.',
            'name.unique'   => 'Ya existe una categoría con ese nombre.',
            'icon.regex'    => 'El icono elegido no es válido.',
            'icon.max'      => 'El icono elegido no es válido.',
            'color.regex'   => 'El color elegido no es válido.',
        ];
    }

    private function volver(string $mensaje): RedirectResponse
    {
        return redirect()
            ->route('products.index', ['tab' => 'categorias'])
            ->with('ok', $mensaje);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate($this->reglas(), $this->mensajes());

        Category::create([
            'name'       => trim($data['name']),
            'icon'       => $data['icon'] ?? null,
            'color'      => $data['color'] ?? null,
            'sort_order' => ((int) Category::max('sort_order')) + 1,
            'is_active'  => $request->boolean('is_active'),
        ]);

        return $this->volver('Categoría creada.');
    }

    public function update(Request $request, Category $category): RedirectResponse
    {
        $data = $request->validate($this->reglas($category), $this->mensajes());

        $category->update([
            'name'      => trim($data['name']),
            'icon'      => $data['icon'] ?? null,
            'color'     => $data['color'] ?? null,
            'is_active' => $request->boolean('is_active'),
        ]);

        return $this->volver('Categoría guardada.');
    }

    public function toggle(Category $category): RedirectResponse
    {
        $category->update(['is_active' => ! $category->is_active]);

        return $this->volver(
            $category->is_active ? 'Categoría activada.' : 'Categoría desactivada.'
        );
    }

    public function move(Request $request, Category $category): RedirectResponse
    {
        $data = $request->validate([
            'direction' => ['required', Rule::in(['up', 'down'])],
        ]);

        DB::transaction(function () use ($category, $data) {
            $ids = Category::orderBy('sort_order')->orderBy('id')->pluck('id')->all();

            $i = array_search($category->id, $ids, true);
            if ($i === false) {
                return;
            }

            $j = $data['direction'] === 'up' ? $i - 1 : $i + 1;
            if (! isset($ids[$j])) {
                return;
            }

            [$ids[$i], $ids[$j]] = [$ids[$j], $ids[$i]];

            foreach ($ids as $pos => $id) {
                Category::whereKey($id)->update(['sort_order' => $pos + 1]);
            }
        });

        return $this->volver('Orden actualizado.');
    }

    public function destroy(Category $category): RedirectResponse
    {
        if ($category->products()->withTrashed()->exists()) {
            return redirect()
                ->route('products.index', ['tab' => 'categorias'])
                ->with('error', 'Esta categoría tiene productos. Mejor desactívala.');
        }

        $category->delete();

        return $this->volver('Categoría eliminada.');
    }
}