<?php

namespace App\Http\Controllers;

use App\Models\Ingredient;
use App\Models\Product;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;


class IngredientController extends Controller
{
    public function index(): View
    {
        $ingredientes = Ingredient::orderBy('name')->get();

        $productos = Product::with([
                'category',
                'variants' => fn ($q) => $q->orderBy('sort_order')->orderBy('id'),
                'variants.recipeItems.ingredient',
            ])
            ->orderBy('name')
            ->get();

        return view('ingredientes.index', compact('ingredientes', 'productos'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validar($request);
        $nombre = trim($data['name']);

        DB::transaction(function () use ($request, $data, $nombre) {
            // Si se había eliminado uno con el mismo nombre, se recupera.
            $ingrediente = Ingredient::onlyTrashed()->where('name', $nombre)->lockForUpdate()->first();

            if ($ingrediente) {
                if ($ingrediente->unit !== $data['unit']) {
                    throw ValidationException::withMessages([
                        'unit' => 'Ese ingrediente ya existió con la unidad "' . $ingrediente->unit . '". Usa esa unidad o cambia el nombre.',
                    ]);
                }
                $ingrediente->restore();
            } else {
                $ingrediente = new Ingredient(['stock' => 0]);
            }

            $anterior = (float) $ingrediente->stock;

            $ingrediente->fill($this->campos($request, $data));
            $ingrediente->stock = (float) $data['stock'];
            $ingrediente->save();

            $this->registrarAjuste($request, $ingrediente, $anterior, 'Existencia inicial');
        });

        return $this->volver('Ingrediente creado.');
    }

    public function update(Request $request, Ingredient $ingredient): RedirectResponse
    {
        $data = $this->validar($request, $ingredient);

        DB::transaction(function () use ($request, $data, $ingredient) {
            $actual = Ingredient::whereKey($ingredient->id)->lockForUpdate()->firstOrFail();

            if ($actual->unit !== $data['unit']
                && ($actual->recipeItems()->exists() || $actual->movements()->exists())) {
                throw ValidationException::withMessages([
                    'unit' => 'No se puede cambiar la unidad: el ingrediente ya se usa en recetas o tiene movimientos.',
                ]);
            }

            $anterior = (float) $actual->stock;
            $actual->fill($this->campos($request, $data));

            // Solo se cambia la existencia si la persona la editó; así no se
            // pisan las rebajas de ventas hechas mientras tenía el formulario abierto.
            $original = $request->input('stock_original');
            if (! is_numeric($original) || abs((float) $data['stock'] - (float) $original) >= 0.001) {
                $actual->stock = (float) $data['stock'];
            }

            $actual->save();
            $this->registrarAjuste($request, $actual, $anterior, 'Ajuste manual');
        });

        return $this->volver('Ingrediente guardado.');
    }

    public function toggle(Ingredient $ingredient): RedirectResponse
    {
        $ingredient->update(['is_active' => ! $ingredient->is_active]);

        return $this->volver($ingredient->is_active ? 'Ingrediente activado.' : 'Ingrediente desactivado.');
    }

    public function destroy(Ingredient $ingredient): RedirectResponse
    {
        if ($ingredient->recipeItems()->whereHas('variant')->exists()) {
            return redirect()
                ->route('ingredients.index')
                ->with('error', 'Este ingrediente está en una receta. Quítalo de la receta primero.');
        }

        $ingredient->delete();

        return $this->volver('Ingrediente eliminado.');
    }

    // ------------------------------------------------------------------

    private function validar(Request $request, ?Ingredient $ingredient = null): array
    {
        // Permite escribir decimales con coma.
        foreach (['stock', 'min_stock', 'cost_ref'] as $campo) {
            if (is_string($request->input($campo))) {
                $request->merge([$campo => str_replace(',', '.', trim($request->input($campo)))]);
            }
        }

        $unico = Rule::unique('ingredients', 'name');
        $unico = $ingredient ? $unico->ignore($ingredient->id) : $unico->withoutTrashed();

        return $request->validate([
            'name'      => ['required', 'string', 'max:120', $unico],
            'unit'      => ['required', Rule::in(['g', 'ml', 'und'])],
            'stock'     => ['required', 'numeric', 'between:-99999999,99999999'],
            'min_stock' => ['required', 'numeric', 'between:0,99999999'],
            'cost_ref'  => ['required', 'numeric', 'between:0,9999999'],
        ], [
            'name.required'      => 'Escribe el nombre del ingrediente.',
            'name.max'           => 'El nombre no puede pasar de 120 letras.',
            'name.unique'        => 'Ese nombre ya se usa o se usó en otro ingrediente.',
            'unit.required'      => 'Elige la unidad.',
            'unit.in'            => 'La unidad elegida no es válida.',
            'stock.required'     => 'Escribe cuánto hay (puede ser 0).',
            'stock.numeric'      => 'La cantidad debe ser un número.',
            'stock.between'      => 'La cantidad no es válida.',
            'min_stock.required' => 'Escribe el mínimo (puede ser 0).',
            'min_stock.numeric'  => 'El mínimo debe ser un número.',
            'min_stock.between'  => 'El mínimo no es válido.',
            'cost_ref.required'  => 'Escribe el costo (puede ser 0).',
            'cost_ref.numeric'   => 'El costo debe ser un número.',
            'cost_ref.between'   => 'El costo no es válido.',
        ]);
    }

    private function campos(Request $request, array $data): array
    {
        // El costo llega por kilo, litro o unidad; se guarda por g, ml o und.
        $divisor = $data['unit'] === 'und' ? 1 : 1000;

        return [
            'name'      => trim($data['name']),
            'unit'      => $data['unit'],
            'min_stock' => (float) $data['min_stock'],
            'cost'      => round((float) $data['cost_ref'] / $divisor, 4),
            'is_active' => $request->boolean('is_active'),
        ];
    }

    private function registrarAjuste(Request $request, Ingredient $ingrediente, float $anterior, string $nota): void
    {
        $diferencia = round((float) $ingrediente->stock - $anterior, 3);

        if ($diferencia == 0.0) {
            return;
        }

        $ingrediente->movements()->create([
            'type'        => 'adjustment',
            'quantity'    => $diferencia,
            'stock_after' => $ingrediente->stock,
            'unit_cost'   => $ingrediente->cost,
            'user_id'     => $request->user()->id,
            'notes'       => $nota,
        ]);
    }

    private function volver(string $mensaje): RedirectResponse
    {
        return redirect()->route('ingredients.index')->with('ok', $mensaje);
    }
}