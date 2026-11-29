<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Venta;
use App\Models\Configuracion;
use App\Models\ConfiguracionFiscal;
use App\Services\Sunat\SunatManager;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Storage;

class ComprobanteController extends Controller
{
    /**
     * Emite un comprobante a SUNAT (Simulado o Beta/Producción)
     */
    public function emitirSunat(Request $request, $id)
    {
        if (!Configuracion::modalidadPeruActiva()) {
            $msgOff = 'La emisión electrónica SUNAT forma parte de la modalidad de Perú y está deshabilitada en Configuración.';
            if ($request->wantsJson()) {
                return response()->json(['success' => false, 'message' => $msgOff], 403);
            }
            return back()->with('error', $msgOff);
        }

        $venta = Venta::with(['detalles.producto', 'clienteRelacionado'])->findOrFail($id);

        if (!in_array($venta->tipo_documento, ['01', '03'])) {
            $msgDoc = $venta->tipo_documento === '07'
                ? 'Las Notas de Crédito (07) requieren módulo específico de comunicación SUNAT y no se emiten desde este botón.'
                : 'Las Notas de Venta internas (T001) son para control interno y no tienen envío a SUNAT.';
            if ($request->wantsJson()) {
                return response()->json(['success' => false, 'message' => $msgDoc], 400);
            }
            return back()->with('error', $msgDoc);
        }

        if ($venta->estado === 'Anulada') {
            if ($request->wantsJson()) {
                return response()->json(['success' => false, 'message' => 'No se puede emitir una venta anulada.'], 400);
            }
            return back()->with('error', 'Esta venta se encuentra anulada.');
        }

        if ($venta->estado_sunat === 'ACEPTADO') {
            if ($request->wantsJson()) {
                return response()->json(['success' => false, 'message' => 'Este comprobante ya fue aceptado por SUNAT anteriormente.'], 400);
            }
            return back()->with('info', 'Este comprobante ya fue aceptado por SUNAT anteriormente.');
        }

        $servicio = SunatManager::obtenerServicio();
        $respuesta = $servicio->emitirComprobante($venta);

        if ($request->wantsJson()) {
            return response()->json([
                'success' => $respuesta->success,
                'estado'  => $respuesta->estado,
                'codigo'  => $respuesta->codigo,
                'mensaje' => $respuesta->mensaje,
                'hash'    => $respuesta->hash,
            ]);
        }

        if ($respuesta->success) {
            return back()->with('success', $respuesta->mensaje);
        }

        return back()->with('error', 'Error al emitir a SUNAT: ' . $respuesta->mensaje);
    }

    /**
     * Descarga el archivo XML firmado del comprobante
     */
    public function descargarXml($id)
    {
        if (!Configuracion::modalidadPeruActiva()) {
            return back()->with('error', 'La modalidad de Perú y Facturación SUNAT está deshabilitada en Configuración.');
        }

        $venta = Venta::findOrFail($id);

        if (!$venta->xml_path || !Storage::disk('local')->exists($venta->xml_path)) {
            return back()->with('error', 'El archivo XML de este comprobante no se encuentra disponible.');
        }

        $nombreDescarga = basename($venta->xml_path);
        return Storage::disk('local')->download($venta->xml_path, $nombreDescarga, [
            'Content-Type' => 'text/xml'
        ]);
    }

    /**
     * Descarga la Constancia de Recepción (CDR) en ZIP
     */
    public function descargarCdr($id)
    {
        if (!Configuracion::modalidadPeruActiva()) {
            return back()->with('error', 'La modalidad de Perú y Facturación SUNAT está deshabilitada en Configuración.');
        }

        $venta = Venta::findOrFail($id);

        if (!$venta->cdr_path || !Storage::disk('local')->exists($venta->cdr_path)) {
            return back()->with('error', 'El archivo CDR de este comprobante aún no ha sido generado o aceptado.');
        }

        $nombreDescarga = basename($venta->cdr_path);
        return Storage::disk('local')->download($venta->cdr_path, $nombreDescarga, [
            'Content-Type' => 'application/zip'
        ]);
    }

    /**
     * Imprime el comprobante en formatos 80mm, 58mm o A4
     */
    public function imprimir(Request $request, $id, $formato = '80mm')
    {
        $venta = Venta::with(['detalles.producto', 'usuario', 'clienteRelacionado', 'pagos'])->findOrFail($id);
        $configFiscal = ConfiguracionFiscal::datos();
        $monedaSimbolo = Configuracion::monedaSimbolo();
        $monedaNombre  = Configuracion::paisOperacion() === 'PE' ? 'SOLES' : 'BOLIVIANOS';
        $empresa = [
            'nombre'    => Configuracion::get('nombre_empresa', $configFiscal->nombre_comercial ?: 'Distribuidora Guadalupe'),
            'direccion' => Configuracion::get('direccion_empresa', $configFiscal->direccion_fiscal ?: ''),
            'telefono'  => Configuracion::get('telefono_empresa', $configFiscal->telefono ?: ''),
            'pie'       => Configuracion::get('pie_ticket', '¡Gracias por su preferencia!'),
        ];

        $formato = strtolower(trim($formato));
        if (!in_array($formato, ['80mm', '58mm', 'a4'])) {
            $formato = '80mm';
        }

        // Logo en base64 para evitar bloqueos de renderizado (usar logo_white.png en PDFs A4)
        $logoBase64 = null;
        $logoPath = ($formato === 'a4' && file_exists(public_path('img/logo_white.png')))
            ? public_path('img/logo_white.png')
            : public_path('img/logo.png');
        if (file_exists($logoPath)) {
            $logoBase64 = 'data:image/png;base64,' . base64_encode(file_get_contents($logoPath));
        }

        // Si es A4 y es Nota de Venta interna, generamos el PDF clásico que el cliente conoce
        if ($formato === 'a4') {
            if (!$venta->es_comprobante_electronico) {
                return app(VentaController::class)->pdf($request, $venta->id);
            }
            $pdf = Pdf::loadView('comprobantes.print_a4', compact('venta', 'configFiscal', 'logoBase64', 'monedaSimbolo', 'monedaNombre', 'empresa'));
            return $pdf->stream("{$venta->numero_identificador}.pdf");
        }

        // Formato Ticket 80mm o 58mm (HTML optimizado para impresoras térmicas ESC/POS con auto-print o PDF)
        if ($request->has('pdf')) {
            $customPaper = ($formato === '58mm') ? [0, 0, 164, 800] : [0, 0, 226, 900];
            $pdf = Pdf::loadView("comprobantes.print_{$formato}", compact('venta', 'configFiscal', 'logoBase64', 'monedaSimbolo', 'monedaNombre', 'empresa'))
                      ->setPaper($customPaper);
            return $pdf->stream("Ticket_{$venta->numero_identificador}.pdf");
        }

        return view("comprobantes.print_{$formato}", compact('venta', 'configFiscal', 'logoBase64', 'monedaSimbolo', 'monedaNombre', 'empresa'));
    }
}
