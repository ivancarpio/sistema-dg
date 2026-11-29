<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>{{ $venta->numero_identificador }} - Comprobante A4</title>
    <style>
        @page {
            margin: 24px 30px;
        }
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }
        body {
            font-family: 'Helvetica Neue', 'Helvetica', Arial, sans-serif;
            font-size: 11px;
            color: #1e293b;
            line-height: 1.35;
            background: #ffffff;
        }

        .w-full { width: 100%; }
        .text-center { text-align: center; }
        .text-right { text-align: right; }
        .text-left { text-align: left; }
        .font-bold { font-weight: bold; }
        .uppercase { text-transform: uppercase; }

        /* Encabezado */
        .header-table {
            width: 100%;
            margin-bottom: 14px;
        }
        .header-left {
            width: 62%;
            vertical-align: top;
            padding-right: 15px;
        }
        .header-right {
            width: 38%;
            vertical-align: top;
        }

        .logo-img {
            max-height: 65px;
            max-width: 220px;
            display: block;
            margin-bottom: 6px;
        }
        .company-title {
            font-size: 16px;
            font-weight: 800;
            color: #0284c7;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 2px;
        }
        .company-subtitle {
            font-size: 11px;
            font-weight: 700;
            color: #334155;
            margin-bottom: 2px;
        }
        .company-info {
            font-size: 10px;
            color: #64748b;
            line-height: 1.3;
        }

        /* Recuadro RUC y Comprobante */
        .ruc-box {
            border: 2px solid #0284c7;
            border-radius: 8px;
            padding: 10px 12px;
            text-align: center;
            background-color: #f8fafc;
        }
        .ruc-title {
            font-size: 13px;
            font-weight: 800;
            color: #0f172a;
            margin-bottom: 4px;
        }
        .doc-type-title {
            font-size: 14px;
            font-weight: 800;
            color: #0284c7;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            background-color: #e0f2fe;
            padding: 4px 6px;
            border-radius: 4px;
            margin: 4px 0;
        }
        .doc-serie-correlativo {
            font-size: 14px;
            font-weight: 800;
            color: #0f172a;
            margin-top: 4px;
        }

        /* Recuadro Datos del Cliente */
        .client-box {
            width: 100%;
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            padding: 8px 12px;
            margin-bottom: 12px;
            background: #ffffff;
        }
        .client-table {
            width: 100%;
            font-size: 10.5px;
        }
        .client-table td {
            padding: 2px 4px;
            vertical-align: top;
        }
        .lbl {
            font-weight: 700;
            color: #475569;
            width: 18%;
        }
        .val {
            color: #0f172a;
            font-weight: 600;
        }

        /* Tabla de Productos / Ítems */
        .items-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 12px;
        }
        .items-table th {
            background-color: #0f172a;
            color: #ffffff;
            font-size: 10px;
            font-weight: 700;
            text-transform: uppercase;
            padding: 6px 8px;
            border: 1px solid #0f172a;
            letter-spacing: 0.3px;
        }
        .items-table td {
            border: 1px solid #e2e8f0;
            padding: 5px 8px;
            font-size: 10px;
            vertical-align: middle;
        }
        .items-table tr:nth-child(even) td {
            background-color: #f8fafc;
        }

        /* Bloque de Totales y Letras */
        .summary-table {
            width: 100%;
            margin-top: 4px;
            margin-bottom: 12px;
        }
        .summary-left {
            width: 58%;
            vertical-align: top;
            padding-right: 14px;
        }
        .summary-right {
            width: 42%;
            vertical-align: top;
        }

        .monto-letras-box {
            border: 1px solid #e2e8f0;
            border-radius: 6px;
            padding: 8px 10px;
            background-color: #f8fafc;
            margin-bottom: 8px;
            font-size: 10px;
        }

        .credito-alert {
            background: #fef3c7;
            border: 1px solid #fde68a;
            color: #92400e;
            padding: 6px 10px;
            border-radius: 5px;
            font-size: 10px;
            margin-bottom: 8px;
        }

        .totals-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 10.5px;
        }
        .totals-table td {
            padding: 4px 8px;
            border: 1px solid #e2e8f0;
        }
        .totals-table .total-lbl {
            background-color: #f1f5f9;
            font-weight: 700;
            color: #334155;
            text-align: right;
            width: 55%;
        }
        .totals-table .total-val {
            text-align: right;
            font-weight: 700;
            color: #0f172a;
        }
        .row-total-final td {
            background-color: #e0f2fe !important;
            color: #0369a1 !important;
            font-size: 12px;
            font-weight: 800;
            border: 1px solid #38bdf8 !important;
        }

        /* Sección Fiscal SUNAT / QR / Hash */
        .sunat-footer-box {
            border-top: 1px dashed #cbd5e1;
            padding-top: 10px;
            margin-top: 10px;
            width: 100%;
        }
        .qr-col {
            width: 18%;
            vertical-align: top;
            text-align: center;
        }
        .legal-col {
            width: 82%;
            vertical-align: middle;
            padding-left: 12px;
            font-size: 9px;
            color: #64748b;
            line-height: 1.35;
        }
        .hash-badge {
            background-color: #f1f5f9;
            border: 1px solid #e2e8f0;
            padding: 3px 6px;
            border-radius: 4px;
            font-family: monospace;
            font-size: 8.5px;
            color: #1e293b;
            margin-top: 4px;
            display: inline-block;
            word-break: break-all;
        }

        .footer-note {
            text-align: center;
            font-size: 9.5px;
            color: #94a3b8;
            margin-top: 14px;
        }
    </style>
</head>
<body>

    @php
        $sim = $monedaSimbolo ?? \App\Models\Configuracion::monedaSimbolo();
        $nomMoneda = $monedaNombre ?? (\App\Models\Configuracion::paisOperacion() === 'PE' ? 'SOLES' : 'BOLIVIANOS');
        $codMoneda = \App\Models\Configuracion::monedaPrincipal();
        $empNombre = $empresa['nombre'] ?? ($configFiscal->nombre_comercial ?: 'DISTRIBUIDORA GUADALUPE');
        $empDir    = $empresa['direccion'] ?? \App\Models\Configuracion::get('direccion_empresa', $configFiscal->direccion_fiscal ?: '');
        $empTel    = $empresa['telefono'] ?? \App\Models\Configuracion::get('telefono_empresa', $configFiscal->telefono ?: '');
        $empPie    = $empresa['pie'] ?? \App\Models\Configuracion::get('pie_ticket', '¡Gracias por su preferencia!');
    @endphp

    <!-- ENCABEZADO Y RECUADRO FISCAL -->
    <table class="header-table">
        <tr>
            <!-- COLUMNA IZQUIERDA: LOGO Y DATOS DE LA EMPRESA -->
            <td class="header-left">
                @if(!empty($logoBase64))
                    <img src="{{ $logoBase64 }}" class="logo-img" alt="Logo">
                @endif
                <div class="company-title">{{ $empNombre }}</div>
                @if($configFiscal->razon_social && strtoupper($configFiscal->razon_social) !== strtoupper($empNombre))
                    <div class="company-subtitle">{{ $configFiscal->razon_social }}</div>
                @endif
                <div class="company-info">
                    @if($empDir)
                        <div><strong>Dirección:</strong> {{ $empDir }}</div>
                    @endif
                    @if($empTel)
                        <div><strong>Teléfono:</strong> {{ $empTel }}</div>
                    @endif
                    <div><strong>Régimen:</strong> {{ $configFiscal->regimen_tributario }}</div>
                </div>
            </td>

            <!-- COLUMNA DERECHA: RECUADRO DE COMPROBANTE -->
            <td class="header-right">
                <div class="ruc-box">
                    <div class="ruc-title">R.U.C. Nº {{ $configFiscal->ruc }}</div>
                    <div class="doc-type-title">
                        @if($venta->tipo_documento === '01')
                            FACTURA ELECTRÓNICA
                        @elseif($venta->tipo_documento === '03')
                            BOLETA DE VENTA ELECTRÓNICA
                        @else
                            NOTA DE VENTA
                        @endif
                    </div>
                    <div class="doc-serie-correlativo">
                        Nº {{ $venta->numero_identificador }}
                    </div>
                </div>
            </td>
        </tr>
    </table>

    <!-- DATOS DEL CLIENTE Y EMISIÓN -->
    @php
        $cli = $venta->clienteRelacionado;
        $docNum = $cli?->numero_documento ?: ($cli?->ci_nit ?: '');
        $tipoDocNombre = ($venta->tipo_documento === '01') ? 'R.U.C.' : 'D.N.I. / DOC.';
    @endphp
    <div class="client-box">
        <table class="client-table">
            <tr>
                <td class="lbl">Señor(es):</td>
                <td class="val" style="width: 48%;">{{ $venta->cliente ?: 'CLIENTE VARIOS' }}</td>
                <td class="lbl">Fecha Emisión:</td>
                <td class="val">{{ \Carbon\Carbon::parse($venta->fecha)->format('d/m/Y H:i') }}</td>
            </tr>
            <tr>
                <td class="lbl">{{ $tipoDocNombre }}:</td>
                <td class="val">{{ $docNum ?: '—' }}</td>
                <td class="lbl">Moneda:</td>
                <td class="val">{{ $nomMoneda }} ({{ $codMoneda }})</td>
            </tr>
            <tr>
                <td class="lbl">Dirección:</td>
                <td class="val">{{ $cli?->direccion ?: '---' }}</td>
                <td class="lbl">Condición de Pago:</td>
                <td class="val uppercase">{{ $venta->condicion_pago_legible }}</td>
            </tr>
            @if($venta->usuario)
            <tr>
                <td class="lbl">Cajero / Asesor:</td>
                <td class="val" colspan="3">{{ $venta->usuario->name }}</td>
            </tr>
            @endif
        </table>
    </div>

    <!-- TABLA DE ARTÍCULOS DETALLADA -->
    <table class="items-table">
        <thead>
            <tr>
                <th style="width: 5%; text-align: center;">ÍTEM</th>
                <th style="width: 14%; text-align: center;">CÓDIGO</th>
                <th style="width: 9%; text-align: center;">CANT.</th>
                <th style="width: 9%; text-align: center;">UNIDAD</th>
                <th style="width: 39%;">DESCRIPCIÓN</th>
                <th style="width: 12%; text-align: right;">P. UNITARIO</th>
                <th style="width: 12%; text-align: right;">SUBTOTAL</th>
            </tr>
        </thead>
        <tbody>
            @foreach($venta->detalles as $idx => $det)
                @php
                    $prod = $det->producto;
                    $cant = floatval($det->cantidad);
                    $cantStr = ($cant == floor($cant)) ? number_format($cant, 0) : number_format($cant, 2);
                @endphp
                <tr>
                    <td class="text-center">{{ $idx + 1 }}</td>
                    <td class="text-center font-bold" style="color: #64748b;">{{ $prod?->codigo ?: '---' }}</td>
                    <td class="text-center font-bold">{{ $cantStr }}</td>
                    <td class="text-center">{{ $det->unidad_medida ?: 'NIU' }}</td>
                    <td>{{ $prod?->nombre ?: 'Producto' }}</td>
                    <td class="text-right">{{ $sim }} {{ number_format($det->precio_unitario, 2) }}</td>
                    <td class="text-right font-bold">{{ $sim }} {{ number_format($det->subtotal, 2) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <!-- RESUMEN TRIBUTARIO Y TOTALES -->
    <table class="summary-table">
        <tr>
            <!-- LADO IZQUIERDO: MONTOS EN LETRAS Y CONTROL DE CRÉDITO -->
            <td class="summary-left">
                <div class="monto-letras-box">
                    <strong>IMPORTE EN LETRAS:</strong><br>
                    SON: {{ strtoupper(\App\Models\ConfiguracionFiscal::montoEnLetras($venta->total, $nomMoneda)) }}
                </div>

                @if(floatval($venta->saldo_pendiente ?? 0) > 0)
                    <div class="credito-alert">
                        <strong>CONTROL DE VENTA A CRÉDITO:</strong><br>
                        Monto Adelantado: <strong>{{ $sim }} {{ number_format($venta->monto_pagado ?? 0, 2) }}</strong><br>
                        Saldo Pendiente por Cobrar: <strong>{{ $sim }} {{ number_format($venta->saldo_pendiente, 2) }}</strong>
                    </div>
                @endif

                @if($venta->comprobante_consolidado_id)
                    <div style="font-size: 9.5px; color: #0284c7; padding: 4px 8px; background: #e0f2fe; border-radius: 4px;">
                        Comprobante asociado al Comprobante Consolidado ID: #{{ $venta->comprobante_consolidado_id }}
                    </div>
                @endif
            </td>

            <!-- LADO DERECHO: DESGLOSE DE IMPUESTOS Y TOTAL -->
            <td class="summary-right">
                <table class="totals-table">
                    @php
                        $porcIgvPrint = floatval($configFiscal->porcentaje_igv ?? 18);
                        $factorIgvPrint = $porcIgvPrint > 0 ? (1 + ($porcIgvPrint / 100)) : 1;
                        $gravPrint = $venta->subtotal_gravado > 0 ? $venta->subtotal_gravado : ($venta->total / $factorIgvPrint);
                        $igvPrint  = $venta->igv > 0 ? $venta->igv : ($venta->total - $gravPrint);
                    @endphp
                    @if($configFiscal->aplica_igv || $venta->subtotal_gravado > 0)
                        <tr>
                            <td class="total-lbl">Op. Gravada:</td>
                            <td class="total-val">{{ $sim }} {{ number_format($gravPrint, 2) }}</td>
                        </tr>
                        <tr>
                            <td class="total-lbl">Op. Exonerada:</td>
                            <td class="total-val">{{ $sim }} {{ number_format($venta->subtotal_exonerado ?: 0, 2) }}</td>
                        </tr>
                        <tr>
                            <td class="total-lbl">I.G.V. ({{ number_format($porcIgvPrint, 0) }}%):</td>
                            <td class="total-val">{{ $sim }} {{ number_format($igvPrint, 2) }}</td>
                        </tr>
                    @else
                        <tr>
                            <td class="total-lbl">Op. Exonerada:</td>
                            <td class="total-val">{{ $sim }} {{ number_format($venta->subtotal_exonerado ?: $venta->total, 2) }}</td>
                        </tr>
                        <tr>
                            <td class="total-lbl">I.G.V. (0%):</td>
                            <td class="total-val">{{ $sim }} 0.00</td>
                        </tr>
                    @endif
                    <tr class="row-total-final">
                        <td class="total-lbl">TOTAL A PAGAR:</td>
                        <td class="total-val">{{ $sim }} {{ number_format($venta->total, 2) }}</td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>

    <!-- SECCIÓN SUNAT: QR, HASH Y LEYENDA LEGAL -->
    @if($venta->es_comprobante_electronico)
        <table class="sunat-footer-box">
            <tr>
                <td class="qr-col">
                    @php
                        $cliQrA4 = $venta->clienteRelacionado;
                        $tipoDocCliQr = $cliQrA4?->tipo_documento_identidad ?: ($venta->tipo_documento === '01' ? '6' : '1');
                        $numDocCliQr  = $cliQrA4?->numero_documento ?: ($cliQrA4?->ci_nit ?: '');
                        $qrContent = $venta->qr_data ?: "{$configFiscal->ruc}|{$venta->tipo_documento}|{$venta->serie}|{$venta->correlativo}|{$venta->igv}|{$venta->total}|" . \Carbon\Carbon::parse($venta->fecha)->format('Y-m-d') . "|{$tipoDocCliQr}|{$numDocCliQr}|{$venta->hash_cpe}|";
                        $qrUrl = "https://api.qrserver.com/v1/create-qr-code/?size=95x95&data=" . urlencode($qrContent);
                    @endphp
                    <img src="{{ $qrUrl }}" style="width: 80px; height: 80px;" alt="Código QR SUNAT">
                </td>
                <td class="legal-col">
                    <div>
                        <strong>Representación impresa de la {{ $venta->tipo_documento === '01' ? 'FACTURA ELECTRÓNICA' : 'BOLETA DE VENTA ELECTRÓNICA' }}.</strong><br>
                        Emitida conforme a la normativa de comprobantes de pago de la SUNAT.<br>
                        Para consultar el comprobante visite: <strong>www.sunat.gob.pe</strong>
                    </div>
                    @if($venta->hash_cpe)
                        <div class="hash-badge">
                            <strong>Código Hash CPE:</strong> {{ $venta->hash_cpe }}
                        </div>
                    @endif
                </td>
            </tr>
        </table>
    @endif

    <div class="footer-note">
        {{ $empPie }}
    </div>

</body>
</html>
