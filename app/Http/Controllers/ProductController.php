<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ProductController extends Controller
{
    /** Iconos de módulos: no se ofrecen para productos ni categorías. */
    private const ICONOS_DE_MODULOS = [
        'vender', 'caja', 'ventas', 'devoluciones',
        'clientes', 'cuentas-por-cobrar', 'cuentas-por-pagar', 'gastos',
        'productos', 'ingredientes', 'compras', 'inventario',
        'reportes', 'planillas', 'ajustes', 'usuarios',
        'inicio', 'generico',
    ];

    public function index(): View
    {
        $categorias = Category::withCount('products')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        $productos = Product::with([
                'category',
                'variants' => fn ($q) => $q->orderBy('sort_order')->orderBy('id'),
            ])
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        return view('productos.index', [
            'categorias' => $categorias,
            'productos'  => $productos,
            'iconos'     => $this->iconosDisponibles(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate($this->reglas(), $this->mensajes());

        $product = new Product();
        $product->sort_order = ((int) Product::where('category_id', $data['category_id'])->max('sort_order')) + 1;

        $this->guardar($product, $data, $request->boolean('is_active'));

        return $this->volver('Producto creado.');
    }

    public function update(Request $request, Product $product): RedirectResponse
    {
        $data = $request->validate($this->reglas(), $this->mensajes());

        $this->guardar($product, $data, $request->boolean('is_active'));

        return $this->volver('Producto guardado.');
    }

    public function toggle(Product $product): RedirectResponse
    {
        $product->update(['is_active' => ! $product->is_active]);

        return $this->volver(
            $product->is_active ? 'Producto activado.' : 'Producto desactivado.'
        );
    }

    public function destroy(Product $product): RedirectResponse
    {
        DB::transaction(function () use ($product) {
            $product->variants()->delete();
            $product->delete();
        });

        return $this->volver('Producto eliminado.');
    }

    // ------------------------------------------------------------------

    private function reglas(): array
    {
        return [
            'category_id'      => ['required', 'integer', 'exists:categories,id'],
            'name'             => ['required', 'string', 'max:120'],
            'icon'             => ['nullable', 'string', 'max:60', 'regex:/^[a-z0-9-]+$/'],
            'is_active'        => ['nullable', 'boolean'],
            'variants'         => ['required', 'array', 'min:1', 'max:20'],
            'variants.*.id'    => ['nullable', 'integer'],
            'variants.*.name'  => ['required', 'string', 'max:120'],
            'variants.*.price' => ['required', 'integer', 'min:1', 'max:9999999'],
        ];
    }

    private function mensajes(): array
    {
        return [
            'category_id.required' => 'Elige una categoría.',
            'category_id.exists'   => 'La categoría elegida no existe.',
            'name.required'        => 'Escribe el nombre del producto.',
            'name.max'             => 'El nombre no puede pasar de 120 letras.',
            'icon.regex'           => 'El icono elegido no es válido.',
            'icon.max'             => 'El icono elegido no es válido.',
            'variants.required'    => 'Agrega al menos una variante con su precio.',
            'variants.min'         => 'Agrega al menos una variante con su precio.',
            'variants.max'         => 'Un producto no puede tener más de 20 variantes.',
            'variants.*.name.required'  => 'Cada variante necesita un nombre.',
            'variants.*.name.max'       => 'El nombre de una variante no puede pasar de 120 letras.',
            'variants.*.price.required' => 'Cada variante necesita un precio.',
            'variants.*.price.integer'  => 'El precio debe ser un número entero en colones.',
            'variants.*.price.min'      => 'El precio debe ser mayor a ₡0.',
            'variants.*.price.max'      => 'El precio es demasiado alto.',
        ];
    }

    private function volver(string $mensaje): RedirectResponse
    {
        return redirect()
            ->route('products.index', ['tab' => 'productos'])
            ->with('ok', $mensaje);
    }

    /** Guarda el producto y sincroniza sus variantes en una sola transacción. */
    private function guardar(Product $product, array $data, bool $activo): void
    {
        DB::transaction(function () use ($product, $data, $activo) {
            $product->fill([
                'category_id' => $data['category_id'],
                'name'        => trim($data['name']),
                'icon'        => $data['icon'] ?? null,
                'is_active'   => $activo,
            ])->save();

            $conservar = [];

            foreach (array_values($data['variants']) as $pos => $v) {
                $variante = null;

                if (! empty($v['id'])) {
                    $variante = $product->variants()->whereKey($v['id'])->first();
                }

                $campos = [
                    'name'       => trim($v['name']),
                    'price'      => (int) $v['price'],
                    'sort_order' => $pos + 1,
                    'is_active'  => true,
                ];

                if ($variante) {
                    $variante->update($campos);
                } else {
                    $variante = $product->variants()->create($campos);
                }

                $conservar[] = $variante->id;
            }

            // Las variantes quitadas del formulario se borran de forma suave
            // (así las ventas viejas siguen mostrando su nombre).
            $product->variants()->whereNotIn('id', $conservar)->delete();
        });
    }

    /** Nombres de los PNG de public/images/icons que sirven para productos. */
    private function iconosDisponibles(): array
    {
        $carpeta = public_path('images/icons');

        if (! is_dir($carpeta)) {
            return [];
        }

        $nombres = [];

        foreach (glob($carpeta . DIRECTORY_SEPARATOR . '*.png') ?: [] as $ruta) {
            $nombre = pathinfo($ruta, PATHINFO_FILENAME);

            if (preg_match('/^[a-z0-9-]+$/', $nombre)
                && ! in_array($nombre, self::ICONOS_DE_MODULOS, true)) {
                $nombres[] = $nombre;
            }
        }

        sort($nombres);

        return $nombres;
    }
}