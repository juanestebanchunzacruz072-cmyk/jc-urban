@extends('layouts.app')

@section('title', $categoria->nombre . ' - JC URBAN')
@section('meta_description', 'Explora nuestra colección de ' . $categoria->nombre . ' en JC URBAN.')

@section('content')
<div class="container py-5">
    <!-- Breadcrumb & Header -->
    <div class="mb-4">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="{{ route('catalogo.index') }}" class="text-warning text-decoration-none fw-semibold">Inicio</a></li>
                <li class="breadcrumb-item active text-dark fw-bold" aria-current="page">{{ $categoria->nombre }}</li>
            </ol>
        </nav>
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-end gap-3 pb-3 border-bottom border-light-subtle">
            <div>
                <span class="badge badge-jc-gold text-uppercase mb-2">Colección Oficial</span>
                <h1 class="fw-bold text-dark mb-1">{{ $categoria->nombre }}</h1>
                <p class="text-muted mb-0">{{ $categoria->descripcion }}</p>
            </div>
            <div class="text-muted small">
                Mostrando <strong class="text-dark">{{ $productos->count() }}</strong> productos disponibles
            </div>
        </div>
    </div>

    <!-- Filtros de Subcategorías y Marcas (HU-07) -->
    <div class="card border-light-subtle shadow-sm p-3 mb-4 rounded-3 bg-white">
        <!-- Subcategorías -->
        <div class="d-flex flex-wrap gap-2 align-items-center mb-3 pb-3 border-bottom border-light-subtle">
            <span class="text-secondary small fw-bold me-2"><i class="bi bi-grid me-1"></i>Subcategoría:</span>
            <a href="{{ route('catalogo.categoria', ['id' => $categoria->id, 'marca' => request('marca'), 'q' => request('q')]) }}"
               class="pill-filter {{ !request('subcategoria') ? 'active' : '' }}">
                Todas
            </a>
            @foreach($subcategorias as $subcat)
                <a href="{{ route('catalogo.categoria', ['id' => $categoria->id, 'subcategoria' => $subcat->id, 'marca' => request('marca'), 'q' => request('q')]) }}"
                   class="pill-filter {{ request('subcategoria') == $subcat->id ? 'active' : '' }}">
                    {{ $subcat->nombre }}
                </a>
            @endforeach
        </div>

        <!-- Marcas Disponibles en esta Categoría -->
        @if($marcas->isNotEmpty())
            <div class="d-flex flex-wrap gap-2 align-items-center">
                <span class="text-secondary small fw-bold me-2"><i class="bi bi-tag-fill me-1 text-warning"></i>Marca:</span>
                <a href="{{ route('catalogo.categoria', ['id' => $categoria->id, 'subcategoria' => request('subcategoria'), 'q' => request('q')]) }}"
                   class="pill-filter {{ !request('marca') ? 'active' : '' }}">
                    Todas las marcas
                </a>
                @foreach($marcas as $m)
                    <a href="{{ route('catalogo.categoria', ['id' => $categoria->id, 'marca' => $m->id, 'subcategoria' => request('subcategoria'), 'q' => request('q')]) }}"
                       class="pill-filter {{ request('marca') == $m->id ? 'active' : '' }}">
                        {{ $m->nombre }}
                    </a>
                @endforeach
            </div>
        @endif

        @if(request('subcategoria') || request('marca') || request('q'))
            <div class="mt-2 pt-2 border-top border-light-subtle d-flex justify-content-between align-items-center">
                <span class="small text-muted">Filtros activos aplicados</span>
                <a href="{{ route('catalogo.categoria', $categoria->id) }}" class="btn btn-sm btn-link text-danger text-decoration-none p-0 small">
                    <i class="bi bi-x-circle me-1"></i>Limpiar todos los filtros
                </a>
            </div>
        @endif
    </div>

    <!-- Grid de Productos -->
    @if($productos->isEmpty())
        <div class="text-center py-5 white-box-card my-4">
            <i class="bi bi-box2 display-3 text-muted"></i>
            <h5 class="text-dark mt-3">No hay productos con los filtros seleccionados</h5>
            <p class="text-muted small">Intenta seleccionando otra subcategoría o marca.</p>
            <a href="{{ route('catalogo.categoria', $categoria->id) }}" class="btn-jc-outline mt-2">
                Ver todos los {{ $categoria->nombre }}
            </a>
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
                                <a href="{{ route('catalogo.categoria', ['id' => $categoria->id, 'marca' => $producto->id_marca]) }}"
                                   class="product-badge-brand text-decoration-none"
                                   title="Filtrar por marca {{ $producto->marca->nombre }}">
                                    {{ $producto->marca->nombre }}
                                </a>
                            @endif
                        </div>
                        <div class="product-body">
                            <span class="product-category">
                                {{ $producto->subcategoria?->nombre ?? $categoria->nombre }}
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

    <!-- ═══════════════════════════════════════════════════════════
         TAMBIÉN TE PUEDE GUSTAR (HU-09)
    ═══════════════════════════════════════════════════════════ -->
    @if($productosRelacionados->isNotEmpty())
        <div class="mt-5 pt-4 border-top border-light-subtle">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <span class="badge badge-jc-gold mb-1"><i class="bi bi-stars me-1"></i>Recomendados</span>
                    <h3 class="fw-bold text-dark mb-0">También te puede gustar</h3>
                </div>
            </div>

            <div class="row row-cols-2 row-cols-md-3 row-cols-lg-6 g-3">
                @foreach($productosRelacionados as $rel)
                    @php
                        $relImg = $rel->imagen_url;
                    @endphp
                    <div class="col">
                        <div class="jc-card h-100 p-2 text-center">
                            <a href="{{ route('catalogo.detalle', $rel->id) }}" class="text-decoration-none">
                                <img src="{{ $relImg }}"
                                     alt="{{ $rel->nombre }}"
                                     class="img-fluid rounded-2 mb-2"
                                     style="height: 120px; width: 100%; object-fit: cover;">
                                <h6 class="text-white small fw-bold text-truncate mb-1" title="{{ $rel->nombre }}">
                                    {{ $rel->nombre }}
                                </h6>
                                <p class="text-warning fw-bold small mb-2">
                                    ${{ number_format($rel->precio, 0, ',', '.') }}
                                </p>
                            </a>
                            <button type="button"
                                    class="btn-jc-outline btn-sm w-100 py-1"
                                    style="font-size: 0.75rem;"
                                    onclick="agregarAlCarrito({{ $rel->id }}, '{{ addslashes($rel->nombre) }}', {{ $rel->precio }}, '{{ $relImg }}', {{ $rel->stock }})">
                                <i class="bi bi-cart-plus me-1"></i>Agregar
                            </button>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    @endif
</div>
@endsection
