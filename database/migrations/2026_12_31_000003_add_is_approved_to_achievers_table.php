<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('achievers', function (Blueprint $table) {
            $table->boolean('is_approved')->default(false);
        });

        // Achievers that were already public stay public; only new ones wait for approval.
        DB::table('achievers')->update(['is_approved' => true]);
    }

    public function down(): void
    {
        Schema::table('achievers', function (Blueprint $table) {
            $table->dropColumn('is_approved');
        });
    }
};
