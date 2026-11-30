<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ResetGavetaCommand extends Command
{
    protected $signature = 'gaveta:reset {--force : Ejecutar sin pedir confirmación interactiva}';

    protected $description = 'Limpia todo el historial de Gaveta de Efectivo (arqueos_caja y movimientos_caja) dejándola desde 0 sin afectar ventas, pagos ni gastos';

    public function handle(): int
    {
        if (!$this->option('force') && !$this->confirm('¿Deseas reiniciar Gaveta de Efectivo desde 0? Todas las ventas, pagos y gastos quedarán intactos.')) {
            $this->info('Operación cancelada.');
            return self::SUCCESS;
        }

        $stats = [
            'ventas'          => DB::table('ventas')->count(),
            'pagos_desvincul' => 0,
            'gastos_desvinc'  => 0,
            'cc_desvinc'      => 0,
            'movs_eliminados' => 0,
            'turnos_elimin'   => 0,
        ];

        DB::transaction(function () use (&$stats) {
            if (Schema::hasTable('pagos_ventas') && Schema::hasColumn('pagos_ventas', 'arqueo_caja_id')) {
                $stats['pagos_desvincul'] = DB::table('pagos_ventas')
                    ->whereNotNull('arqueo_caja_id')
                    ->update(['arqueo_caja_id' => null]);
            }

            if (Schema::hasTable('gastos')) {
                $updates = [];
                if (Schema::hasColumn('gastos', 'turno_caja_id')) $updates['turno_caja_id'] = null;
                if (Schema::hasColumn('gastos', 'movimiento_caja_id')) $updates['movimiento_caja_id'] = null;
                if (!empty($updates)) {
                    $stats['gastos_desvinc'] = DB::table('gastos')
                        ->where(function ($q) {
                            if (Schema::hasColumn('gastos', 'turno_caja_id')) $q->orWhereNotNull('turno_caja_id');
                            if (Schema::hasColumn('gastos', 'movimiento_caja_id')) $q->orWhereNotNull('movimiento_caja_id');
                        })
                        ->update($updates);
                }
            }

            if (Schema::hasTable('caja_chica_movimientos')) {
                $updates = [];
                if (Schema::hasColumn('caja_chica_movimientos', 'turno_caja_id')) $updates['turno_caja_id'] = null;
                if (Schema::hasColumn('caja_chica_movimientos', 'movimiento_caja_id')) $updates['movimiento_caja_id'] = null;
                if (!empty($updates)) {
                    $stats['cc_desvinc'] = DB::table('caja_chica_movimientos')
                        ->where(function ($q) {
                            if (Schema::hasColumn('caja_chica_movimientos', 'turno_caja_id')) $q->orWhereNotNull('turno_caja_id');
                            if (Schema::hasColumn('caja_chica_movimientos', 'movimiento_caja_id')) $q->orWhereNotNull('movimiento_caja_id');
                        })
                        ->update($updates);
                }
            }

            if (Schema::hasTable('movimientos_caja')) {
                $stats['movs_eliminados'] = DB::table('movimientos_caja')->delete();
            }

            if (Schema::hasTable('arqueos_caja')) {
                $stats['turnos_elimin'] = DB::table('arqueos_caja')->delete();
            }
        });

        // Reiniciar numeración de turnos y movimientos después del commit
        try {
            if (Schema::hasTable('movimientos_caja')) {
                DB::statement('ALTER TABLE movimientos_caja AUTO_INCREMENT = 1');
            }
            if (Schema::hasTable('arqueos_caja')) {
                DB::statement('ALTER TABLE arqueos_caja AUTO_INCREMENT = 1');
            }
        } catch (\Throwable $e) {
            // Ignorar si el motor no requiere o no permite AUTO_INCREMENT reset
        }

        $ventasDespues = DB::table('ventas')->count();

        $this->info("Gaveta de Efectivo reiniciada desde 0 con éxito.");
        $this->line("- Turnos eliminados: {$stats['turnos_elimin']}");
        $this->line("- Movimientos de gaveta eliminados: {$stats['movs_eliminados']}");
        $this->line("- Cobros/pagos preservados y desvinculados del turno: {$stats['pagos_desvincul']}");
        $this->line("- Ventas totales intactas: {$ventasDespues}");

        return self::SUCCESS;
    }
}
