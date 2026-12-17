<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Lingua del socio (it predefinito, en) e template email bilingui:
 * subject/body_html esistenti restano il testo italiano, subject_en/body_html_en il testo inglese.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('members', function (Blueprint $table) {
            $table->string('lingua', 2)->default('it')->after('telefono');
        });

        Schema::table('email_templates', function (Blueprint $table) {
            $table->string('subject_en')->nullable()->after('body_html');
            $table->longText('body_html_en')->nullable()->after('subject_en');
        });

        // Precompila il testo inglese predefinito per i template già presenti.
        foreach (config('email_templates.types', []) as $tipo => $config) {
            DB::table('email_templates')
                ->where('tipo', $tipo)
                ->whereNull('body_html_en')
                ->update([
                    'subject_en' => $config['default_subject_en'] ?? null,
                    'body_html_en' => $config['default_body_en'] ?? null,
                ]);
        }
    }

    public function down(): void
    {
        Schema::table('email_templates', function (Blueprint $table) {
            $table->dropColumn(['subject_en', 'body_html_en']);
        });

        Schema::table('members', function (Blueprint $table) {
            $table->dropColumn('lingua');
        });
    }
};
