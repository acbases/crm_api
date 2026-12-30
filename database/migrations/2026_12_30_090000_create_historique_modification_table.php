<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('historique_modification', function (Blueprint $table) {
            $table->id();
            $table->string('table_modifiee');          // ex: visite, produit_client
            $table->unsignedBigInteger('idenregistrement'); // id de la ligne modifiée
            $table->string('champ');                   // ex: idclient
            $table->text('ancienne_valeur')->nullable();
            $table->text('nouvelle_valeur')->nullable();
            $table->string('action')->nullable();      // ex: changement_client_visite
            $table->foreignId('idvisite')->nullable()->constrained('visite')->nullOnDelete(); // visite concernée
            $table->string('matricule')->nullable();   // matricule de l'utilisateur qui a modifié
            $table->timestamp('date_modification')->useCurrent();
            $table->timestamps();

            $table->index(['table_modifiee', 'idenregistrement']);
            $table->index('idvisite');
            $table->index('matricule');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('historique_modification');
    }
};
