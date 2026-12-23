<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    // add at the top: use Illuminate\Support\Facades\DB;

public function up(): void
{
    Schema::create('task_employee', function (Blueprint $table) {
        $table->id();
        $table->foreignId('task_id')->constrained()->cascadeOnDelete();
        $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
        $table->timestamps();
        $table->unique(['task_id', 'user_id']);
    });

    // Copy the single employee of every existing task
    DB::table('tasks')->whereNotNull('employee_id')->orderBy('id')->each(function ($task) {
        DB::table('task_employee')->insertOrIgnore([
            'task_id' => $task->id, 'user_id' => $task->employee_id,
            'created_at' => now(), 'updated_at' => now(),
        ]);
    });
}

public function down(): void
{
    Schema::dropIfExists('task_employee');
}
};
