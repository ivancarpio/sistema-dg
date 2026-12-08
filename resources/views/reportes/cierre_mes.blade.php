@extends('layouts.app')

@section('content')

<style>
    /* Estilos del Módulo de Cierre de Mes (Auditoría y Cuadre de Stock) */
    .card { border: none !important; box-shadow: 0 .125rem .25rem rgba(0,0,0,.075) !important; border-radius: .75rem !important; }

    /* Cabecera ejecutiva y profesional estilo SaaS */
    .tabla-cierre thead th {
        background-color: #1e293b !important;
        color: #f8fafc !important;
        font-size: 0.78rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.6px;
        padding: 13px 14px;
        border: none !important;
        border-bottom: 2px solid #334155 !important;
    }
    .tabla-cierre thead th:first-child { border-top-left-radius: 8px; }
    .tabla-cierre thead th:last-child { border-top-right-radius: 8px; }

    /* Fila de datos */
    .tabla-cierre tbody tr {
        transition: background-color 0.15s;
        border-bottom: 1px solid #e2e8f0;
    }
    .tabla-cierre tbody tr:hover {
        background-color: #f8fafc !important;
    }
    .tabla-cierre td {
        vertical-align: middle;
        padding: 10px 14px;
        font-size: 0.88rem;
    }

    /* Fila verificada (cuadrada) */
    .fila-cuadrada {
        background-color: rgba(240, 253, 244, 0.65) !important;
    }

    /* Botón / Check interactivo "OK" */
    .btn-check-ok {
        border-radius: 8px;
        padding: 6px 14px;
        font-weight: 700;
        font-size: 0.82rem;
        letter-spacing: 0.5px;
        transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1);
        border: 1px solid transparent;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        user-select: none;
    }
    /* Estado OK activado (verde sobrio ejecutivo) */
    .btn-check-ok.is-ok {
        background-color: #16a34a;
        color: #ffffff;
        border-color: #15803d;
        box-shadow: 0 2px 4px rgba(22, 163, 74, 0.2);
    }
    .btn-check-ok.is-ok:hover {
        background-color: #15803d;
        transform: translateY(-1px);
    }
    /* Estado pendiente (gris neutro) */
    .btn-check-ok.is-pending {
        background-color: #f1f5f9;
        color: #475569;
        border-color: #cbd5e1;
    }
    .btn-check-ok.is-pending:hover {
        background-color: #e2e8f0;
        color: #334155;
        border-color: #cbd5e1;
    }
    /* Estado deshabilitado si el mes está cerrado */
    .btn-check-ok.is-disabled {
        cursor: not-allowed;
        opacity: 0.85;
    }

    /* Firma de auditoría debajo del botón OK (usuario, fecha y hora) */
    .check-meta-info {
        margin-top: 4px;
        font-size: 0.72rem;
        line-height: 1.25;
        color: #475569;
        display: flex;
        flex-direction: column;
        align-items: center;
        gap: 1px;
    }
    .check-meta-info .check-meta-user {
        font-weight: 700;
        color: #15803d;
        max-width: 148px;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }
    .check-meta-info .check-meta-date {
        font-size: 0.7rem;
        color: #64748b;
        white-space: nowrap;
    }

    /* Botón celeste clicable en columna VENTAS MES */
    .btn-ventas-mes-badge {
        background: #e0f2fe;
        color: #0284c7;
        border: 1px solid #bae6fd;
        border-radius: 7px;
        padding: 4px 10px;
        font-weight: 800;
        font-size: 0.82rem;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 5px;
        cursor: pointer;
        transition: all 0.15s ease;
    }
    .btn-ventas-mes-badge:hover {
        background: #0284c7;
        color: #ffffff;
        border-color: #0284c7;
        transform: translateY(-1px);
        box-shadow: 0 2px 6px rgba(2, 132, 199, 0.25);
    }
    .btn-ventas-mes-badge i {
        font-size: 0.74rem;
        opacity: 0.85;
    }

    /* Tarjetas de Estadísticas */
    .metric-cierre {
        background: #ffffff;
        border-radius: 12px;
        padding: 16px 20px;
        border: 1px solid #e2e8f0;
    }
    .metric-cierre .label {
        font-size: 0.78125rem;
        font-weight: 700;
        text-transform: uppercase;
        color: #475569;
        letter-spacing: 0.5px;
    }
    .metric-cierre .value {
        font-size: 1.65rem;
        font-weight: 800;
        color: #0f172a;
        margin-top: 4px;
        line-height: 1;
    }

    /* Barra de progreso de verificación */
    .progress-bar-cierre {
        height: 10px;
        border-radius: 20px;
        background-color: #e2e8f0;
        overflow: hidden;
    }
    .progress-bar-fill {
        height: 100%;
        background: linear-gradient(90deg, #0284c7, #16a34a);
        transition: width 0.3s ease;
    }

    /* Estilos de tabla de historial */
    .tabla-historial th {
        background-color: #f8fafc !important;
        font-size: 0.78125rem;
        font-weight: 800;
        color: #475569;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        padding: 12px 14px;
        border-bottom: 1px solid #e2e8f0;
    }
    .tabla-historial td {
        vertical-align: middle;
        padding: 12px 14px;
        font-size: 0.875rem;
    }

/* ===== RESPONSIVE MÓVIL — Cierre de Mes ===== */
@media (max-width: 767.98px) {
    /* Encabezado principal más compacto */
    h3.fw-bold { font-size: 1.1rem !important; }
    .d-flex.flex-wrap.justify-content-between.align-items-center.gap-3 small { font-size: 0.78125rem !important; }

    /* Botones del encabezado */
    .d-flex.flex-wrap.gap-2 .btn {
        font-size: 0.78125rem !important;
        padding: 5px 10px !important;
    }

    /* Stat cards cierre */
    .metric-cierre {
        padding: 10px 12px !important;
        border-radius: 10px !important;
    }
    .metric-cierre .label {
        font-size: 0.78125rem !important;
    }
    .metric-cierre .value {
        font-size: 1.15rem !important;
        margin-top: 2px !important;
    }
    .metric-cierre small {
        font-size: 0.78125rem !important;
    }

    /* Barra de progreso y botones marcar/desmarcar */
    #btnMarcarTodos, #btnDesmarcarTodos {
        font-size: 0.78125rem !important;
        padding: 4px 8px !important;
    }
    #btnMarcarTodos span, #btnDesmarcarTodos span {
        display: none;
    }

    /* Encabezado de la tabla del cuadre */
    .card-header-cuadre {
        padding: 12px 14px !important;
    }
    .card-header-cuadre h6 { 
        font-size: 0.88rem !important; 
    }
    .banner-formula-cuadre {
        font-size: 0.78125rem !important;
        padding: 7px 10px !important;
        margin-top: 8px !important;
        line-height: 1.3 !important;
    }
    #badgeMostrados {
        font-size: 0.78125rem !important;
        padding: 3px 8px !important;
    }

    /* Tabla del cuadre compacta para móvil */
    .tabla-cierre thead th {
        padding: 7px 6px !important;
        font-size: 0.78125rem !important;
        letter-spacing: 0.3px !important;
    }
    .tabla-cierre td {
        padding: 6px 6px !important;
        font-size: 0.875rem !important;
    }
    .col-prod-cierre {
        font-size: 0.875rem !important;
        font-weight: 700 !important;
        line-height: 1.25 !important;
    }
    .badge-codigo-cierre {
        font-size: 0.78125rem !important;
        padding: 1.5px 5px !important;
    }
    .btn-check-ok {
        font-size: 0.78125rem !important;
        padding: 3px 6px !important;
    }
    .btn-check-ok .label-ok { display: inline-block !important; }

    /* Filtros cierre */
    .card-body.py-3 .row.g-3 .col-md-3,
    .card-body.py-3 .row.g-3 .col-md-5,
    .card-body.py-3 .row.g-3 .col-md-4 {
        width: 100% !important;
    }

    /* Encabezado y 3 botones juntos en móvil */
    .header-cierre-wrap {
        flex-direction: column !important;
        align-items: stretch !important;
        gap: 12px !important;
    }
    .header-cierre-title h3 {
        font-size: 1.1rem !important;
    }
    .header-cierre-title small {
        font-size: 0.78125rem !important;
    }
    .header-cierre-icon {
        width: 36px !important;
        height: 36px !important;
        padding: 0 !important;
        display: inline-flex !important;
        align-items: center !important;
        justify-content: center !important;
        border-radius: 8px !important;
        margin-right: 8px !important;
    }
    .header-cierre-icon i {
        font-size: 1.25rem !important;
    }
    .header-cierre-actions {
        width: 100% !important;
        display: grid !important;
        grid-template-columns: repeat(3, 1fr) !important;
        gap: 6px !important;
    }
    .btn-cierre-action {
        width: 100% !important;
        padding: 8px 4px !important;
        font-size: 0.78125rem !important;
        display: flex !important;
        align-items: center !important;
        justify-content: center !important;
        text-align: center !important;
        white-space: nowrap !important;
        border-radius: 8px !important;
    }
}
</style>

{{-- ===== ENCABEZADO ===== --}}
<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4 header-cierre-wrap">
    <div class="d-flex align-items-center header-cierre-title">
        <div class="bg-primary bg-opacity-10 p-2 rounded me-3 text-primary header-cierre-icon">
            <i class="bi bi-calendar2-check-fill fs-3"></i>
        </div>
        <div>
            <div class="d-flex align-items-center gap-2">
                <h3 class="fw-bold m-0 text-dark">Auditoría y Cierre de Mes</h3>
                @if($cierreActual && $cierreActual->isCerrado())
                    <span class="badge bg-success bg-opacity-10 text-success border border-success-subtle fw-bold px-2 py-1">
                        <i class="bi bi-shield-check me-1"></i> Mes Cerrado
                    </span>
                @else
                    <span class="badge bg-warning bg-opacity-10 text-warning border border-warning-subtle fw-bold px-2 py-1">
                        <i class="bi bi-clock me-1"></i> En Cuadre
                    </span>
                @endif
            </div>
            <small class="text-muted">Período auditado: {{ \Carbon\Carbon::parse($mesSeleccionado . '-01')->translatedFormat('F Y') }} ({{ $inicioMes->format('d/m/Y') }} al {{ $finMes->format('d/m/Y') }})</small>
        </div>
    </div>
    
    <div class="header-cierre-actions d-flex flex-wrap gap-2">
        <a href="/reportes" class="btn btn-outline-secondary fw-bold btn-cierre-action">
            <i class="bi bi-arrow-left me-1"></i> <span>Volver<span class="d-none d-md-inline"> a Reportes</span></span>
        </a>
        
        {{-- Botón Exportar Excel --}}
        <a href="/reportes/cierre-mes/excel?mes={{ $mesSeleccionado }}" id="btnExportarExcel"
           class="btn fw-bold shadow-sm px-3 text-white btn-cierre-action"
           style="background-color: #16a34a; border-radius: 8px;">
            <i class="bi bi-file-earmark-excel-fill me-1"></i> <span>Exportar<span class="d-none d-md-inline"> a Excel</span></span>
        </a>

        {{-- Botón Cerrar Mes (Rojo destacado) o Badge de Mes Cerrado --}}
        @if($cierreActual && $cierreActual->isCerrado())
            @if(Auth::user() && Auth::user()->rol === 'admin')
                <button type="button" class="btn btn-outline-danger fw-bold shadow-sm px-3 btn-cierre-action" data-bs-toggle="modal" data-bs-target="#modalReabrirMes">
                    <i class="bi bi-unlock-fill me-1"></i> <span>Reabrir<span class="d-none d-md-inline"> Mes</span></span>
                </button>
            @endif
        @else
            <button type="button" class="btn btn-danger fw-bold shadow-sm px-3 btn-cierre-action" data-bs-toggle="modal" data-bs-target="#modalConfirmarCierreMes">
                <i class="bi bi-lock-fill me-1"></i> <span>Cerrar Mes<span class="d-none d-md-inline"> Oficial</span></span>
            </button>
        @endif
    </div>
</div>

{{-- ===== BANNER INFORMATIVO SI EL MES YA ESTÁ CERRADO ===== --}}
@if($cierreActual && $cierreActual->isCerrado())
<div class="card mb-4 border-0 shadow-sm" style="background: linear-gradient(135deg, #0f172a, #1e293b); color: #ffffff; border-radius: 12px;">
    <div class="card-body p-4 d-flex flex-wrap justify-content-between align-items-center gap-3">
        <div class="d-flex align-items-center">
            <div class="bg-success bg-opacity-20 text-success p-3 rounded-circle me-3 d-flex align-items-center justify-content-center" style="width: 52px; height: 52px;">
                <i class="bi bi-shield-lock-fill fs-3"></i>
            </div>
            <div>
                <div class="d-flex align-items-center gap-2 mb-1">
                    <span class="badge bg-success text-white fw-bold px-2 py-1" style="font-size: 0.78125rem; letter-spacing: 0.5px;">
                        AUDITORÍA CONGELADA & ARCHIVADA
                    </span>
                    <span class="small" style="color: #cbd5e1;">•</span>
                    <span class="small" style="color: #cbd5e1;">Cerrado el {{ \Carbon\Carbon::parse($cierreActual->fecha_cierre)->format('d/m/Y H:i') }}</span>
                </div>
                <h5 class="fw-bold mb-1 text-white">
                    El mes de {{ \Carbon\Carbon::parse($mesSeleccionado . '-01')->translatedFormat('F Y') }} fue cerrado oficialmente
                </h5>
                <div class="small" style="color: #cbd5e1;">
                    Responsable del Cierre: <strong class="text-white">{{ optional($cierreActual->usuario)->name ?? 'Administrador' }}</strong>
                    &nbsp;|&nbsp; 
                    Resultado: <strong class="text-success">{{ $cierreActual->verificados_count }} de {{ $cierreActual->total_productos }} productos verificados ({{ $cierreActual->porcentaje }}%)</strong>
                </div>
                @if($cierreActual->notas)
                    <div class="small mt-2 p-2 rounded bg-white bg-opacity-10 text-white border border-light border-opacity-10">
                        <i class="bi bi-chat-quote me-1 text-info"></i> <strong>Observación:</strong> {{ $cierreActual->notas }}
                    </div>
                @endif
            </div>
        </div>
        <div class="text-end">
            <span class="d-inline-block p-2 px-3 rounded-3 bg-white bg-opacity-10 small" style="color: #cbd5e1;">
                <i class="bi bi-info-circle me-1 text-info"></i> Las cifras reflejan la instantánea exacta registrada al momento del cierre.
            </span>
        </div>
    </div>
</div>
@endif

{{-- ===== TARJETAS DE MÉTRICAS Y PROGRESO ===== --}}
<div class="row g-3 mb-4">
    <div class="col-6 col-md-3">
        <div class="metric-cierre h-100">
            <div class="label"><i class="bi bi-box-seam me-1 text-primary"></i> Total Productos</div>
            <div class="value" id="statTotalProductos">{{ $totalProductos }}</div>
            <small class="text-muted">en catálogo de ferretería</small>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="metric-cierre h-100">
            <div class="label"><i class="bi bi-cart-check me-1 text-info"></i> Ventas del Mes</div>
            <div class="value text-primary" id="statTotalVentas">{{ number_format($totalVendidos, 0) }}</div>
            <small class="text-muted">unidades vendidas en total</small>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="metric-cierre h-100">
            <div class="label"><i class="bi bi-check2-circle me-1 text-success"></i> Cuadrados (OK)</div>
            <div class="value text-success" id="statVerificados">{{ $verificadosCount }}</div>
            <small class="text-muted"><span id="statPorcentaje">{{ $porcentajeVerificado }}%</span> verificado físicamente</small>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="metric-cierre h-100">
            <div class="label"><i class="bi bi-hourglass-split me-1 text-secondary"></i> Pendientes de Revisar</div>
            <div class="value text-secondary" id="statPendientes">{{ $pendientesCount }}</div>
            <small class="text-muted">por confirmar stock</small>
        </div>
    </div>
</div>

{{-- BARRA DE PROGRESO DE VERIFICACIÓN --}}
<div class="card p-3 mb-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
        <span class="fw-bold text-dark small">
            <i class="bi bi-speedometer2 me-1 text-primary"></i> Progreso de Cuadre Físico en Tienda:
            <span id="labelProgresoTexto" class="text-primary">{{ $verificadosCount }} de {{ $totalProductos }} productos ({{ $porcentajeVerificado }}%)</span>
        </span>
        @if(!$cierreActual || !$cierreActual->isCerrado())
        <div class="d-flex gap-2">
            <button id="btnMarcarTodos" class="btn btn-sm btn-outline-primary fw-bold d-inline-flex align-items-center gap-1" onclick="marcarTodos('marcar')">
                <i class="bi bi-check-all fs-6"></i> <span>Marcar todos como OK</span>
            </button>
            <button id="btnDesmarcarTodos" class="btn btn-sm btn-outline-secondary fw-bold d-inline-flex align-items-center gap-1" onclick="marcarTodos('desmarcar')">
                <i class="bi bi-x-circle fs-6"></i> <span>Desmarcar todos</span>
            </button>
        </div>
        @else
        <span class="badge bg-light text-muted border px-2 py-1 small">
            <i class="bi bi-lock-fill me-1"></i> Acciones masivas bloqueadas (Mes Cerrado)
        </span>
        @endif
    </div>
    <div class="progress-bar-cierre">
        <div class="progress-bar-fill" id="barraProgreso" style="width: {{ $porcentajeVerificado }}%;"></div>
    </div>
</div>

{{-- ===== FILTROS Y BUSCADOR ===== --}}
<div class="card mb-4">
    <div class="card-body py-3">
        <div class="row g-3 align-items-center">
            {{-- Selector de Mes --}}
            <div class="col-md-3">
                <label class="form-label small text-muted fw-bold m-0 mb-1">
                    <i class="bi bi-calendar-month me-1"></i> Mes a Auditar
                </label>
                <input type="month" id="selectorMes" class="form-control bg-light"
                       value="{{ $mesSeleccionado }}"
                       onchange="cambiarMes(this.value)">
            </div>

            {{-- Buscador en tiempo real --}}
            <div class="col-md-5">
                <label class="form-label small text-muted fw-bold m-0 mb-1">
                    <i class="bi bi-search me-1"></i> Buscar Producto
                </label>
                <div class="input-group">
                    <span class="input-group-text bg-light border-end-0"><i class="bi bi-search text-muted"></i></span>
                    <input type="text" id="buscadorProductos" class="form-control border-start-0 bg-light"
                           placeholder="Escribe código, nombre o marca del producto (ej: Codo, Tubo, TIGRE)...">
                </div>
            </div>

            {{-- Filtro por estado --}}
            <div class="col-md-4">
                <label class="form-label small text-muted fw-bold m-0 mb-1">
                    <i class="bi bi-funnel me-1"></i> Filtrar por Estado
                </label>
                <div class="btn-group w-100" role="group">
                    <button type="button" class="btn btn-sm btn-outline-secondary active" onclick="filtrarEstado('todos', this)">Todos ({{ $totalProductos }})</button>
                    <button type="button" class="btn btn-sm btn-outline-success" onclick="filtrarEstado('ok', this)">Solo OK</button>
                    <button type="button" class="btn btn-sm btn-outline-danger" onclick="filtrarEstado('pendiente', this)">Pendientes</button>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- ===== TABLA PRINCIPAL DE CUADRE (COLORES PROFESIONALES) ===== --}}
<div class="card mb-4">
    <div class="card-header bg-white py-3 border-0 card-header-cuadre">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
            <h6 class="fw-bold m-0 text-dark d-flex align-items-center">
                <i class="bi bi-table me-2 text-primary fs-5"></i> Cuadre de Cantidades Físicas
            </h6>
            <span class="badge bg-light text-dark border px-3 py-1.5 fw-bold" id="badgeMostrados" style="font-size: 0.78rem;">
                Mostrando {{ $totalProductos }} productos
            </span>
        </div>
        {{-- Banner explicativo de la fórmula de cuadre bien acomodado y visible en todo ancho --}}
        <div class="banner-formula-cuadre mt-2.5 p-2 px-3 rounded-3 border bg-light d-flex align-items-center gap-2 text-muted" style="font-size: 0.78rem; line-height: 1.35; background-color: #f8fafc !important;">
            <i class="bi bi-info-circle-fill text-primary flex-shrink-0"></i>
            <div>
                <strong class="text-dark">Fórmula de cuadre:</strong> 
                <span class="badge bg-white text-secondary border px-1.5 py-0.5 ms-1 fw-bold">CANTIDAD ANTERIOR</span> (stock inicial)
                <span class="text-danger fw-bold mx-1">&minus;</span> 
                <span class="badge bg-white text-primary border px-1.5 py-0.5 fw-bold">VENTAS</span> (del período)
                <span class="text-success fw-bold mx-1">=</span> 
                <span class="badge bg-white text-dark border px-1.5 py-0.5 fw-bold">TOTAL EN TIENDA</span> (stock actual)
            </div>
        </div>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table tabla-cierre align-middle m-0" id="tablaCierre">
                <thead>
                    <tr>
                        <th style="width: 110px; text-align: center;">CÓDIGO</th>
                        <th>PRODUCTO</th>
                        <th style="width: 140px; text-align: center;">MARCA</th>
                        <th style="width: 120px; text-align: center;" title="Stock anterior o inicial del período">
                            CANTIDAD ANTERIOR
                        </th>
                        <th style="width: 110px; text-align: center;" title="Ventas realizadas durante este mes">
                            VENTAS MES
                        </th>
                        <th style="width: 130px; text-align: center;" title="Stock físico actual registrado en tienda">
                            TOTAL EN TIENDA
                        </th>
                        <th style="width: 130px; text-align: center;" title="Precio de venta actual registrado para el producto">PRECIO ACTUAL</th>
                        <th style="width: 155px; text-align: center;" title="Verificación física en estantería y registro de usuario/fecha">
                            ESTADO CHECK
                        </th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($items as $item)
                    <tr class="fila-producto {{ $item['verificado'] ? 'fila-cuadrada' : '' }}"
                        id="fila-{{ $item['id'] }}"
                        data-id="{{ $item['id'] }}"
                        data-codigo="{{ strtolower($item['codigo']) }}"
                        data-nombre="{{ strtolower($item['nombre']) }}"
                        data-marca="{{ strtolower($item['marca'] ?? '') }}"
                        data-estado="{{ $item['verificado'] ? 'ok' : 'pendiente' }}">
                        
                        {{-- CÓDIGO --}}
                        <td class="text-center">
                            <span class="badge fw-bold badge-codigo-cierre" style="background:#f1f5f9; color:#334155; border: 1px solid #cbd5e1;">
                                {{ $item['codigo'] }}
                            </span>
                        </td>

                        {{-- PRODUCTO --}}
                        <td class="fw-bold text-dark col-prod-cierre">
                            {{ $item['nombre'] }}
                        </td>

                        {{-- MARCA --}}
                        <td class="text-center">
                            @if(!empty($item['marca']) && $item['marca'] !== '—')
                                <span class="badge bg-light text-dark border px-2 py-1 fw-bold">{{ $item['marca'] }}</span>
                            @else
                                <span class="text-muted small">—</span>
                            @endif
                        </td>

                        {{-- CANTIDAD (Stock anterior / inicial) --}}
                        <td class="text-center fw-bold text-secondary col-cantidad-anterior">
                            {{ $item['cantidad_anterior'] }}
                        </td>

                        {{-- VENTA (mes) --}}
                        <td class="text-center fw-bold col-ventas-mes">
                            @if($item['venta'] > 0)
                                <button type="button"
                                        class="btn-ventas-mes-badge"
                                        onclick="verNotasProducto({{ $item['id'] }})"
                                        title="Ver notas de venta ligadas a este producto">
                                    <span>{{ $item['venta'] }}</span>
                                    <i class="bi bi-list-ul"></i>
                                </button>
                            @else
                                <span class="text-muted opacity-50">—</span>
                            @endif
                        </td>

                        {{-- TOTAL EN TIENDA (stock actual) --}}
                        <td class="text-center fw-bold text-dark col-total-tienda">
                            {{ $item['total_tienda'] }}
                        </td>

                        <td class="text-center fw-bold text-dark col-precio-venta">
                            {{ $item['precio_venta'] !== null ? 'Bs ' . number_format($item['precio_venta'], 2) : '—' }}
                        </td>

                        {{-- CHECK / OK INTERACTIVO --}}
                        <td class="text-center">
                            @if($cierreActual && $cierreActual->isCerrado())
                                <button type="button"
                                        class="btn-check-ok {{ $item['verificado'] ? 'is-ok' : 'is-pending' }} is-disabled"
                                        title="Mes cerrado oficialmente. No se pueden modificar los checks.">
                                    <i class="bi {{ $item['verificado'] ? 'bi-check-lg' : 'bi-dash-circle' }}"></i>
                                    <span class="label-ok">{{ $item['verificado'] ? 'OK' : 'Pendiente' }}</span>
                                </button>
                            @else
                                <button type="button"
                                        class="btn-check-ok {{ $item['verificado'] ? 'is-ok' : 'is-pending' }}"
                                        id="btn-check-{{ $item['id'] }}"
                                        onclick="toggleCheck({{ $item['id'] }})"
                                        title="Haz clic para marcar o desmarcar la verificación física">
                                    <i class="bi {{ $item['verificado'] ? 'bi-check-lg' : 'bi-circle' }}"></i>
                                    <span class="label-ok">{{ $item['verificado'] ? 'OK' : 'Revisar' }}</span>
                                </button>
                            @endif
                            <div class="check-meta-info {{ ($item['verificado'] && (!empty($item['verificado_por']) || !empty($item['fecha_verificacion']))) ? '' : 'd-none' }}"
                                 id="check-meta-{{ $item['id'] }}">
                                @if($item['verificado'] && !empty($item['verificado_por']))
                                    <span class="check-meta-user" title="{{ $item['verificado_por'] }}">
                                        <i class="bi bi-person-fill me-1"></i>{{ $item['verificado_por'] }}
                                    </span>
                                @endif
                                @if($item['verificado'] && !empty($item['fecha_verificacion']))
                                    <span class="check-meta-date">
                                        <i class="bi bi-clock me-1"></i>{{ $item['fecha_verificacion'] }}
                                    </span>
                                @endif
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="8" class="text-center py-5 text-muted">
                            <i class="bi bi-inbox fs-1 d-block mb-2 opacity-25"></i>
                            <p class="fw-bold mb-1">No hay productos registrados en el inventario</p>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
                {{-- Fila de Totales --}}
                <tfoot>
                    <tr style="background: #f8fafc; border-top: 2px solid #cbd5e1; font-weight: 800;">
                        <td colspan="3" class="ps-4 text-dark text-uppercase" style="font-size:0.85rem;">
                            Totales Consolidados del Período
                        </td>
                        <td class="text-center fs-6 text-secondary" id="totalCantidadAnterior">
                            {{ number_format($totalStockAnterior, 0) }}
                        </td>
                        <td class="text-center fs-6 text-primary" id="totalVentasTabla">
                            {{ number_format($totalVendidos, 0) }}
                        </td>
                        <td class="text-center fs-6 text-dark" id="totalStockTabla">
                            {{ number_format($totalStockTienda, 0) }}
                        </td>
                        <td class="text-center text-muted">—</td>
                        <td class="text-center text-success" id="pieVerificados">
                            {{ $verificadosCount }} OK
                        </td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>
</div>

{{-- ===== SECCIÓN HISTORIAL DE CIERRES DE MES (PERSISTENCIA Y AUDITORÍA) ===== --}}
<div class="card mt-4 border-0 shadow-sm">
    <div class="card-header bg-white py-3 border-0 d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div>
            <h6 class="fw-bold m-0 text-dark">
                <i class="bi bi-clock-history me-2 text-primary"></i> Historial de Cierres de Mes Oficiales
            </h6>
            <small class="text-muted">Registro auditado e inmutable de meses cerrados</small>
        </div>
        <span class="badge bg-secondary bg-opacity-10 text-secondary border px-3 py-1 fw-bold">
            {{ $historialCierres->count() }} mes(es) cerrado(s)
        </span>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table tabla-historial align-middle m-0">
                <thead>
                    <tr>
                        <th>PERÍODO</th>
                        <th>FECHA DE CIERRE</th>
                        <th>RESPONSABLE</th>
                        <th class="text-center">PRODUCTOS CUADRADOS</th>
                        <th class="text-center">VENTAS MES</th>
                        <th class="text-center">STOCK EN TIENDA</th>
                        <th class="text-center">ESTADO</th>
                        <th class="text-end">ACCIONES</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($historialCierres as $h)
                    @php
                        $fechaMes = \Carbon\Carbon::parse($h->mes . '-01');
                        $esMesSeleccionado = ($h->mes === $mesSeleccionado);
                    @endphp
                    <tr class="{{ $esMesSeleccionado ? 'bg-light bg-opacity-50' : '' }}">
                        <td>
                            <strong class="text-dark">{{ $fechaMes->translatedFormat('F Y') }}</strong>
                            @if($esMesSeleccionado)
                                <span class="badge bg-primary bg-opacity-10 text-primary ms-1" style="font-size:0.78125rem;">Viendo ahora</span>
                            @endif
                        </td>
                        <td class="text-muted">
                            <i class="bi bi-calendar3 me-1"></i> {{ \Carbon\Carbon::parse($h->fecha_cierre)->format('d/m/Y H:i') }}
                        </td>
                        <td>
                            <div class="d-flex align-items-center gap-2">
                                <div class="bg-primary bg-opacity-10 text-primary rounded-circle d-flex align-items-center justify-content-center fw-bold" style="width: 28px; height: 28px; font-size: 0.78125rem;">
                                    {{ strtoupper(substr(optional($h->usuario)->name ?? 'U', 0, 1)) }}
                                </div>
                                <span class="fw-semibold text-dark">{{ optional($h->usuario)->name ?? 'Administración' }}</span>
                            </div>
                        </td>
                        <td class="text-center">
                            <span class="badge {{ $h->porcentaje >= 100 ? 'bg-success' : 'bg-primary' }} text-white px-2 py-1">
                                {{ $h->verificados_count }} / {{ $h->total_productos }} ({{ $h->porcentaje }}%)
                            </span>
                        </td>
                        <td class="text-center fw-bold text-primary">
                            {{ number_format($h->total_ventas, 0) }} u.
                        </td>
                        <td class="text-center fw-bold text-dark">
                            {{ number_format($h->total_stock, 0) }} u.
                        </td>
                        <td class="text-center">
                            <span class="badge bg-success bg-opacity-10 text-success border border-success-subtle px-2 py-1">
                                <i class="bi bi-shield-check me-1"></i> {{ $h->estado ?? 'Cerrado' }}
                            </span>
                        </td>
                        <td class="text-end">
                            <div class="d-inline-flex gap-1">
                                <a href="/reportes/cierre-mes?mes={{ $h->mes }}" class="btn btn-sm btn-outline-primary fw-bold" title="Ver auditoría de este mes">
                                    <i class="bi bi-eye me-1"></i> Ver Cuadre
                                </a>
                                <a href="/reportes/cierre-mes/excel?mes={{ $h->mes }}" class="btn btn-sm btn-outline-success fw-bold" title="Descargar Excel de este cierre">
                                    <i class="bi bi-file-earmark-excel"></i>
                                </a>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="8" class="text-center py-4 text-muted">
                            <i class="bi bi-journal-x fs-2 d-block mb-2 opacity-50"></i>
                            Aún no se ha realizado ningún Cierre de Mes oficial en el sistema.<br>
                            <small class="text-muted">Usa el botón <strong>"Cerrar Mes Oficial"</strong> superior para archivar este período.</small>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

{{-- ===== MODAL DE CONFIRMACIÓN: CERRAR MES OFICIAL ===== --}}
<div class="modal fade" id="modalConfirmarCierreMes" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form action="/reportes/cierre-mes/cerrar" method="POST">
                @csrf
                <input type="hidden" name="mes" value="{{ $mesSeleccionado }}">

                <div class="modal-header">
                    <div>
                        <h5 class="modal-title"><i class="bi bi-lock-fill me-2"></i>Confirmar Cierre de Mes</h5>
                        <small>Período: {{ \Carbon\Carbon::parse($mesSeleccionado . '-01')->translatedFormat('F Y') }}</small>
                    </div>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>

                <div class="modal-body">
                    <div class="alert alert-warning border-0 d-flex align-items-start gap-2 mb-3" style="border-radius: 10px;">
                        <i class="bi bi-exclamation-triangle-fill fs-5 mt-1"></i>
                        <div class="small">
                            <strong>Atención:</strong> Esta acción capturará una instantánea permanente e inmutable del estado del inventario, ventas y cuadre físico de este mes.
                        </div>
                    </div>

                    {{-- Resumen de datos a congelar --}}
                    <div class="p-3 rounded-3 mb-3" style="background: #f8fafc; border: 1px solid #e2e8f0;">
                        <div class="d-flex justify-content-between mb-2 small">
                            <span class="text-muted">Total Productos Auditados:</span>
                            <strong class="text-dark" id="modalTotalProductos">{{ $totalProductos }} items</strong>
                        </div>
                        <div class="d-flex justify-content-between mb-2 small">
                            <span class="text-muted">Productos con Check OK:</span>
                            <strong class="text-success" id="modalVerificados">{{ $verificadosCount }} ({{ $porcentajeVerificado }}%)</strong>
                        </div>
                        <div class="d-flex justify-content-between mb-2 small">
                            <span class="text-muted">Pendientes de verificar:</span>
                            <strong class="text-secondary" id="modalPendientes">{{ $pendientesCount }} items</strong>
                        </div>
                        <div class="d-flex justify-content-between mb-2 small">
                            <span class="text-muted">Ventas consolidadas del mes:</span>
                            <strong class="text-primary" id="modalTotalVentas">{{ number_format($totalVendidos, 0) }} unidades</strong>
                        </div>
                        <div class="d-flex justify-content-between small">
                            <span class="text-muted">Stock actual en tienda:</span>
                            <strong class="text-dark" id="modalTotalStock">{{ number_format($totalStockTienda, 0) }} unidades</strong>
                        </div>
                    </div>

                    {{-- Notas u Observaciones opcionales --}}
                    <div class="mb-3">
                        <label class="form-label small fw-bold text-muted">
                            <i class="bi bi-pencil-square me-1"></i> Observaciones o Notas del Cierre (Opcional):
                        </label>
                        <textarea name="notas" class="form-control" rows="3"
                                  placeholder="Ej: Cuadre conforme realizado junto al encargado de almacén. Faltante de 2 unidades en revisión..."></textarea>
                    </div>

                    <p class="small text-muted m-0 text-center">
                        El cierre quedará registrado a nombre de: <strong>{{ Auth::user()->name ?? 'Usuario Actual' }}</strong>
                    </p>
                </div>

                <div class="modal-footer justify-content-between">
                    <button type="button" class="btn btn-modal-cancel" data-bs-dismiss="modal">
                        Cancelar
                    </button>
                    <button type="submit" class="btn btn-danger fw-bold px-4 shadow-sm">
                        <i class="bi bi-shield-lock-fill me-1"></i> Sí, Cerrar Mes Oficialmente
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- ===== MODAL: NOTAS DE VENTA LIGADAS AL PRODUCTO EN EL MES ===== --}}
<div class="modal fade" id="modalNotasProductoCierre" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <div>
                    <h5 class="modal-title">
                        <i class="bi bi-receipt-cutoff me-2"></i>Notas de Venta del Producto
                    </h5>
                    <small id="notasModalSubtitulo">Cargando...</small>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body" id="notasModalBody">
                <div class="text-center py-4 text-muted">
                    <div class="spinner-border spinner-border-sm text-primary me-2" role="status"></div>
                    Consultando notas del período...
                </div>
            </div>
            <div class="modal-footer justify-content-end">
                <button type="button" class="btn btn-modal-cancel" data-bs-dismiss="modal">Cerrar</button>
            </div>
        </div>
    </div>
</div>

{{-- ===== MODAL PARA REABRIR MES (SOLO ADMINISTRADOR) ===== --}}
@if($cierreActual && $cierreActual->isCerrado() && Auth::user() && Auth::user()->rol === 'admin')
<div class="modal fade" id="modalReabrirMes" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form action="/reportes/cierre-mes/reabrir" method="POST">
                @csrf
                <input type="hidden" name="mes" value="{{ $mesSeleccionado }}">

                <div class="modal-header">
                    <div>
                        <h5 class="modal-title"><i class="bi bi-unlock-fill me-2"></i>Reabrir Mes para Edición</h5>
                        <small>Período: {{ \Carbon\Carbon::parse($mesSeleccionado . '-01')->translatedFormat('F Y') }}</small>
                    </div>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>

                <div class="modal-body">
                    <p class="small text-muted">
                        ¿Estás seguro de que deseas reabrir este mes? Al reabrirlo, se desbloquearán las opciones para marcar o desmarcar checks y realizar un nuevo cuadre de stock.
                    </p>
                    <div class="alert alert-info border-0 small m-0" style="border-radius: 8px;">
                        <i class="bi bi-info-circle me-1"></i> Una vez que termines de ajustar, podrás volver a pulsar <strong>"Cerrar Mes Oficial"</strong> para archivar el nuevo resultado.
                    </div>
                </div>

                <div class="modal-footer justify-content-between">
                    <button type="button" class="btn btn-modal-cancel" data-bs-dismiss="modal">
                        Cancelar
                    </button>
                    <button type="submit" class="btn btn-primary fw-bold px-4 shadow-sm">
                        <i class="bi bi-unlock-fill me-1"></i> Sí, Reabrir Mes
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endif

{{-- Token CSRF para peticiones AJAX --}}
<meta name="csrf-token" content="{{ csrf_token() }}">

{{-- ===== JAVASCRIPT: INTERACTIVIDAD Y GUARDADO EN VIVO ===== --}}
<script>
const MES_ACTUAL = "{{ $mesSeleccionado }}";
const ES_MES_CERRADO = {{ ($cierreActual && $cierreActual->isCerrado()) ? 'true' : 'false' }};
let actualizacionCierreEnCurso = false;

function escHtml(str) {
    return String(str ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');
}

function renderCheckMeta(idProducto, verificado, usuario, fechaHora) {
    const metaEl = document.getElementById('check-meta-' + idProducto);
    if (!metaEl) return;

    if (!verificado || (!usuario && !fechaHora)) {
        metaEl.innerHTML = '';
        metaEl.classList.add('d-none');
        return;
    }

    let html = '';
    if (usuario) {
        const uEsc = escHtml(usuario);
        html += `<span class="check-meta-user" title="${uEsc}"><i class="bi bi-person-fill me-1"></i>${uEsc}</span>`;
    }
    if (fechaHora) {
        const fEsc = escHtml(fechaHora);
        html += `<span class="check-meta-date"><i class="bi bi-clock me-1"></i>${fEsc}</span>`;
    }
    metaEl.innerHTML = html;
    metaEl.classList.remove('d-none');
}

function renderFilaCierre(item, cerrado) {
    const id = Number(item.id);
    const verificado = Boolean(item.verificado);
    const nombre = escHtml(item.nombre);
    const codigo = escHtml(item.codigo);
    const marca = escHtml(item.marca || '—');
    const ventas = Number(item.ventas) || 0;
    const check = cerrado
        ? `<button type="button" class="btn-check-ok ${verificado ? 'is-ok' : 'is-pending'} is-disabled" title="Mes cerrado oficialmente."><i class="bi ${verificado ? 'bi-check-lg' : 'bi-dash-circle'}"></i><span class="label-ok">${verificado ? 'OK' : 'Pendiente'}</span></button>`
        : `<button type="button" class="btn-check-ok ${verificado ? 'is-ok' : 'is-pending'}" id="btn-check-${id}" onclick="toggleCheck(${id})" title="Haz clic para marcar o desmarcar la verificación física"><i class="bi ${verificado ? 'bi-check-lg' : 'bi-circle'}"></i><span class="label-ok">${verificado ? 'OK' : 'Revisar'}</span></button>`;
    const ventaHtml = ventas > 0
        ? `<button type="button" class="btn-ventas-mes-badge" onclick="verNotasProducto(${id})" title="Ver notas de venta ligadas a este producto"><span>${ventas}</span><i class="bi bi-list-ul"></i></button>`
        : '<span class="text-muted opacity-50">—</span>';
    const marcaHtml = marca && marca !== '—'
        ? `<span class="badge bg-light text-dark border px-2 py-1 fw-bold">${marca}</span>`
        : '<span class="text-muted small">—</span>';
    return `<tr class="fila-producto ${verificado ? 'fila-cuadrada' : ''}" id="fila-${id}" data-id="${id}" data-codigo="${codigo.toLowerCase()}" data-nombre="${nombre.toLowerCase()}" data-marca="${marca.toLowerCase()}" data-estado="${verificado ? 'ok' : 'pendiente'}">
        <td class="text-center"><span class="badge fw-bold badge-codigo-cierre" style="background:#f1f5f9;color:#334155;border:1px solid #cbd5e1;">${codigo}</span></td>
        <td class="fw-bold text-dark col-prod-cierre">${nombre}</td><td class="text-center">${marcaHtml}</td>
        <td class="text-center fw-bold text-secondary col-cantidad-anterior">${Number(item.cantidad_anterior) || 0}</td>
        <td class="text-center fw-bold col-ventas-mes">${ventaHtml}</td>
        <td class="text-center fw-bold text-dark col-total-tienda">${Number(item.total_tienda) || 0}</td>
        <td class="text-center fw-bold text-dark col-precio-venta">${item.precio_venta === null ? '—' : `Bs ${Number(item.precio_venta).toFixed(2)}`}</td>
        <td class="text-center">${check}<div class="check-meta-info ${verificado && (item.verificado_por || item.fecha_verificacion) ? '' : 'd-none'}" id="check-meta-${id}"></div></td>
    </tr>`;
}

async function actualizarDatosCierreMes() {
    if (ES_MES_CERRADO || actualizacionCierreEnCurso || document.hidden) return;
    actualizacionCierreEnCurso = true;
    try {
        const respuesta = await fetch(`/reportes/cierre-mes/datos?mes=${encodeURIComponent(MES_ACTUAL)}&_=${Date.now()}`, {
            headers: { 'Accept': 'application/json', 'Cache-Control': 'no-cache' },
            cache: 'no-store'
        });
        if (!respuesta.ok) return;
        const data = await respuesta.json();
        if (!data.success) return;
        if (data.cerrado) {
            window.location.reload();
            return;
        }

        const tbody = document.querySelector('#tablaCierre tbody');
        if (tbody) {
            tbody.innerHTML = data.items.length
                ? data.items.map(item => renderFilaCierre(item, false)).join('')
                : '<tr><td colspan="8" class="text-center py-5 text-muted">No hay productos registrados en el inventario</td></tr>';
        }
        const setText = (id, value) => { const el = document.getElementById(id); if (el) el.textContent = value; };
        setText('statTotalProductos', data.totalProductos);
        setText('statTotalVentas', Number(data.totalVentas).toLocaleString('es-BO'));
        setText('totalCantidadAnterior', Number(data.totalCantidadAnterior).toLocaleString('es-BO'));
        setText('totalVentasTabla', Number(data.totalVentas).toLocaleString('es-BO'));
        setText('totalStockTabla', Number(data.totalEnTienda).toLocaleString('es-BO'));
        setText('badgeMostrados', `Mostrando ${data.totalProductos} productos`);
        setText('modalTotalProductos', `${data.totalProductos} items`);
        setText('modalVerificados', `${data.verificadosCount} (${data.porcentaje}%)`);
        setText('modalPendientes', `${data.pendientesCount} items`);
        setText('modalTotalVentas', `${Number(data.totalVentas).toLocaleString('es-BO')} unidades`);
        setText('modalTotalStock', `${Number(data.totalEnTienda).toLocaleString('es-BO')} unidades`);
        data.items.forEach(item => renderCheckMeta(item.id, item.verificado, item.verificado_por, item.fecha_verificacion));
        actualizarEstadisticas(data.verificadosCount, data.pendientesCount, data.porcentaje);
        filtrarTabla();
    } catch (error) {
        console.warn('No se pudo actualizar el cierre de mes en segundo plano:', error);
    } finally {
        actualizacionCierreEnCurso = false;
    }
}

// Refresca ventas, stock, catálogo y checks cada 15 segundos mientras el mes siga abierto.
if (!ES_MES_CERRADO) {
    window.setInterval(actualizarDatosCierreMes, 15000);
    document.addEventListener('visibilitychange', () => {
        if (!document.hidden) actualizarDatosCierreMes();
    });
}

// Ver notas de venta asociadas a un producto en el período (modal compacto bajo demanda)
async function verNotasProducto(idProducto) {
    const modalEl = document.getElementById('modalNotasProductoCierre');
    const subEl = document.getElementById('notasModalSubtitulo');
    const bodyEl = document.getElementById('notasModalBody');
    const fila = document.getElementById('fila-' + idProducto);
    if (!modalEl || !bodyEl) return;

    const nombreFila = fila?.querySelector('.col-prod-cierre')?.textContent?.trim() || 'Producto';
    const codigoFila = fila?.querySelector('.badge-codigo-cierre')?.textContent?.trim() || '';
    if (subEl) {
        subEl.textContent = `${codigoFila ? '[' + codigoFila + '] ' : ''}${nombreFila}`;
    }
    bodyEl.innerHTML = `
        <div class="text-center py-4 text-muted">
            <div class="spinner-border spinner-border-sm text-primary me-2" role="status"></div>
            Cargando notas del período...
        </div>`;

    if (typeof bootstrap !== 'undefined') {
        bootstrap.Modal.getOrCreateInstance(modalEl).show();
    }

    try {
        const url = `/reportes/cierre-mes/notas-producto?id_producto=${encodeURIComponent(idProducto)}&mes=${encodeURIComponent(MES_ACTUAL)}`;
        const res = await fetch(url, { headers: { 'Accept': 'application/json' } });
        const data = await res.json();

        if (!res.ok || !data.success) {
            throw new Error(data.message || 'No se pudieron obtener las notas.');
        }

        const prod = data.producto || {};
        if (subEl) {
            const marcaTxt = prod.marca && prod.marca !== '—' ? ` · ${prod.marca}` : '';
            subEl.textContent = `${prod.codigo ? '[' + prod.codigo + '] ' : ''}${prod.nombre || nombreFila}${marcaTxt} (${data.periodo_label || MES_ACTUAL})`;
        }

        const notas = Array.isArray(data.notas) ? data.notas : [];
        if (notas.length === 0) {
            bodyEl.innerHTML = `
                <div class="text-center py-4 text-muted">
                    <i class="bi bi-journal-x fs-2 d-block mb-2 opacity-50"></i>
                    No hay notas activas registradas para este producto en el período.
                </div>`;
            return;
        }

        const itemsHtml = notas.map(n => {
            const tipoCls = n.tipo_label === 'FAC' ? 'bg-primary' : (n.tipo_label === 'BOL' ? 'bg-success' : 'bg-secondary');
            const origenBadge = n.es_talonario
                ? '<span class="badge bg-light text-secondary border ms-1" style="font-size:0.7rem;">Talonario</span>'
                : '<span class="badge bg-light text-muted border ms-1" style="font-size:0.7rem;">Sistema</span>';
            const notaTxt = escHtml(n.numero_nota);
            const fechaTxt = escHtml(n.fecha);
            const urlSafe = escHtml(n.url);
            return `
                <div class="list-group-item d-flex align-items-center justify-content-between gap-2 px-3 py-2">
                    <div class="min-w-0">
                        <div class="d-flex align-items-center flex-wrap gap-1">
                            <span class="badge ${tipoCls} text-white" style="font-size:0.72rem; padding: 2px 6px;">${escHtml(n.tipo_label)}</span>
                            <a href="${urlSafe}" target="_blank" rel="noopener" class="fw-bold text-primary text-decoration-none" title="Abrir resumen de esta venta">
                                #${notaTxt}
                            </a>
                            ${origenBadge}
                        </div>
                        <div class="small text-muted mt-0.5" style="font-size:0.76rem;">
                            <i class="bi bi-clock me-1"></i>${fechaTxt}
                            <span class="mx-1">·</span>
                            <strong class="text-dark">${Number(n.cantidad)} u.</strong>
                        </div>
                    </div>
                    <a href="${urlSafe}" target="_blank" rel="noopener"
                       class="btn btn-sm btn-outline-primary d-inline-flex align-items-center gap-1 fw-bold flex-shrink-0"
                       title="Ver detalle completo de esta venta">
                        <i class="bi bi-eye-fill"></i>
                        <span>Ver nota</span>
                    </a>
                </div>`;
        }).join('');

        bodyEl.innerHTML = `
            <div class="d-flex align-items-center justify-content-between p-2.5 mb-2.5 rounded-3 bg-light border">
                <span class="small text-secondary fw-semibold">
                    <i class="bi bi-receipt me-1 text-primary"></i>Notas ligadas: <strong class="text-dark">${Number(data.total_notas)}</strong>
                </span>
                <span class="badge bg-info-subtle text-primary border border-info-subtle px-2.5 py-1 fw-bold">
                    Total: ${Number(data.total_unidades)} u.
                </span>
            </div>
            <div class="list-group border rounded-3" style="max-height: 360px; overflow-y: auto;">
                ${itemsHtml}
            </div>`;
    } catch (err) {
        bodyEl.innerHTML = `
            <div class="alert alert-danger m-0 small">
                <i class="bi bi-exclamation-triangle-fill me-1"></i> ${escHtml(err.message || 'Error al cargar las notas del producto.')}
            </div>`;
    }
}

// 1. Alternar Check interactivo (confirmación obligatoria al destiquear un producto ya OK)
async function toggleCheck(idProducto) {
    if (ES_MES_CERRADO) {
        if (typeof window.mostrarAlertaFlotante === 'function') {
            window.mostrarAlertaFlotante('Este mes ya ha sido cerrado oficialmente. Si necesitas correcciones, un administrador debe reabrirlo.', 'warning', 4500);
        } else {
            alert('Este mes ya ha sido cerrado oficialmente y sus cifras están archivadas.\nSi necesitas realizar correcciones, un administrador debe reabrir el mes.');
        }
        return;
    }

    const btn = document.getElementById('btn-check-' + idProducto);
    const fila = document.getElementById('fila-' + idProducto);
    if (!btn || !fila) return;

    const icono = btn.querySelector('i');
    const label = btn.querySelector('.label-ok');
    const eraOk = btn.classList.contains('is-ok');
    const metaPrevHtml = document.getElementById('check-meta-' + idProducto)?.innerHTML || '';
    const metaPrevHidden = document.getElementById('check-meta-' + idProducto)?.classList.contains('d-none') ?? true;

    if (eraOk) {
        const nombreProd = fila.querySelector('.col-prod-cierre')?.textContent?.trim() || 'este producto';
        const marcaTxt = fila.dataset.marca && fila.dataset.marca !== '—' ? fila.dataset.marca.toUpperCase() : '';
        let confirmado = false;

        if (typeof window.mostrarModalConfirmacion === 'function') {
            confirmado = await window.mostrarModalConfirmacion({
                title: '¿Destiquear producto verificado?',
                html: `<p class="mb-2 text-dark">Este producto ya estaba marcado como <strong>OK</strong>. ¿Estás seguro de destiquearlo y regresarlo a <strong>Revisar</strong>?</p>
                       <div class="p-2.5 rounded-3 bg-light border small text-dark">
                           <strong>${escHtml(nombreProd)}</strong>${marcaTxt ? ` <span class="badge bg-white text-secondary border ms-1">${escHtml(marcaTxt)}</span>` : ''}
                       </div>`,
                icon: 'warning',
                danger: true,
                confirmText: 'Sí, destiquear OK',
                cancelText: 'Mantener OK'
            });
        } else {
            confirmado = confirm(`¿Estás seguro de destiquear el OK de "${nombreProd}"?`);
        }

        if (!confirmado) return;
    }

    // Feedback optimista inmediato en la interfaz tras validar
    if (eraOk) {
        btn.classList.remove('is-ok');
        btn.classList.add('is-pending');
        if (icono) icono.className = 'bi bi-circle';
        if (label) label.textContent = 'Revisar';
        fila.classList.remove('fila-cuadrada');
        fila.dataset.estado = 'pendiente';
        renderCheckMeta(idProducto, false, null, null);
    } else {
        btn.classList.remove('is-pending');
        btn.classList.add('is-ok');
        if (icono) icono.className = 'bi bi-check-lg';
        if (label) label.textContent = 'OK';
        fila.classList.add('fila-cuadrada');
        fila.dataset.estado = 'ok';
    }

    // Petición AJAX en segundo plano
    fetch('/reportes/cierre-mes/toggle-check', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
        },
        body: JSON.stringify({
            id_producto: idProducto,
            mes: MES_ACTUAL
        })
    })
    .then(async res => {
        const data = await res.json();
        if (!res.ok || !data.success) {
            throw new Error(data.message || 'No se pudo actualizar el estado.');
        }
        actualizarEstadisticas(data.totalChecks, data.pendientes, data.porcentaje);
        renderCheckMeta(idProducto, data.verificado, data.verificado_por, data.fecha_verificacion);
    })
    .catch(err => {
        console.error('Error al guardar el check:', err);
        // Revertir si hubo error
        if (eraOk) {
            btn.classList.remove('is-pending');
            btn.classList.add('is-ok');
            if (icono) icono.className = 'bi bi-check-lg';
            if (label) label.textContent = 'OK';
            fila.classList.add('fila-cuadrada');
            fila.dataset.estado = 'ok';
        } else {
            btn.classList.remove('is-ok');
            btn.classList.add('is-pending');
            if (icono) icono.className = 'bi bi-circle';
            if (label) label.textContent = 'Revisar';
            fila.classList.remove('fila-cuadrada');
            fila.dataset.estado = 'pendiente';
        }
        const metaEl = document.getElementById('check-meta-' + idProducto);
        if (metaEl) {
            metaEl.innerHTML = metaPrevHtml;
            metaEl.classList.toggle('d-none', metaPrevHidden);
        }
        if (typeof window.mostrarAlertaFlotante === 'function') {
            window.mostrarAlertaFlotante(err.message || 'No se pudo guardar la verificación.', 'danger', 4000);
        }
    });
}

// 2. Marcar todos o desmarcar todos
async function marcarTodos(accion) {
    if (ES_MES_CERRADO) {
        if (typeof window.mostrarAlertaFlotante === 'function') {
            window.mostrarAlertaFlotante('Este mes ya ha sido cerrado oficialmente y sus cifras están archivadas.', 'warning', 4000);
        } else {
            alert('Este mes ya ha sido cerrado oficialmente y sus cifras están archivadas.');
        }
        return;
    }

    const esDesmarcar = accion !== 'marcar';
    let confirmado = false;
    if (typeof window.mostrarModalConfirmacion === 'function') {
        confirmado = await window.mostrarModalConfirmacion({
            title: esDesmarcar ? '¿Desmarcar TODOS los productos?' : '¿Marcar TODOS como OK?',
            text: esDesmarcar
                ? 'Esta acción quitará el check OK de todos los productos del mes actual. ¿Deseas continuar?'
                : 'Se marcarán todos los productos del período como verificados (OK).',
            icon: 'warning',
            danger: esDesmarcar,
            confirmText: esDesmarcar ? 'Sí, desmarcar todos' : 'Sí, marcar todos',
            cancelText: 'Cancelar'
        });
    } else {
        confirmado = confirm(esDesmarcar ? '¿Estás seguro de desmarcar TODOS los productos?' : '¿Estás seguro de marcar TODOS los productos como OK?');
    }
    if (!confirmado) return;

    const btnMarcar = document.getElementById('btnMarcarTodos');
    const btnDesmarcar = document.getElementById('btnDesmarcarTodos');

    if (btnMarcar) btnMarcar.disabled = true;
    if (btnDesmarcar) btnDesmarcar.disabled = true;

    // Toast indicador en la esquina superior derecha
    let toastCargando = null;
    if (typeof window.mostrarAlertaFlotante === 'function') {
        const textoCarga = accion === 'marcar'
            ? 'Marcando productos como OK...'
            : 'Desmarcando todos los productos...';
        toastCargando = window.mostrarAlertaFlotante(textoCarga, 'loading', 10000);
    }

    fetch('/reportes/cierre-mes/check-all', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
        },
        body: JSON.stringify({
            mes: MES_ACTUAL,
            accion: accion
        })
    })
    .then(res => res.json())
    .then(data => {
        if (toastCargando) {
            try { toastCargando.remove(); } catch(e) {}
        }

        if (data.success) {
            const esMarcar = (accion === 'marcar');
            document.querySelectorAll('.fila-producto').forEach(fila => {
                const btn = fila.querySelector('.btn-check-ok');
                if (!btn) return;
                const icono = btn.querySelector('i');
                const label = btn.querySelector('.label-ok');

                if (esMarcar) {
                    btn.classList.remove('is-pending');
                    btn.classList.add('is-ok');
                    if (icono) icono.className = 'bi bi-check-lg';
                    if (label) label.textContent = 'OK';
                    fila.classList.add('fila-cuadrada');
                    fila.dataset.estado = 'ok';
                    renderCheckMeta(fila.dataset.id, true, data.verificado_por, data.fecha_verificacion);
                } else {
                    btn.classList.remove('is-ok');
                    btn.classList.add('is-pending');
                    if (icono) icono.className = 'bi bi-circle';
                    if (label) label.textContent = 'Revisar';
                    fila.classList.remove('fila-cuadrada');
                    fila.dataset.estado = 'pendiente';
                    renderCheckMeta(fila.dataset.id, false, null, null);
                }
            });

            actualizarEstadisticas(data.totalChecks, data.pendientes, data.porcentaje);

            if (typeof window.mostrarAlertaFlotante === 'function') {
                const mensajeExito = esMarcar
                    ? `¡Todos los ${data.total} productos fueron marcados como OK!`
                    : `¡Todos los productos fueron desmarcados!`;
                window.mostrarAlertaFlotante(mensajeExito, 'success', 3500);
            }
        } else {
            if (typeof window.mostrarAlertaFlotante === 'function') {
                window.mostrarAlertaFlotante(data.message || 'No se pudo completar la operación.', 'danger', 5000);
            }
        }
    })
    .catch(err => {
        if (toastCargando) {
            try { toastCargando.remove(); } catch(e) {}
        }
        console.error('Error:', err);
        if (typeof window.mostrarAlertaFlotante === 'function') {
            window.mostrarAlertaFlotante('Ocurrió un error al procesar la solicitud.', 'danger', 5000);
        }
    })
    .finally(() => {
        if (btnMarcar) btnMarcar.disabled = false;
        if (btnDesmarcar) btnDesmarcar.disabled = false;
    });
}

// 3. Actualizar contadores y barra de progreso
function actualizarEstadisticas(verificados, pendientes, porcentaje) {
    const elVerificados = document.getElementById('statVerificados');
    const elPendientes  = document.getElementById('statPendientes');
    const elPorcentaje  = document.getElementById('statPorcentaje');
    const elBarra       = document.getElementById('barraProgreso');
    const elPie         = document.getElementById('pieVerificados');
    const elLabel       = document.getElementById('labelProgresoTexto');

    if (elVerificados) elVerificados.textContent = verificados;
    if (elPendientes)  elPendientes.textContent  = pendientes;
    if (elPorcentaje)  elPorcentaje.textContent  = porcentaje + '%';
    if (elBarra)       elBarra.style.width       = porcentaje + '%';
    if (elPie)         elPie.textContent         = verificados + ' OK';

    const total = verificados + pendientes;
    if (elLabel) elLabel.textContent = `${verificados} de ${total} productos (${porcentaje}%)`;
}

// 4. Cambiar de mes
function cambiarMes(nuevoMes) {
    window.location.href = '/reportes/cierre-mes?mes=' + nuevoMes;
}

// 5. Buscador en tiempo real
const inputBuscador = document.getElementById('buscadorProductos');
if (inputBuscador) {
    inputBuscador.addEventListener('input', function() {
        filtrarTabla();
    });
}

// 6. Filtro por estado (todos, ok, pendientes)
let estadoFiltroActivo = 'todos';
function filtrarEstado(estado, btn) {
    estadoFiltroActivo = estado;
    btn.parentElement.querySelectorAll('.btn').forEach(b => b.classList.remove('active'));
    btn.classList.add('active');
    filtrarTabla();
}

function filtrarTabla() {
    const q = (document.getElementById('buscadorProductos')?.value || '').toLowerCase().trim();
    const palabras = q.split(/\s+/).filter(Boolean);
    let visibles = 0;

    document.querySelectorAll('.fila-producto').forEach(fila => {
        const codigo = (fila.dataset.codigo || '').toLowerCase();
        const nombre = (fila.dataset.nombre || '').toLowerCase();
        const marca = (fila.dataset.marca || '').toLowerCase();
        const estado = fila.dataset.estado || '';
        const textoFila = `${codigo} ${nombre} ${marca}`;

        const coincideTexto = palabras.length === 0 || palabras.every(p => textoFila.includes(p));
        const coincideEstado = (estadoFiltroActivo === 'todos') || (estado === estadoFiltroActivo);

        if (coincideTexto && coincideEstado) {
            fila.style.display = '';
            visibles++;
        } else {
            fila.style.display = 'none';
        }
    });

    const badge = document.getElementById('badgeMostrados');
    if (badge) {
        badge.textContent = `Mostrando ${visibles} productos`;
    }
}
</script>

@endsection
