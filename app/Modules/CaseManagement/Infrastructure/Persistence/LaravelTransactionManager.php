<?php

namespace App\Modules\CaseManagement\Infrastructure\Persistence;

use App\Modules\CaseManagement\Application\Contracts\TransactionManagerInterface;
use Illuminate\Support\Facades\DB;

class LaravelTransactionManager implements TransactionManagerInterface
{
    public function run(callable $callback): mixed
    {
        return DB::transaction($callback);
    }
}
