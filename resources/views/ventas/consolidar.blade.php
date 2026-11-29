@extends('layouts.app')

@section('title', 'Facturación Consolidada de Notas de Venta')

@section('content')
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

    <!-- ENCABEZADO -->
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4 pb-2 border-bottom">
        <div class="d-flex align-items-center gap-3">
            <a href="{{ route('ventas.index') }}" class="btn btn-outline-secondary btn-sm px-3 rounded-pill">
                <i class="bi bi-arrow-left"></i> Historial de Ventas
            </a>
            <div>
                <h4 class="fw-bold mb-0 text-slate-800 d-flex align-items-center gap-2">
                    <i class="bi bi-intersect text-primary"></i> Facturación Consolidada de Notas
                </h4>
                <div class="text-muted small mt-0.5">
                    Agrupa notas de venta internas (<span class="badge bg-light text-secondary border font-monospace">T001</span>) de un cliente y emite una Boleta o Factura oficial sin duplicar rebaja de stock.
                </div>
            </div>
        </div>

        <div class="d-flex align-items-center gap-2">
            <span class="badge {{ $configFiscal->sunat_entorno === 'PRODUCCION' ? 'bg-danger' : 'bg-primary' }} px-3 py-2">
                SUNAT: {{ $configFiscal->sunat_entorno }}
            </span>
        </div>
    </div>

    <!-- PASO 1: SELECCIÓN DE CLIENTE -->
    <div class="card border-0 shadow-sm rounded-4 mb-4 bg-white">
        <div class="card-body p-4">
            <h6 class="fw-bold text-slate-800 mb-2 d-flex align-items-center">
                <span class="badge bg-primary text-white rounded-circle me-2" style="width:24px; height:24px; display:inline-flex; align-items:center; justify-content:center;">1</span>
                Buscar Cliente con Notas Pendientes de Facturar
            </h6>
            <p class="text-muted small mb-3">
                Escribe el nombre de la empresa, ferretería o cliente frecuente para cargar sus notas de venta internas.
            </p>

            @if(isset($clienteSeleccionado))
                <!-- CLIENTE SELECCIONADO ACTUALMENTE -->
                <div class="p-3 bg-light rounded-3 border d-flex justify-content-between align-items-center flex-wrap gap-3">
                    <div class="d-flex align-items-center gap-3">
                        <div class="bg-primary text-white rounded-circle p-2 d-flex align-items-center justify-content-center" style="width: 44px; height: 44px;">
                            <i class="bi bi-building fs-5"></i>
                        </div>
                        <div>
                            <div class="fw-bold fs-6 text-dark">{{ $clienteSeleccionado->razon_social ?: $clienteSeleccionado->nombre }}</div>
                            <div class="text-muted small">
                                <strong>Documento:</strong> {{ $clienteSeleccionado->numero_documento ?: ($clienteSeleccionado->ci_nit ?: 'No registrado') }}
                                @if($clienteSeleccionado->telefono) &bull; <strong>Tel:</strong> {{ $clienteSeleccionado->telefono }} @endif
                            </div>
                        </div>
                    </div>
                    <div class="d-flex align-items-center gap-2">
                        <span class="badge bg-primary-subtle text-primary border border-primary-subtle px-3 py-2">
                            {{ $notasPendientes->count() }} notas pendientes
                        </span>
                        <a href="{{ route('ventas.consolidar') }}" class="btn btn-outline-secondary btn-sm px-3 rounded-pill">
                            <i class="bi bi-arrow-repeat me-1"></i> Cambiar Cliente
                        </a>
                    </div>
                </div>
            @else
                <!-- BUSCADOR INTERACTIVO EN TIEMPO REAL -->
                <div class="position-relative">
                    <div class="input-group input-group-lg shadow-sm rounded-3 overflow-hidden border">
                        <span class="input-group-text bg-white border-0 text-primary ps-3">
                            <i class="bi bi-search fs-5"></i>
                        </span>
                        <input type="text" 
                               id="inputBuscadorCliente" 
                               class="form-control border-0 shadow-none ps-2" 
                               placeholder="Escribe el nombre o documento del cliente (ej: Braulio, Urkupiña...)" 
                               autocomplete="off"
                               autofocus>
                        <button class="btn btn-outline-secondary border-0 d-none" type="button" id="btnLimpiarBuscador" onclick="limpiarBuscador()">
                            <i class="bi bi-x-lg"></i>
                        </button>
                    </div>

                    <!-- LISTA DESPLEGABLE DE SUGERENCIAS -->
                    <div id="dropdownSugerencias" class="list-group shadow-lg position-absolute w-100 mt-1 d-none" style="z-index: 1050; max-height: 320px; overflow-y: auto;">
                        <!-- Inyectado vía JavaScript -->
                    </div>
                </div>

                <!-- CLIENTES DESTACADOS CON NOTAS PENDIENTES -->
                @if($clientesConNotas->count() > 0)
                    <div class="mt-3 pt-2 border-top">
                        <div class="small text-muted fw-bold mb-2">Clientes frecuentes con notas pendientes de facturar:</div>
                        <div class="d-flex flex-wrap gap-2">
                            @foreach($clientesConNotas->take(8) as $cli)
                                <a href="{{ route('ventas.consolidar', ['cliente_id' => $cli->id]) }}" class="btn btn-sm btn-outline-secondary rounded-pill py-1 px-3 d-flex align-items-center gap-1.5 bg-white">
                                    <i class="bi bi-person-check text-primary"></i>
                                    <span>{{ $cli->razon_social ?: $cli->nombre }}</span>
                                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle ms-1 font-monospace" style="font-size:0.78125rem;">
                                        {{ $cli->notas_pendientes_count }}
                                    </span>
                                </a>
                            @endforeach
                        </div>
                    </div>
                @endif
            @endif
        </div>
    </div>

    @if(isset($clienteSeleccionado))
        @if($notasPendientes->isEmpty())
            <div class="alert alert-info border-0 shadow-sm p-4 text-center rounded-4">
                <i class="bi bi-check-circle-fill text-success fs-1 d-block mb-2"></i>
                <h5 class="fw-bold">No hay notas pendientes de consolidar</h5>
                <p class="text-muted small mb-0">Este cliente no posee notas de venta internas pendientes (todas fueron liquidadas o no tiene notas registradas).</p>
            </div>
        @else

            <!-- FORMULARIO DE CONSOLIDACIÓN (PASO 2 Y 3) -->
            <form action="{{ route('ventas.consolidar.procesar') }}" method="POST" id="formConsolidar">
                @csrf
                <input type="hidden" name="cliente_id" value="{{ $clienteSeleccionado->id }}">

                <!-- PASO 2: TABLA DE NOTAS A SELECCIONAR -->
                @php
                    $sim = $monedaSimbolo ?? \App\Models\Configuracion::monedaSimbolo();
                    $marcarPorDefecto = $notasPendientes->count() === 1;
                    $docCliActual = trim((string)($clienteSeleccionado->numero_documento ?: $clienteSeleccionado->ci_nit));
                    $tipoDocCliActual = $clienteSeleccionado->tipo_documento_identidad ?: (strlen($docCliActual) === 11 ? '6' : (strlen($docCliActual) === 8 ? '1' : '0'));
                @endphp
                <div class="card border-0 shadow-sm rounded-4 mb-4 bg-white overflow-hidden">
                    <div class="card-header bg-white py-3 border-bottom d-flex align-items-center justify-content-between flex-wrap gap-2">
                        <div class="d-flex align-items-center">
                            <span class="badge bg-primary text-white rounded-circle me-2" style="width:24px; height:24px; display:inline-flex; align-items:center; justify-content:center;">2</span>
                            <h6 class="fw-bold text-slate-800 mb-0">Selecciona las Notas a Incluir en el Comprobante</h6>
                        </div>
                        <div class="form-check m-0">
                            <input class="form-check-input" type="checkbox" id="checkSelectAll" {{ $marcarPorDefecto ? 'checked' : '' }} onchange="toggleSelectAll(this)">
                            <label class="form-check-label fw-bold small text-primary" for="checkSelectAll">
                                Seleccionar / Deseleccionar todas
                            </label>
                        </div>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0" id="tablaNotasConsolidar">
                            <thead class="table-light text-uppercase" style="font-size: 0.78125rem;">
                                <tr>
                                    <th style="width: 6%;" class="text-center">Incluir</th>
                                    <th style="width: 16%;">Nº Nota</th>
                                    <th style="width: 15%;">Fecha y Hora</th>
                                    <th style="width: 35%;">Resumen de Artículos</th>
                                    <th style="width: 12%;" class="text-center">Estado Pago</th>
                                    <th style="width: 11%;" class="text-end">Importe Total</th>
                                    <th style="width: 5%;" class="text-center">Ver</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($notasPendientes as $nota)
                                    @php
                                        $cantItems = $nota->detalles->count();
                                        $primerosNombres = $nota->detalles->take(2)->map(fn($d) => $d->producto?->nombre)->filter()->join(', ');
                                        $saldoNota = floatval($nota->saldo_pendiente ?? 0);
                                    @endphp
                                    <tr>
                                        <td class="text-center">
                                            <input class="form-check-input check-nota" 
                                                   type="checkbox" 
                                                   name="notas_ids[]" 
                                                   value="{{ $nota->id }}" 
                                                   data-total="{{ $nota->total }}"
                                                   data-pagado="{{ $nota->monto_pagado ?? $nota->total }}"
                                                   data-saldo="{{ $saldoNota }}"
                                                   {{ $marcarPorDefecto ? 'checked' : '' }}
                                                   onchange="actualizarCalculoConsolidacion()">
                                        </td>
                                        <td>
                                            <span class="fw-bold text-dark font-monospace">{{ $nota->numero_identificador }}</span>
                                            <span class="badge bg-light text-secondary border ms-1" style="font-size: 0.78125rem;">NV</span>
                                        </td>
                                        <td>
                                            <div class="fw-semibold text-dark">{{ \Carbon\Carbon::parse($nota->fecha)->format('d/m/Y') }}</div>
                                            <div class="text-muted" style="font-size: 0.78125rem;">{{ \Carbon\Carbon::parse($nota->fecha)->format('H:i') }}</div>
                                        </td>
                                        <td>
                                            <div class="text-truncate text-slate-700" style="max-width: 340px;">
                                                <span class="fw-bold">{{ $cantItems }} {{ $cantItems == 1 ? 'ítem' : 'ítems' }}:</span>
                                                <span class="text-muted small">{{ $primerosNombres }}{{ $cantItems > 2 ? '...' : '' }}</span>
                                            </div>
                                        </td>
                                        <td class="text-center">
                                            @if($saldoNota > 0)
                                                <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle" style="font-size:0.78125rem;">
                                                    Debe {{ $sim }} {{ number_format($saldoNota, 2) }}
                                                </span>
                                            @else
                                                <span class="badge bg-success-subtle text-success border border-success-subtle" style="font-size:0.78125rem;">
                                                    Pagada ({{ $nota->metodo_cobro_real }})
                                                </span>
                                            @endif
                                        </td>
                                        <td class="text-end fw-bold font-monospace fs-6 text-dark">
                                            {{ $sim }} {{ number_format($nota->total, 2) }}
                                        </td>
                                        <td class="text-center">
                                            <a href="{{ route('ventas.show', $nota->id) }}" class="btn btn-outline-secondary btn-xs py-0 px-2" target="_blank" title="Ver detalle original">
                                                <i class="bi bi-box-arrow-up-right"></i>
                                            </a>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- PASO 3: PARÁMETROS DEL NUEVO COMPROBANTE Y DATOS DEL CLIENTE -->
                <div class="card border-0 shadow-sm rounded-4 mb-4 bg-white">
                    <div class="card-body p-4">
                        <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-3">
                            <div class="d-flex align-items-center">
                                <span class="badge bg-primary text-white rounded-circle me-2" style="width:24px; height:24px; display:inline-flex; align-items:center; justify-content:center;">3</span>
                                <h6 class="fw-bold text-slate-800 mb-0">Comprobante a Emitir y Datos del Cliente</h6>
                            </div>
                            @if(!$configFiscal->permite_facturas)
                                <a href="/configuracion" class="btn btn-xs btn-outline-primary rounded-pill px-3" target="_blank">
                                    <i class="bi bi-gear me-1"></i> Habilitar Facturas en Configuración
                                </a>
                            @endif
                        </div>

                        <div class="row g-3">
                            <!-- TIPO DE COMPROBANTE -->
                            <div class="col-md-4">
                                <label class="form-label small fw-bold text-slate-700">Tipo de Comprobante Oficial <span class="text-danger">*</span></label>
                                <select name="tipo_documento" id="tipo_documento_select" class="form-select rounded-3 shadow-none fw-semibold" onchange="validarTipoComprobante()" required>
                                    <option value="03" {{ old('tipo_documento', '03') === '03' ? 'selected' : '' }}>Boleta de Venta Electrónica (B001)</option>
                                    @if($configFiscal->permite_facturas)
                                        <option value="01" {{ old('tipo_documento') === '01' ? 'selected' : '' }}>Factura Electrónica (F001)</option>
                                    @else
                                        <option value="01" disabled>Factura Electrónica (Deshabilitada en Configuración)</option>
                                    @endif
                                </select>
                                <div class="form-text" style="font-size: 0.78125rem;" id="helpTipoDoc">
                                    Boletas &gt; {{ $sim }} 700 requieren DNI. Facturas requieren RUC de 11 dígitos.
                                </div>
                            </div>

                            <!-- TIPO DOC IDENTIDAD DEL CLIENTE -->
                            <div class="col-md-2 col-5">
                                <label class="form-label small fw-bold text-slate-700">Tipo Doc.</label>
                                <select name="tipo_documento_identidad" id="selectTipoDocCliConsolidar" class="form-select rounded-3 shadow-none fw-semibold">
                                    <option value="0" {{ old('tipo_documento_identidad', $tipoDocCliActual) == '0' ? 'selected' : '' }}>Sin Doc.</option>
                                    <option value="1" {{ old('tipo_documento_identidad', $tipoDocCliActual) == '1' ? 'selected' : '' }}>DNI</option>
                                    <option value="6" {{ old('tipo_documento_identidad', $tipoDocCliActual) == '6' ? 'selected' : '' }}>RUC</option>
                                    <option value="4" {{ old('tipo_documento_identidad', $tipoDocCliActual) == '4' ? 'selected' : '' }}>C.E.</option>
                                </select>
                            </div>

                            <!-- NÚMERO DOC IDENTIDAD DEL CLIENTE -->
                            <div class="col-md-3 col-7">
                                <label class="form-label small fw-bold text-slate-700">Nº DNI / RUC del Cliente</label>
                                <input type="text" name="numero_documento" id="inputNumDocCliConsolidar" class="form-control rounded-3 shadow-none fw-bold font-monospace" value="{{ old('numero_documento', $docCliActual) }}" placeholder="Ej: DNI 8 díg. o RUC 11 díg." maxlength="20" oninput="validarTipoComprobante()">
                            </div>

                            <!-- RAZÓN SOCIAL / NOMBRE FISCAL -->
                            <div class="col-md-3">
                                <label class="form-label small fw-bold text-slate-700">Razón Social / Nombre</label>
                                <input type="text" name="razon_social" class="form-control rounded-3 shadow-none fw-semibold" value="{{ old('razon_social', $clienteSeleccionado->razon_social ?: $clienteSeleccionado->nombre) }}" placeholder="Nombre o Razón Social">
                            </div>

                            <!-- DIRECCIÓN CLIENTE -->
                            <div class="col-md-7">
                                <label class="form-label small fw-bold text-slate-700">Dirección del Cliente (Opcional)</label>
                                <input type="text" name="direccion_cliente" class="form-control rounded-3 shadow-none" value="{{ old('direccion_cliente', $clienteSeleccionado->direccion) }}" placeholder="Ej: Av. Principal #123...">
                            </div>

                            <!-- ESTADO HEREDADO DE PAGOS -->
                            <div class="col-md-5 d-flex align-items-end">
                                <div class="w-100 p-2.5 px-3 bg-light rounded-3 border small d-flex justify-content-between align-items-center">
                                    <span class="text-muted fw-semibold">Estado de cobro heredado:</span>
                                    <span class="fw-bold text-dark" id="lblEstadoPagoHeredado">—</span>
                                </div>
                            </div>
                        </div>

                        <!-- AVISO DE VALIDACIÓN DNI / RUC EN VIVO -->
                        <div id="alertaRucInvalido" class="alert alert-warning border-0 small mt-3 d-none mb-0">
                            <i class="bi bi-exclamation-triangle-fill me-1"></i>
                            <span id="txtAlertaDocConsolidar">Ingresa el número de documento requerido del cliente arriba (se guardará automáticamente en su ficha).</span>
                        </div>

                    </div>
                </div>

                <!-- BARRA INFERIOR FLOTANTE CON RESUMEN Y ACCIÓN DE EMISIÓN -->
                <div class="card border-0 shadow-lg rounded-4 bg-dark text-white p-3 p-md-4 mb-4">
                    <div class="row g-3 align-items-center justify-content-between">
                        <div class="col-md-7">
                            <div class="d-flex align-items-center gap-3 flex-wrap">
                                <div>
                                    <div class="text-uppercase fw-bold" style="font-size: 0.78125rem; color: #cbd5e1;">Selección</div>
                                    <div class="fs-5 fw-bold text-white" id="lblNotasCount">0 notas</div>
                                </div>
                                <div class="vr bg-secondary opacity-50 d-none d-sm-block"></div>
                                @if($configFiscal->aplica_igv)
                                    <div>
                                        <div class="text-uppercase fw-bold" style="font-size: 0.78125rem; color: #cbd5e1;">Op. Gravada</div>
                                        <div class="fs-6 font-monospace text-light" id="lblSubtotalGravado">{{ $sim }} 0.00</div>
                                    </div>
                                    <div>
                                        <div class="text-uppercase fw-bold" style="font-size: 0.78125rem; color: #cbd5e1;">IGV (18%)</div>
                                        <div class="fs-6 font-monospace text-light" id="lblIgv">{{ $sim }} 0.00</div>
                                    </div>
                                @else
                                    <div>
                                        <div class="text-uppercase fw-bold" style="font-size: 0.78125rem; color: #cbd5e1;">Op. Exonerada</div>
                                        <div class="fs-6 font-monospace text-light" id="lblSubtotalExonerado">{{ $sim }} 0.00</div>
                                    </div>
                                @endif
                                <div class="vr bg-secondary opacity-50 d-none d-sm-block"></div>
                                <div>
                                    <div class="text-info text-uppercase fw-bold" style="font-size: 0.78125rem;">TOTAL CONSOLIDADO</div>
                                    <div class="fs-3 fw-bold text-info font-monospace" id="lblTotalConsolidado">{{ $sim }} 0.00</div>
                                </div>
                            </div>
                            <div class="mt-1" style="font-size: 0.78125rem; color: #cbd5e1;">
                                <i class="bi bi-shield-check text-success"></i> El stock no sufrirá doble descuento ni se duplicará el dinero en ventas ni deudas.
                            </div>
                        </div>

                        <div class="col-md-5 text-md-end">
                            <button type="submit" class="btn btn-success btn-lg fw-bold px-4 py-3 rounded-pill shadow-lg" id="btnEmitirConsolidado">
                                <i class="bi bi-check-circle-fill me-1"></i> Emitir Comprobante Consolidado
                            </button>
                        </div>
                    </div>
                </div>

            </form>

        @endif
    @else
        <!-- EXPLICACIÓN CLARA DEL MÓDULO (CUANDO NO HAY CLIENTE SELECCIONADO) -->
        <div class="card border-0 shadow-sm rounded-4 p-4 p-md-5 bg-white">
            <div class="row align-items-center g-4">
                <div class="col-md-7">
                    <div class="d-inline-flex align-items-center gap-2 px-3 py-1.5 rounded-pill bg-primary bg-opacity-10 text-primary fw-bold small mb-3">
                        <i class="bi bi-info-circle-fill"></i> Módulo Opcional de Agrupación
                    </div>
                    <h4 class="fw-bold text-dark mb-2">¿Para qué sirve la Facturación Consolidada?</h4>
                    <p class="text-secondary mb-3" style="line-height: 1.6;">
                        Este módulo se utiliza cuando una empresa, ferretería o cliente frecuente te compra varias veces durante la semana o el mes con <strong>Notas de Venta simples</strong>, y luego te solicita: <em>"Por favor, emíteme una sola Factura o Boleta oficial por todo lo que te compré"</em>.
                    </p>
                    <div class="d-flex flex-column gap-2 text-secondary small">
                        <div class="d-flex align-items-center gap-2">
                            <i class="bi bi-check-circle-fill text-success fs-5"></i>
                            <span><strong>No duplica la salida de inventario:</strong> Los productos ya salieron físicamente con cada nota previa.</span>
                        </div>
                        <div class="d-flex align-items-center gap-2">
                            <i class="bi bi-check-circle-fill text-success fs-5"></i>
                            <span><strong>Emisión en 1 solo clic:</strong> Seleccionas el cliente arriba, marcas las notas y emites la Factura ante SUNAT.</span>
                        </div>
                        <div class="d-flex align-items-center gap-2">
                            <i class="bi bi-check-circle-fill text-success fs-5"></i>
                            <span><strong>Si tus clientes de mostrador no te piden facturar notas pasadas, no necesitas usar este módulo.</strong></span>
                        </div>
                    </div>
                </div>

                <div class="col-md-5 text-center">
                    <div class="p-4 bg-light rounded-4 border">
                        <i class="bi bi-receipt-cutoff text-primary display-4 d-block mb-3 opacity-75"></i>
                        <h6 class="fw-bold text-dark mb-1">Paso 1: Busca a tu cliente arriba</h6>
                        <p class="text-muted small mb-0">Escribe el nombre en la barra de búsqueda superior para cargar sus notas de venta.</p>
                    </div>
                </div>
            </div>
        </div>
    @endif

</div>

<!-- SCRIPT DE CONTROL Y CÁLCULO EN TIEMPO REAL -->
<script>
    const APLICA_IGV = {{ $configFiscal->aplica_igv ? 'true' : 'false' }};
    const TASA_IGV = {{ $configFiscal->porcentaje_igv ?: 18 }};
    const MONEDA_SIM = "{{ $monedaSimbolo ?? \App\Models\Configuracion::monedaSimbolo() }}";
    let consolidacionEnProceso = false;

    // Datos de clientes para búsqueda instantánea
    const clientesJson = @json($clientesListaBusqueda ?? []);

    function escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }

    const inputBuscador = document.getElementById('inputBuscadorCliente');
    const dropdown = document.getElementById('dropdownSugerencias');
    const btnLimpiar = document.getElementById('btnLimpiarBuscador');

    function limpiarBuscador() {
        if (inputBuscador) {
            inputBuscador.value = '';
            inputBuscador.focus();
        }
        if (dropdown) {
            dropdown.classList.add('d-none');
            dropdown.innerHTML = '';
        }
        if (btnLimpiar) {
            btnLimpiar.classList.add('d-none');
        }
    }

    if (inputBuscador && dropdown) {
        inputBuscador.addEventListener('input', function() {
            const term = this.value.trim().toLowerCase();
            if (btnLimpiar) btnLimpiar.classList.toggle('d-none', term.length === 0);

            if (term.length === 0) {
                dropdown.classList.add('d-none');
                dropdown.innerHTML = '';
                return;
            }

            const matches = clientesJson.filter(c => 
                (c.nombre && c.nombre.toLowerCase().includes(term)) || 
                (c.documento && c.documento.toLowerCase().includes(term))
            );

            if (matches.length === 0) {
                dropdown.innerHTML = `
                    <div class="list-group-item p-3 text-center text-muted">
                        <i class="bi bi-search me-1"></i> No se encontraron clientes con notas para "<strong>${escapeHtml(term)}</strong>"
                    </div>
                `;
                dropdown.classList.remove('d-none');
                return;
            }

            dropdown.innerHTML = matches.slice(0, 8).map(c => `
                <a href="/ventas/consolidar?cliente_id=${c.id}" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center p-3 border-bottom">
                    <div>
                        <div class="fw-bold text-dark fs-6">${escapeHtml(c.nombre)}</div>
                        <small class="text-muted"><i class="bi bi-card-text me-1"></i>Doc: ${escapeHtml(c.documento)}</small>
                    </div>
                    <div class="text-end">
                        <span class="badge bg-primary-subtle text-primary border border-primary-subtle px-2 py-1 mb-1 d-inline-block">
                            ${c.notas} ${c.notas === 1 ? 'nota pendiente' : 'notas pendientes'}
                        </span>
                        <div class="text-primary small fw-semibold">Ver notas &rarr;</div>
                    </div>
                </a>
            `).join('');

            dropdown.classList.remove('d-none');
        });

        // Cerrar dropdown al hacer click fuera
        document.addEventListener('click', function(e) {
            if (!inputBuscador.contains(e.target) && !dropdown.contains(e.target)) {
                dropdown.classList.add('d-none');
            }
        });
    }

    function toggleSelectAll(master) {
        const checks = document.querySelectorAll('.check-nota');
        checks.forEach(c => c.checked = master.checked);
        actualizarCalculoConsolidacion();
    }

    function obtenerDocLive() {
        const inp = document.getElementById('inputNumDocCliConsolidar');
        return inp ? inp.value.trim() : '';
    }

    function validarTipoComprobante() {
        const select = document.getElementById('tipo_documento_select');
        const selectTipoDoc = document.getElementById('selectTipoDocCliConsolidar');
        const alertaRuc = document.getElementById('alertaRucInvalido');
        const txtAlerta = document.getElementById('txtAlertaDocConsolidar');
        const btnEmitir = document.getElementById('btnEmitirConsolidado');

        const docLive = obtenerDocLive();
        const checks = document.querySelectorAll('.check-nota:checked');
        let total = 0;
        checks.forEach(c => total += parseFloat(c.getAttribute('data-total') || 0));

        if (select && select.value === '01') {
            if (selectTipoDoc && selectTipoDoc.value === '0') selectTipoDoc.value = '6';
            const esRucValido = /^\d{11}$/.test(docLive);
            if (!esRucValido) {
                if (alertaRuc && txtAlerta) {
                    txtAlerta.innerHTML = 'Para emitir <strong>Factura Electrónica</strong> debes ingresar arriba el <strong>RUC de 11 dígitos</strong> del cliente.';
                    alertaRuc.classList.remove('d-none');
                }
                if (btnEmitir) btnEmitir.disabled = true;
                return;
            }
        } else if (select && select.value === '03' && total > 700) {
            if (selectTipoDoc && selectTipoDoc.value === '0') selectTipoDoc.value = '1';
            if (docLive.length < 7) {
                if (alertaRuc && txtAlerta) {
                    txtAlerta.innerHTML = `Como el total supera <strong>${MONEDA_SIM} 700.00</strong>, ingresa arriba el <strong>DNI o Documento</strong> del cliente (se guardará automáticamente en su ficha).`;
                    alertaRuc.classList.remove('d-none');
                }
                if (btnEmitir) btnEmitir.disabled = true;
                return;
            }
        }

        if (alertaRuc) alertaRuc.classList.add('d-none');
        if (btnEmitir) btnEmitir.disabled = (checks.length === 0);
    }

    function actualizarCalculoConsolidacion() {
        const checks = document.querySelectorAll('.check-nota:checked');
        let total = 0;
        let pagado = 0;
        let saldo = 0;
        checks.forEach(c => {
            total += parseFloat(c.getAttribute('data-total') || 0);
            pagado += parseFloat(c.getAttribute('data-pagado') || 0);
            saldo += parseFloat(c.getAttribute('data-saldo') || 0);
        });

        total = Math.round(total * 100) / 100;
        saldo = Math.round(saldo * 100) / 100;

        const lblCount = document.getElementById('lblNotasCount');
        const lblTotal = document.getElementById('lblTotalConsolidado');
        const lblPago  = document.getElementById('lblEstadoPagoHeredado');
        if (lblCount) lblCount.textContent = checks.length + (checks.length === 1 ? ' nota' : ' notas');
        if (lblTotal) lblTotal.textContent = MONEDA_SIM + ' ' + total.toFixed(2);
        if (lblPago) {
            if (checks.length === 0) {
                lblPago.textContent = 'Sin notas seleccionadas';
                lblPago.className = 'fw-semibold text-muted';
            } else if (saldo > 0) {
                lblPago.textContent = `Con saldo pendiente (${MONEDA_SIM} ${saldo.toFixed(2)})`;
                lblPago.className = 'fw-bold text-danger';
            } else {
                lblPago.textContent = '100% Pagada / Liquidada';
                lblPago.className = 'fw-bold text-success';
            }
        }

        if (APLICA_IGV) {
            const gravado = Math.round((total / (1 + (TASA_IGV / 100))) * 100) / 100;
            const igv = Math.round((total - gravado) * 100) / 100;
            const elGravado = document.getElementById('lblSubtotalGravado');
            const elIgv = document.getElementById('lblIgv');
            if (elGravado) elGravado.textContent = MONEDA_SIM + ' ' + gravado.toFixed(2);
            if (elIgv) elIgv.textContent = MONEDA_SIM + ' ' + igv.toFixed(2);
        } else {
            const elExonerado = document.getElementById('lblSubtotalExonerado');
            if (elExonerado) elExonerado.textContent = MONEDA_SIM + ' ' + total.toFixed(2);
        }

        const masterChk = document.getElementById('checkSelectAll');
        const totalChecks = document.querySelectorAll('.check-nota').length;
        if (masterChk && totalChecks > 0) {
            masterChk.checked = (checks.length === totalChecks);
        }

        validarTipoComprobante();
    }

    document.addEventListener('DOMContentLoaded', function() {
        const formCons = document.getElementById('formConsolidar');
        if (formCons) {
            formCons.addEventListener('submit', function(e) {
                if (consolidacionEnProceso) {
                    e.preventDefault();
                    return false;
                }
                consolidacionEnProceso = true;
                const btnEmitir = document.getElementById('btnEmitirConsolidado');
                if (btnEmitir) {
                    btnEmitir.disabled = true;
                    btnEmitir.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span> Emitiendo comprobante...';
                }
            });
        }
        actualizarCalculoConsolidacion();
    });
</script>
@endsection
