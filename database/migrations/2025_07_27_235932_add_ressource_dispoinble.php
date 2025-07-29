<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('tache_ressources', function (Blueprint $table) {
            $table->foreignId('ressource_disponible_id')->nullable()->after('tache_id')->constrained('ressources_disponibles')->onDelete('set null');
            $table->boolean('est_personnalisee')->default(false)->after('ressource_disponible_id');
        });
    }

    public function down()
    {
        Schema::table('tache_ressources', function (Blueprint $table) {
            $table->dropForeign(['ressource_disponible_id']);
            $table->dropColumn(['ressource_disponible_id', 'est_personnalisee']);
        });
    }
};