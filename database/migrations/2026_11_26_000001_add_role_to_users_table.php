<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->string('role')->default('seeker')->after('phone')->index();
        });

        // Sinkronkan role untuk akun lama yang sudah terhubung dengan perusahaan atau admin demo.
        if (Schema::hasTable('companies')) {
            $recruiterIds = DB::table('companies')->pluck('user_id');
            if ($recruiterIds->isNotEmpty()) {
                DB::table('users')
                    ->whereIn('id', $recruiterIds)
                    ->update(['role' => 'recruiter']);
            }
        }

        DB::table('users')
            ->where('email', 'admin@ployeehub.test')
            ->update(['role' => 'admin']);
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropIndex(['role']);
            $table->dropColumn('role');
        });
    }
};
