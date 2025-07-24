<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddDatesToTachesTable extends Migration
{
    public function up()
    {
        Schema::table('taches', function (Blueprint $table) {
            $table->date('date_debut')->nullable()->after('statut');
            $table->date('date_fin')->nullable()->after('date_debut');
            $table->integer('duree_prevue_jours')->nullable()->after('date_fin')->comment('Durée prévue pour le statut "En cours" en jours');
        });
    }

    public function down()
    {
        Schema::table('taches', function (Blueprint $table) {
            $table->dropColumn(['date_debut', 'date_fin', 'duree_prevue_jours']);
        });
    }
}