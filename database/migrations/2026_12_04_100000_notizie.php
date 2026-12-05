<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Notizie interne del pannello, scritte dal superadmin (nazionali) o da un amministratore regionale
 * (`comitato_regionale_id` = la sua regione) e lette dagli amministratori dei ruoli in `ruoli_destinatari`.
 * Regioni destinatarie: tutte (`tutte_le_regioni`) oppure quelle della tabella di collegamento.
 * `pubblicata_at` vuota = bozza; `archiviata_at` valorizzata = fuori dalla dashboard, mai cancellata.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notizie', function (Blueprint $table) {
            $table->id();
            $table->string('titolo');
            $table->text('corpo');
            $table->foreignId('autore_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('comitato_regionale_id')->nullable()->constrained('comitati_regionali')->nullOnDelete();
            $table->boolean('tutte_le_regioni')->default(false);
            $table->jsonb('ruoli_destinatari');
            $table->timestamp('pubblicata_at')->nullable()->index();
            $table->timestamp('archiviata_at')->nullable();
            $table->timestamps();
        });

        Schema::create('notizia_comitato_regionale', function (Blueprint $table) {
            $table->foreignId('notizia_id')->constrained('notizie')->cascadeOnDelete();
            $table->foreignId('comitato_regionale_id')->constrained('comitati_regionali')->cascadeOnDelete();
            $table->primary(['notizia_id', 'comitato_regionale_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notizia_comitato_regionale');
        Schema::dropIfExists('notizie');
    }
};
