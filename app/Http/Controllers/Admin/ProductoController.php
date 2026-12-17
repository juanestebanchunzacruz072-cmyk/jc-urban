<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Categoria;
use App\Models\ImagenProducto;
use App\Models\Marca;
use App\Models\Producto;
use App\Models\Subcategoria;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class ProductoController extends Controller
{
    /** Lista todos los productos (HU-19). */
    public function index(Request $request): View
    {
        $productosQuery = Producto::with(['marca', 'categoria', 'subcategoria', 'imagenes'])
            ->orderBy('id', 'desc');

        // Búsqueda por nombre o referencia/SKU
        if ($request->filled('buscar')) {
            $term = '%'.$request->buscar.'%';
            $productosQuery->where(function ($q) use ($term) {
                $q->where('nombre', 'LIKE', $term)
                    ->orWhere('sku', 'LIKE', $term);
            });
        }

        // Filtro por categoría
        if ($request->filled('categoria')) {
            $productosQuery->where('id_categoria', $request->categoria);
        }

        // Filtro por subcategoría
        if ($request->filled('subcategoria')) {
            $productosQuery->where('id_subcategoria', $request->subcategoria);
        }

        // Filtro por marca
        if ($request->filled('marca')) {
            $productosQuery->where('id_marca', $request->marca);
        }

        $productos = $productosQuery->paginate(20)->withQueryString();
        $categorias = Categoria::where('activo', true)->orderBy('nombre')->get();
        $subcategorias = Subcategoria::where('activo', true)->orderBy('nombre')->get();
        $marcas = Marca::where('activo', true)->orderBy('nombre')->get();

        return view('admin.productos.index', compact('productos', 'categorias', 'subcategorias', 'marcas'));
    }

    /** Formulario para crear un producto (HU-19). */
    public function crear(): View
    {
        $marcas = Marca::with('subcategorias')->where('activo', true)->orderBy('nombre')->get();
        $categorias = Categoria::where('activo', true)->orderBy('nombre')->get();
        $subcategorias = Subcategoria::where('activo', true)->orderBy('nombre')->get();

        return view('admin.productos.crear', compact('marcas', 'categorias', 'subcategorias'));
    }

    /** Guarda un nuevo producto (HU-19). */
    public function guardar(Request $request): RedirectResponse
    {
        $request->validate([
            'nombre' => 'required|string|max:200',
            'sku' => 'nullable|string|max:50',
            'genero' => 'nullable|string|max:50',
            'descripcion' => 'nullable|string',
            'precio' => 'required|numeric|min:0',
            'stock' => 'required|integer|min:0',
            'id_marca' => 'nullable|exists:marcas,id',
            'id_categoria' => 'required|exists:categorias,id',
            'id_subcategoria' => 'nullable|exists:subcategorias,id',
            'imagenes.*' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120',
            'imagen_principal' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120',
        ]);

        $producto = Producto::create($request->only([
            'nombre', 'sku', 'genero', 'descripcion', 'precio', 'stock',
            'id_marca', 'id_categoria', 'id_subcategoria',
        ]));

        // Procesar imagen principal individual si se subió
        if ($request->hasFile('imagen_principal')) {
            $ruta = $request->file('imagen_principal')->store('productos', 'public');
            ImagenProducto::create([
                'id_producto' => $producto->id,
                'url_imagen' => $ruta,
                'principal' => true,
            ]);
        }

        // Procesar imágenes múltiples subidas
        if ($request->hasFile('imagenes')) {
            $esPrimera = ! $request->hasFile('imagen_principal');
            foreach ($request->file('imagenes') as $imagen) {
                $rutaImagen = $imagen->store('productos', 'public');
                ImagenProducto::create([
                    'id_producto' => $producto->id,
                    'url_imagen' => $rutaImagen,
                    'principal' => $esPrimera,
                ]);
                $esPrimera = false;
            }
        }

        return redirect()->route('admin.productos.index')
            ->with('success', "Producto '{$producto->nombre}' creado exitosamente.");
    }

    /** Formulario para editar un producto (HU-19). */
    public function editar(int $id): View
    {
        $producto = Producto::with('imagenes')->findOrFail($id);
        $marcas = Marca::with('subcategorias')->where('activo', true)->orderBy('nombre')->get();
        $categorias = Categoria::where('activo', true)->orderBy('nombre')->get();
        $subcategorias = Subcategoria::where('activo', true)->orderBy('nombre')->get();

        return view('admin.productos.editar', compact('producto', 'marcas', 'categorias', 'subcategorias'));
    }

    /** Actualiza un producto existente (HU-19). */
    public function actualizar(Request $request, int $id): RedirectResponse
    {
        $producto = Producto::findOrFail($id);

        $request->validate([
            'nombre' => 'required|string|max:200',
            'sku' => 'nullable|string|max:50',
            'genero' => 'nullable|string|max:50',
            'descripcion' => 'nullable|string',
            'precio' => 'required|numeric|min:0',
            'stock' => 'required|integer|min:0',
            'id_marca' => 'nullable|exists:marcas,id',
            'id_categoria' => 'required|exists:categorias,id',
            'id_subcategoria' => 'nullable|exists:subcategorias,id',
            'imagenes.*' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120',
            'imagen_principal' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120',
        ]);

        $producto->update($request->only([
            'nombre', 'sku', 'genero', 'descripcion', 'precio', 'stock',
            'id_marca', 'id_categoria', 'id_subcategoria',
        ]));

        if ($request->hasFile('imagen_principal')) {
            $ruta = $request->file('imagen_principal')->store('productos', 'public');
            ImagenProducto::where('id_producto', $producto->id)->update(['principal' => false]);
            ImagenProducto::create([
                'id_producto' => $producto->id,
                'url_imagen' => $ruta,
                'principal' => true,
            ]);
        }

        // Procesar nuevas imágenes
        if ($request->hasFile('imagenes')) {
            $tienePrincipal = $producto->imagenes()->where('principal', true)->exists() || $request->hasFile('imagen_principal');
            $esPrimera = ! $tienePrincipal;
            foreach ($request->file('imagenes') as $imagen) {
                $rutaImagen = $imagen->store('productos', 'public');
                ImagenProducto::create([
                    'id_producto' => $producto->id,
                    'url_imagen' => $rutaImagen,
                    'principal' => $esPrimera,
                ]);
                $esPrimera = false;
            }
        }

        return redirect()->route('admin.productos.index')
            ->with('success', "Producto '{$producto->nombre}' actualizado exitosamente.");
    }

    /** Activa o desactiva un producto (soft delete lógico) (HU-19). */
    public function toggleActivo(int $id): RedirectResponse
    {
        $producto = Producto::findOrFail($id);
        $producto->update(['activo' => ! $producto->activo]);

        $estado = $producto->activo ? 'activado' : 'desactivado';

        return back()->with('success', "Producto '{$producto->nombre}' {$estado} correctamente.");
    }

    /** Elimina un producto permanentemente (HU-19). */
    public function eliminar(int $id): RedirectResponse
    {
        $producto = Producto::findOrFail($id);
        $nombre = $producto->nombre;

        // Eliminar imágenes del storage
        foreach ($producto->imagenes as $imagen) {
            $ruta = $imagen->getRawOriginal('url_imagen') ?? $imagen->url_imagen;
            if (! str_starts_with($ruta, 'http://') && ! str_starts_with($ruta, 'https://')) {
                Storage::disk('public')->delete($ruta);
            }
        }

        $producto->delete();

        return redirect()->route('admin.productos.index')
            ->with('success', "Producto '{$nombre}' eliminado permanentemente.");
    }

    /** Elimina una imagen individual del producto (HU-19). */
    public function eliminarImagen(int $idImagen): RedirectResponse
    {
        $imagen = ImagenProducto::findOrFail($idImagen);
        $ruta = $imagen->getRawOriginal('url_imagen') ?? $imagen->url_imagen;
        if (! str_starts_with($ruta, 'http://') && ! str_starts_with($ruta, 'https://')) {
            Storage::disk('public')->delete($ruta);
        }
        $idProducto = $imagen->id_producto;
        $eraPrincipal = $imagen->principal;
        $imagen->delete();

        // Si se eliminó la principal, asignar la siguiente disponible como principal
        if ($eraPrincipal) {
            $siguiente = ImagenProducto::where('id_producto', $idProducto)->first();
            if ($siguiente) {
                $siguiente->update(['principal' => true]);
            }
        }

        return redirect()->route('admin.productos.editar', $idProducto)
            ->with('success', 'Imagen eliminada correctamente.');
    }

    /** Marca una imagen como principal (portada) del producto (HU-19). */
    public function marcarPrincipal(int $idImagen): RedirectResponse
    {
        $imagen = ImagenProducto::findOrFail($idImagen);
        ImagenProducto::where('id_producto', $imagen->id_producto)->update(['principal' => false]);
        $imagen->update(['principal' => true]);

        return redirect()->route('admin.productos.editar', $imagen->id_producto)
            ->with('success', 'Imagen asignada como portada principal.');
    }
}
