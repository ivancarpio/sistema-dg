@extends('layouts.app')

@section('content')
<div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
    <div class="d-flex align-items-center gap-3">
        <div class="bg-primary bg-opacity-10 rounded-3 p-3 text-primary"><i class="bi bi-graph-up-arrow fs-3"></i></div>
        <div><h3 class="fw-bold m-0 text-dark">Compras y Proveedores</h3><small class="text-secondary">Control de reposición, costos e inversión en inventario</small></div>
    </div>
    <a class="btn btn-outline-primary fw-semibold" href="{{ route('compras.flujo.excel', request()->query()) }}"><i class="bi bi-file-earmark-excel me-1"></i>Exportar Excel</a>
</div>
<ul class="nav nav-pills gap-2 mb-3" aria-label="Secciones de compras">
    <li class="nav-item"><a class="nav-link fw-semibold" href="{{ route('compras.index') }}"><i class="bi bi-people-fill me-1"></i>Proveedores</a></li>
    <li class="nav-item"><a class="nav-link active fw-semibold" href="{{ route('compras.flujo') }}"><i class="bi bi-graph-up-arrow me-1"></i>Flujo de Compras</a></li>
</ul>

<div class="row g-3 mb-4">
    <div class="col-6 col-xl-3"><div class="bg-white border rounded-4 p-3 h-100 shadow-sm"><div class="text-secondary fw-semibold">Total invertido</div><div class="fs-4 fw-bold text-primary mt-1" style="font-variant-numeric:tabular-nums">{{ $monedaSimbolo }} {{ number_format($totales['total_inversion'], 2) }}</div><small class="text-secondary">Reposición valorada al costo</small></div></div>
    <div class="col-6 col-xl-3"><div class="bg-white border rounded-4 p-3 h-100 shadow-sm"><div class="text-secondary fw-semibold">Unidades ingresadas</div><div class="fs-4 fw-bold text-dark mt-1" style="font-variant-numeric:tabular-nums">{{ number_format($totales['total_unidades']) }}</div><small class="text-secondary">Unidades de inventario</small></div></div>
    <div class="col-6 col-xl-3"><div class="bg-white border rounded-4 p-3 h-100 shadow-sm"><div class="text-secondary fw-semibold">Entradas registradas</div><div class="fs-4 fw-bold text-dark mt-1">{{ number_format($totales['total_movimientos']) }}</div><small class="text-secondary">Movimientos del período</small></div></div>
    <div class="col-6 col-xl-3"><div class="bg-white border rounded-4 p-3 h-100 shadow-sm"><div class="text-secondary fw-semibold">Mayor proveedor</div><div class="fs-5 fw-bold text-dark mt-2 text-truncate" title="{{ $totales['proveedor_principal'] }}">{{ $totales['proveedor_principal'] }}</div><small class="text-secondary">Por monto invertido</small></div></div>
</div>

<div class="bg-white border rounded-4 shadow-sm p-3 mb-3">
    <div class="d-flex flex-wrap gap-2 mb-3">
        @foreach(['hoy'=>'Hoy','semana'=>'Semana','mes'=>'Este mes','mes_anterior'=>'Mes anterior','anio'=>'Año','todos'=>'Todo'] as $valor=>$etiqueta)
            <a class="btn {{ $periodo === $valor ? 'btn-primary fw-bold' : 'btn-outline-secondary fw-semibold' }}" href="{{ route('compras.flujo', array_merge(request()->except('periodo'), ['periodo'=>$valor])) }}">{{ $etiqueta }}</a>
        @endforeach
    </div>
    <form method="GET" action="{{ route('compras.flujo') }}" class="row g-2 align-items-end">
        <input type="hidden" name="periodo" value="{{ $periodo }}">
        <div class="col-12 col-md-4"><label for="filtroProveedor" class="form-label fw-semibold">Proveedor</label>
            <input id="filtroProveedor" class="form-control" name="proveedor" value="{{ $proveedorSeleccionado }}" list="listaProveedoresFlujo" placeholder="Todos los proveedores">
            <datalist id="listaProveedoresFlujo">@foreach($proveedoresLista as $nombre)<option value="{{ $nombre }}">@endforeach</datalist>
        </div>
        <div class="col-12 col-md-5"><label for="buscarCompra" class="form-label fw-semibold">Producto, código o marca</label><input id="buscarCompra" class="form-control" name="buscar" value="{{ $buscar }}" placeholder="Buscar en las entradas"></div>
        <div class="col-6 col-md-1 d-grid"><button class="btn btn-primary fw-semibold"><i class="bi bi-search"></i><span class="visually-hidden">Buscar</span></button></div>
        <div class="col-6 col-md-2 d-grid"><a class="btn btn-outline-secondary" href="{{ route('compras.flujo') }}">Limpiar filtros</a></div>
    </form>
    @if($totales['top_proveedores'])
        <div class="border-top mt-3 pt-3 d-flex align-items-center flex-wrap gap-2">
            <span class="fw-semibold text-secondary"><i class="bi bi-building text-primary me-1"></i>Top proveedores:</span>
            @foreach($totales['top_proveedores'] as $item)
                <a class="btn btn-sm btn-light border rounded-pill fw-semibold" href="{{ route('compras.flujo', array_merge(request()->except('proveedor'), ['proveedor'=>$item['proveedor']])) }}">{{ $item['proveedor'] }} <span class="badge bg-primary-subtle text-primary-emphasis ms-1">{{ $monedaSimbolo }} {{ number_format($item['inversion'], 0) }}</span></a>
            @endforeach
        </div>
    @endif
</div>

<div class="bg-white border rounded-4 shadow-sm overflow-hidden">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 p-3 border-bottom">
        <h5 class="fw-bold m-0 text-dark"><i class="bi bi-box-arrow-in-down text-primary me-2"></i>Detalle de entradas</h5>
        <span class="text-secondary">{{ implode(' · ', $filtros) }}</span>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light"><tr><th class="ps-3">Fecha</th><th>Código</th><th>Producto</th><th class="text-end">Cantidad</th><th class="text-end">Costo unitario</th><th class="text-end">Inversión</th><th>Proveedor / origen</th><th>Responsable</th><th>Motivo</th></tr></thead>
            <tbody>
            @forelse($movimientos as $movimiento)
                @php $proveedor = $movimiento->proveedorRecord; $nombre = $movimiento->proveedor_nombre; $unitario = $movimiento->costo_unitario_calculado; $total = $movimiento->costo_total_calculado; @endphp
                <tr>
                    <td class="ps-3 text-nowrap">{{ \Carbon\Carbon::parse($movimiento->fecha)->format('d/m/Y H:i') }}</td>
                    <td><span class="badge bg-light text-dark border font-monospace">{{ $movimiento->producto->codigo ?? 'N/A' }}</span></td>
                    <td><span class="fw-semibold text-dark">{{ $movimiento->producto->nombre ?? 'Producto no encontrado' }}</span><small class="d-block text-secondary">{{ $movimiento->producto->marca->nombre ?? 'Genérico' }} · {{ $movimiento->producto->categoria->nombre ?? 'General' }}</small></td>
                    <td class="text-end text-nowrap">{{ number_format($movimiento->cantidad) }} {{ $movimiento->producto->unidad->nombre ?? 'u.' }}</td>
                    <td class="text-end text-nowrap">{{ $monedaSimbolo }} {{ number_format($unitario, 2) }}</td>
                    <td class="text-end fw-semibold text-nowrap" style="font-variant-numeric:tabular-nums">{{ $monedaSimbolo }} {{ number_format($total, 2) }}</td>
                    <td>@if($proveedor)<a class="text-decoration-none fw-semibold" href="{{ route('compras.proveedores.show', $proveedor->id) }}">{{ $nombre }}</a>@else<span>{{ $nombre }}</span>@endif</td>
                    <td>{{ $movimiento->usuario->name ?? 'Sistema' }}</td>
                    <td>{{ $movimiento->motivo ?: 'Ingreso de stock' }}</td>
                </tr>
            @empty
                <tr><td colspan="9" class="text-center py-5 text-secondary">No se encontraron entradas para los filtros seleccionados.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
