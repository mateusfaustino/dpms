<?php

namespace App\Modules\DentistManagement\Application\Contracts;

interface TransactionManagerInterface
{
    public function run(callable $operation): mixed;
}
