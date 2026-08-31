<?php

namespace App\Modules\DentistManagement\Infrastructure\Persistence;

use App\Modules\DentistManagement\Application\Contracts\TransactionManagerInterface;
use Illuminate\Support\Facades\DB;

class LaravelTransactionManager implements TransactionManagerInterface
{
    public function run(callable $operation): mixed
    {
        return DB::transaction($operation);
    }
}
