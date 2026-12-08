@extends('layouts.app')

@section('content')
<div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
    <div class="d-flex align-items-center gap-3">
        <a href="{{ route('compras.index') }}" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>Proveedores</a>
        <div><h3 class="fw-bold m-0 text-dark">Ficha del proveedor</h3><small class="text-secondary">Datos de contacto e historial de compras</small></div>
    </div>
    <div class="d-flex flex-wrap gap-2">
        @if($proveedor->telefono)
            @php $wa = preg_replace('/\D+/', '', $proveedor->telefono); $prefijoWa = \App\Models\Configuracion::modalidadPeruActiva() ? '51' : '591'; @endphp
            <a class="btn btn-outline-success fw-semibold" href="https://wa.me/{{ strlen($wa) > 9 ? $wa : $prefijoWa.$wa }}" target="_blank" rel="noopener"><i class="bi bi-whatsapp me-1"></i>WhatsApp</a>
            <a class="btn btn-outline-secondary fw-semibold" href="tel:{{ $proveedor->telefono }}"><i class="bi bi-telephone me-1"></i>Llamar</a>
        @endif
        @if($proveedor->email)<a class="btn btn-outline-primary fw-semibold" href="mailto:{{ $proveedor->email }}"><i class="bi bi-envelope me-1"></i>Correo</a>@endif
        <button type="button" class="btn btn-primary fw-semibold" data-bs-toggle="modal" data-bs-target="#modalEditarProveedor"><i class="bi bi-pencil me-1"></i>Editar ficha</button>
    </div>
</div>

<ul class="nav nav-pills gap-2 mb-3" aria-label="Secciones de compras">
    <li class="nav-item"><a class="nav-link active fw-semibold" href="{{ route('compras.index') }}"><i class="bi bi-people-fill me-1"></i>Proveedores</a></li>
    <li class="nav-item"><a class="nav-link fw-semibold" href="{{ route('compras.flujo') }}"><i class="bi bi-graph-up-arrow me-1"></i>Flujo de Compras</a></li>
</ul>

@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
@if($errors->any())<div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
<div class="bg-white border rounded-4 shadow-sm p-4 mb-4">
    <div class="d-flex align-items-start gap-3">
        <div class="bg-primary bg-opacity-10 text-primary rounded-3 p-3"><i class="bi bi-building fs-3"></i></div>
        <div class="flex-grow-1">
            <div class="d-flex flex-wrap align-items-center gap-2"><h4 class="fw-bold m-0 text-dark">{{ $proveedor->nombre }}</h4><span class="badge rounded-pill {{ $proveedor->activo ? 'bg-success-subtle text-success-emphasis border border-success-subtle' : 'bg-secondary-subtle text-secondary-emphasis border' }}">{{ $proveedor->activo ? 'Activo' : 'Archivado' }}</span></div>
            @if($proveedor->contacto)<div class="mt-2"><i class="bi bi-person text-primary me-2"></i>{{ $proveedor->contacto }}</div>@endif
            <div class="d-flex flex-wrap gap-3 mt-2 text-secondary">
                @if($proveedor->telefono)<span><i class="bi bi-telephone me-1"></i>{{ $proveedor->telefono }}</span>@endif
                @if($proveedor->email)<span><i class="bi bi-envelope me-1"></i>{{ $proveedor->email }}</span>@endif
                @if($proveedor->identificador_fiscal)<span><i class="bi bi-card-text me-1"></i>{{ $proveedor->identificador_fiscal }}</span>@endif
            </div>
            @if($proveedor->direccion)<div class="text-secondary mt-2"><i class="bi bi-geo-alt me-1"></i>{{ $proveedor->direccion }}</div>@endif
            @if($proveedor->notas)<div class="bg-light rounded-3 p-3 mt-3"><div class="fw-semibold text-dark mb-1">Notas</div><div>{{ $proveedor->notas }}</div></div>@endif
        </div>
        <form method="POST" action="{{ route('compras.proveedores.estado', $proveedor->id) }}">@csrf<button class="btn btn-sm {{ $proveedor->activo ? 'btn-outline-warning' : 'btn-outline-success' }}">{{ $proveedor->activo ? 'Archivar' : 'Activar' }}</button></form>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-4"><div class="bg-white border rounded-4 p-3 shadow-sm h-100"><div class="text-secondary fw-semibold">Entradas</div><div class="fs-4 fw-bold mt-1">{{ number_format($kpis['compras']) }}</div></div></div>
    <div class="col-4"><div class="bg-white border rounded-4 p-3 shadow-sm h-100"><div class="text-secondary fw-semibold">Unidades</div><div class="fs-4 fw-bold mt-1">{{ number_format($kpis['unidades']) }}</div></div></div>
    <div class="col-4"><div class="bg-white border rounded-4 p-3 shadow-sm h-100"><div class="text-secondary fw-semibold">Inversión histórica</div><div class="fs-4 fw-bold text-primary mt-1" style="font-variant-numeric:tabular-nums">{{ \App\Models\Configuracion::monedaSimbolo() }} {{ number_format($kpis['inversion'], 2) }}</div></div></div>
</div>

<div class="bg-white border rounded-4 shadow-sm overflow-hidden">
    <div class="p-3 border-bottom"><h5 class="fw-bold m-0"><i class="bi bi-clock-history text-primary me-2"></i>Historial de entradas</h5></div>
    <div class="table-responsive"><table class="table table-hover align-middle mb-0">
        <thead class="table-light"><tr><th class="ps-3">Fecha</th><th>Código</th><th>Producto</th><th class="text-end">Cantidad</th><th class="text-end">Costo unitario</th><th class="text-end pe-3">Total</th></tr></thead>
        <tbody>
        @forelse($movimientos as $movimiento)
            @php $unitario = (float) ($movimiento->costo_unitario > 0 ? $movimiento->costo_unitario : ($movimiento->producto->costo ?? 0)); $total = (float) ($movimiento->costo_total > 0 ? $movimiento->costo_total : ($unitario * $movimiento->cantidad)); @endphp
            <tr><td class="ps-3 text-nowrap">{{ \Carbon\Carbon::parse($movimiento->fecha)->format('d/m/Y H:i') }}</td><td>{{ $movimiento->producto->codigo ?? 'N/A' }}</td><td class="fw-semibold">{{ $movimiento->producto->nombre ?? 'Producto eliminado' }}</td><td class="text-end">{{ number_format($movimiento->cantidad) }} {{ $movimiento->producto->unidad->nombre ?? 'u.' }}</td><td class="text-end text-nowrap">{{ \App\Models\Configuracion::monedaSimbolo() }} {{ number_format($unitario, 2) }}</td><td class="text-end pe-3 fw-semibold text-nowrap">{{ \App\Models\Configuracion::monedaSimbolo() }} {{ number_format($total, 2) }}</td></tr>
        @empty<tr><td colspan="6" class="text-center text-secondary py-5">Todavía no hay entradas registradas para este proveedor.</td></tr>@endforelse
        </tbody>
    </table></div>
    @if($movimientos->hasPages())<div class="p-3 border-top">{{ $movimientos->links() }}</div>@endif
</div>

<div class="modal fade" id="modalEditarProveedor" tabindex="-1" aria-labelledby="modalEditarProveedorTitulo" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg"><div class="modal-content">
        <div class="modal-header"><div><h5 class="modal-title" id="modalEditarProveedorTitulo">Editar proveedor</h5><small>Actualiza sus datos de contacto.</small></div><button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Cerrar"></button></div>
        <form method="POST" action="{{ route('compras.proveedores.update', $proveedor->id) }}">@csrf @method('PUT')
            <input type="hidden" name="origen" value="ficha">
            <div class="modal-body"><div class="row g-3">
                <div class="col-12 col-md-7"><label class="form-label fw-semibold">Nombre *</label><input class="form-control" name="nombre" value="{{ old('nombre', $proveedor->nombre) }}" required maxlength="255"></div>
                <div class="col-12 col-md-5"><label class="form-label fw-semibold">Identificador fiscal</label><input class="form-control" name="identificador_fiscal" value="{{ old('identificador_fiscal', $proveedor->identificador_fiscal) }}" maxlength="50"></div>
                <div class="col-12 col-md-6"><label class="form-label fw-semibold">Persona de contacto</label><input class="form-control" name="contacto" value="{{ old('contacto', $proveedor->contacto) }}" maxlength="255"></div>
                <div class="col-12 col-md-6"><label class="form-label fw-semibold">Teléfono / WhatsApp</label><input class="form-control" name="telefono" value="{{ old('telefono', $proveedor->telefono) }}" maxlength="50"></div>
                <div class="col-12 col-md-6"><label class="form-label fw-semibold">Correo electrónico</label><input class="form-control" type="email" name="email" value="{{ old('email', $proveedor->email) }}" maxlength="100"></div>
                <div class="col-12 col-md-6"><label class="form-label fw-semibold">Dirección</label><input class="form-control" name="direccion" value="{{ old('direccion', $proveedor->direccion) }}" maxlength="255"></div>
                <div class="col-12"><label class="form-label fw-semibold">Notas</label><textarea class="form-control" name="notas" rows="3">{{ old('notas', $proveedor->notas) }}</textarea></div>
            </div></div>
            <div class="modal-footer"><button type="button" class="btn btn-modal-cancel" data-bs-dismiss="modal">Cancelar</button><button class="btn btn-primary fw-bold">Guardar cambios</button></div>
        </form>
    </div></div>
</div>
@if($errors->any())<script>document.addEventListener('DOMContentLoaded', () => bootstrap.Modal.getOrCreateInstance(document.getElementById('modalEditarProveedor')).show());</script>@endif
@endsection
