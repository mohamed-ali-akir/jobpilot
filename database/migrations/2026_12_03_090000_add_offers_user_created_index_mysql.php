<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Index de « Mes offres » (offres d'un compte, les plus récentes d'abord) sous MySQL et MariaDB.
     * La migration du 01/12 s'arrête tout de suite sur ces bases, parce qu'elles indexent déjà
     * chaque clé étrangère : elle sautait donc aussi cet index à deux colonnes, qu'aucune base
     * ne crée seule. SQLite l'a déjà reçu par cette migration-là : rien à faire ici.
     */
    public function up(): void
    {
        if (! $this->estMysqlOuMariadb() || Schema::hasIndex('offers', ['user_id', 'created_at'])) {
            return;
        }

        Schema::table('offers', function (Blueprint $table) {
            $table->index(['user_id', 'created_at']);
        });
    }

    public function down(): void
    {
        if (! $this->estMysqlOuMariadb() || ! Schema::hasIndex('offers', ['user_id', 'created_at'])) {
            return;
        }

        Schema::table('offers', function (Blueprint $table) {
            // MySQL retire l'index qu'il avait créé seul pour la clé étrangère dès qu'un autre index
            // commence par sa colonne : sans un index simple posé d'abord, il refuserait de retirer celui-ci.
            if (! Schema::hasIndex('offers', ['user_id'])) {
                $table->index('user_id');
            }

            $table->dropIndex(['user_id', 'created_at']);
        });
    }

    private function estMysqlOuMariadb(): bool
    {
        return in_array(DB::getDriverName(), ['mysql', 'mariadb'], true);
    }
};
