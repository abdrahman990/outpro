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
        Schema::create('items', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('company');
            $table->decimal('wholesale_price', 8, 2);
            $table->decimal('profit_margin', 5, 2);
            $table->decimal('selling_price', 8, 2);
            $table->string('barcode')->unique();
            $table->date('expiry_date');
            $table->integer('quantity')->default(0);
            $table->foreignId('user_id')->constrained()->onDelete('cascade');

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('items');
    }
};
