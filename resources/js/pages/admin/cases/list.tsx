import { Head, Link, router } from '@inertiajs/react';
import {
    CheckCircle2,
    ChevronLeft,
    ChevronRight,
    ChevronsLeft,
    ChevronsRight,
    Download,
    Eye,
    MoreVertical,
    Pencil,
    Plus,
    Search,
    SlidersHorizontal,
    ToggleRight,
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
import type { ClinicalCase, PaymentOption } from './types';

type Pagination = {
    data: ClinicalCase[];
    total: number;
    per_page: number;
    current_page: number;
};

type CaseStatusFilter = 'all' | 'active' | 'inactive';
type CaseDueFilter = 'all' | 'overdue' | 'upcoming' | 'no_date';

type CaseFilters = {
    status: CaseStatusFilter;
    due: CaseDueFilter;
    payment: string | null;
    search: string | null;
};

type CaseFilterForm = {
    status: CaseStatusFilter;
    due: CaseDueFilter;
    payment: string;
    search: string;
};

type CaseSummary = {
    total: number;
    active: number;
    overdue: number;
    due_soon: number;
};

type Capabilities = {
    create: boolean;
    view: boolean;
    edit: boolean;
    deactivate: boolean;
};

type Props = {
    casos: Pagination;
    summary: CaseSummary;
    filters: CaseFilters;
    capabilities: Capabilities;
    formasPagamento: PaymentOption[];
};

const emptyValue = '-';
const perPageStorageKey = 'admin.cases.per_page';
const perPageOptions = [10, 15, 25, 50, 100] as const;
const defaultFilters: CaseFilterForm = {
    status: 'active',
    due: 'all',
    payment: 'all',
    search: '',
};

export default function CaseList({
    casos,
    filters,
    capabilities,
    formasPagamento,
}: Props) {
    const normalizedFilters = useMemo(
        () => normalizeFilters(filters),
        [filters],
    );
    const [filterDraft, setFilterDraft] = useState<CaseFilterForm>(() =>
        filtersToForm(normalizedFilters),
    );
    const [searchDraft, setSearchDraft] = useState(
        normalizedFilters.search ?? '',
    );
    const [filtersOpen, setFiltersOpen] = useState(false);
    const [isNavigating, setIsNavigating] = useState(false);
    const [caseToDeactivate, setCaseToDeactivate] =
        useState<ClinicalCase | null>(null);
    const [deactivatingId, setDeactivatingId] = useState<string | null>(null);
    const [selectedIds, setSelectedIds] = useState<string[]>([]);
    const [previewCase, setPreviewCase] = useState<ClinicalCase | null>(null);
    const [bulkAction, setBulkAction] = useState<
        'activate' | 'deactivate' | null
    >(null);
    const [bulkProcessing, setBulkProcessing] = useState(false);

    const lastPage = Math.max(1, Math.ceil(casos.total / casos.per_page));
    const activeFilterCount = countActiveFilters(
        normalizedFilters,
        formasPagamento,
    );
    const hasActiveFilters = activeFilterCount > 0;
    const firstItem =
        casos.total === 0 ? 0 : (casos.current_page - 1) * casos.per_page + 1;
    const lastItem = casos.total === 0 ? 0 : firstItem + casos.data.length - 1;
    const pageNumbers = useMemo(
        () => getVisiblePages(casos.current_page, lastPage),
        [casos.current_page, lastPage],
    );
    const searchTerm = searchDraft.trim();
    const normalizedSearch = normalizedFilters.search ?? '';
    const canSearch = searchTerm === '' || searchTerm.length >= 2;
    const visibleIds = useMemo(
        () => casos.data.map((clinicalCase) => clinicalCase.id),
        [casos.data],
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

        if (storedPerPage !== null && storedPerPage !== casos.per_page) {
            visitList({
                ...filtersToQuery(filtersToForm(normalizedFilters)),
                per_page: storedPerPage,
            });
        }
        // Preference should only be applied on the first client render.
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, []);

    useEffect(() => {
        if (searchTerm === normalizedSearch || !canSearch) {
            return;
        }

        const timeoutId = window.setTimeout(() => {
            visitList(
                withPerPage(
                    filtersToQuery({
                        ...filtersToForm(normalizedFilters),
                        search: searchTerm,
                    }),
                    casos.per_page,
                ),
            );
        }, 450);

        return () => window.clearTimeout(timeoutId);
    }, [
        canSearch,
        casos.per_page,
        normalizedFilters,
        normalizedSearch,
        searchTerm,
    ]);

    function visitList(params: Record<string, string | number> = {}) {
        router.get('/admin/cases', params, {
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

    function listQuery(filterValues: CaseFilterForm) {
        return withPerPage(filtersToQuery(filterValues), casos.per_page);
    }

    function toggleVisibleSelection(checked: boolean) {
        setSelectedIds((current) => {
            if (!checked) {
                return current.filter((id) => !visibleIds.includes(id));
            }

            return Array.from(new Set([...current, ...visibleIds]));
        });
    }

    function toggleCaseSelection(id: string, checked: boolean) {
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
            '/admin/cases/bulk-status',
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
                            ? 'Casos ativados com sucesso.'
                            : 'Casos desativados com sucesso.',
                    );
                    setSelectedIds([]);
                    setBulkAction(null);
                },
                onError: () =>
                    toast.error('Nao foi possivel concluir a acao em massa.'),
                onFinish: () => setBulkProcessing(false),
            },
        );
    }

    function activateCase(clinicalCase: ClinicalCase) {
        router.post(
            '/admin/cases/bulk-status',
            {
                action: 'activate',
                ids: [clinicalCase.id],
            },
            {
                preserveScroll: true,
                onSuccess: () => toast.success('Caso ativado com sucesso.'),
                onError: () => toast.error('Nao foi possivel ativar o caso.'),
            },
        );
    }

    function handleDeactivate() {
        if (caseToDeactivate === null) {
            return;
        }

        router.post(
            `/admin/cases/${caseToDeactivate.id}/deactivate`,
            {},
            {
                preserveScroll: true,
                onStart: () => setDeactivatingId(caseToDeactivate.id),
                onSuccess: () => {
                    toast.success('Caso desativado com sucesso.');
                    setCaseToDeactivate(null);
                },
                onError: () =>
                    toast.error('Nao foi possivel desativar o caso.'),
                onFinish: () => setDeactivatingId(null),
            },
        );
    }

    return (
        <>
            <Head title="Casos Clinicos" />

            <TooltipProvider>
                <div className="mx-auto flex w-full max-w-7xl flex-1 flex-col gap-4 p-4 sm:p-5 lg:p-6">
                    <div className="flex flex-col gap-2">
                        <Heading
                            title="Casos Clinicos"
                            description="Acompanhe tratamentos, responsaveis, prazos e situacao dos casos."
                        />
                    </div>

                    <div className="grid gap-3 lg:grid-cols-[minmax(0,1fr)_auto] lg:items-start">
                        <CaseSearchField
                            value={searchDraft}
                            canSearch={canSearch}
                            processing={isNavigating}
                            onChange={setSearchDraft}
                            onClear={clearSearch}
                        />
                        <div className="flex flex-wrap items-center gap-2 lg:flex-nowrap lg:justify-end">
                            <CaseFiltersToolbar
                                filters={filterDraft}
                                payments={formasPagamento}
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
                            {capabilities.create && (
                                <Button asChild>
                                    <Link href="/admin/cases/create">
                                        <Plus className="mr-2 h-4 w-4" />
                                        Novo caso
                                    </Link>
                                </Button>
                            )}
                        </div>
                    </div>

                    <ListSummary
                        filters={normalizedFilters}
                        payments={formasPagamento}
                        hasActiveFilters={hasActiveFilters}
                        total={casos.total}
                        firstItem={firstItem}
                        lastItem={lastItem}
                        perPage={casos.per_page}
                        processing={isNavigating}
                        onPerPageChange={handlePerPageChange}
                    />

                    <BulkActionsBar
                        selectedCount={selectedIds.length}
                        canChangeStatus={capabilities.deactivate}
                        processing={bulkProcessing}
                        onAskActivate={() => setBulkAction('activate')}
                        onAskDeactivate={() => setBulkAction('deactivate')}
                        onClear={() => setSelectedIds([])}
                        onExport={(format) => handleExport(format, selectedIds)}
                    />

                    <CaseTable
                        cases={casos.data}
                        capabilities={capabilities}
                        hasActiveFilters={hasActiveFilters}
                        deactivatingId={deactivatingId}
                        loading={isNavigating}
                        perPage={casos.per_page}
                        selectedIds={selectedIds}
                        allVisibleSelected={allVisibleSelected}
                        someVisibleSelected={someVisibleSelected}
                        onToggleAllVisible={toggleVisibleSelection}
                        onToggleSelected={toggleCaseSelection}
                        onOpenPreview={setPreviewCase}
                        onAskDeactivate={setCaseToDeactivate}
                    />

                    <CaseMobileList
                        cases={casos.data}
                        capabilities={capabilities}
                        hasActiveFilters={hasActiveFilters}
                        deactivatingId={deactivatingId}
                        loading={isNavigating}
                        selectedIds={selectedIds}
                        onToggleSelected={toggleCaseSelection}
                        onOpenPreview={setPreviewCase}
                        onAskDeactivate={setCaseToDeactivate}
                    />

                    <PaginationControls
                        currentPage={casos.current_page}
                        lastPage={lastPage}
                        pageNumbers={pageNumbers}
                        disabled={isNavigating}
                        onPageChange={handlePageChange}
                    />
                </div>

                <DeactivateCaseDialog
                    clinicalCase={caseToDeactivate}
                    processing={deactivatingId !== null}
                    onOpenChange={(open) => {
                        if (!open) {
                            setCaseToDeactivate(null);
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
                <CasePreviewSheet
                    clinicalCase={previewCase}
                    capabilities={capabilities}
                    processing={previewCase?.id === deactivatingId}
                    onOpenChange={(open) => {
                        if (!open) {
                            setPreviewCase(null);
                        }
                    }}
                    onAskDeactivate={setCaseToDeactivate}
                    onActivate={activateCase}
                />
            </TooltipProvider>
        </>
    );
}

function CaseSearchField({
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
                    id="case-search"
                    value={value}
                    onChange={(event) => onChange(event.target.value)}
                    className="h-11 pr-10 pl-9 text-base"
                    placeholder="Buscar casos por tratamento, nota fiscal, paciente ou dentista."
                    aria-describedby={
                        showMinimumMessage ? 'case-search-help' : undefined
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
                <p id="case-search-help" className="text-xs text-destructive">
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
                <Button variant="outline" disabled={disabled}>
                    <Download className="h-4 w-4" />
                    Exportar
                </Button>
            </DropdownMenuTrigger>
            <DropdownMenuContent align="end">
                <DropdownMenuLabel>Exportar listagem</DropdownMenuLabel>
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

function CaseFiltersToolbar({
    filters,
    payments,
    activeFilterCount,
    hasActiveFilters,
    open,
    processing,
    onOpenChange,
    onFilterChange,
    onApply,
    onClear,
}: {
    filters: CaseFilterForm;
    payments: PaymentOption[];
    activeFilterCount: number;
    hasActiveFilters: boolean;
    open: boolean;
    processing: boolean;
    onOpenChange: (open: boolean) => void;
    onFilterChange: (filters: CaseFilterForm) => void;
    onApply: (event?: FormEvent) => void;
    onClear: () => void;
}) {
    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <Button
                type="button"
                variant={hasActiveFilters ? 'default' : 'outline'}
                disabled={processing}
                onClick={() => onOpenChange(true)}
            >
                <SlidersHorizontal className="h-4 w-4" />
                Filtros
                {activeFilterCount > 0 && (
                    <Badge variant="secondary" className="ml-1">
                        {activeFilterCount}
                    </Badge>
                )}
            </Button>
            <DialogContent>
                <form onSubmit={onApply}>
                    <DialogHeader>
                        <DialogTitle>Filtrar casos</DialogTitle>
                        <DialogDescription>
                            Refine a listagem por status, prazo ou pagamento.
                        </DialogDescription>
                    </DialogHeader>
                    <div className="grid gap-4 py-4">
                        <FilterSelect
                            label="Status"
                            value={filters.status}
                            onChange={(value) =>
                                onFilterChange({
                                    ...filters,
                                    status: value as CaseStatusFilter,
                                })
                            }
                            options={[
                                ['active', 'Ativos'],
                                ['all', 'Todos'],
                                ['inactive', 'Inativos'],
                            ]}
                        />
                        <FilterSelect
                            label="Prazo"
                            value={filters.due}
                            onChange={(value) =>
                                onFilterChange({
                                    ...filters,
                                    due: value as CaseDueFilter,
                                })
                            }
                            options={[
                                ['all', 'Todos'],
                                ['overdue', 'Atrasados'],
                                ['upcoming', 'Proximos 7 dias'],
                                ['no_date', 'Sem prazo'],
                            ]}
                        />
                        <FilterSelect
                            label="Pagamento"
                            value={filters.payment}
                            onChange={(value) =>
                                onFilterChange({
                                    ...filters,
                                    payment: value,
                                })
                            }
                            options={[
                                ['all', 'Todos'],
                                ...payments.map((payment) => [
                                    payment.value,
                                    payment.label,
                                ]),
                            ]}
                        />
                    </div>
                    <DialogFooter>
                        <Button
                            type="button"
                            variant="ghost"
                            onClick={onClear}
                            disabled={!hasActiveFilters && !processing}
                        >
                            Limpar
                        </Button>
                        <DialogClose asChild>
                            <Button type="button" variant="outline">
                                Cancelar
                            </Button>
                        </DialogClose>
                        <Button type="submit" disabled={processing}>
                            Aplicar filtros
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    );
}

function FilterSelect({
    label,
    value,
    options,
    onChange,
}: {
    label: string;
    value: string;
    options: Array<string[]>;
    onChange: (value: string) => void;
}) {
    return (
        <label className="grid gap-2 text-sm font-medium">
            {label}
            <Select value={value} onValueChange={onChange}>
                <SelectTrigger>
                    <SelectValue />
                </SelectTrigger>
                <SelectContent>
                    {options.map(([optionValue, optionLabel]) => (
                        <SelectItem key={optionValue} value={optionValue}>
                            {optionLabel}
                        </SelectItem>
                    ))}
                </SelectContent>
            </Select>
        </label>
    );
}

function ListSummary({
    filters,
    payments,
    hasActiveFilters,
    total,
    firstItem,
    lastItem,
    perPage,
    processing,
    onPerPageChange,
}: {
    filters: CaseFilters;
    payments: PaymentOption[];
    hasActiveFilters: boolean;
    total: number;
    firstItem: number;
    lastItem: number;
    perPage: number;
    processing: boolean;
    onPerPageChange: (value: string) => void;
}) {
    return (
        <div className="flex flex-col gap-3 rounded-lg border px-4 py-3 md:flex-row md:items-center md:justify-between">
            <div className="grid gap-2">
                <p className="text-sm font-medium">
                    {total === 0
                        ? 'Nenhum caso para exibir'
                        : `Mostrando ${firstItem}-${lastItem} de ${formatNumber(total)} casos`}
                </p>
                {hasActiveFilters && (
                    <div className="flex flex-wrap gap-1.5">
                        {activeFilterLabels(filters, payments).map((label) => (
                            <Badge key={label} variant="outline">
                                {label}
                            </Badge>
                        ))}
                    </div>
                )}
            </div>
            <div className="flex items-center gap-2">
                <span className="text-sm text-muted-foreground">
                    Por pagina
                </span>
                <Select
                    value={String(perPage)}
                    onValueChange={onPerPageChange}
                    disabled={processing}
                >
                    <SelectTrigger className="w-24">
                        <SelectValue />
                    </SelectTrigger>
                    <SelectContent>
                        {perPageOptions.map((value) => (
                            <SelectItem key={value} value={String(value)}>
                                {value}
                            </SelectItem>
                        ))}
                    </SelectContent>
                </Select>
            </div>
        </div>
    );
}

function BulkActionsBar({
    selectedCount,
    canChangeStatus,
    processing,
    onAskActivate,
    onAskDeactivate,
    onClear,
    onExport,
}: {
    selectedCount: number;
    canChangeStatus: boolean;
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
        <div className="flex flex-col gap-3 rounded-lg border bg-muted/40 px-4 py-3 sm:flex-row sm:items-center sm:justify-between">
            <p className="text-sm font-medium">
                {selectedCount} caso(s) selecionado(s)
            </p>
            <div className="flex flex-wrap gap-2">
                <DropdownMenu>
                    <DropdownMenuTrigger asChild>
                        <Button variant="outline" size="sm">
                            <Download className="h-4 w-4" />
                            Exportar selecao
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
                {canChangeStatus && (
                    <>
                        <Button
                            size="sm"
                            variant="outline"
                            disabled={processing}
                            onClick={onAskActivate}
                        >
                            Ativar
                        </Button>
                        <Button
                            size="sm"
                            variant="destructive"
                            disabled={processing}
                            onClick={onAskDeactivate}
                        >
                            Desativar
                        </Button>
                    </>
                )}
                <Button
                    size="sm"
                    variant="ghost"
                    disabled={processing}
                    onClick={onClear}
                >
                    Limpar selecao
                </Button>
            </div>
        </div>
    );
}

function CaseTable({
    cases,
    capabilities,
    hasActiveFilters,
    deactivatingId,
    loading,
    perPage,
    selectedIds,
    allVisibleSelected,
    someVisibleSelected,
    onToggleAllVisible,
    onToggleSelected,
    onOpenPreview,
    onAskDeactivate,
}: {
    cases: ClinicalCase[];
    capabilities: Capabilities;
    hasActiveFilters: boolean;
    deactivatingId: string | null;
    loading: boolean;
    perPage: number;
    selectedIds: string[];
    allVisibleSelected: boolean;
    someVisibleSelected: boolean;
    onToggleAllVisible: (checked: boolean) => void;
    onToggleSelected: (id: string, checked: boolean) => void;
    onOpenPreview: (clinicalCase: ClinicalCase) => void;
    onAskDeactivate: (clinicalCase: ClinicalCase) => void;
}) {
    const tableScrollRef = useRef<HTMLDivElement | null>(null);
    const fixedScrollRef = useRef<HTMLDivElement | null>(null);
    const tableMinWidth = 1180;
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
    }, [cases.length, loading, perPage]);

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
        clinicalCase: ClinicalCase,
    ) {
        if (event.target !== event.currentTarget) {
            return;
        }

        if (event.key === 'Enter' || event.key === ' ') {
            event.preventDefault();
            onOpenPreview(clinicalCase);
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
                    className="min-w-[1180px]"
                    style={{ minWidth: tableMinWidth }}
                >
                    <TableHeader className="bg-[#FAFAFA] [&_th]:bg-[#FAFAFA] [&_th]:text-[13px] [&_th]:font-semibold [&_th]:tracking-normal [&_th]:uppercase">
                        <TableRow>
                            <TableHead className="w-12">
                                <Checkbox
                                    aria-label="Selecionar casos visiveis"
                                    checked={
                                        allVisibleSelected ||
                                        (someVisibleSelected && 'indeterminate')
                                    }
                                    onCheckedChange={(checked) =>
                                        onToggleAllVisible(checked === true)
                                    }
                                />
                            </TableHead>
                            <TableHead className="min-w-64">
                                Tratamento
                            </TableHead>
                            <TableHead className="min-w-44">Paciente</TableHead>
                            <TableHead className="min-w-44">Dentista</TableHead>
                            <TableHead className="min-w-32">Entrega</TableHead>
                            <TableHead className="min-w-32">Valor</TableHead>
                            <TableHead className="min-w-28">Status</TableHead>
                            <TableHead className="sticky right-0 z-10 w-20 bg-[#FAFAFA] text-right shadow-[-12px_0_12px_-12px_hsl(var(--border))]">
                                Acoes
                            </TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        {loading ? (
                            <TableSkeleton rows={Math.min(perPage, 8)} />
                        ) : cases.length === 0 ? (
                            <TableEmptyState
                                hasActiveFilters={hasActiveFilters}
                            />
                        ) : (
                            cases.map((clinicalCase) => (
                                <TableRow
                                    key={clinicalCase.id}
                                    tabIndex={0}
                                    role="button"
                                    aria-label={`Abrir previa de ${clinicalCase.tratamento}`}
                                    className="group relative cursor-pointer border-l-2 border-l-transparent transition-[background-color,box-shadow,border-color] odd:bg-white even:bg-[#fcfcfc] hover:z-[1] hover:border-l-primary hover:bg-[#fafafa] hover:shadow-[0_8px_24px_-20px_rgba(15,23,42,0.35)] focus-visible:border-l-primary focus-visible:bg-[#fafafa] focus-visible:shadow-[0_8px_24px_-20px_rgba(15,23,42,0.35)] focus-visible:outline-none"
                                    onClick={() => onOpenPreview(clinicalCase)}
                                    onKeyDown={(event) =>
                                        handleRowKeyDown(event, clinicalCase)
                                    }
                                >
                                    <TableCell
                                        onClick={(event) =>
                                            event.stopPropagation()
                                        }
                                    >
                                        <Checkbox
                                            aria-label={`Selecionar ${clinicalCase.tratamento}`}
                                            checked={selectedIds.includes(
                                                clinicalCase.id,
                                            )}
                                            onCheckedChange={(checked) =>
                                                onToggleSelected(
                                                    clinicalCase.id,
                                                    checked === true,
                                                )
                                            }
                                        />
                                    </TableCell>
                                    <TableCell className="max-w-72">
                                        <div className="grid gap-1">
                                            <span className="truncate text-[14px] leading-tight font-semibold text-foreground">
                                                {clinicalCase.tratamento}
                                            </span>
                                            <CasePendingChips
                                                clinicalCase={clinicalCase}
                                            />
                                        </div>
                                    </TableCell>
                                    <TableCell>
                                        {clinicalCase.paciente_nome ??
                                            emptyValue}
                                    </TableCell>
                                    <TableCell>
                                        {clinicalCase.dentista_nome ??
                                            emptyValue}
                                    </TableCell>
                                    <TableCell>
                                        {formatDate(
                                            clinicalCase.prazo_de_entrega,
                                        )}
                                    </TableCell>
                                    <TableCell>
                                        {formatCurrency(clinicalCase.valor)}
                                    </TableCell>
                                    <TableCell>
                                        <CaseStatus
                                            active={clinicalCase.active}
                                        />
                                    </TableCell>
                                    <TableCell
                                        className="sticky right-0 bg-inherit text-right shadow-[-12px_0_12px_-12px_hsl(var(--border))] transition-colors group-hover:bg-[#fafafa] group-focus-visible:bg-[#fafafa]"
                                        onClick={(event) =>
                                            event.stopPropagation()
                                        }
                                    >
                                        <RowActions
                                            clinicalCase={clinicalCase}
                                            capabilities={capabilities}
                                            deactivating={
                                                deactivatingId ===
                                                clinicalCase.id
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
                        aria-label="Rolagem horizontal da tabela de casos"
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

function TableSkeleton({ rows }: { rows: number }) {
    return Array.from({ length: rows }).map((_, index) => (
        <TableRow key={index}>
            {Array.from({ length: 8 }).map((__, cellIndex) => (
                <TableCell key={cellIndex}>
                    <Skeleton className="h-5 w-full" />
                </TableCell>
            ))}
        </TableRow>
    ));
}

function TableEmptyState({ hasActiveFilters }: { hasActiveFilters: boolean }) {
    return (
        <TableRow>
            <TableCell colSpan={8}>
                <div className="grid gap-1 py-12 text-center">
                    <p className="font-medium">Nenhum caso encontrado</p>
                    <p className="text-sm text-muted-foreground">
                        {hasActiveFilters
                            ? 'Revise os filtros aplicados.'
                            : 'Crie o primeiro caso para iniciar o acompanhamento.'}
                    </p>
                </div>
            </TableCell>
        </TableRow>
    );
}

function CaseMobileList({
    cases,
    capabilities,
    hasActiveFilters,
    deactivatingId,
    loading,
    selectedIds,
    onToggleSelected,
    onOpenPreview,
    onAskDeactivate,
}: {
    cases: ClinicalCase[];
    capabilities: Capabilities;
    hasActiveFilters: boolean;
    deactivatingId: string | null;
    loading: boolean;
    selectedIds: string[];
    onToggleSelected: (id: string, checked: boolean) => void;
    onOpenPreview: (clinicalCase: ClinicalCase) => void;
    onAskDeactivate: (clinicalCase: ClinicalCase) => void;
}) {
    if (loading) {
        return (
            <div className="grid gap-3 md:hidden">
                {Array.from({ length: 4 }).map((_, index) => (
                    <Skeleton key={index} className="h-36 rounded-lg" />
                ))}
            </div>
        );
    }

    if (cases.length === 0) {
        return (
            <div className="rounded-lg border py-12 text-center md:hidden">
                <p className="font-medium">Nenhum caso encontrado</p>
                <p className="text-sm text-muted-foreground">
                    {hasActiveFilters
                        ? 'Revise os filtros aplicados.'
                        : 'Crie o primeiro caso para iniciar o acompanhamento.'}
                </p>
            </div>
        );
    }

    return (
        <div className="grid gap-3 md:hidden">
            {cases.map((clinicalCase) => (
                <div
                    key={clinicalCase.id}
                    role="button"
                    tabIndex={0}
                    className="grid cursor-pointer gap-3 rounded-lg border p-4 text-left"
                    onClick={() => onOpenPreview(clinicalCase)}
                    onKeyDown={(event) => {
                        if (event.key === 'Enter' || event.key === ' ') {
                            event.preventDefault();
                            onOpenPreview(clinicalCase);
                        }
                    }}
                >
                    <div className="flex items-start justify-between gap-3">
                        <div className="grid min-w-0 gap-1">
                            <p className="truncate font-medium">
                                {clinicalCase.tratamento}
                            </p>
                            <p className="text-sm text-muted-foreground">
                                {clinicalCase.paciente_nome ?? emptyValue}
                            </p>
                        </div>
                        <span onClick={(event) => event.stopPropagation()}>
                            <Checkbox
                                aria-label={`Selecionar ${clinicalCase.tratamento}`}
                                checked={selectedIds.includes(clinicalCase.id)}
                                onCheckedChange={(checked) =>
                                    onToggleSelected(
                                        clinicalCase.id,
                                        checked === true,
                                    )
                                }
                            />
                        </span>
                    </div>
                    <div className="grid gap-1 text-sm">
                        <span>
                            Dentista: {clinicalCase.dentista_nome ?? emptyValue}
                        </span>
                        <span>
                            Entrega: {formatDate(clinicalCase.prazo_de_entrega)}
                        </span>
                        <span>Valor: {formatCurrency(clinicalCase.valor)}</span>
                    </div>
                    <div className="flex flex-wrap items-center justify-between gap-2">
                        <div className="flex flex-wrap gap-1.5">
                            <CaseStatus active={clinicalCase.active} />
                            <CasePendingChips clinicalCase={clinicalCase} />
                        </div>
                        <span onClick={(event) => event.stopPropagation()}>
                            <MobileRowActions
                                clinicalCase={clinicalCase}
                                capabilities={capabilities}
                                deactivating={
                                    deactivatingId === clinicalCase.id
                                }
                                onAskDeactivate={onAskDeactivate}
                            />
                        </span>
                    </div>
                </div>
            ))}
        </div>
    );
}

function RowActions({
    clinicalCase,
    capabilities,
    deactivating,
    onAskDeactivate,
}: {
    clinicalCase: ClinicalCase;
    capabilities: Capabilities;
    deactivating: boolean;
    onAskDeactivate: (clinicalCase: ClinicalCase) => void;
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
                        aria-label={`Mais acoes para ${clinicalCase.tratamento}`}
                    >
                        <MoreVertical className="h-4 w-4" />
                    </Button>
                </DropdownMenuTrigger>
                <DropdownMenuContent
                    align="end"
                    onMouseEnter={openMenu}
                    onMouseLeave={queueCloseMenu}
                >
                    {capabilities.view && (
                        <DropdownMenuItem asChild>
                            <Link href={`/admin/cases/${clinicalCase.id}`}>
                                <Eye className="h-4 w-4" />
                                Ver detalhes
                            </Link>
                        </DropdownMenuItem>
                    )}
                    {capabilities.edit && clinicalCase.active && (
                        <DropdownMenuItem asChild>
                            <Link href={`/admin/cases/${clinicalCase.id}/edit`}>
                                <Pencil className="h-4 w-4" />
                                Editar
                            </Link>
                        </DropdownMenuItem>
                    )}
                    {capabilities.deactivate && clinicalCase.active && (
                        <DropdownMenuItem
                            className="text-destructive focus:text-destructive"
                            disabled={deactivating}
                            onClick={() => onAskDeactivate(clinicalCase)}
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
    clinicalCase,
    capabilities,
    deactivating,
    onAskDeactivate,
}: {
    clinicalCase: ClinicalCase;
    capabilities: Capabilities;
    deactivating: boolean;
    onAskDeactivate: (clinicalCase: ClinicalCase) => void;
}) {
    return (
        <div className="flex flex-wrap items-center justify-end gap-1">
            {capabilities.view && (
                <Button asChild variant="ghost" size="sm">
                    <Link href={`/admin/cases/${clinicalCase.id}`}>Ver</Link>
                </Button>
            )}
            {capabilities.edit && clinicalCase.active && (
                <Button asChild variant="ghost" size="sm">
                    <Link href={`/admin/cases/${clinicalCase.id}/edit`}>
                        <Pencil className="h-4 w-4" />
                        Editar
                    </Link>
                </Button>
            )}
            {capabilities.deactivate && clinicalCase.active && (
                <Button
                    type="button"
                    variant="ghost"
                    size="sm"
                    className="text-destructive hover:text-destructive"
                    disabled={deactivating}
                    onClick={() => onAskDeactivate(clinicalCase)}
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

function CaseStatus({ active }: { active: boolean }) {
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

function CasePendingChips({ clinicalCase }: { clinicalCase: ClinicalCase }) {
    const chips = casePendingChips(clinicalCase);

    if (chips.length === 0) {
        return null;
    }

    return (
        <div className="flex flex-wrap gap-1.5">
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
                                <span aria-hidden="true">! </span>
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

function CasePreviewSheet({
    clinicalCase,
    capabilities,
    processing,
    onOpenChange,
    onAskDeactivate,
    onActivate,
}: {
    clinicalCase: ClinicalCase | null;
    capabilities: Capabilities;
    processing: boolean;
    onOpenChange: (open: boolean) => void;
    onAskDeactivate: (clinicalCase: ClinicalCase) => void;
    onActivate: (clinicalCase: ClinicalCase) => void;
}) {
    return (
        <Sheet open={clinicalCase !== null} onOpenChange={onOpenChange}>
            <SheetContent className="w-full overflow-y-auto sm:max-w-lg">
                <SheetHeader>
                    <SheetTitle>
                        {clinicalCase?.tratamento ?? 'Caso clinico'}
                    </SheetTitle>
                    <SheetDescription>
                        Previa rapida do caso clinico.
                    </SheetDescription>
                </SheetHeader>

                {clinicalCase && (
                    <div className="grid gap-5 px-4">
                        <div className="flex flex-wrap items-center gap-2">
                            <CaseStatus active={clinicalCase.active} />
                            <CasePendingChips clinicalCase={clinicalCase} />
                        </div>

                        <dl className="grid gap-4 text-sm">
                            <PreviewField
                                label="Paciente"
                                value={clinicalCase.paciente_nome ?? emptyValue}
                            />
                            <PreviewField
                                label="Dentista"
                                value={clinicalCase.dentista_nome ?? emptyValue}
                            />
                            <PreviewField
                                label="Valor"
                                value={formatCurrency(clinicalCase.valor)}
                            />
                            <PreviewField
                                label="Forma de pagamento"
                                value={clinicalCase.forma_de_pagamento_label}
                            />
                            <PreviewField
                                label="Prazo de entrega"
                                value={formatDate(
                                    clinicalCase.prazo_de_entrega,
                                )}
                            />
                            <PreviewField
                                label="Nota fiscal"
                                value={clinicalCase.nota_fiscal ?? emptyValue}
                            />
                            <PreviewField
                                label="Observacoes"
                                value={clinicalCase.observacoes ?? emptyValue}
                            />
                            <PreviewField
                                label="Cadastro"
                                value={formatDateTime(clinicalCase.created_at)}
                            />
                            <PreviewField
                                label="Atualizacao"
                                value={formatDateTime(clinicalCase.updated_at)}
                            />
                        </dl>
                    </div>
                )}

                {clinicalCase && (
                    <SheetFooter>
                        <div className="grid gap-2 sm:grid-cols-2">
                            {capabilities.view && (
                                <Button asChild variant="outline">
                                    <Link
                                        href={`/admin/cases/${clinicalCase.id}`}
                                    >
                                        <Eye className="h-4 w-4" />
                                        Ver detalhes
                                    </Link>
                                </Button>
                            )}
                            {capabilities.edit && clinicalCase.active && (
                                <Button asChild variant="outline">
                                    <Link
                                        href={`/admin/cases/${clinicalCase.id}/edit`}
                                    >
                                        <Pencil className="h-4 w-4" />
                                        Editar
                                    </Link>
                                </Button>
                            )}
                        </div>
                        {capabilities.deactivate &&
                            (clinicalCase.active ? (
                                <Button
                                    type="button"
                                    variant="destructive"
                                    disabled={processing}
                                    onClick={() =>
                                        onAskDeactivate(clinicalCase)
                                    }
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
                                    onClick={() => onActivate(clinicalCase)}
                                >
                                    <CheckCircle2 className="h-4 w-4" />
                                    Ativar
                                </Button>
                            ))}
                    </SheetFooter>
                )}
            </SheetContent>
        </Sheet>
    );
}

function PreviewField({ label, value }: { label: string; value: string }) {
    return (
        <div>
            <dt className="text-xs font-medium text-muted-foreground">
                {label}
            </dt>
            <dd className="mt-1 break-words">{value}</dd>
        </div>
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
            aria-label="Paginacao de casos"
            className="flex flex-wrap items-center justify-end gap-2"
        >
            <PaginationButton
                label="Primeira pagina"
                disabled={disabled || currentPage <= 1}
                onClick={() => onPageChange(1)}
            >
                <ChevronsLeft className="h-4 w-4" />
            </PaginationButton>
            <PaginationButton
                label="Pagina anterior"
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
                label="Proxima pagina"
                disabled={disabled || currentPage >= lastPage}
                onClick={() => onPageChange(currentPage + 1)}
            >
                <ChevronRight className="h-4 w-4" />
            </PaginationButton>
            <PaginationButton
                label="Ultima pagina"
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

function DeactivateCaseDialog({
    clinicalCase,
    processing,
    onOpenChange,
    onConfirm,
}: {
    clinicalCase: ClinicalCase | null;
    processing: boolean;
    onOpenChange: (open: boolean) => void;
    onConfirm: () => void;
}) {
    return (
        <Dialog open={clinicalCase !== null} onOpenChange={onOpenChange}>
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>Desativar caso clinico?</DialogTitle>
                    <DialogDescription>
                        {clinicalCase
                            ? `O caso ${clinicalCase.tratamento} e suas etapas ficarao inativos.`
                            : 'Confirme a desativacao do caso selecionado.'}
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
                        Desativar caso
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
                            ? 'Ativar casos selecionados?'
                            : 'Desativar casos selecionados?'}
                    </DialogTitle>
                    <DialogDescription>
                        Esta acao afetara {selectedCount} caso(s)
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
                        {activating ? 'Ativar casos' : 'Desativar casos'}
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    );
}

function normalizeFilters(filters: CaseFilters): CaseFilters {
    return {
        status: filters.status ?? 'active',
        due: filters.due ?? 'all',
        payment: filters.payment ?? null,
        search: filters.search ?? null,
    };
}

function filtersToForm(filters: CaseFilters): CaseFilterForm {
    return {
        status: filters.status,
        due: filters.due,
        payment: filters.payment ?? 'all',
        search: filters.search ?? '',
    };
}

function filtersToQuery(filters: CaseFilterForm) {
    const query: Record<string, string> = {};
    const search = filters.search.trim();

    if (filters.status !== defaultFilters.status) {
        query.status = filters.status;
    }

    if (filters.due !== defaultFilters.due) {
        query.due = filters.due;
    }

    if (filters.payment !== defaultFilters.payment) {
        query.payment = filters.payment;
    }

    if (search !== '') {
        query.search = search;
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
    filters: CaseFilterForm,
    ids: string[] | null,
) {
    const params = new URLSearchParams({
        ...filtersToQuery(filters),
        format,
    });

    ids?.forEach((id) => params.append('ids[]', id));

    return `/admin/cases/export?${params.toString()}`;
}

function readStoredPerPage() {
    const value = window.localStorage.getItem(perPageStorageKey);
    const perPage = Number(value);

    if (perPageOptions.includes(perPage as (typeof perPageOptions)[number])) {
        return perPage;
    }

    return null;
}

function casePendingChips(clinicalCase: ClinicalCase) {
    const chips: Array<{
        label: string;
        description: string;
        tone?: 'warning';
    }> = [];

    if (isOverdue(clinicalCase)) {
        chips.push({
            label: 'Atrasado',
            description: 'O prazo de entrega esta vencido.',
            tone: 'warning',
        });
    }

    if (!clinicalCase.nota_fiscal) {
        chips.push({
            label: 'Sem nota fiscal',
            description: 'O caso nao possui nota fiscal informada.',
        });
    }

    if (!clinicalCase.paciente_nome) {
        chips.push({
            label: 'Sem paciente',
            description: 'O paciente vinculado nao foi encontrado.',
            tone: 'warning',
        });
    }

    if (!clinicalCase.dentista_nome) {
        chips.push({
            label: 'Sem dentista',
            description: 'O dentista vinculado nao foi encontrado.',
            tone: 'warning',
        });
    }

    if (!clinicalCase.active) {
        chips.push({
            label: 'Inativo',
            description: 'Caso fora da listagem padrao de ativos.',
        });
    }

    return chips.slice(0, 4);
}

function countActiveFilters(
    filters: CaseFilters,
    payments: PaymentOption[],
): number {
    return activeFilterLabels(filters, payments).length;
}

function activeFilterLabels(
    filters: CaseFilters,
    payments: PaymentOption[],
): string[] {
    const labels: string[] = [];

    if (filters.status === 'all') {
        labels.push('Status: todos');
    }

    if (filters.status === 'inactive') {
        labels.push('Status: inativos');
    }

    if (filters.due === 'overdue') {
        labels.push('Prazo: atrasados');
    }

    if (filters.due === 'upcoming') {
        labels.push('Prazo: proximos 7 dias');
    }

    if (filters.due === 'no_date') {
        labels.push('Prazo: sem prazo');
    }

    if (filters.payment !== null) {
        labels.push(
            `Pagamento: ${
                payments.find((payment) => payment.value === filters.payment)
                    ?.label ?? filters.payment
            }`,
        );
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

function isOverdue(clinicalCase: ClinicalCase) {
    return clinicalCase.active && clinicalCase.prazo_de_entrega < todayIso();
}

function todayIso() {
    return new Date().toISOString().slice(0, 10);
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

    const parsed = new Date(dateTime);

    if (!Number.isNaN(parsed.getTime())) {
        return new Intl.DateTimeFormat('pt-BR', {
            dateStyle: 'short',
            timeStyle: 'short',
        }).format(parsed);
    }

    return dateTime;
}

function formatCurrency(value: string) {
    return new Intl.NumberFormat('pt-BR', {
        style: 'currency',
        currency: 'BRL',
    }).format(Number(value));
}

function formatNumber(value: number) {
    return new Intl.NumberFormat('pt-BR').format(value);
}

CaseList.layout = {
    breadcrumbs: [
        { title: 'Admin', href: '/admin' },
        { title: 'Casos Clinicos', href: '/admin/cases' },
    ],
};
