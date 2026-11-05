<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/*
| Unit tests (pricing engine, booking rules) are plain PHP and need no Laravel app.
| Feature tests boot the app on an in-memory SQLite database.
*/
pest()->extend(TestCase::class)->use(RefreshDatabase::class)->in('Feature');
