<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('coupons', function (Blueprint $table) {
            $table->id();
            $table->string('code', 40)->unique();
            $table->string('type', 20)->default('percent'); // percent | fixed
            $table->decimal('value', 10, 2);
            $table->decimal('min_order', 10, 2)->default(0);
            $table->decimal('max_discount', 10, 2)->nullable();
            $table->date('expires_at')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('expenses', function (Blueprint $table) {
            $table->id();
            $table->string('title', 120);
            $table->string('category', 60)->default('Groceries');
            $table->decimal('amount', 10, 2);
            $table->date('expense_date');
            $table->string('notes', 500)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('staff_attendances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->date('work_date');
            $table->string('shift', 30)->default('Morning'); // Morning | Evening | Full Day
            $table->string('status', 20)->default('present'); // present | half_day | absent
            $table->time('check_in')->nullable();
            $table->time('check_out')->nullable();
            $table->string('notes', 255)->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'work_date']);
        });

        Schema::table('menu_items', function (Blueprint $table) {
            $table->json('variants')->nullable()->after('spice_level'); // e.g. [{name:'Half',price:180},{name:'Full',price:300}]
            $table->boolean('jain_available')->default(true)->after('variants');
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->string('order_type', 20)->default('dine_in')->after('dining_table_id'); // dine_in | takeaway
            $table->string('coupon_code', 40)->nullable()->after('tax');
            $table->decimal('discount_amount', 10, 2)->default(0)->after('coupon_code');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn(['order_type', 'coupon_code', 'discount_amount']);
        });
        Schema::table('menu_items', function (Blueprint $table) {
            $table->dropColumn(['variants', 'jain_available']);
        });
        Schema::dropIfExists('staff_attendances');
        Schema::dropIfExists('expenses');
        Schema::dropIfExists('coupons');
    }
};
