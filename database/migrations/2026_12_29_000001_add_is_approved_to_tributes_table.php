<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tributes', function (Blueprint $table) {
            $table->boolean('is_approved')->default(false);
        });

        // Tributes that were already public stay public; only new ones wait for approval.
        DB::table('tributes')->update(['is_approved' => true]);
    }

    public function down(): void
    {
        Schema::table('tributes', function (Blueprint $table) {
            $table->dropColumn('is_approved');
        });
    }
};
