<?php

namespace App\Http\Controllers;

use App\Exports\PlantillaPreciosExport;
use App\Imports\PreciosImport;
use App\Models\CambioPrecio;
use App\Models\Categoria;
use App\Models\Configuracion;
use App\Models\Marca;
use App\Models\Producto;
use App\Services\GestionPrecios;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpSpreadsheet\Reader\Exception as ErrorLecturaExcel;

class PrecioController extends Controller
{
    public function index(Request $request)
    {
        $buscar = trim($request->string('buscar'));
        $productos = Producto::query()
            ->when($buscar !== '', fn ($q) => $q->where(fn ($q) => $q
                ->where('nombre', 'like', "%{$buscar}%")->orWhere('codigo', 'like', "%{$buscar}%")))
            ->orderBy('nombre')->orderBy('id')->paginate(25)->withQueryString();

        return view('productos.precios', [
            'productos' => $productos,
            'categorias' => Categoria::orderBy('nombre')->get(),
            'marcas' => Marca::orderBy('nombre')->get(),
            'campos' => GestionPrecios::CAMPOS,
            'moneda' => Configuracion::monedaSimbolo(),
        ]);
    }

    public function historial()
    {
        return view('productos.historial-precios', [
            'cambios' => CambioPrecio::latest('id')->paginate(40),
            'campos' => GestionPrecios::CAMPOS,
        ]);
    }

    public function plantilla()
    {
        return Excel::download(new PlantillaPreciosExport(), 'Plantilla_Actualizacion_Precios.xlsx');
    }

    public function previsualizar(Request $request, GestionPrecios $precios, string $metodo)
    {
        $cambios = match ($metodo) {
            'porcentaje' => $this->porcentaje($request, $precios),
            'excel' => $this->excel($request, $precios),
            'lista' => $this->lista($request, $precios),
            'pos' => $this->pos($request, $precios),
        };

        if (!$cambios) {
            throw ValidationException::withMessages(['precios' => 'No se encontraron precios distintos para aplicar.']);
        }

        $token = Str::random(48);
        $request->session()->put('precios_pendientes', [
            'token' => $token,
            'usuario' => $request->user()->id,
            'metodo' => $metodo,
            'vence' => now()->addMinutes(15)->timestamp,
            'cambios' => $cambios,
        ]);

        return response()->json(['token' => $token, 'cambios' => $cambios]);
    }

    public function aplicar(Request $request, GestionPrecios $precios)
    {
        $datos = $request->validate(['token' => 'required|string|size:48', 'motivo' => 'required|string|max:255'], [
            'motivo.required' => 'Escribe el motivo antes de aplicar los cambios.',
            'motivo.max' => 'El motivo puede tener hasta 255 caracteres.',
        ]);
        $pendiente = $request->session()->get('precios_pendientes');
        if (!$pendiente || !hash_equals($pendiente['token'], $datos['token'])
            || $pendiente['usuario'] !== $request->user()->id || $pendiente['vence'] < now()->timestamp) {
            throw ValidationException::withMessages(['precios' => 'La vista previa venció o fue reemplazada. Genera una nueva.']);
        }

        $cantidad = $precios->aplicar($pendiente['cambios'], $request->user(), $pendiente['metodo'], $datos['motivo']);
        $request->session()->forget('precios_pendientes');

        return response()->json(['actualizados' => $cantidad]);
    }

    private function porcentaje(Request $request, GestionPrecios $precios): array
    {
        $datos = $request->validate([
            'porcentaje' => 'required|numeric|between:-99.99,1000|not_in:0',
            'campos' => 'required|array|min:1|max:4',
            'campos.*' => ['required', 'distinct', Rule::in(array_keys(GestionPrecios::CAMPOS))],
            'alcance' => 'required|in:todos,categoria,marca,seleccion',
            'categoria' => 'nullable|required_if:alcance,categoria|exists:categorias,id',
            'marca' => 'nullable|required_if:alcance,marca|exists:marcas,id',
            'ids' => 'nullable|required_if:alcance,seleccion|array|min:1',
            'ids.*' => 'integer|distinct|exists:productos,id',
        ], [
            'porcentaje.required' => 'Ingresa el porcentaje de aumento o disminución.',
            'porcentaje.not_in' => 'Ingresa un porcentaje distinto de cero.',
            'campos.required' => 'Selecciona al menos una tarifa para actualizar.',
            'campos.min' => 'Selecciona al menos una tarifa para actualizar.',
            'categoria.required_if' => 'Selecciona una categoría.',
            'marca.required_if' => 'Selecciona una marca.',
            'ids.required_if' => 'Marca al menos un producto en la lista o elige otro alcance.',
            'ids.min' => 'Marca al menos un producto en la lista o elige otro alcance.',
        ]);

        $productos = Producto::query()
            ->when($datos['alcance'] === 'categoria', fn ($q) => $q->where('id_categoria', $datos['categoria']))
            ->when($datos['alcance'] === 'marca', fn ($q) => $q->where('id_marca', $datos['marca']))
            ->when($datos['alcance'] === 'seleccion', fn ($q) => $q->whereIn('id', $datos['ids']))
            ->orderBy('id')->lazyById();

        $cambios = [];
        foreach ($productos as $producto) {
            foreach ($datos['campos'] as $campo) {
                if ($producto->{$campo} <= 0 || (str_ends_with($campo, '_secundario') && !$producto->id_unidad_secundaria)) {
                    continue;
                }
                $nuevo = max(0.01, round($producto->{$campo} * (1 + $datos['porcentaje'] / 100), 2));
                if ($cambio = $precios->cambio($producto, $campo, $nuevo)) {
                    $cambios[] = $cambio;
                }
            }
        }

        return $cambios;
    }

    private function excel(Request $request, GestionPrecios $precios): array
    {
        $request->validate(['archivo' => 'required|file|mimes:xlsx|max:10240']);
        $importacion = new PreciosImport();
        try {
            Excel::import($importacion, $request->file('archivo'), null, \Maatwebsite\Excel\Excel::XLSX);
        } catch (ErrorLecturaExcel $e) {
            throw ValidationException::withMessages(['archivo' => 'No se pudo leer el Excel. Descarga una plantilla nueva y copia los precios.']);
        }

        $filas = $importacion->filas();
        $encabezados = $filas->first()?->keys()->all() ?? [];
        if (!in_array('codigo', $encabezados, true) || !array_intersect($encabezados, array_keys(GestionPrecios::CAMPOS))) {
            throw ValidationException::withMessages(['archivo' => 'El Excel debe incluir la columna codigo y al menos una columna de precio de la plantilla.']);
        }

        $productos = Producto::query()->get()->keyBy(fn (Producto $producto) => mb_strtoupper(trim($producto->codigo ?? '')));
        $vistos = [];
        $cambios = [];
        foreach ($filas as $indice => $fila) {
            $numeroFila = $indice + 2;
            $valores = $fila->only(array_keys(GestionPrecios::CAMPOS))->filter(fn ($valor) => $valor !== null && trim((string) $valor) !== '');
            $codigo = trim((string) ($fila['codigo'] ?? ''));
            if ($codigo === '' && $valores->isEmpty()) {
                continue;
            }
            $clave = mb_strtoupper($codigo);
            $producto = $productos->get($clave);
            if ($codigo === '' || !$producto || isset($vistos[$clave])) {
                throw ValidationException::withMessages(['archivo' => "Fila {$numeroFila}: el código «{$codigo}» está vacío, repetido o no existe en el catálogo."]);
            }
            $vistos[$clave] = true;
            foreach ($valores as $campo => $valor) {
                if ($cambio = $precios->cambio($producto, $campo, $valor)) {
                    $cambios[] = $cambio;
                }
            }
        }

        return $cambios;
    }

    private function lista(Request $request, GestionPrecios $precios): array
    {
        $datos = $request->validate([
            'filas' => 'required|array|max:25',
            'filas.*' => 'required|array:' . implode(',', array_keys(GestionPrecios::CAMPOS)),
            'filas.*.*' => 'nullable|numeric',
        ]);
        $ids = array_keys($datos['filas']);
        if (collect($ids)->contains(fn ($id) => !ctype_digit((string) $id))) {
            throw ValidationException::withMessages(['precios' => 'La selección de productos es inválida.']);
        }
        $productos = Producto::whereIn('id', $ids)->get()->keyBy('id');
        $cambios = [];
        foreach ($datos['filas'] as $id => $fila) {
            $producto = $productos->get($id);
            if (!$producto) {
                throw ValidationException::withMessages(['precios' => 'Un producto seleccionado ya no está disponible.']);
            }
            foreach ($fila as $campo => $valor) {
                if ($valor !== null && ($cambio = $precios->cambio($producto, $campo, $valor))) {
                    $cambios[] = $cambio;
                }
            }
        }

        return $cambios;
    }

    private function pos(Request $request, GestionPrecios $precios): array
    {
        abort_unless($request->user()->tienePermiso('pos'), 403);
        $datos = $request->validate([
            'id' => 'required|integer',
            'campo' => ['required', Rule::in(array_keys(GestionPrecios::CAMPOS))],
            'precio' => 'required|numeric',
        ]);
        $producto = Producto::findOrFail($datos['id']);
        $cambio = $precios->cambio($producto, $datos['campo'], $datos['precio']);

        return $cambio ? [$cambio] : [];
    }
}
