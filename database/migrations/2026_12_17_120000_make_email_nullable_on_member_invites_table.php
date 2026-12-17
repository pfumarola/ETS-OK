<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Gli inviti generati come QR code possono non avere un'email:
 * in quel caso l'aspirante socio la inserisce nel modulo.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('member_invites', function (Blueprint $table) {
            $table->string('email')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('member_invites', function (Blueprint $table) {
            $table->string('email')->nullable(false)->change();
        });
    }
};
