<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Marca;
use App\Models\Unidad;
use App\Models\Categoria;
use App\Models\Producto;
use App\Models\Configuracion;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ConfiguracionController extends Controller
{
    public function exportarBaseDatos(): StreamedResponse
    {
        abort_unless(auth()->check() && auth()->user()->tienePermiso('configuracion'), 403);

        $conexion = DB::connection();
        abort_unless($conexion->getDriverName() === 'mysql', 501, 'La exportación SQL está disponible para bases de datos MySQL/MariaDB.');
        $pdo = $conexion->getPdo();
        $base = $conexion->getDatabaseName();
        $nombreArchivo = preg_replace('/[^a-zA-Z0-9_-]/', '_', $base) . '_backup_' . now()->format('Ymd_His') . '.sql';

        return response()->streamDownload(function () use ($pdo, $conexion, $base) {
            echo "-- Copia de seguridad SQL de {$base}\n-- Generada: " . now()->toDateTimeString() . "\n\nSET FOREIGN_KEY_CHECKS=0;\nSTART TRANSACTION;\n\n";
            $tablas = $conexion->select('SHOW FULL TABLES WHERE Table_type = ?', ['BASE TABLE']);
            foreach ($tablas as $fila) {
                $tabla = array_values((array) $fila)[0];
                $identificador = '`' . str_replace('`', '``', $tabla) . '`';
                $crear = $conexion->selectOne('SHOW CREATE TABLE ' . $identificador);
                $definicion = array_values((array) $crear)[1] ?? null;
                if (!$definicion) continue;
                echo "DROP TABLE IF EXISTS {$identificador};\n{$definicion};\n\n";

                $columnas = $conexion->getSchemaBuilder()->getColumnListing($tabla);
                $columnasSql = implode(', ', array_map(fn ($columna) => '`' . str_replace('`', '``', $columna) . '`', $columnas));
                foreach ($conexion->table($tabla)->cursor() as $registro) {
                    $valores = [];
                    foreach ($columnas as $columna) {
                        $valor = $registro->{$columna};
                        $valores[] = $valor === null ? 'NULL' : $pdo->quote((string) $valor);
                    }
                    echo "INSERT INTO {$identificador} ({$columnasSql}) VALUES (" . implode(', ', $valores) . ");\n";
                }
                echo "\n";
            }
            echo "COMMIT;\nSET FOREIGN_KEY_CHECKS=1;\n";
        }, $nombreArchivo, ['Content-Type' => 'application/sql; charset=UTF-8']);
    }

    public function index()
    {
        if (!auth()->check() || !auth()->user()->tienePermiso('configuracion')) {
            return redirect('/pos')->with('error', 'No tienes permiso para acceder a la configuración del sistema.');
        }

        $categorias = Categoria::withCount('productos')->orderBy('nombre')->get();
        $marcas = Marca::withCount('productos')->orderBy('nombre')->get();
        $unidades = Unidad::withCount('productos')->orderBy('nombre')->get();
        $productos = Producto::with('categoria')->orderBy('nombre', 'asc')->get();
        
        $configuraciones = Configuracion::all()->pluck('valor', 'clave')->toArray();
        $configFiscal = \App\Models\ConfiguracionFiscal::datos();
        $seriesComprobantes = \App\Models\SerieComprobante::orderBy('tipo_documento')->get();

        return view('configuracion.index', compact('marcas', 'unidades', 'categorias', 'configuraciones', 'productos', 'configFiscal', 'seriesComprobantes'));
    }

    // ==========================================
    // MÉTODOS PARA CATEGORÍAS
    // ==========================================
    public function asignarCategoriaMasiva(Request $request)
    {
        $request->validate([
            'productos_ids'   => 'required|array|min:1',
            'productos_ids.*' => 'exists:productos,id',
        ], [
            'productos_ids.required' => 'Debes marcar al menos un producto para aplicar los cambios.',
            'productos_ids.min'      => 'Debes marcar al menos un producto.',
        ]);

        $accion = $request->input('accion', 'asignar');
        $idCategoria = $request->input('id_categoria');

        // Si se eligió quitar categoría o dejar sin categoría
        if ($accion === 'quitar' || $idCategoria === 'sin_categoria' || $idCategoria === '0') {
            $cantidad = Producto::whereIn('id', $request->productos_ids)->update([
                'id_categoria' => null
            ]);
            return back()->with('success', "¡Operación completada! Se desvincularon {$cantidad} producto(s) de su categoría (quedaron como 'Sin Categoría').");
        }

        // Si es asignación a categoría específica
        $request->validate([
            'id_categoria' => 'required|exists:categorias,id',
        ], [
            'id_categoria.required' => 'Debes seleccionar la categoría de destino.',
        ]);

        $categoria = Categoria::findOrFail($idCategoria);
        $cantidad = Producto::whereIn('id', $request->productos_ids)->update([
            'id_categoria' => $categoria->id
        ]);

        return back()->with('success', "¡Asignación exitosa! Se vincularon {$cantidad} producto(s) a la categoría '{$categoria->nombre}'.");
    }
    public function storeCategoria(Request $request)
    {
        $request->merge(['nombre' => trim(strtoupper((string) $request->nombre))]);
        $request->validate([
            'nombre' => 'required|string|max:100|unique:categorias,nombre',
        ], [
            'nombre.unique' => 'Ya existe una categoría registrada con ese nombre.',
        ]);

        $categoria = new Categoria();
        $categoria->nombre = $request->nombre;
        $categoria->descripcion = $request->descripcion ?? null;
        $categoria->save();

        return back()->with('success', "Categoría '{$categoria->nombre}' agregada exitosamente.");
    }

    public function updateCategoria(Request $request, $id)
    {
        $request->merge(['nombre' => trim(strtoupper((string) $request->nombre))]);
        $request->validate([
            'nombre' => 'required|string|max:100|unique:categorias,nombre,' . $id,
        ], [
            'nombre.unique' => 'Ya existe otra categoría con ese nombre.',
        ]);

        $categoria = Categoria::findOrFail($id);
        $categoria->nombre = $request->nombre;
        if ($request->has('descripcion')) {
            $categoria->descripcion = $request->descripcion;
        }
        $categoria->save();

        return back()->with('success', "Categoría '{$categoria->nombre}' actualizada exitosamente.");
    }

    public function destroyCategoria($id)
    {
        $categoria = Categoria::findOrFail($id);
        $conteo = Producto::where('id_categoria', $id)->count();

        if ($conteo > 0) {
            return back()->withErrors([
                "No se puede eliminar la categoría '{$categoria->nombre}' porque tiene {$conteo} producto(s) asignado(s) en el inventario. Reasigna o elimina los productos antes de borrarla."
            ]);
        }

        $nombre = $categoria->nombre;
        $categoria->delete();

        return back()->with('success', "Categoría '{$nombre}' eliminada correctamente.");
    }

    // ==========================================
    // MÉTODOS PARA MARCAS
    // ==========================================
    public function storeMarca(Request $request)
    {
        $request->merge(['nombre' => trim(strtoupper((string) $request->nombre))]);
        $request->validate([
            'nombre' => 'required|string|max:100|unique:marcas,nombre',
        ], [
            'nombre.unique' => 'Ya existe una marca registrada con ese nombre.',
        ]);

        $marca = new Marca();
        $marca->nombre = $request->nombre;
        $marca->save();

        return back()->with('success', "Marca '{$marca->nombre}' agregada exitosamente.");
    }

    public function updateMarca(Request $request, $id)
    {
        $request->merge(['nombre' => trim(strtoupper((string) $request->nombre))]);
        $request->validate([
            'nombre' => 'required|string|max:100|unique:marcas,nombre,' . $id,
        ], [
            'nombre.unique' => 'Ya existe otra marca registrada con ese nombre.',
        ]);

        $marca = Marca::findOrFail($id);
        $marca->nombre = $request->nombre;
        $marca->save();

        return back()->with('success', "Marca '{$marca->nombre}' actualizada exitosamente.");
    }

    public function destroyMarca($id)
    {
        $marca = Marca::findOrFail($id);
        $conteo = Producto::where('id_marca', $id)->count();

        if ($conteo > 0) {
            return back()->withErrors([
                "No se puede eliminar la marca '{$marca->nombre}' porque está asociada a {$conteo} producto(s) del catálogo."
            ]);
        }

        $nombre = $marca->nombre;
        $marca->delete();

        return back()->with('success', "Marca '{$nombre}' eliminada correctamente.");
    }

    // ==========================================
    // MÉTODOS PARA UNIDADES
    // ==========================================
    public function storeUnidad(Request $request)
    {
        $request->merge(['nombre' => trim((string) $request->nombre)]);
        $request->validate([
            'nombre' => 'required|string|max:100|unique:unidades,nombre',
        ], [
            'nombre.unique' => 'Ya existe una unidad de medida con ese nombre.',
        ]);

        $unidad = new Unidad();
        $unidad->nombre = $request->nombre;
        $unidad->save();

        return back()->with('success', "Unidad de medida '{$unidad->nombre}' agregada exitosamente.");
    }

    public function updateUnidad(Request $request, $id)
    {
        $request->merge(['nombre' => trim((string) $request->nombre)]);
        $request->validate([
            'nombre' => 'required|string|max:100|unique:unidades,nombre,' . $id,
        ], [
            'nombre.unique' => 'Ya existe otra unidad de medida con ese nombre.',
        ]);

        $unidad = Unidad::findOrFail($id);
        $unidad->nombre = $request->nombre;
        $unidad->save();

        return back()->with('success', "Unidad de medida '{$unidad->nombre}' actualizada exitosamente.");
    }

    public function destroyUnidad($id)
    {
        $unidad = Unidad::findOrFail($id);
        $conteo = Producto::where('id_unidad', $id)
            ->orWhere('id_unidad_secundaria', $id)
            ->count();

        if ($conteo > 0) {
            return back()->withErrors([
                "No se puede eliminar la unidad '{$unidad->nombre}' porque está asignada (como principal o secundaria) a {$conteo} producto(s)."
            ]);
        }

        $nombre = $unidad->nombre;
        $unidad->delete();

        return back()->with('success', "Unidad de medida '{$nombre}' eliminada correctamente.");
    }

    // ==========================================
    // AJUSTES GENERALES Y CONFIGURACIÓN QR
    // ==========================================
    public function actualizarNombreSistema(Request $request)
    {
        $datos = $request->validate([
            'nombre_sistema' => 'present|nullable|string|max:80',
        ], [
            'nombre_sistema.max' => 'El nombre del sistema puede tener hasta 80 caracteres.',
        ]);

        Configuracion::set('nombre_sistema', $datos['nombre_sistema'], 'Nombre visible en el menú y en el inicio de sesión');

        return back()->with('success', 'Nombre del sistema actualizado.');
    }

    public function updateAjustes(Request $request)
    {
        // Switch de QR
        $mostrarModalQr = $request->has('mostrar_modal_qr') ? '1' : '0';
        Configuracion::set('mostrar_modal_qr', $mostrarModalQr, 'Mostrar modal QR en POS');

        // Configuración de País y Moneda Base
        if ($request->has('pais_operacion')) {
            $paisSolicitado = Configuracion::modalidadPeruActiva() ? $request->input('pais_operacion') : 'BO';
            $this->aplicarPaisMoneda($paisSolicitado);
        }

        // Datos del negocio
        if ($request->has('nombre_empresa')) {
            Configuracion::set('nombre_empresa', $request->input('nombre_empresa'));
        }
        if ($request->has('nit_empresa')) {
            Configuracion::set('nit_empresa', $request->input('nit_empresa'));
        }
        if ($request->has('telefono_empresa')) {
            Configuracion::set('telefono_empresa', $request->input('telefono_empresa'));
        }
        if ($request->has('direccion_empresa')) {
            Configuracion::set('direccion_empresa', $request->input('direccion_empresa'));
        }
        if ($request->has('pie_ticket')) {
            Configuracion::set('pie_ticket', $request->input('pie_ticket'));
        }
        if ($request->has('stock_minimo_defecto')) {
            Configuracion::set('stock_minimo_defecto', $request->input('stock_minimo_defecto', '5'));
        }

        // Mantener sincronizados nombre, dirección y teléfono en configuracion_fiscal
        try {
            $cf = \App\Models\ConfiguracionFiscal::first();
            if ($cf) {
                if ($request->filled('nombre_empresa')) {
                    $cf->nombre_comercial = trim($request->input('nombre_empresa'));
                    if (str_contains((string)$cf->razon_social, 'GUADALUPE')) {
                        $cf->razon_social = strtoupper(trim($request->input('nombre_empresa')));
                    }
                }
                if ($request->has('direccion_empresa') && trim((string)$request->input('direccion_empresa')) !== '') {
                    $cf->direccion_fiscal = trim($request->input('direccion_empresa'));
                }
                if ($request->has('telefono_empresa') && trim((string)$request->input('telefono_empresa')) !== '') {
                    $cf->telefono = trim($request->input('telefono_empresa'));
                }
                $cf->save();
                \App\Models\ConfiguracionFiscal::limpiarCache();
            }
        } catch (\Throwable $e) {}

        return back()->with('success', 'Ajustes del sistema actualizados con éxito.');
    }

    /**
     * Aplica de forma atómica el país y la moneda activa en todo el sistema.
     */
    private function aplicarPaisMoneda(string $pais): void
    {
        $pais = strtoupper($pais) === 'PE' ? 'PE' : 'BO';
        Configuracion::set('pais_operacion', $pais, 'País de operación principal');

        if ($pais === 'PE') {
            Configuracion::set('moneda_principal', 'PEN', 'Código ISO moneda principal');
            Configuracion::set('moneda_simbolo', 'S/', 'Símbolo moneda principal');
            Configuracion::set('moneda_secundaria', 'BOB', 'Código ISO moneda secundaria');
            Configuracion::set('moneda_secundaria_simbolo', 'Bs.', 'Símbolo moneda secundaria');
        } else {
            Configuracion::set('moneda_principal', 'BOB', 'Código ISO moneda principal');
            Configuracion::set('moneda_simbolo', 'Bs.', 'Símbolo moneda principal');
            Configuracion::set('moneda_secundaria', 'PEN', 'Código ISO moneda secundaria');
            Configuracion::set('moneda_secundaria_simbolo', 'S/', 'Símbolo moneda secundaria');
        }

        // Mantener sincronizada la tabla configuracion_fiscal con la moneda activa del negocio
        try {
            $cf = \App\Models\ConfiguracionFiscal::first();
            if ($cf) {
                $cf->moneda_simbolo = $pais === 'PE' ? 'S/' : 'Bs.';
                $cf->moneda_codigo  = $pais === 'PE' ? 'PEN' : 'BOB';
                $cf->save();
                \App\Models\ConfiguracionFiscal::limpiarCache();
            }
        } catch (\Throwable $e) {}
    }

    /**
     * Cambio instantáneo de moneda (Bs. <-> S/) desde Configuración o Dashboard.
     */
    public function updateMoneda(Request $request)
    {
        if (!auth()->check() || !auth()->user()->tienePermiso('configuracion')) {
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json(['success' => false, 'message' => 'No tienes permiso para cambiar la moneda del sistema.'], 403);
            }
            return back()->with('error', 'Acceso denegado.');
        }

        $request->validate([
            'pais_operacion' => 'required|in:BO,PE',
        ]);

        $pais = $request->input('pais_operacion');
        if ($pais === 'PE' && !Configuracion::modalidadPeruActiva()) {
            $msg = 'Para operar en Soles (Perú) primero debes habilitar la modalidad de Perú en Configuración.';
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json(['success' => false, 'message' => $msg], 403);
            }
            return back()->with('error', $msg);
        }

        $this->aplicarPaisMoneda($pais);

        $simbolo = $pais === 'PE' ? 'S/' : 'Bs.';
        $nombreMoneda = $pais === 'PE' ? 'Soles Peruanos (S/)' : 'Bolivianos (Bs.)';

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'pais_operacion' => $pais,
                'moneda_simbolo' => $simbolo,
                'mensaje' => "Moneda global cambiada a {$nombreMoneda}.",
            ]);
        }

        return back()->with('success', "Moneda del sistema actualizada a {$nombreMoneda}.");
    }

    /**
     * Habilita o deshabilita globalmente las modalidades para Perú (SUNAT, Soles S/, Tipo de Cambio Perú ↔ Bolivia).
     */
    public function updateModalidadPeru(Request $request)
    {
        if (!auth()->check() || !auth()->user()->tienePermiso('configuracion')) {
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json(['success' => false, 'message' => 'No tienes permiso para modificar esta configuración.'], 403);
            }
            return back()->with('error', 'Acceso denegado.');
        }

        $activar = $request->boolean('modalidad_peru_activa');
        Configuracion::set(
            'modalidad_peru_activa',
            $activar ? '1' : '0',
            'Habilitar modalidades para Perú (Facturación SUNAT y Multimoneda PEN)'
        );

        // Si se deshabilita Perú, forzar operación base en Bolivia (Bs.)
        if (!$activar) {
            $this->aplicarPaisMoneda('BO');
        }

        $mensaje = $activar
            ? 'Modalidades de Perú y Facturación SUNAT habilitadas en todo el sistema.'
            : 'Modalidades de Perú deshabilitadas: el sistema opera ahora en Modo Solo Bolivia (Bs.).';

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'modalidad_peru_activa' => $activar,
                'mensaje' => $mensaje,
            ]);
        }

        return back()->with('success', $mensaje);
    }

    public function toggleQrModal(Request $request)
    {
        $estadoActual = Configuracion::get('mostrar_modal_qr', '1');
        $nuevoEstado = $estadoActual === '1' ? '0' : '1';
        Configuracion::set('mostrar_modal_qr', $nuevoEstado);

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'nuevo_estado' => $nuevoEstado,
                'mensaje' => $nuevoEstado === '1' ? 'Modal QR activado en POS.' : 'Modal QR desactivado en POS.'
            ]);
        }

        return back()->with('success', $nuevoEstado === '1' 
            ? 'Modal QR activado: se mostrará la ventana emergente con QR al cobrar en POS.' 
            : 'Modal QR desactivado: la venta con QR se registrará sin abrir la ventana emergente.');
    }

    public function updateQr(Request $request)
    {
        $request->validate([
            'qr_image' => 'required|image|mimes:jpeg,png,jpg|max:4096', // Máximo 4MB
        ]);

        $imageName = 'qr_banco.jpeg';
        $request->qr_image->move(public_path('img'), $imageName);

        return back()->with('success', 'Imagen del Código QR de pagos actualizada correctamente.');
    }

    public function updateLogo(Request $request)
    {
        if (!auth()->check() || !auth()->user()->tienePermiso('configuracion')) {
            return redirect('/pos')->with('error', 'Acceso denegado.');
        }

        $request->validate([
            'logo' => 'required|image|mimes:jpeg,png,jpg,webp|max:5120',
        ], [
            'logo.required' => 'Debes seleccionar un archivo de imagen.',
            'logo.image'    => 'El archivo debe ser una imagen válida.',
            'logo.mimes'    => 'Solo se permiten imágenes en formato PNG, JPG, JPEG o WEBP.',
            'logo.max'      => 'La imagen no debe pesar más de 5 MB.',
        ]);

        $file = $request->file('logo');
        $imgDir = public_path('img');
        if (!file_exists($imgDir)) {
            mkdir($imgDir, 0755, true);
        }

        $logoPngPath   = $imgDir . DIRECTORY_SEPARATOR . 'logo.png';
        $logoWhitePath = $imgDir . DIRECTORY_SEPARATOR . 'logo_white.png';

        $procesadoConGd = false;

        if (extension_loaded('gd')) {
            try {
                $imgInfo = @getimagesize($file->getRealPath());
                if ($imgInfo && isset($imgInfo['mime'])) {
                    $mime = $imgInfo['mime'];
                    $src = null;

                    if ($mime === 'image/jpeg') {
                        $src = @imagecreatefromjpeg($file->getRealPath());
                    } elseif ($mime === 'image/png') {
                        $src = @imagecreatefrompng($file->getRealPath());
                    } elseif ($mime === 'image/webp' && function_exists('imagecreatefromwebp')) {
                        $src = @imagecreatefromwebp($file->getRealPath());
                    }

                    if ($src) {
                        $w = imagesx($src);
                        $h = imagesy($src);

                        // 1. Guardar logo.png con canal alfa transparente preservado
                        $canvasAlpha = imagecreatetruecolor($w, $h);
                        imagealphablending($canvasAlpha, false);
                        imagesavealpha($canvasAlpha, true);
                        $transparent = imagecolorallocatealpha($canvasAlpha, 255, 255, 255, 127);
                        imagefilledrectangle($canvasAlpha, 0, 0, $w, $h, $transparent);
                        imagealphablending($canvasAlpha, true);
                        imagecopy($canvasAlpha, $src, 0, 0, 0, 0, $w, $h);
                        imagepng($canvasAlpha, $logoPngPath, 6);
                        imagedestroy($canvasAlpha);

                        // 2. Guardar logo_white.png con fondo blanco puro para DomPDF / Notas de Venta
                        $canvasWhite = imagecreatetruecolor($w, $h);
                        $white = imagecolorallocate($canvasWhite, 255, 255, 255);
                        imagefilledrectangle($canvasWhite, 0, 0, $w, $h, $white);
                        imagealphablending($canvasWhite, true);
                        imagecopy($canvasWhite, $src, 0, 0, 0, 0, $w, $h);
                        imagepng($canvasWhite, $logoWhitePath, 6);
                        imagedestroy($canvasWhite);

                        imagedestroy($src);
                        $procesadoConGd = true;
                    }
                }
            } catch (\Throwable $e) {
                // Fallback abajo si GD fallara por alguna razón
                $procesadoConGd = false;
            }
        }

        // Fallback estándar si GD no procesó la imagen
        if (!$procesadoConGd) {
            $file->move($imgDir, 'logo.png');
            @copy($logoPngPath, $logoWhitePath);
        }

        // Actualizar favicon.ico con el nuevo logo
        @copy($logoPngPath, public_path('favicon.ico'));

        // Guardar copia persistente en storage/app/public/img
        try {
            $storageImgDir = storage_path('app/public/img');
            if (!file_exists($storageImgDir)) {
                @mkdir($storageImgDir, 0755, true);
            }
            @copy($logoPngPath, $storageImgDir . DIRECTORY_SEPARATOR . 'logo.png');
            @copy($logoWhitePath, $storageImgDir . DIRECTORY_SEPARATOR . 'logo_white.png');
        } catch (\Throwable $e) {}

        // Actualizar versión de caché para forzar refresco inmediato en los navegadores
        Configuracion::set('logo_version', time(), 'Versión de caché del logo');

        // Limpiar caché de vistas compiladas
        try {
            \Illuminate\Support\Facades\Artisan::call('view:clear');
        } catch (\Throwable $e) {}

        return back()->with('success', '¡Logo oficial actualizado con éxito! Se aplicará automáticamente en notas de venta, notas de cotización en PDF, login, barra lateral y en todo el sistema.');
    }

    // ==========================================
    // MÉTODOS PARA FACTURACIÓN ELECTRÓNICA Y SUNAT
    // ==========================================
    public function updateFiscal(Request $request)
    {
        if (!Configuracion::modalidadPeruActiva()) {
            return back()->with('error', 'La modalidad de Perú y Facturación SUNAT está deshabilitada. Habilítala primero desde Configuración.');
        }

        $request->validate([
            'ruc'                => 'required|digits:11',
            'razon_social'       => 'required|string|max:255',
            'nombre_comercial'   => 'nullable|string|max:255',
            'direccion_fiscal'   => 'nullable|string|max:255',
            'ubigeo'             => 'nullable|string|max:6',
            'regimen_tributario' => 'required|in:NRUS,RER,RMT,RG',
            'porcentaje_igv'     => 'nullable|numeric|min:0|max:50',
            'sunat_entorno'      => 'required|in:SIMULADO,BETA,PRODUCCION',
            'certificado'        => 'nullable|file|max:5120', // máx 5MB
        ], [
            'ruc.required'          => 'El RUC es obligatorio.',
            'ruc.digits'            => 'El RUC debe tener exactamente 11 dígitos numéricos.',
            'razon_social.required' => 'La Razón Social es obligatoria.',
        ]);

        $config = \App\Models\ConfiguracionFiscal::datos();
        $config->ruc                   = $request->ruc;
        $config->razon_social          = $request->razon_social;
        $config->nombre_comercial      = $request->nombre_comercial ?: $request->razon_social;
        $config->direccion_fiscal      = $request->direccion_fiscal;
        $config->ubigeo                = $request->ubigeo ?: '230101';
        $config->codigo_establecimiento= $request->codigo_establecimiento ?: '0000';
        $config->telefono              = $request->telefono;
        $config->regimen_tributario    = $request->regimen_tributario;
        $config->aplica_igv            = $request->boolean('aplica_igv');
        if ($request->filled('porcentaje_igv')) {
            $config->porcentaje_igv = round(floatval($request->porcentaje_igv), 2);
        }
        $config->permite_notas_venta   = $request->boolean('permite_notas_venta');
        $config->permite_boletas       = $request->boolean('permite_boletas');
        $config->permite_facturas      = $request->boolean('permite_facturas');
        $config->sunat_entorno         = $request->sunat_entorno;
        $config->sunat_usuario_sol     = $request->sunat_usuario_sol;

        if ($request->filled('sunat_clave_sol')) {
            $config->sunat_clave_sol = $request->sunat_clave_sol;
        }

        if ($request->filled('certificado_clave')) {
            $config->certificado_clave = $request->certificado_clave;
        }

        // Subida de Certificado Digital .p12 / .pfx
        if ($request->hasFile('certificado')) {
            $file = $request->file('certificado');
            $dir = storage_path('app/sunat/certificados');
            if (!file_exists($dir)) {
                @mkdir($dir, 0755, true);
            }
            $certName = 'certificado_' . time() . '.' . $file->getClientOriginalExtension();
            $file->move($dir, $certName);
            $config->certificado_path = 'sunat/certificados/' . $certName;
        }

        $config->save();
        \App\Models\ConfiguracionFiscal::limpiarCache();

        return back()->with('success', '¡Configuración fiscal y tributaria actualizada correctamente!');
    }

    public function updateSerie(Request $request, $id)
    {
        if (!Configuracion::modalidadPeruActiva()) {
            return back()->with('error', 'La modalidad de Perú y Facturación SUNAT está deshabilitada. Habilítala primero desde Configuración.');
        }

        $serie = \App\Models\SerieComprobante::findOrFail($id);

        $request->validate([
            'serie'              => 'required|string|max:10|unique:series_comprobantes,serie,' . $serie->id,
            'correlativo_actual' => 'required|integer|min:0',
        ]);

        $nuevoCorrelativo = intval($request->correlativo_actual);
        $nuevaSerieNombre = strtoupper(trim($request->serie));
        $maxEmitido = intval(\App\Models\Venta::where('serie', $serie->serie)->max('correlativo') ?? 0);

        if ($nuevoCorrelativo < $maxEmitido) {
            return back()->withErrors([
                "No puedes reducir el correlativo de {$serie->serie} a {$nuevoCorrelativo} porque ya existen comprobantes emitidos hasta el correlativo #{$maxEmitido}."
            ]);
        }

        $serie->serie = $nuevaSerieNombre;
        $serie->correlativo_actual = $nuevoCorrelativo;
        $serie->activo = $request->boolean('activo');
        $serie->save();

        return back()->with('success', "Serie {$serie->serie} actualizada correctamente.");
    }
}
