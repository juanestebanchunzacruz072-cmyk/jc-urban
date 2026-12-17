@extends('layouts.app')

@section('title', ($marcaSeleccionada ? $marcaSeleccionada->nombre . ' - ' : ($termino ? 'Búsqueda: ' . $termino . ' - ' : 'Explorar Catálogo - ')) . 'JC URBAN')
@section('meta_description', 'Encuentra las mejores marcas de alta relojería, perfumería y accesorios de lujo en JC URBAN.')

@section('content')
<div class="container py-5">
    <!-- Breadcrumb & Header -->
    <div class="mb-4">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="{{ route('catalogo.index') }}" class="text-warning text-decoration-none fw-semibold">Inicio</a></li>
                <li class="breadcrumb-item active text-dark fw-bold" aria-current="page">
                    @if($marcaSeleccionada)
                        Marca: {{ $marcaSeleccionada->nombre }}
                    @elseif($termino)
                        Resultados para "{{ $termino }}"
                    @else
                        Búsqueda y Marcas
                    @endif
                </li>
            </ol>
        </nav>
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-end gap-3 pb-3 border-bottom border-light-subtle">
            <div>
                <span class="badge badge-jc-gold text-uppercase mb-2">
                    @if($marcaSeleccionada)
                        <i class="bi bi-patch-check-fill me-1"></i>Marca Oficial
                    @else
                        <i class="bi bi-search me-1"></i>Búsqueda en Catálogo
                    @endif
                </span>
                <h1 class="fw-bold text-dark mb-1">
                    @if($marcaSeleccionada)
                        Colección {{ $marcaSeleccionada->nombre }}
                    @elseif($termino)
                        Resultados para: <span class="text-warning">"{{ $termino }}"</span>
                    @else
                        Todos los Productos y Marcas
                    @endif
                </h1>
                <p class="text-muted mb-0">
                    @if($marcaSeleccionada && $marcaSeleccionada->descripcion)
                        {{ $marcaSeleccionada->descripcion }}
                    @else
                        Explora relojes suizos, perfumería nicho y accesorios exclusivos filtrando por tu marca favorita.
                    @endif
                </p>
            </div>
            <div class="text-muted small">
                Mostrando <strong class="text-dark">{{ $productos->count() }}</strong> artículos encontrados
            </div>
        </div>
    </div>

    <!-- Barra de Filtros por Marca y Categoría -->
    <div class="card border-light-subtle shadow-sm p-3 mb-4 rounded-3 bg-white">
        <!-- Búsqueda rápida por texto -->
        <form action="{{ route('catalogo.buscar') }}" method="GET" class="row g-2 align-items-center mb-3 pb-3 border-bottom border-light-subtle">
            <input type="hidden" name="marca" value="{{ $idMarca }}">
            <input type="hidden" name="categoria" value="{{ $idCategoria }}">
            <div class="col-md-8 col-lg-6">
                <div class="input-group">
                    <span class="input-group-text bg-light text-muted border-light-subtle"><i class="bi bi-search"></i></span>
                    <input type="text"
                           name="q"
                           value="{{ $termino }}"
                           class="form-control"
                           placeholder="Buscar por nombre, modelo o palabra clave...">
                    <button class="btn btn-warning fw-bold px-3" type="submit">Buscar</button>
                </div>
            </div>
            @if($termino || $idMarca || $idCategoria)
                <div class="col-auto">
                    <a href="{{ route('catalogo.buscar') }}" class="btn btn-outline-danger btn-sm">
                        <i class="bi bi-x-circle me-1"></i>Quitar todos los filtros
                    </a>
                </div>
            @endif
        </form>

        <!-- Filtro de Categorías -->
        <div class="d-flex flex-wrap gap-2 align-items-center mb-3 pb-3 border-bottom border-light-subtle">
            <span class="text-secondary small fw-bold me-2"><i class="bi bi-grid me-1"></i>Categoría:</span>
            <a href="{{ route('catalogo.buscar', ['marca' => $idMarca, 'q' => $termino]) }}"
               class="pill-filter {{ !$idCategoria ? 'active' : '' }}">
                Todas las categorías
            </a>
            @foreach($categoriasConMarcas as $cat)
                <a href="{{ route('catalogo.buscar', ['categoria' => $cat->id, 'q' => $termino]) }}"
                   class="pill-filter {{ $idCategoria == $cat->id ? 'active' : '' }}">
                    @if($cat->id == 1) ⌚ @elseif($cat->id == 2) 🧴 @else 🎒 @endif
                    {{ $cat->nombre }}
                </a>
            @endforeach
        </div>

        <!-- Filtro de Marcas Organizadas por Categoría -->
        <div class="mb-1">
            <div class="d-flex align-items-center justify-content-between mb-2">
                <span class="text-secondary small fw-bold"><i class="bi bi-tag-fill me-1 text-warning"></i>Marcas Oficiales:</span>
                @if($idMarca)
                    <a href="{{ route('catalogo.buscar', ['categoria' => $idCategoria, 'q' => $termino]) }}" class="small text-danger text-decoration-none">
                        <i class="bi bi-x me-1"></i>Ver todas las marcas
                    </a>
                @endif
            </div>

            @foreach($categoriasConMarcas as $catGroup)
                {{-- Si hay categoría seleccionada, solo mostrar el grupo correspondiente --}}
                @if(!$idCategoria || $idCategoria == $catGroup->id)
                    @if($catGroup->marcas->isNotEmpty())
                        <div class="d-flex flex-wrap gap-2 align-items-center {{ !$loop->last ? 'mb-2 pb-2' : '' }}">
                            <span class="badge bg-light text-dark border small py-1 px-2" style="font-size: 0.72rem;">
                                @if($catGroup->id == 1) ⌚ Relojes
                                @elseif($catGroup->id == 2) 🧴 Perfumes
                                @else 🎒 Accesorios
                                @endif
                            </span>
                            @foreach($catGroup->marcas as $m)
                                <a href="{{ route('catalogo.buscar', ['marca' => $m->id, 'categoria' => $catGroup->id, 'q' => $termino]) }}"
                                   class="pill-filter {{ $idMarca == $m->id ? 'active' : '' }}"
                                   style="font-size: 0.8rem; padding: 0.25rem 0.75rem;">
                                    {{ $m->nombre }}
                                </a>
                            @endforeach
                        </div>
                    @endif
                @endif
            @endforeach
        </div>
    </div>

    <!-- Grid de Productos -->
    @if($productos->isEmpty())
        <div class="text-center py-5 white-box-card my-4">
            <i class="bi bi-search display-3 text-muted"></i>
            <h5 class="text-dark mt-3">No encontramos artículos para esta búsqueda o marca</h5>
            <p class="text-muted small">Prueba quitando filtros, revisando la ortografía o seleccionando otra marca.</p>
            <div class="d-flex justify-content-center gap-2 mt-3">
                <a href="{{ route('catalogo.buscar') }}" class="btn-jc-gold btn-sm">
                    Ver todas las marcas
                </a>
                <a href="{{ route('catalogo.index') }}" class="btn-jc-outline btn-sm">
                    Ir al inicio
                </a>
            </div>
        </div>
    @else
        <div class="row row-cols-1 row-cols-sm-2 row-cols-md-3 row-cols-lg-4 g-4 mb-5">
            @foreach($productos as $producto)
                @php
                    $img = $producto->imagen_url;
                @endphp
                <div class="col">
                    <div class="product-card-white">
                        <div class="product-img-box position-relative">
                            <a href="{{ route('catalogo.detalle', $producto->id) }}" class="w-100 h-100 d-flex align-items-center justify-content-center">
                                <img src="{{ $img }}"
                                     alt="{{ $producto->nombre }}"
                                     class="product-img"
                                     loading="lazy">
                            </a>
                            @if($producto->marca)
                                <a href="{{ route('catalogo.buscar', ['marca' => $producto->id_marca]) }}"
                                   class="product-badge-brand text-decoration-none"
                                   title="Filtrar por marca {{ $producto->marca->nombre }}">
                                    {{ $producto->marca->nombre }}
                                </a>
                            @endif
                        </div>
                        <div class="product-body">
                            <span class="product-category">
                                {{ $producto->categoria?->nombre }} • {{ $producto->subcategoria?->nombre ?? 'General' }}
                            </span>
                            <a href="{{ route('catalogo.detalle', $producto->id) }}" class="product-title">
                                {{ $producto->nombre }}
                            </a>
                            <div class="d-flex justify-content-between align-items-center mt-3 pt-2 border-top border-light-subtle">
                                <div>
                                    <span class="text-muted small d-block">Precio</span>
                                    <div class="product-price">${{ number_format($producto->precio, 0, ',', '.') }}</div>
                                </div>
                                @if($producto->stock > 0)
                                    <button type="button"
                                            class="btn-jc-gold btn-sm"
                                            onclick="agregarAlCarrito({{ $producto->id }}, '{{ addslashes($producto->nombre) }}', {{ $producto->precio }}, '{{ $img }}', {{ $producto->stock }})"
                                            title="Agregar al Carrito">
                                        <i class="bi bi-bag-plus"></i>
                                    </button>
                                @else
                                    <span class="badge bg-danger small">Agotado</span>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</div>
@endsection
