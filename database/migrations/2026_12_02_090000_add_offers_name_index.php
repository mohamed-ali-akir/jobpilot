<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Index sur le nom des offres : la liste déroulante des offres,
     * dans le formulaire d'un candidat, est triée par nom.
     */
    public function up(): void
    {
        Schema::table('offers', function (Blueprint $table) {
            $table->index('name');
        });
    }

    public function down(): void
    {
        Schema::table('offers', function (Blueprint $table) {
            $table->dropIndex(['name']);
        });
    }
};
