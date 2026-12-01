<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pedido', function (Blueprint $table): void {
            if (! Schema::hasColumn('pedido', 'id_cliente')) {
                $table->unsignedInteger('id_cliente')->nullable()->after('id_pedido');
            }
            if (! Schema::hasColumn('pedido', 'modalidad')) {
                $table->string('modalidad', 20)->default('restaurante')->after('estado');
            }
            if (! Schema::hasColumn('pedido', 'subtotal')) {
                $table->decimal('subtotal', 10, 2)->default(0)->after('tipo_servicio');
            }
            if (! Schema::hasColumn('pedido', 'impuesto')) {
                $table->decimal('impuesto', 10, 2)->default(0)->after('subtotal');
            }
            if (! Schema::hasColumn('pedido', 'costo_envio')) {
                $table->decimal('costo_envio', 10, 2)->default(0)->after('impuesto');
            }
            if (! Schema::hasColumn('pedido', 'propina')) {
                $table->decimal('propina', 10, 2)->default(0)->after('costo_envio');
            }
        });

        Schema::table('pedido', function (Blueprint $table): void {
            if (Schema::hasColumn('pedido', 'id_cliente')) {
                $table->foreign('id_cliente', 'pedido_id_cliente_fk')->references('id')->on('usuarios')->nullOnDelete();
            }
        });
    }

    public function down(): void
    {
        Schema::table('pedido', function (Blueprint $table): void {
            if (Schema::hasColumn('pedido', 'id_cliente')) {
                $table->dropForeign('pedido_id_cliente_fk');
            }
        });

        Schema::table('pedido', function (Blueprint $table): void {
            foreach (['propina', 'costo_envio', 'impuesto', 'subtotal', 'modalidad', 'id_cliente'] as $col) {
                if (Schema::hasColumn('pedido', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
