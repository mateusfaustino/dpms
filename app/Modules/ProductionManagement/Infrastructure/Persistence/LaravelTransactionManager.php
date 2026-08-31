<?php

namespace App\Modules\ProductionManagement\Infrastructure\Persistence;

use App\Modules\ProductionManagement\Application\Contracts\TransactionManagerInterface;
use Illuminate\Database\Connection;
use Illuminate\Support\Facades\DB;

class LaravelTransactionManager implements TransactionManagerInterface
{
    /**
     * @template TResult
     *
     * @param  callable(): TResult  $callback
     * @return TResult
     */
    public function run(callable $callback): mixed
    {
        return DB::transaction(
            static fn (Connection $connection): mixed => $callback(),
        );
    }
}
