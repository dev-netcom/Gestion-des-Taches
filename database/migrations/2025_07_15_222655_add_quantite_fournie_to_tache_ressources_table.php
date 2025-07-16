<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('tache_ressources', function (Blueprint $table) {
            $table->string('quantite_fournie')->nullable()->after('quantite');
        });
    }

    public function down()
    {
        Schema::table('tache_ressources', function (Blueprint $table) {
            $table->dropColumn('quantite_fournie');
        });
    }
};