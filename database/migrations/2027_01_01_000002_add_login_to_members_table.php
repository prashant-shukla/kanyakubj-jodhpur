<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('members', function (Blueprint $table) {
            $table->string('member_no', 20)->nullable()->unique()->after('id');
            // Empty means the member still uses the default password, their date of birth.
            $table->string('password')->nullable()->after('mobile');
        });

        foreach (DB::table('members')->orderBy('id')->get(['id', 'mobile']) as $member) {
            $values = ['member_no' => sprintf('KKBJ-%05d', $member->id)];

            // The mobile number is now the username, so "+91 98290-12345" becomes "9829012345" unless someone else has it.
            $mobile = substr(preg_replace('/\D/', '', $member->mobile), -10);
            if (preg_match('/^[6-9]\d{9}$/', $mobile) && ! DB::table('members')->where('mobile', $mobile)->exists()) {
                $values['mobile'] = $mobile;
            }

            DB::table('members')->where('id', $member->id)->update($values);
        }
    }

    public function down(): void
    {
        Schema::table('members', function (Blueprint $table) {
            $table->dropUnique(['member_no']);
            $table->dropColumn(['member_no', 'password']);
        });
    }
};
