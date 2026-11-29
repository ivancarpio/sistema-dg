@extends('layouts.app')

@section('content')
<div class="container-fluid px-3 px-md-4 py-3">

    <!-- ============================================================ -->
    <!-- ENCABEZADO PRINCIPAL                                         -->
    <!-- ============================================================ -->
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-3 mb-3">
        <div class="d-flex align-items-center gap-3">
            <div class="p-3 bg-warning bg-opacity-10 text-warning rounded-4 border border-warning border-opacity-20 shadow-sm">
                <i class="bi bi-clock-history fs-2 text-warning"></i>
            </div>
            <div>
                <h1 class="h3 fw-bold text-dark mb-1">Novedades y Adelantos de Sueldo</h1>
                <p class="text-muted small mb-0">Adelantos de efectivo (con salida real de caja), bonos por desempeño y descuentos mensuales</p>
            </div>
        </div>

        <div class="d-flex flex-wrap gap-2 w-100 w-md-auto justify-content-start justify-content-md-end">
            <a href="{{ route('rrhh.planillas.index', ['periodo' => $periodo]) }}" class="btn btn-outline-success d-inline-flex align-items-center gap-2 px-3 py-2 rounded-3 shadow-sm fw-semibold">
                <i class="bi bi-file-earmark-spreadsheet"></i>
                <span>Ver Planilla del Mes</span>
            </a>
            <button type="button" class="btn btn-warning text-dark d-inline-flex align-items-center gap-2 px-3 py-2 rounded-3 shadow-sm fw-bold" onclick="abrirModalMovimiento('adelanto')">
                <i class="bi bi-cash-stack"></i>
                <span>+ Nuevo Adelanto</span>
            </button>
            <button type="button" class="btn btn-success d-inline-flex align-items-center gap-2 px-3 py-2 rounded-3 shadow-sm fw-semibold" onclick="abrirModalMovimiento('bono')">
                <i class="bi bi-gift-fill"></i>
                <span>+ Nuevo Bono</span>
            </button>
            <button type="button" class="btn btn-danger d-inline-flex align-items-center gap-2 px-3 py-2 rounded-3 shadow-sm fw-semibold" onclick="abrirModalMovimiento('descuento')">
                <i class="bi bi-dash-circle-fill"></i>
                <span>+ Descuento</span>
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

    @if($planillaCerrada)
        <div class="alert alert-warning border-0 rounded-3 shadow-sm d-flex align-items-center gap-2 mb-3">
            <i class="bi bi-lock-fill fs-5"></i>
            <div><strong>Atención:</strong> La planilla correspondiente al período <strong>{{ $periodo }}</strong> está <span class="badge bg-dark">CERRADA</span>. Los registros existentes se encuentran protegidos y no es posible alterarlos ni registrar nuevos movimientos.</div>
        </div>
    @endif

    <!-- ============================================================ -->
    <!-- KPIS DEL PERÍODO                                             -->
    <!-- ============================================================ -->
    <div class="row g-3 mb-4">
        <div class="col-6 col-lg-3">
            <div class="card border-0 shadow-sm rounded-4 h-100 p-3 bg-white">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="text-muted small fw-semibold text-uppercase">Total Adelantos</span>
                    <i class="bi bi-cash text-warning fs-5"></i>
                </div>
                <h3 class="fw-bold text-warning mb-1 fs-4 fs-md-3">{{ $monedaSimbolo }} {{ number_format($totalAdelantos, 2) }}</h3>
                <span class="text-muted small">Efectivo entregado a cuenta</span>
            </div>
        </div>

        <div class="col-6 col-lg-3">
            <div class="card border-0 shadow-sm rounded-4 h-100 p-3 bg-white">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="text-muted small fw-semibold text-uppercase">Total Bonos</span>
                    <i class="bi bi-gift text-success fs-5"></i>
                </div>
                <h3 class="fw-bold text-success mb-1 fs-4 fs-md-3">{{ $monedaSimbolo }} {{ number_format($totalBonos, 2) }}</h3>
                <span class="text-muted small">Comisiones o premios extraordinarios</span>
            </div>
        </div>

        <div class="col-6 col-lg-3">
            <div class="card border-0 shadow-sm rounded-4 h-100 p-3 bg-white">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="text-muted small fw-semibold text-uppercase">Total Descuentos</span>
                    <i class="bi bi-dash-circle text-danger fs-5"></i>
                </div>
                <h3 class="fw-bold text-danger mb-1 fs-4 fs-md-3">{{ $monedaSimbolo }} {{ number_format($totalDescuentos, 2) }}</h3>
                <span class="text-muted small">Faltas, tardanzas o sanciones</span>
            </div>
        </div>

        <div class="col-6 col-lg-3">
            <div class="card border-0 shadow-sm rounded-4 h-100 p-3 bg-white">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="text-muted small fw-semibold text-uppercase">Total Registros</span>
                    <span class="badge bg-secondary bg-opacity-10 text-secondary rounded-pill px-2 py-1 small">{{ $conteoTotal }} reg.</span>
                </div>
                <h3 class="fw-bold text-dark mb-1 fs-4 fs-md-3">{{ $conteoTotal }}</h3>
                <span class="text-muted small">Movimientos en el mes {{ $periodo }}</span>
            </div>
        </div>
    </div>

    <!-- ============================================================ -->
    <!-- BARRA DE FILTROS                                             -->
    <!-- ============================================================ -->
    <div class="card border-0 shadow-sm rounded-4 p-3 mb-4 bg-white">
        <form method="GET" action="{{ route('rrhh.movimientos.index') }}" class="row g-2 align-items-center">
            <div class="col-12 col-md-3">
                <label class="form-label small fw-bold text-muted mb-1">Período Mensual:</label>
                <input type="month" name="periodo" value="{{ $periodo }}" class="form-control bg-light rounded-3 fw-bold text-dark" onchange="this.form.submit()">
            </div>

            <div class="col-6 col-md-4">
                <label class="form-label small fw-bold text-muted mb-1">Empleado:</label>
                <select name="empleado_id" class="form-select bg-light rounded-3" onchange="this.form.submit()">
                    <option value="todos">Todos los empleados</option>
                    @foreach($empleados as $emp)
                        <option value="{{ $emp->id }}" {{ (string)$empleadoId === (string)$emp->id ? 'selected' : '' }}>{{ $emp->nombre_completo }}</option>
                    @endforeach
                </select>
            </div>

            <div class="col-6 col-md-3">
                <label class="form-label small fw-bold text-muted mb-1">Tipo Movimiento:</label>
                <select name="tipo" class="form-select bg-light rounded-3" onchange="this.form.submit()">
                    <option value="todos" {{ $tipo === 'todos' ? 'selected' : '' }}>Todos los tipos</option>
                    <option value="adelanto" {{ $tipo === 'adelanto' ? 'selected' : '' }}>Solo Adelantos</option>
                    <option value="bono" {{ $tipo === 'bono' ? 'selected' : '' }}>Solo Bonos</option>
                    <option value="descuento" {{ $tipo === 'descuento' ? 'selected' : '' }}>Solo Descuentos</option>
                </select>
            </div>

            <div class="col-12 col-md-2 d-flex align-items-end pt-md-4">
                <button type="submit" class="btn btn-dark w-100 rounded-3 fw-semibold">
                    <i class="bi bi-funnel me-1"></i> Filtrar
                </button>
            </div>
        </form>
    </div>

    <!-- ============================================================ -->
    <!-- TABLA DE MOVIMIENTOS                                         -->
    <!-- ============================================================ -->
    <div class="card border-0 shadow-sm rounded-4 overflow-hidden bg-white">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light text-muted small text-uppercase">
                    <tr>
                        <th class="ps-3 py-3">Fecha</th>
                        <th class="py-3">Empleado</th>
                        <th class="py-3 text-center">Tipo</th>
                        <th class="py-3 text-end">Monto</th>
                        <th class="py-3">Motivo / Justificación</th>
                        <th class="py-3">Canal de Fondos</th>
                        <th class="py-3 text-center">Estado Liquidación</th>
                        <th class="py-3">Registrado Por</th>
                        <th class="pe-3 py-3 text-end">Acciones</th>
                    </tr>
                </thead>
                <tbody class="border-top-0">
                    @forelse($movimientos as $mov)
                    <tr>
                        <td class="ps-3 py-3">
                            <span class="fw-semibold text-dark">{{ $mov->fecha ? $mov->fecha->format('d/m/Y') : '-' }}</span>
                        </td>
                        <td class="py-3">
                            <div class="fw-bold text-dark">{{ $mov->empleado->nombre_completo ?? 'Empleado eliminado' }}</div>
                            <small class="text-muted">{{ $mov->empleado->cargo ?? '' }}</small>
                        </td>
                        <td class="py-3 text-center">
                            @if($mov->tipo === 'adelanto')
                                <span class="badge bg-warning bg-opacity-10 text-warning border border-warning rounded-pill px-2.5 py-1 small fw-bold">
                                    <i class="bi bi-cash-stack me-1"></i> Adelanto
                                </span>
                            @elseif($mov->tipo === 'bono')
                                <span class="badge bg-success bg-opacity-10 text-success border border-success rounded-pill px-2.5 py-1 small fw-bold">
                                    <i class="bi bi-plus-circle me-1"></i> Bono
                                </span>
                            @else
                                <span class="badge bg-danger bg-opacity-10 text-danger border border-danger rounded-pill px-2.5 py-1 small fw-bold">
                                    <i class="bi bi-dash-circle me-1"></i> Descuento
                                </span>
                            @endif
                        </td>
                        <td class="py-3 text-end">
                            <span class="fw-bold fs-6 {{ $mov->tipo === 'bono' ? 'text-success' : ($mov->tipo === 'adelanto' ? 'text-warning' : 'text-danger') }}">
                                {{ $mov->tipo === 'bono' ? '+' : '-' }} {{ $monedaSimbolo }} {{ number_format($mov->monto, 2) }}
                            </span>
                        </td>
                        <td class="py-3">
                            <span class="text-dark small">{{ $mov->motivo }}</span>
                        </td>
                        <td class="py-3">
                            @if($mov->tipo === 'adelanto' && $mov->origen_pago)
                                @php
                                    $origenLabels = [
                                        'gaveta'     => ['label' => 'Gaveta Efectivo', 'class' => 'bg-warning bg-opacity-10 text-warning border border-warning'],
                                        'caja_chica' => ['label' => 'Caja Chica',      'class' => 'bg-info bg-opacity-10 text-info border border-info'],
                                        'banco_qr'   => ['label' => 'Banco / QR',      'class' => 'bg-primary bg-opacity-10 text-primary border border-primary'],
                                        'gerencia'   => ['label' => 'Gerencia',        'class' => 'bg-dark bg-opacity-10 text-dark border border-dark'],
                                    ];
                                    $badgeO = $origenLabels[$mov->origen_pago] ?? ['label' => ucfirst($mov->origen_pago), 'class' => 'bg-light text-dark'];
                                @endphp
                                <span class="badge {{ $badgeO['class'] }} rounded-pill px-2 py-1 small">
                                    {{ $badgeO['label'] }}
                                </span>
                            @else
                                <span class="text-muted small">&mdash;</span>
                            @endif
                        </td>
                        <td class="py-3 text-center">
                            @if($mov->estaLiquidado())
                                <span class="badge bg-success bg-opacity-10 text-success border border-success rounded-pill px-2.5 py-1 small fw-semibold" title="Liquidado en la planilla del mes">
                                    <i class="bi bi-check2-all me-1"></i> Liquidado
                                </span>
                            @else
                                <span class="badge bg-secondary bg-opacity-10 text-secondary border border-secondary rounded-pill px-2.5 py-1 small fw-semibold">
                                    <i class="bi bi-hourglass-split me-1"></i> Pendiente
                                </span>
                            @endif
                        </td>
                        <td class="py-3">
                            <small class="text-muted">{{ $mov->usuario->name ?? 'Sistema' }}</small>
                        </td>
                        <td class="pe-3 py-3 text-end">
                            @if(!$mov->estaLiquidado() && !$planillaCerrada)
                                <form action="{{ route('rrhh.movimientos.destroy', $mov->id) }}" method="POST" class="d-inline" onsubmit="return confirm('¿Seguro que deseas eliminar este movimiento? Si es un adelanto, el monto será reintegrado al canal correspondiente.')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-light border text-danger rounded-2" title="Eliminar y revertir">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </form>
                            @else
                                <span class="badge bg-light text-muted border" title="Bloqueado por estar liquidado en planilla cerrada"><i class="bi bi-lock"></i></span>
                            @endif
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="9" class="text-center py-5 text-muted">
                            <i class="bi bi-journal-x display-6 opacity-25 d-block mb-2"></i>
                            <span class="fw-semibold">No se encontraron movimientos registrados para este período.</span>
                            <p class="small text-muted mb-0">Usa los botones superiores para registrar <strong>Adelantos</strong>, <strong>Bonos</strong> o <strong>Descuentos</strong>.</p>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($movimientos->hasPages())
        <div class="card-footer bg-white border-0 py-3 d-flex justify-content-center">
            {{ $movimientos->links() }}
        </div>
        @endif
    </div>
</div>

<!-- ============================================================ -->
<!-- MODAL: REGISTRAR MOVIMIENTO (ADELANTO, BONO, DESCUENTO)      -->
<!-- ============================================================ -->
<div class="modal fade" id="modalMovimiento" tabindex="-1" aria-labelledby="modalMovimientoLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header" id="modalMovimientoHeader">
                <div class="d-flex align-items-center gap-2">
                    <i class="bi bi-plus-circle-fill fs-5 text-white" id="modalMovimientoIcon"></i>
                    <h5 class="modal-title fw-semibold" id="modalMovimientoLabel">Registrar Movimiento de Personal</h5>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="{{ route('rrhh.movimientos.store') }}" method="POST">
                @csrf
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label small fw-bold text-dark">Empleado *</label>
                        <select name="empleado_id" class="form-select rounded-3" required>
                            <option value="">-- Selecciona el empleado --</option>
                            @foreach($empleados as $emp)
                                <option value="{{ $emp->id }}">{{ $emp->nombre_completo }} ({{ $emp->cargo }}) - Sueldo Base: {{ $monedaSimbolo }} {{ number_format($emp->sueldo_base, 2) }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label small fw-bold text-dark">Tipo de Movimiento *</label>
                            <select name="tipo" id="input_mov_tipo" class="form-select rounded-3 fw-bold" onchange="alCambiarTipoMovimiento(this.value)" required>
                                <option value="adelanto">Adelanto (Salida de Efectivo)</option>
                                <option value="bono">Bono / Comisión</option>
                                <option value="descuento">Descuento / Sanción</option>
                            </select>
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-bold text-dark">Fecha del Movimiento *</label>
                            <input type="date" name="fecha" class="form-control rounded-3" value="{{ date('Y-m-d') }}" required>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-bold text-dark">Monto ({{ $monedaSimbolo }}) *</label>
                        <input type="number" step="0.01" min="0.01" name="monto" class="form-control rounded-3 fs-5 fw-bold text-primary" placeholder="0.00" required>
                    </div>

                    <!-- SECCIÓN CANAL DE EGRESO (SOLO PARA ADELANTOS) -->
                    <div id="seccion_origen_pago" class="mb-3 p-3 bg-light rounded-3 border">
                        <label class="form-label small fw-bold text-dark d-flex align-items-center gap-1.5">
                            <i class="bi bi-wallet2 text-warning"></i>
                            <span>Canal de Egreso (Salida real de dinero) *</span>
                        </label>
                        <select name="origen_pago" id="input_origen_pago" class="form-select rounded-3">
                            <option value="gaveta" selected>Gaveta de Efectivo (Turno activo de ventas)</option>
                            <option value="caja_chica">Caja Chica (Fondo de oficina)</option>
                            <option value="banco_qr">Banco / Transferencia / QR</option>
                            <option value="gerencia">Gerencia / Fondos Propios</option>
                        </select>
                        <small class="text-muted d-block mt-1" style="font-size: 0.8125rem;">
                            Al guardar el adelanto, el dinero se descontará inmediatamente de este canal y quedará registrado contablemente en Gastos Operativos. En la liquidación mensual se descontará automáticamente.
                        </small>
                    </div>

                    <div class="mb-0">
                        <label class="form-label small fw-bold text-dark">Motivo / Concepto *</label>
                        <input type="text" name="motivo" class="form-control rounded-3" placeholder="Ej. Anticipo quincenal / Bono cumplimiento meta / Descuento 1 día de falta" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-modal-cancel" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-primary fw-semibold px-4" id="btnGuardarMovimiento">Guardar Movimiento</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function abrirModalMovimiento(tipo) {
    document.getElementById('input_mov_tipo').value = tipo;
    alCambiarTipoMovimiento(tipo);
    let modal = new bootstrap.Modal(document.getElementById('modalMovimiento'));
    modal.show();
}

function alCambiarTipoMovimiento(tipo) {
    let header = document.getElementById('modalMovimientoHeader');
    let label = document.getElementById('modalMovimientoLabel');
    let secOrigen = document.getElementById('seccion_origen_pago');
    let inputOrigen = document.getElementById('input_origen_pago');
    let btn = document.getElementById('btnGuardarMovimiento');

    if (tipo === 'adelanto') {
        header.className = 'modal-header';
        label.innerText = 'Registrar Adelanto de Sueldo';
        secOrigen.style.display = 'block';
        inputOrigen.required = true;
        btn.className = 'btn btn-primary fw-semibold px-4';
        btn.innerText = 'Confirmar Salida y Guardar Adelanto';
    } else if (tipo === 'bono') {
        header.className = 'modal-header';
        label.innerText = 'Registrar Bono o Comisión';
        secOrigen.style.display = 'none';
        inputOrigen.required = false;
        btn.className = 'btn btn-primary fw-semibold px-4';
        btn.innerText = 'Guardar Bono';
    } else {
        header.className = 'modal-header';
        label.innerText = 'Registrar Descuento o Sanción';
        secOrigen.style.display = 'none';
        inputOrigen.required = false;
        btn.className = 'btn btn-primary fw-semibold px-4';
        btn.innerText = 'Guardar Descuento';
    }
}
</script>
@endsection
