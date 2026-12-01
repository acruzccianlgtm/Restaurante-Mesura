<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('reserva', function (Blueprint $table): void {
            if (! Schema::hasColumn('reserva', 'id_cliente')) {
                $table->unsignedInteger('id_cliente')->nullable()->after('id_mesa');
            }
        });

        Schema::table('reserva', function (Blueprint $table): void {
            if (Schema::hasColumn('reserva', 'id_cliente')) {
                $table->foreign('id_cliente', 'reserva_id_cliente_fk')->references('id')->on('usuarios')->nullOnDelete();
                $table->index('id_cliente', 'reserva_id_cliente_idx');
            }
        });
    }

    public function down(): void
    {
        Schema::table('reserva', function (Blueprint $table): void {
            if (Schema::hasColumn('reserva', 'id_cliente')) {
                $table->dropForeign('reserva_id_cliente_fk');
                $table->dropIndex('reserva_id_cliente_idx');
                $table->dropColumn('id_cliente');
            }
        });
    }
};
