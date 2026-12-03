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
        // 1. Table des supports de cours ajoutés par le CP / CPA
        Schema::create('course_materials', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('code')->nullable();
            $table->text('description')->nullable();
            $table->decimal('price', 8, 2)->default(10.00); // 10 $ par défaut
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // 2. Table des commandes globales de supports
        Schema::create('material_orders', function (Blueprint $table) {
            $table->id();
            $table->string('order_number')->unique();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->decimal('total_amount', 8, 2)->default(0.00);
            $table->decimal('paid_amount', 8, 2)->default(0.00);
            $table->enum('status', ['pending', 'partially_validated', 'validated', 'cancelled', 'expired'])->default('pending');
            $table->timestamp('expires_at')->nullable(); // Délai initial de 72h
            $table->foreignId('validated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('validated_at')->nullable();
            $table->foreignId('cancelled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('cancelled_at')->nullable();
            $table->text('cancellation_reason')->nullable();
            $table->timestamps();
        });

        // 3. Table des lignes de commande (par cours/support)
        Schema::create('material_order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('material_order_id')->constrained('material_orders')->cascadeOnDelete();
            $table->foreignId('course_material_id')->constrained('course_materials')->cascadeOnDelete();
            $table->decimal('unit_price', 8, 2)->default(10.00);
            $table->enum('status', ['pending', 'validated', 'cancelled', 'expired'])->default('pending');
            $table->timestamp('expires_at')->nullable(); // Si paiement partiel, 24h restantes
            $table->foreignId('validated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('validated_at')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('material_order_items');
        Schema::dropIfExists('material_orders');
        Schema::dropIfExists('course_materials');
    }
};
