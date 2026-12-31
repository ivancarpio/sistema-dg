<div class="mt-3 p-3 rounded-3 border bg-white" data-config-media-caja data-moneda="{{ $monedaSimbolo }}">
    <input type="hidden" name="vende_media_caja" value="0">
    <div class="form-check form-switch mb-0">
        <input class="form-check-input" type="checkbox" name="vende_media_caja" value="1" id="{{ $idMediaCaja }}" aria-describedby="{{ $idMediaCaja }}Detalle">
        <label class="form-check-label small fw-bold" for="{{ $idMediaCaja }}">Ofrecer media caja</label>
        <div class="small text-secondary" id="{{ $idMediaCaja }}Detalle">Aplica la mitad del contenido y del precio del empaque para cada tarifa.</div>
    </div>
    <div class="small fw-semibold text-primary mt-2" data-vista-media-caja aria-live="polite" hidden></div>
</div>
