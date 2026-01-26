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
        Schema::create('farming_contracts', function (Blueprint $table) {
            $table->id();
            $table->string('contract_number')->unique();
            $table->foreignId('buyer_id')->constrained('users')->onDelete('cascade');
            $table->foreignId('supplier_id')->constrained('users')->onDelete('cascade');
            $table->foreignId('product_id')->constrained('products')->onDelete('cascade');
            $table->integer('total_quantity');
            $table->integer('delivery_quantity');
            $table->string('delivery_frequency');
            $table->decimal('agreed_price', 12, 2);
            $table->date('start_date');
            $table->date('end_date');
            $table->integer('delivered_quantity')->default(0);
            $table->integer('deliveries_completed')->default(0);
            $table->string('status')->default('draft');
            $table->text('buyer_notes')->nullable();
            $table->text('supplier_notes')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->timestamp('rejected_at')->nullable();
            $table->softDeletes();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('farming_contracts');
    }
};
