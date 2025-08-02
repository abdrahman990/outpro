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
        // إضافة عمود deleted_at لجدول فواتير الشراء
        Schema::table('purchase_invoices', function (Blueprint $table) {
            $table->softDeletes();
        });

        // إضافة عمود deleted_at لجدول فواتير المبيعات
        Schema::table('sale_invoices', function (Blueprint $table) {
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // حذف عمود deleted_at من جدول فواتير الشراء
        Schema::table('purchase_invoices', function (Blueprint $table) {
            $table->dropSoftDeletes();
        });

        // حذف عمود deleted_at من جدول فواتير المبيعات
        Schema::table('sale_invoices', function (Blueprint $table) {
            $table->dropSoftDeletes();
        });
    }
};
