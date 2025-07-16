<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateTacheRessourcesTable extends Migration
{
    public function up()
    {
        Schema::create('tache_ressources', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tache_id')->constrained('taches')->onDelete('cascade');
            $table->string('nom_ressource');
            $table->enum('type_ressource', ['matériel', 'logiciel', 'espace', 'transport', 'financier', 'humain', 'service']);
            $table->text('description');
            $table->string('quantite');
            $table->date('date_debut_souhaitee');
            $table->date('date_fin_souhaitee')->nullable();
            $table->enum('priorite', ['faible', 'normale', 'élevée'])->default('normale');
            $table->enum('statut', ['demandé', 'approuvé', 'refusé', 'livré'])->default('demandé');
            $table->foreignId('demande_par')->constrained('users')->onDelete('cascade');
            $table->foreignId('fourni_par')->nullable()->constrained('users')->onDelete('set null');
            $table->timestamp('date_demande');
            $table->timestamp('date_reponse')->nullable();
            $table->text('commentaires')->nullable();
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('tache_ressources');
    }
}