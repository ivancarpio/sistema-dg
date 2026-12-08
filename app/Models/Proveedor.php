<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Proveedor extends Model
{
    protected $table = 'proveedores';

    protected $fillable = [
        'nombre', 'contacto', 'telefono', 'email', 'direccion',
        'identificador_fiscal', 'notas', 'activo',
    ];

    protected $casts = ['activo' => 'boolean'];

    public function movimientos()
    {
        return $this->hasMany(Movimiento::class, 'id_proveedor');
    }
}
