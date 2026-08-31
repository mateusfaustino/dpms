import { Head, Link, router } from '@inertiajs/react';
import {
    ArrowUpDown,
    CalendarDays,
    CheckCircle2,
    ChevronLeft,
    ChevronRight,
    ChevronsLeft,
    ChevronsRight,
    Download,
    Eye,
    Pencil,
    Plus,
    Search,
    SlidersHorizontal,
    ToggleLeft,
    ToggleRight,
    MoreVertical,
    X,
} from 'lucide-react';
import type { FormEvent, KeyboardEvent, ReactNode } from 'react';
import { useEffect, useMemo, useRef, useState } from 'react';
import { toast } from 'sonner';
import Heading from '@/components/heading';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuLabel,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { Input } from '@/components/ui/input';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import {
    Sheet,
    SheetContent,
    SheetDescription,
    SheetFooter,
    SheetHeader,
    SheetTitle,
} from '@/components/ui/sheet';
import { Skeleton } from '@/components/ui/skeleton';
import { Spinner } from '@/components/ui/spinner';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import {
    Tooltip,
    TooltipContent,
    TooltipProvider,
    TooltipTrigger,
} from '@/components/ui/tooltip';

type Paciente = {
    id: string;
    nome: string;
    primeiro_caso: string | null;
    cpf: string | null;
    email: string | null;
    data_nascimento: string | null;
    numero_endereco: string | null;
    rua_endereco: string | null;
    bairro_endereco: string | null;
    cidade_endereco: string | null;
    endereco_resumo: string | null;
    endereco_completo: string | null;
    active: boolean;
    created_at: string | null;
    updated_at: string | null;
};

type PaginationData = {
    data: Paciente[];
    total: number;
    per_page: number;
    current_page: number;
};

type PatientStatusFilter = 'all' | 'active' | 'inactive';

type ClinicalCaseFilter = 'all' | 'yes' | 'no';
type AddressCompletenessFilter = 'all' | 'complete' | 'incomplete';
type PatientSort = 'name' | 'birth_date' | 'created_at' | 'updated_at';
type SortDirection = 'asc' | 'desc';

type PatientFilters = {
    status: PatientStatusFilter;
    has_clinical_case: ClinicalCaseFilter;
    address_completeness: AddressCompletenessFilter;
    search: string | null;
    sort: PatientSort;
    direction: SortDirection;
};

type PatientFilterForm = {
    status: PatientStatusFilter;
    has_clinical_case: ClinicalCaseFilter;
    address_completeness: AddressCompletenessFilter;
    search: string;
    sort: PatientSort;
    direction: SortDirection;
};

type Props = {
    pacientes: PaginationData;
    filters: PatientFilters;
};

const emptyValue = '-';
const perPageStorageKey = 'admin.patients.per_page';
const perPageOptions = [10, 15, 25, 50, 100] as const;
const defaultFilters: PatientFilterForm = {
    status: 'active',
    has_clinical_case: 'all',
    address_completeness: 'all',
    search: '',
    sort: 'name',
    direction: 'asc',
};

export default function PatientList({ pacientes, filters }: Props) {
    const normalizedFilters = useMemo(
        () => normalizeFilters(filters),
        [filters],
    );
    const [filterDraft, setFilterDraft] = useState<PatientFilterForm>(() =>
        filtersToForm(normalizedFilters),
    );
    const [searchDraft, setSearchDraft] = useState(
        normalizedFilters.search ?? '',
    );
    const [filtersOpen, setFiltersOpen] = useState(false);
    const [isNavigating, setIsNavigating] = useState(false);
    const [patientToDeactivate, setPatientToDeactivate] =
        useState<Paciente | null>(null);
    const [deactivatingId, setDeactivatingId] = useState<string | null>(null);
    const [selectedIds, setSelectedIds] = useState<string[]>([]);
    const [previewPatient, setPreviewPatient] = useState<Paciente | null>(null);
    const [bulkAction, setBulkAction] = useState<
        'activate' | 'deactivate' | null
    >(null);
    const [bulkProcessing, setBulkProcessing] = useState(false);

    const lastPage = Math.max(
        1,
        Math.ceil(pacientes.total / pacientes.per_page),
    );
    const activeFilterCount = countActiveFilters(normalizedFilters);
    const hasActiveFilters = activeFilterCount > 0;
    const firstItem =
        pacientes.total === 0
            ? 0
            : (pacientes.current_page - 1) * pacientes.per_page + 1;
    const lastItem =
        pacientes.total === 0 ? 0 : firstItem + pacientes.data.length - 1;
    const pageNumbers = useMemo(
        () => getVisiblePages(pacientes.current_page, lastPage),
        [pacientes.current_page, lastPage],
    );
    const normalizedSearch = normalizedFilters.search ?? '';
    const searchTerm = searchDraft.trim();
    const canSearch = searchTerm === '' || searchTerm.length >= 2;
    const visibleIds = useMemo(
        () => pacientes.data.map((paciente) => paciente.id),
        [pacientes.data],
    );
    const selectedVisibleCount = visibleIds.filter((id) =>
        selectedIds.includes(id),
    ).length;
    const allVisibleSelected =
        visibleIds.length > 0 && selectedVisibleCount === visibleIds.length;
    const someVisibleSelected =
        selectedVisibleCount > 0 && selectedVisibleCount < visibleIds.length;

    useEffect(() => {
        const storedPerPage = readStoredPerPage();

        if (storedPerPage !== null && storedPerPage !== pacientes.per_page) {
            visitList({
                ...filtersToQuery(filtersToForm(normalizedFilters)),
                per_page: storedPerPage,
            });
        }
        // Preference should only be applied on the first client render.
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, []);

    useEffect(() => {
        if (searchTerm === normalizedSearch) {
            return;
        }

        if (!canSearch) {
            return;
        }

        const timeoutId = window.setTimeout(() => {
            visitList(
                withPerPage(
                    filtersToQuery({
                        ...filtersToForm(normalizedFilters),
                        search: searchTerm,
                    }),
                    pacientes.per_page,
                ),
            );
        }, 450);

        return () => window.clearTimeout(timeoutId);
    }, [
        canSearch,
        normalizedFilters,
        normalizedSearch,
        pacientes.per_page,
        searchTerm,
    ]);

    function visitList(params: Record<string, string | number> = {}) {
        router.get('/admin/patients', params, {
            preserveState: true,
            preserveScroll: true,
            onStart: () => {
                setSelectedIds([]);
                setIsNavigating(true);
            },
            onFinish: () => setIsNavigating(false),
        });
    }

    function handleFiltersOpenChange(open: boolean) {
        if (open) {
            setFilterDraft(filtersToForm(normalizedFilters));
        }

        setFiltersOpen(open);
    }

    function applyFilters(e?: FormEvent) {
        e?.preventDefault();
        visitList(
            listQuery({
                ...filterDraft,
                search: canSearch ? searchTerm : normalizedSearch,
            }),
        );
        setFiltersOpen(false);
    }

    function clearFilters() {
        setFilterDraft(defaultFilters);
        setSearchDraft('');
        visitList(listQuery(defaultFilters));
        setFiltersOpen(false);
    }

    function clearSearch() {
        setSearchDraft('');
        visitList(
            listQuery({
                ...filtersToForm(normalizedFilters),
                search: '',
            }),
        );
    }

    function handlePageChange(page: number) {
        visitList({
            page,
            ...listQuery(filtersToForm(normalizedFilters)),
        });
    }

    function handlePerPageChange(value: string) {
        const perPage = Number(value);

        if (
            !perPageOptions.includes(perPage as (typeof perPageOptions)[number])
        ) {
            return;
        }

        window.localStorage.setItem(perPageStorageKey, String(perPage));
        visitList({
            ...filtersToQuery(filtersToForm(normalizedFilters)),
            per_page: perPage,
        });
    }

    function listQuery(filters: PatientFilterForm) {
        return withPerPage(filtersToQuery(filters), pacientes.per_page);
    }

    function handleSort(sort: PatientSort) {
        const current = filtersToForm(normalizedFilters);
        const direction =
            current.sort === sort && current.direction === 'asc'
                ? 'desc'
                : 'asc';

        visitList(listQuery({ ...current, sort, direction }));
    }

    function toggleVisibleSelection(checked: boolean) {
        setSelectedIds((current) => {
            if (!checked) {
                return current.filter((id) => !visibleIds.includes(id));
            }

            return Array.from(new Set([...current, ...visibleIds]));
        });
    }

    function togglePatientSelection(id: string, checked: boolean) {
        setSelectedIds((current) => {
            if (!checked) {
                return current.filter((selectedId) => selectedId !== id);
            }

            return Array.from(new Set([...current, id]));
        });
    }

    function handleExport(format: 'csv' | 'xlsx', ids: string[] | null = null) {
        window.location.assign(
            exportUrl(format, filtersToForm(normalizedFilters), ids),
        );
    }

    function handleBulkStatus() {
        if (bulkAction === null || selectedIds.length === 0) {
            return;
        }

        router.post(
            '/admin/patients/bulk-status',
            {
                action: bulkAction,
                ids: selectedIds,
            },
            {
                preserveScroll: true,
                onStart: () => setBulkProcessing(true),
                onSuccess: () => {
                    toast.success(
                        bulkAction === 'activate'
                            ? 'Pacientes ativados com sucesso.'
                            : 'Pacientes desativados com sucesso.',
                    );
                    setSelectedIds([]);
                    setBulkAction(null);
                },
                onError: () =>
                    toast.error('Não foi possível concluir a ação em massa.'),
                onFinish: () => setBulkProcessing(false),
            },
        );
    }

    function activatePatient(paciente: Paciente) {
        router.post(
            '/admin/patients/bulk-status',
            {
                action: 'activate',
                ids: [paciente.id],
            },
            {
                preserveScroll: true,
                onSuccess: () => toast.success('Paciente ativado com sucesso.'),
                onError: () =>
                    toast.error('Não foi possível ativar o paciente.'),
            },
        );
    }

    function handleDeactivate() {
        if (patientToDeactivate === null) {
            return;
        }

        router.post(
            `/admin/patients/${patientToDeactivate.id}/deactivate`,
            {},
            {
                preserveScroll: true,
                onStart: () => setDeactivatingId(patientToDeactivate.id),
                onSuccess: () => {
                    toast.success('Paciente desativado com sucesso.');
                    setPatientToDeactivate(null);
                },
                onError: () =>
                    toast.error('Não foi possível desativar o paciente.'),
                onFinish: () => setDeactivatingId(null),
            },
        );
    }

    return (
        <>
            <Head title="Pacientes" />

            <TooltipProvider>
                <div className="mx-auto flex w-full max-w-7xl flex-1 flex-col gap-4 p-4 sm:p-5 lg:p-6">
                    <div className="flex flex-col gap-2">
                        <Heading
                            title="Pacientes"
                            description="Gerencie os pacientes cadastrados no sistema"
                        />
                    </div>

                    <div className="grid gap-3 lg:grid-cols-[minmax(0,1fr)_auto] lg:items-start">
                        <PatientSearchField
                            value={searchDraft}
                            canSearch={canSearch}
                            processing={isNavigating}
                            onChange={setSearchDraft}
                            onClear={clearSearch}
                        />
                        <div className="flex flex-wrap items-center gap-2 lg:flex-nowrap lg:justify-end">
                            <PatientFiltersToolbar
                                filters={filterDraft}
                                activeFilterCount={activeFilterCount}
                                hasActiveFilters={hasActiveFilters}
                                open={filtersOpen}
                                processing={isNavigating}
                                onOpenChange={handleFiltersOpenChange}
                                onFilterChange={setFilterDraft}
                                onApply={applyFilters}
                                onClear={clearFilters}
                            />
                            <ExportMenu
                                disabled={isNavigating}
                                onExport={handleExport}
                            />
                            <Button asChild>
                                <Link href="/admin/patients/create">
                                    <Plus className="mr-2 h-4 w-4" />
                                    Novo paciente
                                </Link>
                            </Button>
                        </div>
                    </div>

                    <ListSummary
                        filters={normalizedFilters}
                        hasActiveFilters={hasActiveFilters}
                        total={pacientes.total}
                        firstItem={firstItem}
                        lastItem={lastItem}
                        perPage={pacientes.per_page}
                        processing={isNavigating}
                        onPerPageChange={handlePerPageChange}
                    />

                    <BulkActionsBar
                        selectedCount={selectedIds.length}
                        processing={bulkProcessing}
                        onAskActivate={() => setBulkAction('activate')}
                        onAskDeactivate={() => setBulkAction('deactivate')}
                        onClear={() => setSelectedIds([])}
                        onExport={(format) => handleExport(format, selectedIds)}
                    />

                    <PatientTable
                        pacientes={pacientes.data}
                        hasActiveFilters={hasActiveFilters}
                        deactivatingId={deactivatingId}
                        loading={isNavigating}
                        perPage={pacientes.per_page}
                        selectedIds={selectedIds}
                        sort={normalizedFilters.sort}
                        direction={normalizedFilters.direction}
                        allVisibleSelected={allVisibleSelected}
                        someVisibleSelected={someVisibleSelected}
                        onToggleAllVisible={toggleVisibleSelection}
                        onToggleSelected={togglePatientSelection}
                        onOpenPreview={setPreviewPatient}
                        onAskDeactivate={setPatientToDeactivate}
                        onSort={handleSort}
                    />

                    <PatientMobileList
                        pacientes={pacientes.data}
                        hasActiveFilters={hasActiveFilters}
                        deactivatingId={deactivatingId}
                        loading={isNavigating}
                        selectedIds={selectedIds}
                        onToggleSelected={togglePatientSelection}
                        onOpenPreview={setPreviewPatient}
                        onAskDeactivate={setPatientToDeactivate}
                    />

                    <PaginationControls
                        currentPage={pacientes.current_page}
                        lastPage={lastPage}
                        pageNumbers={pageNumbers}
                        disabled={isNavigating}
                        onPageChange={handlePageChange}
                    />
                </div>

                <DeactivatePatientDialog
                    paciente={patientToDeactivate}
                    processing={deactivatingId !== null}
                    onOpenChange={(open) => {
                        if (!open) {
                            setPatientToDeactivate(null);
                        }
                    }}
                    onConfirm={handleDeactivate}
                />
                <BulkStatusDialog
                    action={bulkAction}
                    selectedCount={selectedIds.length}
                    processing={bulkProcessing}
                    onOpenChange={(open) => {
                        if (!open) {
                            setBulkAction(null);
                        }
                    }}
                    onConfirm={handleBulkStatus}
                />
                <PatientPreviewSheet
                    paciente={previewPatient}
                    processing={previewPatient?.id === deactivatingId}
                    onOpenChange={(open) => {
                        if (!open) {
                            setPreviewPatient(null);
                        }
                    }}
                    onAskDeactivate={setPatientToDeactivate}
                    onActivate={activatePatient}
                />
            </TooltipProvider>
        </>
    );
}

function PatientSearchField({
    value,
    canSearch,
    processing,
    onChange,
    onClear,
}: {
    value: string;
    canSearch: boolean;
    processing: boolean;
    onChange: (value: string) => void;
    onClear: () => void;
}) {
    const trimmedValue = value.trim();
    const showMinimumMessage = trimmedValue !== '' && !canSearch;

    return (
        <div className="grid w-full max-w-3xl min-w-0 gap-1.5">
            <div className="relative">
                <Search className="absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-muted-foreground" />
                <Input
                    id="patient-search"
                    value={value}
                    onChange={(event) => onChange(event.target.value)}
                    className="h-11 pr-10 pl-9 text-base"
                    placeholder="Buscar pacientes por nome, CPF, e-mail, rua, bairro ou cidade."
                    aria-describedby={
                        showMinimumMessage ? 'patient-search-help' : undefined
                    }
                    aria-invalid={showMinimumMessage}
                />
                {value !== '' && (
                    <Button
                        type="button"
                        variant="ghost"
                        size="icon"
                        className="absolute top-1/2 right-1 h-8 w-8 -translate-y-1/2"
                        disabled={processing}
                        aria-label="Limpar busca"
                        onClick={onClear}
                    >
                        <X className="h-4 w-4" />
                    </Button>
                )}
            </div>
            {showMinimumMessage && (
                <p
                    id="patient-search-help"
                    className="text-xs text-destructive"
                >
                    Digite pelo menos 2 caracteres para buscar.
                </p>
            )}
        </div>
    );
}

function ExportMenu({
    disabled,
    onExport,
}: {
    disabled: boolean;
    onExport: (format: 'csv' | 'xlsx') => void;
}) {
    return (
        <DropdownMenu>
            <DropdownMenuTrigger asChild>
                <Button type="button" variant="outline" disabled={disabled}>
                    <Download className="h-4 w-4" />
                    Exportar
                </Button>
            </DropdownMenuTrigger>
            <DropdownMenuContent align="end">
                <DropdownMenuLabel>Filtros atuais</DropdownMenuLabel>
                <DropdownMenuItem onClick={() => onExport('csv')}>
                    CSV
                </DropdownMenuItem>
                <DropdownMenuItem onClick={() => onExport('xlsx')}>
                    XLSX
                </DropdownMenuItem>
            </DropdownMenuContent>
        </DropdownMenu>
    );
}

function PatientFiltersToolbar({
    filters,
    activeFilterCount,
    hasActiveFilters,
    open,
    processing,
    onOpenChange,
    onFilterChange,
    onApply,
    onClear,
}: {
    filters: PatientFilterForm;
    activeFilterCount: number;
    hasActiveFilters: boolean;
    open: boolean;
    processing: boolean;
    onOpenChange: (open: boolean) => void;
    onFilterChange: (filters: PatientFilterForm) => void;
    onApply: (e?: FormEvent) => void;
    onClear: () => void;
}) {
    return (
        <div className="flex flex-wrap items-center justify-end gap-2 lg:flex-nowrap">
            {hasActiveFilters && (
                <Button
                    type="button"
                    variant="ghost"
                    size="sm"
                    disabled={processing}
                    onClick={onClear}
                >
                    Limpar filtro
                </Button>
            )}
            <Dialog open={open} onOpenChange={onOpenChange}>
                <DialogTrigger asChild>
                    <Button type="button" variant="outline" size="sm">
                        <SlidersHorizontal />
                        Filtro
                        {hasActiveFilters && (
                            <Badge
                                variant="secondary"
                                className="min-w-5 justify-center px-1.5"
                                aria-label={`${activeFilterCount} filtros ativos`}
                            >
                                {activeFilterCount}
                            </Badge>
                        )}
                    </Button>
                </DialogTrigger>
                <DialogContent
                    overlayClassName="bg-black/10"
                    className="top-20 right-4 left-auto w-[calc(100%-2rem)] max-w-sm translate-x-0 translate-y-0 gap-5 sm:right-6"
                >
                    <DialogHeader>
                        <DialogTitle>Filtro</DialogTitle>
                    </DialogHeader>

                    <form onSubmit={onApply} className="grid gap-4">
                        <div className="grid gap-2">
                            <label
                                htmlFor="patient-status-filter"
                                className="text-sm font-medium"
                            >
                                Status
                            </label>
                            <Select
                                value={filters.status}
                                onValueChange={(value) =>
                                    onFilterChange({
                                        ...filters,
                                        status: value as PatientStatusFilter,
                                    })
                                }
                            >
                                <SelectTrigger
                                    id="patient-status-filter"
                                    className="w-full"
                                >
                                    <SelectValue />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem value="all">Todos</SelectItem>
                                    <SelectItem value="active">
                                        Ativos
                                    </SelectItem>
                                    <SelectItem value="inactive">
                                        Inativos
                                    </SelectItem>
                                </SelectContent>
                            </Select>
                        </div>

                        <div className="grid gap-2">
                            <label
                                htmlFor="patient-clinical-case-filter"
                                className="text-sm font-medium"
                            >
                                Possui caso clínico
                            </label>
                            <Select
                                value={filters.has_clinical_case}
                                onValueChange={(value) =>
                                    onFilterChange({
                                        ...filters,
                                        has_clinical_case:
                                            value as ClinicalCaseFilter,
                                    })
                                }
                            >
                                <SelectTrigger
                                    id="patient-clinical-case-filter"
                                    className="w-full"
                                >
                                    <SelectValue />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem value="all">Todos</SelectItem>
                                    <SelectItem value="yes">Sim</SelectItem>
                                    <SelectItem value="no">Não</SelectItem>
                                </SelectContent>
                            </Select>
                        </div>

                        <div className="grid gap-2">
                            <label
                                htmlFor="patient-address-filter"
                                className="text-sm font-medium"
                            >
                                Endereço
                            </label>
                            <Select
                                value={filters.address_completeness}
                                onValueChange={(value) =>
                                    onFilterChange({
                                        ...filters,
                                        address_completeness:
                                            value as AddressCompletenessFilter,
                                    })
                                }
                            >
                                <SelectTrigger
                                    id="patient-address-filter"
                                    className="w-full"
                                >
                                    <SelectValue />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem value="all">Todos</SelectItem>
                                    <SelectItem value="complete">
                                        Completo
                                    </SelectItem>
                                    <SelectItem value="incomplete">
                                        Incompleto
                                    </SelectItem>
                                </SelectContent>
                            </Select>
                        </div>

                        <DialogFooter className="gap-2 sm:justify-between">
                            {hasActiveFilters ? (
                                <Button
                                    type="button"
                                    variant="ghost"
                                    className="px-0"
                                    disabled={processing}
                                    onClick={onClear}
                                >
                                    Limpar filtro
                                </Button>
                            ) : (
                                <span />
                            )}
                            <div className="flex gap-2">
                                <DialogClose asChild>
                                    <Button
                                        type="button"
                                        variant="outline"
                                        disabled={processing}
                                    >
                                        Cancelar
                                    </Button>
                                </DialogClose>
                                <Button type="submit" disabled={processing}>
                                    {processing && <Spinner className="mr-2" />}
                                    Aplicar
                                </Button>
                            </div>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>
        </div>
    );
}

function ListSummary({
    filters,
    hasActiveFilters,
    total,
    firstItem,
    lastItem,
    perPage,
    processing,
    onPerPageChange,
}: {
    filters: PatientFilters;
    hasActiveFilters: boolean;
    total: number;
    firstItem: number;
    lastItem: number;
    perPage: number;
    processing: boolean;
    onPerPageChange: (value: string) => void;
}) {
    return (
        <div className="flex flex-col gap-3 text-sm text-muted-foreground lg:flex-row lg:items-center lg:justify-between">
            <div className="grid gap-2">
                <p>
                    {total === 0
                        ? 'Nenhum paciente para exibir'
                        : `Mostrando ${firstItem}-${lastItem} de ${total} ${
                              filters.status === 'active'
                                  ? 'pacientes ativos'
                                  : 'pacientes'
                          }`}
                </p>
                {hasActiveFilters && (
                    <div className="flex flex-wrap gap-2">
                        {activeFilterLabels(filters).map((label) => (
                            <Badge
                                key={label}
                                variant="outline"
                                className="w-fit"
                            >
                                {label}
                            </Badge>
                        ))}
                    </div>
                )}
            </div>
            <div className="flex items-center gap-2">
                <label htmlFor="patients-per-page">Itens por página</label>
                <Select
                    value={String(perPage)}
                    onValueChange={onPerPageChange}
                    disabled={processing}
                >
                    <SelectTrigger id="patients-per-page" className="w-24">
                        <SelectValue />
                    </SelectTrigger>
                    <SelectContent>
                        {perPageOptions.map((option) => (
                            <SelectItem key={option} value={String(option)}>
                                {option}
                            </SelectItem>
                        ))}
                    </SelectContent>
                </Select>
            </div>
        </div>
    );
}

function SortableHeader({
    label,
    sortKey,
    currentSort,
    direction,
    onSort,
}: {
    label: string;
    sortKey: PatientSort;
    currentSort: PatientSort;
    direction: SortDirection;
    onSort: (sort: PatientSort) => void;
}) {
    const active = currentSort === sortKey;

    return (
        <Button
            type="button"
            variant="ghost"
            size="sm"
            className="h-8 px-0 text-[13px] font-semibold tracking-normal text-muted-foreground uppercase hover:bg-transparent hover:text-foreground"
            aria-sort={
                active
                    ? direction === 'asc'
                        ? 'ascending'
                        : 'descending'
                    : undefined
            }
            onClick={() => onSort(sortKey)}
        >
            {label}
            <ArrowUpDown
                className={[
                    'h-3.5 w-3.5 transition-opacity',
                    active ? 'opacity-100' : 'opacity-45',
                ].join(' ')}
            />
            {active && (
                <span className="sr-only">
                    {direction === 'asc' ? 'crescente' : 'decrescente'}
                </span>
            )}
        </Button>
    );
}

function BulkActionsBar({
    selectedCount,
    processing,
    onAskActivate,
    onAskDeactivate,
    onClear,
    onExport,
}: {
    selectedCount: number;
    processing: boolean;
    onAskActivate: () => void;
    onAskDeactivate: () => void;
    onClear: () => void;
    onExport: (format: 'csv' | 'xlsx') => void;
}) {
    if (selectedCount === 0) {
        return null;
    }

    return (
        <div className="flex flex-col gap-3 rounded-md border bg-muted/40 p-3 sm:flex-row sm:items-center sm:justify-between">
            <p className="text-sm font-medium">
                {selectedCount} paciente(s) selecionado(s)
            </p>
            <div className="flex flex-wrap items-center gap-2">
                <DropdownMenu>
                    <DropdownMenuTrigger asChild>
                        <Button
                            type="button"
                            variant="outline"
                            size="sm"
                            disabled={processing}
                        >
                            <Download className="h-4 w-4" />
                            Exportar selecionados
                        </Button>
                    </DropdownMenuTrigger>
                    <DropdownMenuContent align="end">
                        <DropdownMenuItem onClick={() => onExport('csv')}>
                            CSV
                        </DropdownMenuItem>
                        <DropdownMenuItem onClick={() => onExport('xlsx')}>
                            XLSX
                        </DropdownMenuItem>
                    </DropdownMenuContent>
                </DropdownMenu>
                <Button
                    type="button"
                    variant="outline"
                    size="sm"
                    disabled={processing}
                    onClick={onAskActivate}
                >
                    <ToggleLeft className="h-4 w-4" />
                    Ativar
                </Button>
                <Button
                    type="button"
                    variant="outline"
                    size="sm"
                    className="text-destructive hover:text-destructive"
                    disabled={processing}
                    onClick={onAskDeactivate}
                >
                    <ToggleRight className="h-4 w-4" />
                    Desativar
                </Button>
                <Button
                    type="button"
                    variant="ghost"
                    size="sm"
                    disabled={processing}
                    onClick={onClear}
                >
                    Limpar selecao
                </Button>
            </div>
        </div>
    );
}

function PatientTable({
    pacientes,
    hasActiveFilters,
    deactivatingId,
    loading,
    perPage,
    selectedIds,
    sort,
    direction,
    allVisibleSelected,
    someVisibleSelected,
    onToggleAllVisible,
    onToggleSelected,
    onOpenPreview,
    onAskDeactivate,
    onSort,
}: {
    pacientes: Paciente[];
    hasActiveFilters: boolean;
    deactivatingId: string | null;
    loading: boolean;
    perPage: number;
    selectedIds: string[];
    sort: PatientSort;
    direction: SortDirection;
    allVisibleSelected: boolean;
    someVisibleSelected: boolean;
    onToggleAllVisible: (checked: boolean) => void;
    onToggleSelected: (id: string, checked: boolean) => void;
    onOpenPreview: (paciente: Paciente) => void;
    onAskDeactivate: (paciente: Paciente) => void;
    onSort: (sort: PatientSort) => void;
}) {
    const tableScrollRef = useRef<HTMLDivElement | null>(null);
    const fixedScrollRef = useRef<HTMLDivElement | null>(null);
    const tableMinWidth = 1380;
    const [scrollMetrics, setScrollMetrics] = useState({
        clientWidth: 0,
        left: 0,
        scrollWidth: 0,
    });
    const [fixedScrollVisible, setFixedScrollVisible] = useState(false);

    useEffect(() => {
        const element = tableScrollRef.current;

        if (!element) {
            return;
        }

        function updateScrollMetrics() {
            const rect = element.getBoundingClientRect();
            const hasOverflow = element.scrollWidth > element.clientWidth;
            const tableIsInViewport =
                rect.top < window.innerHeight && rect.bottom > 0;
            const tableScrollbarIsVisible =
                rect.bottom <= window.innerHeight && rect.bottom > 0;

            setScrollMetrics({
                clientWidth: element.clientWidth,
                left: rect.left,
                scrollWidth: element.scrollWidth,
            });
            setFixedScrollVisible(
                hasOverflow && tableIsInViewport && !tableScrollbarIsVisible,
            );

            if (fixedScrollRef.current) {
                fixedScrollRef.current.scrollLeft = element.scrollLeft;
            }
        }

        updateScrollMetrics();

        const resizeObserver = new ResizeObserver(updateScrollMetrics);
        resizeObserver.observe(element);
        window.addEventListener('scroll', updateScrollMetrics, {
            passive: true,
        });
        window.addEventListener('resize', updateScrollMetrics);

        return () => {
            resizeObserver.disconnect();
            window.removeEventListener('scroll', updateScrollMetrics);
            window.removeEventListener('resize', updateScrollMetrics);
        };
    }, [pacientes.length, loading, perPage]);

    function syncFixedScroll() {
        if (!fixedScrollRef.current || !tableScrollRef.current) {
            return;
        }

        fixedScrollRef.current.scrollLeft = tableScrollRef.current.scrollLeft;
    }

    function syncTableScroll() {
        if (!fixedScrollRef.current || !tableScrollRef.current) {
            return;
        }

        tableScrollRef.current.scrollLeft = fixedScrollRef.current.scrollLeft;
    }

    function handleRowKeyDown(
        event: KeyboardEvent<HTMLTableRowElement>,
        paciente: Paciente,
    ) {
        if (event.target !== event.currentTarget) {
            return;
        }

        if (event.key === 'Enter' || event.key === ' ') {
            event.preventDefault();
            onOpenPreview(paciente);
        }
    }

    return (
        <>
            <div className={fixedScrollVisible ? 'pb-10 md:pb-12' : undefined}>
                <Table
                    containerRef={tableScrollRef}
                    containerClassName="hidden rounded-md border md:block"
                    containerProps={{
                        onScroll: syncFixedScroll,
                    }}
                    className="min-w-[1380px]"
                    style={{ minWidth: tableMinWidth }}
                >
                    <TableHeader className="bg-[#FAFAFA] [&_th]:bg-[#FAFAFA] [&_th]:text-[13px] [&_th]:font-semibold [&_th]:tracking-normal [&_th]:uppercase">
                        <TableRow>
                            <TableHead className="w-12">
                                <Checkbox
                                    checked={
                                        someVisibleSelected
                                            ? 'indeterminate'
                                            : allVisibleSelected
                                    }
                                    disabled={loading || pacientes.length === 0}
                                    aria-label="Selecionar pacientes visíveis"
                                    onCheckedChange={(checked) =>
                                        onToggleAllVisible(checked === true)
                                    }
                                />
                            </TableHead>
                            <TableHead className="min-w-56">
                                <SortableHeader
                                    label="Paciente"
                                    sortKey="name"
                                    currentSort={sort}
                                    direction={direction}
                                    onSort={onSort}
                                />
                            </TableHead>
                            <TableHead className="min-w-44">Endereço</TableHead>
                            <TableHead className="min-w-36">CPF</TableHead>
                            <TableHead className="min-w-52">E-mail</TableHead>
                            <TableHead className="min-w-36">
                                <SortableHeader
                                    label="Nascimento"
                                    sortKey="birth_date"
                                    currentSort={sort}
                                    direction={direction}
                                    onSort={onSort}
                                />
                            </TableHead>
                            <TableHead className="min-w-28">Status</TableHead>
                            <TableHead className="min-w-36">
                                <SortableHeader
                                    label="Cadastro"
                                    sortKey="created_at"
                                    currentSort={sort}
                                    direction={direction}
                                    onSort={onSort}
                                />
                            </TableHead>
                            <TableHead className="min-w-36">
                                <SortableHeader
                                    label="Atualização"
                                    sortKey="updated_at"
                                    currentSort={sort}
                                    direction={direction}
                                    onSort={onSort}
                                />
                            </TableHead>
                            <TableHead className="sticky right-0 z-10 w-20 bg-[#FAFAFA] text-right shadow-[-12px_0_12px_-12px_hsl(var(--border))]">
                                Ações
                            </TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        {loading ? (
                            <PatientTableSkeleton rows={perPage} />
                        ) : pacientes.length === 0 ? (
                            <EmptyTableRow
                                hasActiveFilters={hasActiveFilters}
                            />
                        ) : (
                            pacientes.map((paciente) => (
                                <TableRow
                                    key={paciente.id}
                                    tabIndex={0}
                                    role="button"
                                    aria-label={`Abrir previa de ${paciente.nome}`}
                                    className="group relative cursor-pointer border-l-2 border-l-transparent transition-[background-color,box-shadow,border-color] odd:bg-white even:bg-[#fcfcfc] hover:z-[1] hover:border-l-primary hover:bg-[#fafafa] hover:shadow-[0_8px_24px_-20px_rgba(15,23,42,0.35)] focus-visible:border-l-primary focus-visible:bg-[#fafafa] focus-visible:shadow-[0_8px_24px_-20px_rgba(15,23,42,0.35)] focus-visible:outline-none"
                                    onClick={() => onOpenPreview(paciente)}
                                    onKeyDown={(event) =>
                                        handleRowKeyDown(event, paciente)
                                    }
                                >
                                    <TableCell
                                        onClick={(event) =>
                                            event.stopPropagation()
                                        }
                                    >
                                        <Checkbox
                                            checked={selectedIds.includes(
                                                paciente.id,
                                            )}
                                            aria-label={`Selecionar ${paciente.nome}`}
                                            onCheckedChange={(checked) =>
                                                onToggleSelected(
                                                    paciente.id,
                                                    checked === true,
                                                )
                                            }
                                        />
                                    </TableCell>
                                    <TableCell>
                                        <div className="text-[14px] leading-tight font-semibold text-foreground">
                                            {paciente.nome}
                                        </div>
                                        {paciente.primeiro_caso && (
                                            <div className="mt-1 max-w-72 truncate text-[12px] text-muted-foreground">
                                                {paciente.primeiro_caso}
                                            </div>
                                        )}
                                        <PatientPendingChips
                                            paciente={paciente}
                                            className="mt-2"
                                        />
                                    </TableCell>
                                    <TableCell>
                                        <PatientAddressLocation
                                            paciente={paciente}
                                        />
                                    </TableCell>
                                    <TableCell className="font-mono text-sm">
                                        {formatCpf(paciente.cpf)}
                                    </TableCell>
                                    <TableCell>
                                        {paciente.email ?? emptyValue}
                                    </TableCell>
                                    <TableCell>
                                        <span className="inline-flex items-center gap-2">
                                            <CalendarDays className="h-4 w-4 text-muted-foreground" />
                                            {formatDate(
                                                paciente.data_nascimento,
                                            )}
                                        </span>
                                    </TableCell>
                                    <TableCell>
                                        <PatientStatus
                                            active={paciente.active}
                                        />
                                    </TableCell>
                                    <TableCell>
                                        {formatDateTime(paciente.created_at)}
                                    </TableCell>
                                    <TableCell>
                                        {formatDateTime(paciente.updated_at)}
                                    </TableCell>
                                    <TableCell
                                        className="sticky right-0 bg-inherit text-right shadow-[-12px_0_12px_-12px_hsl(var(--border))] transition-colors group-hover:bg-[#fafafa] group-focus-visible:bg-[#fafafa]"
                                        onClick={(event) =>
                                            event.stopPropagation()
                                        }
                                    >
                                        <DesktopRowActions
                                            paciente={paciente}
                                            deactivating={
                                                deactivatingId === paciente.id
                                            }
                                            onAskDeactivate={onAskDeactivate}
                                        />
                                    </TableCell>
                                </TableRow>
                            ))
                        )}
                    </TableBody>
                </Table>
            </div>

            {fixedScrollVisible && (
                <div
                    className="fixed bottom-0 z-40 hidden border-t bg-background/95 py-2 shadow-[0_-8px_24px_-20px_hsl(var(--foreground))] backdrop-blur md:block"
                    style={{
                        left: scrollMetrics.left,
                        width: scrollMetrics.clientWidth,
                    }}
                >
                    <div
                        ref={fixedScrollRef}
                        className="h-5 overflow-x-auto overflow-y-hidden"
                        onScroll={syncTableScroll}
                        aria-label="Rolagem horizontal da tabela de pacientes"
                    >
                        <div
                            style={{
                                width: scrollMetrics.scrollWidth,
                                height: 1,
                            }}
                        />
                    </div>
                </div>
            )}
        </>
    );
}

function PatientMobileList({
    pacientes,
    hasActiveFilters,
    deactivatingId,
    loading,
    selectedIds,
    onToggleSelected,
    onOpenPreview,
    onAskDeactivate,
}: {
    pacientes: Paciente[];
    hasActiveFilters: boolean;
    deactivatingId: string | null;
    loading: boolean;
    selectedIds: string[];
    onToggleSelected: (id: string, checked: boolean) => void;
    onOpenPreview: (paciente: Paciente) => void;
    onAskDeactivate: (paciente: Paciente) => void;
}) {
    if (loading) {
        return <PatientMobileSkeleton />;
    }

    if (pacientes.length === 0) {
        return (
            <div className="rounded-md border p-6 text-center md:hidden">
                <EmptyState hasActiveFilters={hasActiveFilters} />
            </div>
        );
    }

    return (
        <div className="grid gap-3 md:hidden">
            {pacientes.map((paciente) => (
                <div
                    key={paciente.id}
                    role="button"
                    tabIndex={0}
                    className="rounded-md border bg-card p-4 text-left transition-colors hover:bg-muted/60 focus-visible:bg-muted/60 focus-visible:outline-none"
                    onClick={() => onOpenPreview(paciente)}
                    onKeyDown={(event) => {
                        if (event.key === 'Enter' || event.key === ' ') {
                            event.preventDefault();
                            onOpenPreview(paciente);
                        }
                    }}
                >
                    <div className="flex items-start justify-between gap-3">
                        <div className="flex min-w-0 gap-3">
                            <div
                                className="pt-1"
                                onClick={(event) => event.stopPropagation()}
                            >
                                <Checkbox
                                    checked={selectedIds.includes(paciente.id)}
                                    aria-label={`Selecionar ${paciente.nome}`}
                                    onCheckedChange={(checked) =>
                                        onToggleSelected(
                                            paciente.id,
                                            checked === true,
                                        )
                                    }
                                />
                            </div>
                            <div className="min-w-0">
                                <h3 className="truncate font-medium">
                                    {paciente.nome}
                                </h3>
                                <p className="text-sm text-muted-foreground">
                                    {paciente.email ?? emptyValue}
                                </p>
                                <PatientAddressSummary
                                    paciente={paciente}
                                    className="mt-1 max-w-64"
                                />
                                <PatientPendingChips
                                    paciente={paciente}
                                    className="mt-2"
                                />
                            </div>
                        </div>
                        <PatientStatus active={paciente.active} />
                    </div>
                    <dl className="mt-4 grid grid-cols-2 gap-3 text-sm">
                        <div>
                            <dt className="text-xs text-muted-foreground">
                                CPF
                            </dt>
                            <dd className="font-mono">
                                {formatCpf(paciente.cpf)}
                            </dd>
                        </div>
                        <div>
                            <dt className="text-xs text-muted-foreground">
                                Nascimento
                            </dt>
                            <dd>{formatDate(paciente.data_nascimento)}</dd>
                        </div>
                    </dl>
                    <div
                        className="mt-4 flex justify-end"
                        onClick={(event) => event.stopPropagation()}
                    >
                        <MobileRowActions
                            paciente={paciente}
                            deactivating={deactivatingId === paciente.id}
                            onAskDeactivate={onAskDeactivate}
                        />
                    </div>
                </div>
            ))}
        </div>
    );
}

function PatientMobileSkeleton() {
    return (
        <div className="grid gap-3 md:hidden">
            {Array.from({ length: 4 }).map((_, index) => (
                <div key={index} className="rounded-md border bg-card p-4">
                    <div className="flex justify-between gap-3">
                        <div className="w-full space-y-2">
                            <Skeleton className="h-5 w-2/3" />
                            <Skeleton className="h-4 w-1/2" />
                            <Skeleton className="h-4 w-3/4" />
                        </div>
                        <Skeleton className="h-6 w-16" />
                    </div>
                    <div className="mt-4 grid grid-cols-2 gap-3">
                        <Skeleton className="h-10 w-full" />
                        <Skeleton className="h-10 w-full" />
                    </div>
                </div>
            ))}
        </div>
    );
}

function EmptyTableRow({ hasActiveFilters }: { hasActiveFilters: boolean }) {
    return (
        <TableRow>
            <TableCell colSpan={10} className="h-36 text-center">
                <EmptyState hasActiveFilters={hasActiveFilters} />
            </TableCell>
        </TableRow>
    );
}

function PatientTableSkeleton({ rows }: { rows: number }) {
    return (
        <>
            {Array.from({ length: Math.min(rows, 10) }).map((_, index) => (
                <TableRow key={index}>
                    <TableCell>
                        <Skeleton className="h-4 w-4" />
                    </TableCell>
                    <TableCell>
                        <Skeleton className="h-5 w-44" />
                        <Skeleton className="mt-2 h-3 w-32" />
                    </TableCell>
                    <TableCell>
                        <Skeleton className="h-4 w-36" />
                    </TableCell>
                    <TableCell>
                        <Skeleton className="h-4 w-28" />
                    </TableCell>
                    <TableCell>
                        <Skeleton className="h-4 w-40" />
                    </TableCell>
                    <TableCell>
                        <Skeleton className="h-4 w-28" />
                    </TableCell>
                    <TableCell>
                        <Skeleton className="h-6 w-16" />
                    </TableCell>
                    <TableCell>
                        <Skeleton className="h-4 w-24" />
                    </TableCell>
                    <TableCell>
                        <Skeleton className="h-4 w-24" />
                    </TableCell>
                    <TableCell>
                        <Skeleton className="ml-auto h-8 w-32" />
                    </TableCell>
                </TableRow>
            ))}
        </>
    );
}

function EmptyState({ hasActiveFilters }: { hasActiveFilters: boolean }) {
    return (
        <div className="mx-auto flex max-w-sm flex-col items-center gap-3">
            <div>
                <p className="font-medium">
                    {hasActiveFilters
                        ? 'Nenhum resultado encontrado'
                        : 'Nenhum paciente cadastrado'}
                </p>
                <p className="mt-1 text-sm text-muted-foreground">
                    {hasActiveFilters
                        ? 'Revise os filtros aplicados ou limpe a busca para ver mais pacientes.'
                        : 'Cadastre o primeiro paciente para iniciar a gestão.'}
                </p>
            </div>
            {hasActiveFilters ? (
                <Button variant="outline" asChild>
                    <Link href="/admin/patients">Limpar filtro</Link>
                </Button>
            ) : (
                <Button asChild>
                    <Link href="/admin/patients/create">Novo paciente</Link>
                </Button>
            )}
        </div>
    );
}

function DesktopRowActions({
    paciente,
    deactivating,
    onAskDeactivate,
}: {
    paciente: Paciente;
    deactivating: boolean;
    onAskDeactivate: (paciente: Paciente) => void;
}) {
    const [open, setOpen] = useState(false);
    const closeTimeoutRef = useRef<number | null>(null);

    useEffect(() => {
        return () => {
            if (closeTimeoutRef.current) {
                window.clearTimeout(closeTimeoutRef.current);
            }
        };
    }, []);

    function openMenu() {
        if (closeTimeoutRef.current) {
            window.clearTimeout(closeTimeoutRef.current);
        }

        setOpen(true);
    }

    function queueCloseMenu() {
        closeTimeoutRef.current = window.setTimeout(() => setOpen(false), 120);
    }

    return (
        <div
            className="flex items-center justify-end"
            onMouseEnter={openMenu}
            onMouseLeave={queueCloseMenu}
        >
            <DropdownMenu open={open} onOpenChange={setOpen}>
                <DropdownMenuTrigger asChild>
                    <Button
                        type="button"
                        variant="ghost"
                        size="icon"
                        aria-label={`Mais ações para ${paciente.nome}`}
                    >
                        <MoreVertical className="h-4 w-4" />
                    </Button>
                </DropdownMenuTrigger>
                <DropdownMenuContent
                    align="end"
                    onMouseEnter={openMenu}
                    onMouseLeave={queueCloseMenu}
                >
                    <DropdownMenuItem asChild>
                        <Link href={`/admin/patients/${paciente.id}`}>
                            <Eye className="h-4 w-4" />
                            Ver detalhes
                        </Link>
                    </DropdownMenuItem>
                    <DropdownMenuItem asChild>
                        <Link href={`/admin/patients/${paciente.id}/edit`}>
                            <Pencil className="h-4 w-4" />
                            Editar
                        </Link>
                    </DropdownMenuItem>
                    {paciente.active && (
                        <DropdownMenuItem
                            className="text-destructive focus:text-destructive"
                            disabled={deactivating}
                            onClick={() => onAskDeactivate(paciente)}
                        >
                            {deactivating ? (
                                <Spinner className="h-4 w-4" />
                            ) : (
                                <ToggleRight className="h-4 w-4" />
                            )}
                            Desativar
                        </DropdownMenuItem>
                    )}
                </DropdownMenuContent>
            </DropdownMenu>
        </div>
    );
}

function MobileRowActions({
    paciente,
    deactivating,
    onAskDeactivate,
}: {
    paciente: Paciente;
    deactivating: boolean;
    onAskDeactivate: (paciente: Paciente) => void;
}) {
    return (
        <div className="flex flex-wrap items-center justify-end gap-1">
            <Button asChild variant="ghost" size="sm">
                <Link href={`/admin/patients/${paciente.id}`}>
                    Ver detalhes
                </Link>
            </Button>
            <Button asChild variant="ghost" size="sm">
                <Link href={`/admin/patients/${paciente.id}/edit`}>
                    <Pencil className="h-4 w-4" />
                    Editar
                </Link>
            </Button>
            {paciente.active && (
                <Button
                    type="button"
                    variant="ghost"
                    size="sm"
                    className="text-destructive hover:text-destructive"
                    disabled={deactivating}
                    onClick={() => onAskDeactivate(paciente)}
                >
                    {deactivating ? (
                        <Spinner className="h-4 w-4" />
                    ) : (
                        <ToggleRight className="h-4 w-4" />
                    )}
                    Desativar
                </Button>
            )}
        </div>
    );
}

function PatientStatus({ active }: { active: boolean }) {
    return (
        <Badge
            variant={active ? 'default' : 'secondary'}
            className={
                active
                    ? 'bg-emerald-600 text-white hover:bg-emerald-600'
                    : undefined
            }
        >
            {active ? 'Ativo' : 'Inativo'}
        </Badge>
    );
}

function PatientAddressLocation({ paciente }: { paciente: Paciente }) {
    const addressLocation = formatAddressLocation(paciente);

    if (!addressLocation) {
        return <span className="text-muted-foreground">{emptyValue}</span>;
    }

    const location = (
        <span
            className={[
                'block max-w-44 truncate text-sm text-muted-foreground underline-offset-4',
                paciente.endereco_completo
                    ? 'decoration-dotted hover:underline'
                    : '',
            ]
                .filter(Boolean)
                .join(' ')}
            title={paciente.endereco_completo ?? addressLocation}
            tabIndex={paciente.endereco_completo ? 0 : undefined}
            aria-label={
                paciente.endereco_completo
                    ? `Endereço: ${paciente.endereco_completo}`
                    : `Endereço: ${addressLocation}`
            }
        >
            {addressLocation}
        </span>
    );

    if (!paciente.endereco_completo) {
        return location;
    }

    return (
        <Tooltip>
            <TooltipTrigger asChild>{location}</TooltipTrigger>
            <TooltipContent className="max-w-xs">
                {paciente.endereco_completo}
            </TooltipContent>
        </Tooltip>
    );
}

function PatientPendingChips({
    paciente,
    className,
}: {
    paciente: Paciente;
    className?: string;
}) {
    const chips = patientPendingChips(paciente);

    if (chips.length === 0) {
        return null;
    }

    return (
        <div
            className={['flex flex-wrap gap-1.5', className]
                .filter(Boolean)
                .join(' ')}
        >
            {chips.map((chip) => (
                <Tooltip key={chip.label}>
                    <TooltipTrigger asChild>
                        <Badge
                            variant="outline"
                            className={[
                                'max-w-full truncate px-2 py-0.5 text-[11px] font-medium',
                                chip.tone === 'warning'
                                    ? 'border-transparent bg-[#FFF7ED] text-[#C2410C] hover:bg-[#FFF7ED]'
                                    : 'bg-background font-normal',
                            ]
                                .filter(Boolean)
                                .join(' ')}
                        >
                            {chip.tone === 'warning' && (
                                <span aria-hidden="true">⚠ </span>
                            )}
                            {chip.label}
                        </Badge>
                    </TooltipTrigger>
                    <TooltipContent>{chip.description}</TooltipContent>
                </Tooltip>
            ))}
        </div>
    );
}

function PatientPreviewSheet({
    paciente,
    processing,
    onOpenChange,
    onAskDeactivate,
    onActivate,
}: {
    paciente: Paciente | null;
    processing: boolean;
    onOpenChange: (open: boolean) => void;
    onAskDeactivate: (paciente: Paciente) => void;
    onActivate: (paciente: Paciente) => void;
}) {
    return (
        <Sheet open={paciente !== null} onOpenChange={onOpenChange}>
            <SheetContent className="w-full overflow-y-auto sm:max-w-lg">
                <SheetHeader>
                    <SheetTitle>{paciente?.nome ?? 'Paciente'}</SheetTitle>
                    <SheetDescription>
                        Prévia rápida do cadastro do paciente.
                    </SheetDescription>
                </SheetHeader>

                {paciente && (
                    <div className="grid gap-5 px-4">
                        <div className="flex flex-wrap items-center gap-2">
                            <PatientStatus active={paciente.active} />
                            <PatientPendingChips paciente={paciente} />
                        </div>

                        <dl className="grid gap-4 text-sm">
                            <PatientPreviewField
                                label="CPF"
                                value={formatCpf(paciente.cpf)}
                            />
                            <PatientPreviewField
                                label="E-mail"
                                value={paciente.email ?? emptyValue}
                            />
                            <PatientPreviewField
                                label="Nascimento"
                                value={formatDate(paciente.data_nascimento)}
                            />
                            <PatientPreviewField
                                label="Endereço"
                                value={paciente.endereco_completo ?? emptyValue}
                            />
                            <PatientPreviewField
                                label="Primeiro caso"
                                value={paciente.primeiro_caso ?? emptyValue}
                            />
                            <PatientPreviewField
                                label="Cadastro"
                                value={formatDateTime(paciente.created_at)}
                            />
                            <PatientPreviewField
                                label="Atualização"
                                value={formatDateTime(paciente.updated_at)}
                            />
                        </dl>
                    </div>
                )}

                {paciente && (
                    <SheetFooter>
                        <div className="grid gap-2 sm:grid-cols-2">
                            <Button asChild variant="outline">
                                <Link href={`/admin/patients/${paciente.id}`}>
                                    <Eye className="h-4 w-4" />
                                    Ver detalhes
                                </Link>
                            </Button>
                            <Button asChild variant="outline">
                                <Link
                                    href={`/admin/patients/${paciente.id}/edit`}
                                >
                                    <Pencil className="h-4 w-4" />
                                    Editar
                                </Link>
                            </Button>
                        </div>
                        {paciente.active ? (
                            <Button
                                type="button"
                                variant="destructive"
                                disabled={processing}
                                onClick={() => onAskDeactivate(paciente)}
                            >
                                {processing ? (
                                    <Spinner className="mr-2" />
                                ) : (
                                    <ToggleRight className="h-4 w-4" />
                                )}
                                Desativar
                            </Button>
                        ) : (
                            <Button
                                type="button"
                                disabled={processing}
                                onClick={() => onActivate(paciente)}
                            >
                                <CheckCircle2 className="h-4 w-4" />
                                Ativar
                            </Button>
                        )}
                    </SheetFooter>
                )}
            </SheetContent>
        </Sheet>
    );
}

function PatientPreviewField({
    label,
    value,
}: {
    label: string;
    value: string;
}) {
    return (
        <div>
            <dt className="text-xs font-medium text-muted-foreground">
                {label}
            </dt>
            <dd className="mt-1 break-words">{value}</dd>
        </div>
    );
}

function PatientAddressSummary({
    paciente,
    className,
}: {
    paciente: Paciente;
    className?: string;
}) {
    if (!paciente.endereco_resumo) {
        return null;
    }

    const summary = (
        <p
            className={[
                'truncate text-xs text-muted-foreground underline-offset-4',
                paciente.endereco_completo
                    ? 'decoration-dotted hover:underline'
                    : '',
                className,
            ]
                .filter(Boolean)
                .join(' ')}
            title={paciente.endereco_completo ?? undefined}
            tabIndex={paciente.endereco_completo ? 0 : undefined}
            aria-label={
                paciente.endereco_completo
                    ? `Endereço: ${paciente.endereco_completo}`
                    : `Endereço: ${paciente.endereco_resumo}`
            }
        >
            {paciente.endereco_resumo}
        </p>
    );

    if (!paciente.endereco_completo) {
        return summary;
    }

    return (
        <Tooltip>
            <TooltipTrigger asChild>{summary}</TooltipTrigger>
            <TooltipContent className="max-w-xs">
                {paciente.endereco_completo}
            </TooltipContent>
        </Tooltip>
    );
}

function PaginationControls({
    currentPage,
    lastPage,
    pageNumbers,
    disabled,
    onPageChange,
}: {
    currentPage: number;
    lastPage: number;
    pageNumbers: number[];
    disabled: boolean;
    onPageChange: (page: number) => void;
}) {
    if (lastPage <= 1) {
        return null;
    }

    return (
        <nav
            aria-label="Paginação de pacientes"
            className="flex flex-wrap items-center justify-end gap-2"
        >
            <PaginationButton
                label="Primeira página"
                disabled={disabled || currentPage <= 1}
                onClick={() => onPageChange(1)}
            >
                <ChevronsLeft className="h-4 w-4" />
            </PaginationButton>
            <PaginationButton
                label="Página anterior"
                disabled={disabled || currentPage <= 1}
                onClick={() => onPageChange(currentPage - 1)}
            >
                <ChevronLeft className="h-4 w-4" />
            </PaginationButton>

            {pageNumbers[0] > 1 && (
                <span className="px-1 text-sm text-muted-foreground">...</span>
            )}
            {pageNumbers.map((page) => (
                <Button
                    key={page}
                    type="button"
                    variant={page === currentPage ? 'default' : 'outline'}
                    size="sm"
                    disabled={disabled || page === currentPage}
                    aria-current={page === currentPage ? 'page' : undefined}
                    onClick={() => onPageChange(page)}
                >
                    {page}
                </Button>
            ))}
            {pageNumbers[pageNumbers.length - 1] < lastPage && (
                <span className="px-1 text-sm text-muted-foreground">...</span>
            )}

            <PaginationButton
                label="Próxima página"
                disabled={disabled || currentPage >= lastPage}
                onClick={() => onPageChange(currentPage + 1)}
            >
                <ChevronRight className="h-4 w-4" />
            </PaginationButton>
            <PaginationButton
                label="Última página"
                disabled={disabled || currentPage >= lastPage}
                onClick={() => onPageChange(lastPage)}
            >
                <ChevronsRight className="h-4 w-4" />
            </PaginationButton>
        </nav>
    );
}

function PaginationButton({
    label,
    disabled,
    children,
    onClick,
}: {
    label: string;
    disabled: boolean;
    children: ReactNode;
    onClick: () => void;
}) {
    return (
        <Button
            type="button"
            variant="outline"
            size="icon"
            disabled={disabled}
            aria-label={label}
            onClick={onClick}
        >
            {children}
        </Button>
    );
}

function DeactivatePatientDialog({
    paciente,
    processing,
    onOpenChange,
    onConfirm,
}: {
    paciente: Paciente | null;
    processing: boolean;
    onOpenChange: (open: boolean) => void;
    onConfirm: () => void;
}) {
    return (
        <Dialog open={paciente !== null} onOpenChange={onOpenChange}>
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>Desativar paciente?</DialogTitle>
                    <DialogDescription>
                        {paciente
                            ? `O paciente ${paciente.nome} não aparecerá mais na listagem de pacientes ativos.`
                            : 'Confirme a desativação do paciente selecionado.'}
                    </DialogDescription>
                </DialogHeader>
                <DialogFooter>
                    <DialogClose asChild>
                        <Button variant="outline" disabled={processing}>
                            Cancelar
                        </Button>
                    </DialogClose>
                    <Button
                        variant="destructive"
                        disabled={processing}
                        onClick={onConfirm}
                    >
                        {processing && <Spinner className="mr-2" />}
                        Desativar paciente
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    );
}

function BulkStatusDialog({
    action,
    selectedCount,
    processing,
    onOpenChange,
    onConfirm,
}: {
    action: 'activate' | 'deactivate' | null;
    selectedCount: number;
    processing: boolean;
    onOpenChange: (open: boolean) => void;
    onConfirm: () => void;
}) {
    const activating = action === 'activate';

    return (
        <Dialog open={action !== null} onOpenChange={onOpenChange}>
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>
                        {activating
                            ? 'Ativar pacientes selecionados?'
                            : 'Desativar pacientes selecionados?'}
                    </DialogTitle>
                    <DialogDescription>
                        Esta ação afetará {selectedCount} paciente(s)
                        selecionado(s).
                    </DialogDescription>
                </DialogHeader>
                <DialogFooter>
                    <DialogClose asChild>
                        <Button variant="outline" disabled={processing}>
                            Cancelar
                        </Button>
                    </DialogClose>
                    <Button
                        variant={activating ? 'default' : 'destructive'}
                        disabled={processing || selectedCount === 0}
                        onClick={onConfirm}
                    >
                        {processing && <Spinner className="mr-2" />}
                        {activating
                            ? 'Ativar pacientes'
                            : 'Desativar pacientes'}
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    );
}

function normalizeFilters(filters: PatientFilters): PatientFilters {
    return {
        status: filters.status ?? 'active',
        has_clinical_case: filters.has_clinical_case ?? 'all',
        address_completeness: filters.address_completeness ?? 'all',
        search: filters.search ?? null,
        sort: filters.sort ?? 'name',
        direction: filters.direction ?? 'asc',
    };
}

function filtersToForm(filters: PatientFilters): PatientFilterForm {
    return {
        status: filters.status,
        has_clinical_case: filters.has_clinical_case,
        address_completeness: filters.address_completeness,
        search: filters.search ?? '',
        sort: filters.sort,
        direction: filters.direction,
    };
}

function filtersToQuery(filters: PatientFilterForm) {
    const query: Record<string, string> = {};
    const search = filters.search.trim();

    if (filters.status !== defaultFilters.status) {
        query.status = filters.status;
    }

    if (filters.has_clinical_case !== defaultFilters.has_clinical_case) {
        query.has_clinical_case = filters.has_clinical_case;
    }

    if (filters.address_completeness !== defaultFilters.address_completeness) {
        query.address_completeness = filters.address_completeness;
    }

    if (search !== '') {
        query.search = search;
    }

    if (filters.sort !== defaultFilters.sort) {
        query.sort = filters.sort;
    }

    if (filters.direction !== defaultFilters.direction) {
        query.direction = filters.direction;
    }

    return query;
}

function withPerPage(query: Record<string, string>, perPage: number) {
    const nextQuery: Record<string, string | number> = { ...query };

    if (perPage !== 15) {
        nextQuery.per_page = perPage;
    }

    return nextQuery;
}

function exportUrl(
    format: 'csv' | 'xlsx',
    filters: PatientFilterForm,
    ids: string[] | null,
) {
    const params = new URLSearchParams({
        ...filtersToQuery(filters),
        format,
    });

    ids?.forEach((id) => params.append('ids[]', id));

    return `/admin/patients/export?${params.toString()}`;
}

function readStoredPerPage() {
    const value = window.localStorage.getItem(perPageStorageKey);
    const perPage = Number(value);

    if (perPageOptions.includes(perPage as (typeof perPageOptions)[number])) {
        return perPage;
    }

    return null;
}

function patientPendingChips(paciente: Paciente) {
    const chips: Array<{
        label: string;
        description: string;
        tone?: 'warning';
    }> = [];

    if (!hasCompleteAddress(paciente)) {
        chips.push({
            label: 'Endereço incompleto',
            description:
                'Número, rua, bairro e cidade devem estar preenchidos.',
            tone: 'warning',
        });
    }

    if (!paciente.email) {
        chips.push({
            label: 'Sem e-mail',
            description: 'O cadastro não possui e-mail informado.',
        });
    }

    if (!paciente.primeiro_caso) {
        chips.push({
            label: 'Sem caso clínico',
            description: 'Nenhum primeiro caso clínico foi informado.',
        });
    }

    if (!paciente.cpf) {
        chips.push({
            label: 'Sem CPF',
            description: 'O cadastro não possui CPF informado.',
        });
    }

    if (!paciente.active) {
        chips.push({
            label: 'Inativo',
            description: 'Paciente fora da listagem padrao de ativos.',
        });
    }

    return chips.slice(0, 4);
}

function formatAddressLocation(paciente: Paciente) {
    const parts = [paciente.bairro_endereco, paciente.cidade_endereco]
        .map((value) => value?.trim())
        .filter(Boolean);

    return parts.join(' - ');
}

function hasCompleteAddress(paciente: Paciente) {
    return [
        paciente.numero_endereco,
        paciente.rua_endereco,
        paciente.bairro_endereco,
        paciente.cidade_endereco,
    ].every((value) => value !== null && value.trim() !== '');
}

function countActiveFilters(filters: PatientFilters): number {
    return activeFilterLabels(filters).length;
}

function activeFilterLabels(filters: PatientFilters): string[] {
    const labels: string[] = [];

    if (filters.status === 'all') {
        labels.push('Status: todos');
    }

    if (filters.status === 'inactive') {
        labels.push('Status: inativos');
    }

    if (filters.has_clinical_case === 'yes') {
        labels.push('Com caso clínico');
    }

    if (filters.has_clinical_case === 'no') {
        labels.push('Sem caso clínico');
    }

    if (filters.address_completeness === 'complete') {
        labels.push('Endereço completo');
    }

    if (filters.address_completeness === 'incomplete') {
        labels.push('Endereço incompleto');
    }

    if (filters.search !== null && filters.search.trim() !== '') {
        labels.push(`Busca: "${filters.search.trim()}"`);
    }

    return labels;
}

function getVisiblePages(currentPage: number, lastPage: number) {
    const visiblePages = new Set<number>();

    visiblePages.add(1);
    visiblePages.add(lastPage);

    for (let page = currentPage - 1; page <= currentPage + 1; page += 1) {
        if (page >= 1 && page <= lastPage) {
            visiblePages.add(page);
        }
    }

    return Array.from(visiblePages).sort((a, b) => a - b);
}

function formatCpf(cpf: string | null) {
    if (!cpf) {
        return emptyValue;
    }

    const digits = cpf.replace(/\D/g, '');

    if (digits.length !== 11) {
        return cpf;
    }

    return digits.replace(/(\d{3})(\d{3})(\d{3})(\d{2})/, '$1.$2.$3-$4');
}

function formatDate(date: string | null) {
    if (!date) {
        return emptyValue;
    }

    const [year, month, day] = date.split('-');

    if (!year || !month || !day) {
        return date;
    }

    return `${day}/${month}/${year}`;
}

function formatDateTime(dateTime: string | null) {
    if (!dateTime) {
        return emptyValue;
    }

    const [date, time] = dateTime.split(' ');
    const formattedDate = formatDate(date);

    if (!time) {
        return formattedDate;
    }

    return `${formattedDate} ${time.slice(0, 5)}`;
}

PatientList.layout = {
    breadcrumbs: [
        { title: 'Admin', href: '/admin' },
        { title: 'Pacientes', href: '/admin/patients' },
    ],
};
