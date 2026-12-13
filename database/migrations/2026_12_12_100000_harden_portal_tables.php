<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\{DB, Schema};

// Portal fixes: translatable category names (mk/en/tr) and one allocation row per category per plan.
return new class extends Migration {
    public function up(): void {
        foreach (DB::table('categories')->get() as $c) {
            if (! json_validate($c->name)) DB::table('categories')->where('id', $c->id)->update(['name' => json_encode(['en' => $c->name])]);
        }
        Schema::table('categories', fn (Blueprint $t) => $t->json('name')->change());
        Schema::table('allocations', fn (Blueprint $t) => $t->unique(['investment_plan_id', 'category_id']));
    }
    public function down(): void {
        Schema::table('allocations', fn (Blueprint $t) => $t->dropUnique(['investment_plan_id', 'category_id']));
        Schema::table('categories', fn (Blueprint $t) => $t->string('name')->change());
        foreach (DB::table('categories')->get() as $c) {
            DB::table('categories')->where('id', $c->id)->update(['name' => json_decode($c->name, true)['en'] ?? $c->name]);
        }
    }
};
