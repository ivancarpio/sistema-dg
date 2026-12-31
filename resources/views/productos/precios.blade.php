@extends('layouts.app')

@section('content')
<div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
    <div>
        <h2 class="h3 fw-bold mb-1">Gestión de precios</h2>
        <p class="text-muted mb-0">Actualiza las tarifas del catálogo en {{ $moneda }}.</p>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <a href="{{ route('productos.index') }}" class="btn btn-outline-secondary">Volver a Productos</a>
        <a href="{{ route('productos.precios.historial') }}" class="btn btn-outline-primary"><i class="bi bi-clock-history me-1"></i>Bitácora</a>
    </div>
</div>
<div id="estadoPrecios" class="alert d-none" role="status"></div>
<div class="row g-3 mb-4">
    <div class="col-xl-7">
        <section class="card h-100 shadow-sm border-0 p-3 p-md-4">
            <h3 class="h5 fw-bold"><i class="bi bi-percent text-primary me-2"></i>Por porcentaje</h3>
            <p class="small text-muted">Usa un valor positivo para subir y uno negativo para bajar. Se ajustan las tarifas que ya tienen un precio mayor a cero.</p>
            <form class="form-precios" action="{{ route('productos.precios.previsualizar', 'porcentaje', false) }}" method="post">
                @csrf
                <div class="row g-2 mb-3">
                    <div class="col-sm-5">
                        <label for="porcentajePrecio" class="form-label">Variación (%)</label>
                        <input id="porcentajePrecio" class="form-control" type="number" name="porcentaje" min="-99.99" max="1000" step="0.01" placeholder="Ej. 5 o -5" required>
                    </div>
                    <div class="col-sm-7">
                        <label for="alcancePrecio" class="form-label">Productos</label>
                        <select id="alcancePrecio" name="alcance" class="form-select">
                            <option value="seleccion">Marcados en la lista</option>
                            <option value="categoria">Por categoría</option>
                            <option value="marca">Por marca</option>
                            <option value="todos">Todo el catálogo</option>
                        </select>
                    </div>
                    <div class="col-12 d-none" data-alcance-precio="categoria">
                        <label for="categoriaPrecio" class="form-label">Categoría</label>
                        <select id="categoriaPrecio" name="categoria" class="form-select" disabled>
                            <option value="">Seleccionar</option>
                            @foreach($categorias as $categoria)
                                <option value="{{ $categoria->id }}">{{ $categoria->nombre }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-12 d-none" data-alcance-precio="marca">
                        <label for="marcaPrecio" class="form-label">Marca</label>
                        <select id="marcaPrecio" name="marca" class="form-select" disabled>
                            <option value="">Seleccionar</option>
                            @foreach($marcas as $marca)
                                <option value="{{ $marca->id }}">{{ $marca->nombre }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <fieldset class="mb-3">
                    <legend class="fs-6">Tarifas a actualizar</legend>
                    <div class="d-flex flex-wrap gap-3">
                        @foreach($campos as $campo => $etiqueta)
                            <label class="form-check">
                                <input type="checkbox" name="campos[]" value="{{ $campo }}" class="form-check-input">
                                <span class="form-check-label">{{ $etiqueta }}</span>
                            </label>
                        @endforeach
                    </div>
                </fieldset>
                <button class="btn btn-primary">Revisar porcentaje</button>
            </form>
        </section>
    </div>
    <div class="col-xl-5">
        <section class="card h-100 shadow-sm border-0 p-3 p-md-4">
            <h3 class="h5 fw-bold"><i class="bi bi-file-earmark-excel text-success me-2"></i>Importar Excel</h3>
            <p class="small text-muted">Descarga el catálogo con sus precios actuales. Conserva los códigos y encabezados. Deja vacía cualquier celda de precio que quieras omitir.</p>
            <a href="{{ route('productos.precios.plantilla') }}" class="btn btn-outline-success align-self-start mb-3">Descargar plantilla con productos</a>
            <form class="form-precios" action="{{ route('productos.precios.previsualizar', 'excel', false) }}" method="post" enctype="multipart/form-data">
                @csrf
                <label for="archivoPrecio" class="form-label">Plantilla editada (.xlsx)</label>
                <input id="archivoPrecio" class="form-control mb-3" name="archivo" type="file" accept=".xlsx" required>
                <button class="btn btn-primary">Revisar Excel</button>
            </form>
        </section>
    </div>
</div>

<section class="card shadow-sm border-0 p-3 p-md-4">
    <div class="d-flex flex-wrap align-items-start justify-content-between gap-3 mb-3">
        <div>
            <h3 class="h5 fw-bold mb-1">Editar en la lista</h3>
            <p class="small text-muted mb-0">Ingresa los nuevos valores. Guarda los cambios de esta página antes de cambiar de página o búsqueda.</p>
        </div>
        <form class="d-flex gap-2" method="get" action="{{ route('productos.precios') }}">
            <input class="form-control" name="buscar" value="{{ request('buscar') }}" placeholder="Nombre o código" aria-label="Buscar producto">
            <button class="btn btn-outline-primary">Buscar</button>
        </form>
    </div>
    <form class="form-precios" action="{{ route('productos.precios.previsualizar', 'lista', false) }}" method="post">
        @csrf
        <div class="table-responsive">
            <table class="table align-middle">
                <thead class="table-light">
                    <tr>
                        <th scope="col"><span class="visually-hidden">Seleccionar para porcentaje</span></th>
                        <th scope="col">Producto</th>
                        @foreach($campos as $etiqueta)
                            <th scope="col">{{ $etiqueta }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @forelse($productos as $producto)
                        <tr>
                            <td><input class="form-check-input marcar-precio" type="checkbox" value="{{ $producto->id }}" aria-label="Seleccionar {{ $producto->nombre }} para porcentaje"></td>
                            <th scope="row">{{ $producto->nombre }}<small class="d-block text-muted fw-normal">{{ $producto->codigo }}</small></th>
                            @foreach($campos as $campo => $etiqueta)
                                <td>
                                    @if(!str_ends_with($campo, '_secundario') || $producto->id_unidad_secundaria)
                                        <input style="min-width: 7rem" class="form-control form-control-sm" type="number"
                                               name="filas[{{ $producto->id }}][{{ $campo }}]" step="0.01" min="{{ $campo === 'precio_venta' ? '0' : '0.01' }}" max="{{ \App\Services\GestionPrecios::MAXIMO }}"
                                               placeholder="{{ $producto->{$campo} === null ? 'Sin tarifa' : number_format($producto->{$campo}, 2, '.', '') }}"
                                               aria-label="{{ $etiqueta }} de {{ $producto->nombre }}">
                                    @else
                                        <span class="text-muted">—</span>
                                    @endif
                                </td>
                            @endforeach
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-muted">No se encontraron productos.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($productos->isNotEmpty())
            <button class="btn btn-primary">Revisar cambios de la lista</button>
        @endif
    </form>
    <div class="mt-3">{{ $productos->links('pagination::bootstrap-5') }}</div>
</section>

<div class="modal fade" id="revisionPrecios" tabindex="-1" aria-labelledby="tituloRevisionPrecios" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <form id="confirmarPrecios" class="modal-content" action="{{ route('productos.precios.aplicar', [], false) }}" method="post">
            @csrf
            <input type="hidden" name="token">
            <div class="modal-header">
                <h2 id="tituloRevisionPrecios" class="modal-title h5">Confirmar cambios de precio</h2>
                <button class="btn-close btn-close-white" type="button" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                <div id="errorRevisionPrecios" class="alert alert-danger d-none" role="alert"></div>
                <p id="cantidadCambiosPrecios" class="fw-semibold"></p>
                <div class="table-responsive">
                    <table class="table table-striped table-sm align-middle">
                        <thead><tr><th>Producto</th><th>Tarifa</th><th>Actual</th><th>Nuevo</th></tr></thead>
                        <tbody id="detalleCambiosPrecios"></tbody>
                    </table>
                </div>
                <label for="motivoPrecios" class="form-label fw-bold">Motivo (opcional)</label>
                <input id="motivoPrecios" name="motivo" class="form-control" maxlength="255" placeholder="Ej. Nuevo costo del proveedor">
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" class="btn btn-primary">Aplicar al catálogo</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
(() => {
    const alcance = document.getElementById('alcancePrecio');
    alcance.addEventListener('change', () => {
        document.querySelectorAll('[data-alcance-precio]').forEach(grupo => {
            const activo = grupo.dataset.alcancePrecio === alcance.value;
            grupo.classList.toggle('d-none', !activo);
            grupo.querySelector('select').disabled = !activo;
        });
    });
    const estado = document.getElementById('estadoPrecios');
    const errorModal = document.getElementById('errorRevisionPrecios');
    const modal = bootstrap.Modal.getOrCreateInstance(document.getElementById('revisionPrecios'));
    const confirmar = document.getElementById('confirmarPrecios');
    const cuerpo = document.getElementById('detalleCambiosPrecios');
    const moneda = {{ \Illuminate\Support\Js::from($moneda) }};
    const precio = valor => valor === null ? 'Sin tarifa' : moneda + ' ' + Number(valor).toFixed(2);

    async function enviar(formulario, datos, error) {
        error.classList.add('d-none');
        try {
            const respuesta = await fetch(formulario.action, {method: 'POST', body: datos, headers: {'Accept': 'application/json'}});
            const resultado = await respuesta.json().catch(() => null);
            if ([401, 419].includes(respuesta.status) || respuesta.redirected) {
                throw new Error('Vuelve a iniciar sesión o recarga la página antes de actualizar los precios.');
            }
            if (respuesta.status === 403) {
                throw new Error('Tu cuenta no tiene permiso para actualizar precios.');
            }
            if (!respuesta.ok || !resultado) {
                const detalle = respuesta.status === 422 ? (Object.values(resultado?.errors || {}).flat()[0] || resultado?.message) : null;
                throw new Error(detalle || 'El servidor no pudo procesar el cambio de precios. Inténtalo de nuevo.');
            }
            return resultado;
        } catch (e) {
            error.textContent = e.message;
            error.classList.remove('d-none');
            error.scrollIntoView({block: 'nearest'});
            return null;
        }
    }

    document.querySelectorAll('.form-precios').forEach(formulario => {
        formulario.addEventListener('submit', async evento => {
            evento.preventDefault();
            const boton = evento.submitter || formulario.querySelector('button');
            const datos = new FormData(formulario);
            if (datos.get('alcance') === 'seleccion') {
                document.querySelectorAll('.marcar-precio:checked').forEach(casilla => datos.append('ids[]', casilla.value));
            }
            boton.disabled = true;
            estado.className = 'alert alert-danger d-none';
            const resultado = await enviar(formulario, datos, estado);
            boton.disabled = false;
            if (!resultado) return;

            confirmar.reset();
            confirmar.elements.token.value = resultado.token;
            errorModal.classList.add('d-none');
            cuerpo.replaceChildren();
            const filas = document.createDocumentFragment();
            resultado.cambios.forEach(cambio => {
                const fila = filas.appendChild(document.createElement('tr'));
                [cambio.codigo + ' · ' + cambio.nombre, cambio.tarifa, precio(cambio.anterior), precio(cambio.nuevo)].forEach(valor => {
                    fila.insertCell().textContent = valor;
                });
            });
            cuerpo.append(filas);
            document.getElementById('cantidadCambiosPrecios').textContent = resultado.cambios.length + ' cambios de precio';
            modal.show();
        });
    });

    confirmar.addEventListener('submit', async evento => {
        evento.preventDefault();
        const boton = evento.submitter || confirmar.querySelector('[type=submit]');
        boton.disabled = true;
        const resultado = await enviar(confirmar, new FormData(confirmar), errorModal);
        boton.disabled = false;
        if (resultado) {
            const url = new URL(window.location.href);
            url.searchParams.set('precios_actualizados', resultado.actualizados);
            window.location.replace(url);
        }
    });
    const actualizados = Number(new URLSearchParams(location.search).get('precios_actualizados'));
    if (actualizados > 0) {
        estado.className = 'alert alert-success';
        estado.textContent = 'Precios actualizados: ' + actualizados;
        const url = new URL(window.location.href);
        url.searchParams.delete('precios_actualizados');
        history.replaceState(null, '', url);
    }
})();
</script>
@endpush
