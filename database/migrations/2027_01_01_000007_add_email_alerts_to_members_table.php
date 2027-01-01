<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('members', function (Blueprint $table) {
            $table->string('email')->nullable(); // families may share one, so it is not unique
            $table->timestamp('email_verified_at')->nullable();
            $table->boolean('email_alerts')->default(true);
            $table->string('lang', 2)->default('hi'); // for emails
            $table->string('renewal_alert', 20)->nullable(); // the last reminder sent: "2027-05-01|7"
        });
    }

    public function down(): void
    {
        Schema::table('members', fn (Blueprint $table) => $table->dropColumn(['email', 'email_verified_at', 'email_alerts', 'lang', 'renewal_alert']));
    }
};
