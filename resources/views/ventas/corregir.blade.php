@extends('layouts.app')

@section('title', 'Corregir Venta ' . $venta->numero_identificador)

@section('content')
@php
    $sim = $monedaSimbolo ?? \App\Models\Configuracion::monedaSimbolo();
    $esDiaAnteriorOCerrado = (bool) ($contextoCaja['es_dia_anterior_o_cerrado'] ?? false);
    $esTurnoAbierto = (bool) ($contextoCaja['es_turno_abierto'] ?? false);
    $pagadoAnterior = (float) ($contextoCaja['pagado_anterior'] ?? 0);
    $metodoSugerido = $contextoCaja['metodo_sugerido'] ?? 'Efectivo';
@endphp

<style>
    .card { border: none !important; box-shadow: 0 .125rem .25rem rgba(0,0,0,.075) !important; border-radius: .85rem !important; }
    .corregir-catalog-scroll { max-height: 440px; overflow-y: auto; }
    .corregir-prod-row { transition: background-color 0.15s; border-bottom: 1px solid #f1f5f9; }
    .corregir-prod-row:hover { background-color: #f8fafc; }
    .btn-motivo-corr {
        font-size: 0.78125rem; font-weight: 600; padding: 4px 10px; border-radius: 20px;
        border: 1px dashed #cbd5e1; background: #f8fafc; color: #475569; cursor: pointer; transition: all 0.15s;
    }
    .btn-motivo-corr:hover { background: #e0f2fe; border-color: #0284c7; color: #0369a1; }
    .badge-diff-neutral { background: #f1f5f9; color: #475569; border: 1px solid #cbd5e1; }
    .badge-diff-up      { background: #fee2e2; color: #b91c1c; border: 1px solid #fecaca; }
    .badge-diff-down    { background: #dcfce7; color: #15803d; border: 1px solid #bbf7d0; }

    /* Garantizar lectura completa de cantidades y precios en cualquier resolución */
    #tablaItemsCorregir { min-width: 780px; }
    #tablaItemsCorregir th { white-space: nowrap; }
    #tablaItemsCorregir .inp-cant-corr,
    #tablaItemsCorregir .inp-precio-corr {
        -moz-appearance: textfield;
        font-variant-numeric: tabular-nums;
    }
    #tablaItemsCorregir .inp-cant-corr::-webkit-outer-spin-button,
    #tablaItemsCorregir .inp-cant-corr::-webkit-inner-spin-button,
    #tablaItemsCorregir .inp-precio-corr::-webkit-outer-spin-button,
    #tablaItemsCorregir .inp-precio-corr::-webkit-inner-spin-button {
        -webkit-appearance: none;
        margin: 0;
    }
    #tablaItemsCorregir .qty-group-corr {
        min-width: 126px;
        flex-wrap: nowrap;
    }
    #tablaItemsCorregir .btn-step-corr {
        width: 30px;
        padding: 0;
        flex: 0 0 30px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
    }
    #tablaItemsCorregir .inp-cant-corr {
        min-width: 56px;
        padding: 0.25rem 0.3rem;
        text-align: center;
    }
    #tablaItemsCorregir .inp-precio-corr {
        min-width: 88px;
        padding: 0.25rem 0.45rem;
        text-align: right;
    }
    #tablaItemsCorregir .subtotal-corr-cell {
        white-space: nowrap;
        min-width: 96px;
    }
    .btn-add-prod-corr {
        white-space: nowrap !important;
        display: inline-flex;
        align-items: center;
        gap: 4px;
    }
</style>

<div class="container-fluid px-0 py-0">
    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show border-0 shadow-sm mb-3" role="alert">
            <i class="bi bi-exclamation-triangle-fill me-2"></i>{{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    @if(isset($errors) && $errors->any())
        <div class="alert alert-danger border-0 shadow-sm mb-3">
            <i class="bi bi-exclamation-octagon-fill me-2"></i><strong>Revisa los datos antes de guardar:</strong>
            <ul class="mb-0 mt-1 small">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- ENCABEZADO SUPERIOR --}}
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-3">
        <div class="d-flex align-items-center gap-3">
            <div class="bg-warning bg-opacity-15 text-warning-emphasis p-2.5 rounded-3 d-flex align-items-center justify-content-center" style="width:46px; height:46px;">
                <i class="bi bi-pencil-square fs-3"></i>
            </div>
            <div>
                <div class="d-flex align-items-center flex-wrap gap-2">
                    <h4 class="fw-bold m-0 text-dark">Corregir Venta #{{ $venta->numero_identificador }}</h4>
                    <span class="badge bg-light text-dark border fw-semibold">
                        <i class="bi bi-lock-fill text-secondary me-1"></i>Fecha Original: {{ \Carbon\Carbon::parse($venta->fecha)->format('d/m/Y H:i') }}
                    </span>
                    @if($venta->fue_corregida)
                        <span class="badge bg-info-subtle text-info-emphasis border border-info-subtle fw-bold">
                            <i class="bi bi-clock-history me-1"></i>Corregida ({{ $venta->correcciones_count ?? 1 }}x)
                        </span>
                    @endif
                </div>
                <small class="text-muted">
                    Modifica solo lo necesario (devoluciones parciales, cantidades, precios, cliente o método). El inventario ajustará únicamente las diferencias netas.
                </small>
            </div>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('ventas.show', $venta->id) }}" class="btn btn-outline-secondary btn-sm fw-bold px-3">
                <i class="bi bi-eye me-1"></i> Ver Comprobante
            </a>
            <a href="{{ route('ventas.index') }}" class="btn btn-outline-secondary btn-sm fw-bold px-3">
                <i class="bi bi-arrow-left me-1"></i> Historial
            </a>
        </div>
    </div>

    {{-- BANNER DE CONTEXTO DE CAJA --}}
    @if($esDiaAnteriorOCerrado)
        <div class="alert alert-warning border-0 shadow-sm d-flex align-items-start gap-2.5 mb-3 py-2.5">
            <i class="bi bi-shield-lock-fill fs-5 text-warning-emphasis mt-0.5"></i>
            <div class="small">
                <strong>Venta de día/turno anterior:</strong> Su fecha original ({{ \Carbon\Carbon::parse($venta->fecha)->format('d/m/Y') }}) y cualquier arqueo de caja ya cerrado permanecerán intactos. Si cambia el dinero cobrado, podrás indicar si hubo cobro/devolución física hoy o si fue solo error de digitación.
            </div>
        </div>
    @elseif($esTurnoAbierto && $arqueoActivo)
        <div class="alert alert-info border-0 shadow-sm d-flex align-items-start gap-2.5 mb-3 py-2.5">
            <i class="bi bi-safe2-fill fs-5 text-primary mt-0.5"></i>
            <div class="small">
                <strong>Venta del turno abierto actual (Turno #{{ $arqueoActivo->id }}):</strong> Si varía el monto cobrado, la diferencia se ajustará automáticamente en tu Gaveta abierta actual.
            </div>
        </div>
    @endif

    <form id="formCorregirVenta" method="POST" action="{{ route('ventas.corregir.guardar', $venta->id) }}">
        @csrf
        <div id="inputsOcultosCorreccion"></div>

        <div class="row g-3">
            {{-- COLUMNA IZQUIERDA: ÍTEMS DE LA VENTA Y CATÁLOGO PARA AGREGAR --}}
            <div class="col-lg-8">
                {{-- 1. DETALLE EDITABLE DE LA VENTA --}}
                <div class="card mb-3 overflow-hidden">
                    <div class="card-header bg-white py-2.5 px-3 border-bottom d-flex justify-content-between align-items-center flex-wrap gap-2">
                        <span class="fw-bold text-dark">
                            <i class="bi bi-list-check text-primary me-1"></i> Productos en esta Venta
                        </span>
                        <span class="small text-muted">
                            <span class="badge badge-diff-neutral me-1">Sin cambios</span> = 0 movimientos en Kardex
                        </span>
                    </div>
                    <div class="table-responsive">
                        <table class="table align-middle m-0" id="tablaItemsCorregir">
                            <thead class="table-light" style="font-size:0.75rem; text-transform:uppercase;">
                                <tr>
                                    <th class="ps-3" style="min-width:170px;">Producto</th>
                                    <th style="min-width:110px;">Unidad</th>
                                    <th style="min-width:142px;" class="text-center">Cantidad</th>
                                    <th style="min-width:112px;">Precio ({{ $sim }})</th>
                                    <th style="min-width:104px;" class="text-end">Subtotal</th>
                                    <th style="min-width:118px;" class="text-center">Stock / Kardex</th>
                                    <th style="width:46px;" class="pe-3"></th>
                                </tr>
                            </thead>
                            <tbody id="tbodyItemsCorreccion"></tbody>
                        </table>
                    </div>
                </div>

                {{-- 2. AGREGAR PRODUCTO ADICIONAL DEL CATÁLOGO --}}
                <div class="card overflow-hidden">
                    <div class="card-header bg-white py-2.5 px-3 border-bottom d-flex flex-wrap justify-content-between align-items-center gap-2">
                        <span class="fw-bold text-dark">
                            <i class="bi bi-plus-circle-fill text-success me-1"></i> Agregar / Cambiar por otro Producto del Catálogo
                        </span>
                        <div class="input-group input-group-sm" style="max-width: 300px;">
                            <span class="input-group-text bg-light border-end-0"><i class="bi bi-search text-muted"></i></span>
                            <input type="text" id="buscarProdCatalogo" class="form-control border-start-0 bg-light" placeholder="Buscar código, nombre o marca...">
                        </div>
                    </div>
                    <div class="table-responsive corregir-catalog-scroll">
                        <table class="table table-sm align-middle m-0">
                            <thead class="table-light sticky-top" style="font-size:0.75rem; text-transform:uppercase;">
                                <tr>
                                    <th class="ps-3">Código / Producto</th>
                                    <th>Marca</th>
                                    <th class="text-center">Stock Disp.</th>
                                    <th class="text-end">Precio</th>
                                    <th class="text-end pe-3" style="width:105px;">Acción</th>
                                </tr>
                            </thead>
                            <tbody id="tbodyCatalogoCorreccion">
                                @foreach($productos as $p)
                                @php
                                    $stockTienda = intval($p->stock ?? 0);
                                    $uPrev = intval($unidadesOriginalesPorProd[$p->id] ?? 0);
                                    $stockMaxProd = $stockTienda + $uPrev;
                                    $uBase = optional($p->unidad)->nombre ?? 'Pieza';
                                    $uSec  = optional($p->unidadSecundaria)->nombre;
                                    $fSec  = max(1, floatval($p->factor_conversion ?? 1));
                                    $pVBase = floatval($p->precio_venta ?? 0);
                                    $pCBase = ($p->precio_cliente !== null && floatval($p->precio_cliente) > 0) ? floatval($p->precio_cliente) : $pVBase;
                                    $pVSec  = floatval($p->precio_venta_secundario ?? 0);
                                    $pCSec  = ($p->precio_cliente_secundario !== null && floatval($p->precio_cliente_secundario) > 0) ? floatval($p->precio_cliente_secundario) : $pVSec;
                                    $marcaNom = optional($p->marca)->nombre ?? '—';
                                @endphp
                                <tr class="corregir-prod-row fila-catalogo-corr"
                                    data-search="{{ strtolower(($p->codigo ?? '') . ' ' . $p->nombre . ' ' . $marcaNom) }}">
                                    <td class="ps-3">
                                        <span class="badge bg-light text-dark border font-monospace me-1" style="font-size:0.72rem;">{{ $p->codigo }}</span>
                                        <span class="fw-bold text-dark small">{{ $p->nombre }}</span>
                                    </td>
                                    <td class="small text-muted">{{ $marcaNom }}</td>
                                    <td class="text-center">
                                        <span class="badge {{ $stockMaxProd > 0 ? 'bg-success-subtle text-success' : 'bg-danger-subtle text-danger' }} border" style="font-size:0.75rem;">
                                            {{ $stockTienda }} u. @if($uPrev > 0) <small>(+{{ $uPrev }} nota)</small> @endif
                                        </span>
                                    </td>
                                    <td class="text-end small fw-bold text-success">{{ $sim }} {{ number_format($pVBase, 2) }}</td>
                                    <td class="text-end pe-3">
                                        <button type="button"
                                                class="btn btn-xs btn-outline-primary fw-bold px-2.5 py-1 btn-add-prod-corr"
                                                data-id="{{ $p->id }}"
                                                data-codigo="{{ $p->codigo }}"
                                                data-nombre="{{ $p->nombre }}"
                                                data-marca="{{ $marcaNom }}"
                                                data-stock-max="{{ $stockMaxProd }}"
                                                data-tiene-sec="{{ !empty($p->id_unidad_secundaria) ? '1' : '0' }}"
                                                data-u-base="{{ $uBase }}"
                                                data-u-sec="{{ $uSec ?? 'Paquete' }}"
                                                data-f-sec="{{ $fSec }}"
                                                data-pv-base="{{ $pVBase }}"
                                                data-pc-base="{{ $pCBase }}"
                                                data-pv-sec="{{ $pVSec }}"
                                                data-pc-sec="{{ $pCSec }}"
                                                {{ $stockMaxProd <= 0 ? 'disabled' : '' }}>
                                            <i class="bi bi-plus-lg"></i> Agregar
                                        </button>
                                    </td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            {{-- COLUMNA DERECHA: DATOS GENERALES, RESOLUCIÓN DE CAJA, MOTIVO Y GUARDADO --}}
            <div class="col-lg-4">
                <div class="card p-3 mb-3">
                    <h6 class="fw-bold text-dark border-bottom pb-2 mb-3">
                        <i class="bi bi-sliders2 text-primary me-1"></i> Datos de la Venta
                    </h6>

                    {{-- Nº Nota --}}
                    <div class="mb-2.5">
                        <label class="form-label fw-bold small text-dark mb-1">Nº de Nota / Comprobante</label>
                        @if($venta->tipo_documento === 'T')
                            <input type="text" name="numero_nota" class="form-control form-control-sm fw-bold"
                                   value="{{ old('numero_nota', $venta->numero_nota) }}"
                                   placeholder="Ej. 650">
                        @else
                            <input type="text" class="form-control form-control-sm bg-light fw-bold" value="{{ $venta->numero_identificador }}" readonly>
                            <small class="text-muted">Las series electrónicas mantienen su correlativo.</small>
                        @endif
                    </div>

                    {{-- Lista de Precios --}}
                    <div class="mb-2.5">
                        <label class="form-label fw-bold small text-dark mb-1">Lista de Precios (al agregar ítems)</label>
                        <select name="tipo_tarifa" id="selectTarifaCorr" class="form-select form-select-sm fw-semibold">
                            <option value="Ocasional" {{ old('tipo_tarifa', $venta->tipo_tarifa) === 'Ocasional' ? 'selected' : '' }}>Precio Venta (Ocasional)</option>
                            <option value="Regular" {{ old('tipo_tarifa', $venta->tipo_tarifa) === 'Regular' ? 'selected' : '' }}>Precio Cliente (Ferretería / Regular)</option>
                        </select>
                    </div>

                    {{-- Cliente --}}
                    <div class="mb-2.5">
                        <label class="form-label fw-bold small text-dark mb-1 d-flex justify-content-between">
                            <span>Cliente *</span>
                            @if(count($clientes) > 0)
                            <select id="selectClienteRapidoCorr" class="form-select form-select-sm d-inline-block w-auto py-0" style="font-size:0.75rem;">
                                <option value="">Elegir registrado...</option>
                                @foreach($clientes as $cli)
                                    <option value="{{ $cli->id }}" data-nombre="{{ $cli->nombre }}">{{ $cli->nombre }}</option>
                                @endforeach
                            </select>
                            @endif
                        </label>
                        <input type="hidden" name="id_cliente" id="inputIdClienteCorr" value="{{ old('id_cliente', $venta->id_cliente) }}">
                        <input type="text" name="cliente" id="inputClienteCorr" class="form-control form-control-sm fw-bold"
                               value="{{ old('cliente', $venta->cliente) }}" required>
                    </div>

                    {{-- Método de Pago --}}
                    <div class="mb-3">
                        <label class="form-label fw-bold small text-dark mb-1">Método de Pago *</label>
                        <div class="row g-1.5">
                            @foreach(['Efectivo' => ['bi-cash-coin', 'success'], 'QR' => ['bi-qr-code', 'primary'], 'Por Pagar' => ['bi-clock-history', 'warning']] as $met => [$ico, $col])
                                <div class="col-4">
                                    <input type="radio" class="btn-check" name="metodo_pago" id="metCorr_{{ str_replace(' ', '_', $met) }}"
                                           value="{{ $met }}" {{ old('metodo_pago', $venta->metodo_pago) === $met ? 'checked' : '' }}>
                                    <label class="btn btn-outline-{{ $col }} w-100 btn-sm fw-bold py-2 d-flex flex-column align-items-center"
                                           for="metCorr_{{ str_replace(' ', '_', $met) }}">
                                        <i class="bi {{ $ico }} fs-6"></i>
                                        <span style="font-size:0.75rem;">{{ $met }}</span>
                                    </label>
                                </div>
                            @endforeach
                        </div>
                    </div>

                    {{-- COMPARATIVA DE MONTOS --}}
                    <div class="p-3 rounded-3 bg-light border mb-3">
                        <div class="d-flex justify-content-between small text-muted mb-1">
                            <span>Total Anterior:</span>
                            <strong class="text-dark">{{ $sim }} {{ number_format($venta->total, 2) }}</strong>
                        </div>
                        <div class="d-flex justify-content-between small text-muted mb-1">
                            <span>Ya Pagado Anteriormente:</span>
                            <strong class="text-dark">{{ $sim }} {{ number_format($pagadoAnterior, 2) }}</strong>
                        </div>
                        <div class="d-flex justify-content-between align-items-center pt-2 mt-1 border-top">
                            <span class="fw-bold text-dark">Nuevo Total:</span>
                            <span class="fs-4 fw-bold text-success" id="txtNuevoTotalCorr">{{ $sim }} {{ number_format($venta->total, 2) }}</span>
                        </div>
                        <div class="d-flex justify-content-between align-items-center mt-1 small" id="filaDiferenciaCorr">
                            <span class="fw-semibold text-muted" id="lblDiferenciaCorr">Diferencia:</span>
                            <strong id="txtDiferenciaCorr">{{ $sim }} 0.00</strong>
                        </div>
                    </div>

                    {{-- PANEL RESOLUCIÓN DE CAJA (CUANDO ES DÍA ANTERIOR/CERRADO Y CAMBIA DINERO) --}}
                    <div id="panelResolucionCajaPasada" class="p-3 rounded-3 border border-warning bg-warning bg-opacity-10 mb-3" style="display:none;">
                        <div class="fw-bold text-dark small mb-2">
                            <i class="bi bi-cash-stack text-warning-emphasis me-1"></i> Resolución del Dinero (Venta de Día/Turno Anterior) *
                        </div>
                        <div class="list-group gap-2 mb-2">
                            <label class="list-group-item list-group-item-action rounded-3 border p-2 small cursor-pointer">
                                <div class="d-flex align-items-start gap-2">
                                    <input class="form-check-input mt-1" type="radio" name="resolucion_caja_pasada" id="resCajaHoy" value="ajuste_caja_hoy" {{ $arqueoActivo ? '' : 'disabled' }}>
                                    <div>
                                        <strong class="d-block text-dark">Hubo devolución o cobro físico de la diferencia hoy</strong>
                                        <small class="text-muted">Registra un movimiento de ajuste en la Gaveta de hoy ({{ $arqueoActivo ? 'Turno #' . $arqueoActivo->id : 'Requiere abrir Gaveta hoy' }}).</small>
                                    </div>
                                </div>
                            </label>
                            <label class="list-group-item list-group-item-action rounded-3 border p-2 small cursor-pointer">
                                <div class="d-flex align-items-start gap-2">
                                    <input class="form-check-input mt-1" type="radio" name="resolucion_caja_pasada" id="resSoloDig" value="solo_digitacion" checked>
                                    <div>
                                        <strong class="d-block text-dark">Fue solo error de digitación (hoy no entra ni sale dinero)</strong>
                                        <small class="text-muted">Actualiza la venta y reportes sin tocar el arqueo pasado ni la caja de hoy.</small>
                                    </div>
                                </div>
                            </label>
                        </div>

                        <div id="boxMetodoDifPasada" class="mt-2 pt-2 border-top border-warning-subtle" style="display:none;">
                            <label class="form-label fw-bold small text-dark mb-1">Método del movimiento de hoy:</label>
                            <div class="btn-group btn-group-sm w-100" role="group">
                                <input type="radio" class="btn-check" name="metodo_diferencia" id="metDifEf" value="Efectivo" {{ $metodoSugerido !== 'QR' ? 'checked' : '' }}>
                                <label class="btn btn-outline-success fw-bold" for="metDifEf"><i class="bi bi-cash me-1"></i>Efectivo</label>
                                <input type="radio" class="btn-check" name="metodo_diferencia" id="metDifQr" value="QR" {{ $metodoSugerido === 'QR' ? 'checked' : '' }}>
                                <label class="btn btn-outline-primary fw-bold" for="metDifQr"><i class="bi bi-qr-code me-1"></i>QR</label>
                            </div>
                        </div>
                    </div>

                    {{-- MÉTODO PARA DIFERENCIA EN TURNO ABIERTO --}}
                    <div id="panelMetodoDifAbierto" class="p-2.5 rounded-3 border bg-light mb-3" style="display:none;">
                        <label class="form-label fw-bold small text-dark mb-1">Ajuste en Turno Actual (#{{ $arqueoActivo->id ?? '' }}) mediante:</label>
                        <div class="btn-group btn-group-sm w-100" role="group">
                            <input type="radio" class="btn-check" id="metAbEf" name="metodo_diferencia_abierto" value="Efectivo" {{ $metodoSugerido !== 'QR' ? 'checked' : '' }}>
                            <label class="btn btn-outline-success fw-bold" for="metAbEf"><i class="bi bi-cash me-1"></i>Efectivo</label>
                            <input type="radio" class="btn-check" id="metAbQr" name="metodo_diferencia_abierto" value="QR" {{ $metodoSugerido === 'QR' ? 'checked' : '' }}>
                            <label class="btn btn-outline-primary fw-bold" for="metAbQr"><i class="bi bi-qr-code me-1"></i>QR</label>
                        </div>
                    </div>

                    {{-- MOTIVO OBLIGATORIO --}}
                    <div class="mb-3">
                        <label class="form-label fw-bold small text-dark text-uppercase mb-1">Motivo de Corrección *</label>
                        <div class="d-flex flex-wrap gap-1 mb-2">
                            <button type="button" class="btn-motivo-corr" onclick="ponerMotivoCorr('Devolución parcial del cliente')">Devolución parcial</button>
                            <button type="button" class="btn-motivo-corr" onclick="ponerMotivoCorr('Error en cantidad o producto')">Error producto/cant.</button>
                            <button type="button" class="btn-motivo-corr" onclick="ponerMotivoCorr('Error de digitación en precio o monto')">Error precio</button>
                            <button type="button" class="btn-motivo-corr" onclick="ponerMotivoCorr('Corrección de método de pago o cliente')">Método / Cliente</button>
                        </div>
                        <textarea name="motivo_correccion" id="inputMotivoCorr" rows="2" class="form-control form-control-sm"
                                  placeholder="Describe por qué se corrige esta venta..." required minlength="3">{{ old('motivo_correccion') }}</textarea>
                    </div>

                    <button type="submit" class="btn btn-primary w-100 fw-bold py-2.5 shadow-sm" id="btnGuardarCorreccion">
                        <i class="bi bi-check2-circle me-1"></i> Confirmar y Guardar Corrección
                    </button>
                </div>
            </div>
        </div>
    </form>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const monedaSim = @json($sim);
    const ES_DIA_ANTERIOR_CERRADO = {{ $esDiaAnteriorOCerrado ? 'true' : 'false' }};
    const ES_TURNO_ABIERTO = {{ $esTurnoAbierto ? 'true' : 'false' }};
    const METODO_ANTERIOR = @json($venta->metodo_pago ?: 'Efectivo');
    const PAGADO_ANTERIOR = {{ round($pagadoAnterior, 2) }};
    const STOCK_BASE_MAP = @json($productos->mapWithKeys(fn($p) => [$p->id => intval($p->stock ?? 0)]));
    const UNID_ORIG_MAP = @json($unidadesOriginalesPorProd);

    let items = @json($itemsIniciales);

    const tbodyItems = document.getElementById('tbodyItemsCorreccion');
    const txtNuevoTotal = document.getElementById('txtNuevoTotalCorr');
    const lblDif = document.getElementById('lblDiferenciaCorr');
    const txtDif = document.getElementById('txtDiferenciaCorr');
    const panelPasada = document.getElementById('panelResolucionCajaPasada');
    const panelAbierto = document.getElementById('panelMetodoDifAbierto');
    const boxMetodoDifPas = document.getElementById('boxMetodoDifPasada');
    const resCajaHoy = document.getElementById('resCajaHoy');
    const resSoloDig = document.getElementById('resSoloDig');

    function esc(s) {
        return String(s ?? '').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
    }

    window.ponerMotivoCorr = function(txt) {
        const el = document.getElementById('inputMotivoCorr');
        if (el) { el.value = txt; el.focus(); }
    };

    function getStockMaxTotal(idProd) {
        return Number(STOCK_BASE_MAP[idProd] || 0) + Number(UNID_ORIG_MAP[idProd] || 0);
    }

    function calcularUnidadesActualesProducto(idProd) {
        return items.filter(i => Number(i.id) === Number(idProd))
            .reduce((acc, i) => acc + Math.ceil(Number(i.cantidad) * Number(i.factorConversion || 1)), 0);
    }

    function renderItems() {
        if (!tbodyItems) return;
        if (items.length === 0) {
            tbodyItems.innerHTML = '<tr><td colspan="7" class="text-center py-4 text-muted">La venta quedó vacía. Agrega al menos un producto o usa Anular si se canceló por completo.</td></tr>';
            actualizarTotales();
            return;
        }

        tbodyItems.innerHTML = items.map((it, idx) => {
            const sub = (Number(it.cantidad) * Number(it.precio)).toFixed(2);
            const uOrig = Number(UNID_ORIG_MAP[it.id] || 0);
            const uAhoraTotal = calcularUnidadesActualesProducto(it.id);
            const diffU = uAhoraTotal - uOrig;
            let badgeKardex = '<span class="badge badge-diff-neutral" style="font-size:0.7rem;">Sin cambios</span>';
            if (diffU > 0) badgeKardex = `<span class="badge badge-diff-up" style="font-size:0.7rem;">-${diffU} u. stock</span>`;
            else if (diffU < 0) badgeKardex = `<span class="badge badge-diff-down" style="font-size:0.7rem;">+${Math.abs(diffU)} u. devueltas</span>`;

            let unitHtml = `<span class="badge bg-light text-dark border">${esc(it.unidadMedida)}</span>`;
            if (it.tieneSecundaria) {
                unitHtml = `
                    <select class="form-select form-select-sm fw-semibold sel-unidad-corr" data-idx="${idx}" style="font-size:0.78rem;">
                        <option value="base" ${it.tipoUnidad === 'base' ? 'selected' : ''}>${esc(it.unidadBase)} (x1)</option>
                        <option value="secundaria" ${it.tipoUnidad === 'secundaria' ? 'selected' : ''}>${esc(it.unidadSecundaria)} (x${it.factorSecundaria})</option>
                    </select>`;
            }

            return `
                <tr>
                    <td class="ps-3">
                        <div class="fw-bold text-dark small">${esc(it.nombre)}</div>
                        <span class="badge bg-light text-secondary border font-monospace" style="font-size:0.7rem;">${esc(it.codigo)}</span>
                    </td>
                    <td>${unitHtml}</td>
                    <td class="text-center">
                        <div class="input-group input-group-sm qty-group-corr">
                            <button type="button" class="btn btn-outline-secondary btn-step-corr" data-idx="${idx}" data-step="-1">-</button>
                            <input type="number" step="1" min="1" class="form-control text-center fw-bold inp-cant-corr" data-idx="${idx}" value="${Number(it.cantidad)}">
                            <button type="button" class="btn btn-outline-secondary btn-step-corr" data-idx="${idx}" data-step="1">+</button>
                        </div>
                    </td>
                    <td>
                        <input type="number" step="0.01" min="0" class="form-control form-control-sm fw-bold inp-precio-corr" data-idx="${idx}" value="${Number(it.precio).toFixed(2)}">
                    </td>
                    <td class="text-end fw-bold text-success small subtotal-corr-cell">${monedaSim} ${sub}</td>
                    <td class="text-center">${badgeKardex}</td>
                    <td class="pe-3 text-end">
                        <button type="button" class="btn btn-xs btn-outline-danger btn-del-corr" data-idx="${idx}" title="Quitar ítem">
                            <i class="bi bi-trash3"></i>
                        </button>
                    </td>
                </tr>`;
        }).join('');

        bindEventosTabla();
        actualizarTotales();
    }

    function bindEventosTabla() {
        tbodyItems.querySelectorAll('.sel-unidad-corr').forEach(sel => {
            sel.addEventListener('change', function() {
                const idx = Number(this.dataset.idx);
                const it = items[idx];
                const tarifa = document.getElementById('selectTarifaCorr')?.value || 'Ocasional';
                if (this.value === 'secundaria') {
                    it.tipoUnidad = 'secundaria';
                    it.unidadMedida = it.unidadSecundaria;
                    it.factorConversion = Number(it.factorSecundaria || 1);
                    it.precio = tarifa === 'Regular' ? Number(it.precioClienteSecundario) : Number(it.precioVentaSecundario);
                } else {
                    it.tipoUnidad = 'base';
                    it.unidadMedida = it.unidadBase;
                    it.factorConversion = 1;
                    it.precio = tarifa === 'Regular' ? Number(it.precioClienteBase) : Number(it.precioVentaBase);
                }
                const maxTotal = getStockMaxTotal(it.id);
                if (calcularUnidadesActualesProducto(it.id) > maxTotal) {
                    const maxItems = Math.max(1, Math.floor(maxTotal / it.factorConversion));
                    it.cantidad = maxItems;
                }
                renderItems();
            });
        });

        tbodyItems.querySelectorAll('.btn-step-corr').forEach(btn => {
            btn.addEventListener('click', function() {
                const idx = Number(this.dataset.idx);
                const step = Number(this.dataset.step);
                const nueva = Math.max(1, Number(items[idx].cantidad) + step);
                cambiarCantidad(idx, nueva);
            });
        });

        tbodyItems.querySelectorAll('.inp-cant-corr').forEach(inp => {
            inp.addEventListener('change', function() {
                const idx = Number(this.dataset.idx);
                const val = Math.max(1, parseFloat(this.value) || 1);
                cambiarCantidad(idx, val);
            });
        });

        tbodyItems.querySelectorAll('.inp-precio-corr').forEach(inp => {
            inp.addEventListener('input', function() {
                const idx = Number(this.dataset.idx);
                const val = Math.max(0, parseFloat(this.value) || 0);
                items[idx].precio = val;
                const subCell = this.closest('tr')?.querySelector('.subtotal-corr-cell');
                if (subCell) {
                    subCell.textContent = `${monedaSim} ${(Number(items[idx].cantidad) * val).toFixed(2)}`;
                }
                actualizarTotales();
            });
        });

        tbodyItems.querySelectorAll('.btn-del-corr').forEach(btn => {
            btn.addEventListener('click', function() {
                const idx = Number(this.dataset.idx);
                items.splice(idx, 1);
                renderItems();
            });
        });
    }

    function cambiarCantidad(idx, nuevaCant) {
        const it = items[idx];
        const prev = it.cantidad;
        it.cantidad = nuevaCant;
        const maxTotal = getStockMaxTotal(it.id);
        const uAct = calcularUnidadesActualesProducto(it.id);
        if (uAct > maxTotal) {
            alert(`Stock insuficiente para '${it.nombre}'. Máximo disponible considerando esta nota: ${maxTotal} u.`);
            it.cantidad = prev;
        }
        renderItems();
    }

    function actualizarTotales() {
        const nuevoTotal = Math.round(items.reduce((s, it) => s + (Number(it.cantidad) * Number(it.precio)), 0) * 100) / 100;
        if (txtNuevoTotal) txtNuevoTotal.textContent = `${monedaSim} ${nuevoTotal.toFixed(2)}`;

        const metAct = document.querySelector('input[name="metodo_pago"]:checked')?.value || 'Efectivo';
        let nuevoPagado = nuevoTotal;
        let nuevoSaldo = 0;

        if (metAct === 'Por Pagar') {
            if (METODO_ANTERIOR !== 'Por Pagar') {
                nuevoPagado = 0;
                nuevoSaldo = nuevoTotal;
            } else {
                nuevoPagado = Math.min(PAGADO_ANTERIOR, nuevoTotal);
                nuevoSaldo = Math.max(0, Math.round((nuevoTotal - nuevoPagado) * 100) / 100);
            }
        }

        const difDinero = Math.round((nuevoPagado - PAGADO_ANTERIOR) * 100) / 100;

        if (metAct === 'Por Pagar' && METODO_ANTERIOR === 'Por Pagar' && difDinero === 0) {
            lblDif.textContent = 'Nuevo Saldo Pendiente:';
            txtDif.textContent = `${monedaSim} ${nuevoSaldo.toFixed(2)}`;
            txtDif.className = 'text-warning-emphasis fw-bold';
        } else if (Math.abs(difDinero) < 0.01) {
            lblDif.textContent = 'Diferencia en Caja:';
            txtDif.textContent = `${monedaSim} 0.00`;
            txtDif.className = 'text-muted fw-bold';
        } else if (difDinero > 0) {
            lblDif.textContent = 'Diferencia a Cobrar:';
            txtDif.textContent = `+${monedaSim} ${difDinero.toFixed(2)}`;
            txtDif.className = 'text-danger fw-bold';
        } else {
            lblDif.textContent = 'Diferencia a Devolver:';
            txtDif.textContent = `-${monedaSim} ${Math.abs(difDinero).toFixed(2)}`;
            txtDif.className = 'text-success fw-bold';
        }

        const hayDifDinero = Math.abs(difDinero) >= 0.01;
        if (panelPasada) panelPasada.style.display = (ES_DIA_ANTERIOR_CERRADO && hayDifDinero) ? 'block' : 'none';
        if (panelAbierto) panelAbierto.style.display = (ES_TURNO_ABIERTO && hayDifDinero) ? 'block' : 'none';
        if (boxMetodoDifPas) boxMetodoDifPas.style.display = (resCajaHoy && resCajaHoy.checked) ? 'block' : 'none';
    }

    // Eventos externos
    document.querySelectorAll('input[name="metodo_pago"]').forEach(r => r.addEventListener('change', actualizarTotales));
    if (resCajaHoy) resCajaHoy.addEventListener('change', actualizarTotales);
    if (resSoloDig) resSoloDig.addEventListener('change', actualizarTotales);

    const selCliRap = document.getElementById('selectClienteRapidoCorr');
    if (selCliRap) {
        selCliRap.addEventListener('change', function() {
            const opt = this.options[this.selectedIndex];
            if (this.value) {
                document.getElementById('inputIdClienteCorr').value = this.value;
                document.getElementById('inputClienteCorr').value = opt.dataset.nombre || '';
            }
        });
    }
    const inpCli = document.getElementById('inputClienteCorr');
    if (inpCli) {
        inpCli.addEventListener('input', function() {
            // Limpiar id_cliente si teclea un nombre distinto manualmente
            const sel = document.getElementById('selectClienteRapidoCorr');
            if (sel && sel.selectedIndex > 0 && sel.options[sel.selectedIndex].dataset.nombre !== this.value.trim()) {
                document.getElementById('inputIdClienteCorr').value = '';
                sel.value = '';
            }
        });
    }

    // Buscador de catálogo
    const buscCat = document.getElementById('buscarProdCatalogo');
    if (buscCat) {
        buscCat.addEventListener('input', function() {
            const q = this.value.trim().toLowerCase();
            document.querySelectorAll('.fila-catalogo-corr').forEach(tr => {
                tr.style.display = (!q || (tr.dataset.search || '').includes(q)) ? '' : 'none';
            });
        });
    }

    // Botón + Agregar producto
    document.querySelectorAll('.btn-add-prod-corr').forEach(btn => {
        btn.addEventListener('click', function() {
            const pid = Number(this.dataset.id);
            const tarifa = document.getElementById('selectTarifaCorr')?.value || 'Ocasional';
            const maxTotal = Number(this.dataset.stockMax || 0);
            if (calcularUnidadesActualesProducto(pid) + 1 > maxTotal) {
                alert(`No hay más stock disponible para '${this.dataset.nombre}' (máx ${maxTotal} u.).`);
                return;
            }
            const existingIdx = items.findIndex(i => Number(i.id) === pid && i.tipoUnidad === 'base');
            if (existingIdx >= 0) {
                items[existingIdx].cantidad = Number(items[existingIdx].cantidad) + 1;
            } else {
                const pBase = tarifa === 'Regular' ? Number(this.dataset.pcBase) : Number(this.dataset.pvBase);
                items.push({
                    id: pid,
                    codigo: this.dataset.codigo || '',
                    nombre: this.dataset.nombre || '',
                    marca: this.dataset.marca || '',
                    tipoUnidad: 'base',
                    unidadMedida: this.dataset.uBase || 'Pieza',
                    factorConversion: 1,
                    tieneSecundaria: this.dataset.tieneSec === '1',
                    unidadBase: this.dataset.uBase || 'Pieza',
                    unidadSecundaria: this.dataset.uSec || 'Paquete',
                    factorSecundaria: Number(this.dataset.fSec || 1),
                    precioVentaBase: Number(this.dataset.pvBase || 0),
                    precioClienteBase: Number(this.dataset.pcBase || 0),
                    precioVentaSecundario: Number(this.dataset.pvSec || 0),
                    precioClienteSecundario: Number(this.dataset.pcSec || 0),
                    precio: pBase,
                    cantidad: 1,
                });
            }
            renderItems();
        });
    });

    // Envío atómico sin doble clic
    const formCorr = document.getElementById('formCorregirVenta');
    const btnGuardar = document.getElementById('btnGuardarCorreccion');
    if (formCorr) {
        formCorr.addEventListener('submit', function(e) {
            if (items.length === 0) {
                e.preventDefault();
                alert('La venta debe tener al menos 1 producto.');
                return;
            }
            const container = document.getElementById('inputsOcultosCorreccion');
            let html = '';
            items.forEach((it, idx) => {
                html += `<input type="hidden" name="productos[${idx}][id]" value="${it.id}">`;
                html += `<input type="hidden" name="productos[${idx}][cantidad]" value="${it.cantidad}">`;
                html += `<input type="hidden" name="productos[${idx}][precio]" value="${it.precio}">`;
                html += `<input type="hidden" name="productos[${idx}][unidad_medida]" value="${esc(it.unidadMedida)}">`;
                html += `<input type="hidden" name="productos[${idx}][factor_conversion]" value="${it.factorConversion || 1}">`;
            });
            // Si estamos en turno abierto y hay radio seleccionado en metodo_diferencia_abierto, enviarlo como metodo_diferencia
            if (ES_TURNO_ABIERTO) {
                const metAb = document.querySelector('input[name="metodo_diferencia_abierto"]:checked')?.value;
                if (metAb) {
                    html += `<input type="hidden" name="metodo_diferencia" value="${esc(metAb)}">`;
                }
            }
            container.innerHTML = html;

            if (btnGuardar) {
                btnGuardar.disabled = true;
                btnGuardar.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Guardando corrección...';
            }
        });
    }

    renderItems();
});
</script>
@endsection
