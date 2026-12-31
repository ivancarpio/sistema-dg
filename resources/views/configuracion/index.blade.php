@extends('layouts.app')

@section('content')
<style>
    .nav-tabs-custom {
        border-bottom: 2px solid #e2e8f0;
    }
    .nav-tabs-custom .nav-link {
        border: none;
        color: #475569;
        font-weight: 700;
        padding: 12px 20px;
        border-bottom: 3px solid transparent;
        transition: all 0.2s ease;
    }
    .nav-tabs-custom .nav-link:hover {
        color: #0284c7;
        border-color: #cbd5e1;
    }
    .nav-tabs-custom .nav-link.active {
        color: #0284c7;
        border-bottom: 3px solid #0284c7;
        background-color: transparent;
    }
    @media (max-width: 767.98px) {
        .nav-tabs-custom {
            display: flex !important;
            flex-wrap: nowrap !important;
            overflow-x: auto !important;
            overflow-y: hidden !important;
            -webkit-overflow-scrolling: touch !important;
            gap: 6px !important;
            border-bottom: 2px solid #e2e8f0 !important;
            padding-bottom: 6px !important;
            scrollbar-width: none !important;
        }
        .nav-tabs-custom::-webkit-scrollbar {
            display: none !important;
        }
        .nav-tabs-custom .nav-item {
            flex-shrink: 0 !important;
        }
        .nav-tabs-custom .nav-link {
            padding: 8px 14px !important;
            font-size: 0.84rem !important;
            white-space: nowrap !important;
            border-radius: 8px 8px 0 0 !important;
            background-color: #f8fafc !important;
            border: 1px solid #e2e8f0 !important;
            border-bottom: none !important;
        }
        .nav-tabs-custom .nav-link.active {
            background-color: #ffffff !important;
            color: #0284c7 !important;
            border-color: #0284c7 #0284c7 #ffffff !important;
            border-top: 2px solid #0284c7 !important;
            box-shadow: 0 -2px 6px rgba(2, 132, 199, 0.08) !important;
        }
    }
    .table-config th {
        background-color: #f8fafc !important;
        font-size: 0.8rem;
        font-weight: 800;
        color: #475569;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        padding: 14px 12px;
        border-bottom: 1px solid #e2e8f0 !important;
    }
    .table-config td {
        vertical-align: middle;
        padding: 12px;
        border-bottom: 1px solid #f1f5f9;
    }
    .table-config tr:hover {
        background-color: #f8fafc;
    }
    .badge-count {
        font-size: 0.78125rem;
        font-weight: 700;
        padding: 5px 10px;
        border-radius: 20px;
    }
    .card-panel-form {
        background: #ffffff;
        border-radius: 14px;
        border: 1px solid #e2e8f0;
    }
    /* Switch visual estilizado */
    .form-switch-lg .form-check-input {
        width: 3.2rem;
        height: 1.7rem;
        cursor: pointer;
    }
    .form-switch-lg .form-check-input:checked {
        background-color: var(--color-success-text);
        border-color: var(--color-success-text);
    }
    /* Estilos limpios y sólidos para modales (evita transparencia/glitch) */
    .modal-content-clean {
        background-color: #ffffff !important;
        border: none !important;
        box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.2), 0 10px 10px -5px rgba(0, 0, 0, 0.1) !important;
        border-radius: 16px !important;
        overflow: hidden;
    }
    .fila-prod-masiva {
        cursor: pointer;
        transition: background-color 0.15s ease;
    }
    .fila-prod-masiva:hover {
        background-color: #f0f9ff !important;
    }
    /* Scrollbar visible, profesional y fluido para no cortar texto */
    .tabla-scroll-masivo {
        height: 380px !important;
        max-height: 380px !important;
        overflow-y: scroll !important;
        border: 1px solid #cbd5e1;
        border-radius: 8px 8px 0 0;
        background-color: #ffffff;
        -webkit-overflow-scrolling: touch;
    }
    .tabla-scroll-masivo::-webkit-scrollbar {
        width: 10px;
    }
    .tabla-scroll-masivo::-webkit-scrollbar-track {
        background: #f1f5f9;
        border-radius: 4px;
    }
    .tabla-scroll-masivo::-webkit-scrollbar-thumb {
        background-color: #0284c7;
        border-radius: 6px;
        border: 2px solid #f1f5f9;
    }
    .tabla-scroll-masivo::-webkit-scrollbar-thumb:hover {
        background-color: #0369a1;
    }
    .table-masiva td {
        padding: 9px 12px !important;
        vertical-align: middle !important;
        white-space: normal !important;
    }
    .table-masiva th {
        padding: 9px 12px !important;
        background-color: #f8fafc !important;
        z-index: 5;
    }

    /* Responsive Móvil para Modal de Administración Masiva */
    @media (max-width: 767.98px) {
        #modalAsignacionMasiva .modal-dialog {
            margin: 0.5rem auto;
            max-width: 96%;
        }
        #modalAsignacionMasiva .modal-body {
            padding: 12px !important;
        }
        #modalAsignacionMasiva .paso-1-card {
            padding: 10px 12px !important;
            margin-bottom: 12px !important;
        }
        #modalAsignacionMasiva .select-masivo-cat {
            font-size: 0.88rem !important;
            padding: 8px 10px !important;
        }
        #modalAsignacionMasiva .info-banner-paso1 {
            font-size: 0.78125rem !important;
            padding: 6px 8px !important;
            line-height: 1.35;
        }
        .tabla-scroll-masivo {
            height: 320px !important;
            max-height: 320px !important;
        }
        .table-masiva th {
            padding: 6px 6px !important;
            font-size: 0.78125rem !important;
        }
        .table-masiva td {
            padding: 7px 6px !important;
            font-size: 0.875rem !important;
            line-height: 1.25;
        }
        .table-masiva .prod-code {
            font-size: 0.78125rem !important;
            white-space: nowrap;
        }
        .table-masiva .prod-name {
            font-size: 0.875rem !important;
            line-height: 1.25 !important;
        }
        .table-masiva .cat-badge {
            font-size: 0.78125rem !important;
            padding: 2px 5px !important;
            white-space: normal !important;
            display: inline-block;
            max-width: 100px;
        }
        #modalAsignacionMasiva .modal-footer {
            flex-direction: column-reverse !important;
            align-items: stretch !important;
            gap: 10px !important;
            padding: 14px 16px !important;
            background-color: #f8fafc !important;
            border-top: 1px solid #e2e8f0 !important;
        }
        #modalAsignacionMasiva .modal-footer > div {
            width: 100% !important;
        }
        #modalAsignacionMasiva .modal-footer .d-flex {
            flex-direction: column !important;
            width: 100% !important;
            gap: 8px !important;
        }
        #modalAsignacionMasiva .modal-footer .btn {
            width: 100% !important;
            font-size: 0.88rem !important;
            padding: 9px 12px !important;
        }
    }
</style>

<!-- ENCABEZADO -->
<div class="d-flex justify-content-between align-items-center mb-4">
    <div class="d-flex align-items-center">
        <div class="bg-primary bg-opacity-10 p-2 rounded-3 me-3 text-primary">
            <i class="bi bi-gear-fill fs-3"></i>
        </div>
        <div>
            <h3 class="fw-bold m-0 text-dark">Configuración del Sistema</h3>
            <small class="text-muted">Administra catálogos de productos, métodos de pago y datos comerciales</small>
        </div>
    </div>
</div>

<!-- CONTROL MAESTRO: MODALIDADES DE PERÚ Y FACTURACIÓN SUNAT -->
<div class="card border-0 shadow-sm rounded-4 mb-4">
    <div class="card-body p-3 px-md-4 d-flex flex-column flex-lg-row justify-content-between align-items-start align-items-lg-center gap-3">
        <div class="d-flex align-items-start align-items-sm-center gap-3">
            <div class="rounded-3 d-flex align-items-center justify-content-center flex-shrink-0 {{ $modalidadPeruActiva ? 'bg-primary bg-opacity-10 text-primary' : 'bg-secondary bg-opacity-10 text-secondary' }}" style="width: 46px; height: 46px;">
                <i class="bi bi-globe-americas fs-4"></i>
            </div>
            <div>
                <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                    <h6 class="fw-bold m-0 text-dark">Modalidades para Perú y Facturación Electrónica (SUNAT)</h6>
                    @if($modalidadPeruActiva)
                        <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-2.5 py-0.5 fw-bold" style="font-size: 0.78125rem;">
                            <i class="bi bi-check-circle-fill me-1"></i> Habilitada
                        </span>
                    @else
                        <span class="badge bg-secondary bg-opacity-15 text-dark border rounded-pill px-2.5 py-0.5 fw-bold" style="font-size: 0.78125rem;">
                            <i class="bi bi-slash-circle me-1"></i> Deshabilitada (Solo Bolivia Bs.)
                        </span>
                    @endif
                </div>
                <p class="text-muted small m-0" style="font-size: 0.875rem;">
                    @if($modalidadPeruActiva)
                        Actualmente se muestran Boletas/Facturas SUNAT, Consolidación, IGV, equivalencias en Soles (S/) y Tipo de Cambio Perú ↔ Bolivia.
                    @else
                        Todo lo relacionado a Perú, Facturación SUNAT, Boletas/Facturas, IGV, Soles (S/) y Tipo de Cambio está oculto para operar exclusivamente en Bolivia (Bs.).
                    @endif
                </p>
            </div>
        </div>
        <form action="{{ route('configuracion.modalidadPeru') }}" method="POST" class="d-flex flex-wrap align-items-center gap-2 flex-shrink-0">
            @csrf
            <button type="submit"
                    name="modalidad_peru_activa"
                    value="1"
                    class="btn btn-sm fw-bold px-3 py-2 rounded-3 {{ $modalidadPeruActiva ? 'btn-primary text-white shadow-sm' : 'btn-outline-primary' }}">
                <i class="bi bi-toggle-on me-1"></i> Habilitar Perú
            </button>
            <button type="submit"
                    name="modalidad_peru_activa"
                    value="0"
                    class="btn btn-sm fw-bold px-3 py-2 rounded-3 {{ !$modalidadPeruActiva ? 'btn-dark text-white shadow-sm' : 'btn-outline-secondary' }}">
                <i class="bi bi-toggle-off me-1"></i> Deshabilitar (Solo Bolivia)
            </button>
        </form>
    </div>
</div>

<!-- CONTENEDOR PRINCIPAL CON PESTAÑAS -->
<div class="card border-0 shadow-sm rounded-4 overflow-hidden mb-4">
    
    <!-- PESTAÑAS DE NAVEGACIÓN -->
    <div class="card-header bg-white pt-3 pb-0 px-3 px-md-4 border-0">
        <ul class="nav nav-tabs nav-tabs-custom" id="configTabs" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link active" id="categorias-tab" data-bs-toggle="tab" data-bs-target="#tab-categorias" type="button" role="tab">
                    <i class="bi bi-folder-fill me-2 text-primary"></i> Categorías ({{ count($categorias) }})
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="marcas-tab" data-bs-toggle="tab" data-bs-target="#tab-marcas" type="button" role="tab">
                    <i class="bi bi-tags-fill me-2 text-info"></i> Marcas ({{ count($marcas) }})
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="unidades-tab" data-bs-toggle="tab" data-bs-target="#tab-unidades" type="button" role="tab">
                    <i class="bi bi-rulers me-2 text-warning"></i> Unidades ({{ count($unidades) }})
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="pagos-tab" data-bs-toggle="tab" data-bs-target="#tab-pagos" type="button" role="tab">
                    <i class="bi bi-qr-code-scan me-2 text-success"></i> Pagos y QR
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="empresa-tab" data-bs-toggle="tab" data-bs-target="#tab-empresa" type="button" role="tab">
                    <i class="bi bi-building-gear me-2 text-secondary"></i> Datos de Empresa
                </button>
            </li>
            @if($modalidadPeruActiva)
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="fiscal-tab" data-bs-toggle="tab" data-bs-target="#tab-fiscal" type="button" role="tab">
                    <i class="bi bi-receipt-cutoff me-2 text-primary"></i> Facturación y SUNAT
                </button>
            </li>
            @endif
        </ul>
    </div>

    <!-- CONTENIDO DE LAS PESTAÑAS -->
    <div class="card-body bg-light p-3 p-md-4">
        <div class="tab-content" id="configTabsContent">
            
            <!-- ======================================================== -->
            <!-- PESTAÑA 1: CATEGORÍAS (CREAR, EDITAR, ELIMINAR, MASIVA) -->
            <!-- ======================================================== -->
            <div class="tab-pane fade show active" id="tab-categorias" role="tabpanel">
                
                <!-- Barra superior de Categorías con botón Masivo -->
                <div class="d-flex flex-column flex-sm-row justify-content-between align-items-start align-items-sm-center gap-3 mb-4 p-3 bg-white rounded-3 shadow-sm border">
                    <div>
                        <h6 class="fw-bold m-0 text-dark"><i class="bi bi-diagram-3-fill text-primary me-2"></i> Organización por Categorías</h6>
                        <small class="text-muted d-block mt-0.5">Crea grupos y asigna productos de forma individual o masiva</small>
                    </div>
                    <button type="button" class="btn btn-primary fw-bold shadow-sm px-4 py-2 text-nowrap flex-shrink-0" style="width: auto; max-width: 100%; border-radius: 10px;" data-bs-toggle="modal" data-bs-target="#modalAsignacionMasiva">
                        <i class="bi bi-grid-3x3-gap-fill me-1"></i> Administración de Categorías
                    </button>
                </div>

                <div class="row g-4">
                    <!-- Formulario Nueva Categoría -->
                    <div class="col-lg-4">
                        <div class="card card-panel-form shadow-sm">
                            <div class="card-header bg-white border-0 pt-4 px-4 pb-0">
                                <h6 class="fw-bold m-0 text-dark"><i class="bi bi-plus-circle-fill text-primary me-2"></i> Nueva Categoría</h6>
                                <small class="text-muted">Crea grupos para organizar los productos</small>
                            </div>
                            <div class="card-body p-4">
                                <form action="/configuracion/categorias" method="POST">
                                    @csrf
                                    <div class="mb-3">
                                        <label class="form-label text-muted small fw-bold">Nombre de la Categoría *</label>
                                        <input type="text" name="nombre" class="form-control text-uppercase fw-bold" placeholder="Ej. PLOMERÍA, ELECTRICIDAD" required>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label text-muted small fw-bold">Descripción (Opcional)</label>
                                        <textarea name="descripcion" class="form-control" rows="2" placeholder="Detalle o alcance de la categoría..."></textarea>
                                    </div>
                                    <button type="submit" class="btn btn-primary w-100 fw-bold shadow-sm py-2">
                                        <i class="bi bi-save me-1"></i> Guardar Categoría
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>

                    <!-- Tabla de Categorías -->
                    <div class="col-lg-8">
                        <div class="card border-0 shadow-sm rounded-3">
                            <div class="card-body p-0">
                                <div class="table-responsive">
                                    <table class="table table-config m-0">
                                        <thead>
                                            <tr>
                                                <th class="ps-4">ID</th>
                                                <th>Categoría</th>
                                                <th>Descripción</th>
                                                <th class="text-center">Productos</th>
                                                <th class="text-end pe-4">Acciones</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @forelse($categorias as $cat)
                                            <tr>
                                                <td class="ps-4 text-muted small fw-bold">#{{ $cat->id }}</td>
                                                <td>
                                                    <span class="fw-bold text-dark fs-6">{{ $cat->nombre }}</span>
                                                </td>
                                                <td class="text-muted small">
                                                    {{ $cat->descripcion ?: '—' }}
                                                </td>
                                                <td class="text-center">
                                                    @if($cat->productos_count > 0)
                                                        <span class="badge bg-primary bg-opacity-10 text-primary border border-primary border-opacity-25 badge-count">
                                                            <i class="bi bi-box-seam me-1"></i> {{ $cat->productos_count }} prod.
                                                        </span>
                                                    @else
                                                        <span class="badge bg-light text-muted border badge-count">
                                                            0 prod.
                                                        </span>
                                                    @endif
                                                </td>
                                                <td class="text-end pe-4">
                                                    <!-- Botón Asignar rápido a esta categoría -->
                                                    <button type="button" class="btn btn-sm btn-outline-primary rounded-pill px-2 me-1" 
                                                            onclick="abrirAsignacionParaCategoria({{ $cat->id }})" title="Asignar productos a esta categoría">
                                                        <i class="bi bi-plus-lg"></i> Asignar
                                                    </button>

                                                    <!-- Editar -->
                                                    <button type="button" class="btn btn-sm btn-outline-warning rounded-pill px-2 me-1" 
                                                            data-bs-toggle="modal" data-bs-target="#modalEditarCat{{ $cat->id }}" title="Editar nombre">
                                                        <i class="bi bi-pencil-fill"></i>
                                                    </button>
                                                    
                                                    <!-- Eliminar -->
                                                    @if($cat->productos_count == 0)
                                                        <button type="button" class="btn btn-sm btn-outline-danger rounded-pill px-2" 
                                                                data-bs-toggle="modal" data-bs-target="#modalEliminarCat{{ $cat->id }}" title="Eliminar categoría">
                                                            <i class="bi bi-trash-fill"></i>
                                                        </button>
                                                    @else
                                                        <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill px-2 disabled" 
                                                                title="No se puede eliminar: tiene {{ $cat->productos_count }} producto(s) asignado(s)">
                                                            <i class="bi bi-lock-fill"></i>
                                                        </button>
                                                    @endif
                                                </td>
                                            </tr>
                                            @empty
                                            <tr>
                                                <td colspan="5" class="text-center py-4 text-muted">No hay categorías registradas.</td>
                                            </tr>
                                            @endforelse
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- ======================================================== -->
            <!-- PESTAÑA 2: MARCAS (CREAR, EDITAR Y ELIMINAR)             -->
            <!-- ======================================================== -->
            <div class="tab-pane fade" id="tab-marcas" role="tabpanel">
                <div class="row g-4">
                    <div class="col-lg-4">
                        <div class="card card-panel-form shadow-sm">
                            <div class="card-header bg-white border-0 pt-4 px-4 pb-0">
                                <h6 class="fw-bold m-0 text-dark"><i class="bi bi-tag-fill text-info me-2"></i> Agregar Nueva Marca</h6>
                                <small class="text-muted">Marcas de fabricantes y proveedores</small>
                            </div>
                            <div class="card-body p-4">
                                <form action="/configuracion/marcas" method="POST">
                                    @csrf
                                    <div class="mb-3">
                                        <label class="form-label text-muted small fw-bold">Nombre de la Marca *</label>
                                        <input type="text" name="nombre" class="form-control text-uppercase fw-bold" required placeholder="Ej. TRAMONTINA, CONDUBOL">
                                    </div>
                                    <button type="submit" class="btn btn-info text-white w-100 fw-bold shadow-sm py-2">
                                        <i class="bi bi-save me-1"></i> Guardar Marca
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-lg-8">
                        <div class="card border-0 shadow-sm rounded-3">
                            <div class="card-body p-0">
                                <div class="table-responsive">
                                    <table class="table table-config m-0">
                                        <thead>
                                            <tr>
                                                <th class="ps-4">ID</th>
                                                <th>Marca</th>
                                                <th class="text-center">Productos Asociados</th>
                                                <th class="text-end pe-4">Acciones</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach($marcas as $marca)
                                            <tr>
                                                <td class="ps-4 text-muted small fw-bold">#{{ $marca->id }}</td>
                                                <td><span class="fw-bold text-dark fs-6">{{ $marca->nombre }}</span></td>
                                                <td class="text-center">
                                                    @if($marca->productos_count > 0)
                                                        <span class="badge bg-info bg-opacity-10 text-dark border border-info border-opacity-25 badge-count">
                                                            <i class="bi bi-box-seam me-1"></i> {{ $marca->productos_count }} prod.
                                                        </span>
                                                    @else
                                                        <span class="badge bg-light text-muted border badge-count">0 prod.</span>
                                                    @endif
                                                </td>
                                                <td class="text-end pe-4">
                                                    <button class="btn btn-sm btn-outline-warning rounded-pill px-2 me-1" data-bs-toggle="modal" data-bs-target="#editarMarca{{ $marca->id }}" title="Editar Marca">
                                                        <i class="bi bi-pencil-fill"></i>
                                                    </button>

                                                    @if($marca->productos_count == 0)
                                                        <button class="btn btn-sm btn-outline-danger rounded-pill px-2" data-bs-toggle="modal" data-bs-target="#eliminarMarca{{ $marca->id }}" title="Eliminar Marca">
                                                            <i class="bi bi-trash-fill"></i>
                                                        </button>
                                                    @else
                                                        <button class="btn btn-sm btn-outline-secondary rounded-pill px-2 disabled" title="No se puede eliminar: tiene {{ $marca->productos_count }} producto(s) asignado(s)">
                                                            <i class="bi bi-lock-fill"></i>
                                                        </button>
                                                    @endif
                                                </td>
                                            </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- ======================================================== -->
            <!-- PESTAÑA 3: UNIDADES (CREAR, EDITAR Y ELIMINAR)           -->
            <!-- ======================================================== -->
            <div class="tab-pane fade" id="tab-unidades" role="tabpanel">
                <div class="row g-4">
                    <div class="col-lg-4">
                        <div class="card card-panel-form shadow-sm">
                            <div class="card-header bg-white border-0 pt-4 px-4 pb-0">
                                <h6 class="fw-bold m-0 text-dark"><i class="bi bi-rulers text-warning me-2"></i> Agregar Unidad de Medida</h6>
                                <small class="text-muted">Unidades para control de stock</small>
                            </div>
                            <div class="card-body p-4">
                                <form action="/configuracion/unidades" method="POST">
                                    @csrf
                                    <div class="mb-3">
                                        <label class="form-label text-muted small fw-bold">Nombre de la Unidad *</label>
                                        <input type="text" name="nombre" class="form-control fw-bold" required placeholder="Ej. Metro, Pieza, Paquete, Kilo">
                                    </div>
                                    <button type="submit" class="btn btn-warning text-dark w-100 fw-bold shadow-sm py-2">
                                        <i class="bi bi-save me-1"></i> Guardar Unidad
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-lg-8">
                        <div class="card border-0 shadow-sm rounded-3">
                            <div class="card-body p-0">
                                <div class="table-responsive">
                                    <table class="table table-config m-0">
                                        <thead>
                                            <tr>
                                                <th class="ps-4">ID</th>
                                                <th>Unidad</th>
                                                <th class="text-center">Productos Asociados</th>
                                                <th class="text-end pe-4">Acciones</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach($unidades as $unidad)
                                            <tr>
                                                <td class="ps-4 text-muted small fw-bold">#{{ $unidad->id }}</td>
                                                <td><span class="fw-bold text-dark fs-6">{{ $unidad->nombre }}</span></td>
                                                <td class="text-center">
                                                    @if($unidad->productos_count > 0)
                                                        <span class="badge bg-warning bg-opacity-10 text-dark border border-warning border-opacity-25 badge-count">
                                                            <i class="bi bi-box-seam me-1"></i> {{ $unidad->productos_count }} prod.
                                                        </span>
                                                    @else
                                                        <span class="badge bg-light text-muted border badge-count">0 prod.</span>
                                                    @endif
                                                </td>
                                                <td class="text-end pe-4">
                                                    <button class="btn btn-sm btn-outline-warning rounded-pill px-2 me-1" data-bs-toggle="modal" data-bs-target="#editarUnidad{{ $unidad->id }}" title="Editar Unidad">
                                                        <i class="bi bi-pencil-fill"></i>
                                                    </button>

                                                    @if($unidad->productos_count == 0)
                                                        <button class="btn btn-sm btn-outline-danger rounded-pill px-2" data-bs-toggle="modal" data-bs-target="#eliminarUnidad{{ $unidad->id }}" title="Eliminar Unidad">
                                                            <i class="bi bi-trash-fill"></i>
                                                        </button>
                                                    @else
                                                        <button class="btn btn-sm btn-outline-secondary rounded-pill px-2 disabled" title="No se puede eliminar: tiene {{ $unidad->productos_count }} producto(s) asignado(s)">
                                                            <i class="bi bi-lock-fill"></i>
                                                        </button>
                                                    @endif
                                                </td>
                                            </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- ======================================================== -->
            <!-- PESTAÑA 4: PAGOS / QR (SWITCH ACTIVAR/DESACTIVAR + IMAGEN) -->
            <!-- ======================================================== -->
            <div class="tab-pane fade" id="tab-pagos" role="tabpanel">
                <div class="row g-4 justify-content-center">
                    
                    <div class="col-lg-6">
                        <div class="card border-0 shadow-sm rounded-4 h-100">
                            <div class="card-body p-4 bg-white">
                                <div class="d-flex align-items-center mb-3">
                                    <div class="bg-success bg-opacity-10 p-2 rounded-3 me-3 text-success">
                                        <i class="bi bi-toggle2-on fs-3"></i>
                                    </div>
                                    <div>
                                        <h5 class="fw-bold m-0 text-dark">Modal de Cobro QR en Punto de Venta</h5>
                                        <small class="text-muted">Controla si debe desplegarse la ventana flotante con el QR</small>
                                    </div>
                                </div>

                                <div class="p-3 bg-light rounded-3 mb-4 border">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <div class="me-3">
                                            <div class="fw-bold text-dark fs-6" id="labelEstadoQr">
                                                @if(($configuraciones['mostrar_modal_qr'] ?? '1') == '1')
                                                    <span class="text-success"><i class="bi bi-check-circle-fill me-1"></i> Modal QR Activado</span>
                                                @else
                                                    <span class="text-secondary"><i class="bi bi-slash-circle me-1"></i> Modal QR Desactivado</span>
                                                @endif
                                            </div>
                                            <small class="text-muted d-block mt-1">
                                                @if(($configuraciones['mostrar_modal_qr'] ?? '1') == '1')
                                                    Al elegir <strong>QR</strong> en el POS, se abrirá la ventana emergente con el código y el total para que el cliente lo escanee en pantalla.
                                                @else
                                                    Al elegir <strong>QR</strong> en el POS, se seleccionará de inmediato sin abrir la ventana emergente (ideal si ya cuentas con el QR impreso en el mostrador).
                                                @endif
                                            </small>
                                        </div>
                                        
                                        <form action="/configuracion/qr-toggle" method="POST" id="formToggleQr" class="m-0">
                                            @csrf
                                            <div class="form-check form-switch form-switch-lg m-0">
                                                <input class="form-check-input" type="checkbox" role="switch" id="switchModalQr" 
                                                       {{ ($configuraciones['mostrar_modal_qr'] ?? '1') == '1' ? 'checked' : '' }}
                                                       onchange="document.getElementById('formToggleQr').submit();">
                                            </div>
                                        </form>
                                    </div>
                                </div>

                                <div class="alert alert-info border-0 shadow-sm d-flex align-items-start m-0">
                                    <i class="bi bi-lightbulb-fill text-info fs-5 me-2 mt-1"></i>
                                    <div class="small">
                                        <strong>Consejo para el cajero:</strong> Puedes desactivar esta ventana si tus clientes escanean un QR físico ubicado en el mostrador de la ferretería, acelerando la atención en horas pico.
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-lg-6">
                        <div class="card border-0 shadow-sm rounded-4 h-100 text-center">
                            <div class="card-body p-4 bg-white">
                                <h6 class="fw-bold text-dark mb-3"><i class="bi bi-qr-code text-primary me-2"></i> Código QR Actual para Transferencias</h6>
                                
                                <div class="d-inline-block p-2 bg-white rounded-4 shadow-sm border mb-3">
                                    <img src="{{ asset('img/qr_banco.jpeg') }}?v={{ time() }}" 
                                         alt="QR de Pago" 
                                         class="img-fluid rounded-3" 
                                         style="max-height: 200px; max-width: 200px; object-fit: contain;">
                                </div>
                                
                                <form action="/configuracion/qr" method="POST" enctype="multipart/form-data">
                                    @csrf
                                    <div class="mb-3 text-start">
                                        <label class="form-label text-muted small fw-bold">Actualizar Imagen del QR</label>
                                        <input class="form-control" type="file" name="qr_image" accept=".jpg,.jpeg,.png" required>
                                        <small class="text-muted">Archivos permitidos: JPG, PNG (máx. 4MB).</small>
                                    </div>
                                    <button class="btn btn-success fw-bold w-100 shadow-sm">
                                        <i class="bi bi-cloud-arrow-up-fill me-2"></i> Subir Nuevo QR
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>

                </div>
            </div>

            <!-- ======================================================== -->
            <!-- PESTAÑA 5: DATOS DE EMPRESA Y AJUSTES GENERALES         -->
            <!-- ======================================================== -->
            <div class="tab-pane fade" id="tab-empresa" role="tabpanel">
                <div class="row g-4 justify-content-center">
                    <!-- Vista previa del Logo Corporativo y Carga de Archivo -->
                    <div class="col-lg-4">
                        <div class="card border-0 shadow-sm rounded-4 h-100 bg-white">
                            <div class="card-body p-4 text-center d-flex flex-column justify-content-between">
                                <div>
                                    <span class="badge bg-success bg-opacity-10 text-success border border-success-subtle px-3 py-1 fw-bold mb-3">
                                        <i class="bi bi-patch-check-fill me-1"></i> Logo Oficial Activo
                                    </span>
                                    <div class="p-3 bg-light rounded-3 mb-3 d-flex align-items-center justify-content-center border" style="min-height: 150px; background-color: #f8fafc !important;">
                                        <img src="{{ asset('img/logo.png') }}?v={{ \App\Models\Configuracion::get('logo_version', 1) }}" 
                                             id="previewLogoImg"
                                             alt="Distribuidora Guadalupe" 
                                             class="img-fluid" 
                                             style="max-height: 125px; object-fit: contain;">
                                    </div>
                                    <h6 class="fw-bold text-dark mb-1">{{ $configuraciones['nombre_empresa'] ?? 'Distribuidora Guadalupe' }}</h6>
                                    <p class="text-muted small m-0 mb-3" style="font-size: 0.8rem;">
                                        Este logo se aplica automáticamente en todas las <strong>Notas de Venta</strong>, <strong>Notas de Cotización en PDF</strong>, pantalla de <strong>Login</strong>, <strong>Barra Lateral</strong> y en todo el sistema.
                                    </p>

                                    <!-- Formulario para subir nuevo logo -->
                                    <form action="/configuracion/logo" method="POST" enctype="multipart/form-data" class="text-start p-3 rounded-3 border bg-light-subtle">
                                        @csrf
                                        <label class="form-label text-dark small fw-bold mb-1 d-flex align-items-center justify-content-between">
                                            <span><i class="bi bi-image text-primary me-1"></i> Subir Nuevo Logo</span>
                                            <span class="text-muted fw-normal" style="font-size: 0.78125rem;">PNG, JPG, WEBP</span>
                                        </label>
                                        <input type="file" name="logo" class="form-control form-control-sm mb-2" accept="image/png,image/jpeg,image/jpg,image/webp" required onchange="previewSelectedLogo(this)">
                                        <div id="logoFileInfo" class="small text-muted mb-2 d-none" style="font-size: 0.78125rem;">
                                            <i class="bi bi-check-circle-fill text-success me-1"></i> Archivo seleccionado listo para guardar
                                        </div>
                                        <button type="submit" class="btn btn-primary btn-sm w-100 fw-bold shadow-sm py-2">
                                            <i class="bi bi-cloud-arrow-up-fill me-1"></i> Actualizar Logo Oficial
                                        </button>
                                    </form>
                                    <a href="{{ route('configuracion.baseDatos.exportar') }}" class="btn btn-outline-dark btn-sm w-100 fw-bold mt-3">
                                        <i class="bi bi-database-down me-1"></i> Exportar base de datos (.sql)
                                    </a>
                                </div>
                                <div class="mt-3 pt-3 border-top text-start small text-muted">
                                    <i class="bi bi-info-circle text-primary me-1"></i>
                                    Al subir una nueva imagen, el sistema genera automáticamente las versiones optimizadas para pantalla e impresión.
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Formulario de Datos Comerciales -->
                    <div class="col-lg-8">
                        @php
                            $nombreSistemaEditado = old('nombre_sistema', $configuraciones['nombre_sistema'] ?? '');
                        @endphp
                        <form action="{{ route('configuracion.nombreSistema') }}" method="POST" class="card border-0 shadow-sm rounded-4 mb-3">
                            @csrf
                            <div class="card-body p-4">
                                <label for="nombreSistema" class="form-label fw-bold">
                                    <i class="bi bi-window text-primary me-1" aria-hidden="true"></i> Nombre del sistema
                                </label>
                                <div class="d-flex flex-column flex-sm-row gap-2">
                                    <input type="text" id="nombreSistema" name="nombre_sistema"
                                           class="form-control fw-semibold @error('nombre_sistema') is-invalid @enderror"
                                           value="{{ is_string($nombreSistemaEditado) ? $nombreSistemaEditado : '' }}"
                                           maxlength="80" placeholder="Sistema DG" aria-describedby="nombreSistemaAyuda">
                                    <button type="submit" class="btn btn-outline-primary fw-bold flex-shrink-0">Guardar nombre</button>
                                </div>
                                <div id="nombreSistemaAyuda" class="form-text">Se muestra en el menú y al iniciar sesión. Si lo dejas vacío, se usa el nombre predeterminado.</div>
                                @error('nombre_sistema')
                                    <div class="invalid-feedback d-block" role="alert">{{ $message }}</div>
                                @enderror
                            </div>
                        </form>
                        <div class="card border-0 shadow-sm rounded-4">
                            <div class="card-header bg-white border-0 pt-4 px-4 pb-0">
                                <h5 class="fw-bold text-dark m-0"><i class="bi bi-building-check text-primary me-2"></i> Información Comercial y Notas de Venta</h5>
                                <small class="text-muted">Datos que se muestran en los comprobantes PDF y reportes del sistema</small>
                            </div>
                            <div class="card-body p-4 bg-white">
                                <form action="/configuracion/ajustes" method="POST">
                                    @csrf
                                    <div class="row g-3">
                                        <div class="col-12">
                                            @if($modalidadPeruActiva)
                                                @php
                                                    $paisCfg = $configuraciones['pais_operacion'] ?? 'BO';
                                                @endphp
                                                <div class="p-3 rounded-3 border bg-light d-flex flex-column flex-md-row align-items-start align-items-md-center justify-content-between gap-3">
                                                    <div>
                                                        <label class="form-label text-dark small fw-bold mb-1 d-flex align-items-center gap-1.5">
                                                            <i class="bi bi-globe-americas text-primary fs-6"></i> País de Operación y Moneda Base
                                                        </label>
                                                        <p class="text-muted small m-0" style="font-size: 0.78rem;">
                                                            Cambia al instante la moneda en <strong>todo el sistema</strong> (POS, productos, finanzas, reportes y PDFs) con cotización en vivo.
                                                        </p>
                                                    </div>
                                                    <div class="d-flex align-items-center gap-2 flex-shrink-0">
                                                        <input type="hidden" name="pais_operacion" id="inputPaisOperacionHidden" value="{{ $paisCfg }}">
                                                        <div class="btn-group shadow-sm bg-white p-1 rounded-3 border" role="group" aria-label="Selector de moneda global">
                                                            <button type="button"
                                                                    id="btnMonedaBO"
                                                                    onclick="cambiarMonedaGlobalRapido('BO')"
                                                                    class="btn btn-sm fw-bold px-3 rounded-2 {{ $paisCfg === 'BO' ? 'btn-primary text-white shadow-sm' : 'btn-light text-secondary border-0' }}">
                                                                🇧🇴 Bolivia (Bs.)
                                                            </button>
                                                            <button type="button"
                                                                    id="btnMonedaPE"
                                                                    onclick="cambiarMonedaGlobalRapido('PE')"
                                                                    class="btn btn-sm fw-bold px-3 rounded-2 {{ $paisCfg === 'PE' ? 'btn-primary text-white shadow-sm' : 'btn-light text-secondary border-0' }}">
                                                                🇵🇪 Perú (S/)
                                                            </button>
                                                        </div>
                                                    </div>
                                                </div>
                                            @else
                                                <input type="hidden" name="pais_operacion" value="BO">
                                                <div class="p-2.5 px-3 rounded-3 border bg-light d-flex align-items-center justify-content-between">
                                                    <span class="small fw-semibold text-dark">
                                                        <i class="bi bi-geo-alt-fill text-primary me-1"></i> Operación activa: <strong>Bolivia (Bs.)</strong>
                                                    </span>
                                                    <span class="badge bg-secondary bg-opacity-10 text-dark border" style="font-size: 0.78125rem;">Modo Solo Bolivia</span>
                                                </div>
                                            @endif
                                        </div>

                                        <div class="col-md-8">
                                            <label class="form-label text-muted small fw-bold">Nombre Comercial de la Empresa / Ferretería *</label>
                                            <input type="text" name="nombre_empresa" class="form-control fw-bold" 
                                                   value="{{ $configuraciones['nombre_empresa'] ?? 'Distribuidora Guadalupe' }}" required>
                                        </div>
                                        <div class="col-md-4">
                                            <label class="form-label text-muted small fw-bold">NIT / C.I.</label>
                                            <input type="text" name="nit_empresa" class="form-control" 
                                                   value="{{ $configuraciones['nit_empresa'] ?? '' }}" placeholder="Ej. 123456789">
                                        </div>

                                        <div class="col-md-6">
                                            <label class="form-label text-muted small fw-bold">Teléfono o Celular de Contacto</label>
                                            <input type="text" name="telefono_empresa" class="form-control" 
                                                   value="{{ $configuraciones['telefono_empresa'] ?? '' }}" placeholder="Ej. 70000000 / 4-4444444">
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label text-muted small fw-bold">Alerta Stock Mínimo por Defecto</label>
                                            <div class="input-group">
                                                <input type="number" name="stock_minimo_defecto" class="form-control" 
                                                       value="{{ $configuraciones['stock_minimo_defecto'] ?? '5' }}" min="1">
                                                <span class="input-group-text bg-light text-muted">unidades</span>
                                            </div>
                                            <small class="text-muted">Valor sugerido al crear nuevos productos</small>
                                        </div>

                                        <div class="col-12">
                                            <label class="form-label text-muted small fw-bold">Dirección Comercial</label>
                                            <input type="text" name="direccion_empresa" class="form-control" 
                                                   value="{{ $configuraciones['direccion_empresa'] ?? '' }}" placeholder="Ej. Av. Principal #123, Zona Central">
                                        </div>

                                        <div class="col-12">
                                            <label class="form-label text-muted small fw-bold">Pie de Ticket / Mensaje de Agradecimiento</label>
                                            <textarea name="pie_ticket" class="form-control" rows="2" 
                                                      placeholder="Ej. ¡Gracias por su compra! Revise su mercadería antes de retirarse.">{{ $configuraciones['pie_ticket'] ?? '¡Gracias por su preferencia!' }}</textarea>
                                        </div>
                                    </div>

                                    <div class="mt-4 pt-3 border-top text-end">
                                        <button type="submit" class="btn btn-primary fw-bold px-4 py-2 shadow-sm">
                                            <i class="bi bi-save me-1"></i> Guardar Ajustes del Negocio
                                        </button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            @if($modalidadPeruActiva)
            <!-- ======================================================== -->
            <!-- PESTAÑA 6: FACTURACIÓN ELECTRÓNICA Y SUNAT (UBL 2.1)     -->
            <!-- ======================================================== -->
            <div class="tab-pane fade" id="tab-fiscal" role="tabpanel">
                <div class="row g-4">
                    
                    <!-- Formulario Principal Fiscal -->
                    <div class="col-12 col-xl-8">
                        <form action="{{ route('configuracion.fiscal') }}" method="POST" enctype="multipart/form-data">
                            @csrf

                            <!-- BANNER DE ENTORNO ACTIVO -->
                            <div class="card border-0 shadow-sm rounded-4 mb-4 overflow-hidden" 
                                 style="background: linear-gradient(135deg, {{ $configFiscal->esModoSimulado() ? '#0284c7' : ($configFiscal->esModoBeta() ? '#0369a1' : '#b45309') }} 0%, #0b1a2d 100%);">
                                <div class="card-body p-4 text-white">
                                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
                                        <div>
                                            <div class="badge bg-white text-dark fw-bold mb-1 px-3 py-1 text-uppercase" style="letter-spacing: 0.5px;">
                                                Modo Actual: {{ $configFiscal->sunat_entorno }}
                                            </div>
                                            <h5 class="fw-bold mb-0">Facturación Electrónica SUNAT (UBL 2.1)</h5>
                                                <small style="color: #cbd5e1;">
                                                    @if($configFiscal->esModoSimulado())
                                                        <i class="bi bi-info-circle me-1"></i> Emisión simulada activa: genera XML, calcula Hash y QR válido para pruebas locales sin requerir credenciales reales.
                                                    @elseif($configFiscal->esModoBeta())
                                                        <i class="bi bi-lightning-charge me-1"></i> Conectado al entorno de pruebas BETA de SUNAT (WebService oficial homologado).
                                                    @else
                                                        <i class="bi bi-exclamation-triangle me-1"></i> Entorno de PRODUCCIÓN: comprobantes oficiales con validez tributaria ante SUNAT.
                                                    @endif
                                                </small>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- CARD 1: REGLAS DE NEGOCIO Y "DOS MUNDOS" -->
                            <div class="card border-0 shadow-sm rounded-4 mb-4">
                                <div class="card-header bg-white py-3 px-4 border-0">
                                    <h6 class="fw-bold m-0 text-dark">
                                        <i class="bi bi-toggles me-2 text-primary"></i> 1. Modo de Operación y Régimen Tributario
                                    </h6>
                                    <small class="text-muted">Configura si tu negocio desglosa IGV y los tipos de comprobantes autorizados</small>
                                </div>
                                <div class="card-body px-4 pb-4 pt-1">
                                    <div class="row g-3">
                                        
                                        <!-- Entorno SUNAT -->
                                        <div class="col-12 col-md-5">
                                            <label class="form-label text-dark fw-bold small">Entorno de Emisión *</label>
                                            <select name="sunat_entorno" class="form-select fw-semibold" required>
                                                <option value="SIMULADO" {{ $configFiscal->sunat_entorno === 'SIMULADO' ? 'selected' : '' }}>
                                                    SIMULADO (Recomendado para pruebas sin certificado)
                                                </option>
                                                <option value="BETA" {{ $configFiscal->sunat_entorno === 'BETA' ? 'selected' : '' }}>
                                                    BETA SUNAT (Pruebas con Servidor Oficial)
                                                </option>
                                                <option value="PRODUCCION" {{ $configFiscal->sunat_entorno === 'PRODUCCION' ? 'selected' : '' }}>
                                                    PRODUCCIÓN (Validez tributaria real)
                                                </option>
                                            </select>
                                        </div>

                                        <!-- Régimen Tributario -->
                                        <div class="col-12 col-md-5">
                                            <label class="form-label text-dark fw-bold small">Régimen Tributario *</label>
                                            <select name="regimen_tributario" class="form-select fw-semibold" required>
                                                <option value="NRUS" {{ $configFiscal->regimen_tributario === 'NRUS' ? 'selected' : '' }}>
                                                    NRUS (Nuevo RUS - Persona Natural / Sin IGV)
                                                </option>
                                                <option value="RER" {{ $configFiscal->regimen_tributario === 'RER' ? 'selected' : '' }}>
                                                    RER (Régimen Especial de Renta)
                                                </option>
                                                <option value="RMT" {{ $configFiscal->regimen_tributario === 'RMT' ? 'selected' : '' }}>
                                                    RMT (Régimen MYPE Tributario)
                                                </option>
                                                <option value="RG" {{ $configFiscal->regimen_tributario === 'RG' ? 'selected' : '' }}>
                                                    RG (Régimen General)
                                                </option>
                                            </select>
                                        </div>

                                        <!-- Porcentaje IGV -->
                                        <div class="col-12 col-md-2">
                                            <label class="form-label text-dark fw-bold small">IGV / IVA (%)</label>
                                            <input type="number" step="0.01" min="0" max="50" name="porcentaje_igv"
                                                   class="form-control fw-bold text-center"
                                                   value="{{ number_format(floatval($configFiscal->porcentaje_igv ?? 18), 2, '.', '') }}">
                                        </div>

                                        <!-- Switches de Comprobantes ("Dos Mundos") -->
                                        <div class="col-12 pt-2">
                                            <div class="p-3 bg-light rounded-3 border">
                                                <div class="row g-3">
                                                    
                                                    <!-- Switch Facturas -->
                                                    <div class="col-12 col-md-6">
                                                        <div class="form-check form-switch">
                                                            <input class="form-check-input" type="checkbox" role="switch" id="switchPermiteFacturas" name="permite_facturas" value="1" {{ $configFiscal->permite_facturas ? 'checked' : '' }}>
                                                            <label class="form-check-label fw-bold text-dark small" for="switchPermiteFacturas">
                                                                Habilitar Facturas Electrónicas (F001)
                                                            </label>
                                                        </div>
                                                        <small class="text-muted d-block ps-4" style="font-size: 0.8125rem;">
                                                            Permite emitir facturas con RUC de 11 dígitos. Mantén apagado si operas como Persona Natural o solo emites Boletas.
                                                        </small>
                                                    </div>

                                                    <!-- Switch Desglose IGV -->
                                                    <div class="col-12 col-md-6">
                                                        <div class="form-check form-switch">
                                                            <input class="form-check-input" type="checkbox" role="switch" id="switchAplicaIgv" name="aplica_igv" value="1" {{ $configFiscal->aplica_igv ? 'checked' : '' }}>
                                                            <label class="form-check-label fw-bold text-dark small" for="switchAplicaIgv">
                                                                Desglosar 18% de IGV (Op. Gravadas)
                                                            </label>
                                                        </div>
                                                        <small class="text-muted d-block ps-4" style="font-size: 0.8125rem;">
                                                            Si está activo, separa Op. Gravada + IGV (18%). Si está inactivo, el comprobante se emite por el total sin desglose (NRUS).
                                                        </small>
                                                    </div>

                                                    <!-- Switch Boletas -->
                                                    <div class="col-12 col-md-6">
                                                        <div class="form-check form-switch">
                                                            <input class="form-check-input" type="checkbox" role="switch" id="switchPermiteBoletas" name="permite_boletas" value="1" {{ $configFiscal->permite_boletas ? 'checked' : '' }}>
                                                            <label class="form-check-label fw-bold text-dark small" for="switchPermiteBoletas">
                                                                Habilitar Boletas de Venta (B001)
                                                            </label>
                                                        </div>
                                                        <small class="text-muted d-block ps-4" style="font-size: 0.8125rem;">
                                                            Comprobantes oficiales para consumidores finales.
                                                        </small>
                                                    </div>

                                                    <!-- Switch Notas de Venta -->
                                                    <div class="col-12 col-md-6">
                                                        <div class="form-check form-switch">
                                                            <input class="form-check-input" type="checkbox" role="switch" id="switchPermiteNotas" name="permite_notas_venta" value="1" {{ $configFiscal->permite_notas_venta ? 'checked' : '' }}>
                                                            <label class="form-check-label fw-bold text-dark small" for="switchPermiteNotas">
                                                                Habilitar Notas de Venta internas (T001)
                                                            </label>
                                                        </div>
                                                        <small class="text-muted d-block ps-4" style="font-size: 0.8125rem;">
                                                            Documento interno sin valor tributario para despachos rápidos.
                                                        </small>
                                                    </div>

                                                </div>
                                            </div>
                                        </div>

                                    </div>
                                </div>
                            </div>

                            <!-- CARD 2: DATOS FISCALES DEL EMISOR -->
                            <div class="card border-0 shadow-sm rounded-4 mb-4">
                                <div class="card-header bg-white py-3 px-4 border-0">
                                    <h6 class="fw-bold m-0 text-dark">
                                        <i class="bi bi-building me-2 text-primary"></i> 2. Datos del Emisor ante SUNAT
                                    </h6>
                                    <small class="text-muted">Identificación tributaria que aparecerá en los comprobantes y XML</small>
                                </div>
                                <div class="card-body px-4 pb-4 pt-1">
                                    <div class="row g-3">
                                        <div class="col-12 col-md-4">
                                            <label class="form-label text-dark fw-bold small">RUC del Negocio *</label>
                                            <input type="text" name="ruc" class="form-control fw-bold" value="{{ $configFiscal->ruc }}" maxlength="11" placeholder="Ej. 20123456789" required>
                                        </div>
                                        <div class="col-12 col-md-8">
                                            <label class="form-label text-dark fw-bold small">Razón Social Oficial *</label>
                                            <input type="text" name="razon_social" class="form-control fw-bold" value="{{ $configFiscal->razon_social }}" placeholder="Ej. DISTRIBUIDORA GUADALUPE S.A.C." required>
                                        </div>
                                        <div class="col-12 col-md-6">
                                            <label class="form-label text-dark fw-bold small">Nombre Comercial</label>
                                            <input type="text" name="nombre_comercial" class="form-control" value="{{ $configFiscal->nombre_comercial }}" placeholder="Ej. Distribuidora Guadalupe">
                                        </div>
                                        <div class="col-12 col-md-6">
                                            <label class="form-label text-dark fw-bold small">Dirección Fiscal</label>
                                            <input type="text" name="direccion_fiscal" class="form-control" value="{{ $configFiscal->direccion_fiscal }}" placeholder="Ej. Av. Principal 123 - Tacna">
                                        </div>
                                        <div class="col-6 col-md-4">
                                            <label class="form-label text-dark fw-bold small">Ubigeo (6 dígitos)</label>
                                            <input type="text" name="ubigeo" class="form-control" value="{{ $configFiscal->ubigeo }}" maxlength="6" placeholder="Ej. 230101">
                                        </div>
                                        <div class="col-6 col-md-4">
                                            <label class="form-label text-dark fw-bold small">Cód. Establecimiento</label>
                                            <input type="text" name="codigo_establecimiento" class="form-control" value="{{ $configFiscal->codigo_establecimiento }}" maxlength="4" placeholder="0000">
                                        </div>
                                        <div class="col-12 col-md-4">
                                            <label class="form-label text-dark fw-bold small">Teléfono / Celular</label>
                                            <input type="text" name="telefono" class="form-control" value="{{ $configFiscal->telefono }}" placeholder="987654321">
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- CARD 3: CREDENCIALES SOL Y CERTIFICADO DIGITAL -->
                            <div class="card border-0 shadow-sm rounded-4 mb-4">
                                <div class="card-header bg-white py-3 px-4 border-0">
                                    <h6 class="fw-bold m-0 text-dark">
                                        <i class="bi bi-key-fill me-2 text-primary"></i> 3. Credenciales SOL y Certificado Digital
                                    </h6>
                                    <small class="text-muted">Se utilizan únicamente cuando cambies a modo BETA o PRODUCCIÓN</small>
                                </div>
                                <div class="card-body px-4 pb-4 pt-1">
                                    <div class="row g-3">
                                        <div class="col-12 col-md-6">
                                            <label class="form-label text-dark fw-bold small">Usuario Secundario SOL</label>
                                            <input type="text" name="sunat_usuario_sol" class="form-control fw-semibold" value="{{ $configFiscal->sunat_usuario_sol }}" placeholder="Ej. MODDATOS">
                                            <small class="text-muted" style="font-size: 0.78125rem;">En Beta SUNAT usa MODDATOS</small>
                                        </div>
                                        <div class="col-12 col-md-6">
                                            <label class="form-label text-dark fw-bold small">Clave SOL</label>
                                            <input type="password" name="sunat_clave_sol" class="form-control fw-semibold" placeholder="{{ $configFiscal->sunat_clave_sol ? '•••••••••• (Registrada)' : 'Contraseña SOL' }}">
                                            <small class="text-muted" style="font-size: 0.78125rem;">En Beta SUNAT usa moddatos</small>
                                        </div>
                                        <div class="col-12 col-md-6">
                                            <label class="form-label text-dark fw-bold small">Certificado Digital (.p12 / .pfx)</label>
                                            <input type="file" name="certificado" class="form-control" accept=".p12,.pfx,.bin">
                                            @if($configFiscal->certificado_path)
                                                <div class="mt-1">
                                                    <span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25 px-2 py-1">
                                                        <i class="bi bi-file-earmark-check-fill me-1"></i> Certificado cargado en sistema
                                                    </span>
                                                </div>
                                            @else
                                                <small class="text-muted" style="font-size: 0.78125rem;">No necesario en modo SIMULADO</small>
                                            @endif
                                        </div>
                                        <div class="col-12 col-md-6">
                                            <label class="form-label text-dark fw-bold small">Contraseña del Certificado</label>
                                            <input type="password" name="certificado_clave" class="form-control fw-semibold" placeholder="{{ $configFiscal->certificado_clave ? '•••••••••• (Registrada)' : 'Clave del .p12' }}">
                                        </div>
                                    </div>

                                    <div class="mt-4 pt-3 border-top text-end">
                                        <button type="submit" class="btn btn-primary fw-bold px-4 py-2 shadow-sm">
                                            <i class="bi bi-save me-1"></i> Guardar Configuración Fiscal
                                        </button>
                                    </div>
                                </div>
                            </div>

                        </form>
                    </div>

                    <!-- Columna Lateral: Series y Correlativos -->
                    <div class="col-12 col-xl-4">
                        <div class="card border-0 shadow-sm rounded-4 sticky-top" style="top: 20px;">
                            <div class="card-header bg-white py-3 px-4 border-0 d-flex align-items-center justify-content-between">
                                <div>
                                    <h6 class="fw-bold m-0 text-dark">
                                        <i class="bi bi-123 me-2 text-primary"></i> Series y Correlativos
                                    </h6>
                                    <small class="text-muted">Control transaccional concurrente</small>
                                </div>
                            </div>
                            <div class="card-body p-3">
                                
                                @foreach($seriesComprobantes as $serie)
                                <div class="p-3 bg-light rounded-3 border mb-3">
                                    <form action="{{ route('configuracion.series', $serie->id) }}" method="POST">
                                        @csrf @method('PUT')
                                        <div class="d-flex align-items-center justify-content-between mb-2">
                                            <div>
                                                <span class="badge {{ $serie->tipo_documento === 'T' ? 'bg-secondary' : ($serie->tipo_documento === '03' ? 'bg-primary' : 'bg-dark') }} px-2 py-1">
                                                    {{ $serie->descripcion }}
                                                </span>
                                            </div>
                                            <div class="form-check form-switch m-0">
                                                <input class="form-check-input" type="checkbox" name="activo" value="1" {{ $serie->activo ? 'checked' : '' }} onchange="this.form.submit()">
                                            </div>
                                        </div>

                                        <div class="row g-2">
                                            <div class="col-5">
                                                <label class="text-muted small fw-bold" style="font-size: 0.78125rem;">SERIE:</label>
                                                <input type="text" name="serie" class="form-control form-control-sm fw-bold font-monospace" value="{{ $serie->serie }}" maxlength="10" required>
                                            </div>
                                            <div class="col-7">
                                                <label class="text-muted small fw-bold" style="font-size: 0.78125rem;">CORRELATIVO ACTUAL:</label>
                                                <input type="number" name="correlativo_actual" class="form-control form-control-sm fw-bold" value="{{ $serie->correlativo_actual }}" min="0" required>
                                            </div>
                                        </div>

                                        <div class="mt-2 text-end">
                                            <button type="submit" class="btn btn-xs btn-outline-primary fw-semibold py-1 px-3" style="font-size: 0.78125rem;">
                                                <i class="bi bi-arrow-repeat me-1"></i> Actualizar Serie
                                            </button>
                                        </div>
                                    </form>
                                </div>
                                @endforeach

                                <div class="p-3 bg-primary bg-opacity-10 rounded-3 text-primary" style="font-size: 0.78rem;">
                                    <i class="bi bi-shield-lock-fill me-1"></i>
                                    <strong>Protección Concurrente:</strong> Cada venta incrementa el correlativo mediante candado atómico (`lockForUpdate`), previniendo saltos o duplicidades.
                                </div>

                            </div>
                        </div>
                    </div>

                </div>
            </div>
            @endif

        </div>
    </div>
</div>

<!-- ======================================================== -->
<!-- MODALES: FUERA DE LAS TABLAS PARA EVITAR CONFLICTOS HTML -->
<!-- ======================================================== -->

<!-- 1. MODAL: ADMINISTRACIÓN MASIVA DE CATEGORÍAS -->
<div class="modal fade" id="modalAsignacionMasiva" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <form action="/configuracion/categorias/asignar-masivo" method="POST" class="modal-content">
            @csrf
            <div class="modal-header">
                <div>
                    <h5 class="modal-title"><i class="bi bi-grid-3x3-gap-fill me-2"></i>Administración Masiva de Categorías</h5>
                    <small>Organiza, reasigna o desvincula productos por lote rápidamente</small>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>

            <div class="modal-body">
                
                <!-- PASO 1: CATEGORÍA DESTINO O ACCIÓN -->
                <div class="card border border-primary border-opacity-20 rounded-4 mb-3 p-3 shadow-sm paso-1-card" style="background: linear-gradient(180deg, #f8fafc 0%, #ffffff 100%);">
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                        <label class="form-label fw-bold text-dark m-0 d-flex align-items-center gap-2">
                            <span class="badge bg-primary text-white rounded-circle p-1 d-inline-flex align-items-center justify-content-center" style="width: 22px; height: 22px; font-size: 0.78rem;">1</span>
                            <span style="font-size: 0.94rem;">Selecciona la Categoría de Destino</span>
                        </label>
                        <span class="badge bg-light text-secondary border px-2 py-0.5 rounded-pill" style="font-size: 0.78125rem;">
                            Opcional si vas a Quitar
                        </span>
                    </div>

                    <div class="input-group shadow-sm" style="border-radius: 12px;">
                        <span class="input-group-text bg-white border-end-0 text-primary px-3" style="border-color: #cbd5e1; border-top-left-radius: 12px; border-bottom-left-radius: 12px;">
                            <i class="bi bi-folder2-open fs-5"></i>
                        </span>
                        <select name="id_categoria" id="selectCategoriaDestino" class="form-select fw-bold border-start-0 select-masivo-cat" style="border-color: #cbd5e1; border-top-right-radius: 12px; border-bottom-right-radius: 12px; font-size: 0.92rem; color: #1e293b; background-color: #ffffff; cursor: pointer; min-height: 42px;">
                            <option value="" selected>-- Elige una categoría de la lista --</option>
                            <option value="sin_categoria" class="text-danger fw-bold" style="padding: 8px; font-weight: 700;">Quitar categoría (Dejar como "Sin Categoría")</option>
                            <optgroup label="Categorías Disponibles" style="font-weight: 700; color: #0284c7; padding: 4px;">
                                @foreach($categorias as $cat)
                                    <option value="{{ $cat->id }}" style="color: #1e293b; font-weight: 500; padding: 6px 8px;">
                                        📁 {{ $cat->nombre }} ({{ $cat->productos_count }} prod.)
                                    </option>
                                @endforeach
                            </optgroup>
                        </select>
                    </div>

                    <div class="d-flex align-items-center gap-2 mt-2 p-2 px-2.5 rounded-3 info-banner-paso1" style="background: rgba(2, 132, 199, 0.06); border: 1px solid rgba(2, 132, 199, 0.15); font-size: 0.8125rem; color: #0284c7;">
                        <i class="bi bi-info-circle-fill fs-6 flex-shrink-0"></i>
                        <span>Para asignar, selecciona la categoría arriba. Si deseas quitar la categoría a los productos seleccionados, pulsa el botón rojo inferior.</span>
                    </div>
                </div>

                <!-- PASO 2: FILTROS Y SELECCIÓN DE PRODUCTOS -->
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                    <label class="form-label fw-bold text-dark m-0 d-flex align-items-center gap-2">
                        <span class="badge bg-primary text-white rounded-circle p-1 d-inline-flex align-items-center justify-content-center" style="width: 22px; height: 22px; font-size: 0.78rem;">2</span>
                        <span style="font-size: 0.94rem;">Marca los Productos a Actualizar</span>
                    </label>
                    <span id="badgeConteoSeleccionados" class="badge bg-primary px-2.5 py-1 rounded-pill fw-bold shadow-sm" style="font-size: 0.80rem;">
                        0 seleccionados
                    </span>
                </div>

                <!-- Buscador y filtro en vivo dentro del modal -->
                <div class="row g-2 mb-2.5">
                    <div class="col-12 col-md-7">
                        <div class="input-group shadow-none" style="min-height: 38px;">
                            <span class="input-group-text bg-white border-end-0 text-muted px-2.5" style="border-radius: 8px 0 0 8px; border-color: #cbd5e1;"><i class="bi bi-search"></i></span>
                            <input type="text" id="buscadorMasivoProd" class="form-control border-start-0" placeholder="Buscar por nombre o código..." style="border-radius: 0 8px 8px 0; border-color: #cbd5e1; font-size: 0.88rem;">
                        </div>
                    </div>
                    <div class="col-12 col-md-5">
                        <select id="filtroCategoriaActualMasivo" class="form-select shadow-none" style="min-height: 38px; border-radius: 8px; border-color: #cbd5e1; font-size: 0.86rem;">
                            <option value="todos">Todos los productos ({{ count($productos) }})</option>
                            <option value="sin_cat">Solo sin categoría ({{ $productos->whereNull('id_categoria')->count() }})</option>
                            @foreach($categorias as $cat)
                                <option value="{{ $cat->id }}">De: {{ $cat->nombre }} ({{ $cat->productos_count }})</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <!-- Botones rápidos de selección con layout anti-solapamiento -->
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2 pb-1">
                    <div class="d-flex gap-1.5">
                        <button type="button" class="btn btn-sm btn-outline-primary fw-bold px-2.5 py-1 rounded-2 d-inline-flex align-items-center gap-1 shadow-none" id="btnMarcarVisibles" style="font-size: 0.78rem;">
                            <i class="bi bi-check-all fs-6"></i> <span>Marcar visibles</span>
                        </button>
                        <button type="button" class="btn btn-sm btn-outline-secondary fw-semibold px-2.5 py-1 rounded-2 d-inline-flex align-items-center gap-1 shadow-none" id="btnDesmarcarTodosMasivo" style="font-size: 0.78rem;">
                            <i class="bi bi-x-circle"></i> <span>Desmarcar todos</span>
                        </button>
                    </div>
                    <div class="text-muted small fw-semibold text-end" id="txtTotalVisiblesMasivo" style="font-size: 0.78rem;">
                        Mostrando <strong class="text-dark">{{ count($productos) }}</strong> producto(s)
                    </div>
                </div>

                <!-- Tabla de productos con scroll vertical -->
                <div class="tabla-scroll-masivo">
                    <table class="table table-hover table-masiva m-0">
                        <thead class="sticky-top">
                            <tr>
                                <th style="width: 40px;" class="text-center">
                                    <i class="bi bi-check2"></i>
                                </th>
                                <th style="width: 100px;">CÓDIGO</th>
                                <th>PRODUCTO</th>
                                <th style="width: 130px;">CATEGORÍA ACTUAL</th>
                                <th style="width: 70px;" class="text-center">STOCK</th>
                            </tr>
                        </thead>
                        <tbody id="tbodyProductosMasivo">
                            @forelse($productos as $prod)
                            <tr class="fila-prod-masiva" 
                                data-id="{{ $prod->id }}" 
                                data-cat="{{ $prod->id_categoria ?? '0' }}" 
                                data-texto="{{ strtolower($prod->codigo . ' ' . $prod->nombre) }}"
                                onclick="toggleCheckFila(event, 'checkProd{{ $prod->id }}')">
                                <td class="text-center">
                                    <input type="checkbox" name="productos_ids[]" value="{{ $prod->id }}" id="checkProd{{ $prod->id }}" class="form-check-input check-prod-item" style="cursor: pointer; width: 1.15rem; height: 1.15rem;">
                                </td>
                                <td class="small fw-bold text-secondary prod-code">{{ $prod->codigo }}</td>
                                <td class="fw-bold text-dark prod-name">{{ $prod->nombre }}</td>
                                <td>
                                    @if($prod->categoria)
                                        <span class="badge bg-primary bg-opacity-10 text-primary border border-primary border-opacity-25 cat-badge">{{ $prod->categoria->nombre }}</span>
                                    @else
                                        <span class="badge bg-warning bg-opacity-25 text-dark cat-badge"><i class="bi bi-question-circle"></i> Sin Categoría</span>
                                    @endif
                                </td>
                                <td class="text-center small fw-bold">{{ $prod->stock }}</td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="5" class="text-center py-4 text-muted">No hay productos registrados en el inventario.</td>
                            </tr>
                            @endforelse
                            <tr style="height: 25px; border: none; background: transparent;">
                                <td colspan="5" style="border: none; padding: 10px;" class="text-center text-muted small fst-italic">
                                    Fin de la lista de productos
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <!-- Barra informativa inferior con guía de scroll (visible solo en desktop para ahorrar espacio en móvil) -->
                <div class="bg-light p-2 px-3 border border-top-0 rounded-bottom d-none d-md-flex justify-content-between align-items-center small text-muted">
                    <div>
                        <i class="bi bi-mouse-fill text-primary me-1"></i> 
                        <strong>Desplaza la barra lateral azul</strong> hacia abajo para ver y marcar todos los productos.
                    </div>
                    <div class="badge bg-secondary text-white px-2 py-1">
                        <i class="bi bi-arrows-vertical me-1"></i> Desplazamiento activo
                    </div>
                </div>

            </div>

            <div class="modal-footer d-flex justify-content-between align-items-center">
                <div>
                    <button type="button" class="btn btn-modal-cancel" data-bs-dismiss="modal">Cancelar</button>
                </div>
                <div class="d-flex align-items-center gap-2">
                    <!-- Botón Quitar Categoría -->
                    <button type="submit" name="accion" value="quitar" class="btn btn-outline-danger fw-bold px-3 py-2 d-inline-flex align-items-center justify-content-center" id="btnQuitarMasivo" onclick="return validarAccionMasiva('quitar');">
                        <i class="bi bi-folder-x me-1.5"></i> Quitar de Categoría ("Sin Categoría")
                    </button>

                    <!-- Botón Asignar Categoría -->
                    <button type="submit" name="accion" value="asignar" class="btn btn-primary fw-bold px-4 py-2 shadow-sm d-inline-flex align-items-center justify-content-center" id="btnGuardarMasivo" onclick="return validarAccionMasiva('asignar');">
                        <i class="bi bi-folder-check me-1.5"></i> Asignar a Categoría
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- 2. MODALES DE CATEGORÍAS (EDITAR Y ELIMINAR) -->
@foreach($categorias as $cat)
    <!-- Modal Editar Categoría -->
    <div class="modal fade" id="modalEditarCat{{ $cat->id }}" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <form action="/configuracion/categorias/{{ $cat->id }}" method="POST" class="modal-content">
                @csrf @method('PUT')
                <div class="modal-header">
                    <h5 class="modal-title"><i class="bi bi-pencil-square me-2"></i>Editar Categoría</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Nombre de la Categoría *</label>
                        <input type="text" name="nombre" class="form-control text-uppercase fw-bold" value="{{ $cat->nombre }}" required>
                    </div>
                    <div class="mb-0">
                        <label class="form-label">Descripción</label>
                        <textarea name="descripcion" class="form-control" rows="2">{{ $cat->descripcion }}</textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-modal-cancel" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-primary fw-bold px-4">Actualizar</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Eliminar Categoría -->
    <div class="modal fade" id="modalEliminarCat{{ $cat->id }}" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-sm">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="bi bi-trash3 me-2"></i>¿Eliminar Categoría?</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <form action="/configuracion/categorias/{{ $cat->id }}" method="POST">
                    @csrf @method('DELETE')
                    <div class="modal-body text-center">
                        <i class="bi bi-exclamation-circle text-danger mb-3 d-block" style="font-size: 2.5rem;"></i>
                        <p class="text-muted mb-0">Se eliminará la categoría <strong>"{{ $cat->nombre }}"</strong>. Esta acción no se puede deshacer.</p>
                    </div>
                    <div class="modal-footer justify-content-between">
                        <button type="button" class="btn btn-modal-cancel" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-danger fw-bold px-4">Eliminar</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endforeach

<!-- 3. MODALES DE MARCAS (EDITAR Y ELIMINAR) -->
@foreach($marcas as $marca)
    <!-- Modal Editar Marca -->
    <div class="modal fade" id="editarMarca{{ $marca->id }}" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-sm">
            <div class="modal-content">
                <form action="/configuracion/marcas/{{ $marca->id }}" method="POST">
                    @csrf @method('PUT')
                    <div class="modal-header">
                        <h5 class="modal-title"><i class="bi bi-pencil-fill me-2"></i>Editar Marca</h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                    </div>
                    <div class="modal-body">
                        <label class="form-label">Nombre de la Marca *</label>
                        <input type="text" name="nombre" class="form-control text-uppercase fw-bold" value="{{ $marca->nombre }}" required>
                    </div>
                    <div class="modal-footer justify-content-between">
                        <button type="button" class="btn btn-modal-cancel" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-primary fw-bold px-4">Actualizar</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal Eliminar Marca -->
    <div class="modal fade" id="eliminarMarca{{ $marca->id }}" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-sm">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="bi bi-trash3 me-2"></i>¿Eliminar Marca?</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <form action="/configuracion/marcas/{{ $marca->id }}" method="POST">
                    @csrf @method('DELETE')
                    <div class="modal-body text-center">
                        <i class="bi bi-exclamation-circle text-danger mb-3 d-block" style="font-size: 2.5rem;"></i>
                        <p class="text-muted mb-0">Se eliminará la marca <strong>"{{ $marca->nombre }}"</strong>.</p>
                    </div>
                    <div class="modal-footer justify-content-between">
                        <button type="button" class="btn btn-modal-cancel" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-danger fw-bold px-4">Eliminar</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endforeach

<!-- 4. MODALES DE UNIDADES (EDITAR Y ELIMINAR) -->
@foreach($unidades as $unidad)
    <!-- Modal Editar Unidad -->
    <div class="modal fade" id="editarUnidad{{ $unidad->id }}" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-sm">
            <div class="modal-content">
                <form action="/configuracion/unidades/{{ $unidad->id }}" method="POST">
                    @csrf @method('PUT')
                    <div class="modal-header">
                        <h5 class="modal-title"><i class="bi bi-pencil-fill me-2"></i>Editar Unidad</h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                    </div>
                    <div class="modal-body">
                        <label class="form-label">Nombre de la Unidad *</label>
                        <input type="text" name="nombre" class="form-control fw-bold" value="{{ $unidad->nombre }}" required>
                    </div>
                    <div class="modal-footer justify-content-between">
                        <button type="button" class="btn btn-modal-cancel" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-primary fw-bold px-4">Actualizar</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal Eliminar Unidad -->
    <div class="modal fade" id="eliminarUnidad{{ $unidad->id }}" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-sm">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="bi bi-trash3 me-2"></i>¿Eliminar Unidad?</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <form action="/configuracion/unidades/{{ $unidad->id }}" method="POST">
                    @csrf @method('DELETE')
                    <div class="modal-body text-center">
                        <i class="bi bi-exclamation-circle text-danger mb-3 d-block" style="font-size: 2.5rem;"></i>
                        <p class="text-muted mb-0">Se eliminará la unidad <strong>"{{ $unidad->nombre }}"</strong>.</p>
                    </div>
                    <div class="modal-footer justify-content-between">
                        <button type="button" class="btn btn-modal-cancel" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-danger fw-bold px-4">Eliminar</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endforeach

<script>
// Función para marcar checkbox al hacer clic en la fila
function toggleCheckFila(event, checkId) {
    if (event.target.tagName.toLowerCase() === 'input') return;
    const check = document.getElementById(checkId);
    if (check) {
        check.checked = !check.checked;
        actualizarConteoMasivo();
    }
}

// Abrir modal masivo con categoría pre-seleccionada
function abrirAsignacionParaCategoria(idCat) {
    const select = document.getElementById('selectCategoriaDestino');
    if (select) select.value = idCat;
    const modalEl = document.getElementById('modalAsignacionMasiva');
    if (modalEl) {
        const modal = bootstrap.Modal.getOrCreateInstance(modalEl);
        modal.show();
    }
}

function actualizarConteoMasivo() {
    const checks = document.querySelectorAll('.check-prod-item:checked');
    const badge = document.getElementById('badgeConteoSeleccionados');
    if (badge) {
        badge.textContent = `${checks.length} seleccionado(s)`;
    }
}

// Validación antes de enviar formulario masivo
function validarAccionMasiva(tipo) {
    const seleccionados = document.querySelectorAll('.check-prod-item:checked');
    if (seleccionados.length === 0) {
        alert('Por favor selecciona al menos un producto de la lista marcando su casilla.');
        return false;
    }

    if (tipo === 'asignar') {
        const selectCat = document.getElementById('selectCategoriaDestino');
        if (!selectCat || !selectCat.value) {
            alert('Por favor selecciona la Categoría de Destino en el Paso 1.');
            if (selectCat) selectCat.focus();
            return false;
        }
    }

    if (tipo === 'quitar') {
        return confirm(`¿Estás seguro de quitar la categoría a los ${seleccionados.length} producto(s) seleccionados? Quedarán desvinculados como "Sin Categoría".`);
    }

    return true;
}

document.addEventListener('DOMContentLoaded', function() {
    // 1. Recordar pestaña activa
    const activeTabKey = 'configuracion_active_tab';
    const savedTab = localStorage.getItem(activeTabKey);
    if (savedTab) {
        const tabEl = document.querySelector(`button[data-bs-target="${savedTab}"]`);
        if (tabEl) {
            const tabInstance = bootstrap.Tab.getOrCreateInstance(tabEl);
            tabInstance.show();
        }
    }

    const tabButtons = document.querySelectorAll('#configTabs button[data-bs-toggle="tab"]');
    tabButtons.forEach(btn => {
        btn.addEventListener('shown.bs.tab', function(e) {
            const target = e.target.getAttribute('data-bs-target');
            localStorage.setItem(activeTabKey, target);
        });
    });

    // 2. Lógica de Filtrado y Selección Masiva
    const buscadorMasivo = document.getElementById('buscadorMasivoProd');
    const filtroCatMasivo = document.getElementById('filtroCategoriaActualMasivo');
    const filasMasivas = document.querySelectorAll('.fila-prod-masiva');
    const txtTotalVisibles = document.getElementById('txtTotalVisiblesMasivo');
    const checksItems = document.querySelectorAll('.check-prod-item');

    function filtrarProductosMasivo() {
        const query = buscadorMasivo ? buscadorMasivo.value.toLowerCase().trim() : '';
        const catFiltro = filtroCatMasivo ? filtroCatMasivo.value : 'todos';
        const palabras = query.split(/\s+/).filter(Boolean);
        let visibles = 0;

        filasMasivas.forEach(fila => {
            const texto = (fila.getAttribute('data-texto') || '').toLowerCase();
            const catId = fila.getAttribute('data-cat') || '0';

            const matchTexto = palabras.length === 0 || palabras.every(p => texto.includes(p));
            let matchCat = true;
            if (catFiltro === 'sin_cat') {
                matchCat = (catId === '0' || catId === '');
            } else if (catFiltro !== 'todos') {
                matchCat = (catId === catFiltro);
            }

            if (matchTexto && matchCat) {
                fila.style.display = '';
                visibles++;
            } else {
                fila.style.display = 'none';
            }
        });

        if (txtTotalVisibles) {
            txtTotalVisibles.textContent = `Mostrando ${visibles} producto(s)`;
        }
    }

    if (buscadorMasivo) buscadorMasivo.addEventListener('input', filtrarProductosMasivo);
    if (filtroCatMasivo) filtroCatMasivo.addEventListener('change', filtrarProductosMasivo);

    // Botón Marcar Visibles
    const btnMarcarVisibles = document.getElementById('btnMarcarVisibles');
    if (btnMarcarVisibles) {
        btnMarcarVisibles.addEventListener('click', function() {
            filasMasivas.forEach(fila => {
                if (fila.style.display !== 'none') {
                    const chk = fila.querySelector('.check-prod-item');
                    if (chk) chk.checked = true;
                }
            });
            actualizarConteoMasivo();
        });
    }

    // Botón Desmarcar Todos
    const btnDesmarcar = document.getElementById('btnDesmarcarTodosMasivo');
    if (btnDesmarcar) {
        btnDesmarcar.addEventListener('click', function() {
            checksItems.forEach(chk => chk.checked = false);
            actualizarConteoMasivo();
        });
    }

    // Event listener en checks individuales
    checksItems.forEach(chk => {
        chk.addEventListener('change', actualizarConteoMasivo);
    });
});

function previewSelectedLogo(input) {
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = function(e) {
            const preview = document.getElementById('previewLogoImg');
            if (preview) {
                preview.src = e.target.result;
            }
            const info = document.getElementById('logoFileInfo');
            if (info) {
                info.classList.remove('d-none');
                info.innerHTML = `<i class="bi bi-check-circle-fill text-success me-1"></i> Seleccionado: <strong>${input.files[0].name}</strong> (${(input.files[0].size / 1024).toFixed(1)} KB)`;
            }
        };
        reader.readAsDataURL(input.files[0]);
    }
}

function cambiarMonedaGlobalRapido(pais) {
    const btnBO = document.getElementById('btnMonedaBO');
    const btnPE = document.getElementById('btnMonedaPE');
    const hidden = document.getElementById('inputPaisOperacionHidden');
    if (hidden) hidden.value = pais;

    if (btnBO && btnPE) {
        btnBO.disabled = true;
        btnPE.disabled = true;
    }

    fetch('{{ route('configuracion.moneda') }}', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'Accept': 'application/json',
            'X-CSRF-TOKEN': '{{ csrf_token() }}'
        },
        body: JSON.stringify({ pais_operacion: pais })
    })
    .then(r => r.json())
    .then(data => {
        if (data.success) {
            if (btnBO && btnPE) {
                btnBO.className = 'btn btn-sm fw-bold px-3 rounded-2 ' + (pais === 'BO' ? 'btn-primary text-white shadow-sm' : 'btn-light text-secondary border-0');
                btnPE.className = 'btn btn-sm fw-bold px-3 rounded-2 ' + (pais === 'PE' ? 'btn-primary text-white shadow-sm' : 'btn-light text-secondary border-0');
            }
            if (typeof window.mostrarAlertaFlotante === 'function') {
                window.mostrarAlertaFlotante(data.mensaje || 'Moneda actualizada.', 'success', 2500);
            }
        } else {
            if (typeof window.mostrarAlertaFlotante === 'function') {
                window.mostrarAlertaFlotante(data.message || 'No se pudo actualizar la moneda.', 'danger', 4000);
            }
        }
    })
    .catch(() => {
        if (typeof window.mostrarAlertaFlotante === 'function') {
            window.mostrarAlertaFlotante('Error de conexión al cambiar la moneda.', 'danger', 4000);
        }
    })
    .finally(() => {
        if (btnBO && btnPE) {
            btnBO.disabled = false;
            btnPE.disabled = false;
        }
    });
}
</script>
@endsection
