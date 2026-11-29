@extends('layouts.app')

@section('content')

<style>
/* ===== ESTILOS MÓDULO REPORTES ===== */
.card { border: none !important; box-shadow: 0 .125rem .25rem rgba(0,0,0,.075) !important; border-radius: .75rem !important; }

/* Tarjetas métricas superiores */
.metric-card {
    border-radius: 14px !important;
    padding: 20px 22px;
    border: none !important;
    transition: transform 0.15s;
    position: relative;
    overflow: hidden;
}
.metric-card:hover { transform: translateY(-3px); box-shadow: 0 8px 25px rgba(0,0,0,0.12) !important; }
.metric-card .metric-icon {
    width: 52px; height: 52px; border-radius: 14px;
    display: flex; align-items: center; justify-content: center;
    font-size: 1.5rem; flex-shrink: 0;
}
.metric-card .metric-label { font-size: 0.78125rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.8px; opacity: 0.9; }
.metric-card .metric-value { font-size: 1.7rem; font-weight: 800; line-height: 1.1; margin-top: 6px; }
.metric-card .metric-sub   { font-size: 0.8125rem; margin-top: 4px; opacity: 0.9; }

/* Tarjeta Efectivo */
.metric-efectivo { background: linear-gradient(135deg, #f0fdf4, #dcfce7); }
.metric-efectivo .metric-icon { background: rgba(22,163,74,0.15); color: #16a34a; }
.metric-efectivo .metric-value { color: #16a34a; }
.metric-efectivo .metric-label,.metric-efectivo .metric-sub { color: #166534; }

/* Tarjeta QR */
.metric-qr { background: linear-gradient(135deg, #f0f9ff, #e0f2fe); }
.metric-qr .metric-icon { background: rgba(2,132,199,0.12); color: #0284c7; }
.metric-qr .metric-value { color: #0284c7; }
.metric-qr .metric-label,.metric-qr .metric-sub { color: #0369a1; }

/* Tarjeta Total */
.metric-total { background: linear-gradient(135deg, #0b1a2d 0%, #0369a1 100%); }
.metric-total .metric-icon { background: rgba(255,255,255,0.2); color: #fff; }
.metric-total .metric-value { color: #fff; }
.metric-total .metric-label,.metric-total .metric-sub { color: #cbd5e1; }

/* Tarjeta Productos */
.metric-productos { background: linear-gradient(135deg, #faf5ff, #ede9fe); }
.metric-productos .metric-icon { background: rgba(124,58,237,0.12); color: #7c3aed; }
.metric-productos .metric-value { color: #7c3aed; }
.metric-productos .metric-label,.metric-productos .metric-sub { color: #5b21b6; }

/* Tabla */
.table-custom-header th {
    background-color: #f1f5f9 !important;
    font-size: 0.78125rem; font-weight: 800; color: #475569;
    text-transform: uppercase; letter-spacing: 0.5px;
    padding: 13px 10px; border-bottom: none !important;
}
.table-custom-header th:first-child { border-top-left-radius: 8px; border-bottom-left-radius: 8px; }
.table-custom-header th:last-child  { border-top-right-radius: 8px; border-bottom-right-radius: 8px; }
.table-custom tbody tr { border-bottom: 1px solid #f0f2f5; transition: background-color 0.15s; }
.table-custom tbody tr:hover { background-color: #f0f9ff; }
.table-custom td { vertical-align: middle; padding: 12px 10px; }

/* Badges de método de pago */
.badge-efectivo { background: #dcfce7; color: #16a34a; font-weight: 700; border-radius: 20px; padding: 4px 12px; font-size: 0.78125rem; }
.badge-qr       { background: #e0f2fe; color: #0369a1; font-weight: 700; border-radius: 20px; padding: 4px 12px; font-size: 0.78125rem; }
.badge-por-pagar{ background: #fef3c7; color: #b45309; font-weight: 700; border-radius: 20px; padding: 4px 12px; font-size: 0.78125rem; border: 1px solid #fde68a; }

/* Tabs de período */
.periodo-btn { border-radius: 8px !important; font-size: 0.82rem; font-weight: 600; border: 1px solid #e2e8f0; }
.periodo-btn.activo { background: #0284c7 !important; color: #fff !important; border-color: #0284c7 !important; }

/* Desglose de productos (accordion) */
.detalle-productos { background: #f8faff; border-left: 3px solid #0284c7; border-radius: 0 8px 8px 0; }
.detalle-prod-row { display: flex; align-items: center; gap: 10px; padding: 6px 0; border-bottom: 1px dashed #e2e8f0; font-size: 0.875rem; }
.detalle-prod-row:last-child { border-bottom: none; }

/* Botón expandir */
.btn-expandir { background: none; border: none; cursor: pointer; color: #475569; font-size: 0.875rem; transition: all 0.2s; }
.btn-expandir:hover { color: #0284c7; }
.btn-expandir.abierto { color: #0284c7; }

/* Mini barra de método de pago */
.mini-bar { height: 4px; border-radius: 4px; margin-top: 6px; }

/* ===== RESPONSIVE MÓVIL — Reporte Ventas ===== */
@media (max-width: 767.98px) {
    /* Encabezado y botones */
    .header-reporte-ventas {
        flex-direction: column !important;
        align-items: stretch !important;
        gap: 10px !important;
    }
    .header-reporte-ventas .btn-group-actions {
        width: 100% !important;
        display: flex !important;
        gap: 8px !important;
    }
    .header-reporte-ventas .btn-group-actions .btn {
        flex: 1 1 50% !important;
        white-space: nowrap !important;
        justify-content: center !important;
        padding: 8px 8px !important;
        font-size: 0.78rem !important;
    }

    /* Tarjetas métricas en móvil (Efectivo, QR, Por Cobrar, Total Facturado) */
    .metric-card {
        padding: 10px 10px !important;
        border-radius: 12px !important;
        min-height: 94px !important;
    }
    .metric-card .d-flex {
        flex-direction: column !important;
        align-items: flex-start !important;
        gap: 4px !important;
    }
    .metric-card .metric-icon {
        width: 26px !important;
        height: 26px !important;
        font-size: 0.85rem !important;
        border-radius: 7px !important;
        margin-bottom: 2px !important;
    }
    .metric-card .metric-label {
        font-size: 0.78125rem !important;
        font-weight: 800 !important;
        letter-spacing: 0.3px !important;
        line-height: 1.2 !important;
        word-break: break-word !important;
    }
    .metric-card .metric-value {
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
    .metric-card .metric-sub {
        font-size: 0.78125rem !important;
        margin-top: 1px !important;
        line-height: 1.2 !important;
        width: 100% !important;
        white-space: nowrap !important;
        overflow: hidden !important;
        text-overflow: ellipsis !important;
    }
    .mini-bar {
        height: 3px !important;
        margin-top: 5px !important;
    }

    /* Tabla de ventas compacta para móvil */
    .table-custom-header th {
        padding: 7px 6px !important;
        font-size: 0.78125rem !important;
        letter-spacing: 0.3px !important;
    }
    .table-custom td {
        padding: 6px 6px !important;
        font-size: 0.875rem !important;
    }
    .table-custom td.fw-bold {
        font-size: 0.875rem !important;
    }
    .table-custom td .fw-semibold.text-dark {
        font-size: 0.875rem !important;
        line-height: 1.2 !important;
    }
    .table-custom td small {
        font-size: 0.78125rem !important;
    }
    .table-custom td .badge {
        font-size: 0.78125rem !important;
        padding: 2px 6px !important;
    }
    .table-custom td.text-success {
        font-size: 0.875rem !important;
    }
    .card-header .btn-sm {
        font-size: 0.78125rem !important;
        padding: 3px 6px !important;
    }
}
</style>

{{-- ===== ENCABEZADO ===== --}}
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4 header-reporte-ventas">
    <div class="d-flex align-items-center gap-2">
        <div class="bg-primary bg-opacity-10 p-2 rounded text-primary flex-shrink-0" style="width: 36px; height: 36px; display: inline-flex; align-items: center; justify-content: center;">
            <i class="bi bi-graph-up-arrow fs-5"></i>
        </div>
        <div>
            <h4 class="fw-bold m-0 text-dark" style="font-size:1.15rem;">Reporte de Ventas</h4>
            <small class="text-muted">
                <i class="bi bi-clock me-1"></i>{{ $periodoLabel }}
            </small>
        </div>
    </div>
    <div class="btn-group-actions d-flex gap-2">
        <a href="/reportes" class="btn btn-outline-secondary btn-sm fw-bold d-flex align-items-center justify-content-center gap-1" style="border-radius: 8px;">
            <i class="bi bi-arrow-left"></i> <span>Volver a Reportes</span>
        </a>
        {{-- Botón Exportar Excel --}}
        <a href="/reportes/ventas/excel?{{ http_build_query(request()->all()) }}"
           class="btn btn-sm fw-bold shadow-sm d-flex align-items-center justify-content-center gap-1"
           style="background: #16a34a; color: #fff; border-radius: 8px; white-space: nowrap;">
            <i class="bi bi-file-earmark-excel-fill"></i><span>Exportar a Excel</span>
        </a>
    </div>
</div>

{{-- ===== FILTROS ===== --}}
<div class="card mb-4">
    <div class="card-body py-3">
        <form action="/reportes/ventas" method="GET" id="formFiltros">
            <div class="row g-2 align-items-end">

                {{-- Período rápido --}}
                <div class="col-12 mb-1">
                    <label class="text-muted fw-bold" style="font-size:0.78125rem; text-transform:uppercase; letter-spacing:1px;">
                        <i class="bi bi-calendar3 me-1"></i>Período
                    </label>
                    <div class="d-flex gap-2 flex-wrap mt-1">
                        <button type="button" onclick="seleccionarPeriodo('hoy')"
                            class="btn btn-sm periodo-btn {{ $periodo == 'hoy' ? 'activo' : 'btn-light' }}" id="btnPeriodoHoy">
                            <i class="bi bi-sun me-1"></i>Hoy
                        </button>
                        <button type="button" onclick="seleccionarPeriodo('semana')"
                            class="btn btn-sm periodo-btn {{ $periodo == 'semana' ? 'activo' : 'btn-light' }}" id="btnPeriodoSemana">
                            <i class="bi bi-calendar-week me-1"></i>Esta Semana
                        </button>
                        <button type="button" onclick="seleccionarPeriodo('mes')"
                            class="btn btn-sm periodo-btn {{ $periodo == 'mes' ? 'activo' : 'btn-light' }}" id="btnPeriodoMes">
                            <i class="bi bi-calendar-month me-1"></i>Este Mes
                        </button>
                        <button type="button" onclick="activarPersonalizado()"
                            class="btn btn-sm periodo-btn {{ $periodo == 'personalizado' ? 'activo' : 'btn-light' }}"
                            id="btnPersonalizado">
                            <i class="bi bi-sliders me-1"></i>Personalizado
                        </button>
                    </div>
                </div>

                {{-- Rango personalizado (oculto por defecto) --}}
                <div class="col-12" id="rangoPersonalizado" style="{{ $periodo == 'personalizado' ? '' : 'display:none;' }}">
                    <div class="row g-2">
                        <div class="col-md-3">
                            <label class="form-label small text-muted fw-bold">Desde</label>
                            <input type="date" name="fecha_desde" class="form-control bg-light"
                                value="{{ request('fecha_desde', $fechaDesde->format('Y-m-d')) }}">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small text-muted fw-bold">Hasta</label>
                            <input type="date" name="fecha_hasta" class="form-control bg-light"
                                value="{{ request('fecha_hasta', $fechaHasta->format('Y-m-d')) }}">
                        </div>
                    </div>
                </div>

                {{-- Buscador --}}
                <div class="col-md-3">
                    <label class="form-label small text-muted fw-bold">Buscar</label>
                    <div class="input-group">
                        <span class="input-group-text bg-light border-end-0"><i class="bi bi-search text-muted"></i></span>
                        <input type="text" name="buscar" class="form-control border-start-0 bg-light"
                            placeholder="Cliente o Nº nota..." value="{{ request('buscar') }}">
                    </div>
                </div>

                {{-- Método de pago --}}
                <div class="col-md-2">
                    <label class="form-label small text-muted fw-bold">Método de Pago</label>
                    <select name="metodo_pago" class="form-select bg-light">
                        <option value="">Todos los métodos</option>
                        <option value="Efectivo" {{ request('metodo_pago') == 'Efectivo' ? 'selected' : '' }}>💵 Efectivo</option>
                        <option value="QR"       {{ request('metodo_pago') == 'QR'       ? 'selected' : '' }}>📱 QR / Transferencia</option>
                        <option value="Por Pagar" {{ request('metodo_pago') == 'Por Pagar' ? 'selected' : '' }}>⏳ Por Pagar (Crédito)</option>
                    </select>
                </div>

                {{-- Cajero --}}
                <div class="col-md-2">
                    <label class="form-label small text-muted fw-bold">Cajero</label>
                    <select name="cajero" class="form-select bg-light">
                        <option value="">Todos</option>
                        @foreach($usuarios as $u)
                        <option value="{{ $u->id }}" {{ request('cajero') == $u->id ? 'selected' : '' }}>
                            {{ $u->name }}
                        </option>
                        @endforeach
                    </select>
                </div>

                {{-- Mantener período al filtrar --}}
                <input type="hidden" name="periodo" id="inputPeriodoHidden" value="{{ $periodo }}">

                {{-- Botones --}}
                <div class="col-md-2 d-flex gap-2 align-items-end">
                    <button type="submit" class="btn btn-primary fw-bold w-100">
                        <i class="bi bi-funnel me-1"></i>Filtrar
                    </button>
                    <a href="/reportes/ventas" class="btn btn-light border" title="Limpiar">
                        <i class="bi bi-arrow-clockwise"></i>
                    </a>
                </div>
            </div>
        </form>
    </div>
</div>

{{-- ===== TARJETAS DE MÉTRICAS ===== --}}
<div class="row g-3 mb-4">
    {{-- Efectivo --}}
    <div class="col-6 col-md-3">
        <div class="metric-card metric-efectivo card h-100">
            <div class="d-flex align-items-center gap-3">
                <div class="metric-icon"><i class="bi bi-cash-stack"></i></div>
                <div>
                    <div class="metric-label">Efectivo</div>
                    <div class="metric-value">{{ $monedaSimbolo }} {{ number_format($totales['efectivo'], 2) }}</div>
                    <div class="metric-sub" title="Contado: {{ $monedaSimbolo }} {{ number_format($totales['efectivo_directo'] ?? 0, 2) }} | Créditos cobrados: {{ $monedaSimbolo }} {{ number_format($totales['efectivo_credito'] ?? 0, 2) }}">
                        {{ $totales['con_efectivo'] ?? 0 }} ventas
                        @if(($totales['cant_efectivo_credito'] ?? 0) > 0)
                            <small class="text-muted d-block" style="font-size:0.78125rem;">({{ $totales['cant_efectivo_directo'] }} contado + {{ $totales['cant_efectivo_credito'] }} crédito)</small>
                        @endif
                    </div>
                </div>
            </div>
            @php
                $pctEfectivo = $totales['general'] > 0 ? ($totales['efectivo'] / $totales['general']) * 100 : 0;
            @endphp
            <div class="mini-bar mt-3" style="background:#bbf7d0;">
                <div class="mini-bar" style="width:{{ min(100, $pctEfectivo) }}%; background:#16a34a; margin:0;"></div>
            </div>
        </div>
    </div>
    {{-- QR --}}
    <div class="col-6 col-md-3">
        <div class="metric-card metric-qr card h-100">
            <div class="d-flex align-items-center gap-3">
                <div class="metric-icon"><i class="bi bi-qr-code-scan"></i></div>
                <div>
                    <div class="metric-label">QR / Transferencia</div>
                    <div class="metric-value">{{ $monedaSimbolo }} {{ number_format($totales['qr'], 2) }}</div>
                    <div class="metric-sub" title="Directas: {{ $monedaSimbolo }} {{ number_format($totales['qr_directo'] ?? 0, 2) }} | Créditos cobrados: {{ $monedaSimbolo }} {{ number_format($totales['qr_credito'] ?? 0, 2) }}">
                        {{ $totales['con_qr'] ?? 0 }} ventas
                        @if(($totales['cant_qr_credito'] ?? 0) > 0)
                            <small class="text-muted d-block" style="font-size:0.78125rem;">({{ $totales['cant_qr_directo'] }} directo + {{ $totales['cant_qr_credito'] }} crédito)</small>
                        @endif
                    </div>
                </div>
            </div>
            @php 
                $pctQr = $totales['general'] > 0 ? ($totales['qr'] / $totales['general']) * 100 : 0; 
            @endphp
            <div class="mini-bar mt-3" style="background:#bae6fd;">
                <div class="mini-bar" style="width:{{ min(100, $pctQr) }}%; background:#0284c7; margin:0;"></div>
            </div>
        </div>
    </div>
    {{-- Por Pagar (Saldo Pendiente) --}}
    <div class="col-6 col-md-3">
        <div class="metric-card card h-100" style="background:#fffbeb; border:1px solid #fde68a;">
            <div class="d-flex align-items-center gap-3">
                <div class="metric-icon" style="background:rgba(245,158,11,0.15); color:#d97706;">
                    <i class="bi bi-clock-history"></i>
                </div>
                <div>
                    <div class="metric-label" style="color:#b45309;">Por Cobrar (Pendiente)</div>
                    <div class="metric-value" style="color:#b45309;">{{ $monedaSimbolo }} {{ number_format($totales['por_pagar'] ?? 0, 2) }}</div>
                    <div class="metric-sub text-muted">
                        {{ $totales['por_pagar_con_deuda'] ?? 0 }} ventas con saldo
                    </div>
                </div>
            </div>
        </div>
    </div>
    {{-- Total Facturado --}}
    <div class="col-6 col-md-3">
        <div class="metric-card metric-total card h-100">
            <div class="d-flex align-items-center gap-3">
                <div class="metric-icon"><i class="bi bi-wallet2"></i></div>
                <div>
                    <div class="metric-label">Total Facturado</div>
                    <div class="metric-value">{{ $monedaSimbolo }} {{ number_format($totales['general'], 2) }}</div>
                    <div class="metric-sub">{{ $totales['cantidad'] }} ventas · {{ number_format($totales['productos'], 0) }} arts.</div>
                </div>
            </div>
        </div>
    </div>
    {{-- Productos --}}
    <div class="col-6 col-md-3">
        <div class="metric-card metric-productos card h-100">
            <div class="d-flex align-items-center gap-3">
                <div class="metric-icon"><i class="bi bi-box-seam"></i></div>
                <div>
                    <div class="metric-label">Artículos Vendidos</div>
                    <div class="metric-value">{{ number_format($totales['productos'], 0) }}</div>
                    <div class="metric-sub">unidades despachadas</div>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- ===== TABLA PRINCIPAL DE VENTAS CON DESGLOSE ===== --}}
<div class="card">
    <div class="card-header bg-white border-0 py-3 d-flex justify-content-between align-items-center">
        <h6 class="fw-bold m-0">
            <i class="bi bi-table me-2 text-primary"></i>
            Detalle de Ventas
            <span class="badge bg-primary ms-2">{{ $totales['cantidad'] }}</span>
        </h6>
        <div class="d-flex gap-2">
            <button onclick="expandirTodas()" class="btn btn-sm btn-outline-secondary">
                <i class="bi bi-chevron-expand me-1"></i>Expandir todas
            </button>
            <button onclick="contraerTodas()" class="btn btn-sm btn-outline-secondary">
                <i class="bi bi-chevron-contract me-1"></i>Contraer todas
            </button>
        </div>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-custom align-middle m-0">
                <thead class="table-custom-header">
                    <tr>
                        <th class="ps-3" style="width:36px;"></th>
                        <th>Nº Nota</th>
                        <th>Fecha y Hora</th>
                        <th>Cliente</th>
                        <th>Método</th>
                        <th>Cajero</th>
                        <th>Productos</th>
                        <th class="text-end pe-4">Total</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($ventas as $venta)
                    {{-- FILA PRINCIPAL DE LA VENTA --}}
                    <tr class="fila-venta" data-id="{{ $venta->id }}">
                        {{-- Botón expandir --}}
                        <td class="ps-3">
                            @if($venta->detalles->count() > 0)
                            <button class="btn-expandir" onclick="toggleDetalle({{ $venta->id }}, this)"
                                title="Ver productos vendidos">
                                <i class="bi bi-chevron-right fs-5"></i>
                            </button>
                            @endif
                        </td>
                        <td class="fw-bold" style="font-size:0.9rem;">
                            {{ $venta->numero_nota ?? 'SYS-'.str_pad($venta->id, 6, '0', STR_PAD_LEFT) }}
                        </td>
                        <td>
                            <div class="fw-semibold text-dark">
                                {{ \Carbon\Carbon::parse($venta->fecha)->format('d/m/Y') }}
                            </div>
                            <small class="text-muted">
                                <i class="bi bi-clock"></i>
                                {{ \Carbon\Carbon::parse($venta->fecha)->format('H:i') }}
                            </small>
                        </td>
                        <td>
                            <span class="badge bg-light text-dark border">
                                <i class="bi bi-person me-1"></i>{{ $venta->cliente ?? 'Cliente Ocasional' }}
                            </span>
                        </td>
                        <td>
                            @if(strtolower($venta->metodo_pago) == 'efectivo')
                                <span class="badge-efectivo">
                                    <i class="bi bi-cash me-1"></i>Efectivo
                                </span>
                            @elseif(strtolower($venta->metodo_pago) == 'qr')
                                <span class="badge-qr">
                                    <i class="bi bi-qr-code me-1"></i>QR
                                </span>
                            @else
                                @if(($venta->saldo_pendiente ?? 0) > 0)
                                    <span class="badge" style="background:#fee2e2; color:#b91c1c; border:1px solid #fecaca; font-size:0.78125rem;">
                                        <i class="bi bi-hourglass-split me-1"></i>Crédito Pendiente
                                    </span>
                                    <small class="text-danger fw-bold d-block" style="font-size:0.78125rem;">Debe: {{ $monedaSimbolo }} {{ number_format($venta->saldo_pendiente, 2) }}</small>
                                    @if(($venta->monto_pagado ?? 0) > 0)
                                        <small class="text-muted d-block" style="font-size:0.78125rem;">Abonado: {{ $monedaSimbolo }} {{ number_format($venta->monto_pagado, 2) }}</small>
                                    @endif
                                @else
                                    <span class="badge" style="background:#dcfce7; color:#15803d; border:1px solid #bbf7d0; font-size:0.78125rem;">
                                        <i class="bi bi-check2-circle me-1"></i>Crédito Liquidado
                                    </span>
                                @endif
                            @endif
                        </td>
                        <td>
                            <small class="text-muted fw-semibold">
                                <i class="bi bi-person-badge me-1"></i>
                                {{ optional($venta->usuario)->name ?? 'Cajero' }}
                            </small>
                        </td>
                        <td>
                            @if($venta->detalles->count() > 0)
                            <span class="badge bg-secondary bg-opacity-10 text-secondary fw-semibold px-2">
                                {{ $venta->detalles->count() }} ítem(s)
                            </span>
                            @else
                            <span class="text-muted small">—</span>
                            @endif
                        </td>
                        <td class="text-end pe-4 fw-bold text-success" style="font-size:1rem;">
                            {{ $monedaSimbolo }} {{ number_format($venta->total, 2) }}
                        </td>
                    </tr>

                    {{-- FILA DE DESGLOSE DE PRODUCTOS (oculta inicialmente) --}}
                    @if($venta->detalles->count() > 0)
                    <tr class="fila-detalle" id="detalle-{{ $venta->id }}" style="display:none;">
                        <td colspan="8" class="pb-3 pt-0 px-4">
                            <div class="detalle-productos p-3 ms-3">
                                <div class="text-muted fw-bold mb-2" style="font-size:0.78125rem; text-transform:uppercase; letter-spacing:0.8px;">
                                    <i class="bi bi-box-seam me-1 text-info"></i>
                                    Productos vendidos en esta nota
                                </div>
                                {{-- Encabezado mini tabla --}}
                                <div class="detalle-prod-row" style="background:#f0f9ff; border-radius:6px; padding: 6px 10px !important; font-weight:800; font-size:0.78125rem; color:#0369a1; text-transform:uppercase; letter-spacing:0.5px; border:none !important;">
                                    <span style="flex:3;">Producto</span>
                                    <span style="flex:1; text-align:center;">Cantidad</span>
                                    <span style="flex:1.5; text-align:right;">Precio Unit.</span>
                                    <span style="flex:1.5; text-align:right;">Subtotal</span>
                                </div>
                                {{-- Filas de productos --}}
                                @foreach($venta->detalles as $detalle)
                                <div class="detalle-prod-row">
                                    <span style="flex:3; font-weight:600; color:#1e293b;">
                                        <i class="bi bi-tools me-2 text-muted" style="font-size:0.875rem;"></i>
                                        {{ optional($detalle->producto)->nombre ?? 'Producto eliminado' }}
                                    </span>
                                    <span style="flex:1; text-align:center;">
                                        <span class="badge bg-light text-dark border">
                                            {{ number_format($detalle->cantidad, 0) }}
                                            {{ optional(optional($detalle->producto)->unidad)->nombre ?? 'u.' }}
                                        </span>
                                    </span>
                                    <span style="flex:1.5; text-align:right; color:#475569;">
                                        {{ $monedaSimbolo }} {{ number_format($detalle->precio_unitario, 2) }}
                                    </span>
                                    <span style="flex:1.5; text-align:right; font-weight:700; color:#16a34a;">
                                        {{ $monedaSimbolo }} {{ number_format($detalle->subtotal, 2) }}
                                    </span>
                                </div>
                                @endforeach
                                {{-- Total de la nota en el desglose --}}
                                <div style="display:flex; justify-content:flex-end; margin-top:8px; padding-top:8px; border-top:2px solid #bae6fd;">
                                    <span style="font-weight:800; color:#0369a1; font-size:0.9375rem;">
                                        Total nota:&nbsp; {{ $monedaSimbolo }} {{ number_format($venta->total, 2) }}
                                        &nbsp;·&nbsp;
                                        @if(strtolower($venta->metodo_pago) == 'efectivo')
                                            <span class="badge-efectivo"><i class="bi bi-cash me-1"></i>Efectivo</span>
                                        @elseif(strtolower($venta->metodo_pago) == 'qr')
                                            <span class="badge-qr"><i class="bi bi-qr-code me-1"></i>QR</span>
                                        @else
                                            @if(($venta->saldo_pendiente ?? 0) > 0)
                                                <span class="badge" style="background:#fee2e2; color:#b91c1c; border:1px solid #fecaca;"><i class="bi bi-hourglass-split me-1"></i>Crédito Pendiente (Debe {{ $monedaSimbolo }} {{ number_format($venta->saldo_pendiente, 2) }})</span>
                                            @else
                                                <span class="badge" style="background:#dcfce7; color:#15803d; border:1px solid #bbf7d0;"><i class="bi bi-check2-circle me-1"></i>Crédito Liquidado</span>
                                            @endif
                                        @endif
                                    </span>
                                </div>

                                {{-- Historial de cobros si es venta a crédito --}}
                                @if($venta->metodo_pago === 'Por Pagar' && ($venta->pagos->isNotEmpty() || !empty($venta->metodo_adelanto)))
                                <div style="margin-top:6px; padding-top:6px; font-size:0.78125rem; color:#475569; display:flex; justify-content:flex-end; align-items:center; gap:8px; flex-wrap:wrap;">
                                    <span class="fw-bold text-muted"><i class="bi bi-clock-history me-1"></i>Cobros registrados:</span>
                                    @if(!empty($venta->metodo_adelanto) && floatval($venta->monto_adelanto ?? 0) > 0)
                                        <span class="badge bg-light text-dark border">
                                            Adelanto: {{ $monedaSimbolo }} {{ number_format($venta->monto_adelanto, 2) }} ({{ $venta->metodo_adelanto }})
                                        </span>
                                    @endif
                                    @foreach($venta->pagos as $p)
                                        <span class="badge bg-light text-dark border">
                                            {{ \Carbon\Carbon::parse($p->fecha)->format('d/m/Y') }}: {{ $monedaSimbolo }} {{ number_format($p->monto, 2) }} ({{ $p->metodo_pago }})
                                        </span>
                                    @endforeach
                                </div>
                                @endif
                            </div>
                        </td>
                    </tr>
                    @endif

                    @empty
                    <tr>
                        <td colspan="8" class="text-center py-5 text-muted">
                            <i class="bi bi-graph-up fs-1 d-block mb-2 opacity-25"></i>
                            <p class="fw-bold mb-1">No hay ventas en este período</p>
                            <small>Ajusta los filtros o selecciona otro período.</small>
                        </td>
                    </tr>
                    @endforelse
                </tbody>

                {{-- Pie con totales --}}
                @if($ventas->count() > 0)
                <tfoot>
                    <tr style="background: linear-gradient(135deg, #f8fafc, #e0f2fe); border-top: 2px solid #bae6fd;">
                        <td colspan="4" class="ps-4 py-3">
                            <span class="fw-bold text-dark">Totales del período</span>
                            <small class="text-muted ms-2">{{ $periodoLabel }}</small>
                        </td>
                        <td colspan="2">
                            <span class="badge-efectivo me-2">
                                <i class="bi bi-cash me-1"></i>{{ $monedaSimbolo }} {{ number_format($totales['efectivo'], 2) }}
                            </span>
                            <span class="badge-qr">
                                <i class="bi bi-qr-code me-1"></i>{{ $monedaSimbolo }} {{ number_format($totales['qr'], 2) }}
                            </span>
                            @if(($totales['por_pagar'] ?? 0) > 0)
                            <span class="badge-por-pagar ms-2">
                                <i class="bi bi-clock-history me-1"></i>Debe: {{ $monedaSimbolo }} {{ number_format($totales['por_pagar'], 2) }}
                            </span>
                            @endif
                        </td>
                        <td>
                            <span class="text-muted small">
                                <i class="bi bi-box-seam me-1"></i>
                                {{ number_format($totales['productos'], 0) }} artículos
                            </span>
                        </td>
                        <td class="text-end pe-4">
                            <span class="fw-bold text-dark fs-5">
                                {{ $monedaSimbolo }} {{ number_format($totales['general'], 2) }}
                            </span>
                        </td>
                    </tr>
                </tfoot>
                @endif
            </table>
        </div>
    </div>
</div>

{{-- ===== JAVASCRIPT ===== --}}
<script>
// Toggle expandir/contraer una fila de detalle
function toggleDetalle(id, btn) {
    const fila = document.getElementById('detalle-' + id);
    const icon = btn.querySelector('i');
    if (fila.style.display === 'none') {
        fila.style.display = '';
        icon.className = 'bi bi-chevron-down fs-5';
        btn.classList.add('abierto');
    } else {
        fila.style.display = 'none';
        icon.className = 'bi bi-chevron-right fs-5';
        btn.classList.remove('abierto');
    }
}

// Expandir todas las filas
function expandirTodas() {
    document.querySelectorAll('.fila-detalle').forEach(f => f.style.display = '');
    document.querySelectorAll('.btn-expandir i').forEach(i => i.className = 'bi bi-chevron-down fs-5');
    document.querySelectorAll('.btn-expandir').forEach(b => b.classList.add('abierto'));
}

// Contraer todas
function contraerTodas() {
    document.querySelectorAll('.fila-detalle').forEach(f => f.style.display = 'none');
    document.querySelectorAll('.btn-expandir i').forEach(i => i.className = 'bi bi-chevron-right fs-5');
    document.querySelectorAll('.btn-expandir').forEach(b => b.classList.remove('abierto'));
}

// Control de Selección de Períodos Rápidos y Personalizado
function seleccionarPeriodo(val) {
    const inputHidden = document.getElementById('inputPeriodoHidden');
    if (inputHidden) inputHidden.value = val;
    const rango = document.getElementById('rangoPersonalizado');
    if (rango) rango.style.display = 'none';
    const form = document.getElementById('formFiltros');
    if (form) form.submit();
}

function activarPersonalizado() {
    const inputHidden = document.getElementById('inputPeriodoHidden');
    const rango = document.getElementById('rangoPersonalizado');
    const btnPers = document.getElementById('btnPersonalizado');
    
    // Marcar como activo el botón personalizado y desmarcar los demás
    document.querySelectorAll('.periodo-btn').forEach(b => {
        b.classList.remove('activo');
        if (!b.classList.contains('btn-light')) b.classList.add('btn-light');
    });
    if (btnPers) {
        btnPers.classList.remove('btn-light');
        btnPers.classList.add('activo');
    }
    
    if (inputHidden) inputHidden.value = 'personalizado';
    if (rango) {
        rango.style.display = '';
        const inputDesde = rango.querySelector('input[name="fecha_desde"]');
        if (inputDesde) inputDesde.focus();
    }
}
</script>

@endsection
