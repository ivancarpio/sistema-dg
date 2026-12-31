@extends('layouts.app')

@section('content')

<style>
    /* Estilos del Módulo de Productos */
    .prod-card {
        border: none !important;
        border-radius: 14px !important;
        box-shadow: 0 4px 20px rgba(0, 0, 0, 0.05) !important;
        background: #ffffff;
    }

    /* Tarjetas de estadísticas superiores */
    .stat-card-prod {
        border-radius: 14px;
        border: none;
        padding: 16px 18px;
        background: #ffffff;
        box-shadow: 0 4px 18px rgba(0,0,0,0.04);
        transition: transform 0.2s, box-shadow 0.2s;
        display: flex;
        align-items: center;
        gap: 14px;
        min-width: 0;
        height: 100%;
    }
    .stat-card-prod:hover {
        transform: translateY(-2px);
        box-shadow: 0 6px 22px rgba(0,0,0,0.07);
    }
    .stat-content-prod {
        min-width: 0;
        flex: 1;
        overflow: hidden;
    }
    .stat-icon-prod {
        width: 48px;
        height: 48px;
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.4rem;
        flex-shrink: 0;
    }
    .stat-val-prod {
        font-size: 1.45rem;
        font-weight: 800;
        color: #0f172a;
        line-height: 1.15;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }
    .stat-val-valor {
        font-size: 1.25rem;
    }
    .stat-currency {
        font-size: 0.8em;
        font-weight: 700;
        color: #6366f1;
        margin-right: 2px;
    }
    .stat-lbl-prod {
        font-size: 0.78125rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        color: #475569;
        margin-bottom: 3px;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    /* Encabezado Principal Responsive fluido */
    .header-productos {
        display: flex;
        flex-wrap: wrap;
        justify-content: space-between;
        align-items: center;
        width: 100%;
        gap: 12px 16px;
        margin-bottom: 1.25rem;
    }
    .header-prod-left {
        display: flex;
        align-items: center;
        min-width: 0;
        flex: 1 1 280px;
    }
    .header-prod-actions {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: flex-end;
        gap: 8px;
        flex: 1 1 auto;
        min-width: 0;
        max-width: 100%;
    }
    .header-prod-actions > .btn,
    .header-prod-actions .dropdown-toggle {
        min-height: 38px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        white-space: nowrap;
        border-radius: 8px;
    }

    @media (max-width: 1199.98px) {
        .header-productos {
            align-items: stretch;
        }
        .header-prod-actions {
            width: 100%;
            justify-content: flex-start;
        }
    }

    /* Responsive específico para móviles */
    @media (max-width: 767.98px) {
        .header-productos {
            flex-direction: column;
            align-items: stretch;
            gap: 10px;
        }
        .header-prod-left {
            width: 100%;
            flex-basis: auto;
        }
        .header-prod-actions {
            width: 100%;
            margin-left: 0;
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 8px;
        }
        .header-prod-actions .btn {
            width: 100%;
            justify-content: center;
            padding: 7px 8px !important;
            font-size: 0.82rem;
            white-space: normal;
        }
        /* Encabezado más compacto */
        .header-prod-left h3 { font-size: 1.1rem !important; }
        .header-prod-left small { font-size: 0.78125rem !important; }
    }

    @media (max-width: 1199.98px) {
        /* Stat cards compactas */
        .stat-card-prod {
            padding: 10px 10px;
            gap: 8px;
            border-radius: 10px;
        }
        .stat-icon-prod {
            width: 32px;
            height: 32px;
            border-radius: 8px;
            font-size: 1rem;
        }
        .stat-val-prod {
            font-size: 1rem;
        }
        .stat-val-valor {
            font-size: 0.875rem;
            letter-spacing: -0.3px;
        }
        .stat-lbl-prod {
            font-size: 0.78125rem;
            letter-spacing: 0.2px;
            margin-bottom: 1px;
        }

        /* Nombre y precios en tabla más compactos y cómodos para scroll */
        .prod-nombre { 
            font-size: 0.875rem !important; 
            font-weight: 700 !important;
            line-height: 1.25 !important;
            margin-bottom: 2px !important;
        }
        .col-nombre > div > .bg-primary.bg-opacity-10:not(.badge) {
            width: 24px !important;
            height: 24px !important;
            padding: 0 !important;
            margin-right: 6px !important;
            border-radius: 6px !important;
            display: inline-flex !important;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }
        .col-nombre .bi-box { font-size: 0.875rem !important; }
        .sub-info-prod {
            font-size: 0.78125rem !important;
            display: flex !important;
            flex-wrap: wrap !important;
            align-items: center !important;
            gap: 4px 6px !important;
            margin-top: 3px !important;
        }
        .sub-info-prod .badge {
            font-size: 0.78125rem !important;
            padding: 2px 6px !important;
            width: auto !important;
            height: auto !important;
            display: inline-flex !important;
            align-items: center !important;
            white-space: nowrap !important;
        }
        .prod-codigo { font-size: 0.78125rem !important; padding: 1.5px 5px !important; border-radius: 4px !important; }
        .prod-precio { font-size: 0.875rem !important; }
        .prod-precio-cliente { font-size: 0.875rem !important; }
        .prod-costo { font-size: 0.8125rem !important; }
        .badge-precio-cliente { font-size: 0.78125rem !important; padding: 1px 5px !important; }
        .col-stock .badge { font-size: 0.78125rem !important; padding: 2px 6px !important; }
        /* Tabla más compacta */
        .table-custom-header th {
            padding: 8px 6px !important;
            font-size: 0.78125rem !important;
            letter-spacing: 0.3px !important;
        }
        .table-custom td {
            padding: 6px 6px !important;
            font-size: 0.875rem !important;
        }

        /* Barra de búsqueda y filtros compactos en móvil */
        .prod-card.p-3 { padding: 10px 12px !important; margin-bottom: 12px !important; }
        .prod-card .row.g-3 { --bs-gutter-y: 0.5rem !important; --bs-gutter-x: 0.5rem !important; }
        .prod-card .input-group,
        .prod-card .form-select,
        .prod-card .btn-outline-secondary {
            height: 36px !important;
            font-size: 0.82rem !important;
        }
        .search-btn-left { padding: 0 12px !important; font-size: 0.85rem !important; }
        .search-input { font-size: 0.82rem !important; }
    }

    /* Tabla de productos */
    .tabla-catalogo-scroll {
        max-width: 100%;
    }
    #tablaProductos {
        width: 100%;
        min-width: 45rem;
        table-layout: fixed;
    }
    #tablaProductos col.ancho-dato { width: 11%; }
    #tablaProductos col.ancho-precio { width: 13%; }
    #tablaProductos col.ancho-costo { width: 9%; }
    #tablaProductos col.ancho-acciones { width: 6rem; }
    #tablaProductos :is(th, td) {
        overflow-wrap: anywhere;
        padding-inline: 0.5rem;
    }
    #tablaProductos :is(.badge, .prod-codigo) {
        max-width: 100%;
        white-space: normal;
        overflow-wrap: anywhere;
    }
    #tablaProductos .sub-info-prod .badge {
        white-space: normal !important;
    }
    #tablaProductos .col-nombre > .d-flex > :last-child {
        min-width: 0;
    }
    #tablaProductos .col-acciones {
        position: sticky;
        right: 0;
        z-index: 1;
        padding-inline: 0.35rem;
        border-inline-start: 1px solid #e2e8f0;
        background-color: var(--bs-table-bg, var(--bg-body));
        white-space: nowrap;
        overflow-wrap: normal;
    }
    #tablaProductos tbody tr:hover td {
        --bs-table-bg: var(--surface-subtle);
    }
    #tablaProductos .col-acciones .btn-action-icon {
        width: 2rem;
        height: 2rem;
        flex: 0 0 2rem;
        font-size: 1rem;
    }

    .table-custom-header th {
        background-color: #f8fafc !important;
        vertical-align: middle;
        font-size: 0.82rem;
        font-weight: 800;
        color: #475569;
        text-transform: uppercase;
        letter-spacing: 0.6px;
        padding: 16px 14px;
        border-bottom: 2px solid #e2e8f0 !important;
    }
    .table-custom tbody tr { 
        border-bottom: 1px solid #f1f5f9; 
        transition: background-color 0.15s; 
    }
    .table-custom tbody tr:hover { 
        background-color: #f8fafc; 
    }
    .table-custom td { 
        vertical-align: middle; 
        padding: 15px 14px; 
    }

    /* Tipografía nítida y visible */
    .prod-nombre {
        font-size: 1rem;
        font-weight: 700;
        color: #0f172a;
        letter-spacing: -0.2px;
    }
    .prod-codigo {
        font-family: monospace;
        font-size: 0.9rem;
        font-weight: 700;
        padding: 4px 10px;
        border-radius: 6px;
        background: #f1f5f9;
        color: #1e293b;
        border: 1px solid #e2e8f0;
        display: inline-block;
    }
    .prod-precio {
        font-size: 1.05rem;
        font-weight: 800;
        color: #059669;
    }
    .prod-precio-cliente {
        font-size: 1.02rem;
        font-weight: 800;
        color: #0284c7;
    }
    .badge-precio-cliente {
        background: #e0f2fe;
        color: #0369a1;
        border: 1px solid #bae6fd;
        font-size: 0.78125rem;
        font-weight: 700;
        padding: 2px 7px;
        border-radius: 9999px;
    }
    .prod-costo {
        font-size: 0.92rem;
        font-weight: 600;
        color: #475569;
    }

    /* Buscador estilizado */
    .search-btn-left {
        background: linear-gradient(135deg, #0284c7, #0ea5e9);
        color: white;
        border-top-left-radius: 10px;
        border-bottom-left-radius: 10px;
        border: none;
        padding: 0 18px;
        display: flex;
        align-items: center;
        justify-content: center;
    }
    .search-input {
        border-top-right-radius: 10px;
        border-bottom-right-radius: 10px;
        border: 1px solid #cbd5e1;
        background-color: #f8fafc;
        font-size: 0.95rem;
    }
    .search-input:focus {
        background-color: #ffffff;
        border-color: #0284c7;
        box-shadow: 0 0 0 3px rgba(2, 132, 199, 0.15);
    }

    /* Botones de acción circulares */
    .btn-action-icon {
        width: 36px;
        height: 36px;
        border-radius: 8px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        border: none;
        transition: all 0.2s;
        font-size: 1.1rem;
        text-decoration: none;
    }
    .btn-action-edit {
        background: #e0f2fe;
        color: #0284c7;
    }
    .btn-action-edit:hover {
        background: #0284c7;
        color: #ffffff;
        transform: scale(1.08);
    }
    .btn-action-delete {
        background: #fee2e2;
        color: #dc2626;
    }
    .btn-action-delete:hover {
        background: #dc2626;
        color: #ffffff;
        transform: scale(1.08);
    }

    /* Ordenamiento */
    th.sortable { cursor: pointer; user-select: none; transition: color 0.2s; }
    th.sortable:hover { color: #0284c7 !important; }
</style>

<!-- ENCABEZADO PRINCIPAL -->
<div class="header-productos">
    <div class="header-prod-left">
        <div class="bg-primary bg-opacity-10 p-2 p-md-3 rounded-3 me-3 text-primary flex-shrink-0">
            <i class="bi bi-box-seam-fill fs-2"></i>
        </div>
        <div>
            <h3 class="fw-bold m-0 text-dark">Gestión de Productos</h3>
            <small class="text-muted d-block">Catálogo maestro • Códigos estandarizados, precios y existencias</small>
            @if($modalidadPeruActiva)
                <small class="text-secondary d-block" data-tc-estado>{{ $tipoCambio->consultado_en?->format('d/m/Y H:i') ?? 'Tasa de referencia' }}</small>
            @endif
        </div>
    </div>
    
    <div class="header-prod-actions align-items-center">
        <div class="dropdown">
            <button type="button" class="btn btn-outline-secondary dropdown-toggle fw-bold px-3" data-bs-toggle="dropdown" aria-expanded="false">
                <i class="bi bi-file-earmark-excel me-1"></i> Exportar Excel
            </button>
            <ul class="dropdown-menu">
                <li><button type="button" class="dropdown-item" onclick="ejecutarExportacionProductos('catalogo')">Catálogo de productos</button></li>
                <li><button type="button" class="dropdown-item" onclick="ejecutarExportacionProductos('rentabilidad')">Análisis de rentabilidad</button></li>
            </ul>
        </div>

        <button type="button" class="btn fw-bold px-3 py-2 d-flex align-items-center shadow-sm" 
                style="background: #f5f3ff; color: #7c3aed; border: 1.5px solid #ddd6fe;"
                data-bs-toggle="modal" data-bs-target="#modalAnalisisRentabilidad"
                onclick="abrirModalRentabilidad()" title="Estudio comercial: productos más vendidos, rotación, márgenes de ganancia y clientes">
            <i class="bi bi-graph-up-arrow me-1.5 fs-6" style="color: #7c3aed;"></i> Análisis de Rentabilidad
        </button>



        <a href="{{ route('productos.precios') }}" class="btn btn-outline-primary fw-bold">
            <i class="bi bi-tags me-1"></i> Gestión de precios
        </a>
        @auth
        <button type="button" class="btn btn-primary fw-bold shadow-sm px-3 py-2 d-flex align-items-center" data-bs-toggle="modal" data-bs-target="#modalNuevoProducto">
            <i class="bi bi-plus-lg me-1"></i> Nuevo Producto
        </button>
        @endauth
    </div>
</div>

<!-- ============================================== -->
<!-- STATS CARDS: MÉTRICAS DEL CATÁLOGO             -->
<!-- ============================================== -->
@fragment('catalogo-productos')
<div class="row g-2 g-md-3 mb-4" id="indicadoresCatalogo">
    <!-- Total Productos -->
    <div class="col-6 col-md-3">
        <div class="stat-card-prod">
            <div class="stat-icon-prod" style="background: rgba(2, 132, 199, 0.12); color: #0284c7;">
                <i class="bi bi-boxes"></i>
            </div>
            <div class="stat-content-prod">
                <div class="stat-lbl-prod">Total Catálogo</div>
                <div class="stat-val-prod" id="kpiTotalProductos">{{ $totalProductos }}</div>
                <small class="text-muted d-block text-truncate">artículos registrados</small>
            </div>
        </div>
    </div>

    <!-- Stock Total en Tienda -->
    <div class="col-6 col-md-3">
        <div class="stat-card-prod">
            <div class="stat-icon-prod" style="background: rgba(16, 185, 129, 0.12); color: #10b981;">
                <i class="bi bi-building-check"></i>
            </div>
            <div class="stat-content-prod">
                <div class="stat-lbl-prod">Stock en Tienda</div>
                <div class="stat-val-prod text-success" id="kpiTotalStock">{{ number_format($totalStockUnidades, 0) }}</div>
                <small class="text-muted d-block text-truncate">unidades físicas</small>
            </div>
        </div>
    </div>

    <!-- Stock Crítico / Alerta -->
    <div class="col-6 col-md-3">
        <div class="stat-card-prod">
            <div class="stat-icon-prod" style="background: rgba(239, 68, 68, 0.12); color: #ef4444;">
                <i class="bi bi-exclamation-triangle"></i>
            </div>
            <div class="stat-content-prod">
                <div class="stat-lbl-prod">Stock Crítico</div>
                <div class="stat-val-prod {{ $productosCriticos > 0 ? 'text-danger' : 'text-secondary' }}" id="kpiProductosCriticos">
                    {{ $productosCriticos }}
                </div>
                <small class="text-muted d-block text-truncate" id="kpiSubCriticos">
                    @if($productosAlerta > 0)
                        <span class="text-warning-emphasis fw-bold">+{{ $productosAlerta }} por agotarse</span>
                    @else
                        artículos bajo mín.
                    @endif
                </small>
            </div>
        </div>
    </div>

    <!-- Valorización Estimada -->
    <div class="col-6 col-md-3">
        <div class="stat-card-prod">
            <div class="stat-icon-prod" style="background: rgba(99, 102, 241, 0.12); color: #6366f1;">
                <i class="bi bi-cash-stack"></i>
            </div>
            <div class="stat-content-prod">
                <div class="stat-lbl-prod">Valor en Tienda</div>
                <div class="stat-val-prod stat-val-valor" id="kpiValorInventario" style="color: #4f46e5;">
                    <span class="stat-currency">{{ $monedaSimbolo }}</span> {{ number_format($valorInventario, 2) }}
                </div>
                <small class="text-muted d-block text-truncate">precio de venta</small>
            </div>
        </div>
    </div>
</div>

<!-- ============================================== -->
<!-- BARRA DE BÚSQUEDA Y FILTROS                    -->
<!-- ============================================== -->
<div class="prod-card p-3 mb-4">
    <div class="row g-3 align-items-center">
        <!-- Buscador -->
        <div class="col-md-4">
            <div class="input-group" style="height: 44px;">
                <span class="search-btn-left"><i class="bi bi-search"></i></span>
                <input type="text" id="buscadorProductos" class="form-control search-input" placeholder="Buscar por producto, código, marca...">
            </div>
        </div>

        <!-- Filtro por Categoría + Botón Nueva Categoría -->
        <div class="col-md-4">
            <div class="input-group" style="height: 44px;">
                <select id="filtroCategoria" class="form-select" style="height: 44px; font-size: 0.95rem;">
                    <option value="">Todas las categorías</option>
                    @foreach($categorias as $categoria)
                        <option value="{{ $categoria->id }}">{{ $categoria->nombre }}</option>
                    @endforeach
                </select>
                @auth
                <button type="button" class="btn btn-outline-primary fw-bold px-2.5" data-bs-toggle="modal" data-bs-target="#modalNuevaCategoria" title="Crear nueva categoría" style="height: 44px;">
                    <i class="bi bi-folder-plus"></i>
                </button>
                @endauth
            </div>
        </div>

        <!-- Filtro por Estado de Stock -->
        <div class="col-md-2">
            <select id="filtroStock" class="form-select" style="height: 44px; font-size: 0.90rem;">
                <option value="">Todos los stocks</option>
                <option value="critico">🔴 Críticos (≤ Mínimo)</option>
                <option value="alerta">🟡 Por Agotarse</option>
                <option value="optimo">🟢 Stock Óptimo</option>
                <option value="sin_stock">⚫ Agotados (0)</option>
            </select>
        </div>

        <!-- Botón Actualizar -->
        <div class="col-md-2 d-flex justify-content-end">
            <button type="button" id="btnActualizarProductos" data-url="{{ route('productos.index', ['actualizar_catalogo' => 1], false) }}" class="btn btn-outline-secondary w-100 d-flex align-items-center justify-content-center fw-bold" style="height: 44px; border-radius: 10px;">
                <i class="bi bi-arrow-repeat me-2 fs-5"></i> Actualizar
            </button>
        </div>
    </div>
    <p id="estadoActualizacionProductos" class="small mb-0 mt-2" role="status" hidden></p>
</div>

<!-- ============================================== -->
<!-- TABLA PRINCIPAL DE PRODUCTOS                   -->
<!-- ============================================== -->
<div class="prod-card overflow-hidden mb-4">
    <div class="table-responsive tabla-catalogo-scroll" tabindex="0" role="region" aria-label="Tabla de productos">
        <table class="table table-custom align-middle m-0" id="tablaProductos">
            <colgroup>
                <col>
                <col class="ancho-dato" span="2">
                <col class="ancho-precio" span="2">
                <col class="ancho-costo">
                <col class="ancho-dato">
                <col class="ancho-acciones">
            </colgroup>
            <thead class="table-custom-header">
                <tr>
                    <th class="sortable text-start" data-col="0">
                        PRODUCTO <i class="icono-orden bi bi-caret-down-fill text-primary ms-1" style="font-size: 0.8em; opacity: 1;" title="Ordenado alfabéticamente (A - Z)"></i>
                    </th>
                    <th class="sortable text-center" data-col="1">
                        CÓDIGO <i class="icono-orden bi bi-arrow-down-up ms-1" style="font-size: 0.8em; opacity: 0.5;"></i>
                    </th>
                    <th class="sortable text-center" data-col="2">
                        MARCA <i class="icono-orden bi bi-arrow-down-up ms-1" style="font-size: 0.8em; opacity: 0.5;"></i>
                    </th>
                    <th class="sortable text-end" data-col="3">
                        PRECIO VENTA <i class="icono-orden bi bi-arrow-down-up ms-1" style="font-size: 0.8em; opacity: 0.5;"></i>
                    </th>
                    <th class="sortable text-end" data-col="4">
                        PRECIO CLIENTE <i class="icono-orden bi bi-arrow-down-up ms-1" style="font-size: 0.8em; opacity: 0.5;"></i>
                    </th>
                    <th class="sortable text-end" data-col="5">
                        COSTO <i class="icono-orden bi bi-arrow-down-up ms-1" style="font-size: 0.8em; opacity: 0.5;"></i>
                    </th>
                    <th class="sortable text-center" data-col="6">
                        STOCK <i class="icono-orden bi bi-arrow-down-up ms-1" style="font-size: 0.8em; opacity: 0.5;"></i>
                    </th>
                    <th class="text-center col-acciones">ACCIONES</th>
                </tr>
            </thead>
            <tbody>
                @foreach($productos as $producto)
                @php
                    $stockActual = $producto->stock ?? 0;
                    $stockMinimo = is_numeric($producto->stock_minimo) && $producto->stock_minimo > 0 ? intval($producto->stock_minimo) : 5;
                    $umbralAlerta = max($stockMinimo * 2, $stockMinimo + 5);

                    if ($stockActual <= 0) {
                        $estadoStock = 'sin_stock';
                    } elseif ($stockActual <= $stockMinimo) {
                        $estadoStock = 'critico';
                    } elseif ($stockActual <= $umbralAlerta) {
                        $estadoStock = 'alerta';
                    } else {
                        $estadoStock = 'optimo';
                    }
                @endphp
                <tr class="fila-producto" 
                    id="fila-producto-{{ $producto->id }}"
                    data-id="{{ $producto->id }}"
                    data-categoria="{{ $producto->id_categoria }}"
                    data-estado-stock="{{ $estadoStock }}"
                    data-stock="{{ $stockActual }}"
                    data-precio-venta="{{ floatval($producto->precio_venta ?? 0) }}">
                    
                    <!-- Nombre del Producto -->
                    <td class="text-start col-nombre" data-sort-value="{{ strtolower($producto->nombre) }}">
                        <div class="d-flex align-items-center">
                            <div class="bg-primary bg-opacity-10 text-primary p-2 rounded-3 me-3">
                                <i class="bi bi-box fs-5"></i>
                            </div>
                            <div>
                                <div class="prod-nombre text-uppercase">{{ $producto->nombre }}</div>
                                <div class="text-muted small sub-info-prod d-flex flex-wrap align-items-center gap-1.5 mt-1">
                                    @if($producto->categoria)
                                        <span class="badge bg-light text-secondary border">{{ $producto->categoria->nombre }}</span>
                                    @endif
                                    @if($producto->unidad)
                                        <span class="d-inline-flex align-items-center text-nowrap"><i class="bi bi-rulers me-1"></i>{{ $producto->unidad->nombre }}</span>
                                    @endif
                                    @if($producto->unidadSecundaria)
                                        <span class="badge bg-primary bg-opacity-10 text-primary border border-primary-subtle d-inline-flex align-items-center text-nowrap" style="width: auto; height: auto;" title="Venta dual: {{ $producto->unidadSecundaria->nombre }} con factor {{ number_format($producto->factor_conversion ?? 1, 0) }} {{ $producto->unidad->nombre ?? 'u.' }}">
                                            <i class="bi bi-boxes me-1"></i>{{ $producto->unidadSecundaria->nombre }} (x{{ number_format($producto->factor_conversion ?? 1, 0) }})
                                        </span>
                                    @endif
                                    @if($mediaCaja = $producto->mediaCaja())
                                        <span class="badge bg-info-subtle text-info-emphasis border border-info-subtle">Media caja (x{{ $mediaCaja['factor'] }})</span>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </td>

                    <!-- Código Estandarizado -->
                    <td class="text-center col-codigo" data-sort-value="{{ $producto->codigo }}">
                        <span class="prod-codigo">{{ $producto->codigo }}</span>
                    </td>
                    
                    <!-- Marca -->
                    <td class="text-center col-marca" data-sort-value="{{ strtolower(optional($producto->marca)->nombre ?? '') }}">
                        @if($producto->marca)
                            <span class="badge bg-light text-dark border px-2 py-1 fw-bold">
                                {{ $producto->marca->nombre }}
                            </span>
                        @else
                            <span class="text-muted small">—</span>
                        @endif
                    </td>
                    
                    <!-- Precio de Venta (Ocasional) -->
                    <td class="text-end col-precio-venta" data-sort-value="{{ $producto->precio_venta ?? 0 }}">
                        <div class="prod-precio">
                            {{ $monedaSimbolo }} {{ number_format($producto->precio_venta ?? 0, 2) }}
                        </div>
                        @if($modalidadPeruActiva && isset($tipoCambio) && $tipoCambio->tasa_venta > 0 && ($producto->precio_venta ?? 0) > 0)
                            @php
                                $equivVenta = ($paisOperacion ?? 'BO') === 'PE' 
                                    ? ($producto->precio_venta * $tipoCambio->tasa_venta) 
                                    : ($producto->precio_venta / $tipoCambio->tasa_venta);
                                $flagEquiv = ($paisOperacion ?? 'BO') === 'PE' ? '🇧🇴 Bs.' : '🇵🇪 S/';
                                $paisEquivNom = ($paisOperacion ?? 'BO') === 'PE' ? 'Bolivia' : 'Perú';
                            @endphp
                            <div class="badge bg-light text-secondary border px-1.5 py-0.5 mt-0.5" style="font-size: 0.78125rem; font-weight: 700;" data-precio-equivalente="{{ $producto->precio_venta }}" title="Equivalente en {{ $paisEquivNom }}">
                                {{ $flagEquiv }} {{ number_format($equivVenta, 2) }}
                            </div>
                        @endif
                        <small class="text-muted d-block" style="font-size: 0.78125rem;">Ocasional ({{ $producto->unidad->nombre ?? 'Base' }})</small>
                        @if($producto->precio_venta_secundario)
                            <div class="mt-1 pt-1 border-top border-light-subtle" title="Precio por {{ $producto->unidadSecundaria->nombre ?? 'Empaque' }}">
                                <span class="fw-bold text-primary" style="font-size: 0.875rem;">{{ $monedaSimbolo }} {{ number_format($producto->precio_venta_secundario, 2) }}</span>
                                <small class="text-muted d-block" style="font-size: 0.78125rem;">/ {{ $producto->unidadSecundaria->nombre ?? 'Empaque' }}</small>
                            </div>
                        @endif
                    </td>

                    <!-- Precio Cliente (Regular / Ferretería) -->
                    <td class="text-end col-precio-cliente" data-sort-value="{{ $producto->precio_cliente ?? ($producto->precio_venta ?? 0) }}">
                        @if($producto->precio_cliente !== null && $producto->precio_cliente > 0)
                            <div class="prod-precio-cliente">
                                {{ $monedaSimbolo }} {{ number_format($producto->precio_cliente, 2) }}
                            </div>
                            @if($modalidadPeruActiva && isset($tipoCambio) && $tipoCambio->tasa_venta > 0)
                                @php
                                    $equivCliente = ($paisOperacion ?? 'BO') === 'PE' 
                                        ? ($producto->precio_cliente * $tipoCambio->tasa_venta) 
                                        : ($producto->precio_cliente / $tipoCambio->tasa_venta);
                                @endphp
                                <div class="badge bg-light text-secondary border px-1.5 py-0.5 mt-0.5" style="font-size: 0.78125rem; font-weight: 700;" data-precio-equivalente="{{ $producto->precio_cliente }}">
                                    {{ $paisOperacion === 'PE' ? '🇧🇴 Bs.' : '🇵🇪 S/' }} {{ number_format($equivCliente, 2) }}
                                </div>
                            @endif
                            <span class="badge-precio-cliente d-inline-flex align-items-center gap-1">
                                <i class="bi bi-tag-fill" style="font-size: 0.78125rem;"></i> Regular
                            </span>
                        @else
                            <div class="text-muted small fw-semibold" title="Sin precio especial: aplica precio venta">
                                <span>—</span>
                                <small class="d-block text-muted" style="font-size: 0.78125rem;">P. Venta</small>
                            </div>
                        @endif
                        @if($producto->precio_cliente_secundario)
                            <div class="mt-1 pt-1 border-top border-light-subtle" title="Precio cliente por {{ $producto->unidadSecundaria->nombre ?? 'Empaque' }}">
                                <span class="fw-bold" style="font-size: 0.875rem; color: #0284c7;">{{ $monedaSimbolo }} {{ number_format($producto->precio_cliente_secundario, 2) }}</span>
                                <small class="text-muted d-block" style="font-size: 0.78125rem;">/ {{ $producto->unidadSecundaria->nombre ?? 'Empaque' }} (Reg)</small>
                            </div>
                        @endif
                    </td>

                    <!-- Costo -->
                    <td class="text-end col-costo" data-sort-value="{{ $producto->costo ?? 0 }}">
                        <div class="prod-costo">
                            {{ $monedaSimbolo }} {{ number_format($producto->costo ?? 0, 2) }}
                        </div>
                    </td>

                    <!-- Stock con semáforo inteligente claro -->
                    <td class="text-center col-stock" data-sort-value="{{ $stockActual }}">
                        @if($stockActual <= 0)
                            <span class="badge bg-danger text-white border border-danger px-3 py-2 fs-6 fw-bold">
                                0 UND.
                            </span>
                            <div class="text-danger small fw-bold mt-1" style="font-size: 0.78125rem;">Agotado</div>
                        @elseif($stockActual <= $stockMinimo)
                            <span class="badge bg-danger-subtle text-danger border border-danger-subtle px-3 py-2 fs-6 fw-bold">
                                {{ $stockActual }} UND.
                            </span>
                            <div class="text-danger small fw-bold mt-1" style="font-size: 0.78125rem;">
                                <i class="bi bi-exclamation-triangle-fill me-1"></i>¡Crítico! Mín: {{ $stockMinimo }}
                            </div>
                        @elseif($stockActual <= $umbralAlerta)
                            <span class="badge bg-warning-subtle text-dark border border-warning px-3 py-2 fs-6 fw-bold" style="background-color: #fef3c7 !important; color: #92400e !important;">
                                {{ $stockActual }} UND.
                            </span>
                            <div class="small fw-bold mt-1" style="font-size: 0.78125rem; color: #b45309;">
                                <i class="bi bi-clock-history me-1"></i>Por agotarse (Mín: {{ $stockMinimo }})
                            </div>
                        @else
                            <span class="badge bg-success-subtle text-success border border-success-subtle px-3 py-2 fs-6 fw-bold">
                                {{ $stockActual }} UND.
                            </span>
                            <div class="text-success small fw-semibold mt-1" style="font-size: 0.78125rem;">
                                Óptimo
                            </div>
                        @endif
                    </td>
                    
                    <!-- Acciones: Editar y Eliminar -->
                    <td class="text-center col-acciones">
                        <div class="d-flex justify-content-center gap-1">
                            <button type="button" 
                                    class="btn-action-icon btn-action-edit btn-abrir-editar-prod" 
                                    data-id="{{ $producto->id }}"
                                    data-nombre="{{ $producto->nombre }}"
                                    data-codigo="{{ $producto->codigo }}"
                                    data-descripcion="{{ $producto->descripcion }}"
                                    data-precio-venta="{{ $producto->precio_venta }}"
                                    data-precio-cliente="{{ $producto->precio_cliente }}"
                                    data-costo="{{ $producto->costo }}"
                                    data-id-categoria="{{ $producto->id_categoria }}"
                                    data-id-marca="{{ $producto->id_marca }}"
                                    data-id-unidad="{{ $producto->id_unidad }}"
                                    data-id-unidad-sec="{{ $producto->id_unidad_secundaria }}"
                                    data-factor-conversion="{{ $producto->factor_conversion ? rtrim(rtrim(number_format($producto->factor_conversion, 2, '.', ''), '0'), '.') : '' }}"
                                    data-vende-media-caja="{{ $producto->vende_media_caja ? '1' : '0' }}"
                                    data-precio-venta-sec="{{ $producto->precio_venta_secundario }}"
                                    data-precio-cliente-sec="{{ $producto->precio_cliente_secundario }}"
                                    data-stock-minimo="{{ $producto->stock_minimo }}"
                                    title="Editar producto">
                                <i class="bi bi-pencil-square"></i>
                            </button>
                            <button type="button" 
                                    class="btn-action-icon btn-action-delete btn-abrir-eliminar-prod" 
                                    data-id="{{ $producto->id }}"
                                    data-nombre="{{ $producto->nombre }}"
                                    title="Eliminar producto">
                                <i class="bi bi-trash3"></i>
                            </button>
                        </div>
                    </td>
                </tr>
                @endforeach
                <tr id="filaCatalogoVacio" @if($productos->isNotEmpty()) hidden @endif>
                    <td colspan="8" class="text-center py-5 text-muted">
                        <i class="bi bi-box-seam fs-1 d-block mb-2 text-muted"></i>
                        <h5>No hay productos registrados en el catálogo.</h5>
                        <p class="small text-muted">Presiona "+ Nuevo Producto" para registrar el primero.</p>
                    </td>
                </tr>
                <tr id="filaSinCoincidencias" hidden>
                    <td colspan="8" class="text-center py-4 text-muted">No hay productos que coincidan con la búsqueda y los filtros.</td>
                </tr>
            </tbody>
        </table>
    </div>

    <!-- Pie de tabla con contador -->
    <div class="p-3 bg-light border-top text-muted small d-flex justify-content-between align-items-center">
        <span>Mostrando <strong id="contadorVisibles">{{ count($productos) }}</strong> de <strong id="contadorTotalProductos">{{ count($productos) }}</strong> productos</span>
        <span><i class="bi bi-info-circle me-1"></i> Haz clic en los títulos de columna para ordenar</span>
    </div>
</div>
@endfragment

<!-- ============================================== -->
<!-- ZONA DE MODALES                                -->
<!-- ============================================== -->
@auth

    <!-- MODAL: NUEVA CATEGORÍA -->
    <div class="modal fade" id="modalNuevaCategoria" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-sm">
            <form action="/categorias" method="POST" class="modal-content">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title"><i class="bi bi-folder-plus me-2"></i>Nueva Categoría</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Nombre de Categoría *</label>
                        <input type="text" name="nombre" id="inputNombreCategoria" class="form-control fw-bold" placeholder="Ej. ACCESORIOS PVC" required>
                    </div>
                    <div class="mb-0">
                        <label class="form-label">Descripción (opcional)</label>
                        <textarea name="descripcion" class="form-control" rows="2" placeholder="Detalles de la categoría..."></textarea>
                    </div>
                </div>
                <div class="modal-footer justify-content-between">
                    <button type="button" class="btn btn-modal-cancel" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-primary fw-bold px-4">Crear</button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL: NUEVO PRODUCTO (Con código estándar automático) -->
    <div class="modal fade" id="modalNuevoProducto" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable">
            <form id="formNuevoProducto" action="/productos" method="POST" class="modal-content">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title"><i class="bi bi-box-seam me-2"></i>Registrar Nuevo Producto</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body">
                    
                    <div class="mb-3">
                        <label class="form-label text-dark fw-bold">Nombre del Producto *</label>
                        <input type="text" name="nombre" id="nuevoNombreProducto" class="form-control form-control-lg fw-bold" placeholder="Ej. CODO ROSCA 1 KRONA" required>
                        <small class="text-muted">Escribe el nombre completo (incluyendo medidas o especificaciones).</small>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label text-dark fw-bold">
                            Código del Producto * 
                            <span class="badge bg-primary-subtle text-primary ms-1 fw-bold">Estandarizado</span>
                        </label>
                        <div class="input-group">
                            <input type="text" name="codigo" id="nuevoCodigoProducto" class="form-control fw-bold fs-6 font-monospace" placeholder="Ej. COD-R-1" required>
                            <button class="btn btn-primary fw-bold px-3 btn-generar-codigo" type="button" data-nombre-id="nuevoNombreProducto" data-codigo-id="nuevoCodigoProducto" title="Generar código estándar automáticamente">
                                <i class="bi bi-magic me-1"></i> Generar Código
                            </button>
                        </div>
                        <small class="text-muted">Se autogenera según el nombre ferretero estándar al hacer clic en Generar.</small>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label text-muted small fw-bold">Descripción (Opcional)</label>
                        <textarea name="descripcion" class="form-control" rows="2" placeholder="Especificaciones adicionales..."></textarea>
                    </div>
                    
                    <div class="row g-3 mb-3">
                        <div class="col-md-4">
                            <label class="form-label text-dark fw-bold">Precio Venta ({{ $monedaSimbolo }}) *</label>
                            <div class="input-group">
                                <span class="input-group-text bg-light fw-bold text-success">{{ $monedaSimbolo }}</span>
                                <input type="number" name="precio_venta" step="0.01" class="form-control fw-bold text-success fs-5" placeholder="0.00" required>
                            </div>
                            <small class="text-muted" style="font-size: 0.78125rem;">Clientes ocasionales.</small>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label text-dark fw-bold">
                                Precio Cliente ({{ $monedaSimbolo }})
                                <span class="badge bg-light text-secondary border fw-normal" style="font-size: 0.78125rem;">Opcional</span>
                            </label>
                            <div class="input-group">
                                <span class="input-group-text bg-light fw-bold" style="color: #0284c7;">{{ $monedaSimbolo }}</span>
                                <input type="number" name="precio_cliente" step="0.01" class="form-control fw-bold fs-5" style="color: #0284c7;" placeholder="0.00">
                            </div>
                            <small class="text-muted" style="font-size: 0.78125rem;">Ferreterías / regulares.</small>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label text-dark fw-bold">Costo Unitario ({{ $monedaSimbolo }}) *</label>
                            <div class="input-group">
                                <span class="input-group-text bg-light fw-bold">{{ $monedaSimbolo }}</span>
                                <input type="number" name="costo" step="0.01" class="form-control fw-bold fs-5" placeholder="0.00" value="0.00" required>
                            </div>
                            <small class="text-muted" style="font-size: 0.78125rem;">Costo de adquisición.</small>
                        </div>
                    </div>
                    
                    <div class="row g-3 mb-3">
                        <div class="col-md-4">
                            <label class="form-label text-muted small fw-bold">Categoría</label>
                            <select name="id_categoria" class="form-select">
                                <option value="">Seleccionar...</option>
                                @foreach($categorias as $categoria)
                                    <option value="{{ $categoria->id }}">{{ $categoria->nombre }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label text-muted small fw-bold">Marca</label>
                            <select name="id_marca" class="form-select">
                                <option value="">Seleccionar...</option>
                                @foreach($marcas as $marca)
                                    <option value="{{ $marca->id }}">{{ $marca->nombre }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label text-muted small fw-bold">Unidad de Medida (Principal) *</label>
                            <select name="id_unidad" class="form-select" required>
                                <option value="">Seleccionar...</option>
                                @foreach($unidades as $unidad)
                                    <option value="{{ $unidad->id }}">{{ $unidad->nombre }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <!-- SECCIÓN: SEGUNDA UNIDAD DE MEDIDA (OPCIONAL) -->
                    <div class="card border border-primary-subtle bg-light bg-opacity-50 rounded-3 mb-3 p-3 shadow-none">
                        <div class="d-flex align-items-center justify-content-between">
                            <div class="d-flex align-items-center">
                                <div class="bg-primary bg-opacity-10 text-primary p-2 rounded-2 me-2.5">
                                    <i class="bi bi-boxes fs-5"></i>
                                </div>
                                <div>
                                    <span class="fw-bold text-dark" style="font-size: 0.92rem;">Segunda Unidad de Medida</span>
                                    <span class="badge bg-light text-secondary border ms-1" style="font-size: 0.78125rem;">Opcional</span>
                                    <div class="text-muted" style="font-size: 0.78125rem;">Para productos con 2 formas de venta (ej. Pieza y Caja, Pieza y Paquete, etc.)</div>
                                </div>
                            </div>
                            <div class="form-check form-switch m-0">
                                <input type="hidden" name="habilitar_unidad_secundaria" id="inputHabilitarSecNuevo" value="0">
                                <input class="form-check-input" type="checkbox" id="checkHabilitarUnidadSecundaria" onchange="toggleSeccionUnidadSecundaria(this, 'cajaUnidadSecundariaNuevo', 'inputHabilitarSecNuevo')" style="cursor: pointer; width: 2.2rem; height: 1.2rem;">
                            </div>
                        </div>

                        <div id="cajaUnidadSecundariaNuevo" style="display: none;" class="pt-3 mt-2 border-top">
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label text-dark fw-bold small">Unidad Secundaria (Empaque / Paquete / Caja) *</label>
                                    <select name="id_unidad_secundaria" class="form-select">
                                        <option value="">Seleccionar unidad (Caja, Paquete, Rollo...)</option>
                                        @foreach($unidades as $unidad)
                                            <option value="{{ $unidad->id }}">{{ $unidad->nombre }}</option>
                                        @endforeach
                                    </select>
                                    <small class="text-muted" style="font-size: 0.78125rem;">Obligatorio al habilitar segunda medida (Ej. Caja, Paquete).</small>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label text-dark fw-bold small">Contenido (Unidades Base por Empaque) *</label>
                                    <div class="input-group">
                                        <input type="number" name="factor_conversion" step="any" min="0.01" class="form-control fw-bold" placeholder="Ej. 50">
                                        <span class="input-group-text bg-white small text-muted">unidades</span>
                                    </div>
                                    <small class="text-muted" style="font-size: 0.78125rem;">¿Cuántas piezas/unidades base contiene 1 empaque?</small>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label text-dark fw-bold small">Precio Venta por Empaque ({{ $monedaSimbolo }}) *</label>
                                    <div class="input-group">
                                        <span class="input-group-text bg-light fw-bold text-success">{{ $monedaSimbolo }}</span>
                                        <input type="number" name="precio_venta_secundario" step="0.01" min="0" class="form-control fw-bold text-success fs-5" placeholder="0.00">
                                    </div>
                                    <small class="text-muted" style="font-size: 0.78125rem;">Precio de venta al público para clientes ocasionales.</small>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label text-dark fw-bold small">Precio Cliente por Empaque ({{ $monedaSimbolo }})</label>
                                    <div class="input-group">
                                        <span class="input-group-text bg-light fw-bold" style="color: #0284c7;">{{ $monedaSimbolo }}</span>
                                        <input type="number" name="precio_cliente_secundario" step="0.01" min="0" class="form-control fw-bold fs-5" style="color: #0284c7;" placeholder="0.00">
                                    </div>
                                    <small class="text-muted" style="font-size: 0.78125rem;">Precio preferencial para ferreterías / clientes regulares.</small>
                                </div>
                            </div>
                            @include('productos.media-caja', ['idMediaCaja' => 'nuevaMediaCaja'])
                        </div>
                    </div>
                    
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label text-dark fw-bold">Stock Inicial *</label>
                            <input type="number" name="stock_inicial" class="form-control fw-bold fs-5" value="0" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label text-dark fw-bold">Stock Mínimo (Alerta)</label>
                            <input type="number" name="stock_minimo" class="form-control fw-bold fs-5" value="5">
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-modal-cancel" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-primary fw-bold px-4">Guardar Producto</button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL EDITAR DINÁMICO (ÚNICO Y ULTRA-LIVIANO) -->
    <div class="modal fade" id="modalEditarProducto" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable">
            <form id="formEditarProducto" action="" method="POST" class="modal-content">
                @csrf @method('PUT')
                <div class="modal-header">
                    <h5 class="modal-title"><i class="bi bi-pencil-square me-2"></i>Editar Producto</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label text-dark fw-bold">Nombre del Producto *</label>
                        <input type="text" name="nombre" id="editNombre" class="form-control form-control-lg fw-bold" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label text-dark fw-bold">Código *</label>
                        <div class="input-group">
                            <input type="text" name="codigo" id="editCodigo" class="form-control fw-bold fs-6 font-monospace" required>
                            <button class="btn btn-outline-primary fw-bold btn-generar-codigo" type="button" 
                                    data-nombre-id="editNombre" 
                                    data-codigo-id="editCodigo" 
                                    id="btnRegenerarCodigoEdit"
                                    title="Regenerar código estándar">
                                <i class="bi bi-magic me-1"></i> Generar
                            </button>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label text-muted small fw-bold">Descripción</label>
                        <textarea name="descripcion" id="editDescripcion" class="form-control" rows="2"></textarea>
                    </div>
                    <div class="row g-3 mb-3">
                        <div class="col-md-4">
                            <label class="form-label text-dark fw-bold">Precio Venta ({{ $monedaSimbolo }}) *</label>
                            <div class="input-group">
                                <span class="input-group-text bg-light fw-bold text-success">{{ $monedaSimbolo }}</span>
                                <input type="number" name="precio_venta" id="editPrecioVenta" step="0.01" class="form-control fw-bold text-success fs-5" required>
                            </div>
                            <small class="text-muted" style="font-size: 0.78125rem;">Clientes ocasionales.</small>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label text-dark fw-bold">
                                Precio Cliente ({{ $monedaSimbolo }})
                                <span class="badge bg-light text-secondary border fw-normal" style="font-size: 0.78125rem;">Opcional</span>
                            </label>
                            <div class="input-group">
                                <span class="input-group-text bg-light fw-bold" style="color: #0284c7;">{{ $monedaSimbolo }}</span>
                                <input type="number" name="precio_cliente" id="editPrecioCliente" step="0.01" class="form-control fw-bold fs-5" style="color: #0284c7;">
                            </div>
                            <small class="text-muted" style="font-size: 0.78125rem;">Ferreterías / regulares.</small>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label text-dark fw-bold">Costo ({{ $monedaSimbolo }}) *</label>
                            <div class="input-group">
                                <span class="input-group-text bg-light fw-bold">{{ $monedaSimbolo }}</span>
                                <input type="number" name="costo" id="editCosto" step="0.01" class="form-control fw-bold fs-5" required>
                            </div>
                            <small class="text-muted" style="font-size: 0.78125rem;">Costo de adquisición.</small>
                        </div>
                    </div>
                    
                    <div class="row g-3 mb-3">
                        <div class="col-md-4">
                            <label class="form-label text-muted small fw-bold">Categoría</label>
                            <select name="id_categoria" id="editCategoria" class="form-select">
                                <option value="">Seleccionar...</option>
                                @foreach($categorias as $categoria)
                                    <option value="{{ $categoria->id }}">{{ $categoria->nombre }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label text-muted small fw-bold">Marca</label>
                            <select name="id_marca" id="editMarca" class="form-select">
                                <option value="">Seleccionar...</option>
                                @foreach($marcas as $marca)
                                    <option value="{{ $marca->id }}">{{ $marca->nombre }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label text-muted small fw-bold">Unidad de Medida (Principal) *</label>
                            <select name="id_unidad" id="editUnidad" class="form-select" required>
                                <option value="">Seleccionar...</option>
                                @foreach($unidades as $unidad)
                                    <option value="{{ $unidad->id }}">{{ $unidad->nombre }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    
                    <!-- SECCIÓN: SEGUNDA UNIDAD DE MEDIDA (OPCIONAL) -->
                    <div class="card border border-primary-subtle bg-light bg-opacity-50 rounded-3 mb-3 p-3 shadow-none">
                        <div class="d-flex align-items-center justify-content-between">
                            <div class="d-flex align-items-center">
                                <div class="bg-primary bg-opacity-10 text-primary p-2 rounded-2 me-2.5">
                                    <i class="bi bi-boxes fs-5"></i>
                                </div>
                                <div>
                                    <span class="fw-bold text-dark" style="font-size: 0.92rem;">Segunda Unidad de Medida</span>
                                    <span class="badge bg-light text-secondary border ms-1" style="font-size: 0.78125rem;">Opcional</span>
                                    <div class="text-muted" style="font-size: 0.78125rem;">Para productos con 2 formas de venta (ej. Pieza y Caja, Pieza y Paquete, etc.)</div>
                                </div>
                            </div>
                            <div class="form-check form-switch m-0">
                                <input type="hidden" name="habilitar_unidad_secundaria" id="inputHabilitarSecEdit" value="0">
                                <input class="form-check-input" type="checkbox" id="checkHabilitarSecEdit" onchange="toggleSeccionUnidadSecundaria(this, 'cajaUnidadSecundariaEdit', 'inputHabilitarSecEdit')" style="cursor: pointer; width: 2.2rem; height: 1.2rem;">
                            </div>
                        </div>

                        <div id="cajaUnidadSecundariaEdit" style="display: none;" class="pt-3 mt-2 border-top">
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label text-dark fw-bold small">Unidad Secundaria (Empaque / Paquete / Caja) *</label>
                                    <select name="id_unidad_secundaria" id="editUnidadSec" class="form-select">
                                        <option value="">Seleccionar unidad (Caja, Paquete, Rollo...)</option>
                                        @foreach($unidades as $unidad)
                                            <option value="{{ $unidad->id }}">{{ $unidad->nombre }}</option>
                                        @endforeach
                                    </select>
                                    <small class="text-muted" style="font-size: 0.78125rem;">Obligatorio al habilitar segunda medida (Ej. Caja, Paquete).</small>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label text-dark fw-bold small">Contenido (Unidades Base por Empaque) *</label>
                                    <div class="input-group">
                                        <input type="number" name="factor_conversion" id="editFactorConversion" step="any" min="0.01" class="form-control fw-bold" placeholder="Ej. 50">
                                        <span class="input-group-text bg-white small text-muted">unidades</span>
                                    </div>
                                    <small class="text-muted" style="font-size: 0.78125rem;">¿Cuántas piezas/unidades base contiene 1 empaque?</small>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label text-dark fw-bold small">Precio Venta por Empaque ({{ $monedaSimbolo }}) *</label>
                                    <div class="input-group">
                                        <span class="input-group-text bg-light fw-bold text-success">{{ $monedaSimbolo }}</span>
                                        <input type="number" name="precio_venta_secundario" id="editPrecioVentaSec" step="0.01" min="0" class="form-control fw-bold text-success fs-5" placeholder="0.00">
                                    </div>
                                    <small class="text-muted" style="font-size: 0.78125rem;">Precio de venta al público para clientes ocasionales.</small>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label text-dark fw-bold small">Precio Cliente por Empaque ({{ $monedaSimbolo }})</label>
                                    <div class="input-group">
                                        <span class="input-group-text bg-light fw-bold" style="color: #0284c7;">{{ $monedaSimbolo }}</span>
                                        <input type="number" name="precio_cliente_secundario" id="editPrecioClienteSec" step="0.01" min="0" class="form-control fw-bold fs-5" style="color: #0284c7;" placeholder="0.00">
                                    </div>
                                    <small class="text-muted" style="font-size: 0.78125rem;">Precio preferencial para ferreterías / clientes regulares.</small>
                                </div>
                            </div>
                            @include('productos.media-caja', ['idMediaCaja' => 'editarMediaCaja'])
                        </div>
                    </div>
                    
                    <div class="col-md-6">
                        <label class="form-label text-dark fw-bold">Stock Mínimo (Alerta)</label>
                        <input type="number" name="stock_minimo" id="editStockMinimo" class="form-control fw-bold fs-5">
                    </div>
                    <div class="mt-3">
                        <label for="motivoCambioPrecioProducto" class="form-label fw-bold">Motivo del cambio de precio (opcional)</label>
                        <input id="motivoCambioPrecioProducto" name="motivo_cambio_precio" class="form-control" maxlength="255" placeholder="Ej. Nuevo costo del proveedor">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-modal-cancel" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-primary fw-bold px-4">Actualizar Producto</button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL ELIMINAR DINÁMICO (ÚNICO Y ULTRA-LIVIANO) -->
    <div class="modal fade" id="modalEliminarProducto" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-sm">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="bi bi-trash3 me-2"></i>¿Eliminar Producto?</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <form id="formEliminarProducto" action="" method="POST">
                    @csrf @method('DELETE')
                    <div class="modal-body text-center">
                        <div class="bg-danger bg-opacity-10 text-danger p-3 rounded-circle d-inline-flex mb-3">
                            <i class="bi bi-trash3 fs-2"></i>
                        </div>
                        <p class="text-muted mb-0">Esta acción no se puede deshacer. Se eliminará <strong id="nombreProductoEliminar">este producto</strong> del catálogo.</p>
                    </div>
                    <div class="modal-footer justify-content-between">
                        <button type="button" class="btn btn-modal-cancel" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-danger fw-bold px-4">Sí, Eliminar</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endauth

<!-- ======================================================== -->
<!-- MODAL: FLUJO DE COMPRAS E INVERSIÓN EN REPOSICIÓN         -->
<!-- ======================================================== -->
<div class="modal fade" id="modalAnalisisRentabilidad" tabindex="-1" aria-labelledby="modalAnalisisRentabilidadLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-xl modal-dialog-scrollable" style="max-width: 1320px;">
        <div class="modal-content">
            
            <!-- Encabezado del Modal (Estilo Unificado DESIGN_SYSTEM.md) -->
            <div class="modal-header">
                <div>
                    <h5 class="modal-title" id="modalAnalisisRentabilidadLabel">
                        <i class="bi bi-graph-up-arrow me-2" style="color: #38bdf8;"></i>Análisis de Rentabilidad, Rotación y Clientes
                    </h5>
                    <small>Estudio comercial: productos más vendidos, márgenes de ganancia, rotación de inventario y principales compradores</small>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>

            <!-- Cuerpo del Modal -->
            <div class="modal-body" style="background: #f8fafc;">
                
                <!-- KPI CARDS: MÉTRICAS EJECUTIVAS DE RENTABILIDAD -->
                <div class="row g-2 g-md-3 mb-3">
                    <!-- Total Ventas -->
                    <div class="col-6 col-md-3">
                        <div class="p-3 bg-white rounded-3 shadow-xs border h-100 d-flex flex-column justify-content-between" style="border-color: #e2e8f0 !important;">
                            <div class="d-flex align-items-center justify-content-between mb-1">
                                <span class="text-muted small fw-bold" style="font-size: 0.78125rem;">VENTAS TOTALES</span>
                                <div class="badge rounded-circle p-1.5" style="background: rgba(16, 185, 129, 0.12); color: #10b981;">
                                    <i class="bi bi-cash-stack fs-6"></i>
                                </div>
                            </div>
                            <div>
                                <h4 class="fw-bold mb-0 text-success" id="kpiRentVentasTotal">{{ $monedaSimbolo ?? 'Bs.' }} 0.00</h4>
                                <small class="text-muted" style="font-size: 0.78125rem;" id="kpiRentVentasSub">Ingresos generados por productos</small>
                            </div>
                        </div>
                    </div>

                    <!-- Utilidad Bruta -->
                    <div class="col-6 col-md-3">
                        <div class="p-3 bg-white rounded-3 shadow-xs border h-100 d-flex flex-column justify-content-between" style="border-color: #e2e8f0 !important;">
                            <div class="d-flex align-items-center justify-content-between mb-1">
                                <span class="text-muted small fw-bold" style="font-size: 0.78125rem;">UTILIDAD BRUTA (GANANCIA)</span>
                                <div class="badge rounded-circle p-1.5" style="background: rgba(99, 102, 241, 0.12); color: #6366f1;">
                                    <i class="bi bi-graph-up-arrow fs-6"></i>
                                </div>
                            </div>
                            <div>
                                <h4 class="fw-bold mb-0 text-primary" id="kpiRentUtilidadTotal">{{ $monedaSimbolo ?? 'Bs.' }} 0.00</h4>
                                <small class="text-muted" style="font-size: 0.78125rem;" id="kpiRentUtilidadSub">Ganancia comercial calculada</small>
                            </div>
                        </div>
                    </div>

                    <!-- Margen Promedio % -->
                    <div class="col-6 col-md-3">
                        <div class="p-3 bg-white rounded-3 shadow-xs border h-100 d-flex flex-column justify-content-between" style="border-color: #e2e8f0 !important;">
                            <div class="d-flex align-items-center justify-content-between mb-1">
                                <span class="text-muted small fw-bold" style="font-size: 0.78125rem;">MARGEN PROMEDIO</span>
                                <div class="badge rounded-circle p-1.5" style="background: rgba(2, 132, 199, 0.12); color: #0284c7;">
                                    <i class="bi bi-pie-chart fs-6"></i>
                                </div>
                            </div>
                            <div>
                                <h4 class="fw-bold mb-0" style="color: #0284c7;" id="kpiRentMargenPromedio">0.0%</h4>
                                <small class="text-muted" style="font-size: 0.78125rem;" id="kpiRentMargenSub">Rentabilidad sobre ventas</small>
                            </div>
                        </div>
                    </div>

                    <!-- Productos Estancados (Sin Ventas) -->
                    <div class="col-6 col-md-3">
                        <div class="p-3 bg-white rounded-3 shadow-xs border h-100 d-flex flex-column justify-content-between" style="border-color: #e2e8f0 !important;">
                            <div class="d-flex align-items-center justify-content-between mb-1">
                                <span class="text-muted small fw-bold" style="font-size: 0.78125rem;">PRODUCTOS ESTANCADOS</span>
                                <div class="rounded-2 d-flex align-items-center justify-content-center" style="width: 30px; height: 30px; background: #fef3c7; color: #92400e;">
                                    <i class="bi bi-hourglass-split fs-6"></i>
                                </div>
                            </div>
                            <div>
                                <h4 class="fw-bold mb-0" style="color: #92400e;" id="kpiRentProdsEstancados">0 <small class="fw-normal text-muted" style="font-size: 0.8125rem;">artículos</small></h4>
                                <small class="text-muted" style="font-size: 0.78125rem;" id="kpiRentCapitalEstancado">Bs. 0.00 capital inmovilizado</small>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- BARRA DE FILTROS & BÚSQUEDA -->
                <div class="card p-3 mb-3 border-0 shadow-xs rounded-3 bg-white">
                    <div class="row g-2 align-items-center">
                        <!-- Período -->
                        <div class="col-12 col-md-3">
                            <label class="form-label small fw-bold text-muted mb-1">PERÍODO:</label>
                            <select id="filtroRentPeriodo" class="form-select form-select-sm fw-semibold" style="height: 38px; border-radius: 8px;" onchange="recargarRentabilidad()">
                                <option value="mes" selected>Este Mes en Curso</option>
                                <option value="7_dias">Últimos 7 días</option>
                                <option value="30_dias">Últimos 30 días</option>
                                <option value="90_dias">Últimos 90 días (Trimestre)</option>
                                <option value="anio">Este Año</option>
                                <option value="todo">Histórico Completo</option>
                            </select>
                        </div>

                        <!-- Enfoque / Estado de Rotación -->
                        <div class="col-12 col-md-3">
                            <label class="form-label small fw-bold text-muted mb-1">ENFOQUE / ROTACIÓN:</label>
                            <select id="filtroRentEstado" class="form-select form-select-sm fw-semibold" style="height: 38px; border-radius: 8px;" onchange="recargarRentabilidad()">
                                <option value="todos" selected>Todos los estados</option>
                                <option value="top_vendidos">🔥 Más Vendidos (Top Ventas)</option>
                                <option value="alta_rentabilidad">⭐ Alta Rentabilidad (Margen ≥ 40%)</option>
                                <option value="bajo_margen">⚠️ Bajo Margen (&lt; 15%)</option>
                                <option value="estancados">⏳ Estancados (Sin ventas con Stock)</option>
                                <option value="sin_costo">❓ Sin Costo Registrado</option>
                            </select>
                        </div>

                        <!-- Ordenamiento -->
                        <div class="col-12 col-md-2">
                            <label class="form-label small fw-bold text-muted mb-1">ORDENAR POR:</label>
                            <select id="filtroRentOrden" class="form-select form-select-sm fw-semibold" style="height: 38px; border-radius: 8px;" onchange="recargarRentabilidad()">
                                <option value="cantidad_desc" selected>Mayor Cantidad</option>
                                <option value="utilidad_desc">Mayor Ganancia (Bs.)</option>
                                <option value="margen_desc">Mayor Margen %</option>
                                <option value="estancados">Capital Inmovilizado</option>
                                <option value="nombre_asc">Nombre (A-Z)</option>
                            </select>
                        </div>

                        <!-- Buscador -->
                        <div class="col-12 col-md-4">
                            <label class="form-label small fw-bold text-muted mb-1">BUSCAR PRODUCTO / MARCA:</label>
                            <div class="input-group input-group-sm">
                                <span class="input-group-text bg-light border-end-0" style="border-radius: 8px 0 0 8px;"><i class="bi bi-search text-muted"></i></span>
                                <input type="text" id="filtroRentBuscar" class="form-control form-control-sm border-start-0" 
                                       placeholder="Ej: Cautica, PVC, Tramontina..." 
                                       style="height: 38px; border-radius: 0 8px 8px 0;" 
                                       oninput="debounceRecargarRentabilidad()">
                            </div>
                        </div>
                    </div>
                </div>

                <!-- ESTADO: CARGANDO -->
                <div id="loadingRentabilidad" class="py-5 text-center text-muted" style="display: none;">
                    <div class="spinner-border text-primary mb-2" role="status">
                        <span class="visually-hidden">Cargando análisis de rentabilidad...</span>
                    </div>
                    <p class="mb-0 fw-semibold">Analizando rotación, márgenes de ganancia y clientes...</p>
                </div>

                <!-- ESTADO: VACÍO -->
                <div id="emptyRentabilidad" class="py-5 text-center text-muted" style="display: none;">
                    <i class="bi bi-graph-down fs-1 text-secondary opacity-50 mb-2 d-block"></i>
                    <h6 class="fw-bold text-dark">No se encontraron productos para los criterios seleccionados</h6>
                    <small>Prueba ajustando el período, el enfoque de rotación o los términos de búsqueda.</small>
                </div>

                <!-- TABLA DE RESULTADOS -->
                <div class="card border-0 shadow-xs rounded-3 overflow-hidden bg-white" id="tablaContainerRentabilidad">
                    <div class="table-responsive" style="max-height: 480px;">
                        <table class="table table-hover align-middle mb-0" style="font-size: 0.875rem;">
                            <thead style="background: #1e293b; color: #ffffff; position: sticky; top: 0; z-index: 10;">
                                <tr>
                                    <th class="py-2.5 px-3 text-center" style="width: 45px; background: #1e293b; color: #ffffff;">#</th>
                                    <th class="py-2.5 px-3" style="min-width: 240px; background: #1e293b; color: #ffffff;">PRODUCTO & CÓDIGO</th>
                                    <th class="py-2.5 px-2 text-center" style="min-width: 90px; background: #1e293b; color: #ffffff;">STOCK</th>
                                    <th class="py-2.5 px-2 text-end" style="min-width: 120px; background: #1e293b; color: #ffffff;">COSTO / PRECIO</th>
                                    <th class="py-2.5 px-2 text-center" style="min-width: 100px; background: #1e293b; color: #ffffff;">VENDIDOS</th>
                                    <th class="py-2.5 px-2 text-end" style="min-width: 110px; background: #1e293b; color: #ffffff;">VENTAS (Bs.)</th>
                                    <th class="py-2.5 px-2 text-end" style="min-width: 120px; background: #1e293b; color: #ffffff;">UTILIDAD (Bs.)</th>
                                    <th class="py-2.5 px-2 text-center" style="min-width: 95px; background: #1e293b; color: #ffffff;">MARGEN %</th>
                                    <th class="py-2.5 px-3 text-center" style="min-width: 150px; background: #1e293b; color: #ffffff;">ROTACIÓN & TIEMPO</th>
                                    <th class="py-2.5 px-3" style="min-width: 220px; background: #1e293b; color: #ffffff;">TOP CLIENTES COMPRADORES</th>
                                </tr>
                            </thead>
                            <tbody id="tbodyRentabilidad">
                                <!-- Filas renderizadas dinámicamente -->
                            </tbody>
                        </table>
                    </div>
                </div>

            </div>

            <!-- Pie del Modal -->
            <div class="modal-footer d-flex align-items-center justify-content-between" style="background: #f8fafc;">
                <span class="text-muted small" id="infoFiltrosRentabilidad">
                    <i class="bi bi-info-circle me-1 text-primary"></i> Mostrando análisis del mes en curso
                </span>
                <button type="button" class="btn btn-modal-cancel" data-bs-dismiss="modal">Cerrar</button>
            </div>

        </div>
    </div>
</div>

<!-- ======================================================== -->
<!-- MODAL SECUNDARIO: DETALLE DE CLIENTES POR PRODUCTO       -->
<!-- ======================================================== -->
<div class="modal fade" id="modalDetalleClientesProducto" tabindex="-1" aria-labelledby="modalDetalleClientesLabel" aria-hidden="true" style="z-index: 1065;">
    <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            
            <div class="modal-header">
                <div>
                    <h5 class="modal-title" id="modalDetalleClientesLabel">
                        <i class="bi bi-people-fill me-2" style="color: #38bdf8;"></i>Clientes Compradores del Producto
                    </h5>
                    <small id="txtDetalleProdSubtitulo">Historial de clientes, unidades adquiridas y montos facturados</small>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>

            <div class="modal-body p-3">
                <div class="p-2.5 mb-3 bg-light rounded-3 border d-flex align-items-center justify-content-between">
                    <div>
                        <span class="badge bg-dark text-white me-2" id="txtDetalleProdCodigo">COD</span>
                        <strong class="text-dark" id="txtDetalleProdNombre" style="font-size: 0.95rem;">Nombre Producto</strong>
                    </div>
                    <span class="badge bg-primary text-white" id="txtDetalleProdMarca">Marca</span>
                </div>

                <div id="loadingDetalleClientes" class="py-4 text-center text-muted" style="display: none;">
                    <div class="spinner-border spinner-border-sm text-primary mb-2" role="status"></div>
                    <p class="mb-0 small fw-semibold">Consultando clientes que compraron este producto...</p>
                </div>

                <div id="emptyDetalleClientes" class="py-4 text-center text-muted" style="display: none;">
                    <i class="bi bi-person-x fs-2 text-secondary opacity-50 mb-1 d-block"></i>
                    <p class="mb-0 small fw-bold">No se registran compras de clientes para este producto en el período seleccionado.</p>
                </div>

                <div class="table-responsive" id="tablaDetalleClientesContainer">
                    <table class="table table-sm table-hover align-middle mb-0" style="font-size: 0.85rem;">
                        <thead class="table-light">
                            <tr>
                                <th class="text-center" style="width: 40px;">#</th>
                                <th>CLIENTE</th>
                                <th>CONTACTO</th>
                                <th class="text-center">COMPRAS</th>
                                <th class="text-end">CANTIDAD</th>
                                <th class="text-end">TOTAL GASTADO</th>
                                <th class="text-center">ÚLTIMA COMPRA</th>
                            </tr>
                        </thead>
                        <tbody id="tbodyDetalleClientes">
                            <!-- Filas dinámicas -->
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="modal-footer d-flex justify-content-end p-2 bg-light">
                <button type="button" class="btn btn-sm btn-modal-cancel" data-bs-dismiss="modal">Volver al Análisis</button>
            </div>

        </div>
    </div>
</div>

<!-- ============================================== -->
<!-- JAVASCRIPT DEL CATÁLOGO DE PRODUCTOS (ULTRA-RÁPIDO) -->
<!-- ============================================== -->
<script>
window.toggleSeccionUnidadSecundaria = function(checkbox, targetId, hiddenInputId) {
    const contenedor = document.getElementById(targetId);
    if (!contenedor) return;
    const selectSec = contenedor.querySelector('select[name="id_unidad_secundaria"]');
    const inputFactor = contenedor.querySelector('input[name="factor_conversion"]');
    const hiddenFlag = hiddenInputId ? document.getElementById(hiddenInputId) : null;
    if (hiddenFlag) hiddenFlag.value = checkbox.checked ? '1' : '0';

    if (checkbox.checked) {
        contenedor.style.display = 'block';
        if (selectSec) selectSec.required = true;
        if (inputFactor) inputFactor.required = true;
    } else {
        contenedor.style.display = 'none';
        if (selectSec) selectSec.required = false;
        if (inputFactor) inputFactor.required = false;
        // Limpiar campos y estados de error si se apaga el switch
        contenedor.querySelectorAll('input[type="number"], select').forEach(el => {
            el.value = '';
            el.classList.remove('is-invalid');
        });
        contenedor.querySelector('[name="vende_media_caja"][type="checkbox"]').checked = false;
    }
    previsualizarMediaCaja(contenedor);
};

function previsualizarMediaCaja(caja) {
    const config = caja.querySelector('[data-config-media-caja]');
    const checkbox = config.querySelector('[type="checkbox"]');
    const vista = config.querySelector('[data-vista-media-caja]');
    vista.hidden = !checkbox.checked;
    if (vista.hidden) return;

    const contenido = Number(caja.querySelector('[name="factor_conversion"]').value);
    const venta = Number(caja.querySelector('[name="precio_venta_secundario"]').value);
    const cliente = Number(caja.querySelector('[name="precio_cliente_secundario"]').value);
    if (contenido < 2 || contenido % 2 !== 0) {
        vista.textContent = 'Ingresa un contenido par de al menos 2 unidades.';
        return;
    }

    const importeMitad = precio => config.dataset.moneda + ' ' + (Math.round(Math.round(precio * 100) / 2) / 100).toFixed(2);
    const precios = venta > 0 || cliente > 0
        ? ' · Venta ' + importeMitad(venta || cliente) + ' · Cliente ' + importeMitad(cliente || venta)
        : ' · Ingresa el precio del empaque';
    vista.textContent = 'Media caja · ' + contenido / 2 + ' unidades' + precios;
}

window.validarSegundaUnidadFormulario = function(form, checkboxId, cajaId) {
    if (!form) return true;
    const checkbox = document.getElementById(checkboxId);
    const caja = document.getElementById(cajaId);
    if (!caja) return true;

    const selectSec = caja.querySelector('select[name="id_unidad_secundaria"]');
    const inputFactor = caja.querySelector('input[name="factor_conversion"]');
    const inputPVSec = caja.querySelector('input[name="precio_venta_secundario"]');
    const inputPCSec = caja.querySelector('input[name="precio_cliente_secundario"]');

    [selectSec, inputFactor, inputPVSec, inputPCSec].forEach(el => el && el.classList.remove('is-invalid'));

    const factorVal = parseFloat(inputFactor?.value || '');
    const pvsVal = parseFloat(inputPVSec?.value || '');
    const pcsVal = parseFloat(inputPCSec?.value || '');

    if (!checkbox || !checkbox.checked) {
        return true;
    }

    const notificarError = (el, msg) => {
        if (el) {
            el.classList.add('is-invalid');
            el.focus();
            el.scrollIntoView({ behavior: 'smooth', block: 'center' });
        }
        if (typeof window.mostrarAlertaFlotante === 'function') {
            window.mostrarAlertaFlotante(msg, 'warning', 5500);
        } else {
            alert(msg);
        }
        return false;
    };

    if (!selectSec || !selectSec.value) {
        return notificarError(selectSec, 'Debes seleccionar la Unidad Secundaria (Caja, Paquete, Rollo, etc.).');
    }
    if (!inputFactor || isNaN(factorVal) || factorVal <= 0) {
        return notificarError(inputFactor, 'Debes ingresar el Contenido (unidades base por empaque) mayor a 0.');
    }
    if ((isNaN(pvsVal) || pvsVal <= 0) && (isNaN(pcsVal) || pcsVal <= 0)) {
        return notificarError(inputPVSec, 'Debes ingresar al menos un Precio por Empaque (Precio Venta o Precio Cliente) mayor a 0.');
    }
    if (caja.querySelector('[name="vende_media_caja"][type="checkbox"]').checked && (factorVal < 2 || factorVal % 2 !== 0)) {
        return notificarError(inputFactor, 'Para ofrecer media caja, el contenido del empaque debe ser un número par de al menos 2 unidades.');
    }
    return true;
};

document.addEventListener('DOMContentLoaded', function() {
    ['cajaUnidadSecundariaNuevo', 'cajaUnidadSecundariaEdit'].forEach(id => {
        const caja = document.getElementById(id);
        caja?.addEventListener('input', () => previsualizarMediaCaja(caja));
    });

    // Delegación de eventos para Abrir Modal Editar y Eliminar Dinámico
    const modalEditarEl = document.getElementById('modalEditarProducto');
    const modalEditar = modalEditarEl ? new bootstrap.Modal(modalEditarEl) : null;
    const formEditar = document.getElementById('formEditarProducto');

    const modalEliminarEl = document.getElementById('modalEliminarProducto');
    const modalEliminar = modalEliminarEl ? new bootstrap.Modal(modalEliminarEl) : null;
    const formEliminar = document.getElementById('formEliminarProducto');
    const txtEliminarNombre = document.getElementById('nombreProductoEliminar');

    document.addEventListener('click', function(e) {
        // Clic en Editar
        const btnEdit = e.target.closest('.btn-abrir-editar-prod');
        if (btnEdit && formEditar) {
            const id = btnEdit.dataset.id;
            formEditar.action = '/productos/' + id;

            document.getElementById('editNombre').value = btnEdit.dataset.nombre || '';
            document.getElementById('editCodigo').value = btnEdit.dataset.codigo || '';
            document.getElementById('editDescripcion').value = btnEdit.dataset.descripcion || '';
            document.getElementById('editPrecioVenta').value = btnEdit.dataset.precioVenta || '';
            document.getElementById('editPrecioCliente').value = btnEdit.dataset.precioCliente || '';
            document.getElementById('editCosto').value = btnEdit.dataset.costo || '0.00';
            document.getElementById('editCategoria').value = btnEdit.dataset.idCategoria || '';
            document.getElementById('editMarca').value = btnEdit.dataset.idMarca || '';
            document.getElementById('editUnidad').value = btnEdit.dataset.idUnidad || '';
            document.getElementById('editStockMinimo').value = btnEdit.dataset.stockMinimo || '5';

            const btnRegen = document.getElementById('btnRegenerarCodigoEdit');
            if (btnRegen) {
                btnRegen.dataset.productoId = id;
            }

            // Datos de unidad secundaria
            const idSec = btnEdit.dataset.idUnidadSec;
            const factorConv = parseFloat(btnEdit.dataset.factorConversion) || 1;
            const pVentaSec = btnEdit.dataset.precioVentaSec;
            const pClienteSec = btnEdit.dataset.precioClienteSec;
            const tieneSec = !!(idSec && idSec !== '' && idSec !== 'null');

            const checkSec = document.getElementById('checkHabilitarSecEdit');
            const cajaSec = document.getElementById('cajaUnidadSecundariaEdit');
            const selectUnidadSec = document.getElementById('editUnidadSec');
            const inputFactorEdit = document.getElementById('editFactorConversion');
            const hiddenFlagEdit = document.getElementById('inputHabilitarSecEdit');

            if (checkSec && cajaSec) {
                checkSec.checked = tieneSec;
                if (hiddenFlagEdit) hiddenFlagEdit.value = tieneSec ? '1' : '0';
                cajaSec.style.display = tieneSec ? 'block' : 'none';
                cajaSec.querySelectorAll('input, select').forEach(el => el.classList.remove('is-invalid'));
                if (selectUnidadSec) {
                    selectUnidadSec.required = tieneSec;
                    selectUnidadSec.value = tieneSec ? idSec : '';
                }
                if (inputFactorEdit) {
                    inputFactorEdit.required = tieneSec;
                    inputFactorEdit.value = tieneSec ? (btnEdit.dataset.factorConversion || '') : '';
                }
                document.getElementById('editPrecioVentaSec').value = (tieneSec && pVentaSec && parseFloat(pVentaSec) > 0) ? pVentaSec : '';
                document.getElementById('editPrecioClienteSec').value = (tieneSec && pClienteSec && parseFloat(pClienteSec) > 0) ? pClienteSec : '';
                document.getElementById('editarMediaCaja').checked = tieneSec && btnEdit.dataset.vendeMediaCaja === '1';
                previsualizarMediaCaja(cajaSec);
            }

            formEditar.dataset.preciosAnteriores = JSON.stringify({
                precio_venta: btnEdit.dataset.precioVenta || '',
                precio_cliente: btnEdit.dataset.precioCliente || '',
                precio_venta_secundario: pVentaSec || '',
                precio_cliente_secundario: pClienteSec || ''
            });
            formEditar.elements.motivo_cambio_precio.value = '';
            if (modalEditar) modalEditar.show();
            return;
        }

        // Clic en Eliminar
        const btnDelete = e.target.closest('.btn-abrir-eliminar-prod');
        if (btnDelete && formEliminar) {
            const id = btnDelete.dataset.id;
            const nombre = btnDelete.dataset.nombre || 'este producto';
            formEliminar.action = '/productos/' + id;
            if (txtEliminarNombre) txtEliminarNombre.textContent = `"${nombre}"`;
            if (modalEliminar) modalEliminar.show();
            return;
        }
    });

    const tabla = document.getElementById('tablaProductos');
    const tbody = tabla ? tabla.querySelector('tbody') : null;
    const buscador = document.getElementById('buscadorProductos');
    const filtroCat = document.getElementById('filtroCategoria');
    const filtroStock = document.getElementById('filtroStock');
    const contador = document.getElementById('contadorVisibles');

    if (!tabla || !tbody) return;

    function indexarFila(tr) {
        const sortValues = Array.from(tr.children, td => {
            const raw = td.getAttribute('data-sort-value') ?? '';
            const n = Number(raw);
            const isNum = raw !== '' && !isNaN(n);
            return isNum ? n : raw.toLowerCase();
        });

        return {
            tr: tr,
            texto: (tr.innerText || tr.textContent).toLowerCase(),
            categoria: tr.getAttribute('data-categoria') || '',
            estadoStock: tr.getAttribute('data-estado-stock') || '',
            sortValues: sortValues
        };
    }
    let cacheFilas = Array.from(tbody.querySelectorAll('tr.fila-producto'), indexarFila);

    function escapeHtml(str) {
        if (!str) return '';
        const d = document.createElement('div');
        d.textContent = str;
        return d.innerHTML;
    }

    const monedaSimbolo = '{{ $monedaSimbolo ?? "Bs." }}';
    const paisOperacion = '{{ $paisOperacion ?? "BO" }}';
    const modalidadPeruActiva = {{ $modalidadPeruActiva ? 'true' : 'false' }};
    let tasaVentaActual = {{ (float)($tipoCambio->tasa_venta ?? 3.6) }};

    document.addEventListener('tipo-cambio:actualizado', ({ detail: tasa }) => {
        if (tasaVentaActual === tasa.tasa_venta) return;
        tasaVentaActual = tasa.tasa_venta;
        document.querySelectorAll('[data-precio-equivalente]').forEach(elemento => {
            elemento.textContent = formatMonedaSecundaria(elemento.dataset.precioEquivalente);
        });
    });

    function formatMoneda(val) {
        const num = parseFloat(val) || 0;
        return monedaSimbolo + ' ' + num.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }

    function formatMonedaSecundaria(val) {
        if (!modalidadPeruActiva) return '';
        const num = parseFloat(val) || 0;
        if (num <= 0 || !tasaVentaActual) return '';
        if (paisOperacion === 'PE') {
            const bs = num * tasaVentaActual;
            return `🇧🇴 Bs. ${bs.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`;
        } else {
            const sol = num / tasaVentaActual;
            return `🇵🇪 S/ ${sol.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`;
        }
    }

    function formatEntero(val) {
        const num = Math.round(parseFloat(val) || 1);
        return num.toLocaleString('en-US');
    }

    // Actualización visual y en memoria en tiempo real (0 recarga de página)
    function actualizarFilaEnTabla(p) {
        const tr = document.getElementById('fila-producto-' + p.id);
        if (!tr) return;

        // 1. Atributos de fila
        tr.setAttribute('data-categoria', p.id_categoria || '');

        // 2. Columna Nombre (Col 0)
        const tdNombre = tr.querySelector('.col-nombre');
        if (tdNombre) {
            tdNombre.setAttribute('data-sort-value', (p.nombre || '').toLowerCase());
            const elNombre = tdNombre.querySelector('.prod-nombre');
            if (elNombre) elNombre.textContent = p.nombre;

            const subInfo = tdNombre.querySelector('.sub-info-prod');
            if (subInfo) {
                let htmlBadges = '';
                if (p.categoria_nombre) {
                    htmlBadges += `<span class="badge bg-light text-secondary border">${escapeHtml(p.categoria_nombre)}</span>`;
                }
                if (p.unidad_nombre) {
                    htmlBadges += `<span class="d-inline-flex align-items-center text-nowrap"><i class="bi bi-rulers me-1"></i>${escapeHtml(p.unidad_nombre)}</span>`;
                }
                if (p.id_unidad_secundaria && p.unidad_secundaria_nombre) {
                    const factor = formatEntero(p.factor_conversion);
                    htmlBadges += `
                        <span class="badge bg-primary bg-opacity-10 text-primary border border-primary-subtle d-inline-flex align-items-center text-nowrap" style="width: auto; height: auto;" title="Venta dual: ${escapeHtml(p.unidad_secundaria_nombre)} con factor ${factor} ${escapeHtml(p.unidad_nombre || 'u.')}">
                            <i class="bi bi-boxes me-1"></i>${escapeHtml(p.unidad_secundaria_nombre)} (x${factor})
                        </span>`;
                }
                if (p.media_caja) {
                    htmlBadges += `<span class="badge bg-info-subtle text-info-emphasis border border-info-subtle">Media caja (x${Number(p.media_caja.factor)})</span>`;
                }
                subInfo.innerHTML = htmlBadges;
            }
        }

        // 3. Columna Código (Col 1)
        const tdCodigo = tr.querySelector('.col-codigo');
        if (tdCodigo) {
            tdCodigo.setAttribute('data-sort-value', p.codigo || '');
            const elCod = tdCodigo.querySelector('.prod-codigo');
            if (elCod) elCod.textContent = p.codigo || '';
        }

        // 4. Columna Marca (Col 2)
        const tdMarca = tr.querySelector('.col-marca');
        if (tdMarca) {
            tdMarca.setAttribute('data-sort-value', (p.marca_nombre || '').toLowerCase());
            if (p.marca_nombre) {
                tdMarca.innerHTML = `<span class="badge bg-light text-dark border px-2 py-1 fw-bold">${escapeHtml(p.marca_nombre)}</span>`;
            } else {
                tdMarca.innerHTML = `<span class="text-muted small">—</span>`;
            }
        }

        // 5. Columna Precio Venta (Col 3)
        const tdPrecioVenta = tr.querySelector('.col-precio-venta');
        if (tdPrecioVenta) {
            tdPrecioVenta.setAttribute('data-sort-value', p.precio_venta || 0);
            const secBadgePV = formatMonedaSecundaria(p.precio_venta);
            let htmlPV = `
                <div class="prod-precio">${formatMoneda(p.precio_venta)}</div>
                ${secBadgePV ? `<div class="badge bg-light text-secondary border px-1.5 py-0.5 mt-0.5" style="font-size: 0.78125rem; font-weight: 700;" data-precio-equivalente="${Number(p.precio_venta)}">${secBadgePV}</div>` : ''}
                <small class="text-muted d-block" style="font-size: 0.78125rem;">Ocasional (${escapeHtml(p.unidad_nombre || 'Base')})</small>
            `;
            if (p.precio_venta_secundario && p.precio_venta_secundario > 0) {
                htmlPV += `
                    <div class="mt-1 pt-1 border-top border-light-subtle" title="Precio por ${escapeHtml(p.unidad_secundaria_nombre || 'Empaque')}">
                        <span class="fw-bold text-primary" style="font-size: 0.875rem;">${formatMoneda(p.precio_venta_secundario)}</span>
                        <small class="text-muted d-block" style="font-size: 0.78125rem;">/ ${escapeHtml(p.unidad_secundaria_nombre || 'Empaque')}</small>
                    </div>
                `;
            }
            tdPrecioVenta.innerHTML = htmlPV;
        }

        // 6. Columna Precio Cliente (Col 4)
        const tdPrecioCliente = tr.querySelector('.col-precio-cliente');
        if (tdPrecioCliente) {
            const valSort = (p.precio_cliente !== null && p.precio_cliente > 0) ? p.precio_cliente : p.precio_venta;
            tdPrecioCliente.setAttribute('data-sort-value', valSort);
            const secBadgePC = formatMonedaSecundaria(p.precio_cliente);
            let htmlPC = '';
            if (p.precio_cliente !== null && p.precio_cliente > 0) {
                htmlPC += `
                    <div class="prod-precio-cliente">${formatMoneda(p.precio_cliente)}</div>
                    ${secBadgePC ? `<div class="badge bg-light text-secondary border px-1.5 py-0.5 mt-0.5" style="font-size: 0.78125rem; font-weight: 700;" data-precio-equivalente="${Number(p.precio_cliente)}">${secBadgePC}</div>` : ''}
                    <span class="badge-precio-cliente d-inline-flex align-items-center gap-1">
                        <i class="bi bi-tag-fill" style="font-size: 0.78125rem;"></i> Regular
                    </span>
                `;
            } else {
                htmlPC += `
                    <div class="text-muted small fw-semibold" title="Sin precio especial: aplica precio venta">
                        <span>—</span>
                        <small class="d-block text-muted" style="font-size: 0.78125rem;">P. Venta</small>
                    </div>
                `;
            }
            if (p.precio_cliente_secundario && p.precio_cliente_secundario > 0) {
                htmlPC += `
                    <div class="mt-1 pt-1 border-top border-light-subtle" title="Precio cliente por ${escapeHtml(p.unidad_secundaria_nombre || 'Empaque')}">
                        <span class="fw-bold" style="font-size: 0.875rem; color: #0284c7;">${formatMoneda(p.precio_cliente_secundario)}</span>
                        <small class="text-muted d-block" style="font-size: 0.78125rem;">/ ${escapeHtml(p.unidad_secundaria_nombre || 'Empaque')} (Reg)</small>
                    </div>
                `;
            }
            tdPrecioCliente.innerHTML = htmlPC;
        }

        // 7. Columna Costo (Col 5)
        const tdCosto = tr.querySelector('.col-costo');
        if (tdCosto) {
            tdCosto.setAttribute('data-sort-value', p.costo || 0);
            tdCosto.innerHTML = `<div class="prod-costo">${formatMoneda(p.costo)}</div>`;
        }

        // 7b. Actualizar Stock / Estado Semáforo (Col 6) si cambió stock_minimo
        const stockAct = parseInt(p.stock) || 0;
        const stockMin = parseInt(p.stock_minimo) > 0 ? parseInt(p.stock_minimo) : 5;
        const umbralAlt = Math.max(stockMin * 2, stockMin + 5);
        let estadoStk = 'optimo';
        let badgeStkHtml = '';
        if (stockAct <= 0) {
            estadoStk = 'sin_stock';
            badgeStkHtml = `<span class="badge bg-danger text-white border border-danger px-3 py-2 fs-6 fw-bold">0 UND.</span><div class="text-danger small fw-bold mt-1" style="font-size: 0.78125rem;">Agotado</div>`;
        } else if (stockAct <= stockMin) {
            estadoStk = 'critico';
            badgeStkHtml = `<span class="badge bg-danger-subtle text-danger border border-danger-subtle px-3 py-2 fs-6 fw-bold">${stockAct} UND.</span><div class="text-danger small fw-bold mt-1" style="font-size: 0.78125rem;"><i class="bi bi-exclamation-triangle-fill me-1"></i>¡Crítico! Mín: ${stockMin}</div>`;
        } else if (stockAct <= umbralAlt) {
            estadoStk = 'alerta';
            badgeStkHtml = `<span class="badge bg-warning-subtle text-dark border border-warning px-3 py-2 fs-6 fw-bold" style="background-color: #fef3c7 !important; color: #92400e !important;">${stockAct} UND.</span><div class="small fw-bold mt-1" style="font-size: 0.78125rem; color: #b45309;"><i class="bi bi-clock-history me-1"></i>Por agotarse (Mín: ${stockMin})</div>`;
        } else {
            badgeStkHtml = `<span class="badge bg-success-subtle text-success border border-success-subtle px-3 py-2 fs-6 fw-bold">${stockAct} UND.</span><div class="text-success small fw-semibold mt-1" style="font-size: 0.78125rem;">Óptimo</div>`;
        }
        tr.setAttribute('data-estado-stock', estadoStk);
        tr.setAttribute('data-stock', stockAct);
        tr.setAttribute('data-precio-venta', parseFloat(p.precio_venta) || 0);
        const tdStock = tr.querySelector('.col-stock');
        if (tdStock) {
            tdStock.setAttribute('data-sort-value', stockAct);
            tdStock.innerHTML = badgeStkHtml;
        }

        // 8. Actualizar atributos en botón Editar
        const btnEdit = tr.querySelector('.btn-abrir-editar-prod');
        if (btnEdit) {
            btnEdit.dataset.nombre = p.nombre || '';
            btnEdit.dataset.codigo = p.codigo || '';
            btnEdit.dataset.descripcion = p.descripcion || '';
            btnEdit.dataset.precioVenta = p.precio_venta ?? '';
            btnEdit.dataset.precioCliente = (p.precio_cliente !== null) ? p.precio_cliente : '';
            btnEdit.dataset.costo = p.costo || '0.00';
            btnEdit.dataset.idCategoria = p.id_categoria || '';
            btnEdit.dataset.idMarca = p.id_marca || '';
            btnEdit.dataset.idUnidad = p.id_unidad || '';
            btnEdit.dataset.idUnidadSec = p.id_unidad_secundaria || '';
            btnEdit.dataset.factorConversion = p.factor_conversion ? String(parseFloat(p.factor_conversion)) : '1';
            btnEdit.dataset.vendeMediaCaja = p.vende_media_caja ? '1' : '0';
            btnEdit.dataset.precioVentaSec = (p.precio_venta_secundario !== null && p.precio_venta_secundario !== undefined) ? p.precio_venta_secundario : '';
            btnEdit.dataset.precioClienteSec = (p.precio_cliente_secundario !== null && p.precio_cliente_secundario !== undefined) ? p.precio_cliente_secundario : '';
            btnEdit.dataset.stockMinimo = p.stock_minimo || '5';
        }

        // Botón Eliminar
        const btnDel = tr.querySelector('.btn-abrir-eliminar-prod');
        if (btnDel) {
            btnDel.dataset.nombre = p.nombre || '';
        }

        // 9. Actualizar caché en memoria para que búsqueda y orden sigan funcionando al 100%
        const idxCache = cacheFilas.findIndex(item => item.tr === tr);
        if (idxCache !== -1) {
            cacheFilas[idxCache] = indexarFila(tr);
        }
        recalcularKpisProductos();

        // Destello visual sutil de confirmación
        tr.style.transition = 'background-color 0.4s ease';
        tr.style.backgroundColor = '#ecfdf5';
        setTimeout(() => {
            tr.style.backgroundColor = '';
        }, 1200);
    }

    function recalcularKpisProductos() {
        let total = cacheFilas.length;
        let totalStock = 0;
        let criticos = 0;
        let alerta = 0;
        let valor = 0;
        cacheFilas.forEach(item => {
            const stk = parseInt(item.tr.getAttribute('data-stock')) || 0;
            const pv = parseFloat(item.tr.getAttribute('data-precio-venta')) || 0;
            const est = item.tr.getAttribute('data-estado-stock') || '';
            totalStock += stk;
            valor += (stk * pv);
            if (est === 'critico' || est === 'sin_stock') criticos++;
            else if (est === 'alerta') alerta++;
        });
        const elTot = document.getElementById('kpiTotalProductos');
        const elStk = document.getElementById('kpiTotalStock');
        const elCri = document.getElementById('kpiProductosCriticos');
        const elSub = document.getElementById('kpiSubCriticos');
        const elVal = document.getElementById('kpiValorInventario');
        if (elTot) elTot.textContent = total;
        if (elStk) elStk.textContent = totalStock.toLocaleString('en-US');
        if (elCri) {
            elCri.textContent = criticos;
            elCri.className = 'stat-val-prod ' + (criticos > 0 ? 'text-danger' : 'text-secondary');
        }
        if (elSub) {
            elSub.innerHTML = alerta > 0
                ? `<span class="text-warning-emphasis fw-bold">+${alerta} por agotarse</span>`
                : 'artículos bajo mín.';
        }
        if (elVal) {
            elVal.innerHTML = `<span class="stat-currency">${monedaSimbolo}</span> ${valor.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`;
        }
    }

    // Validación estricta de Segunda Unidad al crear Nuevo Producto
    const formNuevo = document.getElementById('formNuevoProducto');
    if (formNuevo) {
        formNuevo.addEventListener('submit', function(e) {
            if (!window.validarSegundaUnidadFormulario(formNuevo, 'checkHabilitarUnidadSecundaria', 'cajaUnidadSecundariaNuevo')) {
                e.preventDefault();
            }
        });
    }

    // Interceptar guardado de edición vía AJAX (0 recargas, ultra-rápido)
    if (formEditar) {
        formEditar.addEventListener('submit', async function(e) {
            e.preventDefault();

            if (!window.validarSegundaUnidadFormulario(formEditar, 'checkHabilitarSecEdit', 'cajaUnidadSecundariaEdit')) {
                return;
            }

            const datosPrecios = JSON.parse(formEditar.dataset.preciosAnteriores || '{}');
            const formData = new FormData(formEditar);
            const camposPrecio = {{ \Illuminate\Support\Js::from(\App\Services\GestionPrecios::CAMPOS) }};
            const valores = Object.fromEntries(Object.keys(camposPrecio).map(campo => [campo, formData.get(campo) || '']));
            if (formData.get('habilitar_unidad_secundaria') === '1' && formData.get('id_unidad_secundaria')) {
                if (Number(valores.precio_venta_secundario) <= 0) valores.precio_venta_secundario = valores.precio_cliente_secundario;
                if (Number(valores.precio_cliente_secundario) <= 0) valores.precio_cliente_secundario = valores.precio_venta_secundario;
            }
            const importe = valor => valor === '' ? 'Sin tarifa' : Number(valor).toFixed(2);
            const cambios = Object.keys(datosPrecios)
                .filter(campo => importe(datosPrecios[campo]) !== importe(valores[campo]))
                .map(campo => camposPrecio[campo] + ': ' + importe(datosPrecios[campo]) + ' → ' + importe(valores[campo]));
            if (cambios.length) {
                if (!confirm('¿Confirmas estos cambios de precio?\n\n' + cambios.join('\n'))) return;
                formData.set('confirmar_cambio_precio', '1');
            }
            Object.entries(datosPrecios).forEach(([campo, valor]) => {
                formData.append('precios_anteriores[' + campo + ']', valor);
            });

            const btnSubmit = formEditar.querySelector('button[type="submit"]');
            const originalText = btnSubmit ? btnSubmit.innerHTML : 'Actualizar Producto';
            if (btnSubmit) {
                btnSubmit.disabled = true;
                btnSubmit.innerHTML = '<span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span> Guardando...';
            }

            try {
                const response = await fetch(formEditar.action, {
                    method: 'POST',
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json'
                    },
                    body: formData
                });

                const data = await response.json();

                if (response.ok && data.success) {
                    if (modalEditar) modalEditar.hide();
                    if (data.producto) {
                        actualizarFilaEnTabla(data.producto);
                    }
                    if (typeof window.mostrarAlertaFlotante === 'function') {
                        window.mostrarAlertaFlotante(data.message || '¡Producto actualizado correctamente!', 'success', 5000);
                    }
                } else {
                    let errMsg = data.message || 'Error al actualizar el producto.';
                    if (data.errors) {
                        const firstKey = Object.keys(data.errors)[0];
                        if (firstKey && data.errors[firstKey].length > 0) {
                            errMsg = data.errors[firstKey][0];
                        }
                    }
                    if (typeof window.mostrarAlertaFlotante === 'function') {
                        window.mostrarAlertaFlotante(errMsg, 'danger', 5000);
                    } else {
                        alert(errMsg);
                    }
                }
            } catch (err) {
                console.error('Error al actualizar vía AJAX:', err);
                if (typeof window.mostrarAlertaFlotante === 'function') {
                    window.mostrarAlertaFlotante('Ocurrió un error inesperado al actualizar el producto.', 'danger', 5000);
                } else {
                    alert('Ocurrió un error inesperado al actualizar.');
                }
            } finally {
                if (btnSubmit) {
                    btnSubmit.disabled = false;
                    btnSubmit.innerHTML = originalText;
                }
            }
        });
    }

    // Interceptar eliminación de producto vía AJAX
    if (formEliminar) {
        formEliminar.addEventListener('submit', async function(e) {
            e.preventDefault();

            const btnSubmit = formEliminar.querySelector('button[type="submit"]');
            const originalText = btnSubmit ? btnSubmit.innerHTML : 'Sí, Eliminar';
            if (btnSubmit) {
                btnSubmit.disabled = true;
                btnSubmit.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Eliminando...';
            }

            try {
                const formData = new FormData(formEliminar);
                const response = await fetch(formEliminar.action, {
                    method: 'POST',
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json'
                    },
                    body: formData
                });

                const data = await response.json();

                if (response.ok && data.success) {
                    if (modalEliminar) modalEliminar.hide();

                    const tr = document.getElementById('fila-producto-' + data.id);
                    if (tr) {
                        tr.style.transition = 'all 0.35s ease';
                        tr.style.opacity = '0';
                        tr.style.transform = 'scale(0.96)';
                        setTimeout(() => {
                            tr.remove();
                            const idx = cacheFilas.findIndex(item => item.tr === tr);
                            if (idx !== -1) cacheFilas.splice(idx, 1);
                            filtrarTabla();
                            recalcularKpisProductos();
                        }, 350);
                    }

                    if (typeof window.mostrarAlertaFlotante === 'function') {
                        window.mostrarAlertaFlotante(data.message || '¡Producto eliminado con éxito!', 'success', 5000);
                    }
                } else {
                    let errMsg = data.message || 'No se pudo eliminar el producto.';
                    if (modalEliminar) modalEliminar.hide();
                    if (typeof window.mostrarAlertaFlotante === 'function') {
                        window.mostrarAlertaFlotante(errMsg, 'danger', 5000);
                    } else {
                        alert(errMsg);
                    }
                }
            } catch (err) {
                console.error('Error al eliminar vía AJAX:', err);
                if (modalEliminar) modalEliminar.hide();
                if (typeof window.mostrarAlertaFlotante === 'function') {
                    window.mostrarAlertaFlotante('Ocurrió un error al eliminar el producto.', 'danger', 5000);
                }
            } finally {
                if (btnSubmit) {
                    btnSubmit.disabled = false;
                    btnSubmit.innerHTML = originalText;
                }
            }
        });
    }

    // 2. Filtrado dinámico optimizado en memoria (Multi-palabra inteligente)
    let debounceTimer = null;
    function filtrarTabla() {
        const texto = buscador ? buscador.value.toLowerCase().trim() : '';
        const cat = filtroCat ? filtroCat.value : '';
        const stockState = filtroStock ? filtroStock.value : '';
        const palabras = texto.split(/\s+/).filter(Boolean);
        let visibles = 0;

        for (let i = 0; i < cacheFilas.length; i++) {
            const item = cacheFilas[i];
            const coincideTexto = palabras.length === 0 || palabras.every(p => item.texto.includes(p));
            const coincideCat = (cat === '' || item.categoria === cat);

            let coincideStock = true;
            if (stockState === 'critico') {
                coincideStock = (item.estadoStock === 'critico' || item.estadoStock === 'sin_stock');
            } else if (stockState !== '') {
                coincideStock = (item.estadoStock === stockState);
            }

            if (coincideTexto && coincideCat && coincideStock) {
                if (item.tr.style.display !== '') item.tr.style.display = '';
                visibles++;
            } else {
                if (item.tr.style.display !== 'none') item.tr.style.display = 'none';
            }
        }

        if (contador) contador.textContent = visibles;
        document.getElementById('contadorTotalProductos').textContent = cacheFilas.length;
        const sinCoincidencias = document.getElementById('filaSinCoincidencias');
        const filtroActivo = Boolean(texto || cat || stockState);
        sinCoincidencias.hidden = visibles > 0 || !filtroActivo;
        document.getElementById('filaCatalogoVacio').hidden = cacheFilas.length > 0 || filtroActivo;
    }

    if (buscador) {
        buscador.addEventListener('input', function() {
            clearTimeout(debounceTimer);
            debounceTimer = setTimeout(filtrarTabla, 80);
        });
    }
    if (filtroCat) filtroCat.addEventListener('change', filtrarTabla);
    if (filtroStock) filtroStock.addEventListener('change', filtrarTabla);

    // 3. Ordenamiento Ultrarrápido (<10ms) usando caché en memoria y DocumentFragment (0 bloqueos)
    const headers = tabla.querySelectorAll('th.sortable');
    let colActual = 0; // Inicia ordenado alfabéticamente por Nombre de Producto (Col 0)
    let ordenAsc = true;

    function ordenarTabla() {
        cacheFilas.sort((a, b) => {
            const valA = a.sortValues[colActual];
            const valB = b.sortValues[colActual];
            const sentido = ordenAsc ? 1 : -1;
            if (typeof valA === 'number' && typeof valB === 'number') return sentido * (valA - valB);
            if (valA < valB) return -sentido;
            if (valA > valB) return sentido;
            return 0;
        });
        const fragmento = document.createDocumentFragment();
        cacheFilas.forEach(item => fragmento.appendChild(item.tr));
        tbody.insertBefore(fragmento, document.getElementById('filaSinCoincidencias'));
    }

    headers.forEach((header, index) => {
        header.style.cursor = 'pointer';
        header.title = 'Haz clic para ordenar de forma instantánea';

        header.addEventListener('click', () => {
            ordenAsc = (colActual === index) ? !ordenAsc : true;
            colActual = index;

            // Actualizar iconos visuales de cabecera
            headers.forEach(h => {
                const icon = h.querySelector('.icono-orden');
                if (icon) {
                    icon.className = 'icono-orden bi bi-arrow-down-up ms-1';
                    icon.style.opacity = '0.5';
                }
            });

            const iconActual = header.querySelector('.icono-orden');
            if (iconActual) {
                iconActual.className = `icono-orden bi ${ordenAsc ? 'bi-caret-down-fill text-primary' : 'bi-caret-up-fill text-primary'} ms-1`;
                iconActual.style.opacity = '1';
            }

            ordenarTabla();
        });
    });

    const btnActualizar = document.getElementById('btnActualizarProductos');
    const estadoActualizacion = document.getElementById('estadoActualizacionProductos');
    const indicadores = document.getElementById('indicadoresCatalogo');

    btnActualizar.addEventListener('click', async () => {
        const etiqueta = btnActualizar.innerHTML;
        btnActualizar.disabled = true;
        btnActualizar.textContent = 'Actualizando…';
        estadoActualizacion.hidden = true;

        try {
            const respuesta = await fetch(btnActualizar.dataset.url, {cache: 'no-store'});
            if (!respuesta.ok || respuesta.redirected) {
                throw new Error(respuesta.redirected ? 'Recarga la página si tu sesión venció.' : 'No se pudo actualizar el catálogo. Inténtalo de nuevo.');
            }
            const vista = new DOMParser().parseFromString(await respuesta.text(), 'text/html');
            const nuevasFilas = vista.querySelector('#tablaProductos tbody');
            const nuevosIndicadores = vista.getElementById('indicadoresCatalogo');
            const categoriasActualizadas = vista.getElementById('filtroCategoria');
            if (!nuevasFilas || !nuevosIndicadores || !categoriasActualizadas) {
                throw new Error('No se recibieron los datos del catálogo. Inténtalo de nuevo.');
            }

            const categoriaActiva = filtroCat.selectedOptions[0];
            if (categoriaActiva?.value && !Array.from(categoriasActualizadas.options).some(opcion => opcion.value === categoriaActiva.value)) {
                categoriasActualizadas.append(categoriaActiva.cloneNode(true));
            }
            const valorCategoria = filtroCat.value;
            filtroCat.replaceChildren(...categoriasActualizadas.children);
            filtroCat.value = valorCategoria;

            const desplazamiento = tabla.parentElement.scrollLeft;
            tbody.replaceChildren(...nuevasFilas.children);
            indicadores.replaceChildren(...nuevosIndicadores.children);
            cacheFilas = Array.from(tbody.querySelectorAll('tr.fila-producto'), indexarFila);
            ordenarTabla();
            filtrarTabla();
            tabla.parentElement.scrollLeft = desplazamiento;
            estadoActualizacion.classList.remove('text-danger');
            estadoActualizacion.textContent = 'Catálogo actualizado.';
        } catch (error) {
            estadoActualizacion.classList.add('text-danger');
            estadoActualizacion.textContent = error instanceof TypeError
                ? 'No se pudo conectar para actualizar el catálogo. Inténtalo de nuevo.'
                : error.message;
        } finally {
            btnActualizar.innerHTML = etiqueta;
            btnActualizar.disabled = false;
            estadoActualizacion.hidden = false;
        }
    });

    // 3. Generador de Códigos Estándar Ferretero
    const prefijosFerreteria = {
        'UNION PATENTE': 'UNP', 'TAPON HEMBRA': 'TPH', 'TAPON MACHO': 'TPM',
        'RED BUJE': 'RDB', 'REDUCCION BUJE': 'RDB', 'RED COPA': 'RDC', 'REDUCCION COPA': 'RDC',
        'CAÑERIA PVC': 'CAN-PVC', 'CANERIA PVC': 'CAN-PVC', 'CAÑERIA': 'CAN', 'CANERIA': 'CAN',
        'CABLE ALAMBRE': 'CAB-A', 'CABLE FLEXIBLE': 'CAB-F', 'CABLE CORDON COPLAS BIPOLAR': 'CAB-CCB',
        'CABLE CORDON COPLAS': 'CAB-CC', 'CABLE 7 HILOS': 'CAB-7H', 'CABLE': 'CAB',
        'CARPA': 'CRP', 'CHAPA PERFIL ESTRECHO INOX': 'CHP-PE-INOX', 'CHAPA PERFIL ESTRECHO': 'CHP-PE',
        'CHAPA CLASSIC': 'CHP-CL', 'CHAPA': 'CHP', 'CLAVO': 'CLV', 'CODO ROSCA': 'COD-R', 'CODO': 'COD',
        'TEE ROSCA': 'TEE-R', 'TEE': 'TEE', 'UNION': 'UNI', 'NIPLE': 'NIP', 'CUPLA': 'CUP',
        'BRIDA': 'BRI', 'TAPON': 'TAP', 'VALVULA': 'VAL', 'LLAVE': 'LLV', 'TUBO': 'TUB',
        'PEGAMENTO': 'PEG', 'CINTA': 'CNT', 'ALAMBRE': 'ALM', 'TORNILLO': 'TOR', 'PERNO': 'PER',
        'TUERCA': 'TUE', 'ARANDELA': 'ARA'
    };

    const palabrasIgnorar = ['KRONA', 'ACTARI', 'PLAMAT', 'EXT', 'ESPEJO', 'OXIDADO', 'OXID', 'DE', 'PARA', 'NEGRO', 'NEG', 'CON', 'SIN'];

    function generarCodigoLocal(nombre) {
        let n = (nombre || '').trim().toUpperCase();
        n = n.replace(/[ÁÀÄ]/g, 'A').replace(/[ÉÈË]/g, 'E').replace(/[ÍÌÏ]/g, 'I').replace(/[ÓÒÖ]/g, 'O').replace(/[ÚÙÜ]/g, 'U').replace(/Ñ/g, 'N');
        
        let prefijo = null;
        let resto = n;

        for (const [frase, pre] of Object.entries(prefijosFerreteria)) {
            if (n.startsWith(frase)) {
                prefijo = pre;
                resto = n.substring(frase.length).trim();
                break;
            }
        }

        if (!prefijo) {
            const palabras = n.split(/\s+/);
            const primera = palabras[0] || 'PRD';
            const sinVocales = primera.charAt(0) + primera.substring(1).replace(/[AEIOU]/g, '');
            prefijo = sinVocales.length >= 3 ? sinVocales.substring(0, 3) : primera.padEnd(3, 'X').substring(0, 3);
            resto = n.substring(primera.length).trim();
        }

        resto = resto.replace(/(\d+)\s+(\d+\/\d+)/g, '$1$2');
        const tokens = resto.split(/\s+/);
        const medidas = [];

        tokens.forEach(t => {
            t = t.replace(/[()#]/g, '').trim();
            if (!t || palabrasIgnorar.includes(t)) return;
            if (/[0-9]/.test(t) || ['INOX', 'NEG'].includes(t)) {
                medidas.push(t);
            }
        });

        let sufijo = medidas.join('-').replace(/\s+/g, '');
        let codigo = sufijo ? (prefijo + '-' + sufijo) : prefijo;
        return codigo.replace(/-+/g, '-').replace(/-$/, '');
    }

    async function aplicarCodigo(inputNombre, inputCodigo, productoId = null) {
        const nombre = inputNombre ? inputNombre.value.trim() : '';
        if (!nombre) {
            alert('Ingresa primero el Nombre del producto para generar su código estándar.');
            if (inputNombre) inputNombre.focus();
            return;
        }

        const codigoLocal = generarCodigoLocal(nombre);
        if (inputCodigo) inputCodigo.value = codigoLocal;

        try {
            let url = '/productos/generar-codigo?nombre=' + encodeURIComponent(nombre);
            if (productoId) url += '&id=' + encodeURIComponent(productoId);
            const res = await fetch(url);
            if (res.ok) {
                const data = await res.json();
                if (data.codigo && inputCodigo) {
                    inputCodigo.value = data.codigo;
                }
            }
        } catch (e) {
            console.log('Usando código estándar local:', codigoLocal);
        }

        if (inputCodigo) {
            inputCodigo.classList.add('bg-primary', 'bg-opacity-10');
            setTimeout(() => inputCodigo.classList.remove('bg-primary', 'bg-opacity-10'), 400);
        }
    }

    document.querySelectorAll('.btn-generar-codigo').forEach(btn => {
        btn.addEventListener('click', function() {
            const nombreId = this.getAttribute('data-nombre-id');
            const codigoId = this.getAttribute('data-codigo-id');
            const productoId = this.getAttribute('data-producto-id');
            
            const inNombre = document.getElementById(nombreId);
            const inCodigo = document.getElementById(codigoId);
            aplicarCodigo(inNombre, inCodigo, productoId);
        });
    });

    const inNuevoNom = document.getElementById('nuevoNombreProducto');
    const inNuevoCod = document.getElementById('nuevoCodigoProducto');
    if (inNuevoNom && inNuevoCod) {
        inNuevoNom.addEventListener('blur', function() {
            if (this.value.trim() !== '' && inNuevoCod.value.trim() === '') {
                aplicarCodigo(inNuevoNom, inNuevoCod);
            }
        });
    }
});

function ejecutarExportacionProductos(tipo) {
    if (tipo === 'catalogo') {
        const buscar = document.getElementById('buscadorProductos')?.value || '';
        const categoria = document.getElementById('filtroCategoria')?.value || '';
        const estado_stock = document.getElementById('filtroStock')?.value || '';
        
        const params = new URLSearchParams();
        if (buscar) params.append('buscar', buscar.trim());
        if (categoria) params.append('categoria', categoria);
        if (estado_stock) params.append('estado_stock', estado_stock);

        const url = '{{ route("productos.exportar.excel") }}' + (params.toString() ? '?' + params.toString() : '');
        window.location.href = url;
    } else if (tipo === 'rentabilidad') {
        const url = '{{ route("productos.rentabilidad.excel") }}';
        window.location.href = url;
    }
}

/* ======================================================== */
/* LÓGICA DE ANÁLISIS DE RENTABILIDAD Y ROTACIÓN             */
/* ======================================================== */
let debounceTimerRentabilidad = null;

function abrirModalRentabilidad() {
    const modalEl = document.getElementById('modalAnalisisRentabilidad');
    if (!modalEl) return;
    const modalInstance = bootstrap.Modal.getOrCreateInstance(modalEl);
    modalInstance.show();

    recargarRentabilidad();
}

function debounceRecargarRentabilidad() {
    clearTimeout(debounceTimerRentabilidad);
    debounceTimerRentabilidad = setTimeout(() => {
        recargarRentabilidad();
    }, 350);
}

function recargarRentabilidad() {
    const periodo = document.getElementById('filtroRentPeriodo')?.value || 'mes';
    const estado = document.getElementById('filtroRentEstado')?.value || 'todos';
    const orden = document.getElementById('filtroRentOrden')?.value || 'cantidad_desc';
    const buscar = document.getElementById('filtroRentBuscar')?.value || '';

    const loadingEl = document.getElementById('loadingRentabilidad');
    const emptyEl = document.getElementById('emptyRentabilidad');
    const tablaContainer = document.getElementById('tablaContainerRentabilidad');
    const tbodyEl = document.getElementById('tbodyRentabilidad');

    if (loadingEl) loadingEl.style.display = 'block';
    if (emptyEl) emptyEl.style.display = 'none';
    if (tablaContainer) tablaContainer.style.opacity = '0.4';

    const params = new URLSearchParams();
    params.append('periodo', periodo);
    if (estado !== 'todos') params.append('estado_rotacion', estado);
    if (orden) params.append('orden', orden);
    if (buscar.trim()) params.append('buscar', buscar.trim());

    fetch('{{ route("productos.rentabilidad") }}?' + params.toString(), {
        headers: { 'X-Requested-With': 'XMLHttpRequest' }
    })
    .then(r => r.json())
    .then(data => {
        if (loadingEl) loadingEl.style.display = 'none';
        if (tablaContainer) tablaContainer.style.opacity = '1';

        if (!data || !data.ok) {
            if (emptyEl) emptyEl.style.display = 'block';
            return;
        }

        // 1. Actualizar KPIs superiores
        const kpiVentas = document.getElementById('kpiRentVentasTotal');
        const kpiUtilidad = document.getElementById('kpiRentUtilidadTotal');
        const kpiMargen = document.getElementById('kpiRentMargenPromedio');
        const kpiEstancados = document.getElementById('kpiRentProdsEstancados');
        const kpiCapitalEstancado = document.getElementById('kpiRentCapitalEstancado');

        if (kpiVentas) kpiVentas.textContent = 'Bs. ' + Number(data.totales.ingreso_total || 0).toLocaleString('es-BO', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        if (kpiUtilidad) kpiUtilidad.textContent = 'Bs. ' + Number(data.totales.utilidad_total || 0).toLocaleString('es-BO', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        if (kpiMargen) kpiMargen.textContent = Number(data.totales.margen_promedio || 0).toFixed(1) + '%';
        if (kpiEstancados) kpiEstancados.innerHTML = `${data.totales.productos_estancados || 0} <small class="fw-normal text-muted" style="font-size: 0.8125rem;">artículos</small>`;
        if (kpiCapitalEstancado) kpiCapitalEstancado.textContent = 'Bs. ' + Number(data.totales.capital_estancado || 0).toLocaleString('es-BO', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + ' inmovilizado';

        // 2. Info de filtros
        const infoFiltros = document.getElementById('infoFiltrosRentabilidad');
        if (infoFiltros && data.filtros) {
            infoFiltros.innerHTML = `<i class="bi bi-info-circle me-1 text-primary"></i> ${data.filtros.join(' &bull; ')} &bull; <strong>${data.items.length}</strong> productos listados`;
        }

        // 3. Renderizar filas de tabla
        if (!data.items || data.items.length === 0) {
            if (emptyEl) emptyEl.style.display = 'block';
            if (tbodyEl) tbodyEl.innerHTML = '';
        } else {
            if (emptyEl) emptyEl.style.display = 'none';
            let html = '';
            data.items.forEach((item, index) => {
                // Insignia de rotación con contraste AAA legible
                let badgeStyle = 'background: #f1f5f9; color: #475569; border: 1px solid #cbd5e1;';
                if (item.estado === 'alta_rotacion') badgeStyle = 'background: #dcfce7; color: #15803d; border: 1px solid #bbf7d0;';
                else if (item.estado === 'alta_rentabilidad') badgeStyle = 'background: #e0f2fe; color: #0369a1; border: 1px solid #bae6fd;';
                else if (item.estado === 'regular') badgeStyle = 'background: #f0f9ff; color: #0284c7; border: 1px solid #bae6fd;';
                else if (item.estado === 'bajo_margen') badgeStyle = 'background: #fee2e2; color: #b91c1c; border: 1px solid #fecaca;';
                else if (item.estado === 'estancado') badgeStyle = 'background: #fef3c7; color: #92400e; border: 1px solid #fcd34d;';

                // Margen badge
                let margenBadgeColor = '#475569';
                let margenBg = '#f1f5f9';
                if (item.margen_pct >= 40) { margenBadgeColor = '#15803d'; margenBg = '#dcfce7'; }
                else if (item.margen_pct >= 20) { margenBadgeColor = '#0369a1'; margenBg = '#e0f2fe'; }
                else if (item.margen_pct >= 10) { margenBadgeColor = '#92400e'; margenBg = '#fef3c7'; }
                else if (item.margen_pct > 0) { margenBadgeColor = '#b91c1c'; margenBg = '#fee2e2'; }

                // Top Clientes Chips
                let clientesHtml = '';
                if (item.top_clientes && item.top_clientes.length > 0) {
                    clientesHtml = '<div class="d-flex flex-column gap-1">';
                    item.top_clientes.forEach(c => {
                        clientesHtml += `
                            <div class="d-inline-flex align-items-center gap-1.5 text-truncate" style="max-width: 250px;" title="${c.nombre} compró ${c.cantidad} ${item.unidad} (Bs. ${Number(c.monto).toFixed(2)})">
                                <i class="bi bi-person text-muted" style="font-size: 0.8rem;"></i>
                                <span class="fw-semibold text-dark text-truncate" style="font-size: 0.8125rem;">${c.nombre}</span>
                                <span class="badge bg-light text-secondary border px-1" style="font-size: 0.75rem;">${Number(c.cantidad).toLocaleString('es-BO')} u.</span>
                            </div>
                        `;
                    });
                    if (item.total_clientes > 0) {
                        clientesHtml += `
                            <button type="button" class="btn btn-link btn-sm p-0 text-primary text-decoration-none fw-bold text-start" style="font-size: 0.775rem;" onclick="verDetalleClientesProducto(${item.id})">
                                <i class="bi bi-people-fill me-0.5"></i> Ver todos (${item.total_clientes} clientes) &rarr;
                            </button>
                        `;
                    }
                    clientesHtml += '</div>';
                } else {
                    clientesHtml = '<span class="text-muted small" style="font-size: 0.8rem;">Sin compradores en período</span>';
                }

                // Costo / Advertencia
                const costoHtml = item.costo_definido 
                    ? `<span class="text-muted small">C: Bs. ${Number(item.costo).toFixed(2)}</span>`
                    : `<span class="badge px-1.5 py-0.5 fw-semibold" style="background: #fef3c7; color: #92400e; border: 1px solid #fcd34d;" title="Costo no registrado. Se usa estimación del 35%">Sin costo</span>`;

                html += `
                    <tr>
                        <td class="text-center text-muted fw-bold">${index + 1}</td>
                        <td class="ps-3">
                            <div class="d-flex align-items-center gap-1.5 mb-0.5">
                                <span class="badge bg-light text-dark border px-1.5 py-0.5" style="font-size: 0.75rem; font-family: monospace;">${item.codigo}</span>
                                <span class="badge bg-light text-secondary border px-1.5 py-0.5" style="font-size: 0.75rem;">${item.marca}</span>
                            </div>
                            <strong class="text-dark d-block text-truncate" style="max-width: 280px;" title="${item.nombre}">${item.nombre}</strong>
                            <small class="text-muted" style="font-size: 0.78rem;">Cat: ${item.categoria}</small>
                        </td>
                        <td class="text-center">
                            <span class="badge ${item.stock > 5 ? 'bg-success-subtle text-success border-success' : (item.stock > 0 ? 'bg-warning-subtle text-warning-emphasis border-warning-subtle' : 'bg-danger-subtle text-danger border-danger')} border px-2 py-1" style="font-size: 0.82rem;">
                                ${Number(item.stock).toLocaleString('es-BO')} ${item.unidad}
                            </span>
                        </td>
                        <td class="text-end">
                            <div>${costoHtml}</div>
                            <strong class="text-dark" style="font-size: 0.875rem;">V: Bs. ${Number(item.precio_venta).toFixed(2)}</strong>
                        </td>
                        <td class="text-center">
                            <span class="fw-bold ${item.cant_vendida > 0 ? 'text-primary' : 'text-muted'}" style="font-size: 0.95rem;">
                                ${Number(item.cant_vendida).toLocaleString('es-BO')}
                            </span>
                            <small class="text-muted d-block" style="font-size: 0.75rem;">${item.operaciones} ventas</small>
                        </td>
                        <td class="text-end fw-bold text-dark font-monospace" style="font-size: 0.9rem;">
                            Bs. ${Number(item.ingreso_total).toLocaleString('es-BO', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}
                        </td>
                        <td class="text-end fw-bold font-monospace ${item.utilidad_bruta >= 0 ? 'text-success' : 'text-danger'}" style="font-size: 0.9rem;">
                            Bs. ${Number(item.utilidad_bruta).toLocaleString('es-BO', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}
                        </td>
                        <td class="text-center">
                            <span class="badge px-2 py-1 fw-bold" style="background-color: ${margenBg}; color: ${margenBadgeColor}; font-size: 0.82rem; border: 1px solid ${margenBadgeColor}40;">
                                ${Number(item.margen_pct).toFixed(1)}%
                            </span>
                        </td>
                        <td class="text-center">
                            <span class="badge fw-bold px-2.5 py-1 mb-1 d-inline-block" style="font-size: 0.78125rem; ${badgeStyle}">${item.estado_badge}</span>
                            <div class="small text-muted" style="font-size: 0.78rem;">
                                ${item.ultima_venta !== 'Sin ventas' ? `<i class="bi bi-clock-history me-1"></i>${item.ultima_venta}` : '<span class="text-muted">Sin ventas</span>'}
                            </div>
                            ${item.dias_sin_venta !== null ? `<small class="text-muted" style="font-size: 0.72rem;">(hace ${item.dias_sin_venta} d.)</small>` : ''}
                        </td>
                        <td class="pe-3">
                            ${clientesHtml}
                        </td>
                    </tr>
                `;
            });
            if (tbodyEl) tbodyEl.innerHTML = html;
        }
    })
    .catch(err => {
        console.error('Error al cargar análisis de rentabilidad:', err);
        if (loadingEl) loadingEl.style.display = 'none';
        if (emptyEl) emptyEl.style.display = 'block';
    });
}

function exportarExcelRentabilidadModal() {
    const periodo = document.getElementById('filtroRentPeriodo')?.value || 'mes';
    const estado = document.getElementById('filtroRentEstado')?.value || 'todos';
    const orden = document.getElementById('filtroRentOrden')?.value || 'cantidad_desc';
    const buscar = document.getElementById('filtroRentBuscar')?.value || '';

    const params = new URLSearchParams();
    params.append('periodo', periodo);
    if (estado !== 'todos') params.append('estado_rotacion', estado);
    if (orden) params.append('orden', orden);
    if (buscar.trim()) params.append('buscar', buscar.trim());

    const url = '{{ route("productos.rentabilidad.excel") }}?' + params.toString();
    window.location.href = url;
}

function verDetalleClientesProducto(productoId) {
    const modalEl = document.getElementById('modalDetalleClientesProducto');
    if (!modalEl) return;
    const modalInstance = bootstrap.Modal.getOrCreateInstance(modalEl);
    modalInstance.show();

    const periodo = document.getElementById('filtroRentPeriodo')?.value || 'mes';
    const loadingEl = document.getElementById('loadingDetalleClientes');
    const emptyEl = document.getElementById('emptyDetalleClientes');
    const tbodyEl = document.getElementById('tbodyDetalleClientes');
    const tablaContainer = document.getElementById('tablaDetalleClientesContainer');

    if (loadingEl) loadingEl.style.display = 'block';
    if (emptyEl) emptyEl.style.display = 'none';
    if (tablaContainer) tablaContainer.style.opacity = '0.4';

    fetch(`{{ route("productos.rentabilidad.clientes") }}?producto_id=${productoId}&periodo=${periodo}`, {
        headers: { 'X-Requested-With': 'XMLHttpRequest' }
    })
    .then(r => r.json())
    .then(data => {
        if (loadingEl) loadingEl.style.display = 'none';
        if (tablaContainer) tablaContainer.style.opacity = '1';

        document.getElementById('txtDetalleProdNombre').textContent = data.producto || 'Producto';
        document.getElementById('txtDetalleProdCodigo').textContent = data.codigo || 'S/C';
        document.getElementById('txtDetalleProdMarca').textContent = data.marca || 'Genérico';

        if (!data.clientes || data.clientes.length === 0) {
            if (emptyEl) emptyEl.style.display = 'block';
            if (tbodyEl) tbodyEl.innerHTML = '';
        } else {
            if (emptyEl) emptyEl.style.display = 'none';
            let html = '';
            data.clientes.forEach((c, i) => {
                html += `
                    <tr>
                        <td class="text-center fw-bold text-muted">${i + 1}</td>
                        <td>
                            <strong class="text-dark">${c.cliente}</strong>
                        </td>
                        <td>
                            <div class="small text-muted"><i class="bi bi-telephone me-1"></i>${c.telefono}</div>
                            <div class="small text-muted text-truncate" style="max-width: 180px;"><i class="bi bi-geo-alt me-1"></i>${c.direccion}</div>
                        </td>
                        <td class="text-center">
                            <span class="badge bg-light text-dark border px-2">${c.compras} compras</span>
                        </td>
                        <td class="text-end fw-bold text-primary font-monospace">
                            ${Number(c.cantidad).toLocaleString('es-BO')} ${data.unidad}
                        </td>
                        <td class="text-end fw-bold text-dark font-monospace">
                            Bs. ${Number(c.monto).toLocaleString('es-BO', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}
                        </td>
                        <td class="text-center small text-muted">
                            ${c.ultima_compra}
                        </td>
                    </tr>
                `;
            });
            if (tbodyEl) tbodyEl.innerHTML = html;
        }
    })
    .catch(err => {
        console.error('Error al cargar clientes de producto:', err);
        if (loadingEl) loadingEl.style.display = 'none';
        if (emptyEl) emptyEl.style.display = 'block';
    });
}

// Auto-abrir modal si viene de redirección (Dashboard u otro módulo)
document.addEventListener('DOMContentLoaded', function() {
    const urlParams = new URLSearchParams(window.location.search);
    if (urlParams.get('modal') === 'rentabilidad') {
        const buscarParam = urlParams.get('buscar');
        const periodoParam = urlParams.get('periodo');
        if (buscarParam) {
            const inputBuscar = document.getElementById('filtroRentBuscar');
            if (inputBuscar) inputBuscar.value = buscarParam;
        }
        if (periodoParam) {
            const selectPeriodo = document.getElementById('filtroRentPeriodo');
            if (selectPeriodo) selectPeriodo.value = periodoParam;
        }
        setTimeout(() => {
            abrirModalRentabilidad();
        }, 150);
    }
});
</script>

@endsection
