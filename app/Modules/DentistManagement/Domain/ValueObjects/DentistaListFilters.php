<?php

namespace App\Modules\DentistManagement\Domain\ValueObjects;

readonly class DentistaListFilters
{
    public const STATUS_ALL = 'all';

    public const STATUS_ACTIVE = 'active';

    public const STATUS_INACTIVE = 'inactive';

    public const CLINIC_ALL = 'all';

    public const CLINIC_YES = 'yes';

    public const CLINIC_NO = 'no';

    public function __construct(
        public string $status = self::STATUS_ACTIVE,
        public string $clinic = self::CLINIC_ALL,
        public ?string $search = null,
    ) {}

    public function hasSearch(): bool
    {
        return $this->search !== null && $this->search !== '';
    }
}
