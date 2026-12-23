<?php

use App\Models\AppNotification;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        AppNotification::whereNotNull('url')->chunkById(100, function ($notifications) {
            foreach ($notifications as $notification) {
                $normalized = AppNotification::normalizePath($notification->url);
                if ($normalized !== $notification->url) {
                    $notification->update(['url' => $normalized]);
                }
            }
        });
    }

    public function down(): void
    {
        // Relative paths cannot be reliably restored to original hostnames.
    }
};
