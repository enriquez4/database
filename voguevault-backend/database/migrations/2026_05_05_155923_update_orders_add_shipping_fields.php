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
        Schema::table('orders', function (Blueprint $table) {
            $table->text('shipping_address')->nullable()->after('courier_id');
            $table->enum('courier_type', ['JNT', 'LBC'])->default('JNT')->after('shipping_address');
            $table->decimal('shipping_fee', 8, 2)->default(0)->after('courier_type');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn(['shipping_address', 'courier_type', 'shipping_fee']);
        });
    }
};
