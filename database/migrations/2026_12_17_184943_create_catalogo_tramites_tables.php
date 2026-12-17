<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('categorias_tramites', function (Blueprint $table) {
            $table->id();
            $table->string('clave', 60)->unique();
            $table->string('nombre');
            $table->string('descripcion');
            $table->string('imagen', 100);
            $table->string('icono', 60);
            $table->string('estilo', 60);
            $table->unsignedTinyInteger('orden');
            $table->timestamps();
        });

        Schema::create('tramites', function (Blueprint $table) {
            $table->id();
            $table->foreignId('categoria_tramite_id')->constrained('categorias_tramites')->restrictOnDelete();
            $table->string('identificador', 100)->unique();
            $table->string('homoclave', 100)->unique();
            $table->string('dependencia');
            $table->string('nombre', 512);
            $table->text('motivo_inclusion')->nullable();
            $table->text('requisitos_observaciones')->nullable();
            $table->string('hoja', 100);
            $table->unsignedSmallInteger('fila');
            $table->json('datos_contacto')->nullable();
            $table->boolean('activo')->default(true);
            $table->unique(['hoja', 'fila']);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tramites');
        Schema::dropIfExists('categorias_tramites');
    }
};
