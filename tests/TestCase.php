<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\File;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        if (! File::exists(storage_path('installed'))) {
            File::put(storage_path('installed'), json_encode([
                'installed_at' => now()->toIso8601String(),
                'testing' => true,
            ]));
        }
    }
}
