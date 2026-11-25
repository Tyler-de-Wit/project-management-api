<?php

namespace Tests;

use App\Support\WorkspaceContext;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        app(WorkspaceContext::class)->set('workspace-1');
        $this->withHeader('X-Workspace', 'workspace-1');
    }
}
