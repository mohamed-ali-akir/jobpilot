<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Index sur les clés étrangères qui filtrent les listes : offres d'une entreprise,
     * « Mes offres » (triées par date) et candidats d'une offre.
     * SQLite (la base du projet) ne crée pas d'index pour une clé étrangère.
     * MySQL et MariaDB en créent déjà un : on ne le double pas. L'index à deux
     * colonnes de « Mes offres », qu'elles ne créent pas seules, leur est posé
     * par la migration du 03/12.
     */
    public function up(): void
    {
        if ($this->indexeDejaLesClesEtrangeres()) {
            return;
        }

        Schema::table('offers', function (Blueprint $table) {
            $table->index('company_id');
            $table->index(['user_id', 'created_at']);
        });

        Schema::table('candidat_offer', function (Blueprint $table) {
            $table->index('offer_id');
        });
    }

    public function down(): void
    {
        if ($this->indexeDejaLesClesEtrangeres()) {
            return;
        }

        Schema::table('offers', function (Blueprint $table) {
            $table->dropIndex(['company_id']);
            $table->dropIndex(['user_id', 'created_at']);
        });

        Schema::table('candidat_offer', function (Blueprint $table) {
            $table->dropIndex(['offer_id']);
        });
    }

    private function indexeDejaLesClesEtrangeres(): bool
    {
        return in_array(DB::getDriverName(), ['mysql', 'mariadb'], true);
    }
};
