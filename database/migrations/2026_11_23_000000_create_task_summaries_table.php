<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;
use MongoDB\Laravel\Schema\Blueprint;

return new class extends Migration
{
    public function up(): void
    {
        Schema::connection('mongodb')->create('task_summaries', function (Blueprint $table) {
            $table->index('workspace_id');
            $table->unique(
                ['task_id', 'detail'],
                'one_active_task_summary',
                options: ['partialFilterExpression' => ['active' => true]],
            );
        });
    }

    public function down(): void
    {
        Schema::connection('mongodb')->dropIfExists('task_summaries');
    }
};
