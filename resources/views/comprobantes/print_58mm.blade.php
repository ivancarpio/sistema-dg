<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $venta->numero_identificador }} - Ticket 58mm</title>
    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }
        body {
            font-family: 'Courier New', Courier, monospace, 'Segoe UI', Tahoma, sans-serif;
            font-size: 10px;
            line-height: 1.25;
            color: #000;
            background: #fff;
            padding: 4px;
            width: 54mm;
            margin: 0 auto;
        }
        .text-center { text-align: center; }
        .text-right { text-align: right; }
        .text-left { text-align: left; }
        .font-bold { font-weight: bold; }
        .uppercase { text-transform: uppercase; }

        .logo {
            max-width: 100px;
            max-height: 45px;
            margin: 0 auto 4px auto;
            display: block;
            filter: grayscale(100%);
        }

        .divider {
            border-top: 1px dashed #000;
            margin: 4px 0;
        }
        .divider-double {
            border-top: 2px solid #000;
            margin: 4px 0;
        }

        .header {
            margin-bottom: 4px;
        }
        .company-name {
            font-size: 12px;
            font-weight: 800;
            text-align: center;
        }
        .company-meta {
            font-size: 9px;
            text-align: center;
            color: #111;
        }

        .doc-box {
            text-align: center;
            padding: 2px 0;
            font-size: 11px;
            font-weight: 800;
        }

        .info-table {
            width: 100%;
            font-size: 9.5px;
            margin-bottom: 2px;
        }
        .info-table td {
            vertical-align: top;
            padding: 1px 0;
        }

        .items-table {
            width: 100%;
            font-size: 9px;
            border-collapse: collapse;
            margin: 3px 0;
        }
        .items-table th {
            border-top: 1px dashed #000;
            border-bottom: 1px dashed #000;
            padding: 2px 0;
            text-align: left;
        }
        .items-table td {
            padding: 1px 0;
            vertical-align: top;
        }

        .totals-table {
            width: 100%;
            font-size: 9.5px;
            margin-top: 3px;
        }
        .totals-table td {
            padding: 1px 0;
        }
        .total-big {
            font-size: 12px;
            font-weight: 900;
        }

        .qr-section {
            text-align: center;
            margin-top: 6px;
        }
        .qr-img {
            width: 90px;
            height: 90px;
            display: block;
            margin: 2px auto;
        }
        .hash-code {
            font-size: 8px;
            word-break: break-all;
            text-align: center;
            color: #333;
        }
        .legal-notice {
            font-size: 8px;
            text-align: center;
            margin-top: 2px;
            line-height: 1.15;
        }

        @media print {
            body {
                width: 54mm;
                padding: 0;
                margin: 0;
            }
            .no-print {
                display: none !important;
            }
        }
        .btn-print {
            display: inline-block;
            background: #0284c7;
            color: #fff;
            padding: 6px 12px;
            border-radius: 4px;
            text-decoration: none;
            font-family: sans-serif;
            font-size: 11px;
            font-weight: bold;
            margin-bottom: 8px;
            border: none;
            cursor: pointer;
        }
    </style>
</head>
<body>

    <div class="no-print" style="text-align: center; margin-bottom: 8px; padding-bottom: 6px; border-bottom: 1px solid #ccc;">
        <button class="btn-print" onclick="window.print()">🖨️ Imprimir Ticket (58mm)</button>
    </div>

    @php
        $sim = $monedaSimbolo ?? \App\Models\Configuracion::monedaSimbolo();
        $empNombre = $empresa['nombre'] ?? \App\Models\Configuracion::get('nombre_empresa', $configFiscal->nombre_comercial ?: 'DISTRIBUIDORA GUADALUPE');
        $empDir    = $empresa['direccion'] ?? \App\Models\Configuracion::get('direccion_empresa', $configFiscal->direccion_fiscal ?: '');
        $empPie    = $empresa['pie'] ?? \App\Models\Configuracion::get('pie_ticket', '¡Gracias por su preferencia!');
    @endphp

    <!-- ENCABEZADO -->
    <div class="header">
        @if(!empty($logoBase64))
            <img src="{{ $logoBase64 }}" class="logo" alt="Logo">
        @endif
        <div class="company-name">{{ $empNombre }}</div>
        @if($venta->es_comprobante_electronico)
            <div class="company-meta font-bold">R.U.C. Nº {{ $configFiscal->ruc }}</div>
        @endif
        @if($empDir)
            <div class="company-meta">{{ $empDir }}</div>
        @endif
    </div>

    <div class="divider"></div>

    <!-- TÍTULO DE COMPROBANTE -->
    <div class="doc-box">
        @if($venta->tipo_documento === '01')
            FACTURA ELECTRÓNICA
        @elseif($venta->tipo_documento === '03')
            BOLETA ELECTRÓNICA
        @else
            NOTA DE VENTA
        @endif
        <br>
        {{ $venta->numero_identificador }}
    </div>

    <div class="divider"></div>

    <!-- DATOS DEL CLIENTE -->
    <table class="info-table">
        <tr>
            <td style="width: 35%;">Fecha:</td>
            <td class="font-bold">{{ \Carbon\Carbon::parse($venta->fecha)->format('d/m/y H:i') }}</td>
        </tr>
        <tr>
            <td>Cliente:</td>
            <td class="font-bold uppercase">{{ $venta->cliente ?: 'CLIENTE VARIOS' }}</td>
        </tr>
        @php
            $cli = $venta->clienteRelacionado;
            $docNum = $cli?->numero_documento ?: ($cli?->ci_nit ?: '');
        @endphp
        @if($docNum)
        <tr>
            <td>Doc:</td>
            <td class="font-bold">{{ $docNum }}</td>
        </tr>
        @endif
        <tr>
            <td>Pago:</td>
            <td class="font-bold uppercase">{{ $venta->condicion_pago_legible }}</td>
        </tr>
    </table>

    <!-- ARTÍCULOS -->
    <table class="items-table">
        <thead>
            <tr>
                <th style="width: 50%;">ITEM</th>
                <th style="width: 15%; text-align: center;">CANT</th>
                <th style="width: 15%; text-align: right;">P.U.</th>
                <th style="width: 20%; text-align: right;">TOTAL</th>
            </tr>
        </thead>
        <tbody>
            @foreach($venta->detalles as $det)
                @php
                    $prodNombre = $det->producto?->nombre ?: 'Producto';
                    $cant = floatval($det->cantidad);
                    $cantStr = ($cant == floor($cant)) ? number_format($cant, 0) : number_format($cant, 1);
                @endphp
                <tr>
                    <td colspan="4" style="font-weight: bold; padding-top: 2px;">
                        {{ $prodNombre }}
                    </td>
                </tr>
                <tr>
                    <td></td>
                    <td class="text-center">{{ $cantStr }}</td>
                    <td class="text-right">{{ number_format($det->precio_unitario, 2) }}</td>
                    <td class="text-right font-bold">{{ number_format($det->subtotal, 2) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <div class="divider"></div>

    <!-- TOTALES -->
    <table class="totals-table">
        @if($venta->es_comprobante_electronico)
            @php
                $porcIgv58 = floatval($configFiscal->porcentaje_igv ?? 18);
                $factorIgv58 = $porcIgv58 > 0 ? (1 + ($porcIgv58 / 100)) : 1;
                $grav58 = $venta->subtotal_gravado > 0 ? $venta->subtotal_gravado : ($venta->total / $factorIgv58);
                $igv58  = $venta->igv > 0 ? $venta->igv : ($venta->total - $grav58);
            @endphp
            @if($configFiscal->aplica_igv || $venta->subtotal_gravado > 0)
                <tr>
                    <td class="text-right">Op. Gravada:</td>
                    <td class="text-right font-bold" style="width: 40%;">
                        {{ $sim }} {{ number_format($grav58, 2) }}
                    </td>
                </tr>
                <tr>
                    <td class="text-right">I.G.V. ({{ number_format($porcIgv58, 0) }}%):</td>
                    <td class="text-right font-bold">
                        {{ $sim }} {{ number_format($igv58, 2) }}
                    </td>
                </tr>
            @else
                <tr>
                    <td class="text-right">Op. Exonerada:</td>
                    <td class="text-right font-bold" style="width: 40%;">
                        {{ $sim }} {{ number_format($venta->subtotal_exonerado ?: $venta->total, 2) }}
                    </td>
                </tr>
            @endif
        @endif
        <tr class="total-big">
            <td class="text-right" style="padding-top: 2px;">TOTAL:</td>
            <td class="text-right" style="padding-top: 2px;">
                {{ $sim }} {{ number_format($venta->total, 2) }}
            </td>
        </tr>
    </table>

    @if(floatval($venta->saldo_pendiente ?? 0) > 0)
        <div class="divider"></div>
        <table class="info-table font-bold">
            <tr>
                <td>Adelanto:</td>
                <td class="text-right">{{ $sim }} {{ number_format($venta->monto_pagado ?? 0, 2) }}</td>
            </tr>
            <tr style="color: #b91c1c;">
                <td>Saldo:</td>
                <td class="text-right">{{ $sim }} {{ number_format($venta->saldo_pendiente, 2) }}</td>
            </tr>
        </table>
    @endif

    <!-- QR SUNAT -->
    @if($venta->es_comprobante_electronico)
        <div class="divider"></div>
        <div class="qr-section">
            @php
                $cliQr58 = $venta->clienteRelacionado;
                $tipoDocCliQr58 = $cliQr58?->tipo_documento_identidad ?: ($venta->tipo_documento === '01' ? '6' : '1');
                $numDocCliQr58  = $cliQr58?->numero_documento ?: ($cliQr58?->ci_nit ?: '');
                $qrContent = $venta->qr_data ?: "{$configFiscal->ruc}|{$venta->tipo_documento}|{$venta->serie}|{$venta->correlativo}|{$venta->igv}|{$venta->total}|" . \Carbon\Carbon::parse($venta->fecha)->format('Y-m-d') . "|{$tipoDocCliQr58}|{$numDocCliQr58}|{$venta->hash_cpe}|";
                $qrUrl = "https://api.qrserver.com/v1/create-qr-code/?size=90x90&data=" . urlencode($qrContent);
            @endphp
            <img src="{{ $qrUrl }}" class="qr-img" alt="QR SUNAT">
            
            <div class="legal-notice">
                Representación impresa del comprobante electrónico.<br>
                Consulte en www.sunat.gob.pe
            </div>
        </div>
    @endif

    <div class="divider-double"></div>

    <div class="text-center" style="font-size: 9px; margin-top: 2px;">
        {{ $empPie }}
    </div>

</body>
</html>
