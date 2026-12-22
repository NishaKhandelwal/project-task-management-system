<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tasks', function (Blueprint $table) {
            $table->foreignId('assignee_id')
                ->nullable()
                ->after('project_id')
                ->constrained('users')
                ->nullOnDelete();
        });

        // Assign existing tasks to their project owners.
        DB::table('tasks')
            ->whereNull('assignee_id')
            ->orderBy('id')
            ->get(['id', 'project_id'])
            ->each(function ($task) {
                $userId = DB::table('projects')
                    ->where('id', $task->project_id)
                    ->value('user_id');

                DB::table('tasks')
                    ->where('id', $task->id)
                    ->update(['assignee_id' => $userId]);
        });
    }

    public function down(): void
    {
        Schema::table('tasks', function (Blueprint $table) {
            $table->dropConstrainedForeignId('assignee_id');
        });
    }
};
