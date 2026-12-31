@extends('layouts.app')

@section('title', 'Cotizaciones y Proformas')

@section('content')
<style>
    .cot-panel {
        background: var(--surface-card);
        border: 1px solid var(--border-subtle);
        border-radius: var(--radius-card);
        box-shadow: var(--shadow-card);
    }
    .cot-kpi-value {
        color: var(--text-primary);
        font-size: 1.5rem;
        font-weight: 700;
        font-variant-numeric: tabular-nums;
    }
    .cot-kpi-icon {
        display: grid;
        place-items: center;
        flex: 0 0 2.5rem;
        height: 2.5rem;
        background: var(--color-primary-subtle);
        color: var(--color-primary-hover);
        border-radius: var(--radius-control);
        font-size: 1.125rem;
    }
    .cot-table-scroll {
        border-radius: var(--radius-card);
    }
    .cot-table {
        min-width: 790px;
        --bs-table-bg: var(--surface-card);
        --bs-table-hover-bg: var(--surface-subtle);
        --bs-table-border-color: var(--border-divider);
    }
    .cot-table thead th {
        padding: .875rem .75rem;
        background: var(--surface-subtle);
        color: var(--text-secondary);
        border-bottom-color: var(--border-subtle);
        font-size: 13px;
        font-weight: 700;
        white-space: nowrap;
    }
    .cot-table tbody td {
        padding: .875rem .75rem;
    }
    .cot-table tbody tr:last-child td {
        border-bottom: 0;
    }
    .cot-estado {
        min-width: 7.75rem;
        min-height: 34px;
        border-radius: var(--radius-control);
        font-weight: 600;
        cursor: pointer;
    }
    .wa-preview-box {
        background-color: var(--surface-subtle);
    }
    .cot-actions {
        display: flex;
        align-items: center;
        justify-content: flex-end;
        gap: .375rem;
        white-space: nowrap;
    }
    .cot-actions > .btn,
    .cot-actions .dropdown > .btn {
        display: inline-flex;
        align-items: center;
        min-height: 34px;
    }
    .cot-actions .dropdown > .btn {
        justify-content: center;
        min-width: 36px;
    }
    .cot-actions .dropdown-menu {
        --bs-dropdown-min-width: 11rem;
        --bs-dropdown-border-color: var(--border-subtle);
        --bs-dropdown-border-radius: var(--radius-control);
        box-shadow: var(--shadow-card-hover);
    }
</style>

@php
    $estados = [
        'pendiente' => 'Pendiente',
        'enviada' => 'Enviada',
        'aprobada' => 'Aprobada',
        'rechazada' => 'Rechazada',
        'vencida' => 'Vencida',
    ];
    $indicadores = [
        ['Emitidas en el mes', number_format($totalMes), now()->translatedFormat('F Y'), 'file-earmark-text'],
        ['Pendientes', number_format($pendientesCount), 'Por enviar o confirmar', 'hourglass-split'],
        ['Enviadas / aprobadas', number_format($enviadasAprobadasCount), 'Este mes', 'check2-all'],
        ['Monto cotizado', $monedaSimbolo . ' ' . number_format($montoCotizadoMes, 2), 'Este mes, excluye rechazadas', 'cash-stack'],
    ];
@endphp

<div class="container-fluid px-0 py-0">
    <!-- HEADER -->
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">
        <div class="d-flex align-items-center">
            <div class="bg-primary bg-opacity-10 p-2 p-md-3 rounded-3 me-3 text-primary flex-shrink-0" aria-hidden="true">
                <i class="bi bi-file-earmark-text-fill fs-2"></i>
            </div>
            <div>
                <h3 class="fw-bold text-dark mb-0">Cotizaciones y Proformas</h3>
                @if($modalidadPeruActiva)
                    <p class="small text-secondary mb-0 mt-1">Tipo de cambio de Ragnar <strong>1 S/ = Bs. <span data-tc-venta>{{ number_format($tasaHoy, 2) }}</span></strong></p>
                    <p class="small text-secondary mb-0" data-tc-estado>{{ $tipoCambio->consultado_en?->format('d/m/Y H:i') ?? 'Tasa de referencia' }}</p>
                @endif
            </div>
        </div>
        <div class="d-flex flex-wrap gap-2">
            @if($modalidadPeruActiva)
            <button type="button" class="btn btn-outline-secondary fw-semibold px-3 py-2 d-inline-flex align-items-center gap-2"
                    onclick="abrirModalHistorialTc('comparativa')">
                <i class="bi bi-graph-up-arrow"></i>
                <span>Historial de tipo de cambio</span>
            </button>
            @endif
            <a href="{{ route('cotizaciones.create') }}" class="btn btn-primary fw-semibold px-3 py-2 d-inline-flex align-items-center gap-2">
                <i class="bi bi-plus-lg"></i> <span>Nueva cotización</span>
            </a>
        </div>
    </div>

    @if($modalidadPeruActiva)
        <div id="avisoVariacionTc" data-tc-fragmento data-tasa="{{ $tasaHoy }}" data-compra="{{ $tipoCambio->tasa_compra }}">
            @if(($convieneRecotizarCount ?? 0) > 0)
                <div class="cot-panel px-3 py-2 mb-3 d-flex flex-wrap align-items-center justify-content-between gap-2">
                    <p class="mb-0">
                        <i class="bi bi-arrow-up-right-circle text-warning-emphasis me-1" aria-hidden="true"></i>
                        {{ trans_choice('Conviene revisar :count cotización por la subida del tipo de cambio.|Conviene revisar :count cotizaciones por la subida del tipo de cambio.', $convieneRecotizarCount) }}
                    </p>
                    <button type="button" class="btn btn-sm btn-outline-secondary fw-semibold" onclick="abrirModalHistorialTc('comparativa')">
                        Revisar cotizaciones
                    </button>
                </div>
            @endif
        </div>
    @endif

    <!-- ALERTAS -->
    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show border-0 shadow-sm rounded-3 d-flex flex-wrap align-items-center justify-content-between gap-2" role="alert">
            <div>
                <i class="bi bi-check-circle-fill me-2"></i> <strong>{{ session('success') }}</strong>
            </div>
            <div class="d-flex align-items-center gap-2">
                @if(session('abrir_pdf_id'))
                    <a href="{{ route('cotizaciones.pdf', session('abrir_pdf_id')) }}" target="_blank" class="btn btn-sm btn-outline-secondary fw-semibold">
                        <i class="bi bi-file-earmark-pdf-fill me-1"></i> Abrir PDF Generado
                    </a>
                @endif
                @if(session('abrir_print_id'))
                    <a href="{{ route('cotizaciones.imprimir', session('abrir_print_id')) }}?autoprint=1" target="_blank" class="btn btn-sm btn-outline-secondary fw-semibold">
                        <i class="bi bi-printer-fill me-1"></i> Abrir Vista de Impresión
                    </a>
                @endif
                <button type="button" class="btn-close position-static ms-2" data-bs-dismiss="alert"></button>
            </div>
        </div>
    @endif

    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show border-0 shadow-sm rounded-3" role="alert">
            <i class="bi bi-exclamation-triangle-fill me-2"></i> {{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <div class="row row-cols-1 row-cols-sm-2 row-cols-xl-4 g-3 mb-3">
        @foreach($indicadores as [$label, $valor, $nota, $icono])
            <div class="col">
                <div class="cot-panel h-100 p-3 d-flex align-items-center justify-content-between gap-2">
                    <div>
                        <div class="small fw-semibold text-secondary">{{ $label }}</div>
                        <div class="cot-kpi-value">{{ $valor }}</div>
                        <div class="small text-secondary">{{ $nota }}</div>
                    </div>
                    <div class="cot-kpi-icon" aria-hidden="true"><i class="bi bi-{{ $icono }}"></i></div>
                </div>
            </div>
        @endforeach
    </div>

    <div class="cot-panel p-3 mb-3">
        <form method="GET" action="{{ route('cotizaciones.index') }}" class="row g-3 align-items-end">
            <div class="col-md-6 col-xl">
                <label class="form-label mb-1" for="filtroCotBuscar">Buscar</label>
                <div class="input-group input-group-sm">
                    <span class="input-group-text bg-light"><i class="bi bi-search text-secondary" aria-hidden="true"></i></span>
                    <input type="search" id="filtroCotBuscar" name="buscar" class="form-control" value="{{ request('buscar') }}"
                           placeholder="Número, cliente, tienda, NIT o teléfono">
                </div>
            </div>
            <div class="col-md-3 col-xl-2 col-6">
                <label class="form-label mb-1" for="filtroCotTipo">Tipo</label>
                <select id="filtroCotTipo" name="tipo" class="form-select form-select-sm">
                    <option value="">Todos</option>
                    <option value="cliente" @selected(request('tipo') === 'cliente')>Clientes</option>
                    <option value="tienda_externa" @selected(request('tipo') === 'tienda_externa')>Tiendas externas</option>
                </select>
            </div>
            <div class="col-md-3 col-xl-2 col-6">
                <label class="form-label mb-1" for="filtroCotEstado">Estado</label>
                <select id="filtroCotEstado" name="estado" class="form-select form-select-sm">
                    <option value="">Todos</option>
                    @foreach($estados as $estado => $nombre)
                        <option value="{{ $estado }}" @selected(request('estado') === $estado)>{{ $nombre }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-6 col-md-4 col-xl-auto">
                <label class="form-label mb-1" for="filtroCotDesde">Desde</label>
                <input type="date" id="filtroCotDesde" name="fecha_desde" class="form-control form-control-sm" value="{{ request('fecha_desde') }}">
            </div>
            <div class="col-6 col-md-4 col-xl-auto">
                <label class="form-label mb-1" for="filtroCotHasta">Hasta</label>
                <input type="date" id="filtroCotHasta" name="fecha_hasta" class="form-control form-control-sm" value="{{ request('fecha_hasta') }}">
            </div>
            <div class="col-md-4 col-xl-auto d-flex gap-2">
                <button type="submit" class="btn btn-outline-primary btn-sm fw-semibold">
                    <i class="bi bi-funnel me-1"></i> Filtrar
                </button>
                <a href="{{ route('cotizaciones.index') }}" class="btn btn-outline-secondary btn-sm" aria-label="Limpiar filtros" title="Limpiar filtros">
                    <i class="bi bi-arrow-counterclockwise" aria-hidden="true"></i>
                </a>
            </div>
        </form>
    </div>

    <div class="cot-panel">
        <div class="table-responsive cot-table-scroll" tabindex="0" role="region" aria-label="Listado de cotizaciones">
            <table class="table table-hover cot-table align-middle mb-0">
                <thead>
                    <tr>
                        <th scope="col" class="ps-3">N.º / Fecha</th>
                        <th scope="col">Tipo</th>
                        <th scope="col">Destinatario</th>
                        <th scope="col" class="text-center">Ítems</th>
                        <th scope="col" class="text-end">{{ $modalidadPeruActiva ? 'Total / Tipo de cambio' : 'Total' }}</th>
                        <th scope="col" class="text-center">Estado</th>
                        <th scope="col" class="text-end pe-3">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($cotizaciones as $c)
                        @php
                            $sim = $c->simbolo_moneda ?: ($c->moneda === 'PEN' ? 'S/' : 'Bs.');
                            $equiv = $modalidadPeruActiva && $c->mostrar_equivalente ? $c->convertirAOtraMoneda() : null;
                            $analisisTc = $modalidadPeruActiva ? $c->analizarConvenienciaTcActual($tasaHoy) : null;
                            $vencidaPorFecha = $c->valida_hasta && $c->valida_hasta->lt(today()) && in_array($c->estado, ['pendiente', 'enviada'], true);
                            $esTienda = $c->tipo_cotizacion === 'tienda_externa';
                        @endphp
                        <tr>
                            <td class="ps-3">
                                <div class="fw-semibold text-dark text-nowrap">{{ $c->numero_cotizacion }}</div>
                                <div class="small text-secondary">{{ $c->fecha?->format('d/m/Y H:i') }}</div>
                                @if($c->valida_hasta)
                                    <div class="small {{ $vencidaPorFecha ? 'text-warning-emphasis' : 'text-secondary' }}">
                                        {{ $vencidaPorFecha ? 'Venció el' : 'Válida hasta el' }} {{ $c->valida_hasta->format('d/m/Y') }}
                                    </div>
                                @endif
                                @if($c->cotizacionOrigen)
                                    <div class="small text-secondary">Origen {{ $c->cotizacionOrigen->numero_cotizacion }}</div>
                                @endif
                            </td>
                            <td class="text-secondary">
                                <i class="bi {{ $esTienda ? 'bi-shop' : 'bi-person' }} me-1" aria-hidden="true"></i>
                                {{ $esTienda ? 'Tienda externa' : 'Cliente' }}
                            </td>
                            <td>
                                <div class="fw-semibold text-dark">{{ $c->destinatario_nombre }}</div>
                                @if($c->destinatario_empresa)
                                    <div class="small text-secondary">{{ $c->destinatario_empresa }}</div>
                                @endif
                                @if($c->destinatario_telefono)
                                    <button type="button" class="btn btn-link small fw-semibold p-0 text-decoration-none"
                                            onclick="abrirModalWhatsApp({{ $c->id }})" aria-label="WhatsApp {{ $c->destinatario_telefono }}">
                                        <i class="bi bi-whatsapp me-1" aria-hidden="true"></i>{{ $c->destinatario_telefono }}
                                    </button>
                                @endif
                                @if($c->destinatario_nit)
                                    <div class="small text-secondary">NIT/RUC {{ $c->destinatario_nit }}</div>
                                @endif
                            </td>
                            <td class="text-center">{{ $c->detalles->count() }}</td>
                            <td class="text-end">
                                <div class="fw-bold text-dark text-nowrap">{{ $sim }} {{ number_format($c->total, 2) }}</div>
                                @if($equiv !== null)
                                    <div class="small text-secondary text-nowrap">≈ {{ $c->simboloOtraMoneda() }} {{ number_format($equiv, 2) }}</div>
                                @endif
                                @if($modalidadPeruActiva && $c->tasa_cambio_aplicada)
                                    <div class="small text-secondary text-nowrap">TC aplicado {{ number_format($c->tasa_cambio_aplicada, 2) }}</div>
                                    @if($analisisTc['disponible'])
                                        <div id="analisisTcCotizacion{{ $c->id }}" data-tc-fragmento>
                                            <div class="small {{ $analisisTc['estado'] === 'recotizar' ? 'text-warning-emphasis' : 'text-secondary' }}" title="{{ $analisisTc['resumen'] }}">
                                                @if($analisisTc['estado'] === 'recotizar')
                                                    Subió +{{ number_format($analisisTc['delta_bs'], 2) }} · Revisar
                                                @else
                                                    {{ $analisisTc['etiqueta'] }}
                                                @endif
                                            </div>
                                        </div>
                                    @endif
                                @endif
                            </td>
                            <td class="text-center">
                                <select class="form-select form-select-sm cot-estado d-inline-block w-auto"
                                        aria-label="Estado de {{ $c->numero_cotizacion }}"
                                        onchange="cambiarEstadoCotizacion({{ $c->id }}, this)" data-prev="{{ $c->estado }}">
                                    @foreach($estados as $estado => $nombre)
                                        <option value="{{ $estado }}" @selected($c->estado === $estado)>{{ $nombre }}</option>
                                    @endforeach
                                </select>
                            </td>
                            <td class="pe-3">
                                <div class="cot-actions">
                                    <button type="button" class="btn btn-outline-primary btn-sm" onclick="verDetalleCotizacion({{ $c->id }})" title="Ver detalle">
                                        <i class="bi bi-eye me-1" aria-hidden="true"></i>Ver
                                    </button>
                                    <a href="{{ route('cotizaciones.edit', $c->id) }}" class="btn btn-outline-secondary btn-sm" title="Editar cotización">
                                        <i class="bi bi-pencil me-1" aria-hidden="true"></i>Editar
                                    </a>
                                    <div class="dropdown">
                                        <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-toggle="dropdown"
                                                data-bs-config='{"popperConfig":{"strategy":"fixed"}}' aria-expanded="false"
                                                aria-label="Más acciones de {{ $c->numero_cotizacion }}" title="Más acciones">
                                            <i class="bi bi-three-dots" aria-hidden="true"></i>
                                        </button>
                                        <ul class="dropdown-menu dropdown-menu-end">
                                            <li><button type="button" class="dropdown-item" onclick="abrirModalWhatsApp({{ $c->id }})">
                                                <i class="bi bi-whatsapp me-2" aria-hidden="true"></i>WhatsApp
                                            </button></li>
                                            <li><a href="{{ route('cotizaciones.pdf', $c->id) }}" target="_blank" class="dropdown-item">
                                                <i class="bi bi-file-earmark-pdf me-2" aria-hidden="true"></i>Descargar PDF
                                            </a></li>
                                            <li><a href="{{ route('cotizaciones.imprimir', $c->id) }}?autoprint=1" target="_blank" class="dropdown-item">
                                                <i class="bi bi-printer me-2" aria-hidden="true"></i>Imprimir
                                            </a></li>
                                            <li><a href="{{ route('cotizaciones.recotizar', $c->id) }}" class="dropdown-item">
                                                <i class="bi bi-arrow-repeat me-2" aria-hidden="true"></i>Recotizar
                                            </a></li>
                                            <li><hr class="dropdown-divider"></li>
                                            <li><button type="button" class="dropdown-item text-danger-emphasis"
                                                        onclick="confirmarEliminarCotizacion({{ $c->id }}, @js($c->numero_cotizacion))">
                                                <i class="bi bi-trash3 me-2" aria-hidden="true"></i>Eliminar
                                            </button></li>
                                        </ul>
                                    </div>
                                </div>
                                <form id="formEliminarCot_{{ $c->id }}" method="POST" action="{{ route('cotizaciones.destroy', $c->id) }}" class="d-none">
                                    @csrf
                                    @method('DELETE')
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center py-5 text-secondary">
                                <i class="bi bi-file-earmark-text fs-3" aria-hidden="true"></i>
                                <p class="fw-semibold mt-2 mb-0">
                                    {{ request()->anyFilled(['buscar', 'tipo', 'estado', 'fecha_desde', 'fecha_hasta'])
                                        ? 'No hay cotizaciones que coincidan con los filtros.'
                                        : 'Aún no hay cotizaciones registradas.' }}
                                </p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($cotizaciones->hasPages())
            <div class="border-top py-3 px-3">
                {{ $cotizaciones->links() }}
            </div>
        @endif
    </div>
</div>

<!-- MODAL: VER DETALLE DE COTIZACIÓN -->
<div class="modal fade" id="modalDetalleCotizacion" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <div>
                    <h5 class="modal-title mb-0" id="detModalTitulo">Cotización</h5>
                    <small id="detModalSubtitulo"></small>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body" id="detModalBody">
                <div class="text-center py-4">
                    <div class="spinner-border text-primary" role="status"></div>
                </div>
            </div>
            <div class="modal-footer d-flex flex-wrap justify-content-between gap-2">
                <div class="d-flex flex-wrap gap-2">
                    <button type="button" class="btn btn-modal-cancel btn-sm" data-bs-dismiss="modal">Cerrar</button>
                    <a href="#" id="detBtnEditar" class="btn btn-outline-secondary btn-sm fw-bold">
                        <i class="bi bi-pencil-fill me-1"></i> Editar
                    </a>
                    <a href="#" id="detBtnRecotizar" class="btn btn-outline-secondary btn-sm fw-semibold">
                        <i class="bi bi-arrow-repeat me-1"></i> Recotizar con TC Hoy
                    </a>
                </div>
                <div class="d-flex flex-wrap gap-2">
                    <button type="button" id="detBtnWa" class="btn btn-outline-secondary btn-sm fw-semibold">
                        <i class="bi bi-whatsapp me-1"></i> WhatsApp
                    </button>
                    <a href="#" target="_blank" id="detBtnImprimir" class="btn btn-outline-secondary btn-sm fw-semibold">
                        <i class="bi bi-printer-fill me-1"></i> Imprimir
                    </a>
                    <a href="#" target="_blank" id="detBtnPdf" class="btn btn-primary btn-sm fw-bold">
                        <i class="bi bi-file-earmark-pdf-fill me-1"></i> Descargar PDF
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

@if($modalidadPeruActiva)
<!-- MODAL: HISTORIAL DE TIPO DE CAMBIO DIARIO Y COMPARATIVA PERÚ ↔ BOLIVIA -->
<div class="modal fade" id="modalHistorialTc" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <div>
                    <h5 class="modal-title mb-0">
                        <i class="bi bi-graph-up-arrow me-2"></i>Historial de tipo de cambio
                    </h5>
                    <small id="tasaCabeceraComparativa" data-tc-fragmento>
                        Tasa usada en esta comparativa <strong>1 S/ = Bs. {{ number_format($tasaHoy, 2) }}</strong>
                    </small>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                <ul class="nav nav-pills mb-3 gap-2" id="tabsHistorialTc" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link active fw-bold btn-sm" id="tab-comp-tc-btn" data-bs-toggle="pill" data-bs-target="#paneComparativaTc" type="button" role="tab">
                            <i class="bi bi-calculator me-1"></i> Comparativa de cotizaciones
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link fw-bold btn-sm" id="tab-diario-tc-btn" data-bs-toggle="pill" data-bs-target="#paneDiarioTc" type="button" role="tab">
                            <i class="bi bi-calendar3 me-1"></i> Registro diario de tasas
                        </button>
                    </li>
                </ul>

                <div class="tab-content">
                    <!-- TAB 1: COMPARATIVA POR COTIZACIONES Y PRODUCTOS -->
                    <div class="tab-pane fade show active" id="paneComparativaTc" role="tabpanel">
                        <div class="card border-0 shadow-sm rounded-3 mb-3">
                            <div class="card-body p-2.5 d-flex flex-wrap gap-2 align-items-center justify-content-between">
                                <div class="input-group input-group-sm" style="max-width: 390px;">
                                    <span class="input-group-text bg-white"><i class="bi bi-search text-muted"></i></span>
                                    <input type="search" id="filtroComparativaTcInput" class="form-control" aria-label="Buscar cotizaciones en la comparativa" placeholder="Producto, cliente o número de cotización">
                                </div>
                                <div class="btn-group btn-group-sm" role="group" aria-label="Filtrar por variación de tasa">
                                    <button type="button" class="btn btn-outline-primary filtro-estado-tc-btn active" aria-pressed="true" onclick="filtrarTablaComparativaTc('todos', this)">Todas</button>
                                    <button type="button" class="btn btn-outline-primary filtro-estado-tc-btn" aria-pressed="false" onclick="filtrarTablaComparativaTc('recotizar', this)">Por revisar</button>
                                    <button type="button" class="btn btn-outline-primary filtro-estado-tc-btn" aria-pressed="false" onclick="filtrarTablaComparativaTc('favorable', this)">Tasa favorable</button>
                                </div>
                            </div>
                        </div>

                        <div class="card border-0 shadow-sm rounded-3 overflow-hidden">
                            <div class="table-responsive" style="max-height: 430px;">
                                <table class="table table-hover align-middle mb-0 small">
                                    <thead class="table-light sticky-top text-uppercase" style="font-size: 12.5px;">
                                        <tr>
                                            <th class="ps-3">Cotización / Fecha</th>
                                            <th>Cliente y Productos Cotizados</th>
                                            <th class="text-center">TC de ese Día</th>
                                            <th class="text-center" id="tasaComparativaTc" data-tc-fragmento>TC Hoy ({{ number_format($tasaHoy, 2) }})</th>
                                            <th>Respaldo / ¿Conviene mantener?</th>
                                            <th class="text-end pe-3">Acción</th>
                                        </tr>
                                    </thead>
                                    <tbody id="tbodyComparativaTc" data-tc-fragmento>
                                        @forelse(($cotizacionesComparativa ?? []) as $row)
                                            @php
                                                $cot = $row['cotizacion'];
                                                $an = $row['analisis'];
                                                $primerosProds = $cot->detalles->take(2)->pluck('nombre_producto')->implode(', ');
                                                $extraProds = max(0, $cot->detalles->count() - 2);
                                                $textoSearch = strtolower($cot->numero_cotizacion . ' ' . $cot->destinatario_nombre . ' ' . ($cot->destinatario_empresa ?? '') . ' ' . $row['productos']);
                                            @endphp
                                            <tr class="fila-comparativa-tc" data-estado-tc="{{ $an['estado'] }}" data-texto="{{ $textoSearch }}">
                                                <td class="ps-3">
                                                    <div class="fw-bold text-primary">{{ $cot->numero_cotizacion }}</div>
                                                    <div class="text-muted" style="font-size: 12.5px;">{{ $cot->fecha ? $cot->fecha->format('d/m/Y H:i') : '' }}</div>
                                                    <div class="fw-bold text-dark">{{ $cot->simbolo_moneda }} {{ number_format($cot->total, 2) }}</div>
                                                </td>
                                                <td>
                                                    <div class="fw-bold text-dark">{{ $cot->destinatario_nombre }}</div>
                                                    <div class="text-secondary" style="font-size: 12.5px;">
                                                        <i class="bi bi-box-seam me-1 text-primary"></i>{{ $primerosProds }}@if($extraProds > 0) <span class="badge bg-light text-dark border">+{{ $extraProds }} más</span>@endif
                                                    </div>
                                                </td>
                                                <td class="text-center">
                                                    <span class="badge bg-light text-dark border px-2 py-1 fw-bold">
                                                        1 S/ = Bs. {{ number_format($an['tasa_cotizada'] ?? 0, 2) }}
                                                    </span>
                                                    @if($an['equiv_al_cotizar'] !== null)
                                                        <div class="text-muted mt-0.5" style="font-size: 12.5px;">
                                                            Equiv: {{ $an['simbolo_equiv'] ?? 'S/' }} {{ number_format($an['equiv_al_cotizar'], 2) }}
                                                        </div>
                                                    @endif
                                                </td>
                                                <td class="text-center">
                                                    @if($an['disponible'])
                                                        @php $signo = $an['delta_bs'] > 0 ? '+' : ''; @endphp
                                                        <span class="fw-semibold {{ $an['delta_bs'] > 0.005 ? 'text-warning-emphasis' : 'text-secondary' }}">
                                                            {{ $signo }}{{ number_format($an['delta_bs'], 2) }} Bs. ({{ $signo }}{{ number_format($an['delta_pct'], 1) }}%)
                                                        </span>
                                                        @if($an['equiv_hoy'] !== null)
                                                            <div class="text-muted mt-0.5" style="font-size: 12.5px;">
                                                                Hoy: {{ $an['simbolo_equiv'] ?? 'S/' }} {{ number_format($an['equiv_hoy'], 2) }}
                                                            </div>
                                                        @endif
                                                    @else
                                                        <span class="text-muted">—</span>
                                                    @endif
                                                </td>
                                                <td style="max-width: 280px;">
                                                    <div class="fw-semibold {{ $an['estado'] === 'recotizar' ? 'text-warning-emphasis' : 'text-dark' }}">
                                                        {{ $an['etiqueta'] }}
                                                    </div>
                                                    <div class="text-muted" style="font-size: 12.5px; line-height: 1.35;">
                                                        {{ $an['resumen'] }}
                                                    </div>
                                                </td>
                                                <td class="text-end pe-3 text-nowrap">
                                                    <a href="{{ route('cotizaciones.recotizar', $cot->id) }}" class="btn btn-sm btn-outline-secondary fw-semibold">
                                                        <i class="bi bi-arrow-repeat me-1"></i> Recotizar
                                                    </a>
                                                </td>
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="6" class="text-center py-4 text-muted">Aún no hay cotizaciones registradas para comparar.</td>
                                            </tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>

                    <!-- TAB 2: REGISTRO DIARIO DEL TIPO DE CAMBIO -->
                    <div class="tab-pane fade" id="paneDiarioTc" role="tabpanel">
                        <div class="card border-0 shadow-sm rounded-3 overflow-hidden">
                            <div class="table-responsive" style="max-height: 450px;">
                                <table class="table table-hover align-middle mb-0 small">
                                    <thead class="table-light sticky-top text-uppercase" style="font-size: 12.5px;">
                                        <tr>
                                            <th class="ps-3">Fecha y Hora de Consulta</th>
                                            <th class="text-center">Tasa Venta (1 S/ = Bs.)</th>
                                            <th class="text-center">Tasa Compra (Bs.)</th>
                                            <th class="text-center">Variación vs Registro Anterior</th>
                                            <th>Fuente</th>
                                            <th class="text-center pe-3">Cotizaciones ese Día</th>
                                        </tr>
                                    </thead>
                                    <tbody id="tbodyHistorialTc" data-tc-fragmento>
                                        @forelse(($historialTcDiario ?? []) as $idx => $hRow)
                                            <tr>
                                                <td class="ps-3 fw-semibold text-dark">
                                                    {{ $hRow['fecha'] }}
                                                    @if($idx === 0)
                                                        <span class="small text-secondary ms-1">Vigente</span>
                                                    @endif
                                                </td>
                                                <td class="text-center fw-extrabold text-primary fs-6">
                                                    Bs. {{ number_format($hRow['tasa_venta'], 2) }}
                                                </td>
                                                <td class="text-center text-secondary fw-semibold">
                                                    {{ $hRow['tasa_compra'] > 0 ? ('Bs. ' . number_format($hRow['tasa_compra'], 2)) : '—' }}
                                                </td>
                                                <td class="text-center">
                                                    @if($hRow['delta'] > 0.0001)
                                                        <span class="text-secondary">
                                                            <i class="bi bi-arrow-up-short"></i> +Bs. {{ number_format($hRow['delta'], 2) }} (Subió)
                                                        </span>
                                                    @elseif($hRow['delta'] < -0.0001)
                                                        <span class="text-secondary">
                                                            <i class="bi bi-arrow-down-short"></i> -Bs. {{ number_format(abs($hRow['delta']), 2) }} (Bajó)
                                                        </span>
                                                    @else
                                                        <span class="text-secondary">Estable</span>
                                                    @endif
                                                </td>
                                                <td class="text-muted">{{ $hRow['fuente'] }}</td>
                                                <td class="text-center pe-3">{{ $hRow['cots_del_dia'] }}</td>
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="6" class="text-center py-4 text-muted">Sin historial registrado aún.</td>
                                            </tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-modal-cancel" data-bs-dismiss="modal">Cerrar</button>
            </div>
        </div>
    </div>
</div>
@endif

<!-- MODAL: ENVIAR COTIZACIÓN POR WHATSAPP -->
<div class="modal fade" id="modalWhatsAppCotizacion" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <div>
                    <h5 class="modal-title mb-0">
                        <i class="bi bi-whatsapp me-2"></i>Enviar Cotización por WhatsApp
                    </h5>
                    <small id="waSubtituloModal"></small>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" id="waCotId">
                <input type="hidden" id="waCotEstadoActual">

                <div class="mb-3">
                    <label class="form-label mb-1" for="waTelefonoInput">Número de WhatsApp (con código de país)</label>
                    <div class="input-group">
                        <span class="input-group-text bg-light">+</span>
                        <input type="tel" id="waTelefonoInput" class="form-control" placeholder="Ej. 51987654321 o 59178003571">
                        <button type="button" class="btn btn-outline-secondary btn-sm fw-semibold" onclick="aplicarPrefijoWa('51')" title="Agregar código de Perú +51">🇵🇪 +51</button>
                        <button type="button" class="btn btn-outline-secondary btn-sm fw-semibold" onclick="aplicarPrefijoWa('591')" title="Agregar código de Bolivia +591">🇧🇴 +591</button>
                    </div>
                    <div class="form-text small">
                        Si el número no tiene código de país, haz clic en <strong>🇵🇪 +51</strong> o <strong>🇧🇴 +591</strong>.
                    </div>
                </div>

                <div class="mb-2">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <label class="form-label mb-0" for="waMensajeTextarea">Mensaje de cotización</label>
                        <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none fw-semibold" onclick="copiarMensajeWa()">
                            <i class="bi bi-clipboard me-1"></i>Copiar texto
                        </button>
                    </div>
                    <textarea id="waMensajeTextarea" rows="8" class="form-control wa-preview-box p-2"></textarea>
                </div>

                <div class="alert alert-light border small text-muted py-2 mb-0">
                    <i class="bi bi-paperclip me-1"></i>
                    ¿Deseas adjuntar también el archivo PDF? Descárgalo con el botón inferior y arrástralo al chat de WhatsApp.
                </div>
            </div>
            <div class="modal-footer d-flex flex-wrap justify-content-between gap-2">
                <a href="#" target="_blank" id="waBtnDescargarPdf" class="btn btn-outline-secondary btn-sm fw-bold">
                    <i class="bi bi-file-earmark-pdf-fill me-1"></i> Descargar PDF
                </a>
                <div class="d-flex gap-2">
                    <button type="button" class="btn btn-modal-cancel" data-bs-dismiss="modal">Cerrar</button>
                    <button type="button" class="btn btn-primary fw-bold px-3" id="waBtnAbrir" onclick="lanzarWhatsApp()" disabled>
                        <i class="bi bi-whatsapp me-1"></i> Abrir WhatsApp
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- MODAL: COTIZACIÓN GUARDADA CON ÉXITO -->
<div class="modal fade" id="modalExitoCotizacion" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <div class="d-flex align-items-center gap-2">
                    <h5 class="modal-title mb-0"><i class="bi bi-check-circle me-2"></i>Cotización guardada</h5>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body text-center">
                <div class="p-3 bg-light border rounded-3 mb-4 text-start">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <span class="small text-muted fw-bold">NÚMERO:</span>
                        <span class="fw-extrabold text-primary fs-5" id="exitoNumeroCot">—</span>
                    </div>
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <span class="small text-muted fw-bold">DESTINATARIO:</span>
                        <span class="fw-bold text-dark" id="exitoDestinatarioCot">—</span>
                    </div>
                    <div class="d-flex justify-content-between align-items-center">
                        <span class="small text-muted fw-bold">TOTAL COTIZADO:</span>
                        <span class="fw-bold text-dark fs-5" id="exitoTotalCot">—</span>
                    </div>
                </div>

                <div class="d-grid gap-2">
                    <button type="button" id="exitoBtnWa" class="btn btn-outline-secondary fw-semibold d-flex align-items-center justify-content-center gap-2">
                        <i class="bi bi-whatsapp fs-5"></i> Enviar por WhatsApp al Cliente
                    </button>
                    <a href="#" target="_blank" id="exitoBtnPdf" class="btn btn-primary fw-semibold d-flex align-items-center justify-content-center gap-2">
                        <i class="bi bi-file-earmark-pdf-fill fs-5"></i> Descargar PDF
                    </a>
                    <a href="#" target="_blank" id="exitoBtnImprimir" class="btn btn-outline-secondary fw-semibold d-flex align-items-center justify-content-center gap-2">
                        <i class="bi bi-printer-fill fs-5"></i> Imprimir Cotización
                    </a>
                </div>
            </div>
            <div class="modal-footer d-flex justify-content-between">
                <a href="{{ route('cotizaciones.create') }}" class="btn btn-outline-primary btn-sm fw-bold">
                    <i class="bi bi-plus-circle me-1"></i> Nueva Cotización
                </a>
                <button type="button" class="btn btn-modal-cancel" data-bs-dismiss="modal">
                    Ver Listado de Cotizaciones
                </button>
            </div>
        </div>
    </div>
</div>

<script>
    const CSRF_TOKEN = @js(csrf_token());
    const COTIZACION_DETALLE_URL = @js(route('cotizaciones.show', '__ID__'));
    const COTIZACION_ESTADO_URL = @js(route('cotizaciones.estado', '__ID__'));
    const MODALIDAD_PERU_ACTIVA = {{ $modalidadPeruActiva ? 'true' : 'false' }};

    function escHtml(str) {
        if (str === null || str === undefined) return '';
        return String(str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    function abrirModalExito(id) {
        const modalEl = document.getElementById('modalExitoCotizacion');
        const modal = bootstrap.Modal.getOrCreateInstance(modalEl);

        fetch(COTIZACION_DETALLE_URL.replace('__ID__', id), {
            headers: { 'Accept': 'application/json' }
        })
        .then(r => r.json())
        .then(d => {
            if (!d.success) return;
            const sim = d.simbolo_moneda || 'Bs.';
            document.getElementById('exitoNumeroCot').textContent = d.numero_cotizacion;
            document.getElementById('exitoDestinatarioCot').textContent = d.destinatario_nombre + (d.destinatario_empresa ? ` (${d.destinatario_empresa})` : '');
            document.getElementById('exitoTotalCot').textContent = `${sim} ${Number(d.total).toFixed(2)}`;

            document.getElementById('exitoBtnPdf').href = d.pdf_url;
            document.getElementById('exitoBtnImprimir').href = `${d.imprimir_url}?autoprint=1`;
            document.getElementById('exitoBtnWa').onclick = function () {
                modal.hide();
                abrirModalWhatsApp(d.id);
            };

            modal.show();
        })
        .catch(() => {
            verDetalleCotizacion(id);
        });
    }

    function verDetalleCotizacion(id) {
        const modal = new bootstrap.Modal(document.getElementById('modalDetalleCotizacion'));
        document.getElementById('detModalTitulo').textContent = 'Cargando cotización...';
        document.getElementById('detModalSubtitulo').textContent = '';
        document.getElementById('detModalBody').innerHTML = `
            <div class="text-center py-4"><div class="spinner-border text-primary" role="status"></div></div>`;
        modal.show();

        fetch(COTIZACION_DETALLE_URL.replace('__ID__', id), {
            headers: { 'Accept': 'application/json' }
        })
        .then(r => r.json())
        .then(d => {
            if (!d.success) throw new Error('Error al cargar');

            const sim = d.simbolo_moneda || 'Bs.';
            document.getElementById('detModalTitulo').textContent = `Cotización ${d.numero_cotizacion}`;
            document.getElementById('detModalSubtitulo').textContent = `Fecha: ${d.fecha} • Válida hasta: ${d.valida_hasta} • ${d.tipo_label}`;

            document.getElementById('detBtnEditar').href = d.editar_url;
            document.getElementById('detBtnRecotizar').href = d.recotizar_url;
            document.getElementById('detBtnPdf').href = d.pdf_url;
            document.getElementById('detBtnImprimir').href = `${d.imprimir_url}?autoprint=1`;
            document.getElementById('detBtnWa').onclick = function () {
                const inst = bootstrap.Modal.getInstance(document.getElementById('modalDetalleCotizacion'));
                if (inst) inst.hide();
                abrirModalWhatsApp(d.id);
            };

            let rows = '';
            (d.detalles || []).forEach((it, idx) => {
                rows += `
                    <tr>
                        <td class="text-center text-muted">${idx + 1}</td>
                        <td>
                            <div class="fw-semibold text-dark">${escHtml(it.nombre)}</div>
                            <div class="small text-muted">
                                ${it.codigo && it.codigo !== '—' ? `Cód: ${escHtml(it.codigo)}` : ''}
                                ${it.es_externo ? '<span class="badge bg-light text-secondary border ms-1">Externo</span>' : ''}
                            </div>
                        </td>
                        <td class="text-center">${escHtml(it.unidad)}</td>
                        <td class="text-center fw-bold">${Number(it.cantidad).toFixed(Number.isInteger(Number(it.cantidad)) ? 0 : 2)}</td>
                        <td class="text-end">${sim} ${Number(it.precio_unitario).toFixed(2)}</td>
                        <td class="text-end fw-bold">${sim} ${Number(it.subtotal).toFixed(2)}</td>
                    </tr>`;
            });

            let equivHtml = '';
            if (MODALIDAD_PERU_ACTIVA && d.mostrar_equivalente && d.equivalente_monto !== null) {
                equivHtml = `
                    <div class="bg-light border rounded-3 py-2 px-3 mt-2 small d-flex flex-wrap justify-content-between align-items-center gap-1">
                        <span>Equivalente ref. (1 S/ = Bs. ${Number(d.tasa_cambio_aplicada).toFixed(2)}):</span>
                        <strong class="fs-6">${escHtml(d.equivalente_simbolo)} ${Number(d.equivalente_monto).toFixed(2)}</strong>
                    </div>`;
            }

            let tcAnalisisHtml = '';
            const an = d.analisis_tc || {};
            if (MODALIDAD_PERU_ACTIVA && an.disponible) {
                const claseTc = an.estado === 'recotizar' ? 'text-warning-emphasis' : 'text-secondary';
                tcAnalisisHtml = `
                    <div class="bg-light border rounded-3 py-2 px-3 mt-3 mb-2 small">
                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-1">
                            <strong><i class="bi bi-currency-exchange me-1"></i>TC del ${escHtml(d.tc_fecha_referencia || d.fecha)} · Bs. ${Number(an.tasa_cotizada).toFixed(2)} por sol</strong>
                            <span class="fw-semibold ${claseTc}">${escHtml(an.etiqueta)}</span>
                        </div>
                        <div class="text-secondary">Tasa de hoy: Bs. ${Number(an.tasa_hoy).toFixed(2)} por sol</div>
                        <div>${escHtml(an.resumen)}</div>
                    </div>`;
            }

            let histRows = '';
            if (MODALIDAD_PERU_ACTIVA) {
                (d.historial_tc || []).forEach(h => {
                    histRows += `
                        <tr>
                            <td>${escHtml(h.fecha)}</td>
                            <td class="fw-bold">Bs. ${Number(h.tasa_venta).toFixed(2)}</td>
                            <td>${h.tasa_compra ? ('Bs. ' + Number(h.tasa_compra).toFixed(2)) : '—'}</td>
                            <td>${escHtml(h.motivo)} <small class="text-muted">(${escHtml(h.fuente)})</small></td>
                            <td class="text-end fw-semibold">${escHtml(h.moneda === 'PEN' ? 'S/' : 'Bs.')} ${Number(h.total_cotizado).toFixed(2)}</td>
                        </tr>`;
                });
            }
            const histHtml = histRows ? `
                <div class="mt-3">
                    <div class="small fw-bold text-uppercase text-muted mb-1" style="font-size:12.5px;">
                        <i class="bi bi-clock-history me-1"></i>Historial de Tipo de Cambio Guardado en esta Cotización
                    </div>
                    <div class="table-responsive">
                        <table class="table table-sm table-bordered mb-0" style="font-size:14px;">
                            <thead class="table-light">
                                <tr>
                                    <th>Fecha y Hora</th>
                                    <th>TC Venta</th>
                                    <th>TC Compra</th>
                                    <th>Motivo / Fuente</th>
                                    <th class="text-end">Total Registrado</th>
                                </tr>
                            </thead>
                            <tbody>${histRows}</tbody>
                        </table>
                    </div>
                </div>` : '';

            document.getElementById('detModalBody').innerHTML = `
                <div class="row g-2 bg-light border rounded-3 p-3 mb-3">
                    <div class="col-md-6">
                        <div class="small text-muted fw-bold text-uppercase" style="font-size:12.5px;">Destinatario (${escHtml(d.tipo_label)})</div>
                        <div class="fw-bold text-dark">${escHtml(d.destinatario_nombre)}</div>
                        ${d.destinatario_empresa ? `<div class="small text-secondary fw-semibold">${escHtml(d.destinatario_empresa)}</div>` : ''}
                    </div>
                    <div class="col-md-6">
                        <div class="small text-muted fw-bold text-uppercase" style="font-size:12.5px;">Contacto / Fiscal</div>
                        <div class="small"><strong>Tel / WA:</strong> ${escHtml(d.destinatario_telefono || '—')}</div>
                        <div class="small"><strong>NIT / RUC:</strong> ${escHtml(d.destinatario_nit || '—')} • <strong>Dir:</strong> ${escHtml(d.destinatario_direccion || '—')}</div>
                    </div>
                </div>

                <div class="table-responsive mb-3">
                    <table class="table table-sm table-bordered align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th class="text-center">#</th>
                                <th>Producto / Descripción</th>
                                <th class="text-center">Unidad</th>
                                <th class="text-center">Cant.</th>
                                <th class="text-end">P. Unit</th>
                                <th class="text-end">Subtotal</th>
                            </tr>
                        </thead>
                        <tbody>${rows}</tbody>
                    </table>
                </div>

                <div class="row g-3 align-items-start">
                    <div class="col-md-7">
                        ${d.condiciones ? `<div class="p-2 bg-light border rounded mb-2 small"><strong>Condiciones:</strong><br>${escHtml(d.condiciones)}</div>` : ''}
                        ${d.observaciones ? `<div class="p-2 bg-light border rounded small"><strong>Observaciones:</strong><br>${escHtml(d.observaciones)}</div>` : ''}
                    </div>
                    <div class="col-md-5">
                        <div class="border rounded-3 p-3 bg-light">
                            <div class="d-flex justify-content-between small mb-1">
                                <span class="text-muted">Subtotal:</span>
                                <strong>${sim} ${Number(d.subtotal).toFixed(2)}</strong>
                            </div>
                            ${Number(d.descuento) > 0 ? `
                                <div class="d-flex justify-content-between small text-secondary mb-1">
                                    <span>Descuento:</span>
                                    <strong>- ${sim} ${Number(d.descuento).toFixed(2)}</strong>
                                </div>` : ''}
                            <hr class="my-2">
                            <div class="d-flex justify-content-between align-items-center">
                                <span class="fw-bold text-primary">TOTAL:</span>
                                <span class="fw-extrabold fs-5 text-primary">${sim} ${Number(d.total).toFixed(2)}</span>
                            </div>
                        </div>
                        ${equivHtml}
                    </div>
                </div>
                ${tcAnalisisHtml}
                ${histHtml}`;
        })
        .catch(() => {
            document.getElementById('detModalBody').innerHTML = `
                <div class="alert alert-danger mb-0">No se pudo cargar el detalle de la cotización.</div>`;
        });
    }

    function abrirModalWhatsApp(id) {
        const modalEl = document.getElementById('modalWhatsAppCotizacion');
        const modal = bootstrap.Modal.getOrCreateInstance(modalEl);
        const botonAbrir = document.getElementById('waBtnAbrir');

        botonAbrir.disabled = true;
        document.getElementById('waCotId').value = '';
        document.getElementById('waBtnDescargarPdf').removeAttribute('href');
        document.getElementById('waSubtituloModal').textContent = 'Cargando datos...';
        document.getElementById('waTelefonoInput').value = '';
        document.getElementById('waMensajeTextarea').value = 'Generando mensaje de cotización...';
        modal.show();

        fetch(COTIZACION_DETALLE_URL.replace('__ID__', id), {
            headers: { 'Accept': 'application/json' }
        })
        .then(r => r.json())
        .then(d => {
            if (!d.success) throw new Error('Error al cargar');
            document.getElementById('waCotId').value = d.id;
            document.getElementById('waCotEstadoActual').value = d.estado;
            document.getElementById('waSubtituloModal').textContent = `${d.numero_cotizacion} — ${d.destinatario_nombre}`;
            document.getElementById('waTelefonoInput').value = d.telefono_wa || '';
            document.getElementById('waMensajeTextarea').value = d.mensaje_wa || '';
            document.getElementById('waBtnDescargarPdf').href = d.pdf_url;
            botonAbrir.disabled = false;
        })
        .catch(() => {
            document.getElementById('waSubtituloModal').textContent = 'No se pudo cargar la cotización.';
            document.getElementById('waMensajeTextarea').value = '';
            if (typeof window.mostrarAlertaFlotante === 'function') {
                window.mostrarAlertaFlotante('No se pudo cargar la cotización para WhatsApp.', 'danger', 4500);
            } else {
                alert('No se pudo cargar la cotización para WhatsApp.');
            }
        });
    }

    function aplicarPrefijoWa(codigo) {
        const input = document.getElementById('waTelefonoInput');
        let num = (input.value || '').replace(/[^0-9]/g, '');
        if (!num) {
            input.value = codigo;
            input.focus();
            return;
        }
        if (num.startsWith('51') || num.startsWith('591')) {
            num = num.replace(/^(51|591)/, '');
        }
        input.value = codigo + num;
    }

    function copiarMensajeWa() {
        const txt = document.getElementById('waMensajeTextarea').value;
        navigator.clipboard.writeText(txt).then(() => {
            if (typeof window.mostrarAlertaFlotante === 'function') {
                window.mostrarAlertaFlotante('Mensaje copiado al portapapeles', 'success', 2500);
            }
        });
    }

    async function lanzarWhatsApp() {
        const id = document.getElementById('waCotId').value;
        if (!id) return;

        const estadoActual = document.getElementById('waCotEstadoActual').value;
        const inputTelefono = document.getElementById('waTelefonoInput');
        const telefono = inputTelefono.value.replace(/[^0-9]/g, '');
        const mensaje = document.getElementById('waMensajeTextarea').value;

        if (telefono.length < 8) {
            notificarEstadoCotizacion('Ingresa un número de WhatsApp válido con su código de país.', 'warning');
            inputTelefono.focus();
            return;
        }

        window.open(`https://wa.me/${telefono}?text=${encodeURIComponent(mensaje)}`, '_blank', 'noopener');

        if (estadoActual === 'pendiente') {
            const boton = document.getElementById('waBtnAbrir');
            boton.disabled = true;
            try {
                const datos = await guardarEstadoCotizacion(id, 'enviada');
                document.getElementById('waCotEstadoActual').value = datos.estado;
                notificarEstadoCotizacion('Cotización marcada como enviada.', 'success');
                const modal = document.getElementById('modalWhatsAppCotizacion');
                if (modal.classList.contains('show')) {
                    modal.addEventListener('hidden.bs.modal', () => window.location.reload(), { once: true });
                } else {
                    window.location.reload();
                }
            } catch (error) {
                notificarEstadoCotizacion(error.message, 'danger');
            } finally {
                boton.disabled = false;
            }
        }
    }

    async function guardarEstadoCotizacion(id, estado) {
        let respuesta;
        try {
            respuesta = await fetch(COTIZACION_ESTADO_URL.replace('__ID__', id), {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': CSRF_TOKEN
                },
                body: JSON.stringify({ estado })
            });
        } catch {
            throw new Error('No se pudo conectar con el servidor. Revisa tu conexión y vuelve a intentar.');
        }

        const datos = await respuesta.json().catch(() => null);
        if (respuesta.status === 401 || respuesta.status === 419 || (respuesta.redirected && !datos?.success)) {
            throw new Error('Tu sesión ya no es válida. Recarga la página y vuelve a ingresar si el sistema lo solicita.');
        }

        if (respuesta.status === 403) {
            throw new Error(datos?.error || 'No tienes permiso para cambiar el estado de esta cotización.');
        }
        if (respuesta.status === 404) {
            throw new Error('No se encontró la cotización. Actualiza el listado.');
        }
        if (respuesta.status === 422) {
            throw new Error(datos?.errors?.estado?.[0] || 'Selecciona un estado válido.');
        }
        if (!respuesta.ok || !datos?.success) {
            throw new Error('No se pudo guardar el estado. Vuelve a intentar.');
        }

        return datos;
    }

    function notificarEstadoCotizacion(mensaje, tipo) {
        if (typeof window.mostrarAlertaFlotante === 'function') {
            window.mostrarAlertaFlotante(escHtml(mensaje), tipo, tipo === 'success' ? 2000 : 5000);
        } else {
            alert(mensaje);
        }
    }

    async function cambiarEstadoCotizacion(id, selectEl) {
        const previo = selectEl.dataset.prev;
        const nuevoEstado = selectEl.value;
        if (nuevoEstado === previo) return;

        selectEl.disabled = true;
        try {
            const datos = await guardarEstadoCotizacion(id, nuevoEstado);
            selectEl.dataset.prev = datos.estado;
            selectEl.value = datos.estado;
            const etiqueta = selectEl.selectedOptions[0]?.textContent || datos.estado;
            notificarEstadoCotizacion(`Estado actualizado a ${etiqueta}.`, 'success');
            setTimeout(() => window.location.reload(), 650);
        } catch (error) {
            selectEl.value = previo;
            selectEl.disabled = false;
            notificarEstadoCotizacion(error.message, 'danger');
        }
    }

    function confirmarEliminarCotizacion(id, numero) {
        if (typeof window.mostrarModalConfirmacion === 'function') {
            window.mostrarModalConfirmacion({
                title: `¿Eliminar cotización ${numero}?`,
                text: 'Esta acción eliminará la cotización de forma permanente.',
                icon: 'danger',
                danger: true,
                confirmText: 'Sí, eliminar'
            }).then(ok => {
                if (ok) {
                    document.getElementById(`formEliminarCot_${id}`).submit();
                }
            });
        } else if (confirm(`¿Eliminar cotización ${numero}?`)) {
            document.getElementById(`formEliminarCot_${id}`).submit();
        }
    }

    let filtroEstadoComparativaTc = 'todos';
    let refrescandoAnalisisTc = false;

    document.addEventListener('tipo-cambio:actualizado', async ({ detail: tasa }) => {
        const aviso = document.getElementById('avisoVariacionTc');
        if (!aviso || refrescandoAnalisisTc || (Number(aviso.dataset.tasa) === tasa.tasa_venta
            && Number(aviso.dataset.compra) === tasa.tasa_compra)) return;

        const url = new URL(window.location.href);
        url.searchParams.set('refrescar_tc', '1');
        refrescandoAnalisisTc = true;
        try {
            const respuesta = await fetch(url, { cache: 'no-store', signal: AbortSignal.timeout(5000) });
            if (!respuesta.ok || respuesta.redirected) return;

            const pagina = new DOMParser().parseFromString(await respuesta.text(), 'text/html');
            const nuevoAviso = pagina.getElementById(aviso.id);
            if (!nuevoAviso) return;

            document.querySelectorAll('[data-tc-fragmento]').forEach(elemento => {
                const nuevo = pagina.getElementById(elemento.id);
                if (nuevo) elemento.replaceChildren(...nuevo.childNodes);
            });
            aviso.dataset.tasa = nuevoAviso.dataset.tasa;
            aviso.dataset.compra = nuevoAviso.dataset.compra;
            aplicarFiltroComparativaTc();
        } catch {
            // Se conserva el análisis visible hasta el siguiente intento.
        } finally {
            refrescandoAnalisisTc = false;
        }
    });

    function abrirModalHistorialTc(tab) {
        const modal = bootstrap.Modal.getOrCreateInstance(document.getElementById('modalHistorialTc'));
        modal.show();
        if (tab === 'diario') {
            document.getElementById('tab-diario-tc-btn')?.click();
        } else {
            document.getElementById('tab-comp-tc-btn')?.click();
        }
    }

    function aplicarFiltroComparativaTc() {
        const q = (document.getElementById('filtroComparativaTcInput')?.value || '').toLowerCase().trim();
        document.querySelectorAll('.fila-comparativa-tc').forEach(tr => {
            const est = tr.getAttribute('data-estado-tc') || '';
            const txt = tr.getAttribute('data-texto') || '';
            const okEst = filtroEstadoComparativaTc === 'todos' || est === filtroEstadoComparativaTc;
            const okTxt = !q || txt.includes(q);
            tr.style.display = (okEst && okTxt) ? '' : 'none';
        });
    }

    function filtrarTablaComparativaTc(estado, btn) {
        filtroEstadoComparativaTc = estado;
        document.querySelectorAll('.filtro-estado-tc-btn').forEach(b => {
            const activo = b === btn;
            b.classList.toggle('active', activo);
            b.setAttribute('aria-pressed', activo);
        });
        aplicarFiltroComparativaTc();
    }

    document.addEventListener('DOMContentLoaded', function () {
        document.getElementById('filtroComparativaTcInput')?.addEventListener('input', aplicarFiltroComparativaTc);
        @if(session('abrir_exito_id'))
            abrirModalExito({{ intval(session('abrir_exito_id')) }});
        @elseif(session('abrir_wa_id'))
            abrirModalWhatsApp({{ intval(session('abrir_wa_id')) }});
        @elseif(session('abrir_detalle_id'))
            verDetalleCotizacion({{ intval(session('abrir_detalle_id')) }});
        @elseif(session('abrir_pdf_id'))
            window.open("{{ route('cotizaciones.pdf', intval(session('abrir_pdf_id'))) }}", "_blank");
        @elseif(session('abrir_print_id'))
            window.open("{{ route('cotizaciones.imprimir', intval(session('abrir_print_id'))) }}?autoprint=1", "_blank");
        @endif
    });
</script>
@endsection
