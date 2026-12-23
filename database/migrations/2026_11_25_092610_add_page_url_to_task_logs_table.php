<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
   public function up(): void
    {
        // Skip if the column was added by hand on the live server
        if (Schema::hasColumn('task_logs', 'page_url')) {
            return;
        }

        Schema::table('task_logs', function (Blueprint $table) {
            $table->string('page_url', 500)->nullable()->after('note');
        });
    }

    public function down(): void
    {
        if (Schema::hasColumn('task_logs', 'page_url')) {
            Schema::table('task_logs', function (Blueprint $table) {
                $table->dropColumn('page_url');
            });
        }
    }
};
