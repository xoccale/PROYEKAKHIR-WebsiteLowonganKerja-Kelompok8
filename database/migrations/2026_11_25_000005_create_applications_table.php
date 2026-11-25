<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('applications', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('job_listing_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('cv_path');
            $table->string('document_path')->nullable();
            $table->string('portfolio_url')->nullable();
            $table->string('cover_letter', 500)->nullable();
            $table->string('contact_email');
            $table->string('contact_phone', 30);
            $table->string('status')->default('pending')->index();
            $table->text('recruiter_note')->nullable();
            $table->timestamp('interview_at')->nullable();
            $table->timestamps();

            $table->unique(['job_listing_id', 'user_id']);
            $table->index('job_listing_id');
            $table->index('user_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('applications');
    }
};
