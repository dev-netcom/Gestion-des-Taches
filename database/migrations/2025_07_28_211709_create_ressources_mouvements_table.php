<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateRessourcesMouvementsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('ressources_mouvements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ressource_disponible_id')->constrained('ressources_disponibles')->onDelete('cascade');
            $table->foreignId('tache_ressource_id')->nullable()->constrained('tache_ressources')->onDelete('set null');
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->enum('type_mouvement', ['sortie', 'retour', 'ajustement']);
            $table->string('quantite_avant');
            $table->string('quantite_apres');
            $table->string('quantite_mouvement');
            $table->text('motif')->nullable();
            $table->json('donnees_supplementaires')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('ressources_mouvements');
    }
}
