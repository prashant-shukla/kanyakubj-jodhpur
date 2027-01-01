<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('members', function (Blueprint $table) {
            // Both are off until the member turns them on.
            $table->boolean('show_contact')->default(false);
            $table->boolean('blood_donor')->default(false);
        });

        Schema::create('member_updates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('member_id')->constrained()->cascadeOnDelete();
            $table->json('new_values');   // only the fields the member changed
            $table->json('old_values');  // the same fields as they were when asked
            $table->string('status', 20)->default('pending')->index();
            $table->string('note', 500)->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
        });

        Schema::table('event_registrations', function (Blueprint $table) {
            $table->foreignId('member_id')->nullable()->after('event_id')->constrained()->nullOnDelete();
            $table->unique(['member_id', 'event_id']);
        });
    }

    public function down(): void
    {
        Schema::table('event_registrations', function (Blueprint $table) {
            $table->dropForeign(['member_id']);
            $table->dropUnique(['member_id', 'event_id']);
            $table->dropColumn('member_id');
        });
        Schema::dropIfExists('member_updates');
        Schema::table('members', fn (Blueprint $table) => $table->dropColumn(['show_contact', 'blood_donor']));
    }
};
