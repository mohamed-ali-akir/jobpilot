<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Index sur les colonnes qui servent à trier les listes paginées :
     * offres les plus récentes (latest), entreprises, candidats et comptes par nom.
     */
    public function up(): void
    {
        Schema::table('offers', function (Blueprint $table) {
            $table->index('created_at');
        });

        Schema::table('companies', function (Blueprint $table) {
            $table->index('nom');
        });

        Schema::table('candidats', function (Blueprint $table) {
            $table->index('lastname');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->index('name');
        });
    }

    public function down(): void
    {
        Schema::table('offers', function (Blueprint $table) {
            $table->dropIndex(['created_at']);
        });

        Schema::table('companies', function (Blueprint $table) {
            $table->dropIndex(['nom']);
        });

        Schema::table('candidats', function (Blueprint $table) {
            $table->dropIndex(['lastname']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex(['name']);
        });
    }
};
