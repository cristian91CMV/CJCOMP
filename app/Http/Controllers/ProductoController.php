<?php

namespace App\Http\Controllers;

use App\Models\Producto;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;


class ProductoController extends Controller
{
    /**
     * Listado de productos (público o admin según el rol)
     */
    public function index()
    {
        if (auth()->check() && auth()->user()->hasRole('admin')) {
            return view('admin.productos.index');
        }

        $productos = [];

        try {
            $productos = Producto::with('imagenes')->get();
        } catch (\Exception $e) {
            // Tabla no existe aún, se ignora
        }

        return view('publico.productos.catalogo', compact('productos'));
    }

    /**
     * Mostrar el catálogo público al administrador.
     */
    public function catalogo()
    {
        $productos = Producto::with('imagenes')->get();

        return view('publico.productos.catalogo', compact('productos'));
    }

    /**
     * Mostrar formulario de creación
     */
    public function create()
    {
        return view('admin.productos.create');
    }

    /**
     * Guardar nuevo producto
     */
    public function store(Request $request)
    {
        $request->validate([
            'sku'             => 'required|string|unique:productos,sku',
            'nombre'          => 'required|string|max:255',
            'modelo'          => 'required|string|max:255',
            'marca'           => 'nullable|string|max:255',
            'descripcion'     => 'nullable|string|max:1000',
            'precio'          => 'required|numeric|min:0',
            'stock_fisico'    => 'required|integer|min:0',
            'stock_seguridad' => 'nullable|integer|min:0',
            'punto_reorden'   => 'nullable|integer|min:0',
            'categoria_abc'   => 'nullable|string|max:1|in:A,B,C,a,b,c',
            'imagenes'        => 'nullable|array|max:10',
            'imagenes.*'      => 'required|image|mimes:jpg,jpeg,png|max:2048',
        ]);

        $producto = new Producto();
        $producto->sku = $request->sku;
        $producto->nombre = $request->nombre;
        $producto->modelo = $request->modelo;
        $producto->marca = $request->marca;
        $producto->descripcion = $request->descripcion;
        $producto->precio = $request->precio;
        $producto->stock_fisico = $request->stock_fisico;
        $producto->stock_seguridad = $request->stock_seguridad ?? 0;
        $producto->punto_reorden = $request->punto_reorden ?? 0;
        $producto->categoria_abc = ($request->categoria_abc ? strtoupper($request->categoria_abc) : null);

        $this->guardarProducto($request, $producto);

        return redirect()->route('admin.productos.index')->with('success', 'Producto creado correctamente.');
    }

    /**
     * Mostrar detalle de un producto
     */
    public function show(Producto $producto)
    {
        if (auth()->check() && auth()->user()->hasRole('admin')) {
            return view('admin.productos.show', compact('producto'));
        }

        return view('publico.productos.show', compact('producto'));
    }

    /**
     * Mostrar formulario de edición
     */
    public function edit(Producto $producto)
    {
        return view('admin.productos.edit', compact('producto'));
    }

    /**
     * Actualizar producto existente
     */
    public function update(Request $request, Producto $producto)
    {
        $request->validate([
            'sku'             => 'required|string|unique:productos,sku,' . $producto->id,
            'nombre'          => 'required|string|max:255',
            'modelo'          => 'required|string|max:255',
            'marca'           => 'nullable|string|max:255',
            'descripcion'     => 'nullable|string|max:1000',
            'precio'          => 'required|numeric|min:0',
            'stock_fisico'    => 'required|integer|min:0',
            'stock_seguridad' => 'nullable|integer|min:0',
            'punto_reorden'   => 'nullable|integer|min:0',
            'categoria_abc'   => 'nullable|string|max:1|in:A,B,C,a,b,c',
            'imagenes'        => 'nullable|array|max:10',
            'imagenes.*'      => 'required|image|mimes:jpg,jpeg,png|max:2048',
        ]);

        $producto->sku = $request->sku;
        $producto->nombre = $request->nombre;
        $producto->modelo = $request->modelo;
        $producto->marca = $request->marca;
        $producto->descripcion = $request->descripcion;
        $producto->precio = $request->precio;
        $producto->stock_fisico = $request->stock_fisico;
        $producto->stock_seguridad = $request->stock_seguridad ?? 0;
        $producto->punto_reorden = $request->punto_reorden ?? 0;
        $producto->categoria_abc = ($request->categoria_abc ? strtoupper($request->categoria_abc) : null);

        $this->guardarProducto($request, $producto);

        return redirect()->route('admin.productos.index')->with('success', 'Producto actualizado correctamente.');
    }

    /**
     * Reservar producto por WhatsApp
     */
    public function reservar(Request $request, Producto $producto, \App\Services\InventoryService $inventoryService)
    {
        if (!auth()->check()) {
            return redirect()->route('login')->with('error', 'Debes iniciar sesión para reservar.');
        }

        try {
            $reserva = $inventoryService->reserveProduct($producto->id, auth()->id());

            $mensaje = "Hola, soy " . auth()->user()->name . ", quiero reservar el producto: " . $producto->nombre . " (Modelo: " . $producto->modelo . ") por el precio de " . number_format($producto->precio, 2) . " Bs. Mi ID de cliente es #" . auth()->id() . ".";
            $urlWhatsApp = "https://wa.me/59177721275?text=" . urlencode($mensaje);

            return response()->json([
                'success' => true,
                'redirect_url' => $urlWhatsApp
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 400);
        }
    }

    /**
     * Eliminar producto
     */
    public function destroy(Producto $producto)

    {
        if ($producto->detallesCompra()->exists() || $producto->detallesVenta()->exists()) {
            return back()->withErrors(['error' => 'El producto tiene compras o ventas registradas y no se puede eliminar.']);
        }
        $rutas = $producto->imagenes()->pluck('ruta')->all();
        $producto->delete();
        Storage::disk('public')->delete($rutas);

        return redirect()->route('admin.productos.index')->with('success', 'Producto eliminado correctamente.');
    }
    /** Guardar los datos y añadir imágenes; eliminar archivos nuevos si falla la operación. */
    private function guardarProducto(Request $request, Producto $producto): void
    {
        $rutas = [];
        try {
            DB::transaction(function () use ($request, $producto, &$rutas) {
                $producto->save();
                $orden = ($producto->imagenes()->max('orden') ?? -1) + 1;
                foreach ($request->file('imagenes', []) as $file) {
                    $ruta = $file->store('productos', 'public');
                    if ($ruta === false) {
                        throw new \RuntimeException('No se pudo guardar la imagen.');
                    }
                    $rutas[] = $ruta;
                    $producto->imagenes()->create(['ruta' => $ruta, 'orden' => $orden++]);
                }
            });
        } catch (\Throwable $exception) {
            Storage::disk('public')->delete($rutas);
            throw $exception;
        }
    }
}
