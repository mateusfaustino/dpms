<?php

namespace App\Modules\PatientManagement\Domain\ValueObjects;

readonly class PacienteListFilters
{
    public const STATUS_ALL = 'all';

    public const STATUS_ACTIVE = 'active';

    public const STATUS_INACTIVE = 'inactive';

    public const CLINICAL_CASE_ALL = 'all';

    public const CLINICAL_CASE_YES = 'yes';

    public const CLINICAL_CASE_NO = 'no';

    public const ADDRESS_ALL = 'all';

    public const ADDRESS_COMPLETE = 'complete';

    public const ADDRESS_INCOMPLETE = 'incomplete';

    public const SORT_NAME = 'name';

    public const SORT_BIRTH_DATE = 'birth_date';

    public const SORT_CREATED_AT = 'created_at';

    public const SORT_UPDATED_AT = 'updated_at';

    public const DIRECTION_ASC = 'asc';

    public const DIRECTION_DESC = 'desc';

    public function __construct(
        public string $status = self::STATUS_ACTIVE,
        public string $clinicalCase = self::CLINICAL_CASE_ALL,
        public string $addressCompleteness = self::ADDRESS_ALL,
        public ?string $search = null,
        public string $sort = self::SORT_NAME,
        public string $direction = self::DIRECTION_ASC,
    ) {}

    public function hasSearch(): bool
    {
        return $this->search !== null && $this->search !== '';
    }
}
