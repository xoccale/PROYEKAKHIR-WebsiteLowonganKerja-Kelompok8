<?php

use Illuminate\Database\Migrations\Migration;
use App\Models\ApplicantProfile;
use App\Models\User;

return new class extends Migration
{
    public function up(): void
    {
        ApplicantProfile::query()
            ->with('user')
            ->where(fn ($query) => $query
                ->whereNull('phone')
                ->orWhere('phone', ''))
            ->whereHas('user', fn ($query) => $query->whereNotNull('phone'))
            ->chunkById(100, function ($profiles): void {
                foreach ($profiles as $profile) {
                    if ($profile->user instanceof User && filled($profile->user->phone)) {
                        $profile->update(['phone' => $profile->user->phone]);
                    }
                }
            });
    }

    public function down(): void
    {
        // Data backfill intentionally not reversed.
    }
};
