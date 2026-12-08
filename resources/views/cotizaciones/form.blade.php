@extends('layouts.app')

@section('title', $cotizacion ? 'Editar Cotización ' . $cotizacion->numero_cotizacion : 'Nueva Cotización')

@section('content')
@php
    $esEdicion = $cotizacion !== null;
    $origen = $cotizacionOrigen ?? null;
    $basePrefill = $cotizacion ?? $origen;

    $monedaInicial = $modalidadPeruActiva
        ? old('moneda', $basePrefill->moneda ?? ($monedaPrincipal ?? 'BOB'))
        : 'BOB';
    $simboloInicial = $monedaInicial === 'PEN' ? 'S/' : 'Bs.';
    $tipoInicial = old('tipo_cotizacion', $basePrefill->tipo_cotizacion ?? 'cliente');
    $tasaDefault = floatval($tipoCambio->tasa_venta ?? 3.60);
    // Si estamos recotizando desde una anterior, pre-cargar el TC vivo de HOY
    $tasaBaseParaForm = ($origen && !$esEdicion)
        ? $tasaDefault
        : ($cotizacion->tasa_cambio_aplicada ?? $tasaDefault);
    $tasaInicial = old('tasa_cambio_aplicada', $tasaBaseParaForm);
    $mostrarEquivInicial = $modalidadPeruActiva
        ? old('mostrar_equivalente', $basePrefill ? ($basePrefill->mostrar_equivalente ? '1' : '0') : '1')
        : '0';
    $validaHastaInicial = old('valida_hasta', ($esEdicion && $cotizacion->valida_hasta) ? $cotizacion->valida_hasta->format('Y-m-d') : now()->addDays(7)->format('Y-m-d'));

    $descuentoBase = floatval($basePrefill->descuento ?? 0);
    if ($origen && !$esEdicion && floatval($origen->tasa_cambio_aplicada ?? 0) > 0 && abs($tasaDefault - floatval($origen->tasa_cambio_aplicada)) >= 0.0001) {
        $factorDesc = ($origen->moneda === 'BOB')
            ? ($tasaDefault / floatval($origen->tasa_cambio_aplicada))
            : (floatval($origen->tasa_cambio_aplicada) / $tasaDefault);
        $descuentoBase = round($descuentoBase * $factorDesc, 2);
    }
    $descuentoInicial = old('descuento', $descuentoBase);

    $itemsParaJs = old('items', $itemsIniciales ?? []);
    if (!is_array($itemsParaJs)) {
        $itemsParaJs = [];
    }
    $itemsParaJs = array_values(array_map(function ($it, $idx) {
        return [
            'key'             => $it['key'] ?? ('item_' . $idx . '_' . uniqid()),
            'id_producto'     => !empty($it['id_producto']) ? intval($it['id_producto']) : null,
            'codigo'          => $it['codigo'] ?? '',
            'nombre'          => $it['nombre'] ?? '',
            'unidad'          => $it['unidad'] ?? 'Pieza',
            'es_externo'      => !empty($it['es_externo']),
            'cantidad'        => floatval($it['cantidad'] ?? 1),
            'precio_unitario' => floatval($it['precio_unitario'] ?? 0),
        ];
    }, $itemsParaJs, array_keys($itemsParaJs)));

    $clientesJson = $clientes->map(function ($c) {
        return [
            'id'        => $c->id,
            'nombre'    => $c->nombre,
            'telefono'  => $c->telefono ?? '',
            'ci_nit'    => $c->numero_documento ?: ($c->ci_nit ?? ''),
            'direccion' => $c->direccion ?? '',
        ];
    })->values();
@endphp

<style>
    @media (min-width: 992px) {
        .cot-sticky-catalog {
            position: sticky;
            top: 8px;
        }
        .cot-catalog-card {
            height: calc(100vh - 28px);
            max-height: calc(100vh - 28px);
            display: flex;
            flex-direction: column;
        }
        .catalog-scroll {
            flex: 1 1 auto;
            min-height: 0;
            height: auto;
            max-height: none;
            overflow-y: auto;
        }
    }
    @media (max-width: 991.98px) {
        .catalog-scroll {
            max-height: 390px;
            overflow-y: auto;
        }
    }
    .cot-header-card {
        background: linear-gradient(135deg, #0f172a 0%, #0369a1 100%);
        border-radius: 14px;
        color: #fff;
    }
    .catalog-scroll::-webkit-scrollbar {
        width: 6px;
    }
    .catalog-scroll::-webkit-scrollbar-thumb {
        background: #cbd5e1;
        border-radius: 4px;
    }
    .fila-catalogo-prod {
        transition: background-color 0.15s ease;
    }
    .fila-catalogo-prod:hover {
        background-color: #f0f9ff !important;
    }
    .prod-nombre-wrap {
        display: -webkit-box;
        -webkit-line-clamp: 2;
        -webkit-box-orient: vertical;
        overflow: hidden;
        line-height: 1.25;
        font-size: 13px;
    }
    .btn-agregar-cot {
        white-space: nowrap !important;
        display: inline-flex !important;
        align-items: center !important;
        justify-content: center !important;
        gap: 4px;
        font-size: 12.5px !important;
        padding: 5px 10px !important;
        border-radius: 8px !important;
    }
    .tipo-pill-btn {
        cursor: pointer;
        border: 2px solid #cbd5e1;
        border-radius: 10px;
        padding: 10px 12px;
        transition: all 0.15s ease;
        background: #fff;
        height: 100%;
    }
    .tipo-pill-btn.active-cliente {
        border-color: #0284c7;
        background: #f0f9ff;
        color: #0369a1;
        box-shadow: 0 2px 8px rgba(2, 132, 199, 0.15);
    }
    .tipo-pill-btn.active-tienda {
        border-color: #7c3aed;
        background: #f5f3ff;
        color: #5b21b6;
        box-shadow: 0 2px 8px rgba(124, 58, 237, 0.15);
    }
    .cot-table-items th {
        font-size: 12.5px;
        text-transform: uppercase;
        letter-spacing: 0.4px;
        color: #475569;
        background: #f8fafc;
        border-bottom: 2px solid #e2e8f0;
        white-space: nowrap;
    }
    .cot-table-items td {
        vertical-align: middle;
    }
    .total-panel {
        background: linear-gradient(135deg, #f8fafc 0%, #f0f9ff 100%);
        border: 2px solid #bae6fd;
        border-radius: 14px;
    }
    .btn-cantidad-step {
        width: 28px;
        height: 28px;
        padding: 0;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 14px;
        border-radius: 6px;
    }
</style>

<div class="container-fluid px-0 py-0">
    <!-- ENCABEZADO -->
    <div class="cot-header-card p-3 px-3 px-md-4 mb-3 shadow-sm d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div>
            <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                <span class="badge bg-info text-dark fw-bold">{{ $esEdicion ? 'EDICIÓN' : ($origen ? 'RECOTIZACIÓN CON TC DE HOY' : 'NUEVA COTIZACIÓN') }}</span>
                <span class="badge bg-white bg-opacity-25 text-white fw-semibold">{{ $numeroSugerido }}</span>
                <span class="badge bg-white bg-opacity-25 text-white fw-semibold">
                    <i class="bi bi-currency-exchange me-1"></i>TC Hoy: 1 S/ = Bs. {{ number_format($tasaDefault, 2) }}
                </span>
            </div>
            <h4 class="fw-bold mb-0">
                <i class="bi bi-file-earmark-text-fill me-2"></i>
                {{ $esEdicion ? 'Editar Cotización ' . $cotizacion->numero_cotizacion : ($origen ? 'Recotizar Proforma (' . $origen->numero_cotizacion . ')' : 'Nueva Cotización y Proforma') }}
            </h4>
            <div class="small mt-1" style="color: #cbd5e1;">
                Agrega productos de tu catálogo o conceptos libres, guarda el historial del tipo de cambio del día y genera PDF o WhatsApp al instante.
            </div>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('cotizaciones.index') }}" class="btn btn-outline-light btn-sm fw-semibold px-3">
                <i class="bi bi-arrow-left me-1"></i> Volver al Historial
            </a>
            @if($esEdicion)
                <a href="{{ route('cotizaciones.pdf', $cotizacion->id) }}" target="_blank" class="btn btn-light btn-sm fw-bold text-danger">
                    <i class="bi bi-file-earmark-pdf-fill me-1"></i> Descargar PDF
                </a>
            @endif
        </div>
    </div>

    @if($origen && !$esEdicion)
        <div class="alert alert-warning border border-warning-subtle shadow-sm rounded-3 py-2.5 px-3 mb-3 d-flex flex-wrap align-items-center justify-content-between gap-2">
            <div class="small text-dark">
                <i class="bi bi-arrow-repeat text-warning-emphasis fs-6 me-1"></i>
                <strong>Recotización basada en {{ $origen->numero_cotizacion }}</strong>
                (cotizada el {{ $origen->fecha?->format('d/m/Y H:i') }} con tasa <strong>1 S/ = Bs. {{ number_format(floatval($origen->tasa_cambio_aplicada ?? $tasaDefault), 2) }}</strong>).
                Los precios han sido ajustados automáticamente a la tasa de hoy (<strong>1 S/ = Bs. {{ number_format($tasaDefault, 2) }}</strong>). Revisa y guarda para crear la nueva cotización conservando la anterior como respaldo.
            </div>
        </div>
    @endif

    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show shadow-sm border-0 rounded-3" role="alert">
            <i class="bi bi-exclamation-triangle-fill me-2"></i> {{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif
    @if(isset($errors) && $errors->any())
        <div class="alert alert-danger alert-dismissible fade show shadow-sm border-0 rounded-3" role="alert">
            <strong><i class="bi bi-exclamation-octagon-fill me-1"></i> Por favor revisa los datos:</strong>
            <ul class="mb-0 mt-1 small">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <div class="row g-3 align-items-start">
        <!-- COLUMNA IZQUIERDA: CATÁLOGO DE PRODUCTOS (STICKY Y PROPORCIONAL) -->
        <div class="col-12 col-lg-6 cot-sticky-catalog">
            <div class="card border-0 shadow-sm rounded-4 overflow-hidden cot-catalog-card">
                <div class="card-header bg-white border-bottom py-2.5 px-3">
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                        <h6 class="fw-bold text-dark mb-0">
                            <i class="bi bi-box-seam-fill text-primary me-2"></i>Catálogo de Productos
                            <span class="badge bg-secondary-subtle text-secondary border ms-1" id="badgeTotalCatalogo">0</span>
                        </h6>
                        <button type="button" class="btn btn-outline-primary btn-sm fw-bold text-nowrap" data-bs-toggle="modal" data-bs-target="#modalItemExterno">
                            <i class="bi bi-plus-lg me-1"></i> Ítem Libre / Externo
                        </button>
                    </div>

                    <!-- Buscador y Categoría -->
                    <div class="row g-2 mb-2">
                        <div class="col-12 col-sm-7">
                            <div class="input-group input-group-sm">
                                <span class="input-group-text bg-light border-end-0"><i class="bi bi-search text-muted"></i></span>
                                <input type="search" id="buscarCatalogo" class="form-control border-start-0" placeholder="Buscar producto, código o marca..." autocomplete="off" maxlength="100" autofocus>
                            </div>
                        </div>
                        <div class="col-12 col-sm-5">
                            <select id="filtroCategoriaCatalogo" class="form-select form-select-sm">
                                <option value="">Todas las categorías</option>
                                @foreach($categorias as $cat)
                                    <option value="{{ $cat->id }}">{{ $cat->nombre }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <!-- Tarifa por defecto al agregar -->
                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 bg-light rounded-3 px-2.5 py-1.5 border">
                        <span class="small fw-semibold text-muted"><i class="bi bi-tag-fill me-1"></i>Tarifa:</span>
                        <div class="btn-group btn-group-sm" role="group">
                            <input type="radio" class="btn-check" name="tarifa_catalogo" id="tarifaVenta" value="venta" checked>
                            <label class="btn btn-outline-primary fw-semibold py-0 px-2" for="tarifaVenta">P. Venta</label>

                            <input type="radio" class="btn-check" name="tarifa_catalogo" id="tarifaCliente" value="cliente">
                            <label class="btn btn-outline-success fw-semibold py-0 px-2" for="tarifaCliente">Ferretería / Cliente</label>
                        </div>
                    </div>

                    <div id="avisoConversionCatalogo" class="alert alert-info py-1 px-2 mt-2 mb-0 small {{ ($monedaPrincipal ?? 'BOB') === $monedaInicial ? 'd-none' : '' }}">
                        <i class="bi bi-arrow-left-right me-1"></i>
                        Precios del catálogo se muestran convertidos a <strong id="monedaCotDestinoLbl">{{ $monedaInicial === 'PEN' ? 'Soles (S/)' : 'Bolivianos (Bs.)' }}</strong> según tasa.
                    </div>
                </div>

                <!-- Tabla de productos del catálogo (4 columnas nítidas, sin cortes ni saltos) -->
                <div class="card-body p-0 catalog-scroll" id="contenedorCatalogo">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0" id="tablaCatalogoProductos">
                            <thead class="table-light sticky-top small" style="z-index: 2;">
                                <tr>
                                    <th class="ps-3">PRODUCTO / CÓDIGO</th>
                                    <th class="text-center" style="width: 62px;">STOCK</th>
                                    <th class="text-end text-nowrap" style="width: 96px;">PRECIO</th>
                                    <th class="text-center pe-3 text-nowrap" style="width: 106px;">ACCIÓN</th>
                                </tr>
                            </thead>
                            <tbody id="tbodyCatalogo"></tbody>
                        </table>
                    </div>
                    <div id="noResultadosCatalogo" class="text-center py-5 text-muted">
                        <i class="bi bi-search fs-3 opacity-50"></i>
                        <p class="small mt-2 mb-0">Busca al menos dos letras para mostrar productos del catálogo.</p>
                    </div>
                </div>
                <div class="card-footer bg-light border-top py-2 px-3 d-flex justify-content-between align-items-center small text-muted">
                    <span>Catálogo disponible para cotizar</span>
                    <span class="fw-semibold text-dark"><span id="badgeFooterCatalogo">0</span> producto(s)</span>
                </div>
            </div>
        </div>

        <!-- COLUMNA DERECHA: FORMULARIO Y DETALLE DE LA COTIZACIÓN -->
        <div class="col-12 col-lg-6">
            <form id="formCotizacion" method="POST" action="{{ $esEdicion ? route('cotizaciones.update', $cotizacion->id) : route('cotizaciones.store') }}">
                @csrf
                @if($esEdicion)
                    @method('PUT')
                @endif
                <input type="hidden" name="accion_post" id="accionPostInput" value="guardar">
                <input type="hidden" name="id_cliente" id="idClienteInput" value="{{ old('id_cliente', $basePrefill->id_cliente ?? '') }}">
                <input type="hidden" name="cotizacion_origen_id" value="{{ old('cotizacion_origen_id', $origen->id ?? ($cotizacion->cotizacion_origen_id ?? '')) }}">

                <div class="card border-0 shadow-sm rounded-4 mb-3">
                    <div class="card-body p-3">
                        <!-- SECCIÓN 1: TIPO DE COTIZACIÓN -->
                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                            <h6 class="fw-bold text-dark mb-0">
                                <i class="bi bi-person-badge-fill text-primary me-2"></i>1. Destinatario de la Cotización
                            </h6>
                            <div class="d-flex align-items-center gap-2">
                                <label class="small text-muted fw-semibold mb-0">N° Cotización:</label>
                                <input type="text" name="numero_cotizacion" class="form-control form-control-sm fw-bold text-primary text-center"
                                       style="width: 135px;" value="{{ old('numero_cotizacion', $numeroSugerido) }}"
                                       {{ $esEdicion ? 'readonly' : '' }}>
                            </div>
                        </div>

                        <div class="row g-2 mb-3">
                            <div class="col-12 col-sm-6">
                                <div class="tipo-pill-btn {{ $tipoInicial === 'cliente' ? 'active-cliente' : '' }}" id="pillTipoCliente" onclick="seleccionarTipoCotizacion('cliente')">
                                    <div class="d-flex align-items-center gap-2">
                                        <i class="bi bi-person-fill fs-4 text-primary"></i>
                                        <div>
                                            <div class="fw-bold small">Para un Cliente</div>
                                            <div class="text-muted" style="font-size: 12.5px;">Cliente final, obra o frecuente</div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-12 col-sm-6">
                                <div class="tipo-pill-btn {{ $tipoInicial === 'tienda_externa' ? 'active-tienda' : '' }}" id="pillTipoTienda" onclick="seleccionarTipoCotizacion('tienda_externa')">
                                    <div class="d-flex align-items-center gap-2">
                                        <i class="bi bi-shop-window fs-4" style="color: #7c3aed;"></i>
                                        <div>
                                            <div class="fw-bold small">Tienda Externa / Ferretería</div>
                                            <div class="text-muted" style="font-size: 12.5px;">Cotización comercial o proveedor</div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <input type="hidden" name="tipo_cotizacion" id="tipoCotizacionInput" value="{{ $tipoInicial }}">
                        </div>

                        <!-- Selector rápido de clientes / ferreterías registrados -->
                        <div class="bg-light border rounded-3 p-2.5 mb-3">
                            <div class="row g-2 align-items-center">
                                <div class="col-12 col-sm-8">
                                    <label class="form-label small fw-bold text-muted mb-1">
                                        <i class="bi bi-people-fill text-primary me-1"></i>Autocompletar con Cliente Registrado:
                                    </label>
                                    <select id="selectorClienteRegistrado" class="form-select form-select-sm">
                                        <option value="">-- Seleccionar cliente para autocompletar datos --</option>
                                        @foreach($clientes as $cli)
                                            <option value="{{ $cli->id }}" {{ old('id_cliente', $basePrefill->id_cliente ?? '') == $cli->id ? 'selected' : '' }}>
                                                {{ $cli->nombre }} {{ $cli->telefono ? '— Tel: ' . $cli->telefono : '' }} {{ $cli->ci_nit ? '(NIT: ' . $cli->ci_nit . ')' : '' }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-12 col-sm-4">
                                    <label class="form-label small fw-bold text-muted mb-1">Válida Hasta</label>
                                    <input type="date" name="valida_hasta" class="form-control form-control-sm" value="{{ $validaHastaInicial }}">
                                </div>
                            </div>
                        </div>

                        <!-- Campos del destinatario -->
                        <div class="row g-2">
                            <div class="col-12 col-sm-6">
                                <label class="form-label small fw-bold mb-1" id="lblDestinatarioNombre">
                                    {{ $tipoInicial === 'tienda_externa' ? 'Contacto / Encargado de Tienda *' : 'Nombre del Cliente *' }}
                                </label>
                                <input type="text" name="destinatario_nombre" id="destinatarioNombre" class="form-control form-control-sm"
                                       placeholder="Ej. Juan Pérez" value="{{ old('destinatario_nombre', $basePrefill->destinatario_nombre ?? '') }}" required>
                            </div>
                            <div class="col-12 col-sm-6">
                                <label class="form-label small fw-bold mb-1" id="lblDestinatarioEmpresa">
                                    {{ $tipoInicial === 'tienda_externa' ? 'Nombre de la Tienda Externa / Ferretería' : 'Empresa / Proyecto / Ferretería (Opcional)' }}
                                </label>
                                <input type="text" name="destinatario_empresa" id="destinatarioEmpresa" class="form-control form-control-sm"
                                       placeholder="Ej. Ferretería Central S.R.L." value="{{ old('destinatario_empresa', $basePrefill->destinatario_empresa ?? '') }}">
                            </div>
                            <div class="col-12 col-sm-4">
                                <label class="form-label small fw-bold mb-1">
                                    <i class="bi bi-whatsapp text-success me-1"></i>WhatsApp / Teléfono
                                </label>
                                <input type="text" name="destinatario_telefono" id="destinatarioTelefono" class="form-control form-control-sm"
                                       placeholder="Ej. 987654321 ó 78003571" value="{{ old('destinatario_telefono', $basePrefill->destinatario_telefono ?? '') }}">
                            </div>
                            <div class="col-6 col-sm-4">
                                <label class="form-label small fw-bold mb-1">{{ $modalidadPeruActiva ? 'NIT / RUC / CI' : 'NIT / CI' }}</label>
                                <input type="text" name="destinatario_nit" id="destinatarioNit" class="form-control form-control-sm"
                                       placeholder="{{ $modalidadPeruActiva ? 'Documento o RUC' : 'NIT o Carnet' }}" value="{{ old('destinatario_nit', $basePrefill->destinatario_nit ?? '') }}">
                            </div>
                            <div class="col-6 col-sm-4">
                                <label class="form-label small fw-bold mb-1">Dirección / Ciudad</label>
                                <input type="text" name="destinatario_direccion" id="destinatarioDireccion" class="form-control form-control-sm"
                                       placeholder="Dirección de entrega" value="{{ old('destinatario_direccion', $basePrefill->destinatario_direccion ?? '') }}">
                            </div>
                        </div>

                        @if($modalidadPeruActiva)
                        <hr class="my-3">

                        <!-- SECCIÓN 2: MONEDA, TIPO DE CAMBIO E HISTORIAL -->
                        <div class="bg-light border rounded-3 p-2.5">
                            <div class="row g-2 align-items-end">
                                <div class="col-12 col-sm-4">
                                    <label class="form-label small fw-bold mb-1 text-dark">
                                        <i class="bi bi-currency-exchange text-primary me-1"></i>Moneda Cotización
                                    </label>
                                    <select name="moneda" id="selectMonedaCotizacion" class="form-select form-select-sm fw-bold">
                                        <option value="BOB" {{ $monedaInicial === 'BOB' ? 'selected' : '' }}>Bolivianos (Bs.)</option>
                                        <option value="PEN" {{ $monedaInicial === 'PEN' ? 'selected' : '' }}>Soles Peruanos (S/)</option>
                                    </select>
                                </div>
                                <div class="col-12 col-sm-5">
                                    <label class="form-label small fw-bold mb-1 text-dark d-flex justify-content-between align-items-center">
                                        <span>Tasa Ref. (1 S/ = Bs.)</span>
                                        <button type="button" class="btn btn-link p-0 text-decoration-none fw-bold" style="font-size: 12.5px;"
                                                onclick="usarTcHoyForm({{ number_format($tasaDefault, 4, '.', '') }})" title="Aplicar tipo de cambio vigente hoy">
                                            TC Hoy: {{ number_format($tasaDefault, 2) }}
                                        </button>
                                    </label>
                                    <div class="input-group input-group-sm">
                                        <span class="input-group-text">Bs.</span>
                                        <input type="number" step="0.0001" min="0.01" name="tasa_cambio_aplicada" id="inputTasaCambio"
                                               class="form-control fw-bold" value="{{ number_format(floatval($tasaInicial), 2, '.', '') }}">
                                    </div>
                                </div>
                                <div class="col-12 col-sm-3">
                                    <div class="form-check form-switch mb-1">
                                        <input type="hidden" name="mostrar_equivalente" value="0">
                                        <input class="form-check-input" type="checkbox" role="switch" name="mostrar_equivalente" id="chkMostrarEquivalente" value="1"
                                               {{ $mostrarEquivInicial == '1' ? 'checked' : '' }}>
                                        <label class="form-check-label small fw-semibold" for="chkMostrarEquivalente">
                                            Ver equiv.
                                        </label>
                                    </div>
                                </div>
                            </div>
                            <div class="small text-muted mt-1.5 d-flex align-items-center gap-1" style="font-size: 12.5px;">
                                <i class="bi bi-clock-history text-primary"></i>
                                <span>El tipo de cambio del día quedará guardado en el respaldo histórico para comparar subidas/bajadas a futuro.</span>
                            </div>
                        </div>
                        @else
                        <input type="hidden" name="moneda" id="selectMonedaCotizacion" value="BOB">
                        <input type="hidden" name="tasa_cambio_aplicada" id="inputTasaCambio" value="{{ number_format(floatval($tasaInicial), 4, '.', '') }}">
                        <input type="hidden" name="mostrar_equivalente" value="0">
                        @endif
                    </div>
                </div>

                <!-- SECCIÓN 3: TABLA DE PRODUCTOS COTIZADOS -->
                <div class="card border-0 shadow-sm rounded-4 mb-3">
                    <div class="card-header bg-white border-bottom py-2 px-3 d-flex justify-content-between align-items-center">
                        <h6 class="fw-bold text-dark mb-0">
                            <i class="bi bi-list-check text-primary me-2"></i>2. Productos e Ítems Cotizados
                            <span class="badge bg-primary rounded-pill ms-1" id="badgeCantidadItems">0</span>
                        </h6>
                        <button type="button" class="btn btn-sm btn-link text-danger text-decoration-none fw-semibold p-0" onclick="vaciarItemsCotizacion()">
                            <i class="bi bi-trash3 me-1"></i>Limpiar lista
                        </button>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover cot-table-items mb-0">
                                <thead>
                                    <tr>
                                        <th style="width: 36%;">Producto / Descripción</th>
                                        <th class="text-center" style="width: 14%;">Unidad</th>
                                        <th class="text-center" style="width: 17%;">Cant.</th>
                                        <th class="text-end" style="width: 16%;">P. Unit (<span class="lbl-simbolo-moneda">{{ $simboloInicial }}</span>)</th>
                                        <th class="text-end" style="width: 13%;">Subtotal</th>
                                        <th class="text-center" style="width: 4%;"></th>
                                    </tr>
                                </thead>
                                <tbody id="tbodyItemsCotizacion">
                                    <!-- Renderizado interactivo -->
                                </tbody>
                            </table>
                        </div>
                        <div id="emptyStateItems" class="text-center py-5 text-muted">
                            <i class="bi bi-cart-plus fs-1 text-secondary opacity-50"></i>
                            <p class="fw-semibold mb-1 mt-2">Aún no agregaste productos a esta cotización</p>
                            <small class="text-secondary">
                                Haz clic en <strong>+ Agregar</strong> en los productos de la izquierda o añade un <strong>+ Ítem Libre / Externo</strong>.
                            </small>
                        </div>
                    </div>
                </div>

                <!-- SECCIÓN 4: CONDICIONES, TOTALES Y ACCIÓN DE GUARDADO ÚNICA -->
                <div class="card border-0 shadow-sm rounded-4">
                    <div class="card-body p-3 p-md-4">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label small fw-bold mb-1">Condiciones Comerciales y Validez</label>
                                <textarea name="condiciones" id="inputCondiciones" rows="3" class="form-control form-control-sm mb-2"
                                          placeholder="Ej. Precios válidos por 7 días. Sujeto a disponibilidad de stock.">{{ old('condiciones', $basePrefill->condiciones ?? 'Precios vigentes hasta la fecha indicada. Sujeto a disponibilidad de stock.') }}</textarea>
                                <label class="form-label small fw-bold mb-1">Observaciones para el Cliente o Internas</label>
                                <textarea name="observaciones" rows="2" class="form-control form-control-sm"
                                          placeholder="Notas adicionales, tiempo de entrega, datos bancarios...">{{ old('observaciones', $basePrefill->observaciones ?? '') }}</textarea>
                            </div>

                            <div class="col-md-6">
                                <div class="total-panel p-3 h-100 d-flex flex-column justify-content-between">
                                    <div>
                                        <div class="d-flex justify-content-between align-items-center mb-2">
                                            <span class="small fw-semibold text-muted">Subtotal</span>
                                            <span class="fw-bold text-dark fs-6" id="lblSubtotalCot">{{ $simboloInicial }} 0.00</span>
                                        </div>
                                        <div class="d-flex justify-content-between align-items-center mb-2">
                                            <label class="small fw-semibold text-danger mb-0" for="inputDescuentoCot">Descuento (-)</label>
                                            <div class="input-group input-group-sm" style="width: 140px;">
                                                <span class="input-group-text lbl-simbolo-moneda">{{ $simboloInicial }}</span>
                                                <input type="number" step="0.01" min="0" name="descuento" id="inputDescuentoCot"
                                                       class="form-control text-end fw-bold text-danger" value="{{ $descuentoInicial }}">
                                            </div>
                                        </div>
                                        <hr class="my-2">
                                        <div class="d-flex justify-content-between align-items-center">
                                            <span class="fw-extrabold text-primary fs-6">TOTAL COTIZADO</span>
                                            <span class="fw-extrabold text-primary fs-4" id="lblTotalCot">{{ $simboloInicial }} 0.00</span>
                                        </div>
                                        @if($modalidadPeruActiva)
                                        <div class="d-flex justify-content-between align-items-center mt-1 small text-secondary" id="boxEquivalenteLive">
                                            <span>Equivalente ref.:</span>
                                            <strong id="lblEquivalenteCot" class="text-dark"></strong>
                                        </div>
                                        @endif
                                    </div>

                                    <!-- BOTÓN DE GUARDADO PRINCIPAL CLARO Y DIRECTO -->
                                    <div class="mt-3">
                                        <button type="button" onclick="guardarCotizacionDirecta()" class="btn btn-primary btn-lg w-100 fw-bold py-3 shadow-sm d-flex align-items-center justify-content-center gap-2">
                                            <i class="bi bi-check2-circle fs-4"></i>
                                            <span class="fs-5">{{ $esEdicion ? 'Actualizar Cotización' : 'Guardar Cotización' }}</span>
                                        </button>
                                        <div class="text-center text-muted small mt-2">
                                            <i class="bi bi-info-circle me-1"></i> Al guardar se abrirá el panel para <strong>descargar PDF</strong>, <strong>imprimir</strong> o <strong>enviar por WhatsApp</strong>.
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- MODAL: AGREGAR ÍTEM EXTERNO O PERSONALIZADO -->
<div class="modal fade" id="modalItemExterno" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">
                    <i class="bi bi-plus-square-dotted me-2"></i>Agregar Producto Externo o Concepto Libre
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                <p class="small text-muted mb-3">
                    Útil para cotizar productos de terceros, servicios, fletes o artículos que no están en tu inventario.
                </p>
                <div class="mb-2">
                    <label class="form-label small fw-bold">Descripción del Producto o Concepto *</label>
                    <input type="text" id="extNombre" class="form-control" placeholder="Ej. Taladro Percutor 800W / Servicio de flete">
                </div>
                <div class="row g-2 mb-2">
                    <div class="col-6">
                        <label class="form-label small fw-bold">Código (Opcional)</label>
                        <input type="text" id="extCodigo" class="form-control" placeholder="Ej. EXT-01">
                    </div>
                    <div class="col-6">
                        <label class="form-label small fw-bold">Unidad</label>
                        <input type="text" id="extUnidad" class="form-control" value="Pieza" placeholder="Pieza, Caja, Und...">
                    </div>
                </div>
                <div class="row g-2">
                    <div class="col-6">
                        <label class="form-label small fw-bold">Cantidad *</label>
                        <input type="number" step="0.01" min="0.01" id="extCantidad" class="form-control" value="1">
                    </div>
                    <div class="col-6">
                        <label class="form-label small fw-bold">Precio Unitario (<span class="lbl-simbolo-moneda">{{ $simboloInicial }}</span>) *</label>
                        <input type="number" step="0.01" min="0" id="extPrecio" class="form-control" value="0.00">
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-modal-cancel" data-bs-dismiss="modal">Cancelar</button>
                <button type="button" class="btn btn-primary fw-bold px-4" onclick="agregarItemExterno()">
                    <i class="bi bi-plus-circle me-1"></i> Agregar a Cotización
                </button>
            </div>
        </div>
    </div>
</div>

<!-- SCRIPTS DE COMPORTAMIENTO DIRECTO EN LA VISTA -->
<script>
    const CLIENTES_LISTA = @json($clientesJson);
    const MONEDA_SISTEMA_BASE = @json($monedaPrincipal ?? 'BOB');
    const CATALOGO_URL = @json(route('cotizaciones.productos.buscar'));
    let itemsCotizacion = @json($itemsParaJs);
    let monedaAnterior = document.getElementById('selectMonedaCotizacion') ? document.getElementById('selectMonedaCotizacion').value : 'BOB';

    function escHtml(str) {
        if (str === null || str === undefined) return '';
        return String(str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    function simboloActual() {
        const el = document.getElementById('selectMonedaCotizacion');
        return (el && el.value === 'PEN') ? 'S/' : 'Bs.';
    }

    function simboloOpuesto() {
        const el = document.getElementById('selectMonedaCotizacion');
        return (el && el.value === 'PEN') ? 'Bs.' : 'S/';
    }

    function tasaCambioActual() {
        const val = parseFloat(document.getElementById('inputTasaCambio').value);
        return (!isNaN(val) && val > 0) ? val : 3.60;
    }

    function tarifaCatalogoActiva() {
        const rCli = document.getElementById('tarifaCliente');
        return (rCli && rCli.checked) ? 'cliente' : 'venta';
    }

    function convertirDesdeSistemaACotizacion(montoBase) {
        const monCot = document.getElementById('selectMonedaCotizacion').value;
        const tasa = tasaCambioActual();
        let res = parseFloat(montoBase) || 0;
        if (MONEDA_SISTEMA_BASE !== monCot) {
            if (MONEDA_SISTEMA_BASE === 'PEN' && monCot === 'BOB') {
                res = res * tasa;
            } else if (MONEDA_SISTEMA_BASE === 'BOB' && monCot === 'PEN') {
                res = res / tasa;
            }
        }
        return Math.round(res * 100) / 100;
    }

    let temporizadorCatalogo = null;
    let secuenciaCatalogo = 0;

    function actualizarContadorCatalogo(cantidad) {
        const badge = document.getElementById('badgeTotalCatalogo');
        const badgeFoot = document.getElementById('badgeFooterCatalogo');
        if (badge) badge.textContent = cantidad;
        if (badgeFoot) badgeFoot.textContent = cantidad;
    }

    function mostrarEstadoCatalogo(titulo, detalle, icono = 'bi-search') {
        const estado = document.getElementById('noResultadosCatalogo');
        if (estado) {
            estado.innerHTML = `<i class="bi ${icono} fs-3 opacity-50"></i>
                <p class="small mt-2 mb-0"><strong class="d-block text-dark">${escHtml(titulo)}</strong>${escHtml(detalle)}</p>`;
            estado.classList.remove('d-none');
        }
        const tbody = document.getElementById('tbodyCatalogo');
        if (tbody) tbody.innerHTML = '';
        actualizarContadorCatalogo(0);
    }

    function renderizarCatalogo(productos) {
        const tbody = document.getElementById('tbodyCatalogo');
        const estado = document.getElementById('noResultadosCatalogo');
        if (!tbody) return;
        if (!productos.length) {
            mostrarEstadoCatalogo('No encontramos productos', 'Prueba con otro nombre, código, marca o categoría.');
            return;
        }

        if (estado) estado.classList.add('d-none');
        tbody.innerHTML = productos.map(producto => {
            const nombre = escHtml(producto.nombre);
            const codigo = escHtml(producto.codigo || '');
            const marca = escHtml(producto.marca || 'Genérico');
            const unidadBase = escHtml(producto.unidad_base || 'Pieza');
            const unidadSec = escHtml(producto.unidad_secundaria || '');
            const precioVenta = Number(producto.precio_venta_base || 0);
            const precioCliente = Number(producto.precio_cliente_base || 0);
            const precioVentaSec = Number(producto.precio_venta_secundario || 0);
            const precioClienteSec = Number(producto.precio_cliente_secundario || 0);
            const tieneSec = Boolean(producto.tiene_secundaria && unidadSec);
            const stock = Number(producto.stock || 0);

            return `<tr class="fila-catalogo-prod"
                data-id="${Number(producto.id)}" data-codigo="${escHtml(codigo.toLowerCase())}"
                data-nombre="${escHtml(nombre.toLowerCase())}" data-marca="${escHtml(marca.toLowerCase())}"
                data-categoria="${Number(producto.categoria_id || 0)}" data-stock="${stock}"
                data-nombre-real="${nombre}" data-codigo-real="${codigo}" data-unidad-base="${unidadBase}"
                data-pventa-base="${precioVenta}" data-pcliente-base="${precioCliente}"
                data-tiene-sec="${tieneSec ? '1' : '0'}" data-unidad-sec="${unidadSec}"
                data-pventa-sec="${precioVentaSec}" data-pcliente-sec="${precioClienteSec}">
                <td class="ps-3">
                    <div class="fw-bold text-dark prod-nombre-wrap" title="${nombre}">${nombre}</div>
                    <div class="d-flex flex-wrap align-items-center gap-1 mt-1" style="font-size:12.5px;">
                        ${codigo ? `<span class="badge bg-light text-dark border px-1.5 py-0" style="font-size:12.5px;">${codigo}</span>` : ''}
                        <span class="text-muted">${marca} • <strong>${unidadBase}</strong></span>
                    </div>
                </td>
                <td class="text-center"><span class="badge ${stock > 0 ? 'bg-success-subtle text-success border border-success-subtle' : 'bg-danger-subtle text-danger border border-danger-subtle'}">${stock}</span></td>
                <td class="text-end text-nowrap">
                    <div class="fw-bold text-primary precio-visible-catalogo text-nowrap" style="font-size:14px;" data-pventa="${precioVenta}" data-pcliente="${precioCliente}">
                        <span class="lbl-simbolo-moneda">${escHtml(simboloActual())}</span> <span class="val-num-catalogo">${convertirDesdeSistemaACotizacion(precioVenta).toFixed(2)}</span>
                    </div>
                    <small class="text-muted tarifa-lbl-catalogo d-block" style="font-size:12.5px;">P. Venta</small>
                </td>
                <td class="text-center pe-3 text-nowrap">
                    <button type="button" class="btn btn-sm btn-primary fw-bold btn-agregar-cot" onclick="agregarProductoDesdeFila(this, false)"><i class="bi bi-plus-lg"></i><span>Agregar</span></button>
                    ${tieneSec ? `<button type="button" class="btn btn-sm btn-outline-secondary fw-semibold mt-1 py-0 px-1.5 d-block w-100 text-truncate" style="font-size:12.5px;" onclick="agregarProductoDesdeFila(this, true)" title="Agregar por ${unidadSec}">+ ${unidadSec}</button>` : ''}
                </td>
            </tr>`;
        }).join('');
        actualizarContadorCatalogo(productos.length);
        actualizarPreciosCatalogo();
    }

    async function buscarCatalogo(secuencia) {
        const busqueda = document.getElementById('buscarCatalogo');
        const categoria = document.getElementById('filtroCategoriaCatalogo');
        const q = (busqueda?.value || '').trim();
        const catId = categoria?.value || '';
        if (q.normalize('NFD').replace(/[\u0300-\u036f]/g, '').trim().length < 2) {
            mostrarEstadoCatalogo('Busca un producto para comenzar', 'Escribe al menos dos letras para mostrar coincidencias.');
            return;
        }
        mostrarEstadoCatalogo('Buscando productos…', 'Cargando coincidencias del catálogo.', 'bi-arrow-repeat');
        try {
            const params = new URLSearchParams({ q });
            if (catId) params.set('categoria', catId);
            const respuesta = await fetch(`${CATALOGO_URL}?${params.toString()}`, {
                headers: { 'Accept': 'application/json' }, credentials: 'same-origin'
            });
            if (!respuesta.ok) throw new Error('No se pudo consultar el catálogo.');
            const datos = await respuesta.json();
            if (secuencia !== secuenciaCatalogo) return;
            renderizarCatalogo(datos.productos || []);
        } catch (error) {
            if (secuencia !== secuenciaCatalogo) return;
            mostrarEstadoCatalogo('No se pudo cargar el catálogo', 'Intenta nuevamente en unos segundos.', 'bi-exclamation-circle');
        }
    }

    function programarBusquedaCatalogo(inmediata = false) {
        clearTimeout(temporizadorCatalogo);
        const secuencia = ++secuenciaCatalogo;
        const q = document.getElementById('buscarCatalogo')?.value || '';
        if (q.normalize('NFD').replace(/[\u0300-\u036f]/g, '').trim().length < 2) {
            mostrarEstadoCatalogo('Busca un producto para comenzar', 'Escribe al menos dos letras para mostrar coincidencias.');
            return;
        }
        if (inmediata) {
            buscarCatalogo(secuencia);
        } else {
            mostrarEstadoCatalogo('Buscando productos…', 'Cargando coincidencias del catálogo.', 'bi-arrow-repeat');
            temporizadorCatalogo = setTimeout(() => buscarCatalogo(secuencia), 280);
        }
    }

    function actualizarPreciosCatalogo() {
        const tarifa = tarifaCatalogoActiva();
        const sim = simboloActual();
        const monCot = document.getElementById('selectMonedaCotizacion').value;

        const aviso = document.getElementById('avisoConversionCatalogo');
        if (aviso) {
            if (MONEDA_SISTEMA_BASE !== monCot) {
                document.getElementById('monedaCotDestinoLbl').textContent = monCot === 'PEN' ? 'Soles (S/)' : 'Bolivianos (Bs.)';
                aviso.classList.remove('d-none');
            } else {
                aviso.classList.add('d-none');
            }
        }

        document.querySelectorAll('.lbl-simbolo-moneda').forEach(el => el.textContent = sim);

        document.querySelectorAll('.fila-catalogo-prod').forEach(f => {
            const pVenta = parseFloat(f.getAttribute('data-pventa-base')) || 0;
            const pCli = parseFloat(f.getAttribute('data-pcliente-base')) || 0;
            const montoBase = tarifa === 'cliente' ? pCli : pVenta;
            const convertido = convertirDesdeSistemaACotizacion(montoBase);

            const valNumEl = f.querySelector('.val-num-catalogo');
            if (valNumEl) {
                valNumEl.textContent = convertido.toFixed(2);
            }
            const tarifaLbl = f.querySelector('.tarifa-lbl-catalogo');
            if (tarifaLbl) {
                tarifaLbl.textContent = tarifa === 'cliente' ? 'P. Cliente' : 'P. Venta';
            }
        });
    }

    function agregarProductoDesdeFila(btn, usarSecundaria) {
        const fila = btn.closest('.fila-catalogo-prod');
        if (!fila) return;

        const prodId = parseInt(fila.getAttribute('data-id'));
        const nombre = fila.getAttribute('data-nombre-real');
        const codigo = fila.getAttribute('data-codigo-real') || '';
        const tarifa = tarifaCatalogoActiva();

        let unidad = fila.getAttribute('data-unidad-base');
        let precioBase = tarifa === 'cliente'
            ? parseFloat(fila.getAttribute('data-pcliente-base'))
            : parseFloat(fila.getAttribute('data-pventa-base'));

        if (usarSecundaria) {
            unidad = fila.getAttribute('data-unidad-sec') || unidad;
            precioBase = tarifa === 'cliente'
                ? parseFloat(fila.getAttribute('data-pcliente-sec'))
                : parseFloat(fila.getAttribute('data-pventa-sec'));
        }

        const precioFinal = convertirDesdeSistemaACotizacion(precioBase);

        const existente = itemsCotizacion.find(it =>
            it.id_producto === prodId && !it.es_externo && it.unidad === unidad
        );

        if (existente) {
            existente.cantidad = Math.round((parseFloat(existente.cantidad) + 1) * 100) / 100;
        } else {
            itemsCotizacion.push({
                key: 'prod_' + prodId + '_' + Date.now() + '_' + Math.floor(Math.random() * 1000),
                id_producto: prodId,
                codigo: codigo,
                nombre: nombre,
                unidad: unidad || 'Pieza',
                es_externo: false,
                cantidad: 1,
                precio_unitario: precioFinal,
            });
        }

        renderizarItems();

        if (typeof window.mostrarAlertaFlotante === 'function') {
            window.mostrarAlertaFlotante(`Agregado: ${nombre}`, 'success', 1500);
        }
    }

    function agregarItemExterno() {
        const nombre = document.getElementById('extNombre').value.trim();
        const codigo = document.getElementById('extCodigo').value.trim();
        const unidad = document.getElementById('extUnidad').value.trim() || 'Pieza';
        const cantidad = parseFloat(document.getElementById('extCantidad').value) || 0;
        const precio = parseFloat(document.getElementById('extPrecio').value) || 0;

        if (!nombre) {
            if (typeof window.mostrarAlertaFlotante === 'function') {
                window.mostrarAlertaFlotante('Ingresa el nombre del producto o concepto.', 'warning', 4000);
            } else {
                alert('Ingresa el nombre del producto o concepto.');
            }
            return;
        }
        if (cantidad <= 0) {
            if (typeof window.mostrarAlertaFlotante === 'function') {
                window.mostrarAlertaFlotante('La cantidad debe ser mayor a 0.', 'warning', 4000);
            } else {
                alert('La cantidad debe ser mayor a 0.');
            }
            return;
        }

        itemsCotizacion.push({
            key: 'ext_' + Date.now() + '_' + Math.floor(Math.random() * 1000),
            id_producto: null,
            codigo: codigo,
            nombre: nombre,
            unidad: unidad,
            es_externo: true,
            cantidad: cantidad,
            precio_unitario: precio,
        });

        document.getElementById('extNombre').value = '';
        document.getElementById('extCodigo').value = '';
        document.getElementById('extUnidad').value = 'Pieza';
        document.getElementById('extCantidad').value = '1';
        document.getElementById('extPrecio').value = '0.00';

        const modalEl = document.getElementById('modalItemExterno');
        const modal = bootstrap.Modal.getInstance(modalEl);
        if (modal) modal.hide();

        renderizarItems();
    }

    function actualizarCampoItem(index, campo, valor) {
        if (!itemsCotizacion[index]) return;
        if (campo === 'cantidad' || campo === 'precio_unitario') {
            const num = parseFloat(valor);
            itemsCotizacion[index][campo] = isNaN(num) ? 0 : Math.max(0, num);
            recalcularFilaYTotales(index);
        } else {
            itemsCotizacion[index][campo] = valor;
        }
    }

    function pasoCantidad(index, delta) {
        if (!itemsCotizacion[index]) return;
        const actual = parseFloat(itemsCotizacion[index].cantidad) || 0;
        const nuevo = Math.max(1, actual + delta);
        itemsCotizacion[index].cantidad = Math.round(nuevo * 100) / 100;
        renderizarItems();
    }

    function recalcularFilaYTotales(index) {
        const item = itemsCotizacion[index];
        if (item) {
            const sub = (parseFloat(item.cantidad) || 0) * (parseFloat(item.precio_unitario) || 0);
            const cel = document.getElementById(`sub_item_${index}`);
            if (cel) cel.textContent = `${simboloActual()} ${sub.toFixed(2)}`;
        }
        recalcularTotales();
    }

    function eliminarItem(index) {
        itemsCotizacion.splice(index, 1);
        renderizarItems();
    }

    function vaciarItemsCotizacion() {
        if (itemsCotizacion.length === 0) return;
        itemsCotizacion = [];
        renderizarItems();
    }

    function renderizarItems() {
        const tbody = document.getElementById('tbodyItemsCotizacion');
        const empty = document.getElementById('emptyStateItems');
        const badge = document.getElementById('badgeCantidadItems');
        const sim = simboloActual();

        document.querySelectorAll('.lbl-simbolo-moneda').forEach(el => el.textContent = sim);
        badge.textContent = itemsCotizacion.length;

        if (itemsCotizacion.length === 0) {
            tbody.innerHTML = '';
            empty.classList.remove('d-none');
            recalcularTotales();
            return;
        }

        empty.classList.add('d-none');
        let html = '';
        itemsCotizacion.forEach((it, idx) => {
            const cant = parseFloat(it.cantidad) || 0;
            const pu = parseFloat(it.precio_unitario) || 0;
            const sub = cant * pu;

            html += `
                <tr>
                    <td>
                        <input type="hidden" name="items[${idx}][id_producto]" value="${it.id_producto ?? ''}">
                        <input type="hidden" name="items[${idx}][codigo]" value="${escHtml(it.codigo)}">
                        <input type="hidden" name="items[${idx}][es_externo]" value="${it.es_externo ? 1 : 0}">
                        <div class="d-flex align-items-center gap-1 mb-1">
                            ${it.codigo ? `<span class="badge bg-light text-dark border" style="font-size:12.5px;">${escHtml(it.codigo)}</span>` : ''}
                            ${it.es_externo ? `<span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle" style="font-size:12.5px;">Externo</span>` : ''}
                        </div>
                        <input type="text" name="items[${idx}][nombre]" class="form-control form-control-sm fw-semibold"
                               value="${escHtml(it.nombre)}" onchange="actualizarCampoItem(${idx}, 'nombre', this.value)" required>
                    </td>
                    <td>
                        <input type="text" name="items[${idx}][unidad]" class="form-control form-control-sm text-center"
                               value="${escHtml(it.unidad)}" onchange="actualizarCampoItem(${idx}, 'unidad', this.value)">
                    </td>
                    <td>
                        <div class="input-group input-group-sm">
                            <button type="button" class="btn btn-outline-secondary btn-cantidad-step" onclick="pasoCantidad(${idx}, -1)">-</button>
                            <input type="number" step="0.01" min="0.01" name="items[${idx}][cantidad]"
                                   class="form-control form-control-sm text-center fw-bold"
                                   value="${cant}" oninput="actualizarCampoItem(${idx}, 'cantidad', this.value)" required>
                            <button type="button" class="btn btn-outline-secondary btn-cantidad-step" onclick="pasoCantidad(${idx}, 1)">+</button>
                        </div>
                    </td>
                    <td>
                        <input type="number" step="0.01" min="0" name="items[${idx}][precio_unitario]"
                               class="form-control form-control-sm text-end fw-bold"
                               value="${pu.toFixed(2)}" oninput="actualizarCampoItem(${idx}, 'precio_unitario', this.value)" required>
                    </td>
                    <td class="text-end fw-bold text-dark" id="sub_item_${idx}">${sim} ${sub.toFixed(2)}</td>
                    <td class="text-center">
                        <button type="button" class="btn btn-sm btn-link text-danger p-0" onclick="eliminarItem(${idx})" title="Quitar">
                            <i class="bi bi-x-circle-fill fs-6"></i>
                        </button>
                    </td>
                </tr>`;
        });

        tbody.innerHTML = html;
        recalcularTotales();
    }

    function recalcularTotales() {
        const sim = simboloActual();
        const mon = document.getElementById('selectMonedaCotizacion').value;
        const tasa = tasaCambioActual();
        let subtotal = 0;

        itemsCotizacion.forEach(it => {
            subtotal += Math.round(((parseFloat(it.cantidad) || 0) * (parseFloat(it.precio_unitario) || 0)) * 100) / 100;
        });

        let descuento = parseFloat(document.getElementById('inputDescuentoCot').value) || 0;
        if (descuento < 0) descuento = 0;
        if (descuento > subtotal) descuento = subtotal;
        const total = Math.max(0, Math.round((subtotal - descuento) * 100) / 100);

        document.getElementById('lblSubtotalCot').textContent = `${sim} ${subtotal.toFixed(2)}`;
        document.getElementById('lblTotalCot').textContent = `${sim} ${total.toFixed(2)}`;

        const equivBox = document.getElementById('boxEquivalenteLive');
        const equivLbl = document.getElementById('lblEquivalenteCot');
        const chkEquiv = document.getElementById('chkMostrarEquivalente');
        if (equivBox && equivLbl && chkEquiv && chkEquiv.checked && tasa > 0) {
            const equiv = mon === 'PEN' ? (total * tasa) : (total / tasa);
            equivLbl.textContent = `${simboloOpuesto()} ${equiv.toFixed(2)} (1 S/ = Bs. ${tasa.toFixed(2)})`;
            equivBox.classList.remove('d-none');
        } else if (equivBox) {
            equivBox.classList.add('d-none');
        }
    }

    function usarTcHoyForm(tasa) {
        const input = document.getElementById('inputTasaCambio');
        if (!input) return;
        input.value = Number(tasa).toFixed(4);
        actualizarPreciosCatalogo();
        recalcularTotales();
    }

    function seleccionarTipoCotizacion(tipo) {
        document.getElementById('tipoCotizacionInput').value = tipo;
        const pillC = document.getElementById('pillTipoCliente');
        const pillT = document.getElementById('pillTipoTienda');
        const lblNom = document.getElementById('lblDestinatarioNombre');
        const lblEmp = document.getElementById('lblDestinatarioEmpresa');

        pillC.classList.remove('active-cliente');
        pillT.classList.remove('active-tienda');

        if (tipo === 'tienda_externa') {
            pillT.classList.add('active-tienda');
            lblNom.textContent = 'Contacto / Encargado de Tienda *';
            lblEmp.textContent = 'Nombre de la Tienda Externa / Ferretería';
        } else {
            pillC.classList.add('active-cliente');
            lblNom.textContent = 'Nombre del Cliente *';
            lblEmp.textContent = 'Empresa / Proyecto / Ferretería (Opcional)';
        }
    }

    function guardarCotizacionDirecta() {
        const nombre = document.getElementById('destinatarioNombre').value.trim();
        if (!nombre) {
            if (typeof window.mostrarAlertaFlotante === 'function') {
                window.mostrarAlertaFlotante('Ingresa el nombre del cliente o contacto de la tienda.', 'warning', 4500);
            } else {
                alert('Ingresa el nombre del cliente o contacto de la tienda.');
            }
            document.getElementById('destinatarioNombre').focus();
            return;
        }
        if (itemsCotizacion.length === 0) {
            if (typeof window.mostrarAlertaFlotante === 'function') {
                window.mostrarAlertaFlotante('Agrega al menos un producto del catálogo o un ítem libre antes de guardar.', 'warning', 4500);
            } else {
                alert('Agrega al menos un producto del catálogo o un ítem libre antes de guardar.');
            }
            return;
        }

        document.getElementById('accionPostInput').value = 'guardar';
        document.getElementById('formCotizacion').submit();
    }

    // Event listeners
    document.addEventListener('DOMContentLoaded', function () {
        const buscador = document.getElementById('buscarCatalogo');
        if (buscador) {
            buscador.addEventListener('input', () => programarBusquedaCatalogo());
            buscador.addEventListener('keydown', function (event) {
                if (event.key === 'Escape' && this.value) {
                    this.value = '';
                    programarBusquedaCatalogo();
                }
            });
        }

        const filtroCat = document.getElementById('filtroCategoriaCatalogo');
        if (filtroCat) filtroCat.addEventListener('change', () => programarBusquedaCatalogo(true));

        const rVenta = document.getElementById('tarifaVenta');
        if (rVenta) rVenta.addEventListener('change', actualizarPreciosCatalogo);

        const rCli = document.getElementById('tarifaCliente');
        if (rCli) rCli.addEventListener('change', actualizarPreciosCatalogo);

        const descInput = document.getElementById('inputDescuentoCot');
        if (descInput) descInput.addEventListener('input', recalcularTotales);

        const tasaInput = document.getElementById('inputTasaCambio');
        if (tasaInput) tasaInput.addEventListener('input', function () {
            actualizarPreciosCatalogo();
            recalcularTotales();
        });

        const chkEquiv = document.getElementById('chkMostrarEquivalente');
        if (chkEquiv) chkEquiv.addEventListener('change', recalcularTotales);

        const selCli = document.getElementById('selectorClienteRegistrado');
        const destNomInput = document.getElementById('destinatarioNombre');
        if (selCli) {
            selCli.addEventListener('change', function () {
                const idSel = parseInt(this.value);
                document.getElementById('idClienteInput').value = idSel || '';
                if (!idSel) return;
                const cli = CLIENTES_LISTA.find(c => c.id === idSel);
                if (!cli) return;
                if (destNomInput) destNomInput.value = cli.nombre || '';
                document.getElementById('destinatarioTelefono').value = cli.telefono || '';
                document.getElementById('destinatarioNit').value = cli.ci_nit || '';
                document.getElementById('destinatarioDireccion').value = cli.direccion || '';
            });
        }
        if (destNomInput) {
            destNomInput.addEventListener('input', function () {
                const idAct = document.getElementById('idClienteInput')?.value;
                if (idAct) {
                    const cli = CLIENTES_LISTA.find(c => String(c.id) === String(idAct));
                    if (!cli || this.value.trim().toLowerCase() !== (cli.nombre || '').trim().toLowerCase()) {
                        document.getElementById('idClienteInput').value = '';
                        if (selCli) selCli.value = '';
                    }
                }
            });
        }

        const selMon = document.getElementById('selectMonedaCotizacion');
        if (selMon) {
            selMon.addEventListener('change', function () {
                const monNueva = this.value;
                const monOrig = monedaAnterior;
                monedaAnterior = monNueva;

                actualizarPreciosCatalogo();

                if (itemsCotizacion.length > 0 && monOrig !== monNueva) {
                    const tasa = tasaCambioActual();
                    const convertirConfirmado = () => {
                        const factor = (monOrig === 'PEN' && monNueva === 'BOB') ? tasa : (1 / tasa);
                        itemsCotizacion = itemsCotizacion.map(it => ({
                            ...it,
                            precio_unitario: Math.round((parseFloat(it.precio_unitario) || 0) * factor * 100) / 100
                        }));
                    };
                    if (typeof window.mostrarModalConfirmacion === 'function') {
                        window.mostrarModalConfirmacion({
                            title: `Moneda cambiada a ${monNueva === 'PEN' ? 'Soles (S/)' : 'Bolivianos (Bs.)'}`,
                            text: `¿Deseas convertir automáticamente los precios de los ${itemsCotizacion.length} ítem(s) usando la tasa 1 S/ = Bs. ${tasa.toFixed(4)}?`,
                            confirmText: 'Sí, convertir',
                            cancelText: 'No, mantener números'
                        }).then(ok => {
                            if (ok) convertirConfirmado();
                            renderizarItems();
                        });
                    } else if (confirm(`¿Convertir precios de ${itemsCotizacion.length} ítem(s) con tasa 1 S/ = Bs. ${tasa.toFixed(4)}?`)) {
                        convertirConfirmado();
                        renderizarItems();
                    } else {
                        renderizarItems();
                    }
                } else {
                    renderizarItems();
                }
            });
        }

        actualizarPreciosCatalogo();
        renderizarItems();
    });
</script>
@endsection
