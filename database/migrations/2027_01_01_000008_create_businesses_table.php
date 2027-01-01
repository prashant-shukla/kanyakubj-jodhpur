<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('businesses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('member_id')->constrained()->cascadeOnDelete();
            $table->string('name', 150);
            $table->string('category', 30);
            $table->text('about');
            $table->string('city', 100);
            $table->string('address')->nullable();
            $table->string('hours', 150)->nullable();
            $table->string('phone', 20); // public, unlike the member's own number
            $table->string('whatsapp', 10)->nullable();
            $table->string('email')->nullable();
            $table->string('website')->nullable();
            $table->string('photo')->nullable(); // on the private disk, so that it is not online before approval
            $table->string('status', 10)->default('pending'); // pending, approved, declined, paused
            $table->string('note', 500)->nullable();
            $table->unsignedBigInteger('reviewed_by')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
            $table->index(['status', 'category']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('businesses');
    }
};
