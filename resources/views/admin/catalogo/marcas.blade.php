@extends('layouts.admin')

@section('title', 'Gestión de Marcas')
@section('page_title', 'GESTIÓN DE MARCAS')

@section('header_action_button')
    <button type="button" class="btn-gold-action" data-bs-toggle="modal" data-bs-target="#modalNuevaMarca">
        <i class="bi bi-plus-lg"></i> AGREGAR MARCA
    </button>
@endsection

@section('content')
<!-- Tarjeta Filtros de Búsqueda de Marcas (Exacto al Screenshot 3) -->
<div class="white-box-card mb-4 mt-0">
    <div class="filter-card-title">
        <i class="bi bi-funnel"></i> FILTRAR MARCAS
    </div>
    <form action="{{ route('admin.marcas.index') }}" method="GET">
        <div class="row g-3 align-items-end">
            <div class="col-md-5">
                <label class="form-label-jc">BUSCAR MARCA</label>
                <input type="text"
                       name="buscar"
                       value="{{ request('buscar') }}"
                       class="form-control-jc"
                       placeholder="Nombre de la marca...">
            </div>
            <div class="col-md-4">
                <label class="form-label-jc">POR CATEGORÍA</label>
                <select name="categoria" class="form-select-jc">
                    <option value="">Todas las categorías</option>
                    @foreach($categorias as $cat)
                        <option value="{{ $cat->id }}" {{ request('categoria') == $cat->id ? 'selected' : '' }}>
                            {{ $cat->nombre }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3 d-flex gap-2">
                <button type="submit" class="btn-gold-action w-100 justify-content-center">
                    <i class="bi bi-search"></i> Filtrar
                </button>
                <a href="{{ route('admin.marcas.index') }}" class="btn-white-action justify-content-center" style="padding: 0.6rem 1rem;">
                    <i class="bi bi-x-circle"></i> Limpiar
                </a>
            </div>
        </div>
    </form>
</div>

<!-- Subtítulo -->
<div class="box-card-title mb-3" style="color: #64748b; font-size: 0.95rem;">
    LISTA DE MARCAS
</div>

<!-- Tarjeta Blanca Lista de Marcas (Exacto al Screenshot 3) -->
<div class="white-box-card mt-0">
    <div class="table-responsive">
        <table class="jc-admin-table">
            <thead>
                <tr>
                    <th style="width: 70px;">ID</th>
                    <th style="width: 180px;">NOMBRE DE MARCA</th>
                    <th style="width: 140px;">CATEGORÍA</th>
                    <th style="width: 250px;">SUBCATEGORÍAS ASIGNADAS</th>
                    <th>DESCRIPCIÓN</th>
                    <th class="text-end" style="width: 140px;">ACCIONES</th>
                </tr>
            </thead>
            <tbody>
                @foreach($marcas as $marca)
                    <tr>
                        <td class="fw-bold text-muted">
                            #{{ $marca->id }}
                        </td>
                        <td class="fw-bold text-dark fs-6">
                            {{ $marca->nombre }}
                        </td>
                        <td>
                            @if($marca->categoria)
                                <span class="badge bg-light text-dark border">
                                    @if($marca->id_categoria == 1) ⌚
                                    @elseif($marca->id_categoria == 2) 🧴
                                    @else 🎒
                                    @endif
                                    {{ $marca->categoria->nombre }}
                                </span>
                            @else
                                <span class="badge bg-secondary text-white-50">General</span>
                            @endif
                        </td>
                        <td>
                            @forelse($marca->subcategorias as $sub)
                                <span class="badge bg-light text-dark border me-1 mb-1" style="font-size: 0.72rem;">
                                    {{ $sub->nombre }}
                                </span>
                            @empty
                                <span class="text-muted small fst-italic">Todas las subcategorías</span>
                            @endforelse
                        </td>
                        <td class="text-secondary small">
                            {{ $marca->descripcion ?? 'Marca de lujo y prestigio mundial' }}
                        </td>
                        <td class="text-end">
                            <div class="d-inline-flex gap-2">
                                <!-- Botón Editar (Dorado) -->
                                <button type="button"
                                        class="btn-sq btn-sq-gold"
                                        data-bs-toggle="modal"
                                        data-bs-target="#editMarcaModal{{ $marca->id }}"
                                        title="Editar marca y subcategorías">
                                    <i class="bi bi-pencil-square"></i>
                                </button>

                                <!-- Botón Visibilidad / Toggle (Dorado si visible, Gris si oculto) -->
                                <form action="{{ route('admin.marcas.toggle', $marca->id) }}" method="POST" class="d-inline">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit"
                                            class="btn-sq {{ $marca->activo ? 'btn-sq-gold' : 'btn-sq-slate' }}"
                                            title="{{ $marca->activo ? 'Ocultar marca' : 'Mostrar marca' }}">
                                        <i class="bi {{ $marca->activo ? 'bi-eye' : 'bi-eye-slash' }}"></i>
                                    </button>
                                </form>

                                <!-- Botón Eliminar (Rojo) -->
                                <form action="{{ route('admin.marcas.toggle', $marca->id) }}" method="POST" class="d-inline" onsubmit="return confirm('¿Deseas cambiar el estado de esta marca?')">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="btn-sq btn-sq-red" title="Eliminar">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>

                    <!-- Modal Editar Marca -->
                    <div class="modal fade" id="editMarcaModal{{ $marca->id }}" tabindex="-1" aria-hidden="true">
                        <div class="modal-dialog modal-dialog-centered">
                            <div class="modal-content modal-content-jc">
                                <div class="d-flex justify-content-between align-items-center mb-4">
                                    <h4 class="modal-title-jc">EDITAR MARCA & SUBCATEGORÍAS</h4>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                </div>
                                <form action="{{ route('admin.marcas.actualizar', $marca->id) }}" method="POST">
                                    @csrf
                                    @method('PUT')
                                    <div class="mb-3">
                                        <label class="form-label-jc">Nombre de Marca *</label>
                                        <input type="text" name="nombre" class="form-control-jc" value="{{ $marca->nombre }}" required>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label-jc">Categoría Principal *</label>
                                        <select name="id_categoria" class="form-select-jc" required>
                                            <option value="">Selecciona categoría...</option>
                                            @foreach($categorias as $cat)
                                                <option value="{{ $cat->id }}" {{ $marca->id_categoria == $cat->id ? 'selected' : '' }}>
                                                    {{ $cat->nombre }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label-jc">Subcategorías Permitidas *</label>
                                        <small class="text-muted d-block mb-2">Marca solo las subcategorías donde esta marca aplica (ej: New Era solo en Gorras; Gucci en Carrieles y Billeteras):</small>
                                        <div class="p-3 rounded border" style="max-height: 200px; overflow-y: auto; background: #f8fafc;">
                                            @foreach($categorias as $cat)
                                                <div class="fw-bold small text-warning mt-2 mb-1 border-bottom pb-1">
                                                    @if($cat->id == 1) ⌚ @elseif($cat->id == 2) 🧴 @else 🎒 @endif {{ $cat->nombre }}:
                                                </div>
                                                <div class="row row-cols-2 g-2 mb-2">
                                                    @foreach($cat->subcategorias as $sub)
                                                        <div class="col">
                                                            <div class="form-check">
                                                                <input class="form-check-input"
                                                                       type="checkbox"
                                                                       name="subcategorias[]"
                                                                       value="{{ $sub->id }}"
                                                                       id="sub_{{ $marca->id }}_{{ $sub->id }}"
                                                                       {{ $marca->subcategorias->contains($sub->id) ? 'checked' : '' }}>
                                                                <label class="form-check-label small text-dark" for="sub_{{ $marca->id }}_{{ $sub->id }}">
                                                                    {{ $sub->nombre }}
                                                                </label>
                                                            </div>
                                                        </div>
                                                    @endforeach
                                                </div>
                                            @endforeach
                                        </div>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label-jc">Descripción</label>
                                        <textarea name="descripcion" class="form-control-jc" rows="2">{{ $marca->descripcion }}</textarea>
                                    </div>
                                    <button type="submit" class="btn-modal-submit">
                                        <i class="bi bi-box-arrow-down"></i> GUARDAR CAMBIOS
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                @endforeach
            </tbody>
        </table>
    </div>
</div>

<!-- Modal Agregar Marca -->
<div class="modal fade" id="modalNuevaMarca" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content modal-content-jc">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h4 class="modal-title-jc">AGREGAR MARCA</h4>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="{{ route('admin.marcas.guardar') }}" method="POST">
                @csrf
                <div class="mb-3">
                    <label class="form-label-jc">Nombre de la Marca *</label>
                    <input type="text" name="nombre" class="form-control-jc" placeholder="Ej: Richard Mille, Rolex, Dior..." required>
                </div>
                <div class="mb-3">
                    <label class="form-label-jc">Categoría a la que Pertenece *</label>
                    <select name="id_categoria" class="form-select-jc" required>
                        <option value="">Selecciona categoría...</option>
                        @foreach($categorias as $cat)
                            <option value="{{ $cat->id }}">{{ $cat->nombre }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label-jc">Subcategorías Permitidas</label>
                    <small class="text-muted d-block mb-2">Marca a qué subcategorías aplica:</small>
                    <div class="p-3 rounded border" style="max-height: 200px; overflow-y: auto; background: #f8fafc;">
                        @foreach($categorias as $cat)
                            <div class="fw-bold small text-warning mt-2 mb-1 border-bottom pb-1">
                                @if($cat->id == 1) ⌚ @elseif($cat->id == 2) 🧴 @else 🎒 @endif {{ $cat->nombre }}:
                            </div>
                            <div class="row row-cols-2 g-2 mb-2">
                                @foreach($cat->subcategorias as $sub)
                                    <div class="col">
                                        <div class="form-check">
                                            <input class="form-check-input"
                                                   type="checkbox"
                                                   name="subcategorias[]"
                                                   value="{{ $sub->id }}"
                                                   id="new_sub_{{ $sub->id }}">
                                            <label class="form-check-label small text-dark" for="new_sub_{{ $sub->id }}">
                                                {{ $sub->nombre }}
                                            </label>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @endforeach
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label-jc">Descripción</label>
                    <textarea name="descripcion" class="form-control-jc" rows="2" placeholder="Descripción y origen de la marca"></textarea>
                </div>
                <button type="submit" class="btn-modal-submit">
                    <i class="bi bi-box-arrow-down"></i> GUARDAR MARCA
                </button>
            </form>
        </div>
    </div>
</div>
@endsection
