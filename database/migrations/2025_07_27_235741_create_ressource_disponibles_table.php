<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('ressources_disponibles', function (Blueprint $table) {
            $table->id();
            $table->string('nom_ressource');
            $table->enum('type_ressource', ['matériel', 'logiciel', 'espace', 'transport', 'financier', 'humain', 'service']);
            $table->text('description')->nullable();
            $table->string('quantite_totale');
            $table->string('quantite_disponible');
            $table->boolean('est_disponible')->default(true);
            $table->string('localisation')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('cree_par')->constrained('users')->onDelete('cascade');
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('ressources_disponibles');
    }
};