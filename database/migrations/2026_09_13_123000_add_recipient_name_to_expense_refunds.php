<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Rimborsi anche per non soci: member_id nullable + recipient_name (nome libero).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('expense_refunds', function (Blueprint $table) {
            $table->string('recipient_name', 255)->nullable()->after('member_id');
        });

        $driver = Schema::getConnection()->getDriverName();
        if ($driver === 'mysql') {
            Schema::table('expense_refunds', function (Blueprint $table) {
                $table->dropForeign(['member_id']);
            });
            DB::statement('ALTER TABLE expense_refunds MODIFY member_id BIGINT UNSIGNED NULL');
            Schema::table('expense_refunds', function (Blueprint $table) {
                $table->foreign('member_id')->references('id')->on('members')->nullOnDelete();
            });
        } elseif ($driver === 'sqlite') {
            Schema::rename('expense_refunds', 'expense_refunds_old');
            Schema::create('expense_refunds', function (Blueprint $table) {
                $table->id();
                $table->foreignId('member_id')->nullable()->constrained()->nullOnDelete();
                $table->string('recipient_name', 255)->nullable();
                $table->date('refund_date');
                $table->string('status', 20)->default('bozza');
                $table->decimal('total', 12, 2)->default(0);
                $table->foreignId('receipt_id')->nullable()->constrained()->nullOnDelete();
                $table->timestamps();
            });
            DB::statement('INSERT INTO expense_refunds (id, member_id, recipient_name, refund_date, status, total, receipt_id, created_at, updated_at) SELECT id, member_id, recipient_name, refund_date, status, total, receipt_id, created_at, updated_at FROM expense_refunds_old');
            Schema::drop('expense_refunds_old');
        } else {
            Schema::table('expense_refunds', function (Blueprint $table) {
                $table->dropForeign(['member_id']);
            });
            Schema::table('expense_refunds', function (Blueprint $table) {
                $table->unsignedBigInteger('member_id')->nullable()->change();
                $table->foreign('member_id')->references('id')->on('members')->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        $driver = Schema::getConnection()->getDriverName();
        if ($driver === 'mysql') {
            Schema::table('expense_refunds', function (Blueprint $table) {
                $table->dropForeign(['member_id']);
            });
            DB::statement('ALTER TABLE expense_refunds MODIFY member_id BIGINT UNSIGNED NOT NULL');
            Schema::table('expense_refunds', function (Blueprint $table) {
                $table->foreign('member_id')->references('id')->on('members')->cascadeOnDelete();
            });
        }

        Schema::table('expense_refunds', function (Blueprint $table) {
            $table->dropColumn('recipient_name');
        });
    }
};
