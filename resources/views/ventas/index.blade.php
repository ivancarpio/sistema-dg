@extends('layouts.app')

@section('content')

<style>
    /* Estilos generales del módulo de Ventas */
    .card { border: none !important; box-shadow: 0 .125rem .25rem rgba(0,0,0,.075) !important; border-radius: .75rem !important; }
    
    .table-custom-header th {
        background-color: #f1f5f9 !important; font-size: 0.78125rem; font-weight: 800; color: #475569;
        text-transform: uppercase; letter-spacing: 0.5px; padding: 14px 10px; border-bottom: none !important;
    }
    .table-custom-header th:first-child { border-top-left-radius: 8px; border-bottom-left-radius: 8px; }
    .table-custom-header th:last-child { border-top-right-radius: 8px; border-bottom-right-radius: 8px; }
    .table-custom tbody tr { border-bottom: 1px solid #f0f2f5; transition: background-color 0.15s; }
    .table-custom tbody tr:hover { background-color: #f8fafc; }
    .table-custom td { vertical-align: middle; padding: 12px 10px; }

    /* Fila anulada destacada en gris claro */
    .fila-anulada { background-color: #fcfcfc !important; }
    .fila-anulada td { color: #475569; }

    /* Tarjetas de estadísticas */
    .stat-card-venta {
        background: #ffffff; border: 1px solid #e2e8f0; border-radius: 12px;
        padding: 16px 20px; transition: transform 0.15s;
    }
    .stat-card-venta:hover { transform: translateY(-2px); }
    .stat-val-venta { font-size: 1.5rem; font-weight: 800; line-height: 1.1; }
    .stat-lbl-venta { font-size: 0.78125rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px; color: #475569; }

    /* Pestañas de navegación */
    .main-content .nav-pills-ventas .nav-link,
    .nav-pills-ventas .nav-link {
        color: #475569 !important; font-weight: 700; border-radius: 10px; padding: 10px 20px;
        border: 1px solid #cbd5e1 !important; background-color: #ffffff !important; margin-right: 8px; transition: all 0.2s;
    }
    .main-content .nav-pills-ventas .nav-link:hover,
    .nav-pills-ventas .nav-link:hover {
        color: #0284c7 !important; background-color: #f0f9ff !important; border-color: #7dd3fc !important;
    }
    .main-content .nav-pills-ventas .nav-link.active,
    .nav-pills-ventas .nav-link.active {
        color: #ffffff !important;
        background: linear-gradient(135deg, #0284c7, #0ea5e9) !important;
        background-color: #0284c7 !important;
        border-color: #0284c7 !important;
        box-shadow: 0 4px 12px rgba(2, 132, 199, 0.25);
    }
    .main-content .nav-pills-ventas .nav-link.active i,
    .main-content .nav-pills-ventas .nav-link.active > span:not(.badge),
    .nav-pills-ventas .nav-link.active i,
    .nav-pills-ventas .nav-link.active > span:not(.badge) {
        color: #ffffff !important;
    }
    .main-content .nav-pills-ventas .nav-link.active .badge,
    .nav-pills-ventas .nav-link.active .badge {
        background-color: #ffffff !important;
        color: #0369a1 !important;
    }
    .main-content .nav-pills-ventas .nav-link:not(.active) .badge,
    .nav-pills-ventas .nav-link:not(.active) .badge {
        background-color: #f1f5f9 !important;
        color: #334155 !important;
    }

    /* Botones de acción en tabla de ventas: compactos, nítidos y alineados sin romper el ancho */
    .ventas-acciones-wrap {
        display: inline-flex;
        flex-direction: column;
        align-items: stretch;
        gap: 4px;
        min-width: 154px;
    }
    .ventas-acciones-row {
        display: flex;
        align-items: center;
        justify-content: flex-end;
        gap: 4px;
        flex-wrap: nowrap;
    }
    .ventas-acciones-row > .btn-venta-accion,
    .ventas-acciones-row > .btn-venta-half {
        flex: 1 1 0;
    }
    .btn-venta-accion {
        height: 29px !important;
        display: inline-flex !important;
        align-items: center !important;
        justify-content: center !important;
        gap: 4px;
        padding: 0 8px !important;
        font-size: 0.78125rem !important;
        font-weight: 700 !important;
        border-radius: 7px !important;
        white-space: nowrap !important;
        flex-shrink: 0 !important;
        line-height: 1 !important;
    }
    .btn-venta-cobrar {
        width: 100% !important;
        height: 28px !important;
        display: inline-flex !important;
        align-items: center !important;
        justify-content: center !important;
        gap: 5px;
        padding: 0 8px !important;
        font-size: 0.78125rem !important;
        font-weight: 700 !important;
        border-radius: 7px !important;
        white-space: nowrap !important;
        line-height: 1 !important;
    }
    .btn-venta-icon {
        width: 29px !important;
        height: 29px !important;
        padding: 0 !important;
        border-radius: 7px !important;
        display: inline-flex !important;
        align-items: center !important;
        justify-content: center !important;
        flex-shrink: 0 !important;
    }
    #tablaVentas th,
    #tablaVentas td {
        padding: 10px 7px;
    }
    .tabla-ventas-col-cajero {
        max-width: 120px;
        line-height: 1.25;
    }
    .tabla-ventas-col-estado {
        min-width: 125px;
    }
    @media (min-width: 768px) and (max-width: 1279.98px) {
        #tablaVentas th,
        #tablaVentas td {
            padding: 9px 5px !important;
        }
        #tablaVentas .table-custom-header th {
            font-size: 0.72rem !important;
            letter-spacing: 0.25px !important;
        }
        #tablaVentas .btn-venta-icon {
            width: 28px !important;
            height: 28px !important;
        }
        #tablaVentas .btn-venta-accion {
            height: 28px !important;
            padding: 0 6px !important;
            font-size: 0.75rem !important;
        }
        #tablaVentas .btn-venta-cobrar {
            height: 26px !important;
            padding: 0 6px !important;
            font-size: 0.75rem !important;
        }
        .tabla-ventas-col-cajero {
            max-width: 98px;
        }
        .tabla-ventas-col-estado {
            min-width: 115px;
        }
    }

    /* Opciones rápidas de motivo en modal */
    .btn-motivo-rapido {
        font-size: 0.8125rem; font-weight: 600; padding: 4px 10px; border-radius: 20px;
        border: 1px dashed #cbd5e1; background: #f8fafc; color: #475569; transition: all 0.15s;
    }
    .btn-motivo-rapido:hover {
        background: #e0f2fe; border-color: #0284c7; color: #0369a1;
    }

    /* ===== RESPONSIVE MÓVIL — Historial de Ventas ===== */
    @media (max-width: 767.98px) {
        /* Encabezado */
        .header-ventas {
            flex-direction: column !important;
            align-items: stretch !important;
            gap: 12px !important;
        }
        .header-ventas-left h3 {
            font-size: 1.1rem !important;
        }
        .header-ventas-left small {
            font-size: 0.78125rem !important;
            line-height: 1.25 !important;
        }
        .header-ventas-icon {
            width: 36px !important;
            height: 36px !important;
            padding: 0 !important;
            display: inline-flex !important;
            align-items: center !important;
            justify-content: center !important;
            border-radius: 8px !important;
            margin-right: 8px !important;
        }
        .header-ventas-icon i {
            font-size: 1.25rem !important;
        }
        .header-ventas-action {
            width: 100% !important;
        }
        .header-ventas-action .btn {
            width: 100% !important;
            padding: 8px 12px !important;
            font-size: 0.82rem !important;
            border-radius: 9px !important;
            display: flex !important;
            align-items: center !important;
            justify-content: center !important;
        }

        /* Stat cards adaptadas idénticas a los demás módulos */
        .stat-card-venta {
            padding: 10px 10px !important;
            border-radius: 12px !important;
            min-height: 94px !important;
        }
        .stat-card-venta .d-flex.justify-content-between {
            margin-bottom: 2px !important;
        }
        .stat-lbl-venta {
            font-size: 0.78125rem !important;
            font-weight: 800 !important;
            letter-spacing: 0.2px !important;
            line-height: 1.2 !important;
            white-space: nowrap !important;
            overflow: hidden !important;
            text-overflow: ellipsis !important;
        }
        .stat-card-venta .fs-4 {
            font-size: 1rem !important;
        }
        .stat-val-venta {
            font-size: 1.05rem !important;
            font-weight: 800 !important;
            margin-top: 2px !important;
            letter-spacing: -0.3px !important;
            line-height: 1.15 !important;
            width: 100% !important;
            white-space: nowrap !important;
            overflow: hidden !important;
            text-overflow: ellipsis !important;
        }
        .stat-card-venta small {
            font-size: 0.78125rem !important;
            line-height: 1.2 !important;
            display: block !important;
            white-space: nowrap !important;
            overflow: hidden !important;
            text-overflow: ellipsis !important;
        }

        /* Pestañas de navegación en móvil */
        .nav-pills-ventas {
            display: grid !important;
            grid-template-columns: 1fr 1fr !important;
            gap: 6px !important;
        }
        .nav-pills-ventas .nav-item {
            margin: 0 !important;
        }
        .nav-pills-ventas .nav-link {
            margin: 0 !important;
            padding: 8px 6px !important;
            font-size: 0.78125rem !important;
            display: flex !important;
            align-items: center !important;
            justify-content: center !important;
            text-align: center !important;
            white-space: nowrap !important;
        }
        .nav-pills-ventas .nav-link i {
            margin-right: 4px !important;
        }
        .nav-pills-ventas .nav-link .badge {
            font-size: 0.78125rem !important;
            padding: 2px 6px !important;
        }

        /* Barra de filtros de ventas */
        .card.p-3.mb-4 {
            padding: 10px 12px !important;
        }
        .card.p-3.mb-4 .form-label {
            font-size: 0.78125rem !important;
            margin-bottom: 2px !important;
        }
        .card.p-3.mb-4 .input-group,
        .card.p-3.mb-4 .form-control,
        .card.p-3.mb-4 .form-select,
        .card.p-3.mb-4 .btn {
            height: 36px !important;
            font-size: 0.875rem !important;
        }

        /* Tablas de ventas (#tablaVentas y #tablaCompradores) */
        .table-custom-header th {
            padding: 7px 6px !important;
            font-size: 0.78125rem !important;
            letter-spacing: 0.3px !important;
        }
        .table-custom-header th a {
            font-size: 0.78125rem !important;
        }
        .table-custom td {
            padding: 6px 6px !important;
            font-size: 0.875rem !important;
        }
        .table-custom td .fw-bold.text-dark,
        .table-custom td .fw-bold.text-muted,
        .nombre-comprador {
            font-size: 0.875rem !important;
            line-height: 1.25 !important;
        }
        .table-custom td small {
            font-size: 0.78125rem !important;
        }
        .table-custom td .badge {
            font-size: 0.78125rem !important;
            padding: 2px 6px !important;
        }
        .table-custom td .btn-sm:not(.btn-venta-icon):not(.btn-venta-accion):not(.btn-venta-cobrar) {
            padding: 3px 8px !important;
            font-size: 0.78125rem !important;
        }
        .btn-venta-icon {
            width: 32px !important;
            height: 32px !important;
        }
        .btn-venta-accion {
            height: 32px !important;
            padding: 0 10px !important;
            font-size: 0.8125rem !important;
        }
        .btn-venta-cobrar {
            width: auto !important;
            height: 32px !important;
            padding: 0 12px !important;
            font-size: 0.8125rem !important;
        }
        /* Convertir cada venta en tarjeta limpia sin corte horizontal en teléfonos */
        #tablaVentas thead {
            display: none !important;
        }
        #tablaVentas,
        #tablaVentas tbody {
            display: block !important;
            width: 100% !important;
        }
        #tablaVentas tbody tr {
            display: grid !important;
            grid-template-columns: 1fr auto;
            gap: 6px 10px;
            padding: 12px 14px !important;
            border-bottom: 6px solid #f1f5f9 !important;
            background: #ffffff;
        }
        #tablaVentas tbody tr.fila-anulada {
            background: #fafafa !important;
        }
        #tablaVentas tbody tr > td {
            display: block !important;
            padding: 0 !important;
            border: none !important;
            width: auto !important;
            max-width: none !important;
            min-width: 0 !important;
            text-align: left !important;
            background: transparent !important;
            --bs-table-bg: transparent !important;
            --bs-table-accent-bg: transparent !important;
            box-shadow: none !important;
        }
        /* Posición en tarjeta: Nota (izq) + Total (der), Cliente, Fecha+Cajero, Estado, Acciones */
        #tablaVentas tbody tr > td:nth-child(1) { grid-column: 1; grid-row: 1; }
        #tablaVentas tbody tr > td:nth-child(4) { grid-column: 2; grid-row: 1; text-align: right !important; align-self: start; }
        #tablaVentas tbody tr > td:nth-child(3) { grid-column: 1 / -1; grid-row: 2; }
        #tablaVentas tbody tr > td:nth-child(2) { grid-column: 1; grid-row: 3; }
        #tablaVentas tbody tr > td:nth-child(5) { grid-column: 2; grid-row: 3; text-align: right !important; }
        #tablaVentas tbody tr > td:nth-child(6) { grid-column: 1 / -1; grid-row: 4; padding-top: 2px !important; }
        #tablaVentas tbody tr > td:nth-child(7) { grid-column: 1 / -1; grid-row: 5; padding-top: 6px !important; border-top: 1px dashed #e2e8f0 !important; }
        #tablaVentas tbody tr > td:only-child { grid-column: 1 / -1; text-align: center !important; padding: 24px 8px !important; }
        #tablaVentas .ventas-acciones-wrap {
            width: 100%;
            display: flex !important;
            flex-direction: row !important;
            flex-wrap: wrap !important;
            justify-content: space-between !important;
            align-items: center !important;
            gap: 6px !important;
        }
        #tablaVentas .ventas-acciones-row {
            justify-content: flex-start !important;
            gap: 6px !important;
        }
        #tablaVentas .btn-venta-cobrar {
            flex: 1 1 auto !important;
        }
    }
</style>

<!-- ENCABEZADO PRINCIPAL -->
<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-3 header-ventas">
    <div class="d-flex align-items-center header-ventas-left">
        <div class="bg-info bg-opacity-10 p-2 rounded-3 me-3 text-info header-ventas-icon">
            <i class="bi bi-receipt-cutoff fs-2"></i>
        </div>
        <div>
            <h3 class="fw-bold m-0 text-dark">Historial de Ventas</h3>
            <small class="text-muted">Supervisa notas emitidas, audita anulaciones y analiza clientes recurrentes</small>
        </div>
    </div>
    <div class="header-ventas-action d-flex align-items-center gap-2">
        @if($modalidadPeruActiva)
        <a href="{{ route('ventas.consolidar') }}" class="btn btn-outline-primary fw-bold px-3 py-2 shadow-sm rounded-3 d-flex align-items-center gap-1.5" title="Consolidar notas de venta internas en Boleta o Factura oficial">
            <i class="bi bi-intersect"></i> <span>Consolidar Notas</span>
        </a>
        @endif
        <a href="/pos" class="btn btn-primary fw-bold px-4 py-2 shadow-sm rounded-3">
            <i class="bi bi-cart-plus me-1"></i> Ir al Punto de Venta
        </a>
    </div>
</div>

<!-- TARJETAS DE MÉTRICAS RÁPIDAS -->
<div class="row g-3 mb-4">
    <div class="col-6 col-md-3">
        <div class="stat-card-venta h-100">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <span class="stat-lbl-venta">Facturado Válido</span>
                <i class="bi bi-cash-stack text-success fs-4"></i>
            </div>
            <div class="stat-val-venta text-success">{{ $monedaSimbolo }} {{ number_format($totalFacturado, 2) }}</div>
            <small class="text-muted">sin contar anuladas</small>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="stat-card-venta h-100">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <span class="stat-lbl-venta">Notas Completadas</span>
                <i class="bi bi-check2-circle text-primary fs-4"></i>
            </div>
            <div class="stat-val-venta text-primary">{{ $totalCompletadas }}</div>
            <small class="text-muted">ventas cobradas con éxito</small>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="stat-card-venta h-100">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <span class="stat-lbl-venta">Talonarios Físicos</span>
                <i class="bi bi-journal-text text-info fs-4"></i>
            </div>
            <div class="stat-val-venta text-info">{{ $totalFisicas }}</div>
            <small class="text-muted">emitidas fuera de sistema</small>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="stat-card-venta h-100">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <span class="stat-lbl-venta">Notas Anuladas</span>
                <i class="bi bi-x-octagon text-danger fs-4"></i>
            </div>
            <div class="stat-val-venta text-danger">{{ $totalAnuladas }}</div>
            <small class="text-muted">con registro y motivo de baja</small>
        </div>
    </div>
</div>

<!-- NAVEGACIÓN ENTRE PESTAÑAS (HISTORIAL VS CLIENTES RECURRENTES) -->
<ul class="nav nav-pills nav-pills-ventas mb-3" id="ventasTabs" role="tablist">
    <li class="nav-item" role="presentation">
        <button class="nav-link active d-flex align-items-center" id="tab-notas-btn" data-bs-toggle="pill" data-bs-target="#tab-notas" type="button" role="tab">
            <i class="bi bi-receipt me-1"></i> <span>Notas<span class="d-none d-sm-inline"> de Venta</span></span>
            <span class="badge ms-1 rounded-pill px-2 fw-bold">{{ $ventas->count() }}</span>
        </button>
    </li>
    <li class="nav-item" role="presentation">
        <button class="nav-link d-flex align-items-center" id="tab-clientes-btn" data-bs-toggle="pill" data-bs-target="#tab-clientes" type="button" role="tab">
            <i class="bi bi-people-fill me-1"></i> <span>Clientes<span class="d-none d-sm-inline"> Frecuentes</span></span>
            <span class="badge ms-1 rounded-pill px-2 fw-bold">{{ $compradores->count() }}</span>
        </button>
    </li>
</ul>

<div class="tab-content" id="ventasTabsContent">

    <!-- ============================================================ -->
    <!-- PESTAÑA 1: HISTORIAL DE NOTAS DE VENTA                        -->
    <!-- ============================================================ -->
    <div class="tab-pane fade show active" id="tab-notas" role="tabpanel">
        
        <!-- PANEL DE FILTROS LIMPIO E INTUITIVO -->
        <div class="card p-3 mb-4 shadow-sm border-0 bg-white">
            <form action="/ventas" method="GET" class="row g-2 align-items-end">
                
                <!-- Buscador rápido -->
                <div class="col-12 col-sm-6 col-md-3 col-xl-3">
                    <label class="form-label small fw-bold text-muted mb-1">Buscar por Nota o Cliente</label>
                    <div class="input-group">
                        <span class="input-group-text bg-light text-muted border-end-0"><i class="bi bi-search"></i></span>
                        <input type="text" name="buscar" class="form-control border-start-0 bg-light" placeholder="Ej. Juan, SYS-00001..." value="{{ request('buscar') }}">
                    </div>
                </div>

                <!-- Fecha específica -->
                <div class="col-6 col-sm-6 col-md-2 col-xl-2">
                    <label class="form-label small fw-bold text-muted mb-1">Fecha</label>
                    <div class="input-group">
                        <span class="input-group-text bg-light text-muted border-end-0"><i class="bi bi-calendar-event"></i></span>
                        <input type="date" name="fecha" class="form-control border-start-0 bg-light" value="{{ request('fecha') }}">
                    </div>
                </div>

                <!-- Cajero responsable -->
                <div class="col-6 col-sm-6 col-md-2 col-xl-2">
                    <label class="form-label small fw-bold text-muted mb-1">Cajero</label>
                    <div class="input-group">
                        <span class="input-group-text bg-light text-muted border-end-0"><i class="bi bi-person-badge"></i></span>
                        <select name="cajero" class="form-select border-start-0 bg-light">
                            <option value="">Todos los cajeros</option>
                            @foreach($cajeros as $caj)
                                <option value="{{ $caj->id }}" {{ request('cajero') == $caj->id ? 'selected' : '' }}>
                                    {{ $caj->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <!-- Selector de Tipo / Estado -->
                <div class="col-12 col-sm-6 col-md-3 col-xl-3">
                    <label class="form-label small fw-bold text-muted mb-1">Tipo / Estado de Nota</label>
                    <select name="filtro_tipo" class="form-select bg-light">
                        <option value="">Todas las notas</option>
                        <option value="completadas" {{ request('filtro_tipo') == 'completadas' ? 'selected' : '' }}>
                            Completadas (Válidas)
                        </option>
                        <option value="fisicas" {{ request('filtro_tipo') == 'fisicas' ? 'selected' : '' }}>
                            Nota de Venta Física
                        </option>
                        <option value="sistema" {{ request('filtro_tipo') == 'sistema' ? 'selected' : '' }}>
                            Solo Sistema
                        </option>
                        <option value="facturas" {{ request('filtro_tipo') == 'facturas' ? 'selected' : '' }}>Facturas</option>
                        <option value="boletas" {{ request('filtro_tipo') == 'boletas' ? 'selected' : '' }}>Boletas</option>
                        <option value="anuladas" {{ request('filtro_tipo') == 'anuladas' ? 'selected' : '' }}>
                            Solo Anuladas
                        </option>
                    </select>
                </div>

                <!-- Botones Filtrar y Limpiar -->
                <div class="col-12 col-md-2 col-xl-2">
                    <div class="d-flex align-items-center gap-1.5 w-100" style="height: 38px;">
                        <button type="submit" class="btn btn-primary text-white flex-grow-1 fw-bold shadow-sm d-flex align-items-center justify-content-center px-2 text-nowrap" style="height: 38px; min-width: 0;">
                            <i class="bi bi-funnel-fill me-1"></i> <span>Filtrar</span>
                        </button>
                        <a href="/ventas" class="btn btn-outline-secondary d-flex align-items-center justify-content-center px-2.5 flex-shrink-0 shadow-sm" title="Limpiar todos los filtros" style="height: 38px; width: 38px;">
                            <i class="bi bi-arrow-clockwise fs-6"></i>
                        </a>
                    </div>
                </div>

                <!-- Mantener orden al filtrar -->
                <input type="hidden" name="sort_by" value="{{ request('sort_by', 'fecha') }}">
                <input type="hidden" name="sort_order" value="{{ request('sort_order', 'desc') }}">
            </form>
        </div>

        <!-- TABLA DE VENTAS -->
        <div class="card overflow-hidden mb-4">
            <div class="table-responsive">
                <table class="table table-custom align-middle m-0" id="tablaVentas">
                    <thead class="table-custom-header">
                        <tr>
                            <th class="ps-3 ps-xl-4" style="width: 1%;">
                                <a href="{{ request()->fullUrlWithQuery(['sort_by' => 'numero_nota', 'sort_order' => (request('sort_by') == 'numero_nota' && request('sort_order') == 'asc') ? 'desc' : 'asc']) }}" class="text-decoration-none text-secondary d-flex align-items-center gap-1">
                                    Nº de Nota 
                                    @if(request('sort_by') == 'numero_nota') <i class="bi bi-sort-alpha-{{ request('sort_order') == 'asc' ? 'down' : 'up-alt' }} text-primary fs-6"></i> @else <i class="bi bi-arrow-down-up opacity-25"></i> @endif
                                </a>
                            </th>
                            <th style="width: 1%;">
                                <a href="{{ request()->fullUrlWithQuery(['sort_by' => 'fecha', 'sort_order' => (request('sort_by', 'fecha') == 'fecha' && request('sort_order', 'desc') == 'desc') ? 'asc' : 'desc']) }}" class="text-decoration-none text-secondary d-flex align-items-center gap-1">
                                    Fecha y Hora
                                    @if(request('sort_by', 'fecha') == 'fecha') <i class="bi bi-sort-numeric-{{ request('sort_order', 'desc') == 'desc' ? 'down-alt' : 'up' }} text-primary fs-6"></i> @else <i class="bi bi-arrow-down-up opacity-25"></i> @endif
                                </a>
                            </th>
                            <th class="tabla-ventas-col-cliente">
                                <a href="{{ request()->fullUrlWithQuery(['sort_by' => 'cliente', 'sort_order' => (request('sort_by') == 'cliente' && request('sort_order') == 'asc') ? 'desc' : 'asc']) }}" class="text-decoration-none text-secondary d-flex align-items-center gap-1">
                                    Cliente
                                    @if(request('sort_by') == 'cliente') <i class="bi bi-sort-alpha-{{ request('sort_order') == 'asc' ? 'down' : 'up-alt' }} text-primary fs-6"></i> @else <i class="bi bi-arrow-down-up opacity-25"></i> @endif
                                </a>
                            </th>
                            <th class="text-nowrap" style="width: 1%;">
                                <a href="{{ request()->fullUrlWithQuery(['sort_by' => 'total', 'sort_order' => (request('sort_by') == 'total' && request('sort_order') == 'asc') ? 'desc' : 'asc']) }}" class="text-decoration-none text-secondary d-flex align-items-center gap-1">
                                    Total
                                    @if(request('sort_by') == 'total') <i class="bi bi-sort-numeric-{{ request('sort_order') == 'asc' ? 'down' : 'up-alt' }} text-primary fs-6"></i> @else <i class="bi bi-arrow-down-up opacity-25"></i> @endif
                                </a>
                            </th>
                            <th class="text-nowrap" style="width: 1%;">Cajero</th>
                            <th class="tabla-ventas-col-estado">Estado y Auditoría</th>
                            <th class="text-end pe-3 pe-xl-4 text-nowrap" style="width: 1%;">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        @php
                            $entornoSunatActual = \App\Models\ConfiguracionFiscal::datos()->sunat_entorno ?? 'SIMULADO';
                            $puedeEditarVentas = auth()->check() && auth()->user()->tienePermiso('anular_ventas');
                            $mesesCerradosArr = $mesesCerrados ?? [];
                        @endphp
                        @forelse($ventas as $venta)
                        @php
                            $esAnulada = ($venta->estado === 'Anulada');
                            $esFisica  = empty($venta->serie) && ($venta->tipo_documento === 'T' || empty($venta->tipo_documento)) && !str_starts_with($venta->numero_nota ?? '', 'SYS-');
                            $mesVenta  = !empty($venta->fecha) ? \Carbon\Carbon::parse($venta->fecha)->format('Y-m') : null;
                            $esMesCerrado = $mesVenta && in_array($mesVenta, $mesesCerradosArr, true);
                            $esAceptadoSunat = ($venta->es_comprobante_electronico && $venta->estado_sunat === 'ACEPTADO');
                            $esConsolidadaNota = !empty($venta->comprobante_consolidado_id);
                            $esConsolidadoPadre = ($venta->notasConsolidadas && $venta->notasConsolidadas->count() > 0);
                            $ctxV = $contextosCaja[$venta->id] ?? ['pagado_anterior' => floatval($venta->monto_pagado ?? 0), 'es_dia_anterior_o_cerrado' => false, 'metodo_sugerido' => 'Efectivo'];
                            $puedeCorregir = !$esAnulada && !$esMesCerrado && !$esAceptadoSunat && !$esConsolidadaNota && !$esConsolidadoPadre;
                            $razonBloqueoCorregir = $esMesCerrado
                                ? "Mes {$mesVenta} cerrado oficialmente en Cierre de Mes"
                                : ($esAceptadoSunat
                                    ? 'Comprobante electrónico oficial aceptado ante impuestos (bloqueado)'
                                    : (($esConsolidadaNota || $esConsolidadoPadre) ? 'Comprobante vinculado a consolidación de notas' : ''));
                        @endphp
                        <tr class="{{ $esAnulada ? 'fila-anulada' : '' }}">
                            
                            {{-- Nº de Nota / Comprobante --}}
                            <td class="ps-3 ps-xl-4">
                                <div class="d-flex align-items-center gap-1.5 flex-nowrap">
                                    @if($venta->tipo_documento === '01')
                                        <span class="badge bg-primary text-white" style="font-size:0.78125rem; padding: 2px 6px;">FAC</span>
                                    @elseif($venta->tipo_documento === '03')
                                        <span class="badge bg-success text-white" style="font-size:0.78125rem; padding: 2px 6px;">BOL</span>
                                    @else
                                        <span class="badge bg-secondary text-white" style="font-size:0.78125rem; padding: 2px 6px;">NV</span>
                                    @endif
                                    <a href="{{ route('ventas.show', $venta->id) }}" class="fw-bold text-nowrap text-decoration-none {{ $esAnulada ? 'text-decoration-line-through text-muted' : 'text-dark hover-primary' }}" title="Ver detalle del comprobante">
                                        {{ $venta->numero_identificador }}
                                    </a>
                                </div>
                                <div class="mt-0.5 d-flex gap-1 flex-wrap">
                                    @if($esFisica && ($venta->tipo_documento === 'T' || empty($venta->tipo_documento)))
                                        <span class="badge bg-light text-secondary border" style="font-size:0.78125rem;"><i class="bi bi-journal me-0.5"></i>Talonario</span>
                                    @elseif($venta->tipo_documento === 'T' || empty($venta->tipo_documento))
                                        <span class="badge bg-light text-muted border" style="font-size:0.78125rem;">Sistema</span>
                                    @endif
                                    @if($modalidadPeruActiva && $venta->comprobante_consolidado_id)
                                        <a href="{{ route('ventas.show', $venta->comprobante_consolidado_id) }}" class="badge bg-info-subtle text-info border border-info-subtle text-decoration-none" style="font-size:0.78125rem;" title="Ver comprobante oficial donde fue consolidada esta nota">
                                            <i class="bi bi-link-45deg"></i>Consolidada en {{ optional($venta->comprobanteConsolidado)->numero_identificador ?? ('#'.$venta->comprobante_consolidado_id) }}
                                        </a>
                                    @endif
                                    @if($modalidadPeruActiva && $venta->notasConsolidadas && $venta->notasConsolidadas->count() > 0)
                                        <span class="badge bg-primary-subtle text-primary border border-primary-subtle" style="font-size:0.78125rem;" title="Agrupa {{ $venta->notasConsolidadas->count() }} notas internas">
                                            <i class="bi bi-collection me-0.5"></i>Agrupa {{ $venta->notasConsolidadas->count() }} notas
                                        </span>
                                    @endif
                                </div>
                            </td>

                            {{-- Fecha y Hora --}}
                            <td class="text-nowrap">
                                <div class="fw-bold {{ $esAnulada ? 'text-muted' : 'text-dark' }}">{{ \Carbon\Carbon::parse($venta->fecha)->format('d/m/Y') }}</div>
                                <small class="text-muted"><i class="bi bi-clock me-1"></i>{{ \Carbon\Carbon::parse($venta->fecha)->format('H:i') }}</small>
                            </td>

                            {{-- Cliente --}}
                            <td class="tabla-ventas-col-cliente">
                                <div class="d-flex align-items-center">
                                    <div class="bg-light rounded-circle p-1 me-2 text-secondary d-none d-xxl-flex align-items-center justify-content-center flex-shrink-0" style="width: 28px; height: 28px;">
                                        <i class="bi bi-person"></i>
                                    </div>
                                    <div class="min-w-0">
                                        <span class="fw-bold {{ $esAnulada ? 'text-muted' : 'text-dark' }}">
                                            {{ $venta->cliente }}
                                        </span>
                                        @if(($venta->tipo_tarifa ?? '') === 'Regular' || $venta->id_cliente || isset($clientesRegulares[$venta->cliente]))
                                            <span class="badge bg-primary-subtle text-primary border border-primary-subtle ms-1" style="font-size: 0.78125rem;">Regular</span>
                                        @endif
                                    </div>
                                </div>
                            </td>

                            {{-- Total --}}
                            <td class="fw-bold text-nowrap {{ $esAnulada ? 'text-muted text-decoration-line-through' : 'text-success' }}" style="font-size: 0.92rem;">
                                {{ $monedaSimbolo }} {{ number_format($venta->total, 2) }}
                            </td>

                            {{-- Cajero --}}
                            <td class="tabla-ventas-col-cajero">
                                <div class="small fw-semibold text-dark">
                                    <i class="bi bi-person-circle me-1 text-secondary"></i>{{ optional($venta->usuario)->name ?? 'Cajero' }}
                                </div>
                            </td>
                            
                            {{-- Estado y Detalle de Anulación / SUNAT --}}
                            <td class="tabla-ventas-col-estado">
                                @if($esAnulada)
                                    <span class="badge bg-danger-subtle text-danger border border-danger-subtle px-2 py-1 fw-bold">
                                        <i class="bi bi-x-circle-fill me-1"></i> Anulada
                                    </span>
                                    @if($venta->motivo_anulacion)
                                        <div class="mt-1 small text-danger fw-semibold" style="font-size: 0.78125rem;">
                                            <i class="bi bi-chat-left-text me-1"></i>{{ $venta->motivo_anulacion }}
                                        </div>
                                    @endif
                                    @if($venta->usuarioAnulacion || $venta->fecha_anulacion)
                                        <div class="small text-muted" style="font-size: 0.78125rem;">
                                            <i class="bi bi-shield-check me-1"></i>Por: {{ optional($venta->usuarioAnulacion)->name ?? 'Cajero' }}
                                            @if($venta->fecha_anulacion)
                                                ({{ \Carbon\Carbon::parse($venta->fecha_anulacion)->format('d/m H:i') }})
                                            @endif
                                        </div>
                                    @endif
                                @else
                                    <div class="d-flex align-items-center gap-1 flex-wrap">
                                        @if(floatval($venta->saldo_pendiente ?? 0) > 0)
                                            <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle px-2 py-1 fw-bold">
                                                <i class="bi bi-clock-history me-1"></i>Por Cobrar
                                            </span>
                                            <span class="small fw-bold text-warning-emphasis text-nowrap" style="font-size: 0.78125rem;">
                                                Saldo: {{ $monedaSimbolo }} {{ number_format($venta->saldo_pendiente, 2) }}
                                            </span>
                                        @else
                                            <span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-1 fw-bold">
                                                <i class="bi bi-check-circle-fill me-1"></i> Completada
                                            </span>
                                        @endif
                                        @if($modalidadPeruActiva && $venta->es_comprobante_electronico)
                                            @php $sBadge = $venta->sunat_badge_info; @endphp
                                            <span class="badge {{ $sBadge['class'] }} border text-nowrap" style="font-size: 0.78125rem;"
                                                  title="{{ $venta->sunat_mensaje_respuesta ?: ($sBadge['label'] ?? $sBadge['texto']) }}">
                                                <i class="bi {{ $sBadge['icon'] }}"></i>
                                                {{ $sBadge['label'] ?? $sBadge['texto'] }}
                                                @if($venta->estado_sunat === 'ACEPTADO' && $entornoSunatActual === 'SIMULADO')
                                                    (Simulado)
                                                @endif
                                            </span>
                                        @endif
                                    </div>
                                    <div class="small text-muted mt-0.5" style="font-size: 0.78125rem;">
                                        Método: {{ $venta->metodo_cobro_real }}{{ $venta->metodo_pago === 'Por Pagar' && floatval($venta->saldo_pendiente ?? 0) <= 0 ? ' (Saldado)' : '' }}
                                    </div>
                                    @if($modalidadPeruActiva && $venta->es_comprobante_electronico)
                                        <div class="small fw-semibold {{ $venta->estado_sunat === 'ACEPTADO' ? 'text-success' : ($venta->estado_sunat === 'RECHAZADO' ? 'text-danger' : 'text-warning-emphasis') }}" style="font-size: 0.78125rem;">
                                            <i class="bi bi-shield-check me-0.5"></i>{{ $venta->nombre_tipo_documento }} •
                                            @if($venta->estado_sunat === 'ACEPTADO')
                                                {{ $entornoSunatActual === 'SIMULADO' ? 'Prueba local (aún no enviado a SUNAT real)' : 'Validado ante SUNAT' }}
                                            @elseif($venta->estado_sunat === 'RECHAZADO')
                                                Observado por SUNAT (revisar detalle)
                                            @else
                                                Pendiente de envío a SUNAT
                                            @endif
                                        </div>
                                    @endif
                                    @if($venta->fue_corregida)
                                        <div class="mt-1 p-1.5 rounded-2 bg-primary bg-opacity-10 border border-primary-subtle" style="font-size: 0.74rem; line-height: 1.25;">
                                            <div class="fw-bold text-primary">
                                                <i class="bi bi-pencil-square me-0.5"></i> Corregida{{ ($venta->correcciones_count ?? 1) > 1 ? ' (' . $venta->correcciones_count . 'x)' : '' }}
                                            </div>
                                            <div class="text-dark">
                                                Por {{ $venta->usuarioCorreccion->name ?? 'Usuario' }} · {{ $venta->fecha_correccion ? \Carbon\Carbon::parse($venta->fecha_correccion)->format('d/m H:i') : '' }}
                                            </div>
                                            @if($venta->monto_anterior_correccion !== null && floatval($venta->monto_anterior_correccion) != floatval($venta->total))
                                                <div class="text-muted">Antes: {{ $monedaSimbolo }} {{ number_format($venta->monto_anterior_correccion, 2) }} → {{ $monedaSimbolo }} {{ number_format($venta->total, 2) }}</div>
                                            @endif
                                            @if($venta->motivo_correccion)
                                                <div class="text-secondary fst-italic text-truncate" style="max-width: 210px;" title="{{ $venta->motivo_correccion }}">"{{ $venta->motivo_correccion }}"</div>
                                            @endif
                                        </div>
                                    @elseif($venta->venta_origen_id)
                                        <div class="small text-primary fw-semibold" style="font-size: 0.78125rem;">
                                            <i class="bi bi-arrow-repeat me-0.5"></i> Corregida de #{{ optional($venta->ventaOrigen)->numero_nota ?? ('SYS-'.$venta->venta_origen_id) }}
                                        </div>
                                    @endif
                                @endif
                            </td>

                            {{-- Acciones --}}
                            <td class="text-end pe-3 pe-xl-4" style="white-space: nowrap;">
                                <div class="ventas-acciones-wrap">
                                    <div class="ventas-acciones-row">
                                        <!-- Botón Ver Detalle / Comprobante (Ojito) -->
                                        <a href="{{ route('ventas.show', $venta->id) }}" class="btn btn-sm btn-outline-primary btn-venta-icon" title="Ver detalle completo del comprobante">
                                            <i class="bi bi-eye-fill fs-6"></i>
                                        </a>

                                        <!-- Botón Ver PDF Clásico -->
                                        <a href="/ventas/{{ $venta->id }}/pdf" target="_blank" class="btn btn-sm btn-outline-danger btn-venta-accion" title="Descargar / Imprimir Comprobante en PDF">
                                            <i class="bi bi-file-earmark-pdf-fill"></i> <span>PDF</span>
                                        </a>
                                    </div>

                                    @if(!$esAnulada && $puedeEditarVentas)
                                    <div class="ventas-acciones-row">
                                        <!-- Botón Corregir (reemplaza a Rehacer; bloqueado si mes cerrado o SUNAT ACEPTADO) -->
                                        @if($puedeCorregir)
                                            <a href="{{ route('ventas.corregir', $venta->id) }}"
                                               class="btn btn-sm btn-outline-primary btn-venta-accion btn-venta-half"
                                               title="Corregir productos, cantidades, devolución parcial o datos manteniendo fecha original">
                                                <i class="bi bi-pencil-square"></i> <span>Corregir</span>
                                            </a>
                                        @else
                                            <button type="button"
                                                    class="btn btn-sm btn-outline-secondary btn-venta-accion btn-venta-half opacity-50"
                                                    disabled
                                                    title="{{ $razonBloqueoCorregir }}">
                                                <i class="bi bi-lock-fill"></i> <span>Corregir</span>
                                            </button>
                                        @endif

                                        <!-- Botón Anular (exclusivo cancelación total / duplicado; bloqueado si mes cerrado) -->
                                        @if($esMesCerrado || $esConsolidadaNota)
                                            <button type="button"
                                                    class="btn btn-sm btn-outline-secondary btn-venta-accion btn-venta-half opacity-50"
                                                    disabled
                                                    title="{{ $esMesCerrado ? "Mes {$mesVenta} cerrado oficialmente en Cierre de Mes" : 'Nota consolidada: anula primero el comprobante consolidado' }}">
                                                <i class="bi bi-lock-fill"></i> <span>Anular</span>
                                            </button>
                                        @else
                                            <button type="button"
                                                    class="btn btn-sm btn-outline-warning btn-venta-accion btn-venta-half btn-abrir-modal-anular"
                                                    data-bs-toggle="modal"
                                                    data-bs-target="#modalAnularVenta"
                                                    data-id="{{ $venta->id }}"
                                                    data-nota="{{ $venta->numero_identificador }}"
                                                    data-cliente="{{ $venta->cliente }}"
                                                    data-total="{{ number_format($venta->total, 2) }}"
                                                    data-requiere-caja-hoy="{{ ($ctxV['es_dia_anterior_o_cerrado'] && $ctxV['pagado_anterior'] > 0) ? '1' : '0' }}"
                                                    data-monto-pagado="{{ number_format($ctxV['pagado_anterior'], 2, '.', '') }}"
                                                    data-metodo-sugerido="{{ $ctxV['metodo_sugerido'] }}"
                                                    title="Anular venta completa y devolver 100% de stock">
                                                <i class="bi bi-x-octagon-fill"></i> <span>Anular</span>
                                            </button>
                                        @endif
                                    </div>
                                    @endif

                                    <!-- Botón Cobrar Saldo Pendiente debajo sin ensanchar la columna -->
                                    @if(!$esAnulada && empty($venta->comprobante_consolidado_id) && floatval($venta->saldo_pendiente ?? 0) > 0)
                                    <button type="button"
                                            class="btn btn-sm btn-success shadow-sm btn-venta-cobrar btn-abrir-modal-cobro"
                                            data-bs-toggle="modal"
                                            data-bs-target="#modalCobrarNotaVenta"
                                            data-id="{{ $venta->id }}"
                                            data-nota="{{ $venta->numero_nota ?? ('SYS-'.str_pad($venta->id, 6, '0', STR_PAD_LEFT)) }}"
                                            data-cliente="{{ $venta->cliente }}"
                                            data-saldo="{{ number_format($venta->saldo_pendiente, 2, '.', '') }}"
                                            data-total="{{ number_format($venta->total, 2) }}"
                                            data-pagado="{{ number_format($venta->monto_pagado ?? 0, 2) }}"
                                            title="Cobrar o abonar saldo pendiente">
                                        <i class="bi bi-cash-coin"></i> <span>Cobrar</span>
                                    </button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="7" class="text-center py-5 text-muted">
                                <i class="bi bi-receipt-cutoff fs-1 d-block mb-2 opacity-50"></i>
                                <h6>No se encontraron ventas con los filtros seleccionados.</h6>
                                <p class="small text-muted mb-0">Modifica los filtros o <a href="/ventas">limpia la búsqueda</a>.</p>
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- ============================================================ -->
    <!-- PESTAÑA 2: COMPRADORES FRECUENTES (OCASIONALES Y REGULARES)  -->
    <!-- ============================================================ -->
    <div class="tab-pane fade" id="tab-clientes" role="tabpanel">
        
        <div class="alert alert-info border-0 shadow-sm d-flex align-items-center mb-4">
            <i class="bi bi-info-circle-fill fs-3 me-3 text-info"></i>
            <div>
                <strong class="d-block text-dark">Detección de Compradores Frecuentes</strong>
                <span class="small text-muted">
                    Esta vista agrupa todas las notas de venta por el nombre del cliente. Te permite identificar qué clientes de mostrador compran habitualmente para registrarlos como <strong>Clientes Regulares</strong> con sus datos completos.
                </span>
            </div>
        </div>

        <div class="card overflow-hidden mb-4">
            <div class="card-header bg-white py-3 border-0 d-flex justify-content-between align-items-center">
                <div class="input-group" style="max-width: 320px;">
                    <span class="input-group-text bg-light border-end-0"><i class="bi bi-search text-muted"></i></span>
                    <input type="text" id="buscadorCompradores" class="form-control border-start-0 bg-light" placeholder="Filtrar cliente en la lista...">
                </div>
                <div class="small text-muted fw-bold">
                    Mostrando <strong id="contadorCompradores">{{ $compradores->count() }}</strong> cliente(s) registrados en ventas
                </div>
            </div>
            
            <div class="table-responsive">
                <table class="table table-custom align-middle m-0" id="tablaCompradores">
                    <thead class="table-custom-header">
                        <tr>
                            <th class="ps-4" style="width: 25%;">Cliente</th>
                            <th class="text-center" style="width: 15%;">Tipo de Cuenta</th>
                            <th class="text-center" style="width: 15%;">Compras Realizadas</th>
                            <th class="text-end" style="width: 15%;">Total Gastado</th>
                            <th style="width: 15%;">Última Compra</th>
                            <th class="text-center pe-4" style="width: 15%;">Acción Recomendada</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($compradores as $comp)
                        @php
                            $idRegular = $comp->id_cliente_asociado ?? ($clientesRegulares[$comp->cliente] ?? null);
                            $esRegular = !empty($idRegular);
                        @endphp
                        <tr class="fila-comprador">
                            <td class="ps-4">
                                <div class="d-flex align-items-center">
                                    <div class="rounded-circle p-2 me-2 {{ $esRegular ? 'bg-primary bg-opacity-10 text-primary' : 'bg-light text-secondary' }} d-flex align-items-center justify-content-center" style="width: 34px; height: 34px;">
                                        <i class="bi {{ $esRegular ? 'bi-person-check-fill' : 'bi-person' }}"></i>
                                    </div>
                                    <div>
                                        <div class="fw-bold text-dark nombre-comprador">{{ $comp->cliente }}</div>
                                        <small class="text-muted">Nombre registrado en ventas</small>
                                    </div>
                                </div>
                            </td>
                            <td class="text-center">
                                @if($esRegular)
                                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle px-2 py-1 fw-bold">
                                        <i class="bi bi-patch-check-fill me-1"></i> Cliente Regular
                                    </span>
                                @else
                                    <span class="badge bg-light text-secondary border px-2 py-1 fw-bold">
                                        <i class="bi bi-shop me-1"></i> Mostrador / Ocasional
                                    </span>
                                @endif
                            </td>
                            <td class="text-center">
                                <span class="badge bg-light text-dark border px-3 py-1 fw-bold fs-6">
                                    {{ $comp->total_compras }}
                                </span>
                            </td>
                            <td class="text-end fw-bold text-success fs-6">
                                {{ $monedaSimbolo }} {{ number_format($comp->total_gastado, 2) }}
                            </td>
                            <td>
                                <div class="fw-semibold text-dark">{{ \Carbon\Carbon::parse($comp->ultima_compra)->format('d/m/Y') }}</div>
                                <small class="text-muted">{{ \Carbon\Carbon::parse($comp->ultima_compra)->format('H:i') }}</small>
                            </td>
                            <td class="text-center pe-4">
                                <div class="d-flex justify-content-center gap-1">
                                    @if(!$esRegular)
                                        <a href="/clientes?nuevo_nombre={{ urlencode($comp->cliente) }}" class="btn btn-sm btn-outline-primary fw-bold rounded-pill px-3" title="Registrar como cliente regular en el sistema">
                                            <i class="bi bi-person-plus-fill me-1"></i> + Regular
                                        </a>
                                    @else
                                        <a href="/clientes/{{ $idRegular }}" class="btn btn-sm btn-light border fw-bold rounded-pill px-3 text-primary" title="Ver cuenta corriente e historial">
                                            <i class="bi bi-eye-fill me-1"></i> Ver Cuenta
                                        </a>
                                    @endif
                                    <a href="/ventas?buscar={{ urlencode($comp->cliente) }}" class="btn btn-sm btn-light border text-muted rounded-pill px-2" title="Ver notas de este cliente">
                                        <i class="bi bi-receipt"></i>
                                    </a>
                                </div>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="6" class="text-center py-5 text-muted">
                                <i class="bi bi-people fs-1 d-block mb-2 opacity-50"></i>
                                <h6>No hay compras registradas aún con nombres de clientes.</h6>
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

</div>

<!-- ============================================================ -->
<!-- MODAL DE CONFIRMACIÓN Y LOG DE ANULACIÓN DE VENTA            -->
<!-- ============================================================ -->
<div class="modal fade" id="modalAnularVenta" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            
            <div class="modal-header">
                <h5 class="modal-title">
                    <i class="bi bi-exclamation-triangle-fill me-2"></i> Anular Nota de Venta
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>

            <form id="formAnularVenta" method="POST" action="">
                @csrf
                <div class="modal-body">
                    
                    <!-- Resumen de la nota a cancelar -->
                    <div class="p-3 rounded-3 bg-danger bg-opacity-10 border border-danger-subtle mb-3">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <span class="small text-muted fw-bold">Nº DE NOTA:</span>
                            <span class="fw-bold text-danger fs-6" id="anularNotaNumero">—</span>
                        </div>
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <span class="small text-muted fw-bold">CLIENTE:</span>
                            <span class="fw-bold text-dark" id="anularNotaCliente">—</span>
                        </div>
                        <div class="d-flex justify-content-between align-items-center">
                            <span class="small text-muted fw-bold">TOTAL VENTA:</span>
                            <span class="fw-bold text-success fs-5">{{ $monedaSimbolo }} <span id="anularNotaTotal">0.00</span></span>
                        </div>
                    </div>

                    <div class="alert alert-warning border-0 small py-2 mb-3">
                        <i class="bi bi-info-circle me-1"></i>
                        Al anular, todos los artículos vendidos <strong>volverán automáticamente al 100% al stock</strong> y se guardará tu nombre en la bitácora. Si solo necesitas devolver una parte o cambiar ítems, usa <strong>Corregir</strong>.
                    </div>

                    <!-- Bloque dinámico cuando es venta pagada de día anterior / turno cerrado -->
                    <div id="boxCajaPasadaAnular" class="p-3 rounded-3 border border-warning bg-warning bg-opacity-10 mb-3 text-start" style="display:none;">
                        <div class="fw-bold text-dark small mb-2">
                            <i class="bi bi-safe2-fill text-warning-emphasis me-1"></i> Venta de Día / Turno Anterior (Ya cobrada: {{ $monedaSimbolo }} <span id="anularMontoPagadoSpan">0.00</span>)
                        </div>
                        <div class="list-group gap-2 mb-2">
                            <label class="list-group-item list-group-item-action rounded-3 border p-2 small cursor-pointer">
                                <div class="d-flex align-items-start gap-2">
                                    <input class="form-check-input mt-1" type="radio" name="accion_caja_anulacion" id="anularOptDevolverHoy" value="devolver_hoy" {{ !empty($arqueoActivo) ? '' : 'disabled' }}>
                                    <div>
                                        <strong class="d-block text-dark">Sí, se devolvió dinero de la caja hoy</strong>
                                        <small class="text-muted">Registra un egreso en tu Gaveta abierta actual ({{ !empty($arqueoActivo) ? 'Turno #' . $arqueoActivo->id : 'Sin turno abierto hoy' }}) sin alterar el arqueo cerrado anterior.</small>
                                    </div>
                                </div>
                            </label>
                            <label class="list-group-item list-group-item-action rounded-3 border p-2 small cursor-pointer">
                                <div class="d-flex align-items-start gap-2">
                                    <input class="form-check-input mt-1" type="radio" name="accion_caja_anulacion" id="anularOptSoloDuplicado" value="solo_anulacion" checked>
                                    <div>
                                        <strong class="d-block text-dark">Fue registro duplicado / error (hoy NO sale dinero)</strong>
                                        <small class="text-muted">Anula la nota y devuelve el stock sin tocar la caja de hoy ni arqueos cerrados.</small>
                                    </div>
                                </div>
                            </label>
                        </div>
                        <div id="boxMetodoDevAnular" class="pt-2 border-top border-warning-subtle" style="display:none;">
                            <label class="form-label fw-bold small text-dark mb-1">Método devuelto hoy:</label>
                            <div class="btn-group btn-group-sm w-100" role="group">
                                <input type="radio" class="btn-check" name="metodo_devolucion" id="anularMetEf" value="Efectivo" checked>
                                <label class="btn btn-outline-success fw-bold" for="anularMetEf"><i class="bi bi-cash me-1"></i>Efectivo</label>
                                <input type="radio" class="btn-check" name="metodo_devolucion" id="anularMetQr" value="QR">
                                <label class="btn btn-outline-primary fw-bold" for="anularMetQr"><i class="bi bi-qr-code me-1"></i>QR</label>
                            </div>
                        </div>
                    </div>

                    <!-- Motivo obligatorio -->
                    <div class="mb-3 text-start">
                        <label class="form-label fw-bold text-dark small text-uppercase">
                            Motivo de la Anulación *
                        </label>

                        <!-- Botones rápidos de motivo -->
                        <div class="d-flex flex-wrap gap-1 mb-2">
                            <button type="button" class="btn-motivo-rapido" onclick="seleccionarMotivoRapido('Venta registrada por duplicado')">Registro duplicado</button>
                            <button type="button" class="btn-motivo-rapido" onclick="seleccionarMotivoRapido('Cliente canceló toda la compra')">Cancelación total</button>
                            <button type="button" class="btn-motivo-rapido" onclick="seleccionarMotivoRapido('Devolución total de mercadería')">Devolución completa</button>
                        </div>

                        <textarea name="motivo" 
                                  id="inputMotivoAnulacion" 
                                  rows="3" 
                                  class="form-control" 
                                  placeholder="Escribe detalladamente por qué se anula esta venta..." 
                                  required 
                                  minlength="3"></textarea>
                        <div class="form-text small">Mínimo 3 caracteres. Este motivo quedará registrado en el historial y en el Kardex de inventario.</div>
                    </div>
                </div>

                <div class="modal-footer d-flex justify-content-between">
                    <button type="button" class="btn btn-modal-cancel" data-bs-dismiss="modal">
                        Cancelar
                    </button>
                    <button type="submit" class="btn btn-danger fw-bold px-4 shadow-sm" id="btnConfirmarAnulacion">
                        <i class="bi bi-x-octagon-fill me-1"></i> Confirmar Anulación y Devolver Stock
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- ============================================================ -->
<!-- MODAL DE COBRO DE SALDO PENDIENTE                            -->
<!-- ============================================================ -->
<div class="modal fade" id="modalCobrarNotaVenta" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            
            <div class="modal-header">
                <div>
                    <h5 class="modal-title"><i class="bi bi-cash-stack me-2"></i>Registrar Cobro de Saldo Pendiente</h5>
                    <small>Liquidación o abono a nota de venta a crédito</small>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>

            <form id="formCobrarNotaVenta" method="POST" action="">
                @csrf
                <div class="modal-body">
                    
                    <!-- Resumen de la nota -->
                    <div class="p-3 rounded-3 bg-light border mb-3">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <span class="small text-muted fw-bold">Nº DE NOTA:</span>
                            <span class="fw-bold text-dark fs-6" id="cobroNotaNumero">—</span>
                        </div>
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <span class="small text-muted fw-bold">CLIENTE:</span>
                            <span class="fw-bold text-primary" id="cobroNotaCliente">—</span>
                        </div>
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span class="small text-muted fw-bold">TOTAL VENTA:</span>
                            <span class="fw-bold text-dark">{{ $monedaSimbolo }} <span id="cobroNotaTotal">0.00</span></span>
                        </div>
                        <div class="d-flex justify-content-between align-items-center pt-2 border-top">
                            <span class="small text-danger fw-bold text-uppercase">Saldo Pendiente:</span>
                            <span class="fw-bold text-danger fs-4">{{ $monedaSimbolo }} <span id="cobroNotaSaldo">0.00</span></span>
                        </div>
                    </div>

                    <!-- Monto a cobrar -->
                    <div class="mb-3 text-start">
                        <label class="form-label fw-bold text-dark small text-uppercase">
                            Monto a Cobrar / Pagar ({{ $monedaSimbolo }}) *
                        </label>
                        <div class="input-group input-group-lg">
                            <span class="input-group-text bg-light text-success fw-bold">{{ $monedaSimbolo }}</span>
                            <input type="number" step="0.10" min="0.50" name="monto_abono" id="inputMontoCobroNota" class="form-control fw-bold text-success fs-4" required>
                        </div>
                        <div class="form-text small">Por defecto cobra el saldo total adeudado. Puedes modificarlo si el cliente realiza un pago parcial.</div>
                    </div>

                    <!-- Método de cobro -->
                    <div class="mb-3 text-start">
                        <label class="form-label fw-bold text-dark small text-uppercase">
                            Forma de Cobro *
                        </label>
                        <div class="row g-2">
                            <div class="col-6">
                                <input type="radio" class="btn-check" name="metodo_pago" id="cobroMetodoEf" value="Efectivo" checked>
                                <label class="btn btn-outline-success w-100 fw-bold py-2 d-flex align-items-center justify-content-center" for="cobroMetodoEf">
                                    <i class="bi bi-cash me-2 fs-5"></i> Efectivo
                                </label>
                            </div>
                            <div class="col-6">
                                <input type="radio" class="btn-check" name="metodo_pago" id="cobroMetodoQr" value="QR">
                                <label class="btn btn-outline-primary w-100 fw-bold py-2 d-flex align-items-center justify-content-center" for="cobroMetodoQr">
                                    <i class="bi bi-qr-code me-2 fs-5"></i> QR Simple
                                </label>
                            </div>
                        </div>
                    </div>

                    <!-- Observación -->
                    <div class="mb-0 text-start">
                        <label class="form-label text-muted small fw-bold">Observación (Opcional)</label>
                        <input type="text" name="observacion" class="form-control" placeholder="Ej. Pago en caja, liquidación de saldo...">
                    </div>
                </div>

                <div class="modal-footer d-flex justify-content-between">
                    <button type="button" class="btn btn-modal-cancel" data-bs-dismiss="modal">
                        Cancelar
                    </button>
                    <button type="submit" class="btn btn-primary fw-bold px-4 shadow-sm" id="btnConfirmarCobroNota">
                        <i class="bi bi-check-circle-fill me-1"></i> Confirmar Cobro
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // 1. Preparar Modal de Anulación
    const modalAnular = document.getElementById('modalAnularVenta');
    const formAnular = document.getElementById('formAnularVenta');
    const txtNumero = document.getElementById('anularNotaNumero');
    const txtCliente = document.getElementById('anularNotaCliente');
    const txtTotal = document.getElementById('anularNotaTotal');
    const inputMotivo = document.getElementById('inputMotivoAnulacion');
    const boxCajaPasada = document.getElementById('boxCajaPasadaAnular');
    const spanPagadoAnular = document.getElementById('anularMontoPagadoSpan');
    const optDevolverHoy = document.getElementById('anularOptDevolverHoy');
    const optSoloDuplicado = document.getElementById('anularOptSoloDuplicado');
    const boxMetodoDevAnular = document.getElementById('boxMetodoDevAnular');

    function syncMetodoDevAnular() {
        if (boxMetodoDevAnular) {
            boxMetodoDevAnular.style.display = (optDevolverHoy && optDevolverHoy.checked) ? 'block' : 'none';
        }
    }
    if (optDevolverHoy) optDevolverHoy.addEventListener('change', syncMetodoDevAnular);
    if (optSoloDuplicado) optSoloDuplicado.addEventListener('change', syncMetodoDevAnular);

    document.querySelectorAll('.btn-abrir-modal-anular').forEach(btn => {
        btn.addEventListener('click', function() {
            const id = this.getAttribute('data-id');
            const nota = this.getAttribute('data-nota');
            const cli = this.getAttribute('data-cliente');
            const tot = this.getAttribute('data-total');
            const reqCajaHoy = this.getAttribute('data-requiere-caja-hoy') === '1';
            const montoPagado = parseFloat(this.getAttribute('data-monto-pagado') || '0');
            const metSug = this.getAttribute('data-metodo-sugerido') || 'Efectivo';

            formAnular.action = `/ventas/${id}/anular`;
            txtNumero.textContent = nota;
            txtCliente.textContent = cli;
            txtTotal.textContent = tot;
            inputMotivo.value = '';

            if (boxCajaPasada) {
                boxCajaPasada.style.display = (reqCajaHoy && montoPagado > 0) ? 'block' : 'none';
            }
            if (spanPagadoAnular) spanPagadoAnular.textContent = montoPagado.toFixed(2);
            if (optSoloDuplicado) optSoloDuplicado.checked = true;
            const metEf = document.getElementById('anularMetEf');
            const metQr = document.getElementById('anularMetQr');
            if (metEf && metQr) {
                metQr.checked = (metSug === 'QR');
                metEf.checked = (metSug !== 'QR');
            }
            syncMetodoDevAnular();

            setTimeout(() => inputMotivo.focus(), 400);
        });
    });

    // 2. Preparar Modal de Cobro de Saldo
    const formCobro = document.getElementById('formCobrarNotaVenta');
    const txtCobroNumero = document.getElementById('cobroNotaNumero');
    const txtCobroCliente = document.getElementById('cobroNotaCliente');
    const txtCobroTotal = document.getElementById('cobroNotaTotal');
    const txtCobroSaldo = document.getElementById('cobroNotaSaldo');
    const inputMontoCobro = document.getElementById('inputMontoCobroNota');

    document.querySelectorAll('.btn-abrir-modal-cobro').forEach(btn => {
        btn.addEventListener('click', function() {
            const id = this.getAttribute('data-id');
            const nota = this.getAttribute('data-nota');
            const cli = this.getAttribute('data-cliente');
            const saldo = this.getAttribute('data-saldo');
            const tot = this.getAttribute('data-total');

            formCobro.action = `/ventas/${id}/abono`;
            txtCobroNumero.textContent = nota;
            txtCobroCliente.textContent = cli;
            txtCobroTotal.textContent = tot;
            txtCobroSaldo.textContent = saldo;
            inputMontoCobro.value = saldo;
            inputMontoCobro.max = saldo;
            setTimeout(() => inputMontoCobro.focus(), 400);
        });
    });

    if (formAnular) {
        formAnular.addEventListener('submit', function() {
            const btn = document.getElementById('btnConfirmarAnulacion');
            if (btn) {
                btn.disabled = true;
                btn.innerHTML = `<span class="spinner-border spinner-border-sm me-1"></span> Anulando...`;
            }
        });
    }

    if (formCobro) {
        formCobro.addEventListener('submit', function() {
            const btn = document.getElementById('btnConfirmarCobroNota');
            if (btn) {
                btn.disabled = true;
                btn.innerHTML = `<span class="spinner-border spinner-border-sm me-1"></span> Registrando...`;
            }
        });
    }

    // 3. Buscador en tiempo real de compradores frecuentes (Multi-palabra inteligente)
    const buscadorComp = document.getElementById('buscadorCompradores');
    if (buscadorComp) {
        buscadorComp.addEventListener('input', function() {
            const query = this.value.toLowerCase().trim();
            const palabras = query.split(/\s+/).filter(Boolean);
            const filas = document.querySelectorAll('#tablaCompradores .fila-comprador');
            let visibles = 0;

            filas.forEach(f => {
                const nombre = f.querySelector('.nombre-comprador')?.textContent.toLowerCase() || '';
                const match = palabras.length === 0 || palabras.every(p => nombre.includes(p));
                if (match) {
                    f.style.display = '';
                    visibles++;
                } else {
                    f.style.display = 'none';
                }
            });

            const contador = document.getElementById('contadorCompradores');
            if (contador) contador.textContent = visibles;
        });
    }
});

function seleccionarMotivoRapido(texto) {
    const textarea = document.getElementById('inputMotivoAnulacion');
    if (textarea) {
        textarea.value = texto;
        textarea.focus();
    }
}
</script>

@endsection
