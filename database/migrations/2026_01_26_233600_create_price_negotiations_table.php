<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('price_negotiations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('buyer_id')->constrained('users')->onDelete('cascade');
            $table->foreignId('supplier_id')->constrained('users')->onDelete('cascade');
            $table->foreignId('product_id')->constrained('products')->onDelete('cascade');
            $table->integer('requested_quantity');
            $table->decimal('original_price', 12, 2);
            $table->decimal('requested_price', 12, 2);
            $table->text('buyer_notes')->nullable();
            $table->decimal('counter_price', 12, 2)->nullable();
            $table->integer('counter_min_quantity')->nullable();
            $table->text('supplier_notes')->nullable();
            $table->decimal('final_price', 12, 2)->nullable();
            $table->integer('min_quantity')->nullable();
            $table->date('valid_until')->nullable();
            $table->string('status')->default('pending');
            $table->timestamps();

            // Index for quick lookup
            $table->index(['buyer_id', 'product_id', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('price_negotiations');
    }
};
