<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;
use MongoDB\Laravel\Schema\Blueprint;

return new class extends Migration
{
    public function up(): void
    {
        Schema::connection('mongodb')->create('task_attachment_syncs', function (Blueprint $table) {
            $table->unique(
                ['workspace_id', 'task_id'],
                'one_active_task_attachment_sync',
                options: ['partialFilterExpression' => ['active' => true]],
            );
        });
    }

    public function down(): void
    {
        Schema::connection('mongodb')->dropIfExists('task_attachment_syncs');
    }
};
