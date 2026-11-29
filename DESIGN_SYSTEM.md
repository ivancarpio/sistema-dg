# Sistema de Diseño DG (`sistema-dg-local`)

Este documento define las reglas visuales oficiales extraídas directamente del Dashboard principal (`resources/views/inicio/index.blade.php`), el shell y sidebar (`resources/views/layouts/app.blade.php`) y las tarjetas KPI oscuras, con correcciones obligatorias de unificación cromática, contraste accesible (WCAG AA), tipografía legible y estandarización estricta de modales.

Archivo central de variables y estilos globales: `public/css/theme.css`.

---

## 1. Paleta de Colores Real y Unificada

### 1.1 Superficies y Fondos
| Token CSS | HEX / Valor | Uso en el sistema |
| :--- | :--- | :--- |
| `--bg-body` | `#F4F7FB` | Fondo general del área principal de trabajo |
| `--surface-card` | `#FFFFFF` | Fondo de tarjetas blancas, tablas y cuerpo de modales |
| `--surface-subtle` | `#F8FAFC` | Cabeceras de tabla, footer de modales, estados neutros y hover suave |
| `--border-subtle` | `#E2E8F0` | Borde estándar de tarjetas, contenedores y separadores |
| `--border-divider` | `#F1F5F9` | Divisores internos suaves entre filas y secciones |
| `--border-input` | `#CBD5E1` | Borde de inputs, selects y botones neutros |

### 1.2 Azul Marino Institucional (Sidebar y Tarjetas KPI)
| Token CSS | HEX / Valor | Uso en el sistema |
| :--- | :--- | :--- |
| `--navy-900` | `#0B1A2D` | Inicio del degradado del sidebar, barra móvil y cabecera estándar de modales |
| `--navy-950` | `#071322` | Fin del degradado del sidebar y base oscura profunda |
| `--navy-footer` | `#071220` | Fondo del bloque inferior del usuario en el sidebar |
| `--navy-surface` | `#0F233D` | Superficie marina secundaria y acento de cabecera |
| `--kpi-bg-start` | `#0D233A` | Inicio de degradado de tarjetas KPI oscuras |
| `--kpi-bg-end` | `#081626` | Fin de degradado de tarjetas KPI oscuras |
| `--navy-modal-grad` | `linear-gradient(135deg, #0B1A2D 0%, #0F233D 100%)` | Fondo único permitido para cabeceras de modales |

### 1.3 Azul de Acento Unificado (Prohibido mezclar otros azules)
Se unifica toda la interfaz bajo la escala oficial celeste/azul extraída de los botones activos y gráficas de `Inicio`:

| Token CSS | HEX / Valor | Uso en el sistema |
| :--- | :--- | :--- |
| `--color-primary` | `#0284C7` | **Único azul principal** para botones primarios, enlaces activos, barras de gráfica y focos |
| `--color-primary-hover` | `#0369A1` | **Único tono hover** de botones primarios y texto activo sobre fondo celeste sutil |
| `--color-primary-light` | `#38BDF8` | Acento luminoso únicamente sobre fondos azul marino (sidebar y tarjetas KPI) |
| `--color-primary-mid` | `#0EA5E9` | Extremo celeste del degradado en botones primarios y línea de flujo diario |
| `--color-primary-subtle` | `#E0F2FE` | Fondo sutil de pills activos, ítem activo del sidebar y badges informativos |
| `--color-primary-border` | `#BAE6FD` | Borde suave de contenedores celestes y badges activos |

**Prohibición explícita:** Queda prohibido usar azules alternativos (`#2563EB`, `#1D4ED8`, `#3B82F6`, `#1E40AF`, `#1E3A8A`, `#0D6EFD`, `#EFF6FF`, `#DBEAFE`, `#BFDBFE`, `#93C5FD`) o tonos verde/teal ajenos (`#0F766E`, `#0D9488`) en componentes interactivos, botones o badges de la aplicación web.

### 1.3.1 Regla Obligatoria de Utilidades Bootstrap, Transparencia (`bg-opacity-*`) y Badges
Para evitar cuadros o barras azules sólidas que oculten íconos o textos:
* **Token RGB obligatorio:** Bootstrap 5 debe recibir `--bs-primary: #0284C7;` y `--bs-primary-rgb: 2, 132, 199;` (además de `--bs-primary-bg-subtle: #E0F2FE`, `--bs-primary-border-subtle: #BAE6FD`, `--bs-primary-text-emphasis: #0369A1`).
* **Prohibido sobrescribir `.bg-primary` con HEX sólido:** `.bg-primary` debe usar siempre `rgba(var(--bs-primary-rgb), var(--bs-bg-opacity, 1))` para preservar `.bg-opacity-10`, `.bg-opacity-15`, `.bg-opacity-20` y `.bg-opacity-25` en cajas de íconos, chips (`#btnChipClienteVarios`, paginación, proveedores) y badges translúcidos.
* **Emparejamiento estricto de contraste en badges/íconos:**
  * **Sólido (`.badge.bg-primary` / `.text-bg-primary`):** fondo `#0284C7` con texto **blanco `#FFFFFF`**.
  * **Sutil / Translúcido (`.bg-primary.bg-opacity-10`..`25` o `.bg-primary-subtle`):** fondo celeste suave (`#E0F2FE` o `rgba(2, 132, 199, 0.1..0.25)`) con ícono `#0284C7` y texto **`#0369A1`**.
  * **Nunca usar clases inventadas fuera de Bootstrap** como `bg-indigo-subtle` o `bg-emerald-subtle` (causan texto blanco invisible sobre fondo transparente). Usar siempre `bg-primary-subtle`, `bg-success-subtle`, `bg-warning-subtle`, `bg-danger-subtle` o `bg-secondary-subtle` junto a su `text-*-emphasis` o `text-primary/success/danger`.

### 1.4 Texto con Alto Contraste Obligatorio
| Token CSS | HEX / Valor | Contraste / Regla de uso |
| :--- | :--- | :--- |
| `--text-primary` | `#0F172A` | Títulos principales, valores en tablas, labels y encabezados sobre blanco |
| `--text-body` | `#1E293B` | Texto de cuerpo estándar y contenido en tablas sobre blanco |
| `--text-secondary` | `#475569` | **Mínimo permitido sobre fondo blanco/claro** (reemplaza `#64748B`, `#94A3B8` y `.text-muted` pálidos) |
| `--text-on-navy` | `#FFFFFF` | Títulos y cifras principales sobre sidebar y tarjetas KPI oscuras |
| `--text-on-navy-muted` | `#CBD5E1` | **Mínimo permitido sobre azul marino** (subtítulos del sidebar, descripciones en KPI y leyendas oscuras; reemplaza `#94A3B8`, `.text-white-50` y `rgba(255,255,255,0.45/0.50)`) |

### 1.5 Semánticos (Estados de Negocio)
| Significado | Texto | Fondo Sutil | Borde / Acción |
| :--- | :--- | :--- | :--- |
| Éxito / Cobrado / Aprobado | `#15803D` | `#F0FDF4` | `#BBF7D0` / `#16A34A` |
| Advertencia / Pendiente / Stock Bajo | `#B45309` | `#FEF3C7` | `#FDE68A` / `#D97706` |
| Peligro / Anular / Eliminar | `#DC2626` | `#FEE2E2` | `#FECACA` / hover `#B91C1C` |

---

## 2. Tipografía, Tamaños Mínimos y Tablas

* **Familia tipográfica global:** `'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif` cargada con pesos **400, 500, 600 y 700** (sin forzar zoom en el navegador).
* **Números tabulares (`font-variant-numeric: tabular-nums`):** Obligatorio en montos de dinero, tarjetas KPI, tablas de datos, precios, totales de POS/Cotizaciones y campos numéricos para alineación vertical perfecta.
* **Jerarquía de tamaños mínimos estrictos (UI Web):**
  * **Texto base del sistema, párrafos, celdas de tabla, inputs, selects y botones estándar:** mínimo **`14px` (`0.875rem`)**.
  * **Cabeceras de modal (`modal-title`):** **`18px` (`1.125rem`)**, `font-weight: 600`.
  * **Labels de formularios:** mínimo **`14px` (`0.875rem`)**, `font-weight: 600`, color `#0F172A`.
  * **Subtítulos del sidebar, leyendas, micro-badges y notas auxiliares:** mínimo **`12.5px` (`0.78125rem`) – `13px` (`0.8125rem`)**.
  * **Estrictamente prohibido en vistas web:** cualquier tamaño inferior a `12.5px` (`8px`, `9px`, `10px`, `10.5px`, `11px`, `11.5px`, `12px`, `0.5rem`–`0.75rem`, `.fs-xs`). *(Nota: las plantillas de impresión térmica 58mm/80mm y PDF DomPDF pueden conservar su escala física de papel cuando corresponda a formato ticket/A4).*

---

## 3. Radios, Bordes y Sombras

* **Radio tarjetas principales y KPI:** `20px` (`--radius-card`)
* **Radio de modales:** `16px` (`--radius-modal`)
* **Radio de botones, inputs y pills activos:** `10px` (`--radius-control`)
* **Radio de badges:** `9999px` (pill) o `8px`
* **Sombra tarjetas blancas:** `0 4px 20px -2px rgba(15, 23, 42, 0.05)` (hover: `0 10px 28px -4px rgba(15, 23, 42, 0.08)`)
* **Sombra tarjetas KPI oscuras:** `0 8px 24px -4px rgba(7, 20, 36, 0.25)` (hover: `0 16px 36px -4px rgba(2, 132, 199, 0.28)`)
* **Sombra modales:** `0 20px 45px rgba(15, 23, 42, 0.22)`

---

## 4. Estándar Único Obligatorio para TODOS los Modales

Todos los modales del sistema (`#modal*`, confirmación de borrado/anulación, edición, cobro, historial, etc.) deben seguir **exactamente** la misma anatomía visual sin excepciones:

1. **Contenedor (`.modal-content`):** Fondo `#FFFFFF`, `border: none`, `border-radius: 16px`, `overflow: hidden`, `box-shadow: var(--shadow-modal)`.
2. **Cabecera (`.modal-header`):**
   * Fondo: **Azul marino del sidebar** (`background: linear-gradient(135deg, #0B1A2D 0%, #0F233D 100%)` / `--navy-900`).
   * Título (`.modal-title`): Color `#FFFFFF`, tamaño `18px` (`1.125rem`), `font-weight: 600`. Si lleva subtítulo, mínimo `13px` en `#CBD5E1`.
   * Botón de cierre (`.btn-close` / `.btn-close-white`): siempre visible y blanco (`filter: invert(1) grayscale(100%) brightness(200%)`).
   * **Prohibido:** usar cabeceras `bg-light`, `bg-success`, `bg-danger`, `bg-warning`, `bg-info`, `bg-dark`, `bg-primary`, ni modales sin `.modal-header`.
3. **Cuerpo (`.modal-body`):**
   * Fondo blanco `#FFFFFF`.
   * Padding amplio (`24px` / `1.5rem`).
   * Labels claros (`14px`, `font-weight: 600`, color `#0F172A`) e inputs de al menos `14px`.
4. **Footer (`.modal-footer`):**
   * Fondo `#F8FAFC` con borde superior sutil (`1px solid #E2E8F0`), padding `16px 24px`.
   * Botón **Cancelar / Cerrar** neutro (`#FFFFFF`, borde `1px solid #CBD5E1`, texto `#334155`).
   * Botón de acción principal con el **azul de acento unificado** (`#0284C7`, hover `#0369A1`), o **rojo semántico** (`#DC2626`, hover `#B91C1C`) exclusivamente en acciones destructivas (**Eliminar / Anular / Baja**).
