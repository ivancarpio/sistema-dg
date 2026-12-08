<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('price_changes', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('producto_id');
            $table->unsignedBigInteger('usuario_id');
            $table->unsignedBigInteger('venta_id')->nullable();
            $table->string('producto_nombre');
            $table->string('producto_codigo')->nullable();
            $table->string('usuario_nombre');
            $table->string('metodo', 30);
            $table->string('campo', 40);
            $table->decimal('precio_anterior', 12, 2)->nullable();
            $table->decimal('precio_nuevo', 12, 2)->nullable();
            $table->string('motivo', 255);
            $table->timestamp('created_at')->useCurrent();
            $table->index(['producto_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('price_changes');
    }
};
