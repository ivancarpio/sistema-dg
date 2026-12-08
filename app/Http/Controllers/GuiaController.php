<?php

namespace App\Http\Controllers;

use App\Models\Configuracion;
use App\Models\ConfiguracionFiscal;
use Illuminate\Support\Facades\Auth;

class GuiaController extends Controller
{
    /**
     * Muestra el Centro de Guía, Ayuda y Manual Operativo del Sistema DG.
     */
    public function index()
    {
        $usuario = Auth::user();
        $monedaSimbolo = Configuracion::monedaSimbolo();
        $paisOperacion = Configuracion::paisOperacion();
        $configFiscal = ConfiguracionFiscal::datos();

        $modulosGuia = $this->construirModulosGuia($monedaSimbolo, $paisOperacion, $configFiscal, $usuario);
        $rutinasOperativas = $this->construirRutinasOperativas();
        $emergencias = $this->construirEmergencias();

        return view('guia.index', compact(
            'usuario',
            'monedaSimbolo',
            'paisOperacion',
            'configFiscal',
            'modulosGuia',
            'rutinasOperativas',
            'emergencias'
        ));
    }

    /**
     * Construye el manual detallado de cada módulo, sus botones/esquinas,
     * buenas prácticas (qué hacer), errores a evitar (qué no hacer) y solución de fallos.
     */
    private function construirModulosGuia(string $sim, string $pais, ConfiguracionFiscal $fiscal, $usuario): array
    {
        $acceso = fn(?string $permiso) => $permiso === null || ($usuario && $usuario->tienePermiso($permiso));
        $peruActivo = Configuracion::modalidadPeruActiva();

        $modulos = [
            [
                'id'        => 'inicio',
                'categoria' => 'Operación Diaria',
                'titulo'    => '1. Dashboard y Tablero Ejecutivo',
                'subtitulo' => 'Métricas mensuales, gráficos, tipo de cambio en vivo, alertas de stock y últimas ventas.',
                'ruta'      => '/inicio',
                'permiso'   => null,
                'tiene_acceso' => true,
                'icono'     => 'bi-grid-1x2-fill',
                'pasos'     => [
                    ['titulo' => 'Revisar el período consultado', 'detalle' => 'Usa el selector superior de Mes y Año (ej. "Mes en Curso" o "Historial Archivado") para comparar tus ventas de cualquier mes anterior sin afectar la operación del día.'],
                    ['titulo' => 'Consultar o sincronizar Tipo de Cambio', 'detalle' => 'En la barra de Tipo de Cambio (1 S/ = Bs. X.XX), pulsa el botón de sincronización para traer la cotización del día o abre la Calculadora rápida S/ ↔ Bs.'],
                    ['titulo' => 'Analizar los 4 KPIs y gráficos principales', 'detalle' => 'Revisa Ventas del mes, Rentabilidad estimada, Operaciones del día y Total Por Cobrar; explora Ventas Mensuales, Top 5/10 Productos, Flujo Diario (7/15/30/Mes) y el embudo Top 10 Clientes.'],
                    ['titulo' => 'Atender alertas operativas al instante', 'detalle' => 'Haz clic en las Alertas de Stock Crítico para ir directo a Inventario o haz clic en el ojo/PDF de Últimas Ventas en Tiempo Real.'],
                ],
                'esquinas' => [
                    ['elemento' => 'Selector Mes / Año (#btnDropdownPeriodo)', 'funcion' => 'Cambia todo el tablero al mes/año elegido con flechas o botones de 3 letras (Ene–Dic).'],
                    ['elemento' => 'Widget Tipo de Cambio + Calculadora', 'funcion' => 'Muestra Venta y Compra (BOB ↔ PEN), permite actualizar tasa desde la API y convertir montos rápido.'],
                    ['elemento' => 'Tarjeta Rentabilidad', 'funcion' => 'Calcula ganancia según costos unitarios; si los productos vendidos aún no tienen costo registrado (> 0), aplica un estimado del 35%.'],
                    ['elemento' => 'Embudo Top 10 Clientes', 'funcion' => 'Al hacer clic en un cliente abre una ventana con su total comprado y acceso directo al módulo Clientes.'],
                ],
                'si_hacer' => [
                    'Mantén actualizado el Costo Unitario de todos los productos en el catálogo para que la Rentabilidad refleje la ganancia real y no el estimado de respaldo del 35%.',
                    'Sincroniza el Tipo de Cambio al iniciar el día si trabajas cotizaciones o equivalencias Perú ↔ Bolivia.',
                    'Revisa cada mañana la tarjeta de Alertas de Stock Crítico para planificar reposiciones a tiempo.',
                ],
                'no_hacer' => [
                    'No tomes estadísticas históricas fuera del mes consultado esperando datos de años previos cuando el mes seleccionado no tuvo ventas.',
                    'No asumas un margen negativo o cero sin revisar los costos unitarios reales cargados en cada producto.',
                ],
                'problemas' => [
                    ['problema' => 'El botón de actualizar Tipo de Cambio falla o no responde', 'causa' => 'El servidor externo de tipo de cambio no respondió o no hay conexión a internet.', 'solucion' => 'El sistema te mostrará una notificación explicativa; verifica tu conexión o consulta en Cotizaciones -> Historial TC la última tasa vigente guardada.'],
                    ['problema' => 'La tarjeta Rentabilidad muestra exactamente 35% de las ventas', 'causa' => 'Los productos vendidos en ese período aún tienen Costo Unitario en 0.', 'solucion' => 'Entra a Productos y registra el Costo real de cada artículo para ver el margen calculado con factor de conversión incluido.'],
                    ['problema' => 'Un producto aparece en Alertas de Stock Crítico', 'causa' => 'Su stock físico es menor o igual a su Stock Mínimo configurado (o ≤ 5 si tiene mínimo en 0), exactamente alineado con Productos.', 'solucion' => 'Registra una reposición en Inventario o ajusta su Stock Mínimo en Productos.'],
                ],
            ],
            [
                'id'        => 'pos',
                'categoria' => 'Operación Diaria',
                'titulo'    => '2. Punto de Venta (POS)',
                'subtitulo' => 'Caja rápida, búsqueda de productos, unidad dual, clientes y emisión de Nota, Boleta o Factura.',
                'ruta'      => '/pos',
                'permiso'   => 'pos',
                'tiene_acceso' => $acceso('pos'),
                'icono'     => 'bi-cart-check-fill',
                'pasos'     => [
                    ['titulo' => 'Buscar y agregar productos del catálogo izquierdo', 'detalle' => 'Busca por nombre, código, marca o categoría. Si el producto tiene segunda unidad (ej. Caja o Paquete), selecciona la unidad en el selector del producto antes de pulsar Agregar.'],
                    ['titulo' => 'Ajustar cantidades, unidad y tarifa en el carrito', 'detalle' => 'Usa los botones - / +, escribe la cantidad directa, o haz clic en el badge de unidad o de tarifa (P. Venta / P. Cliente) dentro del ítem. El carrito se guarda automáticamente en el navegador.'],
                    ['titulo' => 'Elegir el comprobante', 'detalle' => 'Selecciona Nota de Venta para ventas internas, Boleta o Factura si corresponde. Las notas creadas por el sistema reciben un número automático como T001-1. El campo «Nº de Nota de Venta Física» solo se llena si ya entregaste una nota de un talonario impreso; en ese caso escribe el número que aparece en el papel.'],
                    ['titulo' => 'Seleccionar Lista de Precios y Cliente', 'detalle' => 'Elige Cliente Ocasional o Regular, usa el botón "Varios", el buscador predictivo o el botón "Ferreterías". Si es Cliente Regular registrado, se autocompletan sus datos y precios mayoristas.'],
                    ['titulo' => 'Elegir Método de Pago y Cobrar', 'detalle' => 'Selecciona Efectivo, QR Simple (muestra código QR) o Por Pagar (permite registrar adelanto opcional). Pulsa Cobrar y descarga o imprime el ticket.'],
                ],
                'esquinas' => [
                    ['elemento' => 'Banner Superior de Caja Abierta / Cerrada', 'funcion' => 'Indica el turno activo en Gaveta y efectivo esperado.'],
                    ['elemento' => 'Botón Actualizar (#btnActualizarCatalogoPos)', 'funcion' => 'Recarga stock y precios recientes del catálogo sin borrar los ítems que ya tienes en el carrito.'],
                    ['elemento' => 'Banner Carrito Guardado (Cola)', 'funcion' => 'Si recargas la página con productos cargados, te permite Continuar o Descartar el carrito anterior.'],
                    ['elemento' => 'Caja Equivalente S/ ↔ Bs.', 'funcion' => 'Muestra la equivalencia en la moneda vecina con el tipo de cambio vigente en el sistema.'],
                    ['elemento' => 'Corrección de Ventas Emitidas', 'funcion' => 'Si necesitas ajustar productos, cantidades o precios de una venta ya guardada, ve a Historial de Ventas y usa el botón "Corregir".'],
                ],
                'si_hacer' => [
                    'Abre primero tu turno en Caja y Finanzas -> Gaveta de Efectivo con el efectivo inicial real antes de iniciar ventas.',
                    'Deja «Nº de Nota de Venta Física» vacío para una nota generada por el sistema. No uses ese campo para boletas o facturas: sus números los genera el sistema.',
                    'Cuando emitas Boleta mayor a S/ 700, ingresa el nombre real del cliente (no "Cliente Varios") y su DNI/CE de al menos 7 dígitos.',
                    'Verifica el stock disponible en unidad base antes de cambiar una fila del carrito a Caja/Paquete.',
                ],
                'no_hacer' => [
                    'NO intentes emitir Factura (F001) sin RUC de 11 dígitos ni Boleta (B001) mayor a S/ 700 sin DNI/CE y nombre real del cliente.',
                    'NO dejes el carrito inactivo sin movimiento durante 15 minutos seguidos; mientras operes en pantalla el sistema renueva tu sesión automáticamente cada 4 minutos.',
                    'NO anules una venta cuando solo hubo un error en un producto o devolución parcial; usa "Corregir" desde Historial de Ventas para conservar la fecha original y mover solo la diferencia.',
                    'NO intentes vender más unidades físicas del stock disponible en catálogo (el POS valida en conjunto unidades base y secundarias con bloqueo concurrente).',
                ],
                'problemas' => [
                    ['problema' => 'Un producto recién ingresado no aparece en el buscador del POS', 'causa' => 'El POS solo lista productos con stock mayor a 0 y la lista puede estar cargada antes del ingreso.', 'solucion' => 'Pulsa el botón "Actualizar" arriba del catálogo del POS o confirma en Productos que el stock sea > 0.'],
                    ['problema' => 'Al pulsar Cobrar aparece error de validación SUNAT o Stock insuficiente', 'causa' => 'Falta DNI (>700), RUC (Factura) o el stock real bajó por otra caja.', 'solucion' => 'Tu carrito completo (productos, cliente, documento y tarifa) se conserva intacto; corrige el dato faltante y vuelve a cobrar.'],
                    ['problema' => 'El modal QR cerró sin terminar la venta', 'causa' => 'Se canceló la confirmación antes de enviar al servidor.', 'solucion' => 'El botón Cobrar se rehabilita automáticamente para que elijas otro método o reintentes de inmediato.'],
                ],
            ],
            [
                'id'        => 'productos',
                'categoria' => 'Operación Diaria',
                'titulo'    => '3. Catálogo de Productos',
                'subtitulo' => 'Alta y edición de artículos, códigos SKU, unidad dual y precios.',
                'ruta'      => '/productos',
                'permiso'   => 'productos',
                'tiene_acceso' => $acceso('productos'),
                'icono'     => 'bi-box-seam-fill',
                'pasos'     => [
                    ['titulo' => 'Registrar un nuevo producto', 'detalle' => 'Pulsa "+ Nuevo Producto", escribe el nombre (se sugiere o genera código automático), define Precio Venta, Precio Cliente Regular (opcional), Costo Unitario, Categoría, Marca, Unidad Base y Stock Mínimo.'],
                    ['titulo' => 'Configurar Segunda Unidad (Empaque)', 'detalle' => 'Activa el switch de Segunda Unidad si también vendes por Caja/Paquete/Tira: elige la unidad secundaria, cuántas unidades base contiene (Factor de Conversión) y sus precios secundarios obligatorios.'],
                    ['titulo' => 'Consultar compras y proveedores', 'detalle' => 'Entra a "Compras y Proveedores" desde el menú lateral para revisar el Flujo de Compras o consultar las fichas de contacto.'],
                    ['titulo' => 'Exportar el catálogo a Excel', 'detalle' => 'En el selector superior elige "Exportar Catalogo de Productos"; la exportación respeta los filtros visibles. El Flujo de Compras tiene su propia opción de exportación.'],
                ],
                'esquinas' => [
                    ['elemento' => '4 Tarjetas KPI superiores', 'funcion' => 'Total Catálogo, Stock en Tienda (unidades físicas), Stock Crítico y Valor en Tienda (a precio venta).'],
                    ['elemento' => 'Botón Generar Código', 'funcion' => 'Estandariza el código SKU a partir del nombre evitando duplicados.'],
                    ['elemento' => 'Filtros de Catálogo', 'funcion' => 'Búsqueda instantánea, selector por Categoría y filtro de Stock (Crítico, Por agotarse, Óptimo, Sin Stock).'],
                    ['elemento' => 'Acciones de fila (Editar / Eliminar)', 'funcion' => 'Editar actualiza en tiempo real sin recargar; Eliminar bloquea si el producto ya tiene ventas asociadas.'],
                ],
                'si_hacer' => [
                    'Crea productos con Stock Inicial = 0 si vas a registrar Proveedor desde Inventario, o indica su Stock Inicial al crear (el sistema lo anotará automáticamente como Entrada en Kardex).',
                    'Cuando actives Segunda Unidad de venta, rellena siempre el Precio Venta Secundario (el sistema exige un monto > 0).',
                    'Usa el botón de Nueva Categoría junto al filtro si necesitas crear una categoría rápidamente desde Productos.',
                ],
                'no_hacer' => [
                    'NO dejes el Precio Secundario en 0 cuando habilites venta dual: el sistema rechazará guardar precios secundarios vacíos o en cero.',
                    'NO intentes eliminar productos que tengan stock mayor a 0, ventas o ingresos registrados en Kardex.',
                ],
                'problemas' => [
                    ['problema' => 'El sistema no me deja eliminar un producto', 'causa' => 'Por integridad contable, no se borran artículos con stock > 0, con ventas históricas ni con movimientos de compras/Kardex.', 'solucion' => 'Si ya no lo vendes, lleva su stock a 0 desde Inventario -> Salida para que deje de salir en el POS.'],
                    ['problema' => 'La edición rápida modificó stock mínimo o categoría', 'causa' => 'La edición AJAX actualiza al instante la fila, el semáforo de stock y las 4 tarjetas KPI superiores.', 'solucion' => 'No necesitas recargar manualmente; si filtras por Críticos verás el estado actualizado de inmediato.'],
                ],
            ],
            [
                'id'        => 'inventario',
                'categoria' => 'Operación Diaria',
                'titulo'    => '4. Inventario y Kardex',
                'subtitulo' => 'Historial de movimientos (Entradas, Salidas, Devoluciones) y ajustes masivos de stock.',
                'ruta'      => '/inventario',
                'permiso'   => 'inventario',
                'tiene_acceso' => $acceso('inventario'),
                'icono'     => 'bi-diagram-3-fill',
                'pasos'     => [
                    ['titulo' => 'Consultar el Kardex por período o tipo', 'detalle' => 'Al abrir muestra los movimientos de HOY. Puedes cambiar a Semana, Histórico, elegir fechas exactas, buscar producto o filtrar por Entradas, Salidas o Devoluciones.'],
                    ['titulo' => 'Abrir Nuevo Ajuste y definir Tipo/Proveedor', 'detalle' => 'Pulsa "+ Nuevo Ajuste": Paso 1 elige Entrada (Sumar) o Salida (Restar). Si es Entrada por compra, registra el Proveedor y vincula la Cotización si aplica.'],
                    ['titulo' => 'Seleccionar productos uno por uno', 'detalle' => 'Paso 2: busca por nombre, código, marca o unidad; haz clic sobre cada fila deseada para seleccionarla, habilitando su casilla de Cantidad (en unidades base) y Costo unitario.'],
                    ['titulo' => 'Indicar motivo y guardar ajuste', 'detalle' => 'Paso 3: elige un chip rápido o escribe el Motivo claro (mín. 3 caracteres) y pulsa Guardar Ajuste.'],
                ],
                'esquinas' => [
                    ['elemento' => 'Botones Hoy / Semana / Histórico', 'funcion' => 'Consultan movimientos en el servidor según el rango elegido.'],
                    ['elemento' => 'Píldoras Todos / Entradas / Salidas / Devoluciones', 'funcion' => 'Filtran visualmente los movimientos cargados en la pantalla actual.'],
                    ['elemento' => 'Bloque Proveedor / Cotización en Paso 1', 'funcion' => 'Alimenta automáticamente el reporte Flujo de Compras con proveedor, costo e inversión total.'],
                    ['elemento' => 'Columnas Stock Anterior → Movimiento → Saldo Final', 'funcion' => 'Auditoría exacta de cómo cambió cada producto unidad por unidad.'],
                ],
                'si_hacer' => [
                    'Haz clic directamente sobre cada fila de producto que deseas ajustar para asegurarte de que su casilla Cantidad y Costo queden activas y con el número correcto.',
                    'En toda compra o reposición de mercadería registra el Proveedor y el Costo real en unidades base.',
                    'Si ingresas mercadería por ajuste de inventario físico normal, usa un motivo descriptivo (ej. "Reposición factura #123") sin la palabra "devolución".',
                ],
                'no_hacer' => [
                    'NO registres una Salida por una cantidad mayor al stock disponible del producto: el sistema bloqueará el ajuste para evitar desfases contables.',
                    'NO escribas la palabra "devolución" o "anulación" en el motivo de una compra normal, o el historial lo clasificará como Devolución en lugar de Entrada.',
                ],
                'problemas' => [
                    ['problema' => 'El modal indica "Stock insuficiente" al intentar registrar una Salida', 'causa' => 'La cantidad física ingresada supera el stock real disponible en tienda.', 'solucion' => 'Revisa la columna STOCK de la fila seleccionada e ingresa una cantidad menor o igual a las existencias actuales.'],
                    ['problema' => 'No aparecen los movimientos de días anteriores', 'causa' => 'El módulo carga por defecto únicamente los movimientos de HOY.', 'solucion' => 'Haz clic en "Semana" o "Histórico" o define manualmente las fechas Desde / Hasta.'],
                ],
            ],
            [
                'id'        => 'compras',
                'categoria' => 'Inventario y Compras',
                'titulo'    => '5. Compras y Proveedores',
                'subtitulo' => 'Directorio de proveedores e historial de mercadería que ingresa al inventario.',
                'ruta'      => '/compras',
                'permiso'   => 'compras',
                'tiene_acceso' => $acceso('compras'),
                'icono'     => 'bi-truck',
                'pasos'     => [
                    ['titulo' => 'Registrar un proveedor', 'detalle' => 'Entra a Compras y Proveedores, pulsa «Nuevo proveedor» y guarda el nombre. Teléfono, correo, dirección e identificador fiscal son opcionales. Si no conoces algún dato, déjalo vacío.'],
                    ['titulo' => 'Actualizar o archivar un proveedor', 'detalle' => 'Usa el lápiz para editar desde el listado; al guardar volverás al listado. El ojo abre su ficha e historial. Archivar lo oculta de los activos, pero conserva su historial y puedes activarlo otra vez.'],
                    ['titulo' => 'Registrar una compra que ingresa al inventario', 'detalle' => 'Ve a Inventario, elige «Nuevo Ajuste» y selecciona Entrada. Escribe o registra el proveedor, vincula una cotización si aplica, agrega cantidades en unidades base y registra el costo real. Guarda para actualizar el stock y el flujo de compras.'],
                    ['titulo' => 'Consultar el Flujo de Compras', 'detalle' => 'En Compras y Proveedores abre «Flujo de Compras». Filtra por período, proveedor o texto para revisar cantidades, costos e inversión. Puedes exportar el resultado a Excel.'],
                ],
                'esquinas' => [
                    ['elemento' => 'Listado de proveedores', 'funcion' => 'Busca por nombre, contacto, teléfono, correo o identificador fiscal; el filtro de estado permite ver activos, archivados o todos.'],
                    ['elemento' => 'Ficha del proveedor', 'funcion' => 'Muestra sus datos y las entradas de inventario relacionadas. Las entradas antiguas asociadas por nombre también pueden aparecer.'],
                    ['elemento' => 'Flujo de Compras', 'funcion' => 'Resume entradas, unidades y costos. Una entrada sin costo correcto afecta los totales y reportes.'],
                ],
                'si_hacer' => [
                    'Registra cada entrada de mercadería desde Inventario para que el stock y el historial de compras queden vinculados.',
                    'Usa el costo por unidad base y revisa las cantidades antes de guardar.',
                    'Si el proveedor no está en el directorio, puedes escribir su nombre en el ajuste y registrarlo luego en Compras y Proveedores.',
                ],
                'no_hacer' => [
                    'No registres una factura o pago como entrada si la mercadería todavía no ingresó; el ajuste modifica el inventario.',
                    'No borres ni recrees un proveedor para corregir sus datos: edita su ficha para conservar las relaciones históricas.',
                ],
                'problemas' => [
                    ['problema' => 'No aparece una compra en la ficha del proveedor', 'causa' => 'La entrada pudo guardarse solo con texto antiguo, sin vincularse al registro del proveedor, o se registró con otro nombre.', 'solucion' => 'Comprueba el nombre y el período en Flujo de Compras. En adelante elige el proveedor del directorio al registrar la entrada.'],
                    ['problema' => 'No puedo guardar el proveedor porque el nombre ya existe', 'causa' => 'Hay otro registro con el mismo nombre, aunque tenga mayúsculas o espacios distintos.', 'solucion' => 'Busca el nombre en el listado, edita el registro existente y evita crear duplicados.'],
                    ['problema' => 'No puedo abrir Compras y Proveedores', 'causa' => 'Tu usuario no tiene el permiso «Compras».', 'solucion' => 'Solicita al administrador que habilite Compras en Usuarios y Permisos.'],
                ],
            ],
            [
                'id'        => 'ventas',
                'categoria' => 'Comercial y Facturación',
                'titulo'    => '6. Historial de Ventas, Corrección y Anulación',
                'subtitulo' => 'Consulta de comprobantes, cobros de saldos, corrección diferencial sin anular y anulación total.',
                'ruta'      => '/ventas',
                'permiso'   => 'ventas',
                'tiene_acceso' => $acceso('ventas'),
                'icono'     => 'bi-receipt',
                'pasos'     => [
                    ['titulo' => 'Buscar y filtrar ventas', 'detalle' => 'Busca por cliente, número, producto o documento. «Solo Sistema» muestra notas internas generadas por el sistema; «Nota de Venta Física» muestra notas de talonario en papel. Usa los filtros separados de Facturas y Boletas para comprobantes electrónicos.'],
                    ['titulo' => 'Consultar detalle, imprimir o descargar PDF', 'detalle' => 'Haz clic en el Nº de comprobante o el ícono ojo para abrir la vista detallada (/ventas/{id}); o usa el botón rojo PDF para imprimir/descargar al instante.'],
                    ['titulo' => 'Cobrar una nota pendiente', 'detalle' => 'Si una nota aún tiene saldo pendiente y NO fue consolidada, pulsa "Cobrar", elige Efectivo o QR e ingresa el monto.'],
                    ['titulo' => 'Corregir errores puntuales o devoluciones parciales', 'detalle' => 'Sobre una nota activa (con permiso anular_ventas), pulsa "Corregir". El sistema compara ítem por ítem: solo los productos modificados mueven inventario en Kardex, mantiene la fecha original de la venta y te deja elegir si la diferencia de dinero entró/salió hoy en Gaveta o fue solo error de digitación.'],
                    ['titulo' => 'Anular totalmente una venta cancelada o duplicada', 'detalle' => 'Con permiso "anular_ventas", pulsa Anular e indica el motivo (devuelve 100% el stock al Kardex, nunca altera arqueos cerrados de días pasados y libera notas si era consolidada).'],
                ],
                'esquinas' => [
                    ['elemento' => 'Pestaña 2: Clientes Frecuentes', 'funcion' => 'Agrupa todas las ventas por nombre de comprador para detectar clientes ocasionales recurrentes y darlos de alta en Clientes Regulares.'],
                    ['elemento' => 'Badges FAC / BOL / NV y Consolidada / Agrupa', 'funcion' => 'Identifican Factura, Boleta, Nota de Venta Interna y el vínculo entre notas agrupadas y su comprobante oficial.'],
                    ['elemento' => 'Botón Consolidar Notas', 'funcion' => 'Acceso directo al módulo para agrupar múltiples Notas de Venta internas (T001) en una sola Boleta o Factura oficial.'],
                    ['elemento' => 'Badge "Corregida" y Auditoría en Detalle', 'funcion' => 'Muestra trazabilidad de quién corrigió la nota, fecha/hora, motivo, monto anterior vs nuevo e impacto en caja.'],
                ],
                'si_hacer' => [
                    'Asegúrate de tener un turno de Gaveta abierto antes de usar el botón "Cobrar" o cuando una corrección/anulación de días anteriores implique cobro o devolución física de dinero hoy.',
                    'Usa "Corregir" para cambios de producto, cantidad, precio o devolución parcial sin necesidad de anular toda la nota.',
                    'Reserva "Anular" exclusivamente para ventas canceladas al 100% o notas registradas por duplicado.',
                ],
                'no_hacer' => [
                    'NO intentes corregir ni anular ventas pertenecientes a un mes ya cerrado oficialmente en Cierre de Mes, ni corregir comprobantes electrónicos ya ACEPTADOS por SUNAT.',
                    'NO cobres una Nota de Venta T001 que ya tenga el badge "Consolidada en ...": su saldo se administra desde el comprobante consolidado padre.',
                    'NO uses "Anular" cuando solo faltó o sobró un producto; "Corregir" evita movimientos innecesarios en el Kardex y conserva la fecha original.',
                ],
                'problemas' => [
                    ['problema' => 'Al anular o corregir una venta cobrada sale "Efectivo insuficiente en Gaveta"', 'causa' => 'El movimiento de devolución en efectivo excede el efectivo disponible en el turno abierto actual de Gaveta.', 'solucion' => 'Registra primero un Ingreso Extra de sencillo en Gaveta o verifica si se trató de solo error de digitación sin salida física hoy (en ventas de días anteriores).'],
                    ['problema' => 'No puedo corregir o anular una nota antigua', 'causa' => 'La venta pertenece a un mes ya cerrado oficialmente, es un comprobante consolidado, está aceptada por SUNAT o te falta el permiso anular_ventas.', 'solucion' => 'Verifica el candado/mensaje informativo sobre el botón o solicita autorización al administrador.'],
                ],
            ],
            [
                'id'        => 'sunat',
                'categoria' => 'Comercial y Facturación',
                'titulo'    => '7. Facturación Electrónica (SUNAT) y Consolidación',
                'subtitulo' => 'Comprobantes UBL 2.1, modos Simulado/Beta/Producción y agrupación de Notas de Venta.',
                'ruta'      => '/ventas/consolidar',
                'permiso'   => 'ventas',
                'tiene_acceso' => $acceso('ventas'),
                'icono'     => 'bi-patch-check-fill',
                'pasos'     => [
                    ['titulo' => 'Emitir o revisar comprobante individual', 'detalle' => 'Desde /ventas/{id} puedes ver la vista previa tributaria (Subtotal, Exonerado/Gravado, IGV, Monto en Letras), descargar XML UBL 2.1, CDR e imprimir en A4, 80mm o 58mm.'],
                    ['titulo' => 'Consolidar Notas de Venta (Paso 1: Buscar Cliente)', 'detalle' => 'Entra a Ventas -> Consolidar Notas. Escribe el nombre del cliente o haz clic en uno de los chips rápidos con notas pendientes por facturar.'],
                    ['titulo' => 'Seleccionar Notas T001 a agrupar (Paso 2)', 'detalle' => 'Marca una o varias notas internas del cliente (verás ítems, monto y si está pagada o con saldo). La consolidación no vuelve a descontar inventario.'],
                    ['titulo' => 'Elegir Boleta/Factura y datos fiscales (Paso 3)', 'detalle' => 'Elige Boleta (03) o Factura (01, si está habilitada), verifica DNI/RUC y dirección, confirma y emite. El nuevo comprobante queda listo para imprimir o emitir a SUNAT.'],
                ],
                'esquinas' => [
                    ['elemento' => 'Badge de Entorno (SIMULADO / BETA / PRODUCCION)', 'funcion' => 'Indica el modo configurado en Configuración Fiscal.'],
                    ['elemento' => 'Botones XML / CDR / Emitir a SUNAT', 'funcion' => 'Permiten descargar el comprobante XML UBL 2.1 y constancia CDR o reintentar envío si quedó pendiente.'],
                    ['elemento' => 'Menú Imprimir (A4 PDF / Ticket 80mm / Ticket 58mm)', 'funcion' => 'Genera los 3 formatos físicos optimizados para impresora de escritorio o térmica.'],
                    ['elemento' => 'Panel Negro Inferior de Consolidación', 'funcion' => 'Resume notas marcadas, total acumulado, desglose IGV si aplica y botón Emitir Comprobante Consolidado.'],
                ],
                'si_hacer' => [
                    'Consolida las Notas de Venta dentro del mismo mes calendario en que se realizaron para mantener alineados los reportes mensuales.',
                    'Asegúrate de tener al menos una serie activa (T001, B001, F001) por cada tipo de comprobante habilitado.',
                    'Verifica el DNI (si Boleta > S/ 700) y el RUC de 11 dígitos (si Factura) antes de emitir o consolidar.',
                ],
                'no_hacer' => [
                    'NO confíes actualmente en los modos BETA o PRODUCCION para declaración tributaria real ante SUNAT sin instalar previamente el paquete Greenter: hoy todo envío opera bajo emulación XML/CDR simulada.',
                    'NO desactives la serie por defecto (ej. B001/F001) en Configuración mientras esté habilitada para emisión.',
                    'NO intentes reenviar un comprobante que ya figura como ACEPTADO ni emitir Notas de Crédito (07) sin el conector tributario.',
                ],
                'problemas' => [
                    ['problema' => 'Mensaje indicando que una serie (B001/F001/T001) se encuentra desactivada', 'causa' => 'La serie fue deshabilitada en Configuración -> Facturación -> Series y Correlativos.', 'solucion' => 'Entra a Configuración -> Facturación y activa el check de esa serie para retomar la emisión correlativa.'],
                    ['problema' => 'En consolidación, las notas marcadas no están aptas', 'causa' => 'La nota ya fue anulada o ya pertenece a otro comprobante consolidado.', 'solucion' => 'Recarga el selector de cliente para listar únicamente las notas T001 aún libres.'],
                ],
            ],
            [
                'id'        => 'clientes',
                'categoria' => 'Comercial y Facturación',
                'titulo'    => '8. Clientes Frecuentes, Créditos y Auditorías',
                'subtitulo' => 'Cartera regular, cobro de deudas, historial individual, Auditoría Cobros y Auditoría Créditos.',
                'ruta'      => '/clientes',
                'permiso'   => 'clientes',
                'tiene_acceso' => $acceso('clientes'),
                'icono'     => 'bi-person-lines-fill',
                'pasos'     => [
                    ['titulo' => 'Registrar o editar un Cliente Regular', 'detalle' => 'Pulsa "+ Nuevo Cliente", ingresa nombre, tipo y Nº de documento (DNI/RUC/CE), razón social si factura, teléfono WhatsApp y dirección.'],
                    ['titulo' => 'Cobrar saldo pendiente a un cliente', 'detalle' => 'Si tiene deuda roja, pulsa "Cobrar" en la fila (o entra con el ojo a su Ficha Completa /clientes/{id}). Elige método (Efectivo o QR) y confirma; si no especificas nota, paga las deudas más antiguas primero (FIFO).'],
                    ['titulo' => 'Auditar ingresos de cajeros (Auditoría Cobros)', 'detalle' => 'Pulsa el botón "Auditoría Cobros" arriba para ver todos los pagos recibidos en caja: qué cajero cobró, cuánto, por qué método, filtro Hoy/Semana/Mes y tipo (Abono Crédito vs Contado).'],
                    ['titulo' => 'Controlar deudas pendientes (Auditoría Créditos)', 'detalle' => 'Pulsa "Auditoría Créditos" para ver todas las ventas entregadas al crédito: quién debe, desde qué fecha debe (con días transcurridos), cuánto abonó, cuánto resta, fecha en que liquidó y botón directo "Cobrar".'],
                ],
                'esquinas' => [
                    ['elemento' => '4 Tarjetas KPI de Clientes', 'funcion' => 'Total Clientes, Con Saldo Pendiente, Total por Cobrar en créditos y Total Facturado acumulado.'],
                    ['elemento' => 'Botón Reloj en cada fila (Auditoría de Cobros del Cliente)', 'funcion' => 'Muestra todos los abonos hechos por ese cliente en particular y el último cajero que le cobró.'],
                    ['elemento' => 'Candado de bloqueo al eliminar', 'funcion' => 'Impide borrar clientes que todavía tengan saldo pendiente mayor a 0.00.'],
                    ['elemento' => 'Acceso WhatsApp directo en columna Contacto', 'funcion' => 'Abre conversación wa.me adaptando automáticamente código +591 (BO) o +51 (PE).'],
                ],
                'si_hacer' => [
                    'Usa siempre un turno abierto en Gaveta al cobrar abonos para que ese dinero quede amarrado al cierre del día.',
                    'Cuando un cliente tenga varias notas pendientes y pague desde /clientes, usa "Todas las notas (FIFO)" o entra a su Ficha (/clientes/{id}) para cobrar una nota puntual.',
                    'Revisa cada mañana "Auditoría Créditos -> Deben / Por Cobrar" para dar seguimiento puntual a los días de atraso de cada deudor.',
                ],
                'no_hacer' => [
                    'NO uses el monto "A Favor" (saldo_favor) pensando que se descuenta solo en futuras ventas: actualmente es un indicador informativo y no se canjea automáticamente en POS.',
                    'NO intentes eliminar un cliente que mantenga deudas pendientes o notas por cobrar.',
                ],
                'problemas' => [
                    ['problema' => 'El botón Cobrar no me deja ingresar ciertos centavos (ej. .35 o .12)', 'causa' => 'Los campos numéricos del modal tienen paso de 0.10 o 0.50 en HTML.', 'solucion' => 'Redondea a múltiplo aceptado o cobra el total exacto liquidado en efectivo/QR.'],
                    ['problema' => 'No encuentro un cliente buscando por su DNI/RUC en Clientes', 'causa' => 'El buscador principal de Clientes busca por nombre, teléfono, CI/NIT o dirección.', 'solucion' => 'Busca por el nombre o parte de la razón social del cliente; al editar asegúrate de tener lleno el campo CI/NIT.'],
                ],
            ],
            [
                'id'        => 'cotizaciones',
                'categoria' => 'Comercial y Facturación',
                'titulo'    => '9. Cotizaciones, Proformas e Historial TC',
                'subtitulo' => 'Proformas en Bs. o S/, ítems externos, comparativa de tipo de cambio, PDF y envío por WhatsApp.',
                'ruta'      => '/cotizaciones',
                'permiso'   => 'cotizaciones',
                'tiene_acceso' => $acceso('cotizaciones'),
                'icono'     => 'bi-file-earmark-text-fill',
                'pasos'     => [
                    ['titulo' => 'Crear Nueva Cotización y definir Moneda', 'detalle' => 'Pulsa "Nueva Cotización". Antes de añadir productos, elige si es Para Cliente o Tienda Externa y define la Moneda (BOB o PEN) y la Tasa Ref.'],
                    ['titulo' => 'Agregar productos del catálogo o Ítem Libre', 'detalle' => 'En el catálogo izquierdo elige tarifa (P. Venta o Ferretería), pulsa + Agregar (o unidad secundaria), ajusta cantidades y precios en línea, o usa "+ Ítem Libre / Externo" para productos no inventariados.'],
                    ['titulo' => 'Guardar, descargar PDF, imprimir o enviar por WhatsApp', 'detalle' => 'Al guardar verás accesos directos para abrir el PDF, hoja de impresión o WhatsApp (+51 / +591).'],
                    ['titulo' => 'Vigilar subidas del Sol en "Historial TC del Día"', 'detalle' => 'Si el Sol subió respecto al día de la cotización, el módulo muestra una alerta amarilla y permite usar "Recotizar" con la tasa actualizada guardando respaldo del historial TC.'],
                ],
                'esquinas' => [
                    ['elemento' => 'Botón Historial TC del Día (#modalHistorialTc)', 'funcion' => 'Tiene 2 pestañas: Comparativa de cotizaciones vigentes vs TC hoy y Bitácora diaria de los últimos 40 tipos de cambio.'],
                    ['elemento' => 'Selector de Estado directo en tabla', 'funcion' => 'Cambia entre Pendiente, Enviada, Aprobada o Rechazada sin abrir formulario.'],
                    ['elemento' => 'Botón Ver (#modalDetalleCotizacion)', 'funcion' => 'Muestra todos los ítems, totales y el historial exacto de tasas de cambio asociadas a esa proforma.'],
                    ['elemento' => 'Botón Recotizar', 'funcion' => 'Crea una nueva proforma heredando cliente e ítems al tipo de cambio vigente hoy.'],
                ],
                'si_hacer' => [
                    'Elige la Moneda (BOB o PEN) antes de comenzar a añadir ítems para no tener que cambiarla en medio de la cotización.',
                    'Usa el botón "Recotizar" cada vez que suba el Tipo de Cambio y necesites enviar un precio actualizado conservando registro del precio anterior.',
                    'Mantén el campo Condiciones en máximo 255 caracteres.',
                ],
                'no_hacer' => [
                    'NO olvides revisar el Tipo de Cambio sugerido antes de recotizar una proforma emitida días atrás (el sistema reajusta automáticamente el precio si cambió la tasa).',
                    'NO excedas los 255 caracteres en el campo Condiciones (el sistema validará el límite de longitud).',
                ],
                'problemas' => [
                    ['problema' => 'La cotización muestra variación de TC amarillo al listarse', 'causa' => 'El tipo de cambio del día subió respecto a la tasa congelada cuando creaste la proforma.', 'solucion' => 'Pulsa "Recotizar" sobre esa fila para generar una versión actualizada conservando el historial comparativo de ambos tipos de cambio.'],
                    ['problema' => 'Al cambiar de moneda con productos cargados aparece una confirmación', 'causa' => 'El sistema te pregunta si deseas convertir automáticamente los precios cargados al tipo de cambio vigente.', 'solucion' => 'Elige "Sí, convertir" para recalcular todos los precios o "No, mantener números" si los editarás manualmente.'],
                ],
            ],
            [
                'id'        => 'gaveta',
                'categoria' => 'Caja y Finanzas',
                'titulo'    => '10. Gaveta de Efectivo (Turnos y Cierres)',
                'subtitulo' => 'Apertura de caja, seguimiento de efectivo y QR en vivo, egresos/retiros y arqueo de cierre.',
                'ruta'      => '/arqueos/sesion',
                'permiso'   => 'arqueos',
                'tiene_acceso' => $acceso('arqueos'),
                'icono'     => 'bi-cash-stack',
                'pasos'     => [
                    ['titulo' => 'Abrir el Turno al comenzar el día', 'detalle' => 'Ingresa el Monto Inicial físico con el que arranca el cajón (ej. sencillo en caja) y pulsa "Abrir Turno de Caja Ahora". Solo existe 1 turno abierto a la vez.'],
                    ['titulo' => 'Supervisar cobros y movimientos en vivo', 'detalle' => 'Observa el monto grande de Efectivo Esperado (= Inicial + Cobros Efectivo + Ingresos Extra Efectivo - Egresos Efectivo) y revisa las pestañas "Pagos y Cobros del Turno" y "Egresos y Gastos".'],
                    ['titulo' => 'Registrar salidas o entradas puntuales', 'detalle' => 'Usa "Registrar Gasto / Retiro": elige Gasto Operativo (con categoría contable, descuenta utilidad) o Retiro / Depósito (traslado a banco sin afectar utilidad). Usa "Ingreso Extra" para inyectar sencillo.'],
                    ['titulo' => 'Cerrar Turno (Cuadre de Caja)', 'detalle' => 'Cuenta tus billetes reales, pulsa "Cerrar Caja", escribe el Efectivo Físico Contado (verás en vivo si da Exacto, Sobrante o Faltante) y confirma el cierre definitivo.'],
                ],
                'esquinas' => [
                    ['elemento' => '4 Tarjetas del Turno Activo', 'funcion' => 'Monto Inicial, Efectivo Cobrado (ventas+abonos), QR Simple/Banco y Egresos/Devoluciones.'],
                    ['elemento' => 'Historial de Turnos Cerrados', 'funcion' => 'Lista turnos anteriores filtrables por fechas, cajero y resultado de cuadre, con modal "Ver Detalle" completo.'],
                    ['elemento' => 'Diferencia Gasto Operativo vs Retiro', 'funcion' => 'El Gasto Operativo crea registro en Gastos y reduce la utilidad; el Retiro/Depósito solo traslada efectivo de la gaveta.'],
                ],
                'si_hacer' => [
                    'Abre la Gaveta manualmente al empezar tu turno declarando el sencillo inicial real.',
                    'Cuando vayas a pasar dinero de la Gaveta hacia Caja Chica, hazlo desde Caja Chica -> "+ Reponer Fondo -> Retirar de la Gaveta" para que queden enlazados.',
                    'Escribe el motivo de gastos o retiros en una sola línea (sin dar Enter) para evitar problemas al consultarlos o eliminarlos luego en Gastos Operativos.',
                ],
                'no_hacer' => [
                    'NO retires ni gastes desde Gaveta un monto mayor al efectivo disponible en el turno abierto: el sistema validará el saldo antes de guardar.',
                    'NO cierres el turno antes de registrar todas las ventas y egresos físicos del día.',
                ],
                'problemas' => [
                    ['problema' => 'El sistema indica "Efectivo insuficiente en Gaveta" al registrar un retiro o gasto', 'causa' => 'El saldo físico esperado actual en el turno abierto es menor que el egreso solicitado.', 'solucion' => 'Reduce el monto al efectivo realmente disponible en cajón o realiza primero un Ingreso Extra si metiste efectivo externo.'],
                    ['problema' => 'Veo Ingresos Extra sumados en el Efectivo Esperado', 'causa' => 'La fórmula incluye Inicial + Cobros Efectivo + Ingresos Extra - Egresos Efectivo.', 'solucion' => 'Revisa la pestaña Egresos y Movimientos del turno para verificar cada entrada adicional.'],
                ],
            ],
            [
                'id'        => 'gastos',
                'categoria' => 'Caja y Finanzas',
                'titulo'    => '11. Gastos Operativos y Gastos Fijos del Mes',
                'subtitulo' => 'Registro centralizado de egresos, control de servicios recurrentes (alquiler/luz/internet) y exportación.',
                'ruta'      => '/finanzas/gastos',
                'permiso'   => 'arqueos',
                'tiene_acceso' => $acceso('arqueos'),
                'icono'     => 'bi-receipt',
                'pasos'     => [
                    ['titulo' => 'Registrar un gasto operativo puntual', 'detalle' => 'En pestaña "Historial de Gastos", pulsa "Nuevo Gasto", define Fecha, Categoría, Descripción, Monto y Origen de los Fondos (Gaveta, Caja Chica, Banco/QR o Aporte Gerencia).'],
                    ['titulo' => 'Configurar una plantilla de Gasto Fijo mensual', 'detalle' => 'Pulsa "+ Plantilla Fija" para registrar servicios recurrentes (Alquiler, Luz, Agua, Internet) con monto estimado, día de vencimiento y origen habitual.'],
                    ['titulo' => 'Controlar y pagar Gastos Fijos del Mes', 'detalle' => 'En pestaña "Gastos Fijos del Mes", selecciona el Mes a Revisar, pulsa "Marcar Pagado" sobre los servicios pendientes o vencidos, ajusta Fecha Real y Monto Pagado y confirma.'],
                    ['titulo' => 'Anular un gasto', 'detalle' => 'Usa el ícono de basurero para revertir un gasto si el turno y el mes siguen abiertos.'],
                    ['titulo' => 'Descargar el reporte de gastos', 'detalle' => 'Entra a Reportes → Caja y Finanzas, elige el período y pulsa «Exportar a Excel».'],
                ],
                'esquinas' => [
                    ['elemento' => 'Badge rojo en pestaña Gastos Fijos', 'funcion' => 'Indica cuántos servicios del mes seleccionado aún faltan por pagar o están vencidos.'],
                    ['elemento' => 'Estados PAGADO / VENCIDO / PENDIENTE', 'funcion' => 'Compara la fecha actual y el día de vencimiento configurado en cada plantilla fija.'],
                    ['elemento' => 'Centralización automática', 'funcion' => 'Aquí se concentran también los gastos generados desde Gaveta, Caja Chica y sueldos/adelantos de RRHH.'],
                ],
                'si_hacer' => [
                    'Si vas a pagar desde "Gastos Fijos del Mes" una deuda correspondiente a un mes anterior (ej. octubre pagado hoy en noviembre), cambia manualmente el campo "Fecha del Pago" al mes correspondiente.',
                    'Desactiva con el interruptor las plantillas fijas que ya no utilices para mantener limpio el porcentaje de cumplimiento mensual.',
                    'Cierra o modifica primero en RRHH cualquier movimiento de adelanto o planilla antes de tocar finanzas.',
                ],
                'no_hacer' => [
                    'NO intentes eliminar desde Gastos Operativos un registro generado por RRHH (Adelantos o Planillas); el sistema los protege para evitar descuadres salariales.',
                    'NO intentes marcar pagado dos veces el mismo Gasto Fijo en el mismo mes ni usar meses ya cerrados en Cierre de Mes.',
                ],
                'problemas' => [
                    ['problema' => 'El sistema bloquea crear o borrar un gasto indicando Cierre de Mes Oficial o Turno Cerrado', 'causa' => 'Regla contable: el turno de gaveta o el mes ya fueron cerrados formalmente.', 'solucion' => 'Si el error es de un mes cerrado en Cierre de Mes, solo un Administrador puede pulsar "Reabrir Mes" allí antes de corregir el gasto.'],
                    ['problema' => 'El sistema impide borrar un gasto vinculado a RRHH', 'causa' => 'Ese egreso pertenece a un Adelanto o Liquidación de Sueldo en Planillas.', 'solucion' => 'Revierte primero el movimiento desde Recursos Humanos -> Novedades (si aún está Pendiente).'],
                ],
            ],
            [
                'id'        => 'caja-chica',
                'categoria' => 'Caja y Finanzas',
                'titulo'    => '12. Caja Chica (Fondo Fijo de Oficina)',
                'subtitulo' => 'Control Kardex acumulativo de fondo fijo, reposiciones, gastos menores y ajustes por conteo.',
                'ruta'      => '/finanzas/caja-chica',
                'permiso'   => 'arqueos',
                'tiene_acceso' => $acceso('arqueos'),
                'icono'     => 'bi-piggy-bank-fill',
                'pasos'     => [
                    ['titulo' => 'Inyectar saldo o reponer fondo', 'detalle' => 'Pulsa "+ Reponer Fondo", ingresa el monto y elige el origen: "Retirar de Gaveta de Ventas" (descuenta efectivo de Gaveta con turno abierto) o "Aporte Externo / Depósito Gerencia".'],
                    ['titulo' => 'Pagar un gasto menor con Caja Chica', 'detalle' => 'Pulsa "Gasto Rápido", verifica el saldo disponible, selecciona Categoría, Descripción y Monto. Crea automáticamente el Gasto Operativo y descuenta del saldo de Caja Chica.'],
                    ['titulo' => 'Aplicar un ajuste de auditoría (solo conteo físico)', 'detalle' => 'Si al contar billetes hay sobrante o faltante físico inexplicable, pulsa "Ajuste", elige Ingreso (+) o Egreso (-) e ingresa justificación obligatoria de mínimo 5 caracteres.'],
                    ['titulo' => 'Descargar el reporte de Caja Chica', 'detalle' => 'Entra a Reportes → Caja y Finanzas, elige el período y pulsa «Exportar a Excel».'],
                ],
                'esquinas' => [
                    ['elemento' => 'KPI Saldo Disponible', 'funcion' => 'Alerta en rojo "Fondo Bajo" cuando el saldo es menor o igual a 50.00.'],
                    ['elemento' => 'Tipos de Movimiento en Kardex', 'funcion' => 'Reposición (+), Gasto Operativo (-), Reversión de Gasto (+) al anular un gasto en Finanzas, Ajuste Ingreso (+) y Ajuste Egreso (-).'],
                    ['elemento' => 'Nota sobre KPIs superiores', 'funcion' => 'Las tarjetas resumen superiores muestran el comportamiento del mes en curso; la tabla inferior sí responde a tus filtros.'],
                ],
                'si_hacer' => [
                    'Mantén siempre el fondo positivo y repón desde "+ Reponer Fondo" antes de registrar compras que superen el disponible.',
                    'Cuando te equivoques al pagar un gasto desde Caja Chica, elimínalo desde Finanzas -> Gastos Operativos para que se genere automáticamente una fila auditable de Reversión de Gasto (+).',
                ],
                'no_hacer' => [
                    'NO uses el botón "Ajuste" para registrar compras de oficina o viáticos reales: el ajuste solo corrige efectivo físico pero NO se deduce como Gasto en el Estado de Resultados.',
                    'NO registres gastos con fecha de un mes ya cerrado oficialmente en Cierre de Mes.',
                ],
                'problemas' => [
                    ['problema' => 'Mensaje "Saldo insuficiente en Caja Chica"', 'causa' => 'El monto del gasto o ajuste negativo excede el saldo actual registrado en el Kardex.', 'solucion' => 'Registra primero "+ Reponer Fondo" desde Gaveta o Gerencia y vuelve a intentar.'],
                    ['problema' => 'El ajuste de caja chica no aparece en Gastos Operativos', 'causa' => 'Comportamiento normal: los Ajustes de Caja Chica son solo cuadres de caja interna, no gastos operativos.', 'solucion' => 'Si era una compra real, usa "Gasto Rápido" o "Gastos Operativos -> Origen: Caja Chica".'],
                ],
            ],
            [
                'id'        => 'reportes',
                'categoria' => 'Caja y Finanzas',
                'titulo'    => '13. Reportes y Cierre de Mes Oficial',
                'subtitulo' => 'Analítica avanzada de ventas, rotación de productos, flujo financiero y cierre contable mensual.',
                'ruta'      => '/reportes',
                'permiso'   => 'reportes',
                'tiene_acceso' => $acceso('reportes'),
                'icono'     => 'bi-bar-chart-fill',
                'pasos'     => [
                    ['titulo' => 'Elegir el reporte desde el Hub (/reportes)', 'detalle' => 'Accede a Reporte de Ventas, Reporte de Productos, Reporte de Caja y Finanzas o Cierre de Mes según lo que quieras auditar.'],
                    ['titulo' => 'Auditar Ventas, Productos o Flujo Financiero', 'detalle' => 'Filtra por Hoy / Semana / Mes / Mes Anterior / Año o rango manual, expande filas de ventas para ver los ítems vendidos y exporta cada reporte a Excel.'],
                    ['titulo' => 'Revisar cuadre y Utilidad en Cierre de Mes', 'detalle' => 'En /reportes/cierre-mes revisa Ingresos Facturados, Costo de Mercadería Vendida (CMV), Gastos Operativos (incluye sueldos RRHH) y Utilidad Neta, además de la verificación física de inventario.'],
                    ['titulo' => 'Congelar o Reabrir un Cierre de Mes', 'detalle' => 'Solo al confirmar que todo cuadró, pulsa "Cerrar Mes Oficial". Si luego necesitas ajustar gastos de ese mes, un Administrador puede usar "Reabrir Mes".'],
                ],
                'esquinas' => [
                    ['elemento' => 'Diferencia entre Finanzas y Cierre de Mes', 'funcion' => 'Caja y Finanzas mide flujo de dinero (Cobros recibidos − Gastos = Flujo Neto); Cierre de Mes mide rentabilidad contable (Ventas − Costo CMV − Gastos = Utilidad Neta).'],
                    ['elemento' => 'Checklist Físico en Cierre de Mes', 'funcion' => 'Permite marcar producto por producto durante el conteo de fin de mes sin perder avance.'],
                    ['elemento' => 'Retiros a Banco vs Reposiciones Caja Chica', 'funcion' => 'En Reporte Finanzas aparecen separados para no confundir traslados internos con gastos reales.'],
                ],
                'si_hacer' => [
                    'Exporta siempre el Excel del Cierre de Mes inmediatamente después de cerrar el mes para conservar una copia exacta del stock de cierre.',
                    'Asegúrate de haber pagado todos los sueldos, adelantos y gastos fijos del mes antes de ejecutar "Cerrar Mes Oficial".',
                ],
                'no_hacer' => [
                    'NO compares 1:1 el "Flujo Neto" de Reportes -> Finanzas con la "Utilidad Neta" de Cierre de Mes: Finanzas mide flujo de dinero cobrado por fecha real de pago vs gastos; Cierre de Mes mide ventas facturadas menos costo de mercadería (CMV) y gastos.',
                    'NO intentes modificar verificaciones físicas ni sobrescribir cifras de un mes ya Cerrado sin que un Administrador pulse primero "Reabrir Mes".',
                ],
                'problemas' => [
                    ['problema' => 'Un mes cerrado bloquea cambios en Gastos, Caja Chica o RRHH', 'causa' => 'Cuando un mes se marca Cerrado en Reportes -> Cierre de Mes, el snapshot y los saldos contables quedan protegidos.', 'solucion' => 'Un Administrador puede reabrir temporalmente el período desde "Reabrir Mes", aplicar la corrección y volver a cerrarlo.'],
                    ['problema' => 'Las unidades vendidas en Cierre de Mes son mayores que las líneas de nota', 'causa' => 'Es correcto cuando vendes por empaque/caja: el cálculo multiplica automáticamente por el factor de conversión y excluye notas T001 ya consolidadas.', 'solucion' => 'Las existencias archivadas en el snapshot se congelan automáticamente al cerrar el mes.'],
                ],
            ],
            [
                'id'        => 'rrhh',
                'categoria' => 'Control y Administración',
                'titulo'    => '14. Recursos Humanos y Planillas (RRHH)',
                'subtitulo' => 'Directorio de personal, registro de adelantos/bonos/descuentos, liquidación salarial y boletas.',
                'ruta'      => '/rrhh/empleados',
                'permiso'   => 'rrhh',
                'tiene_acceso' => $acceso('rrhh'),
                'icono'     => 'bi-person-badge-fill',
                'pasos'     => [
                    ['titulo' => '1. Registrar o actualizar Personal (/rrhh/empleados)', 'detalle' => 'Crea cada colaborador con Nombre, CI, Cargo, Fecha de Ingreso, Sueldo Base, Frecuencia y opcionalmente su Usuario del Sistema. Para retirar un trabajador usa Activar/Desactivar (baja lógica sin borrar historia).'],
                    ['titulo' => '2. Cargar Adelantos, Bonos y Descuentos (/rrhh/movimientos)', 'detalle' => 'Durante el mes registra Adelantos (eliges canal de fondos y genera Gasto inmediato bajo "Sueldos y Planilla"), Bonos (+), o Descuentos (-). El mes de la Fecha ingresada decide en qué planilla entra.'],
                    ['titulo' => '3. Generar o Recalcular la Planilla (/rrhh/planillas)', 'detalle' => 'Al fin de mes elige el Período (YYYY-MM) y pulsa "Generar Planilla" o "Recalcular Planilla" para calcular Neto = Base + Bonos − Descuentos − Adelantos sobre los pendientes.'],
                    ['titulo' => '4. Pagar sueldos, imprimir Boleta y Cerrar Planilla', 'detalle' => 'Por la Regla Cero Duplicación, "Pagar" solo egresa el Líquido Pagable restante (sin repetir adelantos ya entregados). Luego imprime la Boleta firmable y finalmente pulsa "Cerrar Planilla".'],
                ],
                'esquinas' => [
                    ['elemento' => 'Frecuencia Quincenal en Empleados', 'funcion' => 'Es informativa en planilla (solo existe 1 planilla mensual): registra el sueldo mensual completo y maneja la quincena como un Adelanto.'],
                    ['elemento' => 'Estado Pendiente vs Liquidado en Novedades', 'funcion' => 'Un movimiento pasa a Liquidado automáticamente al pagar el sueldo de ese mes y ya no puede eliminarse.'],
                    ['elemento' => 'Boleta de Pago (/rrhh/planillas/boleta/{id})', 'funcion' => 'Comprobante imprimible con detalle de ingresos, deducciones, neto y firmas de conformidad.'],
                    ['elemento' => 'Botón Confirmar Cierre Forzado', 'funcion' => 'Aparece si intentas cerrar una planilla que aún tiene colaboradores pendientes de pago.'],
                ],
                'si_hacer' => [
                    'Verifica en Novedades que todos los adelantos, bonos y descuentos del mes estén cargados; el sistema también recalcula automáticamente el líquido al pagar cada sueldo.',
                    'Puedes pagar adelantos y planillas con total seguridad por Gaveta (con turno abierto y saldo suficiente), Caja Chica, Banco/QR o Gerencia.',
                    'Paga todos los sueldos pendientes dentro del mes antes de pulsar "Cerrar Planilla".',
                ],
                'no_hacer' => [
                    'NO pagues sueldos ni adelantos de un mes que ya fue cerrado en Reportes -> Cierre de Mes Oficial.',
                    'NO registres adelantos o descuentos superiores al Sueldo Base + Bonos sin revisarlos, ni uses "Cierre Forzado" dejando personal impago.',
                    'NO intentes eliminar novedades ya liquidadas en una planilla pagada o perteneciente a un turno de Gaveta ya cerrado.',
                ],
                'problemas' => [
                    ['problema' => 'El líquido pagable del empleado es 0.00 (todo se cubrió con adelantos)', 'causa' => 'El empleado ya cobró previamente todo su neto mediante adelantos del mes.', 'solucion' => 'Pulsa "Pagar Sueldo" normalmente: el sistema liquidará la boleta en 0.00 sin exigir salida de fondos ni crear gastos duplicados.'],
                    ['problema' => 'No me deja asignar un mismo Usuario del sistema a dos empleados distintos', 'causa' => 'Cada cuenta de acceso solo puede estar vinculada a un único colaborador activo o histórico.', 'solucion' => 'Asigna cada empleado a su cuenta personal correspondiente (o déjalo sin usuario si no accede al sistema).'],
                ],
            ],
            [
                'id'        => 'admin',
                'categoria' => 'Control y Administración',
                'titulo'    => '15. Usuarios, Permisos, Seguridad y Configuración',
                'subtitulo' => 'Control de acceso por usuario, tiempo de sesión, catálogos base, QR, moneda y parámetros SUNAT.',
                'ruta'      => '/usuarios',
                'permiso'   => 'usuarios',
                'tiene_acceso' => $acceso('usuarios') || $acceso('configuracion'),
                'icono'     => 'bi-gear-fill',
                'pasos'     => [
                    ['titulo' => 'Administrar Usuarios y Permisos (/usuarios)', 'detalle' => 'Crea cuentas con rol Administrador (acceso total) o Personalizado marcando solo los 12 módulos permitidos (POS, Productos, Ventas, Anular Ventas, Caja y Finanzas, Reportes, Inventario, Clientes, Cotizaciones, RRHH, Usuarios, Configuración).'],
                    ['titulo' => 'Configurar Catálogos Base (/configuracion)', 'detalle' => 'Gestiona Categorías (incluye "Asignación Masiva" para clasificar productos sin categoría), Marcas y Unidades de Medida en sus respectivas pestañas.'],
                    ['titulo' => 'Subir Logo, QR y Datos Comerciales', 'detalle' => 'En pestañas Pagos QR y Empresa actualiza la imagen QR visible al cobrar, activa/desactiva el modal automático QR y sube el logotipo oficial que se aplica a menú, login y PDFs.'],
                    ['titulo' => 'Ajustar Facturación y series', 'detalle' => 'En «Facturación y SUNAT» configura los datos fiscales, el entorno y las series. La letra identifica el tipo (F factura, B boleta, T nota interna); los tres números identifican la serie, y el número después del guion es el correlativo. Cambiar F001 por F002 inicia otra serie para comprobantes nuevos; no lo hagas para acortar el correlativo.'],
                    ['titulo' => 'Exportar una copia de la base de datos', 'detalle' => 'En «Datos de Empresa», debajo de «Actualizar Logo Oficial», pulsa «Exportar base de datos (.sql)». Se descarga una copia de la base a la que está conectada esta instalación: local en desarrollo o producción en el servidor de producción. Guarda el archivo en una ubicación protegida y confirma que la descarga terminó.'],
                ],
                'esquinas' => [
                    ['elemento' => 'Cierre de Sesión por Inactividad (15 minutos)', 'funcion' => 'El servidor cierra la sesión tras 900 segundos sin peticiones HTTP; el aviso flotante permite pulsar "Seguir conectado".'],
                    ['elemento' => 'Switch País / Moneda (Bolivia Bs. ↔ Perú S/)', 'funcion' => 'Cambia el símbolo monetario y código del sistema (sin convertir importes históricos guardados).'],
                    ['elemento' => 'Permiso separado "Anulación de Ventas"', 'funcion' => 'Permite que un cajero vea Historial de Ventas pero no pueda anular ninguna venta sin autorización.'],
                ],
                'si_hacer' => [
                    'Asigna el permiso "Usuarios" únicamente a administradores de total confianza.',
                    'Cuando un colaborador deje la empresa, quítale sus permisos y cámbiale la contraseña en lugar de intentar eliminar su registro si ya realizó ventas o cobros.',
                    'Define el País y Moneda correcta desde el arranque del sistema y mantén las series T001/B001/F001 activas.',
                ],
                'no_hacer' => [
                    'NO cambies el switch País/Moneda (Bs. ↔ S/) después de tener ventas, gastos y planillas registradas: cambia la etiqueta visual pero no convierte importes históricos.',
                    'NO reduzcas manualmente el correlativo de una serie oficial por debajo del último comprobante ya emitido.',
                    'No envíes ni publiques el respaldo SQL: puede contener datos de clientes, ventas y usuarios. No restaures un respaldo sobre producción sin autorización y una copia previa.',
                    'NO elimines una Unidad de Medida (como Caja o Paquete) que siga asignada como unidad base o secundaria de algún producto.',
                ],
                'problemas' => [
                    ['problema' => 'El sistema no permite borrar un Usuario antiguo con historial', 'causa' => 'Por auditoría, los usuarios con ventas, arqueos o movimientos registrados no pueden eliminarse.', 'solucion' => 'Edita su cuenta, quítale todos los permisos y cámbiale la contraseña para inhabilitar su acceso de forma segura.'],
                    ['problema' => 'El sistema avisa que no puedes bajar el correlativo de una serie', 'causa' => 'Ya existen comprobantes emitidos con numeración superior en el historial.', 'solucion' => 'Mantén el correlativo actual igual o superior al último comprobante emitido para evitar duplicados fiscales.'],
                    ['problema' => 'La descarga SQL no comienza o falla', 'causa' => 'La conexión de base de datos no está disponible, la sesión venció o el navegador bloqueó la descarga.', 'solucion' => 'Vuelve a iniciar sesión, comprueba que el sistema carga normalmente e inténtalo otra vez. Si continúa, informa al administrador; no copies credenciales de base de datos en el navegador.'],
                ],
            ],
        ];

        if (!$peruActivo) {
            return array_values(array_filter($modulos, fn($m) => ($m['id'] ?? '') !== 'sunat'));
        }

        return $modulos;
    }

    /**
     * Rutinas paso a paso recomendadas según flujo diario o fin de mes.
     */
    private function construirRutinasOperativas(): array
    {
        $peruActivo = Configuracion::modalidadPeruActiva();
        return [
            [
                'titulo' => 'Rutina Diaria de Caja (Inicio y Fin de Turno)',
                'icono'  => 'bi-sun-fill',
                'color'  => 'primary',
                'pasos'  => array_values(array_filter([
                    '1. Entra a Caja y Finanzas -> Gaveta de Efectivo y abre el turno declarando el sencillo real inicial.',
                    $peruActivo ? '2. Sincroniza el Tipo de Cambio en el Dashboard si realizarás cotizaciones o ventas con equivalencia en Soles.' : null,
                    $peruActivo
                        ? '3. Opera en Punto de Venta (POS): para una nota interna automática deja vacío Nº de Nota de Venta Física. Llénalo solo si emitiste una nota de talonario impreso. Facturas y boletas reciben correlativo automático.'
                        : '2. Opera en Punto de Venta (POS): verifica si es Cliente Ocasional o Regular. Deja vacío Nº de Nota de Venta Física salvo que la venta se haya emitido en papel.',
                    ($peruActivo ? '4.' : '3.') . ' Al cerrar el día, cuenta el dinero físico en Gaveta, registra el monto real en "Cerrar Caja" y compara Exacto/Sobrante/Faltante.',
                ])),
            ],
            [
                'titulo' => 'Rutina Mensual de RRHH y Cierre de Mes',
                'icono'  => 'bi-calendar2-check-fill',
                'color'  => 'success',
                'pasos'  => [
                    '1. Carga y verifica todos los Adelantos, Bonos y Descuentos en Recursos Humanos -> Novedades.',
                    '2. Paga todos los Gastos Fijos del Mes pendientes verificando fecha real de pago y monto.',
                    '3. Entra a Planilla de Sueldos, pulsa SIEMPRE "Recalcular Planilla", paga cada líquido pendiente, imprime Boletas y pulsa "Cerrar Planilla".',
                    '4. Ve a Reportes -> Cierre de Mes, valida Utilidad y stock físico, exporta tu Excel de respaldo y pulsa "Cerrar Mes Oficial".',
                ],
            ],
        ];
    }

    /**
     * Solucionador rápido de problemas transversales del sistema.
     */
    private function construirEmergencias(): array
    {
        $peruActivo = Configuracion::modalidadPeruActiva();
        return array_values(array_filter([
            [
                'sintoma' => 'La Gaveta dice "Efectivo insuficiente" al anular una venta o pagar por Gaveta',
                'modulo'  => 'Ventas / Gaveta / RRHH',
                'accion'  => 'Para proteger tu cuadre, el sistema verifica el saldo en efectivo de tu Gaveta abierta antes de egresar dinero. Registra primero un Ingreso Extra si metiste sencillo o elige otro origen de fondos.',
            ],
            $peruActivo ? [
                'sintoma' => 'La serie B001, F001 o T001 indica que está desactivada al cobrar o consolidar',
                'modulo'  => 'Facturación / Config',
                'accion'  => 'Entra a Configuración -> Facturación -> Series y Correlativos y vuelve a activar el check de la serie correspondiente.',
            ] : null,
            $peruActivo ? [
                'sintoma' => 'Fallo de validación SUNAT o Stock al cobrar en el POS',
                'modulo'  => 'POS',
                'accion'  => 'Tu carrito completo queda guardado en pantalla: revisa el mensaje superior (DNI > 700, RUC de 11 dígitos o stock actualizado) y vuelve a pulsar Cobrar.',
            ] : null,
            [
                'sintoma' => 'Un producto sale con "Stock insuficiente" al registrar Salida o vender en paquete',
                'modulo'  => 'Inventario / POS',
                'accion'  => 'El sistema exige existencias reales suficientes considerando factores de conversión (cajas/paquetes). Ajusta la cantidad a lo disponible en tienda.',
            ],
            [
                'sintoma' => 'Error al eliminar un Usuario, Producto o Unidad con historial',
                'modulo'  => 'Usuarios / Productos / Config',
                'accion'  => 'Es una protección de auditoría: en Usuarios revoca permisos y cambia clave; en Productos lleva el stock a 0 mediante Salida; en Unidades desvincula primero el empaque en sus productos.',
            ],
            [
                'sintoma' => 'Un mensaje bloquea registrar/borrar un gasto o mover RRHH por "Cierre de Mes Oficial"',
                'modulo'  => 'Finanzas / Reportes / RRHH',
                'accion'  => 'El administrador debe entrar a Reportes -> Cierre de Mes, consultar ese período y pulsar "Reabrir Mes", aplicar la corrección y volver a cerrar.',
            ],
        ]));
    }
}
