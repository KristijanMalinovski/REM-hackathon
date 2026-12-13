<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// The site's main audiences are buyers (REA) and investors (REM Invest); owners, renters and guests follow.
// See docs/DATABASE.md and the "REM site blueprint" doc.
return new class extends Migration {
    public function up(): void {
        // Sale and long-term listings need what buyers filter and compare on.
        Schema::table('properties', function (Blueprint $t) {
            $t->string('status')->default('available');        // available | reserved | sold | rented
            $t->string('municipality')->nullable();             // Centar, Karpoš, Aerodrom... (buyers search by this)
            $t->smallInteger('floor')->nullable();              // 0 = ground, -1 = basement
            $t->unsignedTinyInteger('floors_total')->nullable();
            $t->string('construction_status')->nullable();      // new | under_construction | resale
            $t->date('completion_date')->nullable();            // for under_construction
            $t->boolean('furnished')->nullable();
            $t->boolean('parking')->nullable();
            $t->boolean('elevator')->nullable();
            $t->string('heating')->nullable();                  // central | heat_pump | electric | gas | none
            $t->decimal('lat', 9, 6)->nullable();               // approximate pin only; exact address stays private
            $t->decimal('lng', 9, 6)->nullable();
            $t->json('features')->nullable();                   // (tr) everything else: {"en": ["Balcony", "Storage room"]}
            $t->index(['listing_type', 'status', 'price']);
        });
        Schema::table('property_images', fn (Blueprint $t) => $t->string('kind')->default('photo')); // photo | floor_plan | render | before | after

        // Which REM Group company delivers a service, and which audience door shows it.
        Schema::table('services', function (Blueprint $t) {
            $t->string('company')->default('rem');              // rem | rea | rac | china | invest
            $t->json('audiences')->nullable();                  // ["owner", "buyer", "guest"]
        });

        // Lead qualification and marketing attribution (MKT brief: qualified leads by service, cost per lead).
        Schema::table('inquiries', function (Blueprint $t) {
            $t->string('audience')->default('other');           // buyer | investor | owner | renter | guest | other
            $t->json('details')->nullable();                    // buyer: budget, financing, timeframe; investor: capital_range, horizon, country
            $t->dateTime('preferred_at')->nullable();           // requested viewing or call time
            $t->string('utm_source')->nullable(); $t->string('utm_medium')->nullable(); $t->string('utm_campaign')->nullable();
            $t->string('referrer', 500)->nullable();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete(); // investor account created from this lead
            $t->index(['audience', 'status']);
        });

        // Portal projects double as public case studies once REM marks them public with verified figures.
        Schema::table('projects', function (Blueprint $t) {
            $t->string('slug')->nullable()->unique();
            $t->json('summary')->nullable();                    // (tr)
            $t->boolean('is_public')->default(false);
            $t->string('data_status')->default('demo');         // demo | verified (SEI brief: label demo figures)
            $t->foreignId('property_id')->nullable()->constrained()->nullOnDelete(); // a finished flip that is listed for sale
            $t->date('completed_at')->nullable();
        });
        Schema::table('categories', fn (Blueprint $t) => $t->string('data_status')->default('demo'));

        // Project timeline: the portal's "recent activity" and the public case-study story.
        Schema::create('project_updates', function (Blueprint $t) {
            $t->id();
            $t->foreignId('project_id')->constrained()->cascadeOnDelete();
            $t->json('title'); $t->json('body')->nullable();
            $t->unsignedTinyInteger('progress')->nullable();    // progress reached with this update
            $t->string('image')->nullable();
            $t->timestamp('published_at')->nullable();
            $t->timestamps();
            $t->index(['project_id', 'published_at']);
        });

        // REM staff review each submitted plan (SEI brief, step 4).
        Schema::table('investment_plans', function (Blueprint $t) {
            $t->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamp('reviewed_at')->nullable();
            $t->text('staff_note')->nullable();                 // internal, never shown to the investor
        });

        // Blog for SEO and education (MKT brief).
        Schema::create('posts', function (Blueprint $t) {
            $t->id();
            $t->string('slug')->unique();
            $t->string('audience')->nullable();                 // buyer | investor | owner: which door it supports
            $t->json('title'); $t->json('excerpt')->nullable(); $t->json('body')->nullable();
            $t->string('cover')->nullable();
            $t->json('meta_title')->nullable(); $t->json('meta_description')->nullable();
            $t->foreignId('author_id')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamp('published_at')->nullable();
            $t->timestamps();
        });

        // Who changed what (SEI brief: audit trail for administrative changes).
        Schema::create('audit_logs', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->string('action');                               // created | updated | deleted
            $t->string('subject_type'); $t->string('subject_id'); // string: settings use a text key
            $t->json('changes')->nullable();                    // {"price": [250000, 240000]}
            $t->timestamp('created_at')->useCurrent();
            $t->index(['subject_type', 'subject_id']);
        });
    }

    public function down(): void {
        Schema::dropIfExists('audit_logs');
        Schema::dropIfExists('posts');
        Schema::dropIfExists('project_updates');
        Schema::table('investment_plans', function (Blueprint $t) { $t->dropConstrainedForeignId('reviewed_by'); $t->dropColumn(['reviewed_at', 'staff_note']); });
        Schema::table('categories', fn (Blueprint $t) => $t->dropColumn('data_status'));
        Schema::table('projects', function (Blueprint $t) { $t->dropConstrainedForeignId('property_id'); $t->dropUnique(['slug']); $t->dropColumn(['slug', 'summary', 'is_public', 'data_status', 'completed_at']); });
        Schema::table('inquiries', function (Blueprint $t) { $t->dropConstrainedForeignId('user_id'); $t->dropIndex(['audience', 'status']); $t->dropColumn(['audience', 'details', 'preferred_at', 'utm_source', 'utm_medium', 'utm_campaign', 'referrer']); });
        Schema::table('services', fn (Blueprint $t) => $t->dropColumn(['company', 'audiences']));
        Schema::table('property_images', fn (Blueprint $t) => $t->dropColumn('kind'));
        Schema::table('properties', function (Blueprint $t) { $t->dropIndex(['listing_type', 'status', 'price']); $t->dropColumn(['status', 'municipality', 'floor', 'floors_total', 'construction_status', 'completion_date', 'furnished', 'parking', 'elevator', 'heating', 'lat', 'lng', 'features']); });
    }
};
