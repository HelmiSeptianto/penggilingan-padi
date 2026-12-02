<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('web_orders', function (Blueprint $table) {
            $table->id();
            $table->string('order_number')->unique();
            $table->foreignId('customer_id')->nullable()->constrained()->nullOnDelete();
            $table->string('customer_name');
            $table->string('phone', 30);
            $table->string('email')->nullable();
            $table->text('delivery_address')->nullable();
            $table->date('requested_delivery_date')->nullable();
            $table->enum('status', ['pending', 'approved', 'rejected', 'cancelled', 'converted'])->default('pending');
            $table->decimal('total_amount', 17, 2)->default(0);
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['status', 'created_at']);
        });

        Schema::create('web_order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('web_order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->restrictOnDelete();
            $table->foreignId('product_unit_id')->constrained()->restrictOnDelete();
            $table->decimal('quantity', 14, 3);
            $table->decimal('quantity_kg', 14, 3);
            $table->decimal('unit_price', 15, 2);
            $table->decimal('line_total', 17, 2);
            $table->timestamps();
        });

        Schema::create('sales', function (Blueprint $table) {
            $table->id();
            $table->string('invoice_number')->unique();
            $table->foreignId('web_order_id')->nullable()->unique()->constrained()->nullOnDelete();
            $table->foreignId('customer_id')->nullable()->constrained()->nullOnDelete();
            $table->dateTime('sold_at');
            $table->date('due_date')->nullable();
            $table->enum('status', ['draft', 'posted', 'cancelled'])->default('draft');
            $table->decimal('subtotal', 17, 2)->default(0);
            $table->decimal('discount_amount', 17, 2)->default(0);
            $table->decimal('total_amount', 17, 2)->default(0);
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['status', 'sold_at']);
            $table->index(['customer_id', 'due_date']);
        });

        Schema::create('sale_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sale_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->restrictOnDelete();
            $table->foreignId('product_unit_id')->constrained()->restrictOnDelete();
            $table->decimal('quantity', 14, 3);
            $table->decimal('quantity_kg', 14, 3);
            $table->decimal('unit_price', 15, 2);
            $table->decimal('line_total', 17, 2);
            $table->decimal('unit_cost_per_kg', 15, 2);
            $table->decimal('cost_total', 17, 2);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sale_items');
        Schema::dropIfExists('sales');
        Schema::dropIfExists('web_order_items');
        Schema::dropIfExists('web_orders');
    }
};
