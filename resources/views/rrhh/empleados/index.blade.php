@extends('layouts.app')

@section('content')
<div class="container-fluid px-3 px-md-4 py-3">

    <!-- ============================================================ -->
    <!-- ENCABEZADO PRINCIPAL                                         -->
    <!-- ============================================================ -->
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-3 mb-3">
        <div class="d-flex align-items-center gap-3">
            <div class="p-3 bg-primary bg-opacity-10 text-primary rounded-4 border border-primary border-opacity-20 shadow-sm">
                <i class="bi bi-people-fill fs-2"></i>
            </div>
            <div>
                <h1 class="h3 fw-bold text-dark mb-1">Personal y Colaboradores</h1>
                <p class="text-muted small mb-0">Directorio de empleados, cargos, sueldos base y vinculación con usuarios del sistema</p>
            </div>
        </div>

        <div class="d-flex flex-wrap gap-2 w-100 w-md-auto justify-content-start justify-content-md-end">
            <a href="{{ route('rrhh.movimientos.index') }}" class="btn btn-outline-primary d-inline-flex align-items-center gap-2 px-3 py-2 rounded-3 shadow-sm fw-semibold">
                <i class="bi bi-clock-history"></i>
                <span>Novedades y Adelantos</span>
            </a>
            <a href="{{ route('rrhh.planillas.index') }}" class="btn btn-outline-success d-inline-flex align-items-center gap-2 px-3 py-2 rounded-3 shadow-sm fw-semibold">
                <i class="bi bi-file-earmark-spreadsheet"></i>
                <span>Planilla Mensual</span>
            </a>
            <button type="button" class="btn btn-primary d-inline-flex align-items-center gap-2 px-3 py-2 rounded-3 shadow-sm fw-semibold" data-bs-toggle="modal" data-bs-target="#modalNuevoEmpleado">
                <i class="bi bi-person-plus-fill"></i>
                <span>Nuevo Empleado</span>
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
    <!-- KPIS EJECUTIVOS DE PERSONAL                                  -->
    <!-- ============================================================ -->
    <div class="row g-3 mb-4">
        <div class="col-6 col-lg-3">
            <div class="card border-0 shadow-sm rounded-4 h-100 p-3 bg-white">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="text-muted small fw-semibold text-uppercase">Total Empleados</span>
                    <span class="badge bg-primary bg-opacity-10 text-primary rounded-pill px-2 py-1 small">{{ $totalEmpleados }} reg.</span>
                </div>
                <h3 class="fw-bold text-dark mb-1 fs-4 fs-md-3">{{ $totalEmpleados }}</h3>
                <span class="text-muted small">Registrados en la empresa</span>
            </div>
        </div>

        <div class="col-6 col-lg-3">
            <div class="card border-0 shadow-sm rounded-4 h-100 p-3 bg-white">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="text-muted small fw-semibold text-uppercase">Personal Activo</span>
                    <i class="bi bi-check-circle text-success fs-5"></i>
                </div>
                <h3 class="fw-bold text-success mb-1 fs-4 fs-md-3">{{ $totalActivos }}</h3>
                <span class="text-muted small">En nómina vigente</span>
            </div>
        </div>

        <div class="col-6 col-lg-3">
            <div class="card border-0 shadow-sm rounded-4 h-100 p-3 bg-white">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="text-muted small fw-semibold text-uppercase">Planilla Estimada</span>
                    <i class="bi bi-cash-stack text-indigo fs-5" style="color: #6366f1;"></i>
                </div>
                <h3 class="fw-bold text-dark mb-1 fs-4 fs-md-3">{{ $monedaSimbolo }} {{ number_format($planillaEstimada, 2) }}</h3>
                <span class="text-muted small">Sueldos base mensuales</span>
            </div>
        </div>

        <div class="col-6 col-lg-3">
            <div class="card border-0 shadow-sm rounded-4 h-100 p-3 bg-white">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="text-muted small fw-semibold text-uppercase">Inactivos / Retirados</span>
                    <i class="bi bi-person-x text-muted fs-5"></i>
                </div>
                <h3 class="fw-bold text-muted mb-1 fs-4 fs-md-3">{{ $totalInactivos }}</h3>
                <span class="text-muted small">Fuera de cálculo mensual</span>
            </div>
        </div>
    </div>

    <!-- ============================================================ -->
    <!-- FILTROS Y BÚSQUEDA                                           -->
    <!-- ============================================================ -->
    <div class="card border-0 shadow-sm rounded-4 p-3 mb-4 bg-white">
        <form method="GET" action="{{ route('rrhh.empleados.index') }}" class="row g-2 align-items-center">
            <div class="col-12 col-md-5">
                <div class="input-group">
                    <span class="input-group-text bg-light border-end-0 text-muted rounded-start-3">
                        <i class="bi bi-search"></i>
                    </span>
                    <input type="text" name="buscar" value="{{ $buscar }}" class="form-control bg-light border-start-0 rounded-end-3" placeholder="Buscar por nombre, CI, cargo o teléfono...">
                </div>
            </div>

            <div class="col-6 col-md-3">
                <select name="estado" class="form-select bg-light rounded-3" onchange="this.form.submit()">
                    <option value="todos" {{ $estado === 'todos' ? 'selected' : '' }}>Todos los estados</option>
                    <option value="activo" {{ $estado === 'activo' ? 'selected' : '' }}>Solo Activos</option>
                    <option value="inactivo" {{ $estado === 'inactivo' ? 'selected' : '' }}>Solo Inactivos</option>
                </select>
            </div>

            <div class="col-6 col-md-4 d-flex gap-2">
                <button type="submit" class="btn btn-dark rounded-3 px-3 fw-semibold">
                    <i class="bi bi-funnel me-1"></i> Filtrar
                </button>
                @if(!empty($buscar) || $estado !== 'todos')
                    <a href="{{ route('rrhh.empleados.index') }}" class="btn btn-outline-secondary rounded-3 px-3">
                        <i class="bi bi-x-circle"></i> Limpiar
                    </a>
                @endif
            </div>
        </form>
    </div>

    <!-- ============================================================ -->
    <!-- TABLA DE EMPLEADOS                                           -->
    <!-- ============================================================ -->
    <div class="card border-0 shadow-sm rounded-4 overflow-hidden bg-white">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light text-muted small text-uppercase">
                    <tr>
                        <th class="ps-3 py-3">Empleado</th>
                        <th class="py-3">CI / Doc.</th>
                        <th class="py-3">Cargo / Puesto</th>
                        <th class="py-3">Fecha Ingreso</th>
                        <th class="py-3 text-end">Sueldo Base</th>
                        <th class="py-3 text-center">Frecuencia</th>
                        <th class="py-3">Usuario Sistema</th>
                        <th class="py-3 text-center">Estado</th>
                        <th class="pe-3 py-3 text-end">Acciones</th>
                    </tr>
                </thead>
                <tbody class="border-top-0">
                    @forelse($empleados as $emp)
                    <tr>
                        <td class="ps-3 py-3">
                            <div class="d-flex align-items-center gap-2.5">
                                <div class="rounded-circle bg-primary bg-opacity-10 text-primary fw-bold d-flex align-items-center justify-content-center flex-shrink-0" style="width: 38px; height: 38px; font-size: 0.85rem;">
                                    {{ strtoupper(substr($emp->nombre_completo, 0, 2)) }}
                                </div>
                                <div>
                                    <div class="fw-bold text-dark">{{ $emp->nombre_completo }}</div>
                                    @if($emp->telefono)
                                        <small class="text-muted"><i class="bi bi-whatsapp text-success me-1"></i>{{ $emp->telefono }}</small>
                                    @endif
                                </div>
                            </div>
                        </td>
                        <td class="py-3">
                            <span class="badge bg-light text-dark border fw-medium px-2 py-1">
                                {{ $emp->ci ?: 'Sin CI' }}
                            </span>
                        </td>
                        <td class="py-3">
                            <span class="fw-semibold text-secondary">{{ $emp->cargo }}</span>
                        </td>
                        <td class="py-3">
                            <div class="small fw-semibold text-dark">{{ $emp->fecha_ingreso ? $emp->fecha_ingreso->format('d/m/Y') : '-' }}</div>
                            <small class="text-muted">{{ $emp->fecha_ingreso ? $emp->fecha_ingreso->diffForHumans() : '' }}</small>
                        </td>
                        <td class="py-3 text-end">
                            <span class="fw-bold text-dark fs-6">{{ $monedaSimbolo }} {{ number_format($emp->sueldo_base, 2) }}</span>
                        </td>
                        <td class="py-3 text-center">
                            <span class="badge {{ $emp->frecuencia_pago === 'quincenal' ? 'bg-warning bg-opacity-10 text-warning border border-warning' : 'bg-info bg-opacity-10 text-info border border-info' }} rounded-pill px-2.5 py-1 small fw-semibold">
                                {{ ucfirst($emp->frecuencia_pago) }}
                            </span>
                        </td>
                        <td class="py-3">
                            @if($emp->user)
                                <span class="badge bg-success bg-opacity-10 text-success border border-success rounded-pill px-2 py-1 small">
                                    <i class="bi bi-person-check me-1"></i> {{ $emp->user->name }}
                                </span>
                            @else
                                <span class="text-muted small">Sin vincular</span>
                            @endif
                        </td>
                        <td class="py-3 text-center">
                            @if($emp->estado === 'activo')
                                <span class="badge bg-success bg-opacity-10 text-success border border-success rounded-pill px-2.5 py-1 small fw-semibold">
                                    <span class="rounded-circle d-inline-block me-1" style="width: 8px; height: 8px; background: currentColor;"></span> Activo
                                </span>
                            @else
                                <span class="badge bg-secondary bg-opacity-10 text-secondary border border-secondary rounded-pill px-2.5 py-1 small fw-semibold">
                                    Inactivo
                                </span>
                            @endif
                        </td>
                        <td class="pe-3 py-3 text-end">
                            <div class="d-inline-flex gap-1">
                                <button type="button" class="btn btn-sm btn-light border text-primary rounded-2" title="Editar empleado"
                                        onclick="abrirModalEditarEmpleado({{ json_encode($emp) }})">
                                    <i class="bi bi-pencil-square"></i>
                                </button>
                                <form action="{{ route('rrhh.empleados.toggle', $emp->id) }}" method="POST" class="d-inline" onsubmit="return confirm('¿Deseas cambiar el estado de este empleado?')">
                                    @csrf
                                    <button type="submit" class="btn btn-sm btn-light border {{ $emp->estado === 'activo' ? 'text-danger' : 'text-success' }} rounded-2"
                                            title="{{ $emp->estado === 'activo' ? 'Desactivar empleado' : 'Activar empleado' }}">
                                        <i class="bi {{ $emp->estado === 'activo' ? 'bi-person-dash' : 'bi-person-check' }}"></i>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="9" class="text-center py-5 text-muted">
                            <i class="bi bi-people display-6 opacity-25 d-block mb-2"></i>
                            <span class="fw-semibold">No se encontraron empleados registrados.</span>
                            <p class="small text-muted mb-0">Haz clic en <strong>"+ Nuevo Empleado"</strong> para registrar al primer integrante de tu equipo.</p>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($empleados->hasPages())
        <div class="card-footer bg-white border-0 py-3 d-flex justify-content-center">
            {{ $empleados->links() }}
        </div>
        @endif
    </div>
</div>

<!-- ============================================================ -->
<!-- MODAL: REGISTRAR NUEVO EMPLEADO                              -->
<!-- ============================================================ -->
<div class="modal fade" id="modalNuevoEmpleado" tabindex="-1" aria-labelledby="modalNuevoEmpleadoLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <div class="d-flex align-items-center gap-2">
                    <i class="bi bi-person-plus-fill fs-5 text-white"></i>
                    <h5 class="modal-title fw-semibold" id="modalNuevoEmpleadoLabel">Registrar Nuevo Empleado</h5>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="{{ route('rrhh.empleados.store') }}" method="POST">
                @csrf
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label small fw-bold text-dark">Nombre Completo *</label>
                        <input type="text" name="nombre_completo" class="form-control rounded-3" placeholder="Ej. Juan Pérez Morales" required>
                    </div>

                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label small fw-bold text-dark">Nº Carnet / CI</label>
                            <input type="text" name="ci" class="form-control rounded-3" placeholder="Ej. 7894561 LP">
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-bold text-dark">Teléfono / WhatsApp</label>
                            <input type="text" name="telefono" class="form-control rounded-3" placeholder="Ej. 78003571">
                        </div>
                    </div>

                    <div class="row g-2 mb-3">
                        <div class="col-7">
                            <label class="form-label small fw-bold text-dark">Cargo / Puesto *</label>
                            <input type="text" name="cargo" class="form-control rounded-3" placeholder="Ej. Vendedor de Tienda / Cajero" required>
                        </div>
                        <div class="col-5">
                            <label class="form-label small fw-bold text-dark">Fecha Ingreso *</label>
                            <input type="date" name="fecha_ingreso" class="form-control rounded-3" value="{{ date('Y-m-d') }}" required>
                        </div>
                    </div>

                    <div class="row g-2 mb-3">
                        <div class="col-7">
                            <label class="form-label small fw-bold text-dark">Sueldo Base ({{ $monedaSimbolo }}) *</label>
                            <input type="number" step="0.01" min="0" name="sueldo_base" class="form-control rounded-3 fw-bold text-primary" placeholder="0.00" required>
                        </div>
                        <div class="col-5">
                            <label class="form-label small fw-bold text-dark">Frecuencia *</label>
                            <select name="frecuencia_pago" class="form-select rounded-3">
                                <option value="mensual" selected>Mensual</option>
                                <option value="quincenal">Quincenal</option>
                            </select>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-bold text-dark">Vincular con Usuario del Sistema (Opcional)</label>
                        <select name="user_id" class="form-select rounded-3">
                            <option value="">-- Sin vincular a usuario --</option>
                            @foreach($usuariosDisponibles as $u)
                                <option value="{{ $u->id }}">{{ $u->name }} ({{ $u->email }}) - Rol: {{ ucfirst($u->rol) }}</option>
                            @endforeach
                        </select>
                        <small class="text-muted" style="font-size: 0.8125rem;">Permite relacionar al empleado con sus ventas o turnos de caja.</small>
                    </div>

                    <div class="mb-0">
                        <label class="form-label small fw-bold text-dark">Observaciones o Notas</label>
                        <textarea name="observacion" rows="2" class="form-control rounded-3" placeholder="Detalles de contratación, acuerdos, etc."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-modal-cancel" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-primary fw-semibold px-4">Guardar Empleado</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- ============================================================ -->
<!-- MODAL: EDITAR EMPLEADO                                       -->
<!-- ============================================================ -->
<div class="modal fade" id="modalEditarEmpleado" tabindex="-1" aria-labelledby="modalEditarEmpleadoLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <div class="d-flex align-items-center gap-2">
                    <i class="bi bi-pencil-square fs-5 text-white"></i>
                    <h5 class="modal-title fw-semibold" id="modalEditarEmpleadoLabel">Modificar Datos del Empleado</h5>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="formEditarEmpleado" method="POST">
                @csrf
                @method('PUT')
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label small fw-bold text-dark">Nombre Completo *</label>
                        <input type="text" name="nombre_completo" id="edit_nombre_completo" class="form-control rounded-3" required>
                    </div>

                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label small fw-bold text-dark">Nº Carnet / CI</label>
                            <input type="text" name="ci" id="edit_ci" class="form-control rounded-3">
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-bold text-dark">Teléfono / WhatsApp</label>
                            <input type="text" name="telefono" id="edit_telefono" class="form-control rounded-3">
                        </div>
                    </div>

                    <div class="row g-2 mb-3">
                        <div class="col-7">
                            <label class="form-label small fw-bold text-dark">Cargo / Puesto *</label>
                            <input type="text" name="cargo" id="edit_cargo" class="form-control rounded-3" required>
                        </div>
                        <div class="col-5">
                            <label class="form-label small fw-bold text-dark">Fecha Ingreso *</label>
                            <input type="date" name="fecha_ingreso" id="edit_fecha_ingreso" class="form-control rounded-3" required>
                        </div>
                    </div>

                    <div class="row g-2 mb-3">
                        <div class="col-7">
                            <label class="form-label small fw-bold text-dark">Sueldo Base ({{ $monedaSimbolo }}) *</label>
                            <input type="number" step="0.01" min="0" name="sueldo_base" id="edit_sueldo_base" class="form-control rounded-3 fw-bold text-primary" required>
                        </div>
                        <div class="col-5">
                            <label class="form-label small fw-bold text-dark">Frecuencia *</label>
                            <select name="frecuencia_pago" id="edit_frecuencia_pago" class="form-select rounded-3">
                                <option value="mensual">Mensual</option>
                                <option value="quincenal">Quincenal</option>
                            </select>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-bold text-dark">Vincular con Usuario del Sistema</label>
                        <select name="user_id" id="edit_user_id" class="form-select rounded-3">
                            <option value="">-- Sin vincular --</option>
                            @foreach($usuariosDisponibles as $u)
                                <option value="{{ $u->id }}">{{ $u->name }} ({{ $u->email }})</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="mb-0">
                        <label class="form-label small fw-bold text-dark">Observaciones o Notas</label>
                        <textarea name="observacion" id="edit_observacion" rows="2" class="form-control rounded-3"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-modal-cancel" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-primary fw-semibold px-4">Actualizar Datos</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function abrirModalEditarEmpleado(emp) {
    document.getElementById('formEditarEmpleado').action = `/rrhh/empleados/${emp.id}`;
    document.getElementById('edit_nombre_completo').value = emp.nombre_completo || '';
    document.getElementById('edit_ci').value = emp.ci || '';
    document.getElementById('edit_telefono').value = emp.telefono || '';
    document.getElementById('edit_cargo').value = emp.cargo || '';
    
    // Formato fecha YYYY-MM-DD sin desplazamiento de zona horaria UTC
    if (emp.fecha_ingreso) {
        document.getElementById('edit_fecha_ingreso').value = String(emp.fecha_ingreso).slice(0, 10);
    } else {
        document.getElementById('edit_fecha_ingreso').value = '';
    }
    
    document.getElementById('edit_sueldo_base').value = emp.sueldo_base || 0;
    document.getElementById('edit_frecuencia_pago').value = emp.frecuencia_pago || 'mensual';

    const selectUser = document.getElementById('edit_user_id');
    // Eliminar opción temporal previa si existía de otra edición
    selectUser.querySelectorAll('option[data-temp-linked="1"]').forEach(opt => opt.remove());
    if (emp.user_id && emp.user) {
        const existe = Array.from(selectUser.options).some(opt => String(opt.value) === String(emp.user_id));
        if (!existe) {
            const optActual = document.createElement('option');
            optActual.value = emp.user_id;
            optActual.textContent = `${emp.user.name} (${emp.user.email}) — Actual`;
            optActual.setAttribute('data-temp-linked', '1');
            selectUser.appendChild(optActual);
        }
    }
    selectUser.value = emp.user_id || '';
    document.getElementById('edit_observacion').value = emp.observacion || '';

    let modal = new bootstrap.Modal(document.getElementById('modalEditarEmpleado'));
    modal.show();
}
</script>
@endsection
