@extends('layouts.app')

@section('content')
<style>
    .guia-hero-badge {
        font-size: 0.78125rem;
        font-weight: 700;
        border-radius: 999px;
        padding: 4px 12px;
    }
    .guia-nav-sticky {
        position: sticky;
        top: 16px;
        max-height: calc(100vh - 36px);
        overflow-y: auto;
    }
    .guia-nav-sticky::-webkit-scrollbar { width: 5px; }
    .guia-nav-sticky::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 4px; }

    .guia-toc-link {
        display: flex;
        align-items: center;
        gap: 9px;
        padding: 8px 11px;
        border-radius: 10px;
        color: #334155;
        font-size: 0.875rem;
        font-weight: 600;
        text-decoration: none;
        transition: all 0.15s ease;
        border: 1px solid transparent;
    }
    .guia-toc-link:hover {
        background: #f0f9ff;
        color: #0369a1;
        border-color: #bae6fd;
    }
    .guia-toc-link i {
        color: #0284c7;
        font-size: 1rem;
        flex-shrink: 0;
    }

    .guia-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 16px;
        box-shadow: 0 4px 18px -2px rgba(15, 23, 42, 0.04);
        overflow: hidden;
    }
    .guia-card-header {
        background: #f8fafc;
        border-bottom: 1px solid #e2e8f0;
        padding: 18px 22px;
    }
    .guia-step-num {
        width: 28px;
        height: 28px;
        border-radius: 8px;
        background: #e0f2fe;
        color: #0369a1;
        font-weight: 800;
        font-size: 0.875rem;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }
    .guia-box-do {
        background: #f0fdf4;
        border: 1px solid #bbf7d0;
        border-radius: 12px;
        padding: 16px 18px;
        height: 100%;
    }
    .guia-box-dont {
        background: #fef2f2;
        border: 1px solid #fecaca;
        border-radius: 12px;
        padding: 16px 18px;
        height: 100%;
    }
    .guia-corner-item {
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        padding: 10px 13px;
        height: 100%;
    }
    .guia-filter-btn {
        border-radius: 999px;
        font-size: 0.875rem;
        font-weight: 600;
        padding: 6px 15px;
    }
    .guia-highlight {
        background: #fef3c7;
        color: #92400e;
        padding: 0 3px;
        border-radius: 4px;
    }
</style>

<div class="container-fluid px-1 px-md-2 py-2">

    <!-- ENCABEZADO -->
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div class="d-flex align-items-center">
            <div class="bg-primary bg-opacity-10 p-3 rounded-3 me-3 text-primary flex-shrink-0">
                <i class="bi bi-book-half fs-2"></i>
            </div>
            <div>
                <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                    <span class="guia-hero-badge bg-primary-subtle text-primary border border-primary-subtle">
                        <i class="bi bi-stars me-1"></i> Centro de Ayuda Oficial
                    </span>
                    <span class="guia-hero-badge bg-light text-dark border">
                        Operación: {{ $paisOperacion === 'PE' ? 'Perú' : 'Bolivia' }} ({{ $monedaSimbolo }})
                    </span>
                    <span class="guia-hero-badge bg-light text-dark border">
                        SUNAT: {{ $configFiscal->sunat_entorno ?? 'SIMULADO' }}
                    </span>
                </div>
                <h3 class="fw-bold text-dark mb-0">Guía y Ayuda al Usuario</h3>
                <p class="text-muted mb-0">
                    Manual operativo completo de cada módulo del sistema: cómo funciona, qué hacer, qué evitar y cómo resolver problemas.
                </p>
            </div>
        </div>

        <div class="d-flex flex-wrap gap-2">
            <a href="#emergencias" class="btn btn-outline-primary fw-bold shadow-xs px-3 py-2 rounded-3">
                <i class="bi bi-life-preserver me-1"></i> Solucionar Problemas
            </a>
            <a href="#rutinas" class="btn btn-primary fw-bold shadow-sm px-3 py-2 rounded-3">
                <i class="bi bi-list-check me-1"></i> Rutina Diaria y Cierre
            </a>
        </div>
    </div>

    <!-- BUSCADOR Y FILTROS DE CATEGORÍA -->
    <div class="card border shadow-xs rounded-4 p-3 mb-4 bg-white">
        <div class="row g-3 align-items-center">
            <div class="col-12 col-lg-5">
                <div class="input-group">
                    <span class="input-group-text bg-light border-end-0 text-primary"><i class="bi bi-search"></i></span>
                    <input type="text" id="guiaBuscador" class="form-control border-start-0 bg-light fw-semibold"
                           placeholder="Buscar módulo, botón, error o palabra clave (ej. planilla, boleta, caja chica, anular)...">
                    <button type="button" class="btn btn-outline-secondary d-none" id="btnLimpiarBusquedaGuia" onclick="limpiarBusquedaGuia()">
                        <i class="bi bi-x-lg"></i>
                    </button>
                </div>
            </div>
            <div class="col-12 col-lg-7 d-flex flex-wrap gap-2 align-items-center justify-content-lg-end">
                <button type="button" class="btn guia-filter-btn btn-primary active" data-cat="todas" onclick="filtrarCategoriaGuia('todas', this)">
                    Todos (14)
                </button>
                <button type="button" class="btn guia-filter-btn btn-light border text-dark" data-cat="Operación Diaria" onclick="filtrarCategoriaGuia('Operación Diaria', this)">
                    Operación Diaria
                </button>
                <button type="button" class="btn guia-filter-btn btn-light border text-dark" data-cat="Comercial y Facturación" onclick="filtrarCategoriaGuia('Comercial y Facturación', this)">
                    Comercial y Facturación
                </button>
                <button type="button" class="btn guia-filter-btn btn-light border text-dark" data-cat="Caja y Finanzas" onclick="filtrarCategoriaGuia('Caja y Finanzas', this)">
                    Caja y Finanzas
                </button>
                <button type="button" class="btn guia-filter-btn btn-light border text-dark" data-cat="Control y Administración" onclick="filtrarCategoriaGuia('Control y Administración', this)">
                    RRHH y Admin
                </button>
            </div>
        </div>
        <div class="mt-2 d-flex flex-wrap justify-content-between align-items-center gap-2">
            <small class="text-muted">
                <i class="bi bi-person-badge me-1 text-primary"></i>
                Tu sesión actual ({{ $usuario->name ?? 'Usuario' }} &bull; <strong>{{ ($usuario->rol ?? '') === 'admin' ? 'Administrador' : 'Personalizado / Cajero' }}</strong>) muestra en cada tarjeta si tienes acceso directo al módulo.
            </small>
            <small class="fw-bold text-primary" id="contadorModulosGuia">Mostrando {{ count($modulosGuia) }} de {{ count($modulosGuia) }} módulos</small>
        </div>
    </div>

    <div class="row g-4">
        <!-- ÍNDICE LATERAL (DESKTOP) -->
        <div class="col-lg-3 d-none d-lg-block">
            <div class="guia-nav-sticky bg-white border rounded-4 p-3 shadow-xs">
                <div class="fw-bold text-uppercase text-muted px-2 mb-2" style="font-size: 0.78125rem; letter-spacing: 0.8px;">
                    Índice del Sistema
                </div>
                <div class="d-flex flex-column gap-1">
                    <a href="#rutinas" class="guia-toc-link">
                        <i class="bi bi-list-check"></i><span>Rutinas Clave</span>
                    </a>
                    <a href="#emergencias" class="guia-toc-link">
                        <i class="bi bi-life-preserver"></i><span>Solucionador Rápido</span>
                    </a>
                    <hr class="my-2">
                    @foreach($modulosGuia as $m)
                        <a href="#mod-{{ $m['id'] }}" class="guia-toc-link toc-item" data-cat="{{ $m['categoria'] }}" data-mod="{{ $m['id'] }}">
                            <i class="bi {{ $m['icono'] }}"></i>
                            <span class="text-truncate">{{ $m['titulo'] }}</span>
                        </a>
                    @endforeach
                </div>
            </div>
        </div>

        <!-- CONTENIDO PRINCIPAL -->
        <div class="col-12 col-lg-9">

            <!-- ACCESOS RÁPIDOS MÓVIL -->
            <div class="d-lg-none mb-3 d-flex gap-2 overflow-auto pb-1">
                @foreach($modulosGuia as $m)
                    <a href="#mod-{{ $m['id'] }}" class="btn btn-sm btn-light border text-nowrap fw-semibold">
                        <i class="bi {{ $m['icono'] }} text-primary me-1"></i>{{ $m['titulo'] }}
                    </a>
                @endforeach
            </div>

            <!-- RUTINAS CLAVE -->
            <div id="rutinas" class="row g-3 mb-4">
                @foreach($rutinasOperativas as $rutina)
                <div class="col-12 col-md-6">
                    <div class="guia-card h-100">
                        <div class="guia-card-header d-flex align-items-center gap-2 py-3">
                            <div class="bg-{{ $rutina['color'] }} bg-opacity-10 text-{{ $rutina['color'] }} p-2 rounded-3">
                                <i class="bi {{ $rutina['icono'] }} fs-5"></i>
                            </div>
                            <h5 class="fw-bold text-dark m-0" style="font-size: 1rem;">{{ $rutina['titulo'] }}</h5>
                        </div>
                        <div class="p-3">
                            <ul class="list-unstyled mb-0 d-flex flex-column gap-2">
                                @foreach($rutina['pasos'] as $rp)
                                    <li class="text-dark fw-medium" style="font-size: 0.875rem; line-height: 1.45;">
                                        <i class="bi bi-arrow-right-circle-fill text-{{ $rutina['color'] }} me-1.5"></i>{{ $rp }}
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    </div>
                </div>
                @endforeach
            </div>

            <!-- SOLUCIONADOR RÁPIDO DE EMERGENCIAS -->
            <div id="emergencias" class="guia-card mb-4">
                <div class="guia-card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <div class="d-flex align-items-center gap-2">
                        <div class="bg-warning bg-opacity-10 p-2 rounded-3" style="color: #b45309;">
                            <i class="bi bi-life-preserver fs-5"></i>
                        </div>
                        <div>
                            <h5 class="fw-bold text-dark m-0" style="font-size: 1.05rem;">¿Tienes un Problema Ahora? — Solucionador Rápido</h5>
                            <small class="text-muted">Respuestas inmediatas a los bloqueos y mensajes más frecuentes del sistema</small>
                        </div>
                    </div>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0" style="font-size: 0.875rem;">
                        <thead class="bg-light text-secondary text-uppercase fw-bold" style="font-size: 0.78125rem;">
                            <tr>
                                <th class="ps-3 py-2.5" style="width: 34%;">Qué está pasando</th>
                                <th style="width: 18%;">Módulo</th>
                                <th class="pe-3" style="width: 48%;">Qué debes hacer</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($emergencias as $em)
                            <tr>
                                <td class="ps-3 fw-bold text-dark">{{ $em['sintoma'] }}</td>
                                <td><span class="badge bg-primary-subtle text-primary border border-primary-subtle">{{ $em['modulo'] }}</span></td>
                                <td class="pe-3 text-dark">{{ $em['accion'] }}</td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- MENSAJE SIN RESULTADOS EN BÚSQUEDA -->
            <div id="guiaSinResultados" class="card border rounded-4 p-5 text-center bg-white mb-4 d-none">
                <i class="bi bi-search fs-1 text-muted opacity-50 mb-2"></i>
                <h5 class="fw-bold text-dark">No se encontraron coincidencias en el manual</h5>
                <p class="text-muted mb-3">Intenta con otra palabra clave (ej. venta, crédito, stock, sueldo, cierre) o limpia los filtros.</p>
                <div>
                    <button type="button" class="btn btn-primary fw-bold px-4" onclick="limpiarBusquedaGuia()">Ver Todos los Módulos</button>
                </div>
            </div>

            <!-- TARJETAS DETALLADAS DE CADA MÓDULO -->
            <div class="d-flex flex-column gap-4" id="contenedorModulosGuia">
                @foreach($modulosGuia as $mod)
                @php
                    $searchBlob = strtolower(
                        $mod['titulo'] . ' ' . $mod['subtitulo'] . ' ' . $mod['categoria'] . ' ' .
                        json_encode($mod['pasos'], JSON_UNESCAPED_UNICODE) . ' ' .
                        json_encode($mod['esquinas'], JSON_UNESCAPED_UNICODE) . ' ' .
                        json_encode($mod['si_hacer'], JSON_UNESCAPED_UNICODE) . ' ' .
                        json_encode($mod['no_hacer'], JSON_UNESCAPED_UNICODE) . ' ' .
                        json_encode($mod['problemas'], JSON_UNESCAPED_UNICODE)
                    );
                @endphp
                <section id="mod-{{ $mod['id'] }}"
                         class="guia-card modulo-guia-item"
                         data-cat="{{ $mod['categoria'] }}"
                         data-search="{{ e($searchBlob) }}">
                    <div class="guia-card-header d-flex flex-wrap justify-content-between align-items-center gap-3">
                        <div class="d-flex align-items-center gap-3">
                            <div class="bg-primary bg-opacity-10 text-primary p-2.5 rounded-3 flex-shrink-0">
                                <i class="bi {{ $mod['icono'] }} fs-4"></i>
                            </div>
                            <div>
                                <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle">{{ $mod['categoria'] }}</span>
                                    @if($mod['tiene_acceso'])
                                        <span class="badge bg-success-subtle text-success border border-success-subtle">
                                            <i class="bi bi-unlock-fill me-1"></i>Tienes acceso
                                        </span>
                                    @else
                                        <span class="badge bg-secondary-subtle text-secondary border">
                                            <i class="bi bi-lock-fill me-1"></i>Solo usuarios autorizados
                                        </span>
                                    @endif
                                </div>
                                <h4 class="fw-bold text-dark mb-0" style="font-size: 1.15rem;">{{ $mod['titulo'] }}</h4>
                                <div class="text-muted" style="font-size: 0.875rem;">{{ $mod['subtitulo'] }}</div>
                            </div>
                        </div>

                        @if($mod['tiene_acceso'])
                            <a href="{{ $mod['ruta'] }}" class="btn btn-outline-primary btn-sm fw-bold rounded-3 px-3 py-2 text-nowrap">
                                <i class="bi bi-box-arrow-up-right me-1"></i> Abrir Módulo
                            </a>
                        @endif
                    </div>

                    <div class="p-3 p-md-4">
                        <!-- 1. CÓMO FUNCIONA PASO A PASO -->
                        <div class="mb-4">
                            <h6 class="fw-bold text-uppercase text-muted mb-3" style="font-size: 0.78125rem; letter-spacing: 0.7px;">
                                <i class="bi bi-signpost-split-fill text-primary me-1"></i> Cómo Funciona Paso a Paso
                            </h6>
                            <div class="row g-2.5">
                                @foreach($mod['pasos'] as $idx => $paso)
                                <div class="col-12 col-md-6">
                                    <div class="d-flex align-items-start gap-2.5 p-2.5 rounded-3 border bg-white h-100">
                                        <span class="guia-step-num">{{ $idx + 1 }}</span>
                                        <div>
                                            <div class="fw-bold text-dark mb-0.5" style="font-size: 0.875rem;">{{ $paso['titulo'] }}</div>
                                            <div class="text-muted" style="font-size: 0.875rem; line-height: 1.45;">{{ $paso['detalle'] }}</div>
                                        </div>
                                    </div>
                                </div>
                                @endforeach
                            </div>
                        </div>

                        <!-- 2. CADA ESQUINA, BOTÓN Y SECCIÓN -->
                        <div class="mb-4">
                            <h6 class="fw-bold text-uppercase text-muted mb-2.5" style="font-size: 0.78125rem; letter-spacing: 0.7px;">
                                <i class="bi bi-grid-3x3-gap-fill text-primary me-1"></i> Botones, Pestañas y Zonas Clave
                            </h6>
                            <div class="row g-2">
                                @foreach($mod['esquinas'] as $esq)
                                <div class="col-12 col-md-6">
                                    <div class="guia-corner-item">
                                        <div class="fw-bold text-primary mb-0.5" style="font-size: 0.875rem;">{{ $esq['elemento'] }}</div>
                                        <div class="text-dark" style="font-size: 0.875rem; line-height: 1.4;">{{ $esq['funcion'] }}</div>
                                    </div>
                                </div>
                                @endforeach
                            </div>
                        </div>

                        <!-- 3. QUÉ SÍ HACER vs QUÉ NO HACER -->
                        <div class="row g-3 mb-4">
                            <div class="col-12 col-md-6">
                                <div class="guia-box-do">
                                    <h6 class="fw-bold mb-2.5 d-flex align-items-center" style="color: #15803d; font-size: 0.9375rem;">
                                        <i class="bi bi-check-circle-fill me-2"></i> Qué SÍ debes hacer
                                    </h6>
                                    <ul class="mb-0 ps-3 d-flex flex-column gap-2" style="color: #14532d; font-size: 0.875rem;">
                                        @foreach($mod['si_hacer'] as $si)
                                            <li>{{ $si }}</li>
                                        @endforeach
                                    </ul>
                                </div>
                            </div>
                            <div class="col-12 col-md-6">
                                <div class="guia-box-dont">
                                    <h6 class="fw-bold mb-2.5 d-flex align-items-center" style="color: #b91c1c; font-size: 0.9375rem;">
                                        <i class="bi bi-x-octagon-fill me-2"></i> Qué NO debes hacer
                                    </h6>
                                    <ul class="mb-0 ps-3 d-flex flex-column gap-2" style="color: #7f1d1d; font-size: 0.875rem;">
                                        @foreach($mod['no_hacer'] as $no)
                                            <li>{{ $no }}</li>
                                        @endforeach
                                    </ul>
                                </div>
                            </div>
                        </div>

                        <!-- 4. EN CASO DE PROBLEMAS — QUÉ HACER -->
                        <div>
                            <h6 class="fw-bold text-uppercase text-muted mb-2.5" style="font-size: 0.78125rem; letter-spacing: 0.7px;">
                                <i class="bi bi-wrench-adjustable-circle-fill me-1" style="color: #b45309;"></i> En Caso de Problemas — Qué Hacer
                            </h6>
                            <div class="table-responsive rounded-3 border">
                                <table class="table table-sm align-middle mb-0" style="font-size: 0.875rem;">
                                    <thead class="bg-light text-secondary fw-bold text-uppercase" style="font-size: 0.78125rem;">
                                        <tr>
                                            <th class="ps-3 py-2" style="width: 32%;">Problema o Mensaje</th>
                                            <th class="py-2" style="width: 32%;">Por qué ocurre</th>
                                            <th class="pe-3 py-2" style="width: 36%;">Cómo resolverlo</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($mod['problemas'] as $prob)
                                        <tr>
                                            <td class="ps-3 fw-bold text-dark">{{ $prob['problema'] }}</td>
                                            <td class="text-muted">{{ $prob['causa'] }}</td>
                                            <td class="pe-3 fw-medium" style="color: #0369a1;">{{ $prob['solucion'] }}</td>
                                        </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </section>
                @endforeach
            </div>

        </div>
    </div>
</div>

<script>
let categoriaGuiaActiva = 'todas';

function filtrarCategoriaGuia(categoria, btn) {
    categoriaGuiaActiva = categoria;
    document.querySelectorAll('.guia-filter-btn').forEach(b => {
        b.classList.remove('btn-primary', 'active');
        b.classList.add('btn-light', 'border', 'text-dark');
    });
    btn.classList.add('btn-primary', 'active');
    btn.classList.remove('btn-light', 'border', 'text-dark');
    aplicarFiltrosGuia();
}

function limpiarBusquedaGuia() {
    const inp = document.getElementById('guiaBuscador');
    if (inp) inp.value = '';
    categoriaGuiaActiva = 'todas';
    const primerBtn = document.querySelector('.guia-filter-btn[data-cat="todas"]');
    if (primerBtn) filtrarCategoriaGuia('todas', primerBtn);
}

function aplicarFiltrosGuia() {
    const q = (document.getElementById('guiaBuscador')?.value || '').toLowerCase().trim();
    const btnLimpiar = document.getElementById('btnLimpiarBusquedaGuia');
    if (btnLimpiar) btnLimpiar.classList.toggle('d-none', q.length === 0);

    const tarjetas = document.querySelectorAll('.modulo-guia-item');
    const tocItems = document.querySelectorAll('.toc-item');
    const ocultoPorFiltro = new Set();
    let visibles = 0;

    tarjetas.forEach(card => {
        const cat = card.getAttribute('data-cat') || '';
        const txt = card.getAttribute('data-search') || '';
        const id = card.id.replace('mod-', '');

        const okCat = (categoriaGuiaActiva === 'todas') || (cat === categoriaGuiaActiva);
        const okTxt = !q || txt.includes(q);

        if (okCat && okTxt) {
            card.classList.remove('d-none');
            visibles++;
        } else {
            card.classList.add('d-none');
            ocultoPorFiltro.add(id);
        }
    });

    tocItems.forEach(a => {
        const modId = a.getAttribute('data-mod');
        a.classList.toggle('d-none', ocultoPorFiltro.has(modId));
    });

    const contador = document.getElementById('contadorModulosGuia');
    if (contador) contador.textContent = `Mostrando ${visibles} de ${tarjetas.length} módulos`;

    const sinRes = document.getElementById('guiaSinResultados');
    if (sinRes) sinRes.classList.toggle('d-none', visibles > 0);
}

document.getElementById('guiaBuscador')?.addEventListener('input', aplicarFiltrosGuia);
</script>
@endsection
