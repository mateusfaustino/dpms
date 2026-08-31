<?php

namespace App\Modules\CaseManagement\Domain\ValueObjects;

readonly class CasoListFilters
{
    public const STATUS_ALL = 'all';

    public const STATUS_ACTIVE = 'active';

    public const STATUS_INACTIVE = 'inactive';

    public const DUE_ALL = 'all';

    public const DUE_OVERDUE = 'overdue';

    public const DUE_UPCOMING = 'upcoming';

    public const DUE_NO_DATE = 'no_date';

    public function __construct(
        public string $status = self::STATUS_ACTIVE,
        public string $due = self::DUE_ALL,
        public ?string $payment = null,
        public ?string $search = null,
    ) {}

    public function hasSearch(): bool
    {
        return $this->search !== null && $this->search !== '';
    }
}
