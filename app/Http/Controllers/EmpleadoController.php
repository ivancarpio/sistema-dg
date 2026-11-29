<?php

namespace App\Http\Controllers;

use App\Models\Empleado;
use App\Models\User;
use App\Models\Configuracion;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class EmpleadoController extends Controller
{
    /**
     * Muestra el catálogo de empleados con KPIs y filtros.
     */
    public function index(Request $request)
    {
        $buscar = trim($request->input('buscar', ''));
        $estado = $request->input('estado', 'todos');

        $query = Empleado::with(['user'])->orderBy('nombre_completo', 'asc');

        if (!empty($buscar)) {
            $query->where(function ($q) use ($buscar) {
                $q->where('nombre_completo', 'LIKE', "%{$buscar}%")
                  ->orWhere('ci', 'LIKE', "%{$buscar}%")
                  ->orWhere('cargo', 'LIKE', "%{$buscar}%")
                  ->orWhere('telefono', 'LIKE', "%{$buscar}%");
            });
        }

        if ($estado === 'activo') {
            $query->where('estado', 'activo');
        } elseif ($estado === 'inactivo') {
            $query->where('estado', 'inactivo');
        }

        $empleados = $query->paginate(15)->withQueryString();

        // KPIs
        $totalActivos     = Empleado::where('estado', 'activo')->count();
        $totalInactivos   = Empleado::where('estado', 'inactivo')->count();
        $totalEmpleados   = Empleado::count();
        $planillaEstimada = (float) Empleado::where('estado', 'activo')->sum('sueldo_base');

        // Usuarios disponibles para vincular (aquellos que aún no tienen empleado asignado)
        $usuariosAsignados = Empleado::whereNotNull('user_id')->pluck('user_id')->toArray();
        $usuariosDisponibles = User::whereNotIn('id', $usuariosAsignados)
            ->orderBy('name', 'asc')
            ->get();

        $monedaSimbolo = Configuracion::monedaSimbolo();

        return view('rrhh.empleados.index', compact(
            'empleados',
            'totalActivos',
            'totalInactivos',
            'totalEmpleados',
            'planillaEstimada',
            'usuariosDisponibles',
            'monedaSimbolo',
            'buscar',
            'estado'
        ));
    }

    /**
     * Registra un nuevo empleado.
     */
    public function store(Request $request)
    {
        $request->validate([
            'nombre_completo' => 'required|string|min:3|max:200',
            'ci'              => 'nullable|string|max:50',
            'telefono'        => 'nullable|string|max:50',
            'cargo'           => 'required|string|min:2|max:100',
            'fecha_ingreso'   => 'required|date',
            'sueldo_base'     => 'required|numeric|min:0',
            'frecuencia_pago' => 'required|in:mensual,quincenal',
            'user_id'         => ['nullable', 'exists:users,id', Rule::unique('empleados', 'user_id')],
            'observacion'     => 'nullable|string|max:500',
        ], [
            'nombre_completo.required' => 'Ingresa el nombre completo del empleado.',
            'cargo.required'           => 'Especifica el cargo o puesto de trabajo.',
            'fecha_ingreso.required'   => 'Selecciona la fecha de ingreso.',
            'sueldo_base.required'     => 'Ingresa el sueldo base acordado.',
            'user_id.unique'           => 'Este usuario del sistema ya está vinculado a otro empleado.',
        ]);

        Empleado::create([
            'nombre_completo' => trim($request->nombre_completo),
            'ci'              => $request->ci ? trim($request->ci) : null,
            'telefono'        => $request->telefono ? trim($request->telefono) : null,
            'cargo'           => trim($request->cargo),
            'fecha_ingreso'   => $request->fecha_ingreso,
            'sueldo_base'     => round(floatval($request->sueldo_base), 2),
            'frecuencia_pago' => $request->frecuencia_pago,
            'user_id'         => $request->user_id ?: null,
            'estado'          => 'activo',
            'observacion'     => $request->observacion ? trim($request->observacion) : null,
        ]);

        return redirect()->route('rrhh.empleados.index')->with('success', '¡Empleado registrado exitosamente!');
    }

    /**
     * Actualiza la información de un empleado existente.
     */
    public function update(Request $request, $id)
    {
        $empleado = Empleado::findOrFail($id);

        $request->validate([
            'nombre_completo' => 'required|string|min:3|max:200',
            'ci'              => 'nullable|string|max:50',
            'telefono'        => 'nullable|string|max:50',
            'cargo'           => 'required|string|min:2|max:100',
            'fecha_ingreso'   => 'required|date',
            'sueldo_base'     => 'required|numeric|min:0',
            'frecuencia_pago' => 'required|in:mensual,quincenal',
            'user_id'         => ['nullable', 'exists:users,id', Rule::unique('empleados', 'user_id')->ignore($empleado->id)],
            'observacion'     => 'nullable|string|max:500',
        ], [
            'user_id.unique'           => 'Este usuario del sistema ya está vinculado a otro empleado.',
        ]);

        $empleado->update([
            'nombre_completo' => trim($request->nombre_completo),
            'ci'              => $request->ci ? trim($request->ci) : null,
            'telefono'        => $request->telefono ? trim($request->telefono) : null,
            'cargo'           => trim($request->cargo),
            'fecha_ingreso'   => $request->fecha_ingreso,
            'sueldo_base'     => round(floatval($request->sueldo_base), 2),
            'frecuencia_pago' => $request->frecuencia_pago,
            'user_id'         => $request->user_id ?: null,
            'observacion'     => $request->observacion ? trim($request->observacion) : null,
        ]);

        return redirect()->route('rrhh.empleados.index')->with('success', "¡Datos de {$empleado->nombre_completo} actualizados correctamente!");
    }

    /**
     * Alterna el estado activo / inactivo de un empleado.
     */
    public function toggleEstado($id)
    {
        $empleado = Empleado::findOrFail($id);
        $nuevoEstado = $empleado->estado === 'activo' ? 'inactivo' : 'activo';
        $empleado->update(['estado' => $nuevoEstado]);

        $msg = $nuevoEstado === 'activo'
            ? "Empleado {$empleado->nombre_completo} reactivado exitosamente."
            : "Empleado {$empleado->nombre_completo} marcado como inactivo (no se incluirá en nuevas planillas).";

        return back()->with('success', $msg);
    }
}
