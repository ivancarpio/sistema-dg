@extends('layouts.app')

@section('content')
<div class="container-fluid px-3 px-md-4 py-3">

    <!-- ============================================================ -->
    <!-- ENCABEZADO PRINCIPAL                                         -->
    <!-- ============================================================ -->
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-3 mb-3">
        <div class="d-flex align-items-center gap-3">
            <div class="p-3 bg-success bg-opacity-10 text-success rounded-4 border border-success border-opacity-20 shadow-sm">
                <i class="bi bi-file-earmark-spreadsheet-fill fs-2"></i>
            </div>
            <div>
                <div class="d-flex align-items-center gap-2">
                    <h1 class="h3 fw-bold text-dark mb-0">Planilla de Sueldos &bull; {{ $nombreMes }} {{ $anio }}</h1>
                    @if($planilla && $planilla->esCerrada())
                        <span class="badge bg-dark rounded-pill px-2.5 py-1 small fw-bold">
                            <i class="bi bi-lock-fill me-1"></i> Cerrada
                        </span>
                    @else
                        <span class="badge bg-warning bg-opacity-10 text-warning border border-warning rounded-pill px-2.5 py-1 small fw-bold">
                            <i class="bi bi-pencil-fill me-1"></i> En Curso
                        </span>
                    @endif
                </div>
                <p class="text-muted small mb-0">Liquidación mensual de personal, integración con gastos y boletas oficiales de pago</p>
            </div>
        </div>

        <div class="d-flex flex-wrap gap-2 w-100 w-md-auto justify-content-start justify-content-md-end">
            <a href="{{ route('rrhh.movimientos.index', ['periodo' => $periodoMes]) }}" class="btn btn-outline-primary d-inline-flex align-items-center gap-2 px-3 py-2 rounded-3 shadow-sm fw-semibold">
                <i class="bi bi-clock-history"></i>
                <span>Novedades del Mes</span>
            </a>

            @if(!$planilla || !$planilla->esCerrada())
                <form action="{{ route('rrhh.planillas.generar') }}" method="POST" class="d-inline">
                    @csrf
                    <input type="hidden" name="periodo" value="{{ $periodoMes }}">
                    <button type="submit" class="btn btn-primary d-inline-flex align-items-center gap-2 px-3 py-2 rounded-3 shadow-sm fw-bold">
                        <i class="bi bi-arrow-repeat"></i>
                        <span>{{ $planilla ? 'Recalcular Planilla' : 'Generar Planilla' }}</span>
                    </button>
                </form>
            @endif

            @if($planilla && !$planilla->esCerrada())
                <form action="{{ route('rrhh.planillas.cerrar', $planilla->id) }}" method="POST" class="d-inline" onsubmit="return confirm('¿Seguro que deseas cerrar oficialmente la planilla de {{ $nombreMes }} {{ $anio }}? Una vez cerrada, no se podrán añadir ni modificar sueldos.')">
                    @csrf
                    <button type="submit" class="btn btn-dark d-inline-flex align-items-center gap-2 px-3 py-2 rounded-3 shadow-sm fw-semibold">
                        <i class="bi bi-lock"></i>
                        <span>Cerrar Planilla</span>
                    </button>
                </form>
            @endif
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
    @if(session('warning'))
        <div class="alert alert-warning alert-dismissible fade show rounded-3 border-0 shadow-sm d-flex align-items-center gap-2 mb-3" role="alert">
            <i class="bi bi-exclamation-triangle-fill fs-5 text-warning"></i>
            <div class="flex-grow-1">{{ session('warning') }}</div>
            <form action="{{ route('rrhh.planillas.cerrar', $planilla->id ?? 0) }}" method="POST" class="ms-2">
                @csrf
                <input type="hidden" name="forzar_cierre" value="1">
                <button type="submit" class="btn btn-sm btn-dark fw-bold rounded-2">Confirmar Cierre Forzado</button>
            </form>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    <!-- Selector de Período Toolbar -->
    <div class="card border-0 shadow-sm rounded-4 p-3 mb-4 bg-white">
        <form method="GET" action="{{ route('rrhh.planillas.index') }}" class="row g-2 align-items-center">
            <div class="col-12 col-md-4">
                <div class="input-group">
                    <span class="input-group-text bg-light border-end-0 text-muted rounded-start-3">
                        <i class="bi bi-calendar-month"></i>
                    </span>
                    <input type="month" name="periodo" value="{{ $periodoMes }}" class="form-control bg-light border-start-0 rounded-end-3 fw-bold text-dark" onchange="this.form.submit()">
                </div>
            </div>
            <div class="col-12 col-md-8 text-md-end text-muted small">
                @if($empleadosFaltantes > 0)
                    <span class="text-warning fw-semibold">
                        <i class="bi bi-info-circle-fill me-1"></i> Hay {{ $empleadosFaltantes }} colaborador(es) activo(s) pendiente(s) de incluir en esta nómina. Presiona <strong>"Recalcular Planilla"</strong>.
                    </span>
                @else
                    <span class="text-success fw-semibold">
                        <i class="bi bi-check-circle-fill me-1"></i> Todos los colaboradores activos están registrados en la planilla.
                    </span>
                @endif
            </div>
        </form>
    </div>

    <!-- ============================================================ -->
    <!-- KPIS DE LIQUIDACIÓN SALARIAL                                 -->
    <!-- ============================================================ -->
    <div class="row g-3 mb-4">
        <div class="col-6 col-lg-3">
            <div class="card border-0 shadow-sm rounded-4 h-100 p-3 bg-white">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="text-muted small fw-semibold text-uppercase">Sueldos Base</span>
                    <i class="bi bi-building text-secondary fs-5"></i>
                </div>
                <h3 class="fw-bold text-dark mb-1 fs-4 fs-md-3">{{ $monedaSimbolo }} {{ number_format($totalSueldosBase, 2) }}</h3>
                <span class="text-muted small">{{ $totalEmpleados }} colaboradores en planilla</span>
            </div>
        </div>

        <div class="col-6 col-lg-3">
            <div class="card border-0 shadow-sm rounded-4 h-100 p-3 bg-white">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="text-muted small fw-semibold text-uppercase">Bonos (+)</span>
                    <i class="bi bi-gift text-success fs-5"></i>
                </div>
                <h3 class="fw-bold text-success mb-1 fs-4 fs-md-3">+ {{ $monedaSimbolo }} {{ number_format($totalBonos, 2) }}</h3>
                <span class="text-muted small">Premios y comisiones sumadas</span>
            </div>
        </div>

        <div class="col-6 col-lg-3">
            <div class="card border-0 shadow-sm rounded-4 h-100 p-3 bg-white">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="text-muted small fw-semibold text-uppercase">Deducciones (-)</span>
                    <i class="bi bi-dash-circle text-danger fs-5"></i>
                </div>
                <h3 class="fw-bold text-danger mb-1 fs-4 fs-md-3">- {{ $monedaSimbolo }} {{ number_format($totalDescuentos + $totalAdelantos, 2) }}</h3>
                <div class="text-muted small">Adelantos: {{ $monedaSimbolo }} {{ number_format($totalAdelantos, 2) }} | Desc.: {{ $monedaSimbolo }} {{ number_format($totalDescuentos, 2) }}</div>
            </div>
        </div>

        <div class="col-6 col-lg-3">
            <div class="card border-0 shadow-sm rounded-4 h-100 p-3 bg-white" style="border-left: 4px solid #10b981 !important;">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="text-success small fw-bold text-uppercase">Líquido Pagable</span>
                    <span class="badge bg-success bg-opacity-10 text-success rounded-pill px-2 py-1 small">{{ $totalPagados }}/{{ $totalEmpleados }} pagados</span>
                </div>
                <h3 class="fw-bold text-success mb-1 fs-4 fs-md-3">{{ $monedaSimbolo }} {{ number_format($totalLiquidoPagable, 2) }}</h3>
                <span class="text-muted small">{{ $totalPendientes }} colaborador(es) por pagar</span>
            </div>
        </div>
    </div>

    <!-- ============================================================ -->
    <!-- TABLA DE DETALLES DE PLANILLA                                -->
    <!-- ============================================================ -->
    <div class="card border-0 shadow-sm rounded-4 overflow-hidden bg-white">
        <div class="card-header bg-white border-0 py-3 px-3.5 d-flex justify-content-between align-items-center">
            <h5 class="fw-bold text-dark mb-0">Detalle Individual por Colaborador</h5>
            <small class="text-muted">Cálculo: Sueldo Base + Bonos &minus; Descuentos &minus; Adelantos = <strong>Líquido Pagable</strong></small>
        </div>

        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light text-muted small text-uppercase">
                    <tr>
                        <th class="ps-3 py-3">Colaborador</th>
                        <th class="py-3 text-end">Sueldo Base</th>
                        <th class="py-3 text-end text-success">Bonos (+)</th>
                        <th class="py-3 text-end text-danger">Descuentos (&minus;)</th>
                        <th class="py-3 text-end text-warning">Adelantos (&minus;)</th>
                        <th class="py-3 text-end fw-bold">Líquido Pagable</th>
                        <th class="py-3 text-center">Estado de Pago</th>
                        <th class="py-3">Canal de Pago</th>
                        <th class="pe-3 py-3 text-end">Acciones</th>
                    </tr>
                </thead>
                <tbody class="border-top-0">
                    @forelse($detalles as $det)
                    <tr>
                        <td class="ps-3 py-3">
                            <div class="fw-bold text-dark">{{ $det->empleado->nombre_completo ?? 'Empleado eliminado' }}</div>
                            <small class="text-muted">{{ $det->empleado->cargo ?? '' }} &bull; CI: {{ $det->empleado->ci ?: '-' }}</small>
                        </td>
                        <td class="py-3 text-end">
                            <span class="fw-semibold text-dark">{{ $monedaSimbolo }} {{ number_format($det->sueldo_base, 2) }}</span>
                        </td>
                        <td class="py-3 text-end">
                            <span class="fw-semibold text-success">{{ $det->total_bonos > 0 ? '+ ' . $monedaSimbolo . ' ' . number_format($det->total_bonos, 2) : '0.00' }}</span>
                        </td>
                        <td class="py-3 text-end">
                            <span class="fw-semibold text-danger">{{ $det->total_descuentos > 0 ? '- ' . $monedaSimbolo . ' ' . number_format($det->total_descuentos, 2) : '0.00' }}</span>
                        </td>
                        <td class="py-3 text-end">
                            <span class="fw-semibold text-warning">{{ $det->total_adelantos > 0 ? '- ' . $monedaSimbolo . ' ' . number_format($det->total_adelantos, 2) : '0.00' }}</span>
                        </td>
                        <td class="py-3 text-end">
                            <span class="fw-bold fs-6 text-primary">{{ $monedaSimbolo }} {{ number_format($det->liquido_pagable, 2) }}</span>
                        </td>
                        <td class="py-3 text-center">
                            @if($det->esPagado())
                                <span class="badge bg-success bg-opacity-10 text-success border border-success rounded-pill px-2.5 py-1 small fw-bold">
                                    <i class="bi bi-check-circle-fill me-1"></i> Pagado
                                </span>
                                @if($det->fecha_pago)
                                    <div class="text-muted" style="font-size: 0.78125rem;">{{ $det->fecha_pago->format('d/m/Y') }}</div>
                                @endif
                            @else
                                <span class="badge bg-warning bg-opacity-10 text-warning border border-warning rounded-pill px-2.5 py-1 small fw-bold">
                                    <i class="bi bi-hourglass-split me-1"></i> Pendiente
                                </span>
                            @endif
                        </td>
                        <td class="py-3">
                            @if($det->esPagado() && $det->origen_pago)
                                @php
                                    $origenes = [
                                        'gaveta'     => 'Gaveta Efectivo',
                                        'caja_chica' => 'Caja Chica',
                                        'banco_qr'   => 'Banco / QR',
                                        'gerencia'   => 'Gerencia',
                                    ];
                                @endphp
                                <span class="badge bg-light text-dark border rounded-pill px-2 py-1 small">
                                    {{ $origenes[$det->origen_pago] ?? ucfirst($det->origen_pago) }}
                                </span>
                            @else
                                <span class="text-muted small">&mdash;</span>
                            @endif
                        </td>
                        <td class="pe-3 py-3 text-end">
                            <div class="d-inline-flex gap-1.5">
                                @if(!$det->esPagado() && (!$planilla || !$planilla->esCerrada()))
                                    <button type="button" class="btn btn-sm btn-success fw-bold rounded-3 px-2.5 py-1 d-inline-flex align-items-center gap-1 shadow-sm"
                                            onclick="abrirModalPagarSueldo({{ json_encode($det) }}, {{ json_encode($det->empleado) }})">
                                        <i class="bi bi-cash-coin"></i>
                                        <span>Pagar</span>
                                    </button>
                                @endif
                                <a href="{{ route('rrhh.planillas.boleta', $det->id) }}" target="_blank" class="btn btn-sm btn-outline-secondary rounded-3 px-2.5 py-1 d-inline-flex align-items-center gap-1" title="Ver e imprimir boleta de pago">
                                    <i class="bi bi-printer"></i>
                                    <span>Boleta</span>
                                </a>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="9" class="text-center py-5 text-muted">
                            <i class="bi bi-file-earmark-spreadsheet display-6 opacity-25 d-block mb-2"></i>
                            <span class="fw-semibold">No se ha generado la planilla para el período {{ $nombreMes }} {{ $anio }}.</span>
                            <p class="small text-muted mb-3">Presiona el botón a continuación para compilar la nómina con los colaboradores y sus movimientos.</p>
                            <form action="{{ route('rrhh.planillas.generar') }}" method="POST">
                                @csrf
                                <input type="hidden" name="periodo" value="{{ $periodoMes }}">
                                <button type="submit" class="btn btn-primary rounded-3 px-4 fw-bold">
                                    <i class="bi bi-play-circle-fill me-1.5"></i> Generar Planilla de {{ $nombreMes }} {{ $anio }}
                                </button>
                            </form>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- ============================================================ -->
<!-- MODAL: PAGAR SUELDO (LIQUIDACIÓN INDIVIDUAL)                 -->
<!-- ============================================================ -->
<div class="modal fade" id="modalPagarSueldo" tabindex="-1" aria-labelledby="modalPagarSueldoLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <div class="d-flex align-items-center gap-2">
                    <i class="bi bi-cash-coin fs-5 text-white"></i>
                    <h5 class="modal-title fw-semibold" id="modalPagarSueldoLabel">Liquidar y Pagar Sueldo</h5>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="formPagarSueldo" method="POST">
                @csrf
                <div class="modal-body p-4">
                    <div class="text-center mb-3 pb-3 border-bottom">
                        <small class="text-muted text-uppercase fw-bold">Colaborador a Liquidar</small>
                        <h4 class="fw-bold text-dark mb-1" id="pagar_nombre_empleado">-</h4>
                        <span class="text-secondary small" id="pagar_cargo_empleado">-</span>
                    </div>

                    <!-- Resumen del cálculo salarial -->
                    <div class="bg-light p-3 rounded-3 mb-3 border">
                        <div class="d-flex justify-content-between small text-muted mb-1">
                            <span>Sueldo Base:</span>
                            <span class="fw-semibold text-dark" id="pagar_sueldo_base">-</span>
                        </div>
                        <div class="d-flex justify-content-between small text-success mb-1">
                            <span>(+) Total Bonos / Comisiones:</span>
                            <span class="fw-semibold" id="pagar_bonos">-</span>
                        </div>
                        <div class="d-flex justify-content-between small text-danger mb-1">
                            <span>(&minus;) Total Descuentos:</span>
                            <span class="fw-semibold" id="pagar_descuentos">-</span>
                        </div>
                        <div class="d-flex justify-content-between small text-warning mb-2 pb-2 border-bottom">
                            <span>(&minus;) Adelantos ya entregados:</span>
                            <span class="fw-semibold" id="pagar_adelantos">-</span>
                        </div>
                        <div class="d-flex justify-content-between align-items-center">
                            <span class="fw-bold text-dark">LÍQUIDO A PAGAR:</span>
                            <span class="fs-4 fw-bold text-success" id="pagar_liquido_destacado">-</span>
                        </div>
                    </div>

                    <div class="alert alert-info border-0 rounded-3 p-2.5 small d-flex align-items-center gap-2 mb-3">
                        <i class="bi bi-shield-check fs-5 flex-shrink-0 text-primary"></i>
                        <span><strong>Regla Cero Duplicación:</strong> Solo se descontará y registrará en Gastos Operativos el importe del <strong>Líquido a Pagar</strong>. Los adelantos previos ya fueron contabilizados en su respectiva fecha.</span>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-bold text-dark">Canal de Egreso de Fondos *</label>
                        <select name="origen_pago" class="form-select rounded-3" required>
                            <option value="gaveta" selected>Gaveta de Efectivo (Turno activo de ventas)</option>
                            <option value="caja_chica">Caja Chica (Fondo fijo de oficina)</option>
                            <option value="banco_qr">Banco / Transferencia / QR</option>
                            <option value="gerencia">Gerencia / Fondos Propios</option>
                        </select>
                    </div>

                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label small fw-bold text-dark">Nº Recibo / Cheque</label>
                            <input type="text" name="nro_comprobante" class="form-control rounded-3" placeholder="Ej. REC-0042">
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-bold text-dark">Fecha Liquidación</label>
                            <input type="text" class="form-control rounded-3 bg-light" value="{{ date('d/m/Y') }}" readonly>
                        </div>
                    </div>

                    <div class="mb-0">
                        <label class="form-label small fw-bold text-dark">Nota o Glosa Contable</label>
                        <textarea name="observacion" rows="2" class="form-control rounded-3" placeholder="Detalle adicional del pago"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-modal-cancel" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-primary fw-semibold px-4">Confirmar y Registrar Pago</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function abrirModalPagarSueldo(det, emp) {
    document.getElementById('formPagarSueldo').action = `/rrhh/planillas/detalles/${det.id}/pagar`;
    document.getElementById('pagar_nombre_empleado').innerText = emp.nombre_completo || 'Empleado';
    document.getElementById('pagar_cargo_empleado').innerText = (emp.cargo || '') + (emp.ci ? ` (CI: ${emp.ci})` : '');
    
    let sim = '{{ $monedaSimbolo }}';
    let base = parseFloat(det.sueldo_base || 0).toFixed(2);
    let bonos = parseFloat(det.total_bonos || 0).toFixed(2);
    let desc = parseFloat(det.total_descuentos || 0).toFixed(2);
    let adel = parseFloat(det.total_adelantos || 0).toFixed(2);
    let liq = parseFloat(det.liquido_pagable || 0).toFixed(2);

    document.getElementById('pagar_sueldo_base').innerText = `${sim} ${base}`;
    document.getElementById('pagar_bonos').innerText = `+ ${sim} ${bonos}`;
    document.getElementById('pagar_descuentos').innerText = `- ${sim} ${desc}`;
    document.getElementById('pagar_adelantos').innerText = `- ${sim} ${adel}`;
    document.getElementById('pagar_liquido_destacado').innerText = `${sim} ${liq}`;

    const selOrigen = document.querySelector('#formPagarSueldo select[name="origen_pago"]');
    if (selOrigen) {
        if (parseFloat(liq) <= 0) {
            selOrigen.removeAttribute('required');
        } else {
            selOrigen.setAttribute('required', 'required');
        }
    }

    let modal = new bootstrap.Modal(document.getElementById('modalPagarSueldo'));
    modal.show();
}
</script>
@endsection
