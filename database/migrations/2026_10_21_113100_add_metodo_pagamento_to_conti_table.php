<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('conti', function (Blueprint $table) {
            $table->string('metodo_pagamento')->nullable()->after('iban');
        });
    }

    public function down(): void
    {
        Schema::table('conti', function (Blueprint $table) {
            $table->dropColumn('metodo_pagamento');
        });
    }
};
