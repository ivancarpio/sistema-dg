@extends('layouts.app')

@section('title', 'Cotizaciones')

@section('content')
<style>
    .cot-kpi-card {
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        background: #ffffff;
        transition: transform 0.15s ease, box-shadow 0.15s ease;
    }
    .cot-kpi-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 8px 20px rgba(15, 23, 42, 0.06);
    }
    .cot-kpi-icon {
        width: 44px;
        height: 44px;
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.25rem;
    }
    .estado-select-badge {
        font-weight: 700;
        font-size: 12.5px;
        border-radius: 20px;
        padding: 3px 10px;
        cursor: pointer;
    }
    .wa-preview-box {
        font-family: 'Inter', system-ui, sans-serif;
        font-size: 13px;
        line-height: 1.45;
        background-color: #ecfdf5;
        border: 1px solid #a7f3d0;
        border-radius: 10px;
    }
    /* Botones de acción amplios, claros y legibles */
    .cot-actions-wrap {
        display: flex;
        flex-wrap: wrap;
        justify-content: flex-end;
        gap: 5px;
        min-width: 248px;
        margin-left: auto;
    }
    .btn-cot-act {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 5px;
        padding: 5px 10px;
        border-radius: 8px;
        font-size: 12.5px;
        font-weight: 700;
        line-height: 1.1;
        text-decoration: none;
        border: 1px solid transparent;
        transition: all 0.15s ease;
        white-space: nowrap;
        cursor: pointer;
    }
    .btn-cot-act i { font-size: 13.5px; }
    .btn-cot-ver   { background: #e0f2fe; color: #0369a1; border-color: #bae6fd; }
    .btn-cot-ver:hover { background: #0284c7; color: #fff; border-color: #0284c7; }
    .btn-cot-wa    { background: #f0fdf4; color: #15803d; border-color: #bbf7d0; }
    .btn-cot-wa:hover  { background: #16a34a; color: #fff; border-color: #16a34a; }
    .btn-cot-pdf   { background: #fef2f2; color: #b91c1c; border-color: #fecaca; }
    .btn-cot-pdf:hover { background: #dc2626; color: #fff; border-color: #dc2626; }
    .btn-cot-print { background: #f8fafc; color: #1e293b; border-color: #cbd5e1; }
    .btn-cot-print:hover { background: #1e293b; color: #fff; border-color: #1e293b; }
    .btn-cot-edit  { background: #f8fafc; color: #475569; border-color: #cbd5e1; }
    .btn-cot-edit:hover { background: #475569; color: #fff; border-color: #475569; }
    .btn-cot-del   { background: #fff1f2; color: #be123c; border-color: #fecdd3; }
    .btn-cot-del:hover { background: #e11d48; color: #fff; border-color: #e11d48; }
    .btn-cot-recot { background: #fffbeb; color: #b45309; border-color: #fde68a; }
    .btn-cot-recot:hover { background: #d97706; color: #fff; border-color: #d97706; }

    @media (max-width: 767.98px) {
        .cot-actions-wrap {
            min-width: 195px;
            justify-content: flex-start;
        }
        .btn-cot-act {
            padding: 5px 8px;
            font-size: 12.5px;
        }
    }
    @media (min-width: 992px) {
        .main-content { padding: 1.15rem 1.4rem !important; }
    }
</style>

<div class="container-fluid px-1 px-md-2 py-2">
    <!-- HEADER -->
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">
        <div class="d-flex align-items-center">
            <div class="bg-primary bg-opacity-10 p-3 rounded-3 me-3 text-primary flex-shrink-0">
                <i class="bi bi-file-earmark-text-fill fs-2"></i>
            </div>
            <div>
                <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle fw-bold px-2 py-1">
                        <i class="bi bi-briefcase-fill me-1"></i> Gestión Comercial
                    </span>
                    @if($modalidadPeruActiva)
                    <span class="badge bg-light text-dark border fw-semibold px-2 py-1">
                        <i class="bi bi-currency-exchange text-primary me-1"></i> TC Hoy: 1 S/ = Bs. {{ number_format($tasaHoy ?? floatval($tipoCambio->tasa_venta ?? 3.60), 2) }}
                    </span>
                    @endif
                </div>
                <h3 class="fw-bold text-dark mb-0">Cotizaciones y Proformas</h3>
                <p class="text-muted small mb-0">
                    @if($modalidadPeruActiva)
                        Crea cotizaciones, controla el historial del tipo de cambio diario para cotizaciones Perú ↔ Bolivia, genera PDFs o envíalas por WhatsApp.
                    @else
                        Crea cotizaciones y proformas para tus clientes o tiendas externas, genera PDFs, imprime o envíalas por WhatsApp.
                    @endif
                </p>
            </div>
        </div>
        <div class="d-flex flex-wrap gap-2">
            @if($modalidadPeruActiva)
            <button type="button" class="btn btn-outline-primary fw-bold shadow-sm px-3 py-2 rounded-3 d-inline-flex align-items-center gap-2"
                    onclick="abrirModalHistorialTc('comparativa')">
                <i class="bi bi-graph-up-arrow"></i>
                <span>Historial TC del Día</span>
                @if(($convieneRecotizarCount ?? 0) > 0)
                    <span class="badge bg-danger text-white rounded-pill">{{ $convieneRecotizarCount }}</span>
                @endif
            </button>
            @endif
            <a href="{{ route('cotizaciones.create') }}" class="btn btn-primary fw-bold shadow-sm px-4 py-2 rounded-3 d-inline-flex align-items-center gap-2">
                <i class="bi bi-plus-circle-fill"></i> <span>Nueva Cotización</span>
            </a>
        </div>
    </div>

    @if($modalidadPeruActiva && ($convieneRecotizarCount ?? 0) > 0)
        <div class="alert alert-warning border border-warning-subtle shadow-sm rounded-3 py-2 px-3 mb-3 d-flex flex-wrap align-items-center justify-content-between gap-2">
            <div class="small text-dark">
                <i class="bi bi-exclamation-triangle-fill text-warning-emphasis me-1"></i>
                <strong>Variación del Tipo de Cambio:</strong>
                Tienes <strong>{{ $convieneRecotizarCount }}</strong> cotización(es) vigente(s) donde el Sol subió respecto al día en que cotizaste (TC hoy: <strong>1 S/ = Bs. {{ number_format($tasaHoy, 2) }}</strong>).
            </div>
            <button type="button" class="btn btn-sm btn-warning fw-bold" onclick="abrirModalHistorialTc('comparativa')">
                <i class="bi bi-calculator me-1"></i> Revisar si conviene recotizar
            </button>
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
                    <a href="{{ route('cotizaciones.pdf', session('abrir_pdf_id')) }}" target="_blank" class="btn btn-sm btn-danger fw-bold">
                        <i class="bi bi-file-earmark-pdf-fill me-1"></i> Abrir PDF Generado
                    </a>
                @endif
                @if(session('abrir_print_id'))
                    <a href="{{ route('cotizaciones.imprimir', session('abrir_print_id')) }}?autoprint=1" target="_blank" class="btn btn-sm btn-dark fw-bold">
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

    <!-- KPIS -->
    <div class="row g-3 mb-4">
        <div class="col-xl-3 col-sm-6">
            <div class="cot-kpi-card p-3 shadow-sm h-100">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted small fw-bold text-uppercase">Emitidas en el Mes</div>
                        <div class="fs-3 fw-extrabold text-dark mt-1">{{ number_format($totalMes) }}</div>
                        <div class="small text-secondary">{{ \Carbon\Carbon::now()->translatedFormat('F Y') }}</div>
                    </div>
                    <div class="cot-kpi-icon bg-primary-subtle text-primary">
                        <i class="bi bi-file-earmark-text"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-sm-6">
            <div class="cot-kpi-card p-3 shadow-sm h-100">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted small fw-bold text-uppercase">Pendientes</div>
                        <div class="fs-3 fw-extrabold text-warning mt-1">{{ number_format($pendientesCount) }}</div>
                        <div class="small text-secondary">Por enviar o confirmar</div>
                    </div>
                    <div class="cot-kpi-icon bg-warning-subtle text-warning">
                        <i class="bi bi-hourglass-split"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-sm-6">
            <div class="cot-kpi-card p-3 shadow-sm h-100">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted small fw-bold text-uppercase">Enviadas / Aprobadas</div>
                        <div class="fs-3 fw-extrabold text-success mt-1">{{ number_format($enviadasAprobadasCount) }}</div>
                        <div class="small text-secondary">En el mes actual</div>
                    </div>
                    <div class="cot-kpi-icon bg-success-subtle text-success">
                        <i class="bi bi-check2-all"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-sm-6">
            <div class="cot-kpi-card p-3 shadow-sm h-100">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted small fw-bold text-uppercase">Monto Cotizado (Mes)</div>
                        <div class="fs-3 fw-extrabold text-info-emphasis mt-1">{{ $monedaSimbolo }} {{ number_format($montoCotizadoMes, 2) }}</div>
                        <div class="small text-secondary">Excluye rechazadas</div>
                    </div>
                    <div class="cot-kpi-icon bg-info-subtle text-info-emphasis">
                        <i class="bi bi-cash-stack"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- FILTROS -->
    <div class="card border-0 shadow-sm rounded-4 mb-4">
        <div class="card-body p-3">
            <form method="GET" action="{{ route('cotizaciones.index') }}" class="row g-2 align-items-end">
                <div class="col-lg-4 col-md-6">
                    <label class="form-label small fw-bold text-muted mb-1">Buscar</label>
                    <div class="input-group input-group-sm">
                        <span class="input-group-text bg-light"><i class="bi bi-search text-muted"></i></span>
                        <input type="text" name="buscar" class="form-control" value="{{ request('buscar') }}"
                               placeholder="N° cotización, cliente, tienda, NIT o teléfono...">
                    </div>
                </div>
                <div class="col-lg-2 col-md-3 col-6">
                    <label class="form-label small fw-bold text-muted mb-1">Tipo</label>
                    <select name="tipo" class="form-select form-select-sm">
                        <option value="">Todos</option>
                        <option value="cliente" {{ request('tipo') === 'cliente' ? 'selected' : '' }}>Clientes</option>
                        <option value="tienda_externa" {{ request('tipo') === 'tienda_externa' ? 'selected' : '' }}>Tiendas Externas</option>
                    </select>
                </div>
                <div class="col-lg-2 col-md-3 col-6">
                    <label class="form-label small fw-bold text-muted mb-1">Estado</label>
                    <select name="estado" class="form-select form-select-sm">
                        <option value="">Todos</option>
                        <option value="pendiente" {{ request('estado') === 'pendiente' ? 'selected' : '' }}>Pendiente</option>
                        <option value="enviada" {{ request('estado') === 'enviada' ? 'selected' : '' }}>Enviada</option>
                        <option value="aprobada" {{ request('estado') === 'aprobada' ? 'selected' : '' }}>Aprobada</option>
                        <option value="rechazada" {{ request('estado') === 'rechazada' ? 'selected' : '' }}>Rechazada</option>
                        <option value="vencida" {{ request('estado') === 'vencida' ? 'selected' : '' }}>Vencida</option>
                    </select>
                </div>
                <div class="col-lg-2 col-md-4 col-6">
                    <label class="form-label small fw-bold text-muted mb-1">Desde / Hasta</label>
                    <div class="input-group input-group-sm">
                        <input type="date" name="fecha_desde" class="form-control" value="{{ request('fecha_desde') }}" title="Desde">
                        <input type="date" name="fecha_hasta" class="form-control" value="{{ request('fecha_hasta') }}" title="Hasta">
                    </div>
                </div>
                <div class="col-lg-2 col-md-8 d-flex gap-2">
                    <button type="submit" class="btn btn-primary btn-sm fw-bold flex-grow-1">
                        <i class="bi bi-funnel-fill me-1"></i> Filtrar
                    </button>
                    <a href="{{ route('cotizaciones.index') }}" class="btn btn-outline-secondary btn-sm" title="Limpiar filtros">
                        <i class="bi bi-arrow-counterclockwise"></i>
                    </a>
                </div>
            </form>
        </div>
    </div>

    <!-- LISTADO DE COTIZACIONES -->
    <div class="card border-0 shadow-sm rounded-4 overflow-hidden">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="bg-light text-secondary small text-uppercase">
                    <tr>
                        <th class="ps-3">N° / Fecha</th>
                        <th>Tipo</th>
                        <th>Destinatario / Tienda</th>
                        <th class="text-center">Ítems</th>
                        <th class="text-end">{{ $modalidadPeruActiva ? 'Total / TC Historial' : 'Total' }}</th>
                        <th class="text-center">Estado</th>
                        <th class="text-end pe-3" style="min-width: 260px;">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($cotizaciones as $c)
                        @php
                            $sim = $c->simbolo_moneda ?: ($c->moneda === 'PEN' ? 'S/' : 'Bs.');
                            $equiv = $c->mostrar_equivalente ? $c->convertirAOtraMoneda() : null;
                            $analisisTc = $c->analizarConvenienciaTcActual($tasaHoy ?? floatval($tipoCambio->tasa_venta ?? 3.60));
                            $vencidaPorFecha = $c->valida_hasta && $c->valida_hasta->isPast() && in_array($c->estado, ['pendiente', 'enviada']);
                            $estadoColors = [
                                'pendiente' => 'bg-warning-subtle text-warning-emphasis border-warning-subtle',
                                'enviada'   => 'bg-info-subtle text-info-emphasis border-info-subtle',
                                'aprobada'  => 'bg-success-subtle text-success border-success-subtle',
                                'rechazada' => 'bg-danger-subtle text-danger border-danger-subtle',
                                'vencida'   => 'bg-secondary-subtle text-secondary border-secondary-subtle',
                            ];
                        @endphp
                        <tr>
                            <td class="ps-3">
                                <div class="fw-bold text-primary">{{ $c->numero_cotizacion }}</div>
                                <div class="small text-muted">
                                    {{ $c->fecha ? $c->fecha->format('d/m/Y H:i') : '' }}
                                </div>
                                @if($c->valida_hasta)
                                    <div style="font-size: 12.5px;" class="{{ $vencidaPorFecha ? 'text-danger fw-bold' : 'text-secondary' }}">
                                        Válida: {{ $c->valida_hasta->format('d/m/Y') }}
                                        @if($vencidaPorFecha) • Vencida @endif
                                    </div>
                                @endif
                                @if($c->cotizacionOrigen)
                                    <div style="font-size: 12.5px;" class="text-primary fw-semibold mt-0.5">
                                        <i class="bi bi-arrow-repeat"></i> Recotizada de {{ $c->cotizacionOrigen->numero_cotizacion }}
                                    </div>
                                @endif
                            </td>
                            <td>
                                @if($c->tipo_cotizacion === 'tienda_externa')
                                    <span class="badge rounded-pill px-2 py-1" style="background-color:#f5f3ff; color:#6d28d9; border:1px solid #ddd6fe;">
                                        <i class="bi bi-shop-window me-1"></i>Tienda Externa
                                    </span>
                                @else
                                    <span class="badge rounded-pill bg-info-subtle text-info-emphasis border border-info-subtle px-2 py-1">
                                        <i class="bi bi-person-fill me-1"></i>Cliente
                                    </span>
                                @endif
                            </td>
                            <td>
                                <div class="fw-bold text-dark">{{ $c->destinatario_nombre }}</div>
                                @if($c->destinatario_empresa)
                                    <div class="small text-secondary fw-semibold">
                                        <i class="bi bi-building me-1"></i>{{ $c->destinatario_empresa }}
                                    </div>
                                @endif
                                <div class="small text-muted d-flex flex-wrap gap-2 mt-1" style="font-size: 12.5px;">
                                    @if($c->destinatario_telefono)
                                        <a href="javascript:void(0)" onclick="abrirModalWhatsApp({{ $c->id }})" class="text-success text-decoration-none fw-semibold">
                                            <i class="bi bi-whatsapp"></i> {{ $c->destinatario_telefono }}
                                        </a>
                                    @endif
                                    @if($c->destinatario_nit)
                                        <span>NIT/RUC: {{ $c->destinatario_nit }}</span>
                                    @endif
                                </div>
                            </td>
                            <td class="text-center">
                                <span class="badge bg-light text-dark border rounded-pill px-2 py-1 fw-bold">
                                    {{ $c->detalles->count() }}
                                </span>
                            </td>
                            <td class="text-end">
                                <div class="fw-extrabold text-dark fs-6">{{ $sim }} {{ number_format($c->total, 2) }}</div>
                                @if($modalidadPeruActiva)
                                    @if($equiv !== null)
                                        <div class="small text-muted" style="font-size: 12.5px;">
                                            ≈ {{ $c->simboloOtraMoneda() }} {{ number_format($equiv, 2) }}
                                        </div>
                                    @endif
                                    @if($c->tasa_cambio_aplicada)
                                        <div class="mt-1 d-flex flex-column align-items-end gap-0.5">
                                            <span class="badge bg-light text-secondary border" style="font-size: 12.5px;">
                                                <i class="bi bi-clock-history me-1"></i>TC: 1 S/ = Bs. {{ number_format($c->tasa_cambio_aplicada, 2) }}
                                            </span>
                                            @if($analisisTc['disponible'])
                                                <span class="badge bg-{{ $analisisTc['clase'] }}-subtle text-{{ $analisisTc['clase'] === 'danger' ? 'danger' : ($analisisTc['clase'] === 'success' ? 'success' : 'info-emphasis') }} border border-{{ $analisisTc['clase'] }}-subtle"
                                                      style="font-size: 12.5px; max-width: 215px; white-space: normal; text-align: right;"
                                                      title="{{ $analisisTc['resumen'] }}">
                                                    @if($analisisTc['estado'] === 'recotizar')
                                                        <i class="bi bi-arrow-up-right-circle-fill me-1"></i>Subió (+{{ number_format($analisisTc['delta_bs'], 2) }}) • Recotizar
                                                    @elseif($analisisTc['estado'] === 'favorable')
                                                        <i class="bi bi-check-circle-fill me-1"></i>{{ $analisisTc['etiqueta'] }}
                                                    @else
                                                        <i class="bi bi-equals me-1"></i>TC vigente (= hoy)
                                                    @endif
                                                </span>
                                            @endif
                                        </div>
                                    @endif
                                @endif
                            </td>
                            <td class="text-center">
                                <select class="form-select form-select-sm d-inline-block w-auto estado-select-badge border {{ $estadoColors[$c->estado] ?? 'bg-light' }}"
                                        onchange="cambiarEstadoCotizacion({{ $c->id }}, this)" data-prev="{{ $c->estado }}">
                                    <option value="pendiente" {{ $c->estado === 'pendiente' ? 'selected' : '' }}>Pendiente</option>
                                    <option value="enviada" {{ $c->estado === 'enviada' ? 'selected' : '' }}>Enviada</option>
                                    <option value="aprobada" {{ $c->estado === 'aprobada' ? 'selected' : '' }}>Aprobada</option>
                                    <option value="rechazada" {{ $c->estado === 'rechazada' ? 'selected' : '' }}>Rechazada</option>
                                    <option value="vencida" {{ $c->estado === 'vencida' ? 'selected' : '' }}>Vencida</option>
                                </select>
                            </td>
                            <td class="text-end pe-3">
                                <div class="cot-actions-wrap">
                                    <button type="button" class="btn-cot-act btn-cot-ver" onclick="verDetalleCotizacion({{ $c->id }})" title="Ver detalle completo e historial de TC">
                                        <i class="bi bi-eye-fill"></i><span>Ver</span>
                                    </button>
                                    <button type="button" class="btn-cot-act btn-cot-wa" onclick="abrirModalWhatsApp({{ $c->id }})" title="Enviar cotización por WhatsApp">
                                        <i class="bi bi-whatsapp"></i><span>WhatsApp</span>
                                    </button>
                                    <a href="{{ route('cotizaciones.pdf', $c->id) }}" target="_blank" class="btn-cot-act btn-cot-pdf" title="Descargar PDF oficial">
                                        <i class="bi bi-file-earmark-pdf-fill"></i><span>PDF</span>
                                    </a>
                                    <a href="{{ route('cotizaciones.imprimir', $c->id) }}?autoprint=1" target="_blank" class="btn-cot-act btn-cot-print" title="Imprimir proforma">
                                        <i class="bi bi-printer-fill"></i><span>Impr.</span>
                                    </a>
                                    <a href="{{ route('cotizaciones.edit', $c->id) }}" class="btn-cot-act btn-cot-edit" title="Editar cotización">
                                        <i class="bi bi-pencil-fill"></i><span>Editar</span>
                                    </a>
                                    <a href="{{ route('cotizaciones.recotizar', $c->id) }}" class="btn-cot-act btn-cot-recot" title="Crear nueva cotización actualizada al tipo de cambio de hoy">
                                        <i class="bi bi-arrow-repeat"></i><span>Recotizar</span>
                                    </a>
                                    <button type="button" class="btn-cot-act btn-cot-del" onclick="confirmarEliminarCotizacion({{ $c->id }}, '{{ $c->numero_cotizacion }}')" title="Eliminar cotización">
                                        <i class="bi bi-trash3-fill"></i><span>Eliminar</span>
                                    </button>
                                </div>
                                <form id="formEliminarCot_{{ $c->id }}" method="POST" action="{{ route('cotizaciones.destroy', $c->id) }}" class="d-none">
                                    @csrf
                                    @method('DELETE')
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center py-5 text-muted">
                                <i class="bi bi-file-earmark-text fs-1 opacity-50"></i>
                                <p class="fw-bold mt-2 mb-1">No hay cotizaciones registradas</p>
                                <p class="small mb-3">Crea tu primera cotización para un cliente o una tienda externa.</p>
                                <a href="{{ route('cotizaciones.create') }}" class="btn btn-primary btn-sm fw-bold">
                                    <i class="bi bi-plus-circle me-1"></i> Nueva Cotización
                                </a>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($cotizaciones->hasPages())
            <div class="card-footer bg-white border-top py-3 px-3">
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
                    <a href="#" id="detBtnRecotizar" class="btn btn-warning btn-sm fw-bold text-dark">
                        <i class="bi bi-arrow-repeat me-1"></i> Recotizar con TC Hoy
                    </a>
                </div>
                <div class="d-flex flex-wrap gap-2">
                    <button type="button" id="detBtnWa" class="btn btn-success btn-sm fw-bold">
                        <i class="bi bi-whatsapp me-1"></i> WhatsApp
                    </button>
                    <a href="#" target="_blank" id="detBtnImprimir" class="btn btn-dark btn-sm fw-bold">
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
                        <i class="bi bi-graph-up-arrow me-2"></i>Historial del Tipo de Cambio del Día y Rentabilidad
                    </h5>
                    <small>
                        Compara a qué tasa cotizaste cada producto frente al tipo de cambio de hoy (<strong>1 S/ = Bs. {{ number_format($tasaHoy ?? 3.60, 2) }}</strong>) para decidir si mantener precios o recotizar.
                    </small>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                <ul class="nav nav-pills mb-3 gap-2" id="tabsHistorialTc" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link active fw-bold btn-sm" id="tab-comp-tc-btn" data-bs-toggle="pill" data-bs-target="#paneComparativaTc" type="button" role="tab">
                            <i class="bi bi-calculator me-1"></i> Análisis por Cotización y Productos
                            @if(($convieneRecotizarCount ?? 0) > 0)
                                <span class="badge bg-danger text-white ms-1">{{ $convieneRecotizarCount }}</span>
                            @endif
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link fw-bold btn-sm" id="tab-diario-tc-btn" data-bs-toggle="pill" data-bs-target="#paneDiarioTc" type="button" role="tab">
                            <i class="bi bi-calendar3 me-1"></i> Registro Diario de Tasas (Perú ↔ Bolivia)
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
                                    <input type="text" id="filtroComparativaTcInput" class="form-control" placeholder="Buscar por producto, cliente o N° de cotización...">
                                </div>
                                <div class="btn-group btn-group-sm" role="group">
                                    <button type="button" class="btn btn-primary fw-bold filtro-estado-tc-btn active" onclick="filtrarTablaComparativaTc('todos', this)">Todas</button>
                                    <button type="button" class="btn btn-outline-danger fw-bold filtro-estado-tc-btn" onclick="filtrarTablaComparativaTc('recotizar', this)">Subió TC (Recotizar)</button>
                                    <button type="button" class="btn btn-outline-success fw-bold filtro-estado-tc-btn" onclick="filtrarTablaComparativaTc('favorable', this)">Conviene Mantener</button>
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
                                            <th class="text-center">TC Hoy ({{ number_format($tasaHoy ?? 3.60, 2) }})</th>
                                            <th>Respaldo / ¿Conviene mantener?</th>
                                            <th class="text-end pe-3">Acción</th>
                                        </tr>
                                    </thead>
                                    <tbody id="tbodyComparativaTc">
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
                                                        <span class="badge {{ $an['delta_bs'] > 0.005 ? 'bg-danger-subtle text-danger border-danger-subtle' : ($an['delta_bs'] < -0.005 ? 'bg-success-subtle text-success border-success-subtle' : 'bg-info-subtle text-info-emphasis border-info-subtle') }} border px-2 py-1">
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
                                                    <div class="badge bg-{{ $an['clase'] }}-subtle text-{{ $an['clase'] === 'danger' ? 'danger' : ($an['clase'] === 'success' ? 'success' : 'info-emphasis') }} border border-{{ $an['clase'] }}-subtle mb-1">
                                                        {{ $an['etiqueta'] }}
                                                    </div>
                                                    <div class="text-muted" style="font-size: 12.5px; line-height: 1.35;">
                                                        {{ $an['resumen'] }}
                                                    </div>
                                                </td>
                                                <td class="text-end pe-3 text-nowrap">
                                                    <a href="{{ route('cotizaciones.recotizar', $cot->id) }}" class="btn btn-sm {{ $an['estado'] === 'recotizar' ? 'btn-warning text-dark' : 'btn-outline-primary' }} fw-bold">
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
                                    <tbody>
                                        @forelse(($historialTcDiario ?? []) as $idx => $hRow)
                                            <tr>
                                                <td class="ps-3 fw-semibold text-dark">
                                                    {{ $hRow['fecha'] }}
                                                    @if($idx === 0)
                                                        <span class="badge bg-success ms-1">Vigente Hoy</span>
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
                                                        <span class="badge bg-danger-subtle text-danger border border-danger-subtle">
                                                            <i class="bi bi-arrow-up-short"></i> +Bs. {{ number_format($hRow['delta'], 2) }} (Subió)
                                                        </span>
                                                    @elseif($hRow['delta'] < -0.0001)
                                                        <span class="badge bg-success-subtle text-success border border-success-subtle">
                                                            <i class="bi bi-arrow-down-short"></i> -Bs. {{ number_format(abs($hRow['delta']), 2) }} (Bajó)
                                                        </span>
                                                    @else
                                                        <span class="badge bg-light text-muted border">Estable</span>
                                                    @endif
                                                </td>
                                                <td class="text-muted">{{ $hRow['fuente'] }}</td>
                                                <td class="text-center pe-3">
                                                    @if($hRow['cots_del_dia'] > 0)
                                                        <span class="badge bg-primary rounded-pill px-2">{{ $hRow['cots_del_dia'] }} cot.</span>
                                                    @else
                                                        <span class="text-muted">0</span>
                                                    @endif
                                                </td>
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
                <input type="hidden" id="waCotPdfUrl">

                <div class="mb-3">
                    <label class="form-label small fw-bold text-dark mb-1">Número de WhatsApp (con código de país)</label>
                    <div class="input-group">
                        <span class="input-group-text bg-light fw-bold text-success">+</span>
                        <input type="text" id="waTelefonoInput" class="form-control fw-bold" placeholder="Ej. 51987654321 ó 59178003571">
                        <button type="button" class="btn btn-outline-secondary btn-sm fw-semibold" onclick="aplicarPrefijoWa('51')" title="Agregar código de Perú +51">🇵🇪 +51</button>
                        <button type="button" class="btn btn-outline-secondary btn-sm fw-semibold" onclick="aplicarPrefijoWa('591')" title="Agregar código de Bolivia +591">🇧🇴 +591</button>
                    </div>
                    <div class="form-text small">
                        Si el número no tiene código de país, haz clic en <strong>🇵🇪 +51</strong> o <strong>🇧🇴 +591</strong>.
                    </div>
                </div>

                <div class="mb-2">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <label class="form-label small fw-bold text-dark mb-0">Mensaje de Cotización</label>
                        <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none fw-semibold" onclick="copiarMensajeWa()">
                            <i class="bi bi-clipboard me-1"></i>Copiar texto
                        </button>
                    </div>
                    <textarea id="waMensajeTextarea" rows="8" class="form-control wa-preview-box p-2"></textarea>
                </div>

                <div class="alert alert-light border small text-muted py-2 mb-0">
                    <i class="bi bi-paperclip text-danger me-1"></i>
                    ¿Deseas adjuntar también el archivo PDF? Descárgalo con el botón inferior y arrástralo al chat de WhatsApp.
                </div>
            </div>
            <div class="modal-footer d-flex flex-wrap justify-content-between gap-2">
                <a href="#" target="_blank" id="waBtnDescargarPdf" class="btn btn-outline-secondary btn-sm fw-bold">
                    <i class="bi bi-file-earmark-pdf-fill me-1"></i> Descargar PDF
                </a>
                <div class="d-flex gap-2">
                    <button type="button" class="btn btn-modal-cancel" data-bs-dismiss="modal">Cerrar</button>
                    <button type="button" class="btn btn-primary fw-bold px-3" onclick="lanzarWhatsApp()">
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
                    <i class="bi bi-check-circle-fill fs-5"></i>
                    <div>
                        <h5 class="modal-title mb-0">¡Cotización Guardada Exitosamente!</h5>
                        <small>Documento generado y listo para entregar</small>
                    </div>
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
                        <span class="fw-extrabold text-success fs-5" id="exitoTotalCot">—</span>
                    </div>
                </div>

                <p class="small text-muted fw-semibold mb-3">¿Qué deseas hacer con esta cotización?</p>

                <div class="d-grid gap-2">
                    <button type="button" id="exitoBtnWa" class="btn btn-success fw-bold py-2.5 shadow-sm d-flex align-items-center justify-content-center gap-2">
                        <i class="bi bi-whatsapp fs-5"></i> Enviar por WhatsApp al Cliente
                    </button>
                    <a href="#" target="_blank" id="exitoBtnPdf" class="btn btn-danger fw-bold py-2.5 shadow-sm d-flex align-items-center justify-content-center gap-2">
                        <i class="bi bi-file-earmark-pdf-fill fs-5"></i> Descargar PDF Oficial (con Logo)
                    </a>
                    <a href="#" target="_blank" id="exitoBtnImprimir" class="btn btn-dark fw-bold py-2.5 shadow-sm d-flex align-items-center justify-content-center gap-2">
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
    const CSRF_TOKEN = '{{ csrf_token() }}';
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

        fetch(`/cotizaciones/${id}`, {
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

        fetch(`/cotizaciones/${id}`, {
            headers: { 'Accept': 'application/json' }
        })
        .then(r => r.json())
        .then(d => {
            if (!d.success) throw new Error('Error al cargar');

            const sim = d.simbolo_moneda || 'Bs.';
            document.getElementById('detModalTitulo').textContent = `Cotización ${d.numero_cotizacion}`;
            document.getElementById('detModalSubtitulo').textContent = `Fecha: ${d.fecha} • Válida hasta: ${d.valida_hasta} • ${d.tipo_label}`;

            document.getElementById('detBtnEditar').href = `/cotizaciones/${d.id}/editar`;
            document.getElementById('detBtnRecotizar').href = d.recotizar_url || `/cotizaciones/${d.id}/recotizar`;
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
                                ${it.es_externo ? `<span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle ms-1">Externo</span>` : ''}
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
                    <div class="alert alert-info py-2 px-3 mt-2 mb-0 small d-flex justify-content-between align-items-center">
                        <span>Equivalente ref. (1 S/ = Bs. ${Number(d.tasa_cambio_aplicada).toFixed(2)}):</span>
                        <strong class="fs-6">${escHtml(d.equivalente_simbolo)} ${Number(d.equivalente_monto).toFixed(2)}</strong>
                    </div>`;
            }

            let tcAnalisisHtml = '';
            const an = d.analisis_tc || {};
            if (MODALIDAD_PERU_ACTIVA && an.disponible) {
                const badgeCls = an.clase === 'danger' ? 'alert-danger border-danger-subtle' : (an.clase === 'success' ? 'alert-success border-success-subtle' : 'alert-info border-info-subtle');
                tcAnalisisHtml = `
                    <div class="alert ${badgeCls} border py-2.5 px-3 mt-3 mb-2 small">
                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-1">
                            <strong><i class="bi bi-currency-exchange me-1"></i>Respaldo TC del Día (${escHtml(d.tc_fecha_referencia || d.fecha)}): 1 S/ = Bs. ${Number(an.tasa_cotizada).toFixed(2)} vs Hoy Bs. ${Number(an.tasa_hoy).toFixed(2)}</strong>
                            <span class="badge bg-white text-dark border">${escHtml(an.etiqueta)}</span>
                        </div>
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
                        <thead class="table-dark small">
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
                                <div class="d-flex justify-content-between small text-danger mb-1">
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

        document.getElementById('waSubtituloModal').textContent = 'Cargando datos...';
        document.getElementById('waTelefonoInput').value = '';
        document.getElementById('waMensajeTextarea').value = 'Generando mensaje de cotización...';
        modal.show();

        fetch(`/cotizaciones/${id}`, {
            headers: { 'Accept': 'application/json' }
        })
        .then(r => r.json())
        .then(d => {
            document.getElementById('waCotId').value = d.id;
            document.getElementById('waCotEstadoActual').value = d.estado;
            document.getElementById('waCotPdfUrl').value = d.pdf_url;
            document.getElementById('waSubtituloModal').textContent = `${d.numero_cotizacion} — ${d.destinatario_nombre}`;
            document.getElementById('waTelefonoInput').value = d.telefono_wa || '';
            document.getElementById('waMensajeTextarea').value = d.mensaje_wa || '';
            document.getElementById('waBtnDescargarPdf').href = d.pdf_url;
        })
        .catch(() => {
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

    function lanzarWhatsApp() {
        const id = document.getElementById('waCotId').value;
        const estadoActual = document.getElementById('waCotEstadoActual').value;
        const tel = (document.getElementById('waTelefonoInput').value || '').replace(/[^0-9]/g, '');
        const msg = document.getElementById('waMensajeTextarea').value;

        if (!tel || tel.length < 8) {
            if (typeof window.mostrarAlertaFlotante === 'function') {
                window.mostrarAlertaFlotante('Ingresa un número de WhatsApp válido con su código de país (Ej. 51987654321 o 59178003571).', 'warning', 4500);
            } else {
                alert('Ingresa un número de WhatsApp válido con su código de país.');
            }
            document.getElementById('waTelefonoInput').focus();
            return;
        }

        const url = `https://wa.me/${tel}?text=${encodeURIComponent(msg)}`;
        window.open(url, '_blank');

        if (id && estadoActual === 'pendiente') {
            fetch(`/cotizaciones/${id}/estado`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': CSRF_TOKEN
                },
                body: JSON.stringify({ estado: 'enviada' })
            }).catch(() => {});
        }
    }

    function cambiarEstadoCotizacion(id, selectEl) {
        const nuevoEstado = selectEl.value;
        const previo = selectEl.getAttribute('data-prev');

        fetch(`/cotizaciones/${id}/estado`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': CSRF_TOKEN
            },
            body: JSON.stringify({ estado: nuevoEstado })
        })
        .then(r => r.json())
        .then(d => {
            if (!d.success) throw new Error('Error');
            selectEl.setAttribute('data-prev', nuevoEstado);
            if (typeof window.mostrarAlertaFlotante === 'function') {
                window.mostrarAlertaFlotante(`Estado actualizado a ${nuevoEstado}`, 'success', 2000);
            }
            setTimeout(() => window.location.reload(), 650);
        })
        .catch(() => {
            selectEl.value = previo;
            if (typeof window.mostrarAlertaFlotante === 'function') {
                window.mostrarAlertaFlotante('No se pudo cambiar el estado.', 'danger', 4000);
            } else {
                alert('No se pudo cambiar el estado.');
            }
        });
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
            b.classList.remove('active', 'btn-primary', 'btn-danger', 'btn-success');
            if (b.textContent.includes('Todas')) b.classList.add('btn-outline-primary');
            if (b.textContent.includes('Recotizar')) b.classList.add('btn-outline-danger');
            if (b.textContent.includes('Mantener')) b.classList.add('btn-outline-success');
        });
        if (btn) {
            btn.classList.add('active');
            btn.classList.remove('btn-outline-primary', 'btn-outline-danger', 'btn-outline-success');
            btn.classList.add(estado === 'recotizar' ? 'btn-danger' : (estado === 'favorable' ? 'btn-success' : 'btn-primary'));
        }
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
