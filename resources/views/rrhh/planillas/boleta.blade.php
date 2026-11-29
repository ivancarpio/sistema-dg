<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Boleta de Pago - {{ $detalle->empleado->nombre_completo ?? 'Colaborador' }} ({{ $nombreMes }} {{ $anio }})</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <style>
        body {
            background-color: #f8fafc;
            font-family: 'Segoe UI', system-ui, -apple-system, sans-serif;
            color: #1e293b;
        }
        .boleta-container {
            max-width: 800px;
            margin: 30px auto;
            background: #ffffff;
            border-radius: 16px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
            padding: 40px;
        }
        .header-logo {
            max-height: 65px;
            object-fit: contain;
        }
        .box-highlight {
            background: #f0fdf4;
            border: 2px solid #bbf7d0;
            border-radius: 12px;
            padding: 16px;
        }
        .signature-line {
            border-top: 1.5px dashed #94a3b8;
            margin-top: 60px;
            padding-top: 8px;
            text-align: center;
        }
        @media print {
            body {
                background: #ffffff;
                margin: 0;
                padding: 0;
            }
            .no-print {
                display: none !important;
            }
            .boleta-container {
                box-shadow: none;
                border: 1px solid #cbd5e1;
                margin: 0;
                width: 100%;
                max-width: 100%;
                padding: 24px;
                border-radius: 0;
            }
        }
    </style>
</head>
<body>

    <div class="no-print text-center pt-3 pb-2">
        <button type="button" class="btn btn-primary fw-bold px-4 py-2 rounded-3 shadow-sm me-2" onclick="window.print()">
            <i class="bi bi-printer-fill me-1.5"></i> Imprimir Boleta
        </button>
        <button type="button" class="btn btn-outline-secondary px-3 py-2 rounded-3" onclick="window.close()">
            <i class="bi bi-x-circle me-1"></i> Cerrar
        </button>
    </div>

    <div class="boleta-container">
        <!-- CABECERA DE LA EMPRESA -->
        <div class="d-flex justify-content-between align-items-center pb-3 mb-3 border-bottom">
            <div class="d-flex align-items-center gap-3">
                @if(!empty($empresa->logo) && file_exists(public_path($empresa->logo)))
                    <img src="{{ asset($empresa->logo) }}" alt="Logo Empresa" class="header-logo">
                @else
                    <div class="p-2.5 bg-primary bg-opacity-10 text-primary rounded-3 fw-bold fs-4">
                        <i class="bi bi-buildings"></i>
                    </div>
                @endif
                <div>
                    <h5 class="fw-bold text-dark mb-0 text-uppercase">{{ $empresa->nombre_comercial ?? 'Distribuidora Guadalupe' }}</h5>
                    <small class="text-muted d-block">NIT / RUC: {{ $empresa->nit ?: 'S/N' }} &bull; Cel: {{ $empresa->telefono ?: 'S/N' }}</small>
                    <small class="text-muted">{{ $empresa->direccion ?: 'Oficina Central' }}</small>
                </div>
            </div>

            <div class="text-end">
                <span class="badge bg-primary px-3 py-2 rounded-pill fw-bold text-uppercase" style="font-size: 0.78rem;">
                    Boleta de Pago
                </span>
                <div class="fw-bold text-dark fs-6 mt-1">{{ $nombreMes }} {{ $anio }}</div>
                <small class="text-muted">Período: {{ $detalle->planilla->periodo_mes }}</small>
            </div>
        </div>

        <!-- DATOS DEL COLABORADOR -->
        <div class="card border-0 bg-light rounded-3 p-3 mb-4">
            <div class="row g-2 small">
                <div class="col-6 col-md-4">
                    <span class="text-muted d-block">Nombre Completo:</span>
                    <strong class="text-dark fs-6">{{ $detalle->empleado->nombre_completo ?? '-' }}</strong>
                </div>
                <div class="col-6 col-md-3">
                    <span class="text-muted d-block">Nº CI / Documento:</span>
                    <strong class="text-dark">{{ $detalle->empleado->ci ?: 'S/N' }}</strong>
                </div>
                <div class="col-6 col-md-3">
                    <span class="text-muted d-block">Cargo / Puesto:</span>
                    <strong class="text-dark">{{ $detalle->empleado->cargo ?? '-' }}</strong>
                </div>
                <div class="col-6 col-md-2">
                    <span class="text-muted d-block">Fecha Ingreso:</span>
                    <strong class="text-dark">{{ $detalle->empleado->fecha_ingreso ? $detalle->empleado->fecha_ingreso->format('d/m/Y') : '-' }}</strong>
                </div>
            </div>
        </div>

        <!-- TABLA COMPARATIVA: INGRESOS VS DEDUCCIONES -->
        <div class="row g-3 mb-4">
            <!-- COLUMNA 1: INGRESOS / HABERES -->
            <div class="col-md-6">
                <div class="card border rounded-3 h-100 overflow-hidden">
                    <div class="card-header bg-success bg-opacity-10 text-success fw-bold py-2 px-3 small text-uppercase">
                        <i class="bi bi-plus-circle me-1"></i> Haberes / Ingresos
                    </div>
                    <div class="card-body p-0">
                        <table class="table table-sm table-borderless mb-0">
                            <tbody>
                                <tr class="border-bottom">
                                    <td class="ps-3 py-2">Sueldo Base Mensual</td>
                                    <td class="pe-3 py-2 text-end fw-bold">{{ $monedaSimbolo }} {{ number_format($detalle->sueldo_base, 2) }}</td>
                                </tr>
                                @forelse($bonos as $b)
                                <tr class="border-bottom">
                                    <td class="ps-3 py-2 small text-muted">
                                        {{ $b->motivo }}
                                        <div style="font-size: 0.72rem;">{{ $b->fecha ? $b->fecha->format('d/m') : '' }}</div>
                                    </td>
                                    <td class="pe-3 py-2 text-end text-success fw-semibold small">+ {{ $monedaSimbolo }} {{ number_format($b->monto, 2) }}</td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="2" class="ps-3 py-2 text-muted small fst-italic">Sin bonos adicionales</td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    <div class="card-footer bg-light border-top py-2 px-3 d-flex justify-content-between fw-bold">
                        <span>Total Ganado:</span>
                        <span class="text-success">{{ $monedaSimbolo }} {{ number_format($detalle->sueldo_base + $detalle->total_bonos, 2) }}</span>
                    </div>
                </div>
            </div>

            <!-- COLUMNA 2: DEDUCCIONES Y ADELANTOS -->
            <div class="col-md-6">
                <div class="card border rounded-3 h-100 overflow-hidden">
                    <div class="card-header bg-danger bg-opacity-10 text-danger fw-bold py-2 px-3 small text-uppercase">
                        <i class="bi bi-dash-circle me-1"></i> Deducciones y Adelantos
                    </div>
                    <div class="card-body p-0">
                        <table class="table table-sm table-borderless mb-0">
                            <tbody>
                                @forelse($adelantos as $a)
                                <tr class="border-bottom">
                                    <td class="ps-3 py-2 small text-muted">
                                        Adelanto: {{ $a->motivo }}
                                        <div style="font-size: 0.72rem;">Fecha: {{ $a->fecha ? $a->fecha->format('d/m') : '' }} ({{ ucfirst($a->origen_pago) }})</div>
                                    </td>
                                    <td class="pe-3 py-2 text-end text-warning fw-semibold small">- {{ $monedaSimbolo }} {{ number_format($a->monto, 2) }}</td>
                                </tr>
                                @empty
                                @endforelse

                                @forelse($descuentos as $d)
                                <tr class="border-bottom">
                                    <td class="ps-3 py-2 small text-muted">
                                        Descuento: {{ $d->motivo }}
                                        <div style="font-size: 0.72rem;">Fecha: {{ $d->fecha ? $d->fecha->format('d/m') : '' }}</div>
                                    </td>
                                    <td class="pe-3 py-2 text-end text-danger fw-semibold small">- {{ $monedaSimbolo }} {{ number_format($d->monto, 2) }}</td>
                                </tr>
                                @empty
                                @endforelse

                                @if($adelantos->isEmpty() && $descuentos->isEmpty())
                                <tr>
                                    <td colspan="2" class="ps-3 py-2 text-muted small fst-italic">Sin deducciones aplicadas</td>
                                </tr>
                                @endif
                            </tbody>
                        </table>
                    </div>
                    <div class="card-footer bg-light border-top py-2 px-3 d-flex justify-content-between fw-bold">
                        <span>Total Descuentos:</span>
                        <span class="text-danger">- {{ $monedaSimbolo }} {{ number_format($detalle->total_descuentos + $detalle->total_adelantos, 2) }}</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- CUADRO DE LÍQUIDO PAGABLE DESTACADO -->
        <div class="box-highlight d-flex flex-column flex-sm-row justify-content-between align-items-center gap-3 mb-4">
            <div>
                <span class="text-success small fw-bold text-uppercase d-block">Importe Neto a Cobrar</span>
                <h2 class="fw-bold text-success mb-0 fs-3">{{ $monedaSimbolo }} {{ number_format($detalle->liquido_pagable, 2) }}</h2>
            </div>
            <div class="text-sm-end small">
                <span class="d-block text-muted">Estado: <strong class="{{ $detalle->esPagado() ? 'text-success' : 'text-warning' }}">{{ strtoupper($detalle->estado_pago) }}</strong></span>
                @if($detalle->fecha_pago)
                    <span class="d-block text-muted">Fecha de Pago: <strong>{{ $detalle->fecha_pago->format('d/m/Y H:i') }}</strong></span>
                    <span class="d-block text-muted">Canal: <strong>{{ ucfirst($detalle->origen_pago) }}</strong> {{ $detalle->nro_comprobante ? '(Comp: ' . $detalle->nro_comprobante . ')' : '' }}</span>
                @endif
            </div>
        </div>

        <!-- FIRMAS -->
        <div class="row pt-4 mt-4">
            <div class="col-6">
                <div class="signature-line">
                    <strong class="d-block small text-dark">{{ $detalle->empleado->nombre_completo ?? 'Colaborador' }}</strong>
                    <span class="text-muted" style="font-size: 0.75rem;">CI: {{ $detalle->empleado->ci ?: '........................' }}</span>
                    <div class="text-muted" style="font-size: 0.72rem;">Firma y Aclaración del Empleado</div>
                </div>
            </div>

            <div class="col-6">
                <div class="signature-line">
                    <strong class="d-block small text-dark">{{ $empresa->nombre_comercial ?? 'Distribuidora Guadalupe' }}</strong>
                    <span class="text-muted" style="font-size: 0.75rem;">Administración / Recursos Humanos</span>
                    <div class="text-muted" style="font-size: 0.72rem;">Sello y Firma Autorizada</div>
                </div>
            </div>
        </div>

        <div class="text-center pt-4 mt-3 border-top">
            <small class="text-muted" style="font-size: 0.72rem;">
                Documento interno de constancia de liquidación de haberes emitido por el sistema contable &bull; Generado el {{ date('d/m/Y H:i') }}
            </small>
        </div>
    </div>

</body>
</html>
