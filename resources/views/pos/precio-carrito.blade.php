<div class="modal fade" id="modalPrecioCarrito" tabindex="-1" aria-labelledby="tituloPrecioCarrito" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form id="formPrecioCarrito" class="modal-content">
            @csrf
            <div class="modal-header">
                <h2 class="modal-title h5" id="tituloPrecioCarrito">Cambiar precio unitario</h2>
                <button class="btn-close btn-close-white" type="button" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                <p id="productoPrecioCarrito" class="fw-semibold mb-1"></p>
                <p id="actualPrecioCarrito" class="text-muted small mb-1"></p>
                <p id="catalogoPrecioCarrito" class="text-muted small mb-3"></p>
                <div id="mensajePrecioCarrito" class="alert d-none" role="status"></div>
                <label class="form-label" for="nuevoPrecioCarrito">Nuevo precio unitario</label>
                <input id="nuevoPrecioCarrito" class="form-control mb-3" name="precio" type="number" step="0.01" min="0" max="{{ \App\Services\GestionPrecios::MAXIMO }}" required>
                <label class="form-label" for="motivoPrecioCarrito">Motivo (opcional)</label>
                <input id="motivoPrecioCarrito" class="form-control mb-3" name="motivo" maxlength="255" placeholder="Ej. Precio acordado con el cliente">
                @if(auth()->user()->tienePermiso('productos'))
                    <fieldset>
                        <legend class="fs-6 fw-bold">¿Dónde quieres aplicar el precio?</legend>
                        <label class="d-flex gap-2 align-items-start rounded border p-2 mb-2">
                            <input class="form-check-input flex-shrink-0" type="radio" name="alcance_precio" value="venta" required>
                            <span><strong>Solo esta venta</strong><small class="d-block text-muted">Úsalo para un descuento o un precio acordado con este cliente.</small></span>
                        </label>
                        <label class="d-flex gap-2 align-items-start rounded border p-2">
                            <input class="form-check-input flex-shrink-0" type="radio" name="alcance_precio" value="catalogo" required>
                            <span><strong>Esta venta y el catálogo</strong><small class="d-block text-muted">Guarda también la tarifa seleccionada en Productos para futuras ventas.</small></span>
                        </label>
                        <p class="small text-muted mb-0 d-none" data-aviso-precio-media-caja>La tarifa habitual de media caja se calcula con el precio del empaque en Productos.</p>
                    </fieldset>
                @else
                    <input type="hidden" name="alcance_precio" value="venta">
                    <p class="small text-muted mb-0">Esta cuenta puede ajustar el precio de la venta. Para actualizar el catálogo se requiere el permiso de Productos.</p>
                @endif
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" class="btn btn-primary">Continuar</button>
            </div>
        </form>
    </div>
</div>
