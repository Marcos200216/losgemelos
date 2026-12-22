<?php

namespace App\Http\Controllers;

use App\Models\ProductVariant;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class RecipeController extends Controller
{
    public function update(Request $request, ProductVariant $variant): RedirectResponse
    {
        // Permite escribir decimales con coma.
        $items = $request->input('items', []);

        if (is_array($items)) {
            foreach ($items as $i => $item) {
                if (isset($item['quantity']) && is_string($item['quantity'])) {
                    $items[$i]['quantity'] = str_replace(',', '.', trim($item['quantity']));
                }
            }
            $request->merge(['items' => $items]);
        }

        $data = $request->validate([
            'items'                 => ['nullable', 'array', 'max:30'],
            'items.*.ingredient_id' => [
                'required', 'integer', 'distinct',
                Rule::exists('ingredients', 'id')->whereNull('deleted_at'),
            ],
            'items.*.quantity'      => ['required', 'numeric', 'min:0.001', 'max:999999'],
        ], [
            'items.max'                       => 'Una receta no puede tener más de 30 ingredientes.',
            'items.*.ingredient_id.required'  => 'Elige el ingrediente en cada línea.',
            'items.*.ingredient_id.distinct'  => 'Hay un ingrediente repetido en la receta.',
            'items.*.ingredient_id.exists'    => 'Uno de los ingredientes ya no existe.',
            'items.*.quantity.required'       => 'Escribe la cantidad de cada ingrediente.',
            'items.*.quantity.numeric'        => 'La cantidad debe ser un número.',
            'items.*.quantity.min'            => 'La cantidad debe ser mayor a 0.',
            'items.*.quantity.max'            => 'La cantidad es demasiado grande.',
        ]);

        DB::transaction(function () use ($variant, $data) {
            $variant->recipeItems()->delete();

            foreach ($data['items'] ?? [] as $item) {
                $variant->recipeItems()->create([
                    'ingredient_id' => $item['ingredient_id'],
                    'quantity'      => (float) $item['quantity'],
                ]);
            }
        });

        return redirect()
            ->route('ingredients.index', ['tab' => 'recetas'])
            ->with('ok', 'Receta guardada.');
    }
}