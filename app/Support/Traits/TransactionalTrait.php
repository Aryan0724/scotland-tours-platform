<?php

declare(strict_types=1);

namespace App\Support\Traits;

use Closure;
use Illuminate\Support\Facades\DB;
use Throwable;

trait TransactionalTrait
{
    /**
     * Run a given callback inside a database transaction with automatic retry on deadlocks.
     *
     * @template TReturn
     *
     * @param  Closure(): TReturn  $callback
     * @return TReturn
     *
     * @throws Throwable
     */
    protected function runInTransaction(Closure $callback, int $attempts = 3): mixed
    {
        return DB::transaction($callback, $attempts);
    }
}
