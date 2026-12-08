@extends('layouts.app')

@section('content')
<div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
    <div class="d-flex align-items-center gap-3">
        <div class="bg-primary bg-opacity-10 rounded-3 p-3 text-primary"><i class="bi bi-truck fs-3"></i></div>
        <div>
            <h3 class="fw-bold m-0 text-dark">Compras y Proveedores</h3>
            <small class="text-secondary">Directorio de contactos y control de compras de inventario</small>
        </div>
    </div>
    <button class="btn btn-primary fw-bold px-3 py-2" data-bs-toggle="modal" data-bs-target="#modalProveedor">
        <i class="bi bi-plus-lg me-1"></i>Nuevo proveedor
    </button>
</div>

<ul class="nav nav-pills gap-2 mb-3" aria-label="Secciones de compras">
    <li class="nav-item"><a class="nav-link active fw-semibold" href="{{ route('compras.index') }}"><i class="bi bi-people-fill me-1"></i>Proveedores</a></li>
    <li class="nav-item"><a class="nav-link fw-semibold" href="{{ route('compras.flujo') }}"><i class="bi bi-graph-up-arrow me-1"></i>Flujo de Compras</a></li>
</ul>

<div class="row g-3 mb-4">
    <div class="col-6 col-lg-4"><div class="bg-white border rounded-4 p-3 h-100 shadow-sm">
        <div class="text-secondary fw-semibold">Proveedores activos</div><div class="fs-3 fw-bold text-dark mt-1">{{ number_format($totales['proveedores']) }}</div>
    </div></div>
    <div class="col-6 col-lg-4"><div class="bg-white border rounded-4 p-3 h-100 shadow-sm">
        <div class="text-secondary fw-semibold">Con teléfono registrado</div><div class="fs-3 fw-bold text-primary mt-1">{{ number_format($totales['con_telefono']) }}</div>
    </div></div>
    <div class="col-6 col-lg-4"><div class="bg-white border rounded-4 p-3 h-100 shadow-sm">
        <div class="text-secondary fw-semibold">Archivados</div><div class="fs-3 fw-bold text-dark mt-1">{{ number_format($totales['inactivos']) }}</div>
    </div></div>
</div>

<div class="bg-white border rounded-4 shadow-sm p-3 mb-3">
    <form method="GET" action="{{ route('compras.index') }}" class="row g-2 align-items-end">
        <div class="col-12 col-md-7">
            <label for="buscarProveedor" class="form-label fw-semibold text-dark">Buscar proveedor</label>
            <div class="input-group">
                <span class="input-group-text bg-light"><i class="bi bi-search"></i></span>
                <input id="buscarProveedor" name="buscar" value="{{ $buscar }}" class="form-control" placeholder="Nombre, contacto, teléfono o correo">
            </div>
        </div>
        <div class="col-8 col-md-3">
            <label for="estadoProveedor" class="form-label fw-semibold text-dark">Estado</label>
            <select id="estadoProveedor" name="estado" class="form-select">
                <option value="activos" @selected($estado === 'activos')>Activos</option>
                <option value="inactivos" @selected($estado === 'inactivos')>Archivados</option>
                <option value="todos" @selected($estado === 'todos')>Todos</option>
            </select>
        </div>
        <div class="col-4 col-md-2 d-grid"><button class="btn btn-outline-primary fw-semibold"><i class="bi bi-funnel me-1"></i>Filtrar</button></div>
    </form>
</div>

@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
@if($errors->any())<div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
<div class="bg-white border rounded-4 shadow-sm overflow-hidden">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light"><tr>
                <th class="ps-3">Proveedor</th><th>Contacto</th><th>Teléfono / WhatsApp</th><th>Compras registradas</th><th>Estado</th><th class="text-end pe-3">Acciones</th>
            </tr></thead>
            <tbody>
            @forelse($proveedores as $proveedor)
                <tr>
                    <td class="ps-3"><a class="fw-bold text-dark text-decoration-none" href="{{ route('compras.proveedores.show', $proveedor->id) }}">{{ $proveedor->nombre }}</a>
                        @if($proveedor->identificador_fiscal)<small class="d-block text-secondary">ID fiscal: {{ $proveedor->identificador_fiscal }}</small>@endif
                    </td>
                    <td>{{ $proveedor->contacto ?: '—' }}</td>
                    <td>
                        @if($proveedor->telefono)
                            <a href="tel:{{ $proveedor->telefono }}" class="text-dark text-decoration-none">{{ $proveedor->telefono }}</a>
                            @php $wa = preg_replace('/\D+/', '', $proveedor->telefono); $prefijoWa = \App\Models\Configuracion::modalidadPeruActiva() ? '51' : '591'; @endphp
                            @if($wa)<a class="btn btn-sm btn-outline-success ms-1" href="https://wa.me/{{ strlen($wa) > 9 ? $wa : $prefijoWa.$wa }}" target="_blank" rel="noopener" aria-label="Abrir WhatsApp de {{ $proveedor->nombre }}"><i class="bi bi-whatsapp"></i></a>@endif
                        @else<span class="text-secondary">—</span>@endif
                    </td>
                    <td>{{ number_format($proveedor->movimientos_count) }}</td>
                    <td><span class="badge rounded-pill {{ $proveedor->activo ? 'bg-success-subtle text-success-emphasis border border-success-subtle' : 'bg-secondary-subtle text-secondary-emphasis border' }}">{{ $proveedor->activo ? 'Activo' : 'Archivado' }}</span></td>
                    <td class="text-end pe-3 text-nowrap">
                        <a href="{{ route('compras.proveedores.show', $proveedor->id) }}" class="btn btn-sm btn-outline-secondary" title="Ver ficha"><i class="bi bi-eye"></i></a>
                        <button type="button" class="btn btn-sm btn-outline-primary" title="Editar" data-bs-toggle="modal" data-bs-target="#modalProveedor"
                            data-id="{{ $proveedor->id }}" data-nombre="{{ $proveedor->nombre }}" data-contacto="{{ $proveedor->contacto }}"
                            data-telefono="{{ $proveedor->telefono }}" data-email="{{ $proveedor->email }}" data-direccion="{{ $proveedor->direccion }}"
                            data-fiscal="{{ $proveedor->identificador_fiscal }}" data-notas="{{ $proveedor->notas }}"><i class="bi bi-pencil"></i></button>
                        <form method="POST" action="{{ route('compras.proveedores.estado', $proveedor->id) }}" class="d-inline">
                            @csrf
                            <button class="btn btn-sm {{ $proveedor->activo ? 'btn-outline-warning' : 'btn-outline-success' }}" title="{{ $proveedor->activo ? 'Archivar' : 'Activar' }}"><i class="bi {{ $proveedor->activo ? 'bi-archive' : 'bi-arrow-counterclockwise' }}"></i></button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="text-center py-5 text-secondary">No hay proveedores para mostrar. Registra el primero con “Nuevo proveedor”.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @if($proveedores->hasPages())<div class="p-3 border-top">{{ $proveedores->links() }}</div>@endif
</div>

<div class="modal fade" id="modalProveedor" tabindex="-1" aria-labelledby="modalProveedorTitulo" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable"><div class="modal-content">
        <div class="modal-header"><div><h5 class="modal-title" id="modalProveedorTitulo">Nuevo proveedor</h5><small>Guarda los datos que necesitas para comunicarte con él.</small></div><button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Cerrar"></button></div>
        <form id="formProveedor" method="POST" action="{{ route('compras.proveedores.store') }}">
            @csrf
            <div id="metodoProveedor"></div>
            <input type="hidden" name="origen" value="listado">
            <div class="modal-body"><div class="row g-3">
                <div class="col-12 col-md-7"><label class="form-label fw-semibold" for="proveedorNombre">Nombre del proveedor *</label><input class="form-control" id="proveedorNombre" name="nombre" value="{{ old('nombre') }}" maxlength="255" required></div>
                <div class="col-12 col-md-5"><label class="form-label fw-semibold" for="proveedorFiscal">Identificador fiscal</label><input class="form-control" id="proveedorFiscal" name="identificador_fiscal" value="{{ old('identificador_fiscal') }}" maxlength="50"></div>
                <div class="col-12 col-md-6"><label class="form-label fw-semibold" for="proveedorContacto">Persona de contacto</label><input class="form-control" id="proveedorContacto" name="contacto" value="{{ old('contacto') }}" maxlength="255"></div>
                <div class="col-12 col-md-6"><label class="form-label fw-semibold" for="proveedorTelefono">Teléfono / WhatsApp</label><input class="form-control" id="proveedorTelefono" name="telefono" value="{{ old('telefono') }}" maxlength="50" inputmode="tel"></div>
                <div class="col-12 col-md-6"><label class="form-label fw-semibold" for="proveedorEmail">Correo electrónico</label><input class="form-control" id="proveedorEmail" type="email" name="email" value="{{ old('email') }}" maxlength="100"></div>
                <div class="col-12 col-md-6"><label class="form-label fw-semibold" for="proveedorDireccion">Dirección</label><input class="form-control" id="proveedorDireccion" name="direccion" value="{{ old('direccion') }}" maxlength="255"></div>
                <div class="col-12"><label class="form-label fw-semibold" for="proveedorNotas">Notas</label><textarea class="form-control" id="proveedorNotas" name="notas" rows="3">{{ old('notas') }}</textarea></div>
            </div></div>
            <div class="modal-footer"><button type="button" class="btn btn-modal-cancel" data-bs-dismiss="modal">Cancelar</button><button class="btn btn-primary fw-bold" type="submit">Guardar proveedor</button></div>
        </form>
    </div></div>
</div>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const modal = document.getElementById('modalProveedor');
    modal?.addEventListener('show.bs.modal', function (event) {
        const boton = event.relatedTarget;
        if (!boton) return;
        const form = document.getElementById('formProveedor');
        const editar = boton?.dataset.id;
        document.getElementById('modalProveedorTitulo').textContent = editar ? 'Editar proveedor' : 'Nuevo proveedor';
        form.action = editar ? `/compras/proveedores/${editar}` : '{{ route('compras.proveedores.store') }}';
        document.getElementById('metodoProveedor').innerHTML = editar ? '<input type="hidden" name="_method" value="PUT">' : '';
        ['nombre','contacto','telefono','email','direccion','notas'].forEach(campo => document.getElementById('proveedor' + campo.charAt(0).toUpperCase() + campo.slice(1)).value = editar ? (boton.dataset[campo] || '') : '');
        document.getElementById('proveedorFiscal').value = editar ? (boton.dataset.fiscal || '') : '';
    });
    @if($errors->any())
        bootstrap.Modal.getOrCreateInstance(document.getElementById('modalProveedor')).show();
    @endif
});
</script>
@endsection
