@extends('layouts.app')

@section('content')
@php
    $tabActiva = session('tab_activa', request('tab', 'historial'));
@endphp
<div class="container-fluid px-3 px-md-4 py-3">

    <!-- ============================================================ -->
    <!-- ENCABEZADO PRINCIPAL                                         -->
    <!-- ============================================================ -->
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-3 mb-3">
        <div class="d-flex align-items-center gap-3">
            <div class="p-3 bg-danger bg-opacity-10 text-danger rounded-4 border border-danger border-opacity-20 shadow-sm">
                <i class="bi bi-receipt-cutoff fs-2"></i>
            </div>
            <div>
                <h1 class="h3 fw-bold text-dark mb-1">Gastos Operativos</h1>
                <p class="text-muted small mb-0">Servicios, envíos e insumos &bull; Control centralizado de egresos del negocio</p>
            </div>
        </div>

        <div class="d-flex flex-wrap gap-2 w-100 w-md-auto justify-content-start justify-content-md-end">
            <a href="{{ route('finanzas.gastos.excel', request()->query()) }}" class="btn btn-outline-success d-inline-flex align-items-center gap-2 px-3 py-2 rounded-3 shadow-sm fw-semibold">
                <i class="bi bi-file-earmark-excel"></i>
                <span>Exportar Excel</span>
            </a>
            <button type="button" class="btn btn-primary d-inline-flex align-items-center gap-2 px-3 py-2 rounded-3 shadow-sm fw-semibold" data-bs-toggle="modal" data-bs-target="#modalNuevoGasto">
                <i class="bi bi-plus-circle-fill"></i>
                <span>Nuevo Gasto</span>
            </button>
            <button type="button" class="btn btn-outline-primary d-inline-flex align-items-center gap-2 px-3 py-2 rounded-3 shadow-sm fw-semibold" onclick="abrirModalNuevaPlantilla()">
                <i class="bi bi-gear-wide-connected"></i>
                <span>+ Plantilla Fija</span>
            </button>
        </div>
    </div>

    <!-- Mensajes Flash de alerta -->
    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show rounded-3 border-0 shadow-sm d-flex align-items-center gap-2 mb-3" role="alert">
            <i class="bi bi-check-circle-fill fs-5 text-success"></i>
            <div class="flex-grow-1">{{ session('success') }}</div>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show rounded-3 border-0 shadow-sm d-flex align-items-center gap-2 mb-3" role="alert">
            <i class="bi bi-exclamation-triangle-fill fs-5 text-danger"></i>
            <div class="flex-grow-1">{{ session('error') }}</div>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    <!-- ============================================================ -->
    <!-- PESTAÑAS: HISTORIAL VS GASTOS FIJOS DEL MES                  -->
    <!-- ============================================================ -->
    <ul class="nav nav-pills mb-4 gap-2 bg-light p-1.5 rounded-4 border d-inline-flex" id="pills-gastos" role="tablist">
        <li class="nav-item" role="presentation">
            <button class="nav-link fw-bold px-3 py-2 rounded-3 {{ $tabActiva === 'fijos' ? '' : 'active' }}"
                    id="tab-btn-historial"
                    data-bs-toggle="pill"
                    data-bs-target="#tab-pane-historial"
                    type="button"
                    role="tab">
                <i class="bi bi-list-ul me-1.5"></i> Historial de Gastos
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link fw-bold px-3 py-2 rounded-3 {{ $tabActiva === 'fijos' ? 'active' : '' }}"
                    id="tab-btn-fijos"
                    data-bs-toggle="pill"
                    data-bs-target="#tab-pane-fijos"
                    type="button"
                    role="tab">
                <i class="bi bi-calendar2-check-fill me-1.5"></i> Gastos Fijos del Mes (Luz, Agua, Alquiler, Internet)
                @if(isset($conteoPendientesFijos) && $conteoPendientesFijos > 0)
                    <span class="badge bg-danger rounded-pill ms-1.5">{{ $conteoPendientesFijos }}</span>
                @endif
            </button>
        </li>
    </ul>

    <div class="tab-content" id="pills-gastosContent">
        <!-- ======================================================== -->
        <!-- PESTAÑA 1: HISTORIAL DE GASTOS OPERATIVOS                -->
        <!-- ======================================================== -->
        <div class="tab-pane fade {{ $tabActiva === 'fijos' ? '' : 'show active' }}" id="tab-pane-historial" role="tabpanel">
            <!-- CARDS RESUMEN / KPIS FINANCIEROS -->
            <div class="row g-3 mb-4">
                <div class="col-6 col-lg-3">
                    <div class="card border-0 shadow-sm rounded-4 h-100 p-3 bg-white">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span class="text-muted small fw-semibold text-uppercase">Total Gastos</span>
                            <span class="badge bg-danger bg-opacity-10 text-danger rounded-pill px-2 py-1 small">{{ $conteoGastos }} reg.</span>
                        </div>
                        <h3 class="fw-bold text-danger mb-1 fs-4 fs-md-3">{{ $monedaSimbolo }} {{ number_format($totalGastos, 2) }}</h3>
                        <span class="text-muted small">Egresos operativos del período</span>
                    </div>
                </div>

                <div class="col-6 col-lg-3">
                    <div class="card border-0 shadow-sm rounded-4 h-100 p-3 bg-white">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span class="text-muted small fw-semibold text-uppercase">Desde Gaveta</span>
                            <i class="bi bi-cash-stack text-warning fs-5"></i>
                        </div>
                        <h3 class="fw-bold text-dark mb-1 fs-4 fs-md-3">{{ $monedaSimbolo }} {{ number_format($gastosGaveta, 2) }}</h3>
                        <span class="text-muted small">Descontados de turnos diarios</span>
                    </div>
                </div>

                <div class="col-6 col-lg-3">
                    <div class="card border-0 shadow-sm rounded-4 h-100 p-3 bg-white">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span class="text-muted small fw-semibold text-uppercase">Desde Caja Chica</span>
                            <i class="bi bi-piggy-bank text-success fs-5"></i>
                        </div>
                        <h3 class="fw-bold text-dark mb-1 fs-4 fs-md-3">{{ $monedaSimbolo }} {{ number_format($gastosCajaChica, 2) }}</h3>
                        <div class="d-flex align-items-center gap-1 small text-muted">
                            <span>Fondo actual:</span>
                            <strong class="{{ $saldoCajaChica <= 50 ? 'text-danger' : 'text-success' }}">{{ $monedaSimbolo }} {{ number_format($saldoCajaChica, 2) }}</strong>
                        </div>
                    </div>
                </div>

                <div class="col-6 col-lg-3">
                    <div class="card border-0 shadow-sm rounded-4 h-100 p-3 bg-white">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span class="text-muted small fw-semibold text-uppercase">Banco / Otros</span>
                            <i class="bi bi-bank text-info fs-5"></i>
                        </div>
                        <h3 class="fw-bold text-dark mb-1 fs-4 fs-md-3">{{ $monedaSimbolo }} {{ number_format($gastosBancoQr, 2) }}</h3>
                        <span class="text-muted small">Cuentas bancarias o aportes</span>
                    </div>
                </div>
            </div>

            <!-- BARRA DE FILTROS -->
            <div class="card border-0 shadow-sm rounded-4 mb-4 bg-white">
                <div class="card-body p-3 p-md-4">
                    <form action="{{ route('finanzas.gastos.index') }}" method="GET" class="row g-2 align-items-end">
                        <div class="col-12 col-md-3">
                            <label class="form-label small fw-semibold text-muted mb-1">Buscar</label>
                            <input type="text" name="buscar" class="form-control form-control-sm rounded-3" placeholder="Descripción, comprobante u obs..." value="{{ request('buscar') }}">
                        </div>
                        <div class="col-6 col-md-2">
                            <label class="form-label small fw-semibold text-muted mb-1">Fecha Desde</label>
                            <input type="date" name="fecha_desde" class="form-control form-control-sm rounded-3" value="{{ request('fecha_desde', $fechaDesde->format('Y-m-d')) }}">
                        </div>
                        <div class="col-6 col-md-2">
                            <label class="form-label small fw-semibold text-muted mb-1">Fecha Hasta</label>
                            <input type="date" name="fecha_hasta" class="form-control form-control-sm rounded-3" value="{{ request('fecha_hasta', $fechaHasta->format('Y-m-d')) }}">
                        </div>
                        <div class="col-6 col-md-2">
                            <label class="form-label small fw-semibold text-muted mb-1">Categoría</label>
                            <select name="categoria_id" class="form-select form-select-sm rounded-3">
                                <option value="">Todas</option>
                                @foreach($categorias as $cat)
                                    <option value="{{ $cat->id }}" {{ request('categoria_id') == $cat->id ? 'selected' : '' }}>
                                        {{ $cat->nombre }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-6 col-md-2">
                            <label class="form-label small fw-semibold text-muted mb-1">Origen Fondos</label>
                            <select name="origen_pago" class="form-select form-select-sm rounded-3">
                                <option value="">Todos</option>
                                <option value="gaveta" {{ request('origen_pago') == 'gaveta' ? 'selected' : '' }}>Gaveta (Turno)</option>
                                <option value="caja_chica" {{ request('origen_pago') == 'caja_chica' ? 'selected' : '' }}>Caja Chica</option>
                                <option value="banco_qr" {{ request('origen_pago') == 'banco_qr' ? 'selected' : '' }}>Banco / QR</option>
                                <option value="gerencia" {{ request('origen_pago') == 'gerencia' ? 'selected' : '' }}>Aporte Gerencia</option>
                            </select>
                        </div>
                        <div class="col-12 col-md-1 d-flex gap-1">
                            <button type="submit" class="btn btn-primary btn-sm rounded-3 w-100 fw-semibold d-flex align-items-center justify-content-center" title="Filtrar gastos">
                                <i class="bi bi-funnel-fill"></i>
                            </button>
                            <a href="{{ route('finanzas.gastos.index') }}" class="btn btn-outline-secondary btn-sm rounded-3" title="Limpiar filtros">
                                <i class="bi bi-arrow-counterclockwise"></i>
                            </a>
                        </div>
                    </form>
                </div>
            </div>

            <!-- TABLA DE GASTOS REGISTRADOS -->
            <div class="card border-0 shadow-sm rounded-4 bg-white overflow-hidden">
                <div class="card-header bg-white border-0 py-3 px-3 px-md-4 d-flex justify-content-between align-items-center">
                    <h5 class="fw-bold mb-0 text-dark fs-6 fs-md-5">
                        <i class="bi bi-list-ul me-2 text-primary"></i>Listado de Gastos
                    </h5>
                    <span class="badge bg-light text-muted border px-2 py-1 small">
                        {{ $gastos->total() }} registros encontrados
                    </span>
                </div>

                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0 text-nowrap">
                        <thead class="table-light text-muted small text-uppercase">
                            <tr>
                                <th class="ps-3 ps-md-4 py-3">Fecha</th>
                                <th class="py-3">Categoría</th>
                                <th class="py-3">Descripción</th>
                                <th class="py-3">Origen Pago</th>
                                <th class="py-3">Comprobante</th>
                                <th class="py-3 text-end">Monto</th>
                                <th class="py-3">Usuario</th>
                                <th class="pe-3 pe-md-4 py-3 text-center">Acciones</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @forelse($gastos as $g)
                            <tr>
                                <td class="ps-3 ps-md-4 py-3">
                                    <span class="fw-semibold text-dark">{{ $g->fecha->format('d/m/Y') }}</span>
                                    <span class="text-muted small d-block">{{ $g->fecha->format('H:i') }}</span>
                                </td>
                                <td class="py-3">
                                    <span class="badge rounded-pill px-2.5 py-1.5 fw-semibold" style="background-color: {{ $g->categoria->color ?? '#475569' }}15; color: {{ $g->categoria->color ?? '#475569' }}; border: 1px solid {{ $g->categoria->color ?? '#475569' }}30;">
                                        <i class="bi {{ $g->categoria->icono ?? 'bi-tag' }} me-1"></i>
                                        {{ $g->categoria->nombre ?? 'General' }}
                                    </span>
                                </td>
                                <td class="py-3">
                                    <span class="fw-semibold text-dark text-wrap" style="max-width: 280px; display: inline-block;">
                                        {{ $g->descripcion }}
                                    </span>
                                    @if($g->observacion)
                                        <small class="text-muted d-block text-truncate" style="max-width: 280px;" title="{{ $g->observacion }}">
                                            <i class="bi bi-chat-text me-1"></i>{{ $g->observacion }}
                                        </small>
                                    @endif
                                </td>
                                <td class="py-3">
                                    @if($g->origen_pago === 'gaveta')
                                        <span class="badge bg-warning bg-opacity-15 text-warning-emphasis border border-warning border-opacity-25 rounded-pill px-2.5 py-1.5 fw-semibold">
                                            <i class="bi bi-cash-stack me-1"></i>Gaveta #{{ $g->turno_caja_id ?? 'S/T' }}
                                        </span>
                                    @elseif($g->origen_pago === 'caja_chica')
                                        <span class="badge bg-success bg-opacity-15 text-success border border-success border-opacity-25 rounded-pill px-2.5 py-1.5 fw-semibold">
                                            <i class="bi bi-piggy-bank me-1"></i>Caja Chica
                                        </span>
                                    @elseif($g->origen_pago === 'banco_qr')
                                        <span class="badge bg-info bg-opacity-15 text-info-emphasis border border-info border-opacity-25 rounded-pill px-2.5 py-1.5 fw-semibold">
                                            <i class="bi bi-qr-code me-1"></i>Banco / QR
                                        </span>
                                    @else
                                        <span class="badge bg-secondary bg-opacity-15 text-secondary border border-secondary border-opacity-25 rounded-pill px-2.5 py-1.5 fw-semibold">
                                            <i class="bi bi-person-fill-gear me-1"></i>Gerencia
                                        </span>
                                    @endif
                                </td>
                                <td class="py-3">
                                    @if($g->nro_comprobante)
                                        <span class="badge bg-light text-dark border px-2 py-1 font-monospace">
                                            {{ $g->nro_comprobante }}
                                        </span>
                                    @else
                                        <span class="text-muted small fst-italic">Sin comp.</span>
                                    @endif
                                </td>
                                <td class="py-3 text-end">
                                    <span class="fw-bold text-danger fs-6">
                                        -{{ $monedaSimbolo }} {{ number_format($g->monto, 2) }}
                                    </span>
                                </td>
                                <td class="py-3">
                                    <span class="small text-muted">
                                        <i class="bi bi-person me-1"></i>{{ $g->usuario->name ?? 'Usuario' }}
                                    </span>
                                </td>
                                <td class="pe-3 pe-md-4 py-3 text-center">
                                    <button type="button"
                                            class="btn btn-outline-danger btn-sm rounded-3"
                                            data-id="{{ $g->id }}"
                                            data-desc="{{ $g->descripcion }}"
                                            data-monto="{{ $monedaSimbolo }} {{ number_format($g->monto, 2) }}"
                                            onclick="confirmarEliminarGastoBtn(this)"
                                            title="Eliminar gasto">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                    <form id="formEliminarGasto{{ $g->id }}" action="{{ route('finanzas.gastos.destroy', $g->id) }}" method="POST" class="d-none">
                                        @csrf
                                        @method('DELETE')
                                    </form>
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="8" class="text-center py-5 text-muted">
                                    <div class="py-3">
                                        <i class="bi bi-inbox fs-1 text-muted opacity-50 d-block mb-2"></i>
                                        <span class="fw-semibold">No se encontraron gastos en el período seleccionado</span>
                                        <p class="small text-muted mb-0">Usa el botón "Nuevo Gasto" para registrar compras de insumos, fletes o servicios.</p>
                                    </div>
                                </td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if($gastos->hasPages())
                <div class="card-footer bg-white border-0 py-3 px-4">
                    {{ $gastos->links() }}
                </div>
                @endif
            </div>
        </div>

        <!-- ======================================================== -->
        <!-- PESTAÑA 2: GASTOS FIJOS Y BÁSICOS DEL MES                -->
        <!-- ======================================================== -->
        <div class="tab-pane fade {{ $tabActiva === 'fijos' ? 'show active' : '' }}" id="tab-pane-fijos" role="tabpanel">
            <!-- Barra superior de Gastos Fijos (Selector de Mes & Botones) -->
            <div class="card border-0 shadow-sm rounded-4 mb-4 bg-white">
                <div class="card-body p-3 p-md-4">
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
                        <div class="d-flex align-items-center gap-2">
                            <label class="small fw-bold text-muted text-uppercase mb-0"><i class="bi bi-calendar3 me-1"></i>Mes a Revisar:</label>
                            <input type="month" id="inputSelectorMesFijo" class="form-control form-control-sm fw-bold border-1 text-primary" style="width: 170px;" value="{{ $mesFijo }}" onchange="cambiarMesFijo(this.value)">
                        </div>
                        <div class="d-flex gap-2">
                            <button type="button" class="btn btn-outline-primary btn-sm fw-bold" onclick="abrirModalNuevaPlantilla()">
                                <i class="bi bi-plus-circle me-1"></i> Crear Plantilla Fija
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- KPIs de Gastos Fijos -->
            <div class="row g-3 mb-4">
                <div class="col-6 col-lg-3">
                    <div class="card border-0 shadow-sm rounded-4 h-100 p-3 bg-white">
                        <span class="text-muted small fw-semibold text-uppercase">Total Fijo Estimado</span>
                        <h3 class="fw-bold text-dark mb-1 fs-4">{{ $monedaSimbolo }} {{ number_format($totalEstimadoFijos, 2) }}</h3>
                        <span class="text-muted small">Presupuesto mensual fijo</span>
                    </div>
                </div>
                <div class="col-6 col-lg-3">
                    <div class="card border-0 shadow-sm rounded-4 h-100 p-3 bg-white">
                        <span class="text-muted small fw-semibold text-uppercase">Pagado este Mes</span>
                        <h3 class="fw-bold text-success mb-1 fs-4">{{ $monedaSimbolo }} {{ number_format($totalPagadoFijos, 2) }}</h3>
                        <span class="text-muted small">{{ $conteoPagadosFijos }} servicio(s) pagados</span>
                    </div>
                </div>
                <div class="col-6 col-lg-3">
                    <div class="card border-0 shadow-sm rounded-4 h-100 p-3 bg-white">
                        <span class="text-muted small fw-semibold text-uppercase">Pendientes / Por Vencer</span>
                        <h3 class="fw-bold text-warning mb-1 fs-4">{{ $conteoPendientesFijos }}</h3>
                        <span class="text-muted small">Servicios pendientes del mes</span>
                    </div>
                </div>
                <div class="col-6 col-lg-3">
                    <div class="card border-0 shadow-sm rounded-4 h-100 p-3 bg-white">
                        <span class="text-muted small fw-semibold text-uppercase">Cumplimiento</span>
                        @php
                            $totalPlantillasActivas = collect($checklistFijos)->filter(fn($it) => (bool) $it['plantilla']->activo)->count();
                            $pct = $totalPlantillasActivas > 0 ? round(($conteoPagadosFijos / $totalPlantillasActivas) * 100) : 0;
                        @endphp
                        <h3 class="fw-bold text-primary mb-1 fs-4">{{ $pct }}%</h3>
                        <span class="text-muted small">{{ $conteoPagadosFijos }} de {{ $totalPlantillasActivas }} completados</span>
                    </div>
                </div>
            </div>

            <!-- CHECKLIST DE PLANTILLAS DE GASTOS FIJOS -->
            <div class="card border-0 shadow-sm rounded-4 bg-white overflow-hidden">
                <div class="card-header bg-white border-0 py-3 px-4 d-flex justify-content-between align-items-center">
                    <h5 class="fw-bold mb-0 text-dark fs-6 fs-md-5">
                        <i class="bi bi-check2-square text-success me-2"></i>Checklist Mensual de Servicios Básicos y Fijos
                    </h5>
                    <span class="badge bg-light text-muted border px-2 py-1 small">
                        Período: {{ \Carbon\Carbon::parse($mesFijo . '-01')->translatedFormat('F Y') }}
                    </span>
                </div>

                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0 text-nowrap">
                        <thead class="table-light text-muted small text-uppercase">
                            <tr>
                                <th class="ps-4 py-3">Servicio / Gasto Fijo</th>
                                <th class="py-3">Categoría</th>
                                <th class="py-3 text-center">Vencimiento</th>
                                <th class="py-3 text-end">Monto Estimado</th>
                                <th class="py-3 text-center">Estado del Mes</th>
                                <th class="py-3">Detalle del Pago Real</th>
                                <th class="pe-4 py-3 text-end">Acción</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($checklistFijos as $item)
                            @php
                                $p = $item['plantilla'];
                                $gasto = $item['gasto'];
                                $estado = $item['estado'];
                            @endphp
                            <tr class="{{ !$p->activo ? 'opacity-50 bg-light' : '' }}">
                                <td class="ps-4 py-3">
                                    <div class="fw-bold text-dark">{{ $p->nombre }}</div>
                                    @if($p->observacion)
                                        <small class="text-muted">{{ $p->observacion }}</small>
                                    @endif
                                    @if(!$p->activo)
                                        <span class="badge bg-secondary-subtle text-secondary border small">Inactivo</span>
                                    @endif
                                </td>
                                <td class="py-3">
                                    <span class="badge rounded-pill px-2.5 py-1.5 fw-semibold" style="background-color: {{ $p->categoria->color ?? '#475569' }}15; color: {{ $p->categoria->color ?? '#475569' }}; border: 1px solid {{ $p->categoria->color ?? '#475569' }}30;">
                                        <i class="bi {{ $p->categoria->icono ?? 'bi-tag' }} me-1"></i>
                                        {{ $p->categoria->nombre ?? 'General' }}
                                    </span>
                                </td>
                                <td class="py-3 text-center">
                                    <span class="badge bg-light text-dark border px-2 py-1">
                                        Día {{ $p->dia_vencimiento }}
                                    </span>
                                </td>
                                <td class="py-3 text-end fw-bold text-dark">
                                    {{ $monedaSimbolo }} {{ number_format($p->monto_estimado, 2) }}
                                </td>
                                <td class="py-3 text-center">
                                    @if($estado === 'pagado')
                                        <span class="badge bg-success bg-opacity-15 text-success border border-success border-opacity-25 rounded-pill px-3 py-1.5 fw-bold">
                                            <i class="bi bi-check-circle-fill me-1"></i> PAGADO
                                        </span>
                                    @elseif($estado === 'vencido')
                                        <span class="badge bg-danger bg-opacity-15 text-danger border border-danger border-opacity-25 rounded-pill px-3 py-1.5 fw-bold">
                                            <i class="bi bi-exclamation-octagon-fill me-1"></i> VENCIDO
                                        </span>
                                    @else
                                        <span class="badge bg-warning bg-opacity-15 text-warning-emphasis border border-warning border-opacity-25 rounded-pill px-3 py-1.5 fw-bold">
                                            <i class="bi bi-hourglass-split me-1"></i> PENDIENTE
                                        </span>
                                    @endif
                                </td>
                                <td class="py-3">
                                    @if($gasto)
                                        <div class="small">
                                            <strong>{{ $monedaSimbolo }} {{ number_format($gasto->monto, 2) }}</strong>
                                            <span class="text-muted">el {{ $gasto->fecha->format('d/m/Y') }}</span>
                                        </div>
                                        <div class="small text-muted">
                                            <span>Origen: <strong>{{ ucfirst($gasto->origen_pago) }}</strong></span>
                                            @if($gasto->nro_comprobante)
                                                &bull; Comp: <strong>{{ $gasto->nro_comprobante }}</strong>
                                            @endif
                                        </div>
                                    @else
                                        <span class="text-muted small fst-italic">Aún no registrado en {{ \Carbon\Carbon::parse($mesFijo . '-01')->translatedFormat('F') }}</span>
                                    @endif
                                </td>
                                <td class="pe-4 py-3 text-end">
                                    <div class="btn-group btn-group-sm">
                                        @if(!$gasto && $p->activo)
                                            <button type="button" class="btn btn-success fw-bold px-2.5" onclick="abrirModalPagarFijo({{ $p->id }}, '{{ addslashes($p->nombre) }}', {{ $p->monto_estimado }}, '{{ $p->origen_pago_habitual }}')">
                                                <i class="bi bi-check2-circle me-1"></i> Marcar Pagado
                                            </button>
                                        @endif
                                        <button type="button" class="btn btn-outline-secondary" onclick="abrirModalEditarPlantilla({{ json_encode($p) }})" title="Editar plantilla">
                                            <i class="bi bi-pencil"></i>
                                        </button>
                                        <button type="button" class="btn btn-outline-dark" onclick="document.getElementById('formTogglePlantilla{{ $p->id }}').submit()" title="{{ $p->activo ? 'Desactivar' : 'Activar' }}">
                                            <i class="bi {{ $p->activo ? 'bi-toggle-on text-success' : 'bi-toggle-off text-muted' }}"></i>
                                        </button>
                                    </div>
                                    <form id="formTogglePlantilla{{ $p->id }}" action="{{ route('finanzas.gastosfijos.toggle', $p->id) }}" method="POST" class="d-none">
                                        @csrf
                                    </form>
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="7" class="text-center py-5 text-muted">
                                    <i class="bi bi-calendar-x fs-1 opacity-50 d-block mb-2"></i>
                                    <strong>No hay plantillas de gastos fijos configuradas</strong>
                                    <p class="small text-muted mt-1">Crea plantillas fijas para Alquiler, Luz, Agua, Internet o Servicios periódicos para llevar un control mes a mes.</p>
                                    <button type="button" class="btn btn-primary btn-sm fw-bold mt-2" onclick="abrirModalNuevaPlantilla()">
                                        <i class="bi bi-plus-circle me-1"></i> Crear Primera Plantilla Fija
                                    </button>
                                </td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- ============================================================ -->
<!-- MODAL: REGISTRAR GASTO OPERATIVO GENERAL                     -->
<!-- ============================================================ -->
<div class="modal fade" id="modalNuevoGasto" tabindex="-1" aria-labelledby="modalNuevoGastoLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <div>
                    <h5 class="modal-title" id="modalNuevoGastoLabel"><i class="bi bi-receipt-cutoff me-2"></i>Registrar Gasto Operativo</h5>
                    <small>Egreso real que afecta finanzas</small>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>

            <form action="{{ route('finanzas.gastos.store') }}" method="POST">
                @csrf
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-12 col-sm-6">
                            <label class="form-label small fw-semibold text-dark mb-1">Fecha del Gasto <span class="text-danger">*</span></label>
                            <input type="date" name="fecha" class="form-control rounded-3" value="{{ now()->format('Y-m-d') }}" required>
                        </div>
                        <div class="col-12 col-sm-6">
                            <label class="form-label small fw-semibold text-dark mb-1">Categoría <span class="text-danger">*</span></label>
                            <select name="categoria_gasto_id" class="form-select rounded-3" required>
                                <option value="">-- Seleccionar --</option>
                                @foreach($categorias as $cat)
                                    <option value="{{ $cat->id }}">{{ $cat->nombre }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-semibold text-dark mb-1">Descripción del Concepto <span class="text-danger">*</span></label>
                            <input type="text" name="descripcion" class="form-control rounded-3" placeholder="Ej: Flete entrega cliente López o Compra cinta embalaje" required>
                        </div>
                        <div class="col-12 col-sm-6">
                            <label class="form-label small fw-semibold text-dark mb-1">Monto ({{ $monedaSimbolo }}) <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text bg-light fw-bold text-danger">{{ $monedaSimbolo }}</span>
                                <input type="number" step="0.01" min="0.01" name="monto" class="form-control rounded-end-3 fw-bold" placeholder="0.00" required>
                            </div>
                        </div>
                        <div class="col-12 col-sm-6">
                            <label class="form-label small fw-semibold text-dark mb-1">Origen de los Fondos <span class="text-danger">*</span></label>
                            <select name="origen_pago" id="origenPagoSelect" class="form-select rounded-3" required onchange="toggleOrigenHelp(this.value)">
                                <option value="gaveta" {{ $turnoActivo ? 'selected' : '' }}>
                                    Gaveta de Efectivo {{ $turnoActivo ? '(Turno #' . $turnoActivo->id . ' Abierto)' : '(Sin turno abierto)' }}
                                </option>
                                <option value="caja_chica">Caja Chica (Saldo: {{ $monedaSimbolo }} {{ number_format($saldoCajaChica, 2) }})</option>
                                <option value="banco_qr">Banco / QR / Transferencia</option>
                                <option value="gerencia">Aporte Gerencia</option>
                            </select>
                            <div id="helpGaveta" class="form-text small text-warning {{ $turnoActivo ? '' : 'd-none' }}">
                                <i class="bi bi-info-circle me-1"></i>Se registrará un egreso en la gaveta activa {{ $turnoActivo ? '#' . $turnoActivo->id : '' }} y se descontará del efectivo esperado.
                            </div>
                            <div id="helpCajaChica" class="form-text small text-success d-none">
                                <i class="bi bi-piggy-bank me-1"></i>Se descontará directamente del saldo de Caja Chica ({{ $monedaSimbolo }} {{ number_format($saldoCajaChica, 2) }}).
                            </div>
                        </div>
                        <div class="col-12 col-sm-6">
                            <label class="form-label small fw-semibold text-dark mb-1">N° Comprobante / Recibo</label>
                            <input type="text" name="nro_comprobante" class="form-control rounded-3" placeholder="FAC-1234 o Recibo #">
                        </div>
                        <div class="col-12 col-sm-6">
                            <label class="form-label small fw-semibold text-dark mb-1">Observación</label>
                            <input type="text" name="observacion" class="form-control rounded-3" placeholder="Detalle extra opcional">
                        </div>
                    </div>
                </div>
                <div class="modal-footer justify-content-between">
                    <button type="button" class="btn btn-modal-cancel" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-primary fw-bold px-4">
                        <i class="bi bi-check-lg me-1"></i> Guardar Gasto
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- ============================================================ -->
<!-- MODAL: MARCAR GASTO FIJO COMO PAGADO                         -->
<!-- ============================================================ -->
<div class="modal fade" id="modalPagarGastoFijo" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <div>
                    <h5 class="modal-title"><i class="bi bi-cash-coin me-2"></i>Registrar Pago de Gasto Fijo</h5>
                    <small id="modalPagarFijoSubtitulo">Servicio mensual</small>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <form id="formPagarGastoFijo" method="POST" action="">
                @csrf
                <div class="modal-body">
                    <div class="row g-3">
                        @php
                            $fechaPagoFijoDefault = ($mesFijo === now()->format('Y-m'))
                                ? now()->format('Y-m-d')
                                : \Carbon\Carbon::parse($mesFijo . '-01')->endOfMonth()->format('Y-m-d');
                        @endphp
                        <div class="col-12 col-sm-6">
                            <label class="form-label small fw-semibold text-dark mb-1">Fecha del Pago *</label>
                            <input type="date" name="fecha" id="inputPagarFechaFijo" class="form-control rounded-3" value="{{ $fechaPagoFijoDefault }}" required>
                        </div>
                        <div class="col-12 col-sm-6">
                            <label class="form-label small fw-semibold text-dark mb-1">Monto Pagado Real ({{ $monedaSimbolo }}) *</label>
                            <div class="input-group">
                                <span class="input-group-text bg-light fw-bold text-success">{{ $monedaSimbolo }}</span>
                                <input type="number" step="0.01" min="0.01" name="monto" id="inputPagarMontoFijo" class="form-control rounded-end-3 fw-bold" required>
                            </div>
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-semibold text-dark mb-1">Origen del Dinero *</label>
                            <select name="origen_pago" id="selectPagarOrigenFijo" class="form-select rounded-3" required>
                                <option value="gaveta">Gaveta de Efectivo (Turno activo)</option>
                                <option value="caja_chica">Caja Chica (Saldo: {{ $monedaSimbolo }} {{ number_format($saldoCajaChica, 2) }})</option>
                                <option value="banco_qr">Banco / Transferencia / QR</option>
                                <option value="gerencia">Aporte Gerencia</option>
                            </select>
                        </div>
                        <div class="col-12 col-sm-6">
                            <label class="form-label small fw-semibold text-dark mb-1">N° Factura / Recibo</label>
                            <input type="text" name="nro_comprobante" class="form-control rounded-3" placeholder="FAC-00192">
                        </div>
                        <div class="col-12 col-sm-6">
                            <label class="form-label small fw-semibold text-dark mb-1">Observación</label>
                            <input type="text" name="observacion" class="form-control rounded-3" placeholder="Notas adicionales">
                        </div>
                    </div>
                </div>
                <div class="modal-footer justify-content-between">
                    <button type="button" class="btn btn-modal-cancel" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-primary fw-bold px-4">
                        <i class="bi bi-check-circle me-1"></i> Confirmar Pago
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- ============================================================ -->
<!-- MODAL: CREAR / EDITAR PLANTILLA DE GASTO FIJO                -->
<!-- ============================================================ -->
<div class="modal fade" id="modalPlantillaGastoFijo" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <div>
                    <h5 class="modal-title" id="modalPlantillaTitulo"><i class="bi bi-gear-wide-connected me-2"></i>Plantilla de Gasto Fijo</h5>
                    <small>Servicio recurrente mensual</small>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <form id="formPlantillaGastoFijo" method="POST" action="{{ route('finanzas.gastosfijos.store') }}">
                @csrf
                <div id="methodFieldPlantilla"></div>
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-12">
                            <label class="form-label small fw-semibold text-dark mb-1">Nombre del Servicio / Gasto *</label>
                            <input type="text" name="nombre" id="inputPlantillaNombre" class="form-control rounded-3" placeholder="Ej: Alquiler Tienda Central, Luz CRE, Agua SAGUAPAC..." required>
                        </div>
                        <div class="col-12 col-sm-6">
                            <label class="form-label small fw-semibold text-dark mb-1">Categoría *</label>
                            <select name="categoria_gasto_id" id="selectPlantillaCategoria" class="form-select rounded-3" required>
                                <option value="">-- Seleccionar --</option>
                                @foreach($categorias as $cat)
                                    <option value="{{ $cat->id }}">{{ $cat->nombre }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-12 col-sm-6">
                            <label class="form-label small fw-semibold text-dark mb-1">Monto Estimado ({{ $monedaSimbolo }}) *</label>
                            <input type="number" step="0.01" min="0" name="monto_estimado" id="inputPlantillaMonto" class="form-control rounded-3 fw-bold" placeholder="0.00" required>
                        </div>
                        <div class="col-12 col-sm-6">
                            <label class="form-label small fw-semibold text-dark mb-1">Día Vencimiento (1 al 31) *</label>
                            <input type="number" min="1" max="31" name="dia_vencimiento" id="inputPlantillaDia" class="form-control rounded-3 text-center fw-bold" value="5" required>
                        </div>
                        <div class="col-12 col-sm-6">
                            <label class="form-label small fw-semibold text-dark mb-1">Origen Habitual de Pago *</label>
                            <select name="origen_pago_habitual" id="selectPlantillaOrigen" class="form-select rounded-3" required>
                                <option value="banco_qr">Banco / QR / Transferencia</option>
                                <option value="gaveta">Gaveta de Efectivo</option>
                                <option value="caja_chica">Caja Chica</option>
                                <option value="gerencia">Gerencia</option>
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-semibold text-dark mb-1">Observación</label>
                            <input type="text" name="observacion" id="inputPlantillaObs" class="form-control rounded-3" placeholder="Nro de medidor, código de cliente o notas">
                        </div>
                    </div>
                </div>
                <div class="modal-footer justify-content-between">
                    <button type="button" class="btn btn-modal-cancel" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-primary fw-bold px-4" id="btnGuardarPlantilla">
                        <i class="bi bi-save me-1"></i> Guardar Plantilla
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function cambiarMesFijo(mes) {
    const url = new URL(window.location.href);
    url.searchParams.set('mes_fijo', mes);
    url.searchParams.set('tab', 'fijos');
    window.location.href = url.toString();
}

function abrirModalPagarFijo(id, nombre, montoEstimado, origenHabitual) {
    const form = document.getElementById('formPagarGastoFijo');
    form.action = `/finanzas/gastos-fijos/${id}/pagar`;
    document.getElementById('modalPagarFijoSubtitulo').textContent = nombre;
    document.getElementById('inputPagarMontoFijo').value = Number(montoEstimado).toFixed(2);
    const fechaInput = document.getElementById('inputPagarFechaFijo');
    if (fechaInput) fechaInput.value = "{{ $fechaPagoFijoDefault }}";
    if (origenHabitual) {
        document.getElementById('selectPagarOrigenFijo').value = origenHabitual;
    }
    const modal = new bootstrap.Modal(document.getElementById('modalPagarGastoFijo'));
    modal.show();
}

function abrirModalNuevaPlantilla() {
    const form = document.getElementById('formPlantillaGastoFijo');
    form.action = "{{ route('finanzas.gastosfijos.store') }}";
    document.getElementById('methodFieldPlantilla').innerHTML = '';
    document.getElementById('modalPlantillaTitulo').textContent = 'Nueva Plantilla de Gasto Fijo';
    document.getElementById('inputPlantillaNombre').value = '';
    document.getElementById('selectPlantillaCategoria').value = '';
    document.getElementById('inputPlantillaMonto').value = '0.00';
    document.getElementById('inputPlantillaDia').value = '5';
    document.getElementById('selectPlantillaOrigen').value = 'banco_qr';
    document.getElementById('inputPlantillaObs').value = '';
    document.getElementById('btnGuardarPlantilla').innerHTML = '<i class="bi bi-save me-1"></i> Guardar Plantilla';
    const modal = new bootstrap.Modal(document.getElementById('modalPlantillaGastoFijo'));
    modal.show();
}

function abrirModalEditarPlantilla(p) {
    const form = document.getElementById('formPlantillaGastoFijo');
    form.action = `/finanzas/gastos-fijos/${p.id}`;
    document.getElementById('methodFieldPlantilla').innerHTML = '@method("PUT")';
    document.getElementById('modalPlantillaTitulo').textContent = 'Editar Plantilla: ' + p.nombre;
    document.getElementById('inputPlantillaNombre').value = p.nombre;
    document.getElementById('selectPlantillaCategoria').value = p.categoria_gasto_id;
    document.getElementById('inputPlantillaMonto').value = Number(p.monto_estimado).toFixed(2);
    document.getElementById('inputPlantillaDia').value = p.dia_vencimiento;
    document.getElementById('selectPlantillaOrigen').value = p.origen_pago_habitual || 'banco_qr';
    document.getElementById('inputPlantillaObs').value = p.observacion || '';
    document.getElementById('btnGuardarPlantilla').innerHTML = '<i class="bi bi-check-lg me-1"></i> Actualizar Plantilla';
    const modal = new bootstrap.Modal(document.getElementById('modalPlantillaGastoFijo'));
    modal.show();
}

function toggleOrigenHelp(origen) {
    const helpGaveta = document.getElementById('helpGaveta');
    const helpCajaChica = document.getElementById('helpCajaChica');
    if (helpGaveta) helpGaveta.classList.toggle('d-none', origen !== 'gaveta');
    if (helpCajaChica) helpCajaChica.classList.toggle('d-none', origen !== 'caja_chica');
}

function confirmarEliminarGastoBtn(btn) {
    const id = btn.getAttribute('data-id');
    const descripcion = btn.getAttribute('data-desc') || '';
    const monto = btn.getAttribute('data-monto') || '';
    if (typeof window.mostrarModalConfirmacion === 'function') {
        window.mostrarModalConfirmacion({
            title: '¿Eliminar este gasto?',
            text: `Se revertirá el gasto de ${monto} por "${descripcion}". Si provino de gaveta abierta o caja chica, se devolverá el saldo correspondiente.`,
            icon: 'danger',
            danger: true,
            confirmText: 'Sí, eliminar'
        }).then(ok => {
            if (ok) {
                document.getElementById('formEliminarGasto' + id).submit();
            }
        });
    } else if (confirm(`¿Seguro que deseas eliminar el gasto "${descripcion}" por ${monto}?`)) {
        document.getElementById('formEliminarGasto' + id).submit();
    }
}
</script>
@endsection
