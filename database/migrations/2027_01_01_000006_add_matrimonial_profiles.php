<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('match_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('member_id')->constrained()->cascadeOnDelete(); // the family that manages it
            $table->string('relation', 20);
            $table->string('first_name', 100);
            $table->string('last_name', 100);
            $table->string('gender', 10);
            $table->date('dob');
            $table->string('birth_time', 5)->nullable();
            $table->string('birth_place', 100)->nullable();
            $table->unsignedSmallInteger('height')->nullable(); // cm
            $table->string('marital_status', 20);
            $table->string('gotra', 50);
            $table->string('manglik', 10)->nullable();
            $table->string('education', 200);
            $table->string('occupation', 200);
            $table->string('income', 100)->nullable();
            $table->string('city', 100);
            $table->text('about')->nullable();
            $table->text('family')->nullable();
            $table->text('expectations')->nullable();
            $table->string('photo')->nullable(); // on the private disk, served by MatchController::photo()
            $table->boolean('hide_photo')->default(true);
            $table->string('status', 10)->default('pending'); // pending, approved, declined, paused
            $table->string('note', 500)->nullable();
            $table->unsignedBigInteger('reviewed_by')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
            $table->index(['status', 'gender']);
        });

        Schema::create('match_interests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('from_id')->constrained('match_profiles')->cascadeOnDelete();
            $table->foreignId('to_id')->constrained('match_profiles')->cascadeOnDelete();
            $table->string('status', 10)->default('pending'); // pending, accepted, declined
            $table->timestamps();
            $table->unique(['from_id', 'to_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('match_interests');
        Schema::dropIfExists('match_profiles');
    }
};
