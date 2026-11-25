<?php

namespace Tests;

use App\Models\Workspace;

abstract class FeatureTestCase extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Workspace::query()->firstOrCreate(['_id' => 'workspace-1'], ['name' => 'Test workspace']);
    }
}
