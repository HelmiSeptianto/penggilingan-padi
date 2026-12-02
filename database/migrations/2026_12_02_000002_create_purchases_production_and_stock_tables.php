<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('purchases', function (Blueprint $table) {
            $table->id();
            $table->string('purchase_number')->unique();
            $table->foreignId('supplier_id')->constrained()->restrictOnDelete();
            $table->dateTime('purchased_at');
            $table->enum('status', ['draft', 'posted', 'cancelled'])->default('draft');
            $table->decimal('total_amount', 17, 2)->default(0);
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['status', 'purchased_at']);
        });

        Schema::create('purchase_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('purchase_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->restrictOnDelete();
            $table->foreignId('product_unit_id')->constrained()->restrictOnDelete();
            $table->decimal('quantity', 14, 3);
            $table->decimal('quantity_kg', 14, 3);
            $table->decimal('gross_weight_kg', 14, 3)->nullable();
            $table->decimal('tare_weight_kg', 14, 3)->nullable();
            $table->decimal('moisture_percent', 5, 2)->nullable();
            $table->string('quality')->nullable();
            $table->decimal('unit_price_per_kg', 15, 2);
            $table->decimal('line_total', 17, 2);
            $table->timestamps();
        });

        Schema::create('production_batches', function (Blueprint $table) {
            $table->id();
            $table->string('batch_number')->unique();
            $table->dateTime('produced_at');
            $table->enum('status', ['draft', 'posted', 'cancelled'])->default('draft');
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['status', 'produced_at']);
        });

        Schema::create('production_batch_inputs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('production_batch_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->restrictOnDelete();
            $table->decimal('quantity_kg', 14, 3);
            $table->decimal('unit_cost_per_kg', 15, 2);
            $table->decimal('total_cost', 17, 2);
            $table->timestamps();
        });

        Schema::create('production_batch_costs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('production_batch_id')->constrained()->cascadeOnDelete();
            $table->foreignId('cash_transaction_id')->nullable()->unique()->constrained()->nullOnDelete();
            $table->string('category');
            $table->string('description')->nullable();
            $table->decimal('amount', 17, 2);
            $table->timestamps();
        });

        Schema::create('production_batch_outputs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('production_batch_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->restrictOnDelete();
            $table->decimal('quantity_kg', 14, 3);
            $table->decimal('estimated_sale_price_per_kg', 15, 2);
            $table->decimal('allocated_cost_total', 17, 2)->default(0);
            $table->decimal('unit_cost_per_kg', 15, 2)->default(0);
            $table->timestamps();
        });

        Schema::create('stock_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->restrictOnDelete();
            $table->enum('movement_type', [
                'purchase_in',
                'production_in',
                'production_out',
                'sale_out',
                'adjustment_in',
                'adjustment_out',
            ]);
            $table->decimal('quantity_kg', 14, 3);
            $table->decimal('unit_cost_per_kg', 15, 2);
            $table->string('source_type')->nullable();
            $table->unsignedBigInteger('source_id')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['product_id', 'created_at']);
            $table->index(['source_type', 'source_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_movements');
        Schema::dropIfExists('production_batch_outputs');
        Schema::dropIfExists('production_batch_costs');
        Schema::dropIfExists('production_batch_inputs');
        Schema::dropIfExists('production_batches');
        Schema::dropIfExists('purchase_items');
        Schema::dropIfExists('purchases');
    }
};
