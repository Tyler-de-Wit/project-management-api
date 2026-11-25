<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;
use MongoDB\Laravel\Schema\Blueprint;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::connection('mongodb')->create('comments', function (Blueprint $collection) {
            $collection->index('workspace_id');
            $collection->index(['commentable_type', 'commentable_id', 'created_at' => -1]);
            $collection->index(['user_id', 'created_at' => -1]);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::connection('mongodb')->dropIfExists('comments');
    }
};
