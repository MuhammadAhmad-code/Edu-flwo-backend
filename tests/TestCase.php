<?php

namespace Tests;

use App\Core\Support\TestDatabaseGuard;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUpTraits(): array
    {
        TestDatabaseGuard::enforce($this->app);

        return parent::setUpTraits();
    }
}
