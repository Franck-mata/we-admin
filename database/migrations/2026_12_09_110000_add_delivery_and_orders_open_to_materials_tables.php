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
        Schema::table('course_materials', function (Blueprint $table) {
            $table->boolean('orders_open')->default(true)->after('is_active');
            $table->index(['auditoire_id', 'is_active', 'orders_open'], 'idx_course_materials_aud_open');
        });

        Schema::table('material_order_items', function (Blueprint $table) {
            $table->boolean('is_delivered')->default(false)->after('validated_at');
            $table->timestamp('delivered_at')->nullable()->after('is_delivered');
            $table->foreignId('delivered_by')->nullable()->after('delivered_at')->constrained('users')->nullOnDelete();
            $table->index(['course_material_id', 'status', 'is_delivered'], 'idx_order_items_mat_status_deliv');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('material_order_items', function (Blueprint $table) {
            $table->dropIndex('idx_order_items_mat_status_deliv');
            $table->dropForeign(['delivered_by']);
            $table->dropColumn(['is_delivered', 'delivered_at', 'delivered_by']);
        });

        Schema::table('course_materials', function (Blueprint $table) {
            $table->dropIndex('idx_course_materials_aud_open');
            $table->dropColumn('orders_open');
        });
    }
};
