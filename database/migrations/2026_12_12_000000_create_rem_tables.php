<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::table('users', function (Blueprint $t) {
            $t->boolean('is_admin')->default(false);
            $t->boolean('is_visible')->default(false);
        });
        Schema::create('categories', function (Blueprint $t) {
            $t->id(); $t->string('name'); $t->decimal('historical_return', 5, 1); $t->timestamps();
        });
        Schema::create('projects', function (Blueprint $t) {
            $t->id(); $t->foreignId('category_id')->constrained();
            $t->string('name'); $t->string('location'); $t->string('image_url')->nullable();
            $t->unsignedInteger('invested'); $t->unsignedInteger('target_value');
            $t->decimal('return_pct', 5, 1); $t->unsignedTinyInteger('progress')->default(0);
            $t->string('status')->default('active'); $t->timestamps();
        });
        Schema::create('investment_plans', function (Blueprint $t) {
            $t->id(); $t->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $t->unsignedBigInteger('capital'); $t->string('status')->default('submitted'); $t->timestamps();
        });
        Schema::create('allocations', function (Blueprint $t) {
            $t->id(); $t->foreignId('investment_plan_id')->constrained()->cascadeOnDelete();
            $t->foreignId('category_id')->constrained(); $t->unsignedTinyInteger('percent');
        });
    }
    public function down(): void {
        foreach (['allocations','investment_plans','projects','categories'] as $n) Schema::dropIfExists($n);
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn(['is_admin','is_visible']));
    }
};
