<?php

namespace App\Modules\PatientManagement\Domain\Services;

use App\Modules\PatientManagement\Domain\Repositories\PacienteRepositoryInterface;
use Illuminate\Validation\ValidationException;

class PacienteDomainService
{
    public function __construct(
        private PacienteRepositoryInterface $pacienteRepository,
    ) {}

    /**
     * Validate CPF format (basic Brazilian CPF pattern).
     */
    public function validateCpf(string $cpf): bool
    {
        $cpf = preg_replace('/\D/', '', $cpf);

        return strlen($cpf) === 11 && preg_match('/^\d{11}$/', $cpf) === 1;
    }

    /**
     * Ensure CPF is unique across active pacientes.
     *
     * @throws ValidationException
     */
    public function ensureCpfIsUnique(string $cpf, ?string $excludeId = null): void
    {
        $existing = $this->pacienteRepository->findByCpf($cpf);

        if ($existing !== null && $existing->getId() !== $excludeId) {
            throw ValidationException::withMessages([
                'cpf' => ['Este CPF ja esta cadastrado para outro paciente.'],
            ]);
        }
    }

    /**
     * Ensure email is unique across active pacientes.
     *
     * @throws ValidationException
     */
    public function ensureEmailIsUnique(string $email, ?string $excludeId = null): void
    {
        $existing = $this->pacienteRepository->findByEmail($email);

        if ($existing !== null && $existing->getId() !== $excludeId) {
            throw ValidationException::withMessages([
                'email' => ['Este e-mail ja esta cadastrado para outro paciente.'],
            ]);
        }
    }
}
