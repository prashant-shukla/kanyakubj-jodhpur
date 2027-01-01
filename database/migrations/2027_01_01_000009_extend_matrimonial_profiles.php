<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const COLUMNS = [
        'education_level', 'work_type', 'diet', 'habits', 'rashi', 'nakshatra', 'native_place', 'father_occupation', 'mother_occupation', 'siblings', 'more_photos',
        'pref_age_min', 'pref_age_max', 'pref_height_min', 'pref_height_max', 'pref_education', 'pref_marital', 'pref_manglik', 'pref_diet', 'pref_city',
    ];

    public function up(): void
    {
        Schema::table('match_profiles', function (Blueprint $table) {
            $table->unsignedTinyInteger('education_level')->nullable(); // see MatchProfile::EDUCATION
            $table->string('work_type', 20)->nullable();
            $table->string('diet', 10)->nullable();
            $table->string('habits', 10)->nullable();
            $table->string('rashi', 20)->nullable();
            $table->string('nakshatra', 30)->nullable();
            $table->string('native_place', 100)->nullable();
            $table->string('father_occupation', 200)->nullable();
            $table->string('mother_occupation', 200)->nullable();
            $table->string('siblings', 200)->nullable();
            $table->json('more_photos')->nullable(); // private files, like photo

            // The partner they look for. Empty means "any".
            $table->unsignedTinyInteger('pref_age_min')->nullable();
            $table->unsignedTinyInteger('pref_age_max')->nullable();
            $table->unsignedSmallInteger('pref_height_min')->nullable();
            $table->unsignedSmallInteger('pref_height_max')->nullable();
            $table->unsignedTinyInteger('pref_education')->nullable();
            $table->string('pref_marital', 20)->nullable();
            $table->string('pref_manglik', 10)->nullable();
            $table->string('pref_diet', 10)->nullable();
            $table->string('pref_city', 100)->nullable();
        });

        Schema::table('match_interests', fn (Blueprint $table) => $table->string('message', 300)->nullable());

        // What a member did with a profile: saved it, set it aside, or only opened it
        Schema::create('match_marks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('member_id')->constrained()->cascadeOnDelete();
            $table->foreignId('profile_id')->constrained('match_profiles')->cascadeOnDelete();
            $table->string('mark', 10)->nullable(); // saved, skipped
            $table->timestamps();
            $table->unique(['member_id', 'profile_id']);
        });

        Schema::create('match_reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('member_id')->constrained()->cascadeOnDelete();
            $table->foreignId('profile_id')->constrained('match_profiles')->cascadeOnDelete();
            $table->string('reason', 20);
            $table->string('details', 500)->nullable();
            $table->timestamp('handled_at')->nullable();
            $table->timestamps();
            $table->unique(['member_id', 'profile_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('match_reports');
        Schema::dropIfExists('match_marks');
        Schema::table('match_interests', fn (Blueprint $table) => $table->dropColumn('message'));
        Schema::table('match_profiles', fn (Blueprint $table) => $table->dropColumn(self::COLUMNS));
    }
};
