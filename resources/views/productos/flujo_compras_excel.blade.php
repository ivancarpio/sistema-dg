@php
    $monedaSimbolo = \App\Models\Configuracion::monedaSimbolo();
@endphp
<table>
    <thead>
        <tr>
            <th colspan="13" style="font-weight: bold; font-size: 14pt; color: #0f172a;">
                DISTRIBUIDORA GUADALUPE — REPORTE DE FLUJO DE COMPRAS E INVERSIÓN EN INVENTARIO
            </th>
        </tr>
        <tr>
            <th colspan="13" style="font-size: 9pt; color: #64748b;">
                Generado el: {{ $fecha }} | Filtros aplicados: {{ $filtros['descripcion'] ?? 'Todo el período' }}
            </th>
        </tr>
        <tr>
            <th colspan="13"></th>
        </tr>
        <tr style="background-color: #0f766e; color: #ffffff; font-weight: bold; text-align: center;">
            <th style="border: 1px solid #94a3b8; text-align: center; width: 40px;">N°</th>
            <th style="border: 1px solid #94a3b8; text-align: center; width: 110px;">FECHA Y HORA</th>
            <th style="border: 1px solid #94a3b8; text-align: center; width: 90px;">CÓDIGO</th>
            <th style="border: 1px solid #94a3b8; text-align: left; width: 220px;">PRODUCTO</th>
            <th style="border: 1px solid #94a3b8; text-align: center; width: 100px;">MARCA</th>
            <th style="border: 1px solid #94a3b8; text-align: center; width: 110px;">CATEGORÍA</th>
            <th style="border: 1px solid #94a3b8; text-align: center; width: 90px;">CANTIDAD</th>
            <th style="border: 1px solid #94a3b8; text-align: center; width: 80px;">UNIDAD</th>
            <th style="border: 1px solid #94a3b8; text-align: right; width: 110px;">COSTO UNIT. ({{ $monedaSimbolo }})</th>
            <th style="border: 1px solid #94a3b8; text-align: right; width: 130px;">TOTAL INVERTIDO ({{ $monedaSimbolo }})</th>
            <th style="border: 1px solid #94a3b8; text-align: left; width: 160px;">PROVEEDOR / ORIGEN</th>
            <th style="border: 1px solid #94a3b8; text-align: center; width: 110px;">RESPONSABLE</th>
            <th style="border: 1px solid #94a3b8; text-align: left; width: 220px;">MOTIVO / OBSERVACIÓN</th>
        </tr>
    </thead>
    <tbody>
        @php
            $sumCantidad = 0;
            $sumInversion = 0;
        @endphp
        @forelse($movimientos as $index => $m)
        @php
            $prod = $m->producto;
            $cant = (float)($m->cantidad ?? 0);
            $costoUnit = (float)($m->costo_unitario > 0 ? $m->costo_unitario : ($prod->costo ?? 0));
            $costoTotal = (float)($m->costo_total > 0 ? $m->costo_total : ($cant * $costoUnit));

            $sumCantidad += $cant;
            $sumInversion += $costoTotal;

            $prov = $m->proveedor ?: (optional($m->cotizacion)->destinatario_empresa ?: (optional($m->cotizacion)->destinatario_nombre ?: 'Reposición General'));
        @endphp
        <tr>
            <td style="border: 1px solid #e2e8f0; text-align: center;">{{ $index + 1 }}</td>
            <td style="border: 1px solid #e2e8f0; text-align: center;">{{ \Carbon\Carbon::parse($m->fecha)->format('d/m/Y H:i') }}</td>
            <td style="border: 1px solid #e2e8f0; text-align: center; font-weight: bold;">{{ optional($prod)->codigo ?? 'N/A' }}</td>
            <td style="border: 1px solid #e2e8f0; text-align: left;">{{ optional($prod)->nombre ?? 'Producto no encontrado' }}</td>
            <td style="border: 1px solid #e2e8f0; text-align: center;">{{ optional(optional($prod)->marca)->nombre ?? 'Genérico' }}</td>
            <td style="border: 1px solid #e2e8f0; text-align: center;">{{ optional(optional($prod)->categoria)->nombre ?? 'Sin categoría' }}</td>
            <td style="border: 1px solid #e2e8f0; text-align: center; font-weight: bold; color: #0f766e;">+{{ number_format($cant, 0) }}</td>
            <td style="border: 1px solid #e2e8f0; text-align: center;">{{ optional(optional($prod)->unidad)->nombre ?? 'u.' }}</td>
            <td style="border: 1px solid #e2e8f0; text-align: right;">{{ number_format($costoUnit, 2) }}</td>
            <td style="border: 1px solid #e2e8f0; text-align: right; font-weight: bold; color: #0f766e;">{{ number_format($costoTotal, 2) }}</td>
            <td style="border: 1px solid #e2e8f0; text-align: left; font-weight: 600;">{{ $prov }}</td>
            <td style="border: 1px solid #e2e8f0; text-align: center;">{{ optional($m->usuario)->name ?? 'Sistema' }}</td>
            <td style="border: 1px solid #e2e8f0; text-align: left;">{{ $m->motivo ?? 'Ingreso de inventario' }}</td>
        </tr>
        @empty
        <tr>
            <td colspan="13" style="border: 1px solid #e2e8f0; text-align: center; padding: 15px; color: #64748b;">
                No se registraron movimientos de reposición o compra para el período seleccionado.
            </td>
        </tr>
        @endforelse
    </tbody>
    <tfoot>
        <tr style="background-color: #f1f5f9; font-weight: bold;">
            <td colspan="6" style="border: 1px solid #94a3b8; text-align: right;">TOTALES DEL PERÍODO:</td>
            <td style="border: 1px solid #94a3b8; text-align: center; color: #0f766e;">+{{ number_format($sumCantidad, 0) }}</td>
            <td style="border: 1px solid #94a3b8;"></td>
            <td style="border: 1px solid #94a3b8;"></td>
            <td style="border: 1px solid #94a3b8; text-align: right; color: #0f766e; font-size: 11pt;">{{ number_format($sumInversion, 2) }}</td>
            <td colspan="3" style="border: 1px solid #94a3b8;"></td>
        </tr>
    </tfoot>
</table>
