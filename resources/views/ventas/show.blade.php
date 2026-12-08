@extends('layouts.app')

@section('title', 'Comprobante ' . $venta->numero_identificador)

@section('content')
@php $sim = $monedaSimbolo ?? \App\Models\Configuracion::monedaSimbolo(); @endphp
<div class="container-fluid px-3 px-md-4 py-3">

    <!-- MENSAJES DE ESTADO FLASH -->
    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show border-0 shadow-sm d-flex align-items-center" role="alert">
            <i class="bi bi-check-circle-fill fs-4 me-2"></i>
            <div>{{ session('success') }}</div>
            <button type="button" class="btn-close ms-auto" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show border-0 shadow-sm d-flex align-items-center" role="alert">
            <i class="bi bi-exclamation-triangle-fill fs-4 me-2"></i>
            <div>{{ session('error') }}</div>
            <button type="button" class="btn-close ms-auto" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    <!-- BARRA SUPERIOR: NAVEGACIÓN Y ACCIONES -->
    <div class="d-flex flex-column flex-lg-row flex-wrap align-items-stretch align-items-lg-center justify-content-between gap-3 mb-4 pb-2 border-bottom">
        <div class="d-flex align-items-center gap-3">
            <a href="{{ route('ventas.index') }}" class="btn btn-outline-secondary btn-sm px-3 rounded-pill">
                <i class="bi bi-arrow-left"></i> Historial de Ventas
            </a>
            <div>
                <div class="d-flex align-items-center gap-2 flex-wrap">
                    <h4 class="fw-bold mb-0 text-slate-800">
                        {{ $venta->numero_identificador }}
                    </h4>

                    <!-- BADGE TIPO COMPROBANTE -->
                    @if($venta->tipo_documento === '01')
                        <span class="badge bg-primary-subtle text-primary border border-primary-subtle px-2 py-1">
                            <i class="bi bi-receipt"></i> FACTURA ELECTRÓNICA
                        </span>
                    @elseif($venta->tipo_documento === '03')
                        <span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-1">
                            <i class="bi bi-file-earmark-text"></i> BOLETA DE VENTA
                        </span>
                    @else
                        <span class="badge bg-secondary-subtle text-secondary border px-2 py-1">
                            <i class="bi bi-ticket-detailed"></i> NOTA DE VENTA INTERNA
                        </span>
                    @endif

                    <!-- BADGE ESTADO VENTA -->
                    @if($venta->estado === 'Completada')
                        <span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-1">
                            <i class="bi bi-check2"></i> Completada
                        </span>
                    @elseif($venta->estado === 'Anulada')
                        <span class="badge bg-danger-subtle text-danger border border-danger-subtle px-2 py-1">
                            <i class="bi bi-x-circle"></i> Anulada
                        </span>
                    @else
                        <span class="badge bg-warning-subtle text-warning border border-warning-subtle px-2 py-1">
                            <i class="bi bi-clock"></i> Pendiente
                        </span>
                    @endif

                    @if($venta->fue_corregida)
                        <span class="badge bg-info-subtle text-primary border border-info-subtle px-2 py-1" title="Esta venta ha sido corregida manteniendo su fecha original">
                            <i class="bi bi-pencil-square"></i> Corregida
                        </span>
                    @endif

                    <!-- BADGE SUNAT (SI ES ELECTRÓNICO) -->
                    @if($modalidadPeruActiva && $venta->es_comprobante_electronico)
                        @php $badge = $venta->sunat_badge_info; @endphp
                        <span class="badge {{ $badge['class'] }} border px-2 py-1">
                            <i class="bi {{ $badge['icon'] }}"></i>
                            {{ $badge['label'] ?? $badge['texto'] }}
                            @if($configFiscal->esModoSimulado())
                                (Simulado)
                            @endif
                        </span>
                    @endif
                </div>
                <div class="text-muted small mt-1">
                    Emitido el {{ \Carbon\Carbon::parse($venta->fecha)->format('d/m/Y \a \l\a\s H:i') }}
                    @if($venta->usuario) • Cajero: <strong>{{ $venta->usuario->name }}</strong> @endif
                </div>
            </div>
        </div>

        <!-- BOTONERA DE ACCIONES -->
        <div class="d-flex align-items-center justify-content-between gap-2 flex-wrap w-100">

            <!-- BOTÓN EMITIR A SUNAT -->
            @if($modalidadPeruActiva && $venta->es_comprobante_electronico && $venta->estado !== 'Anulada' && $venta->estado_sunat !== 'ACEPTADO')
                <form action="{{ route('comprobantes.emitir', $venta->id) }}" method="POST" class="d-inline">
                    @csrf
                    <button type="submit" class="btn btn-success fw-bold px-3 shadow-sm" onclick="return confirm('¿Deseas enviar este comprobante a SUNAT ({{ $configFiscal->sunat_entorno }})?')">
                        <i class="bi bi-cloud-arrow-up-fill me-1"></i> Emitir a SUNAT
                    </button>
                </form>
            @endif

            <div class="d-flex align-items-center justify-content-end gap-2 flex-wrap ms-auto">

            <!-- BOTÓN DESCARGAS SUNAT (XML Y CDR) -->
            @if($modalidadPeruActiva && $venta->xml_path)
                <a href="{{ route('comprobantes.xml', $venta->id) }}" class="btn btn-outline-primary btn-sm px-2 fw-semibold" title="Descargar XML firmado">
                    <i class="bi bi-file-earmark-code"></i> XML
                </a>
            @endif

            @if($modalidadPeruActiva && $venta->cdr_path)
                <a href="{{ route('comprobantes.cdr', $venta->id) }}" class="btn btn-outline-success btn-sm px-2 fw-semibold" title="Descargar Constancia de Recepción CDR">
                    <i class="bi bi-file-earmark-zip"></i> CDR
                </a>
            @endif

            <!-- DROPDOWN IMPRIMIR -->
            <div class="dropdown d-inline-block">
                <button class="btn btn-primary fw-bold dropdown-toggle px-3 shadow-sm" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                    <i class="bi bi-printer-fill me-1"></i> Imprimir
                </button>
                <ul class="dropdown-menu dropdown-menu-end shadow border-0">
                    <li><h6 class="dropdown-header text-uppercase" style="font-size: 0.78125rem;">Formatos Disponibles</h6></li>
                    @if($venta->es_comprobante_electronico)
                        <li>
                            <a class="dropdown-item py-2" href="{{ route('comprobantes.imprimir', [$venta->id, 'a4']) }}" target="_blank">
                                <i class="bi bi-file-earmark-pdf-fill text-danger me-2"></i> {{ $venta->tipo_documento === '01' ? 'Factura' : 'Boleta' }} Oficial A4 (PDF)
                            </a>
                        </li>
                    @else
                        <li>
                            <a class="dropdown-item py-2 fw-bold text-danger" href="/ventas/{{ $venta->id }}/pdf" target="_blank">
                                <i class="bi bi-file-earmark-pdf-fill me-2"></i> Nota de Venta (PDF Clásico)
                            </a>
                        </li>
                    @endif
                    <li><hr class="dropdown-divider"></li>
                    <li>
                        <a class="dropdown-item py-2" href="{{ route('comprobantes.imprimir', [$venta->id, '80mm']) }}" target="_blank">
                            <i class="bi bi-receipt-cutoff text-primary me-2"></i> Ticket Térmico 80mm
                        </a>
                    </li>
                    <li>
                        <a class="dropdown-item py-2" href="{{ route('comprobantes.imprimir', [$venta->id, '58mm']) }}" target="_blank">
                            <i class="bi bi-receipt text-primary me-2"></i> Ticket Compacto 58mm
                        </a>
                    </li>
                </ul>
            </div>

            <!-- BOTONES CORREGIR Y ANULAR (SOLO 2 ACCIONES EN ACTIVAS) -->
            @if($venta->estado !== 'Anulada')
                @if(auth()->user() && auth()->user()->tienePermiso('anular_ventas'))
                    @php
                        $bloqueadoSunatShow = $modalidadPeruActiva && $venta->es_comprobante_electronico && $venta->estado_sunat === 'ACEPTADO';
                        $bloqueadoConsolidadoShow = !empty($venta->comprobante_consolidado_id) || ($venta->notasConsolidadas && $venta->notasConsolidadas->count() > 0);
                        $bloqueadoMesShow = !empty($msgMesCerrado);
                        $razonBloqueoCorregirShow = $bloqueadoMesShow
                            ? $msgMesCerrado
                            : ($bloqueadoSunatShow
                                ? 'Comprobante oficial aceptado por SUNAT (no modificable).'
                                : ($bloqueadoConsolidadoShow ? 'Comprobante vinculado a consolidación de notas.' : ''));
                        $razonBloqueoAnularShow = $bloqueadoMesShow
                            ? $msgMesCerrado
                            : (!empty($venta->comprobante_consolidado_id) ? 'Esta nota ya fue consolidada en otro comprobante.' : '');
                    @endphp

                    @if($razonBloqueoCorregirShow)
                        <button type="button" class="btn btn-outline-secondary px-3" disabled title="{{ $razonBloqueoCorregirShow }}">
                            <i class="bi bi-lock-fill me-1"></i> Corregir
                        </button>
                    @else
                        <a href="{{ route('ventas.corregir', $venta->id) }}" class="btn btn-outline-primary fw-semibold px-3" title="Corregir productos, cantidades, datos o devolución parcial">
                            <i class="bi bi-pencil-square me-1"></i> Corregir
                        </a>
                    @endif

                    @if($razonBloqueoAnularShow)
                        <button type="button" class="btn btn-outline-secondary px-3" disabled title="{{ $razonBloqueoAnularShow }}">
                            <i class="bi bi-lock-fill me-1"></i> Anular
                        </button>
                    @else
                        <button type="button" class="btn btn-outline-danger px-3" data-bs-toggle="modal" data-bs-target="#modalAnularVenta">
                            <i class="bi bi-slash-circle me-1"></i> Anular
                        </button>
                    @endif
                @endif
            @endif

            </div>
        </div>
    </div>

    <!-- ALERTA SI LA VENTA ES ANULADA -->
    @if($venta->estado === 'Anulada')
        <div class="alert alert-danger border-danger border-2 rounded-3 shadow-sm mb-4">
            <div class="d-flex align-items-center">
                <i class="bi bi-x-octagon-fill fs-2 me-3 text-danger"></i>
                <div>
                    <h5 class="fw-bold mb-1">Este comprobante se encuentra ANULADO</h5>
                    <p class="mb-0 small">
                        <strong>Motivo:</strong> {{ $venta->motivo_anulacion ?: 'Sin motivo registrado' }} &bull;
                        <strong>Anulado por:</strong> {{ $venta->usuarioAnulacion?->name ?: 'Sistema' }} &bull;
                        <strong>Fecha:</strong> {{ $venta->fecha_anulacion ? \Carbon\Carbon::parse($venta->fecha_anulacion)->format('d/m/Y H:i') : '---' }}
                    </p>
                </div>
            </div>
        </div>
    @endif

    <!-- ALERTA SI LA VENTA FUE CORREGIDA -->
    @if($venta->fue_corregida)
        <div class="alert alert-info border-info border-2 rounded-3 shadow-sm mb-4">
            <div class="d-flex align-items-start gap-3">
                <i class="bi bi-pencil-square fs-3 text-primary flex-shrink-0"></i>
                <div class="flex-grow-1">
                    <h6 class="fw-bold text-primary mb-1">
                        Nota Corregida ({{ max(1, (int) ($venta->correcciones_count ?? 1)) }} {{ ($venta->correcciones_count ?? 1) == 1 ? 'vez' : 'veces' }}) &bull; Conserva fecha original ({{ \Carbon\Carbon::parse($venta->fecha)->format('d/m/Y') }})
                    </h6>
                    <p class="mb-0 small">
                        <strong>Último motivo:</strong> {{ $venta->motivo_correccion ?: 'Sin motivo registrado' }} &bull;
                        <strong>Corregido por:</strong> {{ $venta->usuarioCorreccion?->name ?: 'Sistema' }} &bull;
                        <strong>Fecha corrección:</strong> {{ $venta->fecha_correccion ? \Carbon\Carbon::parse($venta->fecha_correccion)->format('d/m/Y H:i') : '---' }}
                        @if($venta->monto_anterior_correccion !== null)
                            &bull; <strong>Monto última corrección:</strong>
                            Antes {{ $sim }} {{ number_format($venta->monto_anterior_correccion, 2) }} &rarr;
                            Ahora <span class="fw-bold">{{ $sim }} {{ number_format($venta->total, 2) }}</span>
                        @endif
                    </p>
                </div>
            </div>
        </div>
    @endif

    <!-- ALERTA SI PROVIENE DE NOTAS CONSOLIDADAS -->
    @if($venta->notasConsolidadas && $venta->notasConsolidadas->count() > 0)
        <div class="alert alert-info border-info border-2 rounded-3 shadow-sm mb-4">
            <div class="d-flex align-items-center">
                <i class="bi bi-intersect fs-3 me-3 text-info"></i>
                <div>
                    <h6 class="fw-bold mb-1">Comprobante Emitido por Consolidación de Notas de Venta</h6>
                    <p class="mb-0 small">
                        Este comprobante oficial fue generado agrupando <strong>{{ $venta->notasConsolidadas->count() }} notas de venta previas</strong>. Los productos ya habían sido rebajados del stock físico en cada nota original, garantizando la integridad de inventario.
                    </p>
                </div>
            </div>
        </div>
    @endif

    <!-- ALERTA SI ESTA NOTA FUE ABSORBIDA EN UN COMPROBANTE CONSOLIDADO -->
    @if($venta->comprobante_consolidado_id)
        <div class="alert alert-warning border-warning border-2 rounded-3 shadow-sm mb-4">
            <div class="d-flex align-items-center">
                <i class="bi bi-link-45deg fs-2 me-3 text-warning"></i>
                <div>
                    <h6 class="fw-bold mb-1">Esta nota fue consolidada en una Boleta/Factura Oficial</h6>
                    <p class="mb-0 small">
                        Fue liquidada y absorbida dentro del Comprobante Consolidado ID #{{ $venta->comprobante_consolidado_id }}.
                        <a href="{{ route('ventas.show', $venta->comprobante_consolidado_id) }}" class="fw-bold text-decoration-underline ms-1">
                            Ver comprobante oficial consolidado &rarr;
                        </a>
                    </p>
                </div>
            </div>
        </div>
    @endif

    <!-- CONTENIDO PRINCIPAL: 2 COLUMNAS -->
    <div class="row g-4">

        <!-- COLUMNA IZQUIERDA: VISTA PREVIA DEL COMPROBANTE -->
        <div class="col-lg-8">
            <div class="card border-0 shadow-sm rounded-4 p-4 p-md-5 bg-white">
                
                <!-- ENCABEZADO FISCAL -->
                @php
                    $sim = $monedaSimbolo ?? \App\Models\Configuracion::monedaSimbolo();
                    $nomMoneda = (\App\Models\Configuracion::paisOperacion() === 'PE') ? 'SOLES' : 'BOLIVIANOS';
                    $empNombre = \App\Models\Configuracion::get('nombre_empresa', $configFiscal->nombre_comercial ?: 'DISTRIBUIDORA GUADALUPE');
                    $empDir    = \App\Models\Configuracion::get('direccion_empresa', $configFiscal->direccion_fiscal ?: '');
                    $empTel    = \App\Models\Configuracion::get('telefono_empresa', $configFiscal->telefono ?: '');
                @endphp
                <div class="row pb-4 mb-4 border-bottom g-3 align-items-center">
                    <div class="col-md-7">
                        @if(file_exists(public_path('img/logo.png')))
                            <img src="{{ asset('img/logo.png') }}" alt="Logo" class="img-fluid mb-2" style="max-height: 55px;">
                        @endif
                        <h5 class="fw-bold text-dark mb-1">{{ $empNombre }}</h5>
                        @if($venta->es_comprobante_electronico && $configFiscal->razon_social && strtoupper($configFiscal->razon_social) !== strtoupper($empNombre))
                            <div class="text-muted small fw-semibold">{{ $configFiscal->razon_social }}</div>
                        @endif
                        <div class="text-secondary small mt-1">
                            @if($venta->es_comprobante_electronico)
                                <div><strong>RUC:</strong> {{ $configFiscal->ruc }}</div>
                            @endif
                            @if($empDir)
                                <div><strong>Dirección:</strong> {{ $empDir }}</div>
                            @endif
                            @if($empTel)
                                <div><strong>Tel:</strong> {{ $empTel }}</div>
                            @endif
                        </div>
                    </div>

                    <div class="col-md-5">
                        @if($venta->es_comprobante_electronico)
                            <div class="border border-2 border-primary rounded-3 p-3 text-center bg-light">
                                <div class="fw-bold text-slate-700">R.U.C. Nº {{ $configFiscal->ruc }}</div>
                                <div class="fw-bold text-primary text-uppercase my-1 fs-6">
                                    {{ $venta->tipo_documento === '01' ? 'FACTURA ELECTRÓNICA' : 'BOLETA DE VENTA ELECTRÓNICA' }}
                                </div>
                                <div class="fs-5 fw-bold text-dark font-monospace">
                                    {{ $venta->numero_identificador }}
                                </div>
                            </div>
                        @else
                            <div class="border border-2 border-success-subtle rounded-3 p-3 text-center bg-success-subtle bg-opacity-25">
                                <div class="fw-bold text-success text-uppercase my-1 fs-5">
                                    NOTA DE VENTA
                                </div>
                                <div class="fs-5 fw-bold text-dark font-monospace">
                                    Nº {{ $venta->numero_nota ?? $venta->numero_identificador }}
                                </div>
                                <small class="text-muted d-block mt-0.5">Control Interno de Venta</small>
                            </div>
                        @endif
                    </div>
                </div>

                <!-- DATOS DEL CLIENTE Y RECEPTOR -->
                <div class="bg-light rounded-3 p-3 mb-4 border">
                    <div class="row g-2 small">
                        <div class="col-sm-6">
                            <div class="text-muted">{{ $venta->es_comprobante_electronico ? 'Señor(es) / Razón Social:' : 'Cliente:' }}</div>
                            <div class="fw-bold fs-6 text-dark">{{ $venta->cliente ?: 'Cliente Ocasional' }}</div>
                        </div>
                        @if($venta->es_comprobante_electronico)
                            <div class="col-sm-6">
                                @php
                                    $cli = $venta->clienteRelacionado;
                                    $docVal = $cli?->numero_documento ?: ($cli?->ci_nit ?: 'Sin documento');
                                    $docTipo = ($venta->tipo_documento === '01') ? 'R.U.C.' : 'DNI / Documento';
                                @endphp
                                <div class="text-muted">{{ $docTipo }}:</div>
                                <div class="fw-bold fs-6 text-dark">{{ $docVal }}</div>
                            </div>
                        @endif
                        <div class="col-sm-6">
                            <div class="text-muted">Fecha y Hora:</div>
                            <div class="fw-semibold text-dark">{{ \Carbon\Carbon::parse($venta->fecha)->format('d/m/Y H:i') }}</div>
                        </div>
                        <div class="col-sm-6">
                            <div class="text-muted">Método / Condición de Pago:</div>
                            <div class="fw-semibold text-dark text-uppercase">
                                {{ $venta->condicion_pago_legible }}
                            </div>
                        </div>
                        @php $cli = $venta->clienteRelacionado; @endphp
                        @if($cli?->direccion)
                            <div class="col-12">
                                <div class="text-muted">Dirección:</div>
                                <div class="fw-semibold text-dark">{{ $cli->direccion }}</div>
                            </div>
                        @endif
                    </div>
                </div>

                <!-- TABLA DE DETALLES DE PRODUCTOS -->
                <div class="table-responsive mb-4">
                    <table class="table table-sm align-middle table-bordered mb-0">
                        <thead class="table-dark">
                            <tr class="text-uppercase small">
                                <th style="width: 5%;" class="text-center">#</th>
                                <th style="width: 15%;" class="text-center">Código</th>
                                <th style="width: 45%;">Descripción</th>
                                <th style="width: 10%;" class="text-center">Cant.</th>
                                <th style="width: 12%;" class="text-end">P. Unit</th>
                                <th style="width: 13%;" class="text-end">Subtotal</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($venta->detalles as $idx => $d)
                                @php
                                    $p = $d->producto;
                                    $c = floatval($d->cantidad);
                                    $cantStr = ($c == floor($c)) ? number_format($c, 0) : number_format($c, 2);
                                @endphp
                                <tr>
                                    <td class="text-center text-muted small">{{ $idx + 1 }}</td>
                                    <td class="text-center font-monospace small">{{ $p?->codigo ?: '---' }}</td>
                                    <td>
                                        <div class="fw-bold text-dark">{{ $p?->nombre ?: 'Producto' }}</div>
                                        @if($d->unidad_medida)
                                            <span class="badge bg-light text-secondary border" style="font-size: 0.78125rem;">{{ $d->unidad_medida }}</span>
                                        @endif
                                    </td>
                                    <td class="text-center fw-bold">{{ $cantStr }}</td>
                                    <td class="text-end font-monospace">{{ $sim }} {{ number_format($d->precio_unitario, 2) }}</td>
                                    <td class="text-end fw-bold font-monospace">{{ $sim }} {{ number_format($d->subtotal, 2) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <!-- TOTALES Y DESGLOSE FISCAL -->
                <div class="row g-3">
                    <div class="col-md-7">
                        <div class="p-3 bg-light rounded-3 border small">
                            <div class="text-muted mb-1">IMPORTE EN LETRAS:</div>
                            <div class="fw-bold text-dark">
                                SON: {{ strtoupper(\App\Models\ConfiguracionFiscal::montoEnLetras($venta->total, $nomMoneda)) }}
                            </div>
                        </div>

                        @if(floatval($venta->saldo_pendiente ?? 0) > 0)
                            <div class="mt-2 p-3 bg-warning-subtle text-warning-emphasis border border-warning-subtle rounded-3 small">
                                <strong>CONTROL DE CRÉDITO / POR COBRAR:</strong><br>
                                Adelanto Cobrado: <strong>{{ $sim }} {{ number_format($venta->monto_pagado ?? 0, 2) }}</strong> &bull;
                                Saldo Pendiente: <strong class="text-danger">{{ $sim }} {{ number_format($venta->saldo_pendiente, 2) }}</strong>
                            </div>
                        @endif
                    </div>

                    <div class="col-md-5">
                        <div class="table-responsive">
                            <table class="table table-sm table-borderless mb-0">
                                @if($venta->es_comprobante_electronico)
                                    @php
                                        $porcIgvShow = floatval($configFiscal->porcentaje_igv ?? 18);
                                        $factorIgvShow = $porcIgvShow > 0 ? (1 + ($porcIgvShow / 100)) : 1;
                                        $gravShow = $venta->subtotal_gravado > 0 ? $venta->subtotal_gravado : ($venta->total / $factorIgvShow);
                                        $igvShow  = $venta->igv > 0 ? $venta->igv : ($venta->total - $gravShow);
                                    @endphp
                                    @if($configFiscal->aplica_igv || $venta->subtotal_gravado > 0)
                                        <tr>
                                            <td class="text-muted text-end">Op. Gravada:</td>
                                            <td class="text-end font-monospace fw-semibold">
                                                {{ $sim }} {{ number_format($gravShow, 2) }}
                                            </td>
                                        </tr>
                                        <tr>
                                            <td class="text-muted text-end">I.G.V. ({{ number_format($porcIgvShow, 0) }}%):</td>
                                            <td class="text-end font-monospace fw-semibold">
                                                {{ $sim }} {{ number_format($igvShow, 2) }}
                                            </td>
                                        </tr>
                                    @else
                                        <tr>
                                            <td class="text-muted text-end">Op. Exonerada:</td>
                                            <td class="text-end font-monospace fw-semibold">
                                                {{ $sim }} {{ number_format($venta->subtotal_exonerado ?: $venta->total, 2) }}
                                            </td>
                                        </tr>
                                        <tr>
                                            <td class="text-muted text-end">I.G.V. (0%):</td>
                                            <td class="text-end font-monospace">{{ $sim }} 0.00</td>
                                        </tr>
                                    @endif
                                @endif
                                <tr class="border-top border-2">
                                    <td class="text-end fw-bold fs-6">TOTAL A PAGAR:</td>
                                    <td class="text-end fw-bold fs-5 text-primary font-monospace">
                                        {{ $sim }} {{ number_format($venta->total, 2) }}
                                    </td>
                                </tr>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- SI TIENE NOTAS CONSOLIDADAS, LISTARLAS EN UN ACORDEÓN -->
                @if($venta->notasConsolidadas && $venta->notasConsolidadas->count() > 0)
                    <div class="mt-4 pt-3 border-top">
                        <h6 class="fw-bold text-slate-700 mb-2">
                            <i class="bi bi-collection me-1"></i> Notas de Venta Consolidadas ({{ $venta->notasConsolidadas->count() }})
                        </h6>
                        <div class="table-responsive">
                            <table class="table table-sm table-hover align-middle border mb-0 small">
                                <thead class="table-light">
                                    <tr>
                                        <th>Nº Nota Original</th>
                                        <th>Fecha Emisión</th>
                                        <th>Cajero</th>
                                        <th class="text-end">Importe</th>
                                        <th class="text-center">Ver</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($venta->notasConsolidadas as $nc)
                                        <tr>
                                            <td class="fw-bold text-dark">{{ $nc->numero_identificador }}</td>
                                            <td>{{ \Carbon\Carbon::parse($nc->fecha)->format('d/m/Y H:i') }}</td>
                                            <td>{{ $nc->usuario?->name ?: '---' }}</td>
                                            <td class="text-end fw-bold font-monospace">{{ $sim }} {{ number_format($nc->total, 2) }}</td>
                                            <td class="text-center">
                                                <a href="{{ route('ventas.show', $nc->id) }}" class="btn btn-outline-secondary btn-xs py-0 px-2" target="_blank">
                                                    Abrir
                                                </a>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                @endif

            </div>
        </div>

        <!-- COLUMNA DERECHA: AUDITORÍA SUNAT Y TÉCNICA -->
        <div class="col-lg-4">
            
            <!-- TARJETA ESTADO SUNAT -->
            @if($modalidadPeruActiva && $venta->es_comprobante_electronico)
                <div class="card border-0 shadow-sm rounded-4 p-4 bg-white mb-4">
                    <h6 class="fw-bold text-slate-800 mb-3 d-flex align-items-center justify-content-between">
                        <span><i class="bi bi-shield-check text-primary me-2"></i> Integración SUNAT</span>
                        <span class="badge {{ $configFiscal->sunat_entorno === 'PRODUCCION' ? 'bg-danger' : 'bg-primary' }}" style="font-size: 0.78125rem;">
                            {{ $configFiscal->sunat_entorno }}
                        </span>
                    </h6>

                    <div class="p-3 rounded-3 mb-3 {{ $venta->estado_sunat === 'ACEPTADO' ? 'bg-success-subtle text-success-emphasis border border-success-subtle' : ($venta->estado_sunat === 'RECHAZADO' ? 'bg-danger-subtle text-danger-emphasis border border-danger-subtle' : 'bg-warning-subtle text-warning-emphasis border border-warning-subtle') }}">
                        <div class="fw-bold mb-1">
                            @if($venta->estado_sunat === 'ACEPTADO')
                                <i class="bi bi-check-circle-fill me-1"></i>
                                {{ $configFiscal->esModoSimulado() ? 'Aprobado por SUNAT (Modo Simulado)' : 'Aprobado Oficialmente por SUNAT' }}
                            @elseif($venta->estado_sunat === 'RECHAZADO')
                                <i class="bi bi-x-circle-fill me-1"></i> Rechazado por SUNAT
                            @else
                                <i class="bi bi-hourglass-split me-1"></i> Pendiente de Envío a SUNAT
                            @endif
                        </div>
                        <div class="small">
                            {{ $venta->sunat_mensaje_respuesta ?: 'El comprobante aún no ha sido enviado al servidor de SUNAT.' }}
                        </div>
                        @if($configFiscal->esModoSimulado())
                            <div class="mt-2 pt-2 border-top border-success border-opacity-25 text-muted" style="font-size: 0.8125rem;">
                                <i class="bi bi-info-circle me-1"></i> Estás en <strong>Modo Simulado</strong> para pruebas locales (aún no se envía a la web real de SUNAT). Para enviar comprobantes con validez fiscal real, configura tu certificado y cambia a BETA o PRODUCCIÓN en <strong>Configuración → Facturación</strong>.
                            </div>
                        @endif
                    </div>

                    <!-- DIGEST VALUE / HASH CPE -->
                    @if($venta->hash_cpe)
                        <div class="mb-3">
                            <label class="form-label text-muted text-uppercase fw-bold mb-1" style="font-size: 0.78125rem;">Hash CPE (DigestValue):</label>
                            <div class="input-group input-group-sm">
                                <input type="text" class="form-control font-monospace bg-light" value="{{ $venta->hash_cpe }}" readonly id="hashCpeInput">
                                <button class="btn btn-outline-secondary" type="button" onclick="navigator.clipboard.writeText(document.getElementById('hashCpeInput').value); alert('¡Hash copiado al portapapeles!');" title="Copiar Hash">
                                    <i class="bi bi-clipboard"></i>
                                </button>
                            </div>
                        </div>
                    @endif

                    <!-- QR CODE PREVIEW -->
                    @if($venta->qr_data)
                        <div class="text-center py-2 border rounded-3 bg-light mb-3">
                            @php
                                $qrUrl = "https://api.qrserver.com/v1/create-qr-code/?size=130x130&data=" . urlencode($venta->qr_data);
                            @endphp
                            <img src="{{ $qrUrl }}" alt="QR SUNAT" class="img-fluid rounded mb-1" style="max-width: 120px;">
                            <div class="text-muted" style="font-size: 0.78125rem;">Código QR Oficial SUNAT</div>
                        </div>
                    @endif

                    <!-- ARCHIVOS GENERADOS -->
                    <div class="d-flex flex-column gap-2">
                        @if($venta->xml_path)
                            <a href="{{ route('comprobantes.xml', $venta->id) }}" class="btn btn-outline-secondary btn-sm d-flex align-items-center justify-content-between">
                                <span><i class="bi bi-filetype-xml text-primary me-2"></i> Archivo XML UBL 2.1</span>
                                <i class="bi bi-download"></i>
                            </a>
                        @endif

                        @if($venta->cdr_path)
                            <a href="{{ route('comprobantes.cdr', $venta->id) }}" class="btn btn-outline-secondary btn-sm d-flex align-items-center justify-content-between">
                                <span><i class="bi bi-file-earmark-zip text-success me-2"></i> Constancia CDR (ZIP)</span>
                                <i class="bi bi-download"></i>
                            </a>
                        @endif
                    </div>
                </div>
            @endif

            <!-- TARJETA HISTORIAL DE PAGOS Y AUDITORÍA -->
            <div class="card border-0 shadow-sm rounded-4 p-4 bg-white">
                <h6 class="fw-bold text-slate-800 mb-3">
                    <i class="bi bi-clock-history text-secondary me-2"></i> Auditoría y Pagos
                </h6>

                <div class="small">
                    <div class="d-flex justify-content-between py-1 border-bottom">
                        <span class="text-muted">Cajero:</span>
                        <span class="fw-semibold">{{ $venta->usuario?->name ?: '---' }}</span>
                    </div>
                    <div class="d-flex justify-content-between py-1 border-bottom">
                        <span class="text-muted">Fecha Venta:</span>
                        <span class="fw-semibold">{{ \Carbon\Carbon::parse($venta->fecha)->format('d/m/Y H:i') }}</span>
                    </div>
                    @if($venta->fecha_envio_sunat)
                        <div class="d-flex justify-content-between py-1 border-bottom">
                            <span class="text-muted">Envío SUNAT:</span>
                            <span class="fw-semibold">{{ \Carbon\Carbon::parse($venta->fecha_envio_sunat)->format('d/m/Y H:i') }}</span>
                        </div>
                    @endif
                    <div class="d-flex justify-content-between py-1 border-bottom">
                        <span class="text-muted">Condición:</span>
                        <span class="fw-semibold">{{ $venta->condicion_pago_legible }}</span>
                    </div>
                    <div class="d-flex justify-content-between py-1 border-bottom">
                        <span class="text-muted">Monto Pagado:</span>
                        <span class="fw-bold text-success font-monospace">{{ $sim }} {{ number_format($venta->monto_pagado ?? $venta->total, 2) }}</span>
                    </div>
                    @if(floatval($venta->saldo_pendiente ?? 0) > 0)
                        <div class="d-flex justify-content-between py-1 border-bottom text-danger">
                            <span>Saldo Pendiente:</span>
                            <span class="fw-bold font-monospace">{{ $sim }} {{ number_format($venta->saldo_pendiente, 2) }}</span>
                        </div>
                    @endif
                </div>

                @if($venta->pagos && $venta->pagos->count() > 0)
                    <div class="mt-3 pt-2 border-top">
                        <div class="fw-bold text-uppercase text-muted mb-2" style="font-size: 0.78125rem;">Abonos Registrados</div>
                        <ul class="list-unstyled mb-0 small">
                            @foreach($venta->pagos as $pago)
                                @php
                                    $montoPagoShow = floatval($pago->monto);
                                    $esAjusteNegShow = $montoPagoShow < 0;
                                @endphp
                                <li class="d-flex justify-content-between align-items-start py-1 border-bottom gap-2">
                                    <div>
                                        <span class="fw-semibold">{{ $pago->metodo_pago }}</span>
                                        @if($esAjusteNegShow)
                                            <span class="badge bg-danger bg-opacity-10 text-danger border border-danger-subtle ms-1" style="font-size: 0.72rem;">Ajuste / Devolución</span>
                                        @endif
                                        <div class="text-muted" style="font-size: 0.78125rem;">{{ \Carbon\Carbon::parse($pago->fecha)->format('d/m/y H:i') }}</div>
                                        @if(!empty($pago->observacion))
                                            <div class="text-muted" style="font-size: 0.75rem;">{{ $pago->observacion }}</div>
                                        @endif
                                    </div>
                                    <span class="fw-bold font-monospace {{ $esAjusteNegShow ? 'text-danger' : 'text-dark' }}" style="white-space: nowrap;">
                                        {{ $esAjusteNegShow ? '- ' : '' }}{{ $sim }} {{ number_format(abs($montoPagoShow), 2) }}
                                    </span>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                @if($venta->correcciones && $venta->correcciones->count() > 0)
                    <div class="mt-3 pt-2 border-top">
                        <div class="fw-bold text-uppercase text-primary mb-2" style="font-size: 0.78125rem;">
                            <i class="bi bi-pencil-square me-1"></i> Historial de Correcciones ({{ $venta->correcciones->count() }})
                        </div>
                        <div class="d-flex flex-column gap-2">
                            @foreach($venta->correcciones->sortByDesc('id') as $corr)
                                @php
                                    $resumenArr = is_array($corr->resumen_cambios) ? $corr->resumen_cambios : [];
                                    $metodoAdjCorr = $resumenArr['metodo_ajuste'] ?? 'Efectivo';
                                    $etiquetaCajaCorr = match ($corr->resolucion_caja) {
                                        'ajuste_caja_hoy' => 'Ajuste físico hoy (' . $metodoAdjCorr . ')',
                                        'ajuste_turno_abierto' => 'Ajuste en turno actual',
                                        'credito_pendiente' => 'Ajuste en saldo por cobrar',
                                        'solo_digitacion' => 'Solo error de digitación (sin mov. caja hoy)',
                                        'sin_gaveta' => 'Ajuste sin gaveta abierta',
                                        default => 'Sin cambio de monto',
                                    };
                                    $resumenDatosCorr = $resumenArr['datos'] ?? [];
                                    $resumenItemsCorr = $resumenArr['items'] ?? [];
                                @endphp
                                <div class="p-2 rounded border bg-light small">
                                    <div class="d-flex justify-content-between align-items-center mb-1">
                                        <span class="fw-bold text-dark">{{ $corr->usuario?->name ?: 'Sistema' }}</span>
                                        <span class="text-muted" style="font-size: 0.75rem;">
                                            {{ \Carbon\Carbon::parse($corr->fecha_correccion ?? $corr->created_at)->format('d/m/y H:i') }}
                                        </span>
                                    </div>
                                    <div class="mb-1">
                                        <span class="badge bg-white text-dark border fw-semibold">
                                            {{ $sim }} {{ number_format($corr->monto_anterior, 2) }} &rarr; {{ $sim }} {{ number_format($corr->monto_nuevo, 2) }}
                                        </span>
                                        <span class="badge bg-info-subtle text-primary border border-info-subtle ms-1">
                                            {{ $etiquetaCajaCorr }}
                                        </span>
                                    </div>
                                    <div class="text-muted mb-1" style="font-size: 0.78rem;">
                                        <strong>Motivo:</strong> {{ $corr->motivo }}
                                    </div>
                                    @if(is_array($resumenDatosCorr) && count($resumenDatosCorr) > 0)
                                        <ul class="mb-1 ps-3 text-muted" style="font-size: 0.74rem;">
                                            @foreach($resumenDatosCorr as $rd)
                                                <li>{{ $rd }}</li>
                                            @endforeach
                                        </ul>
                                    @endif
                                    @if(is_array($resumenItemsCorr) && count($resumenItemsCorr) > 0)
                                        <ul class="mb-0 ps-3 text-muted" style="font-size: 0.74rem;">
                                            @foreach($resumenItemsCorr as $rc)
                                                @php
                                                    $nomRc = $rc['nombre'] ?? ($rc['producto'] ?? 'Producto');
                                                    $antRc = (float) ($rc['antes'] ?? ($rc['antes_unidades'] ?? 0));
                                                    $despRc = (float) ($rc['despues'] ?? ($rc['despues_unidades'] ?? 0));
                                                    $difRc = (float) ($rc['diff'] ?? ($rc['delta_unidades'] ?? 0));
                                                @endphp
                                                <li>
                                                    {{ $nomRc }}:
                                                    {{ number_format($antRc, 0) }}u &rarr;
                                                    {{ number_format($despRc, 0) }}u
                                                    ({{ $difRc > 0 ? '+' : '' }}{{ number_format($difRc, 0) }}u)
                                                </li>
                                            @endforeach
                                        </ul>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>

        </div>

    </div>

</div>

<!-- MODAL DE ANULACIÓN DE VENTA -->
@if($venta->estado !== 'Anulada' && empty($msgMesCerrado))
@php
    $esCajaPasadaAnulShow = ($contextoCaja['es_dia_anterior_o_cerrado'] ?? false)
        && floatval($contextoCaja['pagado_anterior'] ?? 0) > 0
        && (!$venta->notasConsolidadas || $venta->notasConsolidadas->count() === 0);
@endphp
<div class="modal fade" id="modalAnularVenta" tabindex="-1" aria-labelledby="modalAnularVentaLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title d-flex align-items-center" id="modalAnularVentaLabel">
                    <i class="bi bi-exclamation-triangle-fill me-2"></i> Anular Comprobante
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <form action="{{ route('ventas.anular', $venta->id) }}" method="POST" id="formAnularVentaShow">
                @csrf
                <div class="modal-body">
                    <div class="alert alert-warning border-0 small mb-3">
                        <i class="bi bi-info-circle me-1"></i>
                        @if($venta->notasConsolidadas && $venta->notasConsolidadas->count() > 0)
                            Este es un <strong>comprobante consolidado</strong>. Al anularlo, las notas de venta originales quedarán libres nuevamente y <strong>no se modificará el inventario físico</strong>.
                        @else
                            Al anular esta venta, los productos serán <strong>devueltos automáticamente al inventario físico</strong> y se registrará la auditoría en el Kardex.
                        @endif
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold small text-slate-700">Comprobante a anular:</label>
                        <input type="text" class="form-control bg-light fw-bold" value="{{ $venta->numero_identificador }} - Total: {{ $sim }} {{ number_format($venta->total, 2) }}" readonly>
                    </div>

                    @if($esCajaPasadaAnulShow)
                        <div class="p-3 rounded-3 border border-info bg-info bg-opacity-10 mb-3" id="boxCajaPasadaAnularShow">
                            <div class="fw-bold small text-primary mb-1">
                                <i class="bi bi-safe2 me-1"></i> Venta de día anterior / turno ya cerrado
                            </div>
                            <div class="text-muted small mb-2">
                                El arqueo anterior no se alterará. Elige qué ocurrió hoy con los <strong>{{ $sim }} {{ number_format($contextoCaja['pagado_anterior'], 2) }}</strong> cobrados en esa venta:
                            </div>

                            <div class="form-check mb-2">
                                <input class="form-check-input" type="radio" name="accion_caja_anulacion" id="radDevolverHoyShow" value="devolver_hoy"
                                       {{ $arqueoActivo ? 'checked' : 'disabled' }}>
                                <label class="form-check-label small fw-semibold {{ $arqueoActivo ? 'text-dark' : 'text-muted' }}" for="radDevolverHoyShow">
                                    Hubo devolución física de dinero hoy en Gaveta
                                </label>
                                @if(!$arqueoActivo)
                                    <div class="text-danger" style="font-size: 0.76rem;">No tienes turno abierto hoy en Gaveta para registrar egreso físico.</div>
                                @endif
                            </div>

                            @if($arqueoActivo)
                                <div class="ms-4 mb-2" id="wrapMetodoDevolucionShow">
                                    <label class="form-label small fw-bold text-muted mb-1">Método de devolución hoy:</label>
                                    <select name="metodo_devolucion" id="metodoDevolucionShow" class="form-select form-select-sm w-auto">
                                        <option value="Efectivo" {{ strtolower($venta->metodo_pago ?? '') !== 'qr' ? 'selected' : '' }}>Efectivo</option>
                                        <option value="QR" {{ strtolower($venta->metodo_pago ?? '') === 'qr' ? 'selected' : '' }}>QR</option>
                                    </select>
                                </div>
                            @endif

                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="accion_caja_anulacion" id="radSoloAnulacionShow" value="solo_anulacion"
                                       {{ !$arqueoActivo ? 'checked' : '' }}>
                                <label class="form-check-label small fw-semibold text-dark" for="radSoloAnulacionShow">
                                    Fue nota duplicada / error de digitación (hoy no sale dinero)
                                </label>
                            </div>
                        </div>
                    @endif

                    <div class="mb-3">
                        <label for="motivo" class="form-label fw-bold small text-slate-700">Motivo de anulación <span class="text-danger">*</span></label>
                        <textarea class="form-control" name="motivo" id="motivo" rows="3" required placeholder="Ej: Error en digitación de productos, devolución del cliente..."></textarea>
                    </div>

                    <div class="d-flex flex-wrap gap-1 mb-2">
                        <span class="text-muted me-1" style="font-size: 0.78125rem;">Motivos rápidos:</span>
                        <button type="button" class="btn btn-outline-secondary btn-xs py-0 px-2" onclick="document.getElementById('motivo').value='Error en digitación de productos'">Error en digitación</button>
                        <button type="button" class="btn btn-outline-secondary btn-xs py-0 px-2" onclick="document.getElementById('motivo').value='Devolución total por el cliente'">Devolución de cliente</button>
                        <button type="button" class="btn btn-outline-secondary btn-xs py-0 px-2" onclick="document.getElementById('motivo').value='Registro duplicado'">Registro duplicado</button>
                    </div>
                </div>
                <div class="modal-footer d-flex justify-content-between">
                    <button type="button" class="btn btn-modal-cancel" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-danger fw-bold px-4" id="btnConfirmarAnularShow">Confirmar Anulación</button>
                </div>
            </form>
        </div>
    </div>
</div>
<script>
document.addEventListener('DOMContentLoaded', function() {
    var radDevolver = document.getElementById('radDevolverHoyShow');
    var radSolo = document.getElementById('radSoloAnulacionShow');
    var wrapMetodo = document.getElementById('wrapMetodoDevolucionShow');
    function syncMetodoAnulShow() {
        if (!wrapMetodo || !radDevolver) return;
        wrapMetodo.style.display = radDevolver.checked ? '' : 'none';
    }
    if (radDevolver) radDevolver.addEventListener('change', syncMetodoAnulShow);
    if (radSolo) radSolo.addEventListener('change', syncMetodoAnulShow);
    syncMetodoAnulShow();

    var formAnul = document.getElementById('formAnularVentaShow');
    var btnAnul = document.getElementById('btnConfirmarAnularShow');
    if (formAnul && btnAnul) {
        formAnul.addEventListener('submit', function() {
            btnAnul.disabled = true;
            btnAnul.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Anulando...';
        });
    }
});
</script>
@endif

@endsection
