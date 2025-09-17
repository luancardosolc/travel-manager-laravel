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
        Schema::table('travel_requests', function (Blueprint $table) {
            // Adicionar campo para identificar quem vai viajar
            $table->foreignId('traveler_id')->nullable()->after('user_id')->constrained('users')->onDelete('cascade');

            // Adicionar campo para nome do viajante (pode ser diferente do solicitante)
            $table->string('traveler_name')->nullable()->after('requester_name');

            // Adicionar índice para otimizar consultas
            $table->index(['traveler_id', 'status']);
        });

        // Atualizar registros existentes: traveler_id = user_id (comportamento atual)
        DB::statement('UPDATE travel_requests SET traveler_id = user_id, traveler_name = requester_name WHERE traveler_id IS NULL');

        // Tornar traveler_id obrigatório após popular dados existentes
        Schema::table('travel_requests', function (Blueprint $table) {
            $table->foreignId('traveler_id')->nullable(false)->change();
            $table->string('traveler_name')->nullable(false)->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('travel_requests', function (Blueprint $table) {
            $table->dropIndex(['traveler_id', 'status']);
            $table->dropColumn(['traveler_id', 'traveler_name']);
        });
    }
};
