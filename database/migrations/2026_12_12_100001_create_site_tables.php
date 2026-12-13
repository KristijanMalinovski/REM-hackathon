<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Public website (rem.mk). Columns typed json hold translations: {"en": "...", "mk": "...", "tr": "..."}.
// Money is whole units of the stated currency (no decimals anywhere on rem.mk today).
return new class extends Migration {
    public function up(): void {
        Schema::create('services', function (Blueprint $t) {
            $t->id();
            $t->string('slug')->unique();
            $t->string('interest');                    // contact-form key, e.g. ?interest=cleaning
            $t->json('title'); $t->json('summary')->nullable(); $t->json('body')->nullable();
            $t->json('bullets')->nullable();           // {"en": ["...", "..."], "mk": [...]}
            $t->string('image')->nullable();
            $t->string('status')->default('active');   // active | coming_soon | hidden
            $t->unsignedSmallInteger('sort_order')->default(0);
            $t->timestamps();
        });

        Schema::create('pricing_plans', function (Blueprint $t) {
            $t->id();
            $t->foreignId('service_id')->constrained()->cascadeOnDelete();
            $t->json('group')->nullable();              // e.g. "Monthly subscription", "Deep cleaning"
            $t->json('name');
            $t->unsignedInteger('price_eur')->nullable();
            $t->unsignedInteger('price_mkd')->nullable();
            $t->decimal('percent', 5, 2)->nullable();   // "2% by sale", "70% to owner"
            $t->string('billing_unit');                 // month | one_off | hour | m2 | room | sale | revenue_share | quote
            $t->json('note')->nullable();               // "min. 3 hours", "Municipality of Centar only"
            $t->json('bullets')->nullable();
            $t->json('exclusions')->nullable();
            $t->unsignedSmallInteger('sort_order')->default(0);
            $t->timestamps();
        });

        Schema::create('properties', function (Blueprint $t) {
            $t->id();
            $t->string('slug')->unique();               // rem-<airbnb id> keeps today's URLs alive
            $t->json('title'); $t->json('description')->nullable();
            $t->string('property_type');                // apartment | house | penthouse | plot | commercial
            $t->string('listing_type')->default('short_term'); // short_term | long_term | sale
            $t->string('region');                       // filter key: skopje-center | skopje | skopje-suburbs | kvarner-bay
            $t->char('country', 2)->default('MK');
            $t->string('address')->nullable();          // private: the site says "exact address on request"
            $t->unsignedTinyInteger('bedrooms')->nullable();
            $t->unsignedTinyInteger('bathrooms')->nullable();
            $t->unsignedSmallInteger('area_m2')->nullable();
            $t->unsignedTinyInteger('guests')->nullable();
            $t->unsignedInteger('price')->nullable();
            $t->char('currency', 3)->default('EUR');
            $t->string('price_period')->nullable();     // night | month | total
            $t->string('airbnb_id')->nullable()->unique();
            $t->string('external_url')->nullable();
            $t->boolean('is_featured')->default(false);
            $t->json('meta_title')->nullable(); $t->json('meta_description')->nullable();
            $t->unsignedSmallInteger('sort_order')->default(0);
            $t->timestamp('published_at')->nullable();  // null = draft
            $t->timestamps();
            $t->index(['published_at', 'region', 'property_type']);
        });

        Schema::create('property_images', function (Blueprint $t) {
            $t->id();
            $t->foreignId('property_id')->constrained()->cascadeOnDelete();
            $t->string('url');                          // storage path or external (Airbnb CDN today)
            $t->json('alt')->nullable();
            $t->unsignedSmallInteger('sort_order')->default(0);
        });

        Schema::create('team_members', function (Blueprint $t) {
            $t->id();
            $t->string('name'); $t->string('name_local')->nullable(); // Latin + Cyrillic
            $t->json('role'); $t->json('bio')->nullable();
            $t->string('photo')->nullable();
            $t->boolean('is_visible')->default(true);
            $t->unsignedSmallInteger('sort_order')->default(0);
            $t->timestamps();
        });

        Schema::create('faqs', function (Blueprint $t) {
            $t->id();
            $t->json('question'); $t->json('answer')->nullable(); // unanswered FAQs are not shown
            $t->unsignedSmallInteger('sort_order')->default(0);
            $t->timestamps();
        });

        Schema::create('pages', function (Blueprint $t) {
            $t->id();
            $t->string('slug')->unique();               // home, about, services, real-estate-agencies-macedonia, ...
            $t->json('title'); $t->json('body')->nullable();
            $t->json('meta_title')->nullable(); $t->json('meta_description')->nullable();
            $t->string('og_image')->nullable();
            $t->timestamps();
        });

        Schema::create('settings', function (Blueprint $t) {
            $t->string('key')->primary();               // phone, email, whatsapp, instagram, address, stat_locations
            $t->json('value');
            $t->timestamps();
        });

        Schema::create('inquiries', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('email')->nullable(); $t->string('phone')->nullable(); // at least one is required
            $t->string('interest')->default('other');
            $t->foreignId('property_id')->nullable()->constrained()->nullOnDelete();
            $t->text('message')->nullable();
            $t->string('locale', 5);
            $t->string('status')->default('new');       // new | contacted | closed | spam
            $t->foreignId('handled_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamp('consent_at');                // privacy-policy consent; personal data
            $t->timestamps();
            $t->index(['status', 'created_at']);
        });
    }

    public function down(): void {
        foreach (['inquiries', 'settings', 'pages', 'faqs', 'team_members', 'property_images', 'properties', 'pricing_plans', 'services'] as $n) Schema::dropIfExists($n);
    }
};
