@extends('layouts.app')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <h2 class="h3 fw-bold mb-0">Bitácora de precios</h2>
    <a class="btn btn-outline-primary" href="{{ route('productos.precios') }}">Volver a Gestión de precios</a>
</div>
@php
    $metodos = ['porcentaje' => 'Porcentaje', 'excel' => 'Excel', 'lista' => 'Lista', 'pos' => 'POS · Catálogo', 'pos_venta' => 'POS · Solo esta venta', 'producto' => 'Ficha de producto'];
    $campos += ['precio_venta_media_caja' => 'Ocasional por media caja', 'precio_cliente_media_caja' => 'Regular por media caja'];
@endphp
<div class="card border-0 shadow-sm p-3">
    <div class="table-responsive">
        <table class="table table-striped align-middle">
            <thead class="table-light">
                <tr><th>Fecha</th><th>Producto</th><th>Tarifa</th><th>Anterior</th><th>Nuevo</th><th>Usuario</th><th>Método</th><th>Motivo</th></tr>
            </thead>
            <tbody>
                @forelse($cambios as $cambio)
                    <tr>
                        <td>{{ \Illuminate\Support\Carbon::parse($cambio->created_at)->format('d/m/Y H:i') }}</td>
                        <td>{{ $cambio->producto_nombre }}<small class="d-block text-muted">{{ $cambio->producto_codigo }}</small></td>
                        <td>{{ $campos[$cambio->campo] ?? $cambio->campo }}</td>
                        <td>{{ $cambio->precio_anterior === null ? 'Sin tarifa' : number_format($cambio->precio_anterior, 2) }}</td>
                        <td>{{ $cambio->precio_nuevo === null ? 'Sin tarifa' : number_format($cambio->precio_nuevo, 2) }}</td>
                        <td>{{ $cambio->usuario_nombre }}</td>
                        <td>{{ $metodos[$cambio->metodo] ?? $cambio->metodo }}@if($cambio->venta_id)<small class="d-block text-muted">Venta #{{ $cambio->venta_id }}</small>@endif</td>
                        <td>{{ filled($cambio->motivo) ? $cambio->motivo : 'Sin motivo' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="text-center text-muted">Todavía no hay cambios registrados.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $cambios->links('pagination::bootstrap-5') }}
</div>
@endsection
