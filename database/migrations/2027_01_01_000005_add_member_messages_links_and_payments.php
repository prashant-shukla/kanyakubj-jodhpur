<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('member_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('from_id')->constrained('members')->cascadeOnDelete();
            $table->foreignId('to_id')->constrained('members')->cascadeOnDelete();
            $table->text('body');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
            $table->index(['to_id', 'read_at']);
        });

        // What one member set towards another: follow, block, or a request to see the mobile number.
        Schema::create('member_links', function (Blueprint $table) {
            $table->id();
            $table->foreignId('member_id')->constrained()->cascadeOnDelete();
            $table->foreignId('other_id')->constrained('members')->cascadeOnDelete();
            $table->string('type', 10);
            $table->string('status', 10)->nullable(); // only for number requests: pending, accepted, declined
            $table->timestamps();
            $table->unique(['member_id', 'other_id', 'type']);
            $table->index(['other_id', 'type', 'status']);
        });

        Schema::create('member_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('member_id')->nullable()->constrained()->nullOnDelete(); // the record stays when a member is deleted
            $table->string('payer'); // name and ID at the time of payment
            $table->string('order_id', 45)->unique();
            $table->string('plan', 10);
            $table->decimal('amount', 10, 2);
            $table->string('method', 10)->default('cashfree');
            $table->string('status', 10)->default('pending');
            $table->string('reference')->nullable();
            $table->text('session_id')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();
        });

        // Worked out from the paid rows above by Member::refreshMembership().
        Schema::table('members', function (Blueprint $table) {
            $table->string('membership_plan', 10)->nullable();
            $table->date('membership_until')->nullable(); // last valid day; empty for lifetime
        });
    }

    public function down(): void
    {
        Schema::table('members', fn (Blueprint $table) => $table->dropColumn(['membership_plan', 'membership_until']));
        Schema::dropIfExists('member_payments');
        Schema::dropIfExists('member_links');
        Schema::dropIfExists('member_messages');
    }
};
