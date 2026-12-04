<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Memo statis Setting::$requestMemo bertahan antar test dalam satu proses;
        // flush agar tidak bocor nilai settings dari test sebelumnya.
        \App\Models\Setting::flushMemo();
    }
}
