<table>
    <thead>
        <tr>
            <th colspan="13" style="font-size: 14pt; font-weight: bold; background-color: #0f172a; color: #ffffff; text-align: left; height: 35px;">
                REPORTE EJECUTIVO: ANÁLISIS DE RENTABILIDAD, ROTACIÓN Y CLIENTES
            </th>
        </tr>
        <tr>
            <th colspan="13" style="font-size: 9pt; color: #64748b; background-color: #f8fafc;">
                Generado: {{ $fecha }} | Filtros: {{ !empty($filtros['descripcion']) ? $filtros['descripcion'] : 'Completo' }}
            </th>
        </tr>
        <tr>
            <th colspan="13" style="font-size: 9pt; background-color: #f1f5f9; font-weight: bold;">
                Total Ventas: Bs. {{ number_format($totales['ingreso_total'] ?? 0, 2) }} | Costo CMV: Bs. {{ number_format($totales['costo_total'] ?? 0, 2) }} | Utilidad Bruta: Bs. {{ number_format($totales['utilidad_total'] ?? 0, 2) }} | Margen Promedio: {{ number_format($totales['margen_promedio'] ?? 0, 1) }}% | Productos Estancados: {{ $totales['productos_estancados'] ?? 0 }} (Bs. {{ number_format($totales['capital_estancado'] ?? 0, 2) }} inmovilizado)
            </th>
        </tr>
        <tr style="background-color: #1e293b; color: #ffffff;">
            <th style="font-weight: bold; text-align: center; background-color: #1e293b; color: #ffffff;">CÓDIGO</th>
            <th style="font-weight: bold; text-align: left; background-color: #1e293b; color: #ffffff;">PRODUCTO</th>
            <th style="font-weight: bold; text-align: center; background-color: #1e293b; color: #ffffff;">MARCA</th>
            <th style="font-weight: bold; text-align: center; background-color: #1e293b; color: #ffffff;">CATEGORÍA</th>
            <th style="font-weight: bold; text-align: right; background-color: #1e293b; color: #ffffff;">STOCK ACTUAL</th>
            <th style="font-weight: bold; text-align: right; background-color: #1e293b; color: #ffffff;">COSTO UNIT. (Bs.)</th>
            <th style="font-weight: bold; text-align: right; background-color: #1e293b; color: #ffffff;">PRECIO VENTA (Bs.)</th>
            <th style="font-weight: bold; text-align: right; background-color: #1e293b; color: #ffffff;">UNID. VENDIDAS</th>
            <th style="font-weight: bold; text-align: right; background-color: #1e293b; color: #ffffff;">VENTAS TOTAL (Bs.)</th>
            <th style="font-weight: bold; text-align: right; background-color: #1e293b; color: #ffffff;">COSTO CMV (Bs.)</th>
            <th style="font-weight: bold; text-align: right; background-color: #1e293b; color: #ffffff;">UTILIDAD (Bs.)</th>
            <th style="font-weight: bold; text-align: right; background-color: #1e293b; color: #ffffff;">MARGEN %</th>
            <th style="font-weight: bold; text-align: center; background-color: #1e293b; color: #ffffff;">ROTACIÓN / ESTADO</th>
            <th style="font-weight: bold; text-align: center; background-color: #1e293b; color: #ffffff;">ÚLTIMA VENTA</th>
            <th style="font-weight: bold; text-align: left; background-color: #1e293b; color: #ffffff;">TOP CLIENTES</th>
        </tr>
    </thead>
    <tbody>
        @forelse($items as $item)
        <tr>
            <td style="text-align: center;">{{ $item['codigo'] }}</td>
            <td style="text-align: left; font-weight: bold;">{{ $item['nombre'] }}</td>
            <td style="text-align: center;">{{ $item['marca'] }}</td>
            <td style="text-align: center;">{{ $item['categoria'] }}</td>
            <td style="text-align: right;">{{ number_format($item['stock'], 2) }} {{ $item['unidad'] }}</td>
            <td style="text-align: right;">{{ number_format($item['costo'], 2) }}</td>
            <td style="text-align: right;">{{ number_format($item['precio_venta'], 2) }}</td>
            <td style="text-align: right; font-weight: bold;">{{ number_format($item['cant_vendida'], 2) }}</td>
            <td style="text-align: right; font-weight: bold;">{{ number_format($item['ingreso_total'], 2) }}</td>
            <td style="text-align: right;">{{ number_format($item['costo_total'], 2) }}</td>
            <td style="text-align: right; font-weight: bold; color: {{ $item['utilidad_bruta'] >= 0 ? '#10b981' : '#ef4444' }};">
                {{ number_format($item['utilidad_bruta'], 2) }}
            </td>
            <td style="text-align: right; font-weight: bold;">{{ number_format($item['margen_pct'], 1) }}%</td>
            <td style="text-align: center;">{{ $item['estado_badge'] }}</td>
            <td style="text-align: center;">{{ $item['ultima_venta'] }}</td>
            <td style="text-align: left;">
                @if(!empty($item['top_clientes']))
                    {{ collect($item['top_clientes'])->map(fn($c) => $c['nombre'] . ' (' . number_format($c['cantidad'], 0) . ' u.)')->implode(', ') }}
                @else
                    -
                @endif
            </td>
        </tr>
        @empty
        <tr>
            <td colspan="15" style="text-align: center; color: #94a3b8;">No se encontraron productos para los criterios seleccionados.</td>
        </tr>
        @endforelse
    </tbody>
</table>
