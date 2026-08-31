<?php

namespace App\Modules\DentistManagement\Domain\Services;

use App\Modules\DentistManagement\Domain\Repositories\DentistaRepositoryInterface;
use Illuminate\Validation\ValidationException;

class DentistaDomainService
{
    public function __construct(private DentistaRepositoryInterface $repository) {}

    public function ensureUnique(?string $cro, ?string $email, ?string $excludeId = null): void
    {
        if ($cro !== null && ($found = $this->repository->findByCro($cro)) !== null && $found->getId() !== $excludeId) {
            throw ValidationException::withMessages(['cro' => ['Este CRO já está cadastrado.']]);
        }
        if ($email !== null && ($found = $this->repository->findByEmail($email)) !== null && $found->getId() !== $excludeId) {
            throw ValidationException::withMessages(['email' => ['Este e-mail já está cadastrado.']]);
        }
    }
}
