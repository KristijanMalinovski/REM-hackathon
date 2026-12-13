<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// My Investments: agreement data set by REM, draft -> submitted -> confirmed, per-project split and invitations.
return new class extends Migration
{
    /** Old seeded category name => the full name used in the design. Renamed only if still unchanged. */
    private const NAMES = [
        'Rental and resale' => ['en' => 'Property acquisition for rental and resale', 'mk' => 'Купување имоти за издавање и препродажба', 'tr' => 'Kiralama ve yeniden satış için mülk edinimi'],
        'Renovation' => ['en' => 'Property acquisition for renovation', 'mk' => 'Купување имоти за реновирање', 'tr' => 'Yenileme için mülk edinimi'],
        'Equities' => ['en' => 'Equities', 'mk' => 'Акции', 'tr' => 'Hisse senetleri'],
        'Businesses' => ['en' => 'Businesses', 'mk' => 'Бизниси', 'tr' => 'İşletmeler'],
        'Construction' => ['en' => 'Construction', 'mk' => 'Градежништво', 'tr' => 'İnşaat'],
        'Furnishing and rental' => ['en' => 'Apartment furnishing and rental', 'mk' => 'Опремување и издавање станови', 'tr' => 'Daire döşeme ve kiralama'],
    ];

    public function up(): void
    {
        Schema::table('investment_plans', function (Blueprint $t) {
            $t->string('status')->default('draft')->change();
            $t->date('agreement_signed_at')->nullable();
            $t->dateTime('submitted_at')->nullable();
            $t->dateTime('confirmed_at')->nullable();
            $t->text('review_note')->nullable();          // shown to the investor; staff_note stays internal
            $t->dateTime('review_note_at')->nullable();
        });
        DB::table('investment_plans')->whereIn('status', ['approved', 'funded'])
            ->update(['status' => 'confirmed', 'confirmed_at' => DB::raw('coalesce(reviewed_at, updated_at)')]);
        DB::table('investment_plans')->update(['submitted_at' => DB::raw('updated_at'), 'agreement_signed_at' => DB::raw('date(created_at)')]);

        // Rows under a category allocation. None = "REM will propose a project".
        Schema::create('allocation_projects', function (Blueprint $t) {
            $t->id();
            $t->foreignId('allocation_id')->constrained()->cascadeOnDelete();
            $t->foreignId('project_id')->constrained();
            $t->unsignedTinyInteger('percent'); // of the committed capital, like allocations.percent
            $t->unique(['allocation_id', 'project_id']);
        });

        Schema::create('invitations', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('email')->index();
            $t->string('token_hash', 64)->unique(); // the plain token only exists in the email
            $t->unsignedBigInteger('capital');
            $t->date('agreement_signed_at');
            $t->string('locale', 2)->default('mk');
            $t->dateTime('expires_at');
            $t->dateTime('accepted_at')->nullable();
            $t->foreignId('invited_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
        });

        Schema::table('users', fn (Blueprint $t) => $t->dateTime('privacy_accepted_at')->nullable());

        foreach (DB::table('categories')->get() as $category) {
            $new = self::NAMES[json_decode($category->name, true)['en'] ?? ''] ?? null;
            if ($new) {
                DB::table('categories')->where('id', $category->id)->update(['name' => json_encode($new)]);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('invitations');
        Schema::dropIfExists('allocation_projects');
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn('privacy_accepted_at'));
        Schema::table('investment_plans', fn (Blueprint $t) => $t->dropColumn(['agreement_signed_at', 'submitted_at', 'confirmed_at', 'review_note', 'review_note_at']));
    }
};
