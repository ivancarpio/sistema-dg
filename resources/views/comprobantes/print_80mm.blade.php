<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $venta->numero_identificador }} - Ticket 80mm</title>
    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }
        body {
            font-family: 'Courier New', Courier, monospace, 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            font-size: 12px;
            line-height: 1.3;
            color: #000;
            background: #fff;
            padding: 10px;
            width: 76mm;
            margin: 0 auto;
        }
        .text-center { text-align: center; }
        .text-right { text-align: right; }
        .text-left { text-align: left; }
        .font-bold { font-weight: bold; }
        .uppercase { text-transform: uppercase; }

        .logo {
            max-width: 140px;
            max-height: 60px;
            margin: 0 auto 6px auto;
            display: block;
            filter: grayscale(100%);
        }

        .divider {
            border-top: 1px dashed #000;
            margin: 6px 0;
        }
        .divider-double {
            border-top: 2px solid #000;
            margin: 6px 0;
        }

        .header {
            margin-bottom: 8px;
        }
        .company-name {
            font-size: 15px;
            font-weight: 800;
            text-align: center;
            letter-spacing: 0.5px;
        }
        .company-meta {
            font-size: 11px;
            text-align: center;
            color: #111;
        }

        .doc-box {
            text-align: center;
            padding: 4px 0;
            font-size: 13px;
            font-weight: 800;
        }

        .info-table {
            width: 100%;
            font-size: 11px;
            margin-bottom: 4px;
        }
        .info-table td {
            vertical-align: top;
            padding: 1px 0;
        }

        .items-table {
            width: 100%;
            font-size: 11px;
            border-collapse: collapse;
            margin: 4px 0;
        }
        .items-table th {
            border-top: 1px dashed #000;
            border-bottom: 1px dashed #000;
            padding: 3px 0;
            text-align: left;
        }
        .items-table td {
            padding: 2px 0;
            vertical-align: top;
        }

        .totals-table {
            width: 100%;
            font-size: 11px;
            margin-top: 4px;
        }
        .totals-table td {
            padding: 2px 0;
        }
        .total-big {
            font-size: 14px;
            font-weight: 900;
        }

        .qr-section {
            text-align: center;
            margin-top: 8px;
        }
        .qr-img {
            width: 110px;
            height: 110px;
            display: block;
            margin: 4px auto;
        }
        .hash-code {
            font-size: 9px;
            word-break: break-all;
            text-align: center;
            color: #333;
        }
        .legal-notice {
            font-size: 9px;
            text-align: center;
            margin-top: 4px;
            line-height: 1.2;
        }

        @media print {
            body {
                width: 76mm;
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
            padding: 8px 16px;
            border-radius: 6px;
            text-decoration: none;
            font-family: sans-serif;
            font-size: 12px;
            font-weight: bold;
            margin-bottom: 10px;
            border: none;
            cursor: pointer;
        }
    </style>
</head>
<body>

    <div class="no-print" style="text-align: center; margin-bottom: 12px; padding-bottom: 8px; border-bottom: 1px solid #ccc;">
        <button class="btn-print" onclick="window.print()">🖨️ Imprimir Ticket (80mm)</button>
    </div>

    @php
        $sim = $monedaSimbolo ?? \App\Models\Configuracion::monedaSimbolo();
        $empNombre = $empresa['nombre'] ?? \App\Models\Configuracion::get('nombre_empresa', $configFiscal->nombre_comercial ?: 'DISTRIBUIDORA GUADALUPE');
        $empDir    = $empresa['direccion'] ?? \App\Models\Configuracion::get('direccion_empresa', $configFiscal->direccion_fiscal ?: '');
        $empTel    = $empresa['telefono'] ?? \App\Models\Configuracion::get('telefono_empresa', $configFiscal->telefono ?: '');
        $empPie    = $empresa['pie'] ?? \App\Models\Configuracion::get('pie_ticket', '¡Gracias por su compra!');
    @endphp

    <!-- ENCABEZADO -->
    <div class="header">
        @if(!empty($logoBase64))
            <img src="{{ $logoBase64 }}" class="logo" alt="Logo">
        @endif
        <div class="company-name">{{ $empNombre }}</div>
        @if($venta->es_comprobante_electronico)
            @if($configFiscal->razon_social && strtoupper($configFiscal->razon_social) !== strtoupper($empNombre))
                <div class="company-meta font-bold">{{ $configFiscal->razon_social }}</div>
            @endif
            <div class="company-meta font-bold">R.U.C. Nº {{ $configFiscal->ruc }}</div>
        @endif
        @if($empDir)
            <div class="company-meta">{{ $empDir }}</div>
        @endif
        @if($empTel)
            <div class="company-meta">Teléf: {{ $empTel }}</div>
        @endif
    </div>

    <div class="divider"></div>

    <!-- TÍTULO DE COMPROBANTE -->
    <div class="doc-box">
        @if($venta->tipo_documento === '01')
            FACTURA ELECTRÓNICA
        @elseif($venta->tipo_documento === '03')
            BOLETA DE VENTA ELECTRÓNICA
        @else
            NOTA DE VENTA
        @endif
        <br>
        {{ $venta->numero_identificador }}
    </div>

    <div class="divider"></div>

    <!-- DATOS DEL COMPROBANTE Y CLIENTE -->
    <table class="info-table">
        <tr>
            <td style="width: 32%;">Fecha Emisión:</td>
            <td class="font-bold">{{ \Carbon\Carbon::parse($venta->fecha)->format('d/m/Y H:i') }}</td>
        </tr>
        @if($venta->usuario)
        <tr>
            <td>Cajero:</td>
            <td>{{ $venta->usuario->name }}</td>
        </tr>
        @endif
        <tr>
            <td>Cliente:</td>
            <td class="font-bold uppercase">{{ $venta->cliente ?: 'CLIENTE VARIOS' }}</td>
        </tr>
        @php
            $cli = $venta->clienteRelacionado;
            $docNum = $cli?->numero_documento ?: ($cli?->ci_nit ?: '');
            $tipoDocLbl = ($venta->tipo_documento === '01') ? 'RUC' : 'DNI/Doc';
        @endphp
        @if($docNum)
        <tr>
            <td>{{ $tipoDocLbl }}:</td>
            <td class="font-bold">{{ $docNum }}</td>
        </tr>
        @endif
        @if($cli?->direccion)
        <tr>
            <td>Dirección:</td>
            <td>{{ $cli->direccion }}</td>
        </tr>
        @endif
        <tr>
            <td>Pago:</td>
            <td class="font-bold uppercase">{{ $venta->condicion_pago_legible }}</td>
        </tr>
    </table>

    <!-- TABLA DE ARTÍCULOS -->
    <table class="items-table">
        <thead>
            <tr>
                <th style="width: 55%;">DESCRIPCIÓN</th>
                <th style="width: 15%; text-align: center;">CANT</th>
                <th style="width: 15%; text-align: right;">P.U.</th>
                <th style="width: 15%; text-align: right;">TOTAL</th>
            </tr>
        </thead>
        <tbody>
            @foreach($venta->detalles as $det)
                @php
                    $prodNombre = $det->producto?->nombre ?: 'Producto';
                    $cant = floatval($det->cantidad);
                    $cantStr = ($cant == floor($cant)) ? number_format($cant, 0) : number_format($cant, 2);
                @endphp
                <tr>
                    <td colspan="4" style="padding-top: 3px; font-weight: bold;">
                        {{ $prodNombre }}
                        @if($det->unidad_medida)
                            <span style="font-size: 9px; font-weight: normal;">({{ $det->unidad_medida }})</span>
                        @endif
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

    <!-- TOTALES Y DESGLOSE FISCAL -->
    <table class="totals-table">
        @if($venta->es_comprobante_electronico)
            @php
                $porcIgv80 = floatval($configFiscal->porcentaje_igv ?? 18);
                $factorIgv80 = $porcIgv80 > 0 ? (1 + ($porcIgv80 / 100)) : 1;
                $grav80 = $venta->subtotal_gravado > 0 ? $venta->subtotal_gravado : ($venta->total / $factorIgv80);
                $igv80  = $venta->igv > 0 ? $venta->igv : ($venta->total - $grav80);
            @endphp
            @if($configFiscal->aplica_igv || $venta->subtotal_gravado > 0)
                <tr>
                    <td class="text-right">Op. Gravada:</td>
                    <td class="text-right font-bold" style="width: 35%;">
                        {{ $sim }} {{ number_format($grav80, 2) }}
                    </td>
                </tr>
                <tr>
                    <td class="text-right">I.G.V. ({{ number_format($porcIgv80, 0) }}%):</td>
                    <td class="text-right font-bold">
                        {{ $sim }} {{ number_format($igv80, 2) }}
                    </td>
                </tr>
            @else
                <tr>
                    <td class="text-right">Op. Exonerada:</td>
                    <td class="text-right font-bold" style="width: 35%;">
                        {{ $sim }} {{ number_format($venta->subtotal_exonerado ?: $venta->total, 2) }}
                    </td>
                </tr>
            @endif
        @endif
        <tr class="total-big">
            <td class="text-right" style="padding-top: 4px;">TOTAL A PAGAR:</td>
            <td class="text-right" style="padding-top: 4px;">
                {{ $sim }} {{ number_format($venta->total, 2) }}
            </td>
        </tr>
    </table>

    @if(floatval($venta->saldo_pendiente ?? 0) > 0)
        <div class="divider"></div>
        <table class="info-table font-bold">
            <tr>
                <td>Adelanto / Pagado:</td>
                <td class="text-right">{{ $sim }} {{ number_format($venta->monto_pagado ?? 0, 2) }}</td>
            </tr>
            <tr style="color: #b91c1c;">
                <td>SALDO PENDIENTE:</td>
                <td class="text-right">{{ $sim }} {{ number_format($venta->saldo_pendiente, 2) }}</td>
            </tr>
        </table>
    @endif

    <!-- CÓDIGO QR Y HASH SUNAT (Si es Boleta o Factura Electrónica) -->
    @if($venta->es_comprobante_electronico)
        <div class="divider"></div>
        <div class="qr-section">
            @php
                $cliQr80 = $venta->clienteRelacionado;
                $tipoDocCliQr80 = $cliQr80?->tipo_documento_identidad ?: ($venta->tipo_documento === '01' ? '6' : '1');
                $numDocCliQr80  = $cliQr80?->numero_documento ?: ($cliQr80?->ci_nit ?: '');
                $qrContent = $venta->qr_data ?: "{$configFiscal->ruc}|{$venta->tipo_documento}|{$venta->serie}|{$venta->correlativo}|{$venta->igv}|{$venta->total}|" . \Carbon\Carbon::parse($venta->fecha)->format('Y-m-d') . "|{$tipoDocCliQr80}|{$numDocCliQr80}|{$venta->hash_cpe}|";
                $qrUrl = "https://api.qrserver.com/v1/create-qr-code/?size=120x120&data=" . urlencode($qrContent);
            @endphp
            <img src="{{ $qrUrl }}" class="qr-img" alt="Código QR SUNAT">
            
            @if($venta->hash_cpe)
                <div class="hash-code">
                    <strong>Código Hash (DigestValue):</strong><br>
                    {{ $venta->hash_cpe }}
                </div>
            @endif

            <div class="legal-notice">
                Representación impresa de la {{ $venta->tipo_documento === '01' ? 'FACTURA ELECTRÓNICA' : 'BOLETA DE VENTA ELECTRÓNICA' }}<br>
                Consulte su comprobante en www.sunat.gob.pe
            </div>
        </div>
    @endif

    <div class="divider-double"></div>

    <div class="text-center" style="font-size: 11px; margin-top: 4px;">
        {{ $empPie }}
    </div>

</body>
</html>
