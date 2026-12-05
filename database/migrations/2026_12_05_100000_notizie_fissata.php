<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Notizie fissate: restano in fondo alla Dashboard, sotto «In evidenza», anche quando ne
// arrivano di nuove. Colonna additiva, falsa per tutte le notizie esistenti.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('notizie', function (Blueprint $table) {
            $table->boolean('fissata')->default(false)->after('ruoli_destinatari');
        });
    }

    public function down(): void
    {
        Schema::table('notizie', function (Blueprint $table) {
            $table->dropColumn('fissata');
        });
    }
};
