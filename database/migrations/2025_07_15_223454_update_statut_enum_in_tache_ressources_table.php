<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('tache_ressources', function (Blueprint $table) {
            $table->enum('statut', ['demandé', 'Accepté', 'Refusé', 'Fourni'])->default('demandé')->change();
        });
    }

    public function down()
    {
        Schema::table('tache_ressources', function (Blueprint $table) {
            $table->enum('statut', ['demandé', 'approuvé', 'refusé', 'livré'])->default('demandé')->change();
        });
    }
};