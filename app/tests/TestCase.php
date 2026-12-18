<?php

namespace Tests;

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    public function createApplication(): Application
    {
        $app = parent::createApplication();
        $database = $app['config']->get('database');

        if (! $app->environment('testing') || $database['default'] !== 'sqlite'
            || $database['connections']['sqlite']['database'] !== ':memory:'
            || filled($database['connections']['sqlite']['url'] ?? null)) {
            throw new RuntimeException('Laravel feature tests require the in-memory SQLite testing configuration.');
        }

        return $app;
    }
}
