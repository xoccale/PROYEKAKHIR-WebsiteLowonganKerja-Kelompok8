<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('subscription_plans', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->unsignedBigInteger('price');
            $table->unsignedSmallInteger('duration_days');
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });

        $now = now();
        DB::table('subscription_plans')->insert([
            [
                'name' => 'Paket Bulanan',
                'slug' => 'bulanan',
                'price' => 150_000,
                'duration_days' => 30,
                'description' => 'Publikasikan lowongan tanpa batas kuota selama 30 hari penuh, lengkap dengan akses kelola pelamar dan statistik rekrutmen.',
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'name' => 'Paket Tahunan',
                'slug' => 'tahunan',
                'price' => 1_200_000,
                'duration_days' => 365,
                'description' => 'Hemat 33% (setara Rp 100.000/bulan) untuk publikasi lowongan tanpa batas kuota selama 1 tahun penuh.',
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('subscription_plans');
    }
};
