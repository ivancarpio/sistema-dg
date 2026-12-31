const url = document.querySelector('meta[name="tipo-cambio-url"]')?.content;

function iniciarTipoCambio() {
    if (!url || !document.querySelector('[data-tc-venta], [data-tc-estado]')) return;

    let actual;
    let consultando = false;
    let consultaManual = 0;
    let detener = false;

    function mostrarEstado(tasa) {
        document.querySelectorAll('[data-tc-estado]').forEach(elemento => {
            elemento.textContent = tasa.verificada
                ? `Verificada por Ragnar · ${tasa.consultado_en}`
                : tasa.consultado_en
                    ? `Última tasa disponible · ${tasa.consultado_en}`
                    : 'Tasa de referencia · Pendiente de verificar con Ragnar';
            elemento.classList.toggle('text-warning-emphasis', !tasa.verificada);
        });
    }

    function publicar(tasa) {
        if (!tasa.success || (actual && (tasa.timestamp < actual.timestamp
            || (tasa.timestamp === actual.timestamp && tasa.id < actual.id)))) return;

        actual = tasa;
        document.querySelectorAll('[data-tc-venta]').forEach(elemento => {
            elemento.textContent = tasa.tasa_venta.toFixed(Number(elemento.dataset.tcVenta || 2));
        });
        document.querySelectorAll('[data-tc-compra]').forEach(elemento => {
            elemento.textContent = tasa.tasa_compra.toFixed(2);
        });
        mostrarEstado(tasa);
        document.dispatchEvent(new CustomEvent('tipo-cambio:actualizado', { detail: tasa }));
    }

    async function consultar() {
        if (detener || consultando || document.hidden) return;

        consultando = true;
        const secuencia = consultaManual;
        try {
            const respuesta = await fetch(url, {
                headers: { Accept: 'application/json' },
                cache: 'no-store',
                signal: AbortSignal.timeout(5000),
            });
            if (respuesta.redirected || respuesta.status === 401 || respuesta.status === 419) {
                detener = true;
            } else if (respuesta.ok && secuencia === consultaManual) {
                const tasa = await respuesta.json();
                if (secuencia === consultaManual) publicar(tasa);
                return;
            }
        } catch {
        } finally {
            consultando = false;
        }

        if (actual && secuencia === consultaManual) {
            publicar({ ...actual, verificada: false });
        }
    }

    document.addEventListener('tipo-cambio:sincronizado', evento => {
        consultaManual++;
        if (evento.detail) publicar(evento.detail);
        else consultar();
    });
    document.addEventListener('visibilitychange', consultar);
    window.setInterval(consultar, 15000);
    consultar();
}

document.addEventListener('DOMContentLoaded', iniciarTipoCambio);
