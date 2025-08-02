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
        Schema::create('inventory_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->foreignId('item_id')->constrained()->onDelete('cascade');
            $table->enum('type', ['purchase', 'sale', 'manual_out', 'manual_adjustment']);
            $table->integer('quantity_change'); // موجب للإدخال، سالب للإخراج
            $table->decimal('unit_price', 10, 2)->nullable(); // سعر الوحدة وقت الحركة
            $table->decimal('total_value', 10, 2)->nullable(); // القيمة الإجمالية للحركة
            $table->string('reason')->nullable(); // سبب الحركة (للتخريج اليدوي)
            $table->text('notes')->nullable(); // ملاحظات إضافية
            $table->nullableMorphs('reference'); // مرجع الحركة (فاتورة شراء، فاتورة بيع، إلخ)
            $table->integer('quantity_before'); // الكمية قبل الحركة
            $table->integer('quantity_after'); // الكمية بعد الحركة
            $table->timestamps();

            // فهارس لتحسين الأداء
            $table->index(['user_id', 'item_id']);
            $table->index(['type']);
            $table->index(['created_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('inventory_movements');
    }
};
