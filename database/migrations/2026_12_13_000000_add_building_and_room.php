<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// The 3D building on the home page: which complex a managed unit sits in, and which room each photo shows (Airbnb photo tour).
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('properties', function (Blueprint $t) {
            $t->string('building')->nullable()->index();          // diamond = Limak Diamond of Skopje
            $t->smallInteger('listing_area_m2')->nullable();     // m² as the unit's own Airbnb text states it, shown beside area_m2 when they differ
        });
        Schema::table('property_images', fn (Blueprint $t) => $t->string('room')->nullable());       // Living room, Bedroom 1... as Airbnb names it
    }

    public function down(): void
    {
        Schema::table('properties', function (Blueprint $t) { $t->dropIndex(['building']); $t->dropColumn(['building', 'listing_area_m2']); });
        Schema::table('property_images', fn (Blueprint $t) => $t->dropColumn('room'));
    }
};
