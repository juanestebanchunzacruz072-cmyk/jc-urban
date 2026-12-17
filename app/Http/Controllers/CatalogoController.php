<?php

namespace App\Http\Controllers;

use App\Models\Categoria;
use App\Models\Marca;
use App\Models\Producto;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CatalogoController extends Controller
{
    /** Página principal del catálogo con las categorías y marcas oficiales (HU-06). */
    public function index(): View
    {
        $categorias = Categoria::with([
            'subcategorias' => fn ($q) => $q->where('activo', true),
            'marcas' => fn ($q) => $q->where('activo', true)->orderBy('nombre'),
        ])->where('activo', true)->get();

        return view('catalogo.index', compact('categorias'));
    }

    /** Lista productos por categoría con filtros de subcategoría y marca (HU-07). */
    public function categoria(Request $request, int $id): View
    {
        $categoria = Categoria::with('subcategorias')->findOrFail($id);
        $subcategorias = $categoria->subcategorias()->where('activo', true)->get();

        // Marcas pertenecientes o con productos en esta categoría específica
        $marcasQuery = Marca::where('activo', true)
            ->where(function ($q) use ($id) {
                $q->where('id_categoria', $id)
                    ->orWhereHas('productos', fn ($p) => $p->where('id_categoria', $id)->where('activo', true));
            });

        // Si se seleccionó una subcategoría específica (ej: Carrieles, Gorras o Billeteras):
        // Mostrar SOLO marcas que apliquen a esa subcategoría
        if ($request->filled('subcategoria')) {
            $subId = $request->subcategoria;
            $marcasQuery->where(function ($q) use ($subId) {
                $q->whereHas('subcategorias', fn ($s) => $s->where('subcategorias.id', $subId))
                    ->orWhereHas('productos', fn ($p) => $p->where('id_subcategoria', $subId)->where('activo', true));
            });
        }

        $marcas = $marcasQuery->orderBy('nombre')->get();

        $productosQuery = Producto::with(['imagenes', 'marca', 'subcategoria'])
            ->where('id_categoria', $id)
            ->where('activo', true);

        // Filtro por subcategoría si se proporciona
        if ($request->filled('subcategoria')) {
            $productosQuery->where('id_subcategoria', $request->subcategoria);
        }

        // Filtro por marca si se proporciona
        if ($request->filled('marca')) {
            $productosQuery->where('id_marca', $request->marca);
        }

        // Búsqueda por palabra clave dentro de la categoría
        if ($request->filled('q')) {
            $busqueda = trim($request->q);
            $productosQuery->where(function ($query) use ($busqueda) {
                $query->where('nombre', 'LIKE', "%{$busqueda}%")
                    ->orWhere('descripcion', 'LIKE', "%{$busqueda}%")
                    ->orWhereHas('marca', fn ($m) => $m->where('nombre', 'LIKE', "%{$busqueda}%"));
            });
        }

        $productos = $productosQuery->orderBy('nombre')->get();

        // Productos sugeridos para "También te puede gustar" (HU-09)
        $productosRelacionados = Producto::with(['imagenes', 'marca'])
            ->where('id_categoria', $id)
            ->where('activo', true)
            ->where('stock', '>', 0)
            ->inRandomOrder()
            ->limit(6)
            ->get();

        return view('catalogo.productos', compact('categoria', 'subcategorias', 'marcas', 'productos', 'productosRelacionados'));
    }

    /** Búsqueda global por texto, marca y categoría en todo el catálogo. */
    public function buscar(Request $request): View
    {
        $termino = trim($request->input('q', ''));
        $idMarca = $request->input('marca');
        $idCategoria = $request->input('categoria');

        $query = Producto::with(['imagenes', 'marca', 'categoria', 'subcategoria'])
            ->where('activo', true);

        if ($idMarca) {
            $query->where('id_marca', $idMarca);
        }

        if ($idCategoria) {
            $query->where('id_categoria', $idCategoria);
        }

        if ($termino !== '') {
            $query->where(function ($q) use ($termino) {
                $q->where('nombre', 'LIKE', "%{$termino}%")
                    ->orWhere('descripcion', 'LIKE', "%{$termino}%")
                    ->orWhereHas('marca', fn ($m) => $m->where('nombre', 'LIKE', "%{$termino}%"))
                    ->orWhereHas('categoria', fn ($c) => $c->where('nombre', 'LIKE', "%{$termino}%"));
            });
        }

        $productos = $query->orderBy('nombre')->get();
        $marcaSeleccionada = $idMarca ? Marca::with('categoria')->find($idMarca) : null;
        $categoriaSeleccionada = $idCategoria ? Categoria::with('subcategorias')->find($idCategoria) : null;

        // Categorías con sus respectivas marcas organizadas
        $categoriasConMarcas = Categoria::with([
            'subcategorias' => fn ($q) => $q->where('activo', true),
            'marcas' => fn ($q) => $q->where('activo', true)->orderBy('nombre'),
        ])->where('activo', true)->get();

        return view('catalogo.buscar', compact(
            'productos',
            'termino',
            'idMarca',
            'idCategoria',
            'marcaSeleccionada',
            'categoriaSeleccionada',
            'categoriasConMarcas'
        ));
    }

    /** Ficha técnica de un producto (HU-08). */
    public function detalle(int $id): View
    {
        $producto = Producto::with(['imagenes', 'marca', 'categoria', 'subcategoria'])
            ->findOrFail($id);

        // Productos relacionados para "También te puede gustar" (HU-09)
        $productosRelacionados = Producto::with(['imagenes', 'marca'])
            ->where('id_categoria', $producto->id_categoria)
            ->where('id', '!=', $producto->id)
            ->where('activo', true)
            ->where('stock', '>', 0)
            ->inRandomOrder()
            ->limit(4)
            ->get();

        return view('catalogo.detalle', compact('producto', 'productosRelacionados'));
    }
}
