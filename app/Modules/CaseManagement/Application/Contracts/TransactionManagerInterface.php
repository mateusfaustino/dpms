<?php

namespace App\Modules\CaseManagement\Application\Contracts;

interface TransactionManagerInterface
{
    public function run(callable $callback): mixed;
}
