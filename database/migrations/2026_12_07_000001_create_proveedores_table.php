<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('proveedores')) {
            Schema::create('proveedores', function (Blueprint $table) {
                $table->id();
                $table->string('nombre', 255);
                $table->string('contacto', 255)->nullable();
                $table->string('telefono', 50)->nullable();
                $table->string('email', 100)->nullable();
                $table->string('direccion', 255)->nullable();
                $table->string('identificador_fiscal', 50)->nullable();
                $table->text('notas')->nullable();
                $table->boolean('activo')->default(true);
                $table->timestamps();
                $table->index('nombre');
                $table->index('activo');
            });
        } else {
            // Completa la tabla anterior sin eliminar los datos que ya contiene.
            Schema::table('proveedores', function (Blueprint $table) {
                if (!Schema::hasColumn('proveedores', 'contacto')) {
                    $table->string('contacto', 255)->nullable();
                }
                if (!Schema::hasColumn('proveedores', 'telefono')) {
                    $table->string('telefono', 50)->nullable();
                }
                if (!Schema::hasColumn('proveedores', 'email')) {
                    $table->string('email', 100)->nullable();
                }
                if (!Schema::hasColumn('proveedores', 'direccion')) {
                    $table->string('direccion', 255)->nullable();
                }
                if (!Schema::hasColumn('proveedores', 'identificador_fiscal')) {
                    $table->string('identificador_fiscal', 50)->nullable();
                }
                if (!Schema::hasColumn('proveedores', 'notas')) {
                    $table->text('notas')->nullable();
                }
                if (!Schema::hasColumn('proveedores', 'activo')) {
                    $table->boolean('activo')->default(true);
                }
                if (!Schema::hasColumn('proveedores', 'created_at')) {
                    $table->timestamp('created_at')->nullable();
                }
                if (!Schema::hasColumn('proveedores', 'updated_at')) {
                    $table->timestamp('updated_at')->nullable();
                }
            });

            if (Schema::hasColumn('proveedores', 'documento')) {
                DB::table('proveedores')->whereNull('identificador_fiscal')
                    ->whereNotNull('documento')->update(['identificador_fiscal' => DB::raw('documento')]);
            }
        }

        Schema::table('movimientos', function (Blueprint $table) {
            if (!Schema::hasColumn('movimientos', 'id_proveedor')) {
                $table->foreignId('id_proveedor')->nullable()->after('proveedor')
                    ->constrained('proveedores')->nullOnDelete();
            }
        });

        $porNombre = [];
        $guardarProveedor = function (string $nombre, array $datos = []) use (&$porNombre): ?int {
            $nombre = trim($nombre);
            if ($nombre === '') return null;

            $clave = mb_strtolower($nombre);
            if (!isset($porNombre[$clave])) {
                $existente = DB::table('proveedores')
                    ->whereRaw('LOWER(TRIM(nombre)) = ?', [$clave])
                    ->first();

                if ($existente) {
                    $porNombre[$clave] = $existente->id;
                } else {
                    $porNombre[$clave] = DB::table('proveedores')->insertGetId(array_merge([
                        'nombre' => $nombre,
                        'activo' => 1,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ], $datos));
                }
            }

            $id = $porNombre[$clave];
            if ($datos) {
                $actual = DB::table('proveedores')->where('id', $id)->first();
                $completar = [];
                foreach (['contacto', 'telefono', 'email', 'direccion', 'identificador_fiscal'] as $campo) {
                    if (empty($actual->{$campo}) && !empty($datos[$campo])) $completar[$campo] = $datos[$campo];
                }
                if ($completar) {
                    $completar['updated_at'] = now();
                    DB::table('proveedores')->where('id', $id)->update($completar);
                }
            }

            return $id;
        };

        if (Schema::hasColumn('movimientos', 'proveedor')) {
            DB::table('movimientos')->whereNotNull('proveedor')->where('proveedor', '!=', '')
                ->distinct()->orderBy('proveedor')->pluck('proveedor')->each(function ($nombre) use ($guardarProveedor) {
                    $id = $guardarProveedor((string) $nombre);
                    if ($id) {
                        $normalizado = mb_strtolower(trim((string) $nombre));
                        DB::table('movimientos')->whereRaw('LOWER(TRIM(proveedor)) = ?', [$normalizado])
                            ->whereNull('id_proveedor')->update(['id_proveedor' => $id]);
                    }
                });
        }

        if (Schema::hasTable('cotizaciones')) {
            DB::table('cotizaciones')->where('tipo_cotizacion', 'proveedor')->orderBy('id')->get()->each(function ($cotizacion) use ($guardarProveedor) {
                $nombre = trim((string) ($cotizacion->destinatario_empresa ?: $cotizacion->destinatario_nombre));
                $guardarProveedor($nombre, [
                    'contacto' => $cotizacion->destinatario_nombre ?: null,
                    'telefono' => $cotizacion->destinatario_telefono ?: null,
                    'direccion' => $cotizacion->destinatario_direccion ?: null,
                    'identificador_fiscal' => $cotizacion->destinatario_nit ?: null,
                ]);
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('movimientos', 'id_proveedor')) {
            Schema::table('movimientos', function (Blueprint $table) {
                $table->dropConstrainedForeignId('id_proveedor');
            });
        }
        Schema::dropIfExists('proveedores');
    }
};
