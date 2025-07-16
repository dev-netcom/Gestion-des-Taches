<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateTacheEquipeTable extends Migration
{
    public function up()
    {
        Schema::create('tache_equipe', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tache_id')->constrained('taches')->onDelete('cascade');
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
            $table->foreignId('added_by')->constrained('users')->onDelete('cascade');
            $table->timestamps();
            
            // Éviter les doublons
            $table->unique(['tache_id', 'user_id']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('tache_equipe');
    }
}