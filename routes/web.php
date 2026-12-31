<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ProductoController;
use App\Http\Controllers\PrecioController;
use App\Http\Controllers\InventarioController;
use App\Http\Controllers\PosController;
use App\Http\Controllers\VentaController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\ConfiguracionController;
use App\Http\Controllers\UsuarioController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ArqueoController;
use App\Http\Controllers\GastoController;
use App\Http\Controllers\GastoFijoController;
use App\Http\Controllers\CajaChicaController;
use App\Http\Controllers\ReporteController;
use App\Http\Controllers\ClienteController;
use App\Http\Controllers\CotizacionController;
use App\Http\Controllers\TipoCambioController;
use App\Http\Controllers\EmpleadoController;
use App\Http\Controllers\EmpleadoMovimientoController;
use App\Http\Controllers\PlanillaController;
use App\Http\Controllers\ComprobanteController;
use App\Http\Controllers\FacturacionConsolidadaController;
use App\Http\Controllers\GuiaController;
use App\Http\Controllers\ComprasController;
use App\Http\Controllers\ProveedorController;

// ============================================================
// 1. RUTAS PÚBLICAS DE AUTENTICACIÓN (LOGIN)
// ============================================================
Route::middleware(['guest'])->group(function () {
    Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
});

// ============================================================
// 2. RUTAS PROTEGIDAS DEL SISTEMA (REQUIEREN INICIO DE SESIÓN)
// ============================================================
Route::middleware(['auth', 'usuario_activo'])->group(function () {
    
    // Cierre de Sesión y Keep-Alive
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/ping-session', function () {
        return response()->json(['status' => 'active', 'timestamp' => time()]);
    });

    // Raíz y Dashboard de Inicio
    Route::get('/', function () {
        return redirect()->route('inicio');
    });
    Route::get('/inicio', [HomeController::class, 'index'])->name('inicio');
    Route::get('/dashboard', [HomeController::class, 'index'])->name('dashboard');
    Route::get('/guia', [GuiaController::class, 'index'])->name('guia.index');

    // Rutas para Cotización y Tipo de Cambio en Vivo (Ragnar Capital BOB / PEN)
    Route::get('/tipo-cambio/actual', [TipoCambioController::class, 'actual'])->name('tipo-cambio.actual');
    Route::post('/tipo-cambio/actualizar', [TipoCambioController::class, 'actualizarAjax'])->middleware('permiso:tipo_cambio')->name('tipo-cambio.actualizar');
    Route::post('/tipo-cambio/convertir', [TipoCambioController::class, 'convertirAjax'])->name('tipo-cambio.convertir');

    // ============================================================
    // MÓDULO 1: PUNTO DE VENTA (POS)
    // ============================================================
    Route::middleware(['permiso:pos'])->group(function () {
        Route::get('/pos', [PosController::class, 'index']);
        Route::get('/pos/productos-ajax', [PosController::class, 'productosAjax']);
        Route::post('/pos/cobrar', [PosController::class, 'cobrar']);
    });

    // ============================================================
    // MÓDULO 2: CATÁLOGO DE PRODUCTOS
    // ============================================================
    Route::middleware(['permiso:productos'])->group(function () {
        Route::get('/productos', [ProductoController::class, 'index'])->name('productos.index');
        Route::get('/productos/exportar/excel', [ProductoController::class, 'exportarExcel'])->name('productos.exportar.excel');
        Route::get('/productos/precios', [PrecioController::class, 'index'])->name('productos.precios');
        Route::get('/productos/precios/historial', [PrecioController::class, 'historial'])->name('productos.precios.historial');
        Route::get('/productos/precios/plantilla', [PrecioController::class, 'plantilla'])->name('productos.precios.plantilla');
        Route::post('/productos/precios/vista-previa/{metodo}', [PrecioController::class, 'previsualizar'])
            ->whereIn('metodo', ['porcentaje', 'excel', 'lista', 'pos'])->name('productos.precios.previsualizar');
        Route::post('/productos/precios/aplicar', [PrecioController::class, 'aplicar'])->name('productos.precios.aplicar');
        Route::get('/productos/rentabilidad', [ProductoController::class, 'rentabilidadAjax'])->name('productos.rentabilidad');
        Route::get('/productos/rentabilidad/excel', [ProductoController::class, 'exportarRentabilidadExcel'])->name('productos.rentabilidad.excel');
        Route::get('/productos/rentabilidad/clientes', [ProductoController::class, 'clientesRentabilidadAjax'])->name('productos.rentabilidad.clientes');
        Route::get('/productos/generar-codigo', [ProductoController::class, 'generarCodigoAjax']);
        Route::post('/productos', [ProductoController::class, 'store']);
        Route::put('/productos/{id}', [ProductoController::class, 'update']);
        Route::delete('/productos/{id}', [ProductoController::class, 'destroy']);
        Route::post('/categorias', [ProductoController::class, 'storeCategoria']);
    });

    // MÓDULO: COMPRAS Y PROVEEDORES
    Route::middleware(['permiso:compras'])->group(function () {
        Route::get('/compras', [ComprasController::class, 'index'])->name('compras.index');
        Route::get('/compras/flujo', [ComprasController::class, 'flujo'])->name('compras.flujo');
        Route::get('/compras/flujo/excel', [ComprasController::class, 'exportarFlujoExcel'])->name('compras.flujo.excel');
        Route::get('/compras/proveedores/{id}', [ProveedorController::class, 'show'])->name('compras.proveedores.show');
        Route::post('/compras/proveedores', [ProveedorController::class, 'store'])->name('compras.proveedores.store');
        Route::put('/compras/proveedores/{id}', [ProveedorController::class, 'update'])->name('compras.proveedores.update');
        Route::post('/compras/proveedores/{id}/estado', [ProveedorController::class, 'toggleEstado'])->name('compras.proveedores.estado');
    });

    // Alta rápida desde Inventario (usa el permiso ya existente del módulo).
    Route::middleware(['permiso:inventario'])->post('/inventario/proveedores/rapido', [ProveedorController::class, 'storeRapido'])->name('inventario.proveedores.rapido');

    // ============================================================
    // MÓDULO 3: GESTIÓN DE INVENTARIO Y STOCK
    // ============================================================
    Route::middleware(['permiso:inventario'])->group(function () {
        Route::get('/inventario/exportar/excel', [InventarioController::class, 'exportarExcel'])->name('inventario.exportar.excel');
        Route::get('/inventario', [InventarioController::class, 'index']);
        Route::post('/inventario', [InventarioController::class, 'store']);
    });

    // ============================================================
    // MÓDULO 4: HISTORIAL DE VENTAS Y COMPROBANTES (SUNAT)
    // ============================================================
    Route::middleware(['permiso:ventas'])->group(function () {
        Route::get('/ventas', [VentaController::class, 'index'])->name('ventas.index');
        
        // Facturación Consolidada de Notas de Venta (debe ir antes de /ventas/{id})
        Route::get('/ventas/consolidar', [FacturacionConsolidadaController::class, 'index'])->name('ventas.consolidar');
        Route::get('/ventas/consolidar/cliente/{id}', [FacturacionConsolidadaController::class, 'notasCliente'])->name('ventas.consolidar.cliente');
        Route::post('/ventas/consolidar/procesar', [FacturacionConsolidadaController::class, 'procesar'])->name('ventas.consolidar.procesar');

        // Detalle de Venta y Comprobante
        Route::get('/ventas/{id}', [VentaController::class, 'show'])->name('ventas.show');
        Route::get('/ventas/{id}/pdf', [VentaController::class, 'pdf'])->name('ventas.pdf');
        Route::post('/ventas/{id}/abono', [VentaController::class, 'registrarAbono'])->name('ventas.abono');

        // Emisión y Descargas Electrónicas SUNAT
        Route::post('/comprobantes/{id}/emitir', [ComprobanteController::class, 'emitirSunat'])->name('comprobantes.emitir');
        Route::get('/comprobantes/{id}/xml', [ComprobanteController::class, 'descargarXml'])->name('comprobantes.xml');
        Route::get('/comprobantes/{id}/cdr', [ComprobanteController::class, 'descargarCdr'])->name('comprobantes.cdr');
        Route::get('/comprobantes/{id}/imprimir/{formato?}', [ComprobanteController::class, 'imprimir'])->name('comprobantes.imprimir');
    });

    // Sub-permiso de Anulación y Corrección de Ventas (requiere permiso de ventas y anular_ventas)
    Route::post('/ventas/{id}/anular', [VentaController::class, 'anular'])->middleware(['permiso:ventas', 'permiso:anular_ventas'])->name('ventas.anular');
    Route::get('/ventas/{id}/corregir/productos', [VentaController::class, 'buscarProductosCorreccion'])->middleware(['permiso:ventas', 'permiso:anular_ventas'])->name('ventas.corregir.productos');
    Route::get('/ventas/{id}/corregir', [VentaController::class, 'corregir'])->middleware(['permiso:ventas', 'permiso:anular_ventas'])->name('ventas.corregir');
    Route::post('/ventas/{id}/corregir', [VentaController::class, 'guardarCorreccion'])->middleware(['permiso:ventas', 'permiso:anular_ventas'])->name('ventas.corregir.guardar');

    // ============================================================
    // MÓDULO 5: CLIENTES REGULARES Y FRECUENTES
    // ============================================================
    Route::middleware(['permiso:clientes'])->group(function () {
        Route::get('/clientes', [ClienteController::class, 'index']);
        Route::post('/clientes', [ClienteController::class, 'store']);
        Route::get('/clientes/buscar', [ClienteController::class, 'buscarAjax']);
        Route::get('/clientes/{id}', [ClienteController::class, 'show']);
        Route::put('/clientes/{id}', [ClienteController::class, 'update']);
        Route::post('/clientes/{id}/abono', [ClienteController::class, 'registrarAbono']);
        Route::delete('/clientes/{id}', [ClienteController::class, 'destroy']);
    });

    // ============================================================
    // MÓDULO 5B: COTIZACIONES (CLIENTES Y TIENDAS EXTERNAS)
    // ============================================================
    Route::middleware(['permiso:cotizaciones'])->group(function () {
        Route::get('/cotizaciones', [CotizacionController::class, 'index'])->name('cotizaciones.index');
        Route::get('/cotizaciones/crear', [CotizacionController::class, 'create'])->name('cotizaciones.create');
        Route::get('/cotizaciones/productos/buscar', [CotizacionController::class, 'buscarProductos'])->name('cotizaciones.productos.buscar');
        Route::post('/cotizaciones', [CotizacionController::class, 'store'])->name('cotizaciones.store');
        Route::get('/cotizaciones/{id}/pdf', [CotizacionController::class, 'pdf'])->name('cotizaciones.pdf');
        Route::get('/cotizaciones/{id}/imprimir', [CotizacionController::class, 'imprimir'])->name('cotizaciones.imprimir');
        Route::get('/cotizaciones/{id}/recotizar', [CotizacionController::class, 'recotizar'])->name('cotizaciones.recotizar');
        Route::get('/cotizaciones/{id}/editar', [CotizacionController::class, 'edit'])->name('cotizaciones.edit');
        Route::get('/cotizaciones/{id}', [CotizacionController::class, 'show'])->name('cotizaciones.show');
        Route::put('/cotizaciones/{id}', [CotizacionController::class, 'update'])->name('cotizaciones.update');
        Route::post('/cotizaciones/{id}/estado', [CotizacionController::class, 'cambiarEstado'])->name('cotizaciones.estado');
        Route::delete('/cotizaciones/{id}', [CotizacionController::class, 'destroy'])->name('cotizaciones.destroy');
    });

    // ============================================================
    // MÓDULO 6: CAJA Y FINANZAS (TURNOS, GASTOS Y CAJA CHICA)
    // ============================================================
    Route::middleware(['permiso:arqueos'])->group(function () {
        // Gaveta de Efectivo (Sesiones y Cierres)
        Route::redirect('/arqueos', '/arqueos/sesion');
        Route::redirect('/arqueos/crear', '/arqueos/sesion');
        Route::get('/arqueos/sesion', [ArqueoController::class, 'sesionActual'])->name('arqueos.sesion');
        Route::get('/arqueos/sesion/{id}/detalle', [ArqueoController::class, 'detalleSesion'])->name('arqueos.sesion.detalle');
        Route::post('/arqueos/abrir', [ArqueoController::class, 'abrirCaja'])->name('arqueos.abrir');
        Route::post('/arqueos/cerrar', [ArqueoController::class, 'cerrarCaja'])->name('arqueos.cerrar');
        Route::post('/arqueos/movimiento', [ArqueoController::class, 'registrarMovimiento'])->name('arqueos.movimiento');
        Route::post('/arqueos', [ArqueoController::class, 'store']);
        Route::get('/arqueos/{id}', [ArqueoController::class, 'show']);
        Route::get('/arqueos/{id}/excel', [ArqueoController::class, 'exportarExcel']);

    });

    // MODULO 6B: GASTOS, PAGOS FIJOS Y CAJA CHICA (JEFATURA)
    Route::middleware(['permiso:finanzas'])->group(function () {
        // Gastos Operativos
        Route::get('/finanzas/gastos', [GastoController::class, 'index'])->name('finanzas.gastos.index');
        Route::post('/finanzas/gastos', [GastoController::class, 'store'])->name('finanzas.gastos.store');
        Route::delete('/finanzas/gastos/{id}', [GastoController::class, 'destroy'])->name('finanzas.gastos.destroy');
        Route::get('/finanzas/gastos/excel', [GastoController::class, 'exportarExcel'])->name('finanzas.gastos.excel');

        // Gastos Fijos (Plantillas y Pagos Periódicos)
        Route::post('/finanzas/gastos-fijos', [GastoFijoController::class, 'store'])->name('finanzas.gastosfijos.store');
        Route::put('/finanzas/gastos-fijos/{id}', [GastoFijoController::class, 'update'])->name('finanzas.gastosfijos.update');
        Route::post('/finanzas/gastos-fijos/{id}/toggle', [GastoFijoController::class, 'toggleActivo'])->name('finanzas.gastosfijos.toggle');
        Route::post('/finanzas/gastos-fijos/{id}/pagar', [GastoFijoController::class, 'marcarPagado'])->name('finanzas.gastosfijos.pagar');

        // Caja Chica (Fondo Fijo)
        Route::get('/finanzas/caja-chica', [CajaChicaController::class, 'index'])->name('finanzas.cajachica.index');
        Route::post('/finanzas/caja-chica/reposicion', [CajaChicaController::class, 'storeReposicion'])->name('finanzas.cajachica.reposicion');
        Route::post('/finanzas/caja-chica/gasto', [CajaChicaController::class, 'storeGasto'])->name('finanzas.cajachica.gasto');
        Route::post('/finanzas/caja-chica/ajuste', [CajaChicaController::class, 'storeAjuste'])->name('finanzas.cajachica.ajuste');
        Route::get('/finanzas/caja-chica/excel', [CajaChicaController::class, 'exportarExcel'])->name('finanzas.cajachica.excel');
    });

    // ============================================================
    // MÓDULO 7: REPORTES Y CIERRE DE MES
    // ============================================================
    Route::middleware(['permiso:reportes'])->group(function () {
        Route::get('/reportes', [ReporteController::class, 'hub']);
        Route::get('/reportes/ventas', [ReporteController::class, 'ventas']);
        Route::get('/reportes/ventas/excel', [ReporteController::class, 'exportarVentasExcel']);
        Route::get('/reportes/excel', [ReporteController::class, 'exportarVentasExcel']);

        Route::get('/reportes/productos', [ReporteController::class, 'productos'])->name('reportes.productos');
        Route::get('/reportes/productos/excel', [ReporteController::class, 'exportarProductosExcel'])->name('reportes.productos.excel');

        Route::get('/reportes/finanzas', [ReporteController::class, 'finanzas'])->name('reportes.finanzas');
        Route::get('/reportes/finanzas/excel', [ReporteController::class, 'exportarFinanzasExcel'])->name('reportes.finanzas.excel');

        Route::get('/reportes/cierre-mes', [ReporteController::class, 'cierreMes']);
        Route::get('/reportes/cierre-mes/datos', [ReporteController::class, 'datosCierreMes']);
        Route::get('/reportes/cierre-mes/notas-producto', [ReporteController::class, 'notasProductoCierreMes']);
        Route::post('/reportes/cierre-mes/cerrar', [ReporteController::class, 'storeCierreMes']);
        Route::post('/reportes/cierre-mes/reabrir', [ReporteController::class, 'reabrirCierreMes']);
        Route::post('/reportes/cierre-mes/toggle-check', [ReporteController::class, 'toggleCheckCierreMes']);
        Route::post('/reportes/cierre-mes/check-all', [ReporteController::class, 'checkAllCierreMes']);
        Route::get('/reportes/cierre-mes/excel', [ReporteController::class, 'exportarCierreMesExcel']);
    });

    // ============================================================
    // MÓDULO RRHH: RECURSOS HUMANOS Y PLANILLAS
    // ============================================================
    Route::middleware(['permiso:rrhh'])->group(function () {
        // Personal / Empleados
        Route::get('/rrhh/empleados', [EmpleadoController::class, 'index'])->name('rrhh.empleados.index');
        Route::post('/rrhh/empleados', [EmpleadoController::class, 'store'])->name('rrhh.empleados.store');
        Route::put('/rrhh/empleados/{id}', [EmpleadoController::class, 'update'])->name('rrhh.empleados.update');
        Route::post('/rrhh/empleados/{id}/toggle', [EmpleadoController::class, 'toggleEstado'])->name('rrhh.empleados.toggle');

        // Novedades y Movimientos (Adelantos, Bonos, Descuentos)
        Route::get('/rrhh/movimientos', [EmpleadoMovimientoController::class, 'index'])->name('rrhh.movimientos.index');
        Route::post('/rrhh/movimientos', [EmpleadoMovimientoController::class, 'store'])->name('rrhh.movimientos.store');
        Route::delete('/rrhh/movimientos/{id}', [EmpleadoMovimientoController::class, 'destroy'])->name('rrhh.movimientos.destroy');

        // Planilla Mensual de Sueldos
        Route::get('/rrhh/planillas', [PlanillaController::class, 'index'])->name('rrhh.planillas.index');
        Route::post('/rrhh/planillas/generar', [PlanillaController::class, 'generar'])->name('rrhh.planillas.generar');
        Route::post('/rrhh/planillas/detalles/{id}/pagar', [PlanillaController::class, 'pagarSueldo'])->name('rrhh.planillas.pagar');
        Route::post('/rrhh/planillas/{id}/cerrar', [PlanillaController::class, 'cerrar'])->name('rrhh.planillas.cerrar');
        Route::get('/rrhh/planillas/boleta/{id}', [PlanillaController::class, 'imprimirBoleta'])->name('rrhh.planillas.boleta');
    });

    // ============================================================
    // MÓDULO 8: ADMINISTRACIÓN DE USUARIOS
    // ============================================================
    Route::middleware(['permiso:usuarios'])->group(function () {
        Route::get('/usuarios', [UsuarioController::class, 'index']);
        Route::post('/usuarios', [UsuarioController::class, 'store']);
        Route::put('/usuarios/{id}', [UsuarioController::class, 'update']);
        Route::post('/usuarios/{id}/estado', [UsuarioController::class, 'toggleActivo'])->name('usuarios.estado');
        Route::delete('/usuarios/{id}', [UsuarioController::class, 'destroy']);
    });

    // ============================================================
    // MÓDULO 9: CONFIGURACIÓN DEL SISTEMA
    // ============================================================
    Route::middleware(['permiso:configuracion'])->group(function () {
        Route::get('/configuracion', [ConfiguracionController::class, 'index']);
        Route::post('/configuracion/marcas', [ConfiguracionController::class, 'storeMarca']);
        Route::put('/configuracion/marcas/{id}', [ConfiguracionController::class, 'updateMarca']);
        Route::delete('/configuracion/marcas/{id}', [ConfiguracionController::class, 'destroyMarca']);

        Route::post('/configuracion/unidades', [ConfiguracionController::class, 'storeUnidad']);
        Route::put('/configuracion/unidades/{id}', [ConfiguracionController::class, 'updateUnidad']);
        Route::delete('/configuracion/unidades/{id}', [ConfiguracionController::class, 'destroyUnidad']);

        Route::post('/configuracion/categorias', [ConfiguracionController::class, 'storeCategoria']);
        Route::post('/configuracion/categorias/asignar-masivo', [ConfiguracionController::class, 'asignarCategoriaMasiva']);
        Route::put('/configuracion/categorias/{id}', [ConfiguracionController::class, 'updateCategoria']);
        Route::delete('/configuracion/categorias/{id}', [ConfiguracionController::class, 'destroyCategoria']);

        Route::post('/configuracion/qr', [ConfiguracionController::class, 'updateQr']);
        Route::post('/configuracion/qr-toggle', [ConfiguracionController::class, 'toggleQrModal']);
        Route::post('/configuracion/logo', [ConfiguracionController::class, 'updateLogo']);
        Route::get('/configuracion/base-datos/exportar', [ConfiguracionController::class, 'exportarBaseDatos'])->name('configuracion.baseDatos.exportar');
        Route::post('/configuracion/ajustes', [ConfiguracionController::class, 'updateAjustes']);
        Route::post('/configuracion/nombre-sistema', [ConfiguracionController::class, 'actualizarNombreSistema'])->name('configuracion.nombreSistema');
        Route::post('/configuracion/moneda', [ConfiguracionController::class, 'updateMoneda'])->name('configuracion.moneda');
        Route::post('/configuracion/modalidad-peru', [ConfiguracionController::class, 'updateModalidadPeru'])->name('configuracion.modalidadPeru');
        Route::post('/configuracion/fiscal', [ConfiguracionController::class, 'updateFiscal'])->name('configuracion.fiscal');
        Route::put('/configuracion/series/{id}', [ConfiguracionController::class, 'updateSerie'])->name('configuracion.series');
    });

});
