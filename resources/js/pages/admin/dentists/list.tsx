import { Head, Link, router } from '@inertiajs/react';
import {
    Building2,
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
    ToggleLeft,
    ToggleRight,
    UserRoundX,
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
import type { Dentist } from './types';

type Pagination = {
    data: Dentist[];
    total: number;
    per_page: number;
    current_page: number;
};

type DentistStatusFilter = 'all' | 'active' | 'inactive';
type DentistClinicFilter = 'all' | 'yes' | 'no';

type DentistFilters = {
    status: DentistStatusFilter;
    has_clinic: DentistClinicFilter;
    search: string | null;
};

type DentistFilterForm = {
    status: DentistStatusFilter;
    has_clinic: DentistClinicFilter;
    search: string;
};

type DentistSummary = {
    total: number;
    active: number;
    with_clinic: number;
    missing_email: number;
};

type Props = {
    dentistas: Pagination;
    summary: DentistSummary;
    filters: DentistFilters;
};

const emptyValue = '-';
const perPageStorageKey = 'admin.dentists.per_page';
const perPageOptions = [10, 15, 25, 50, 100] as const;
const defaultFilters: DentistFilterForm = {
    status: 'active',
    has_clinic: 'all',
    search: '',
};

export default function DentistList({ dentistas, filters }: Props) {
    const normalizedFilters = useMemo(
        () => normalizeFilters(filters),
        [filters],
    );
    const [filterDraft, setFilterDraft] = useState<DentistFilterForm>(() =>
        filtersToForm(normalizedFilters),
    );
    const [searchDraft, setSearchDraft] = useState(
        normalizedFilters.search ?? '',
    );
    const [filtersOpen, setFiltersOpen] = useState(false);
    const [isNavigating, setIsNavigating] = useState(false);
    const [dentistToDeactivate, setDentistToDeactivate] =
        useState<Dentist | null>(null);
    const [deactivatingId, setDeactivatingId] = useState<string | null>(null);
    const [selectedIds, setSelectedIds] = useState<string[]>([]);
    const [previewDentist, setPreviewDentist] = useState<Dentist | null>(null);
    const [bulkAction, setBulkAction] = useState<
        'activate' | 'deactivate' | null
    >(null);
    const [bulkProcessing, setBulkProcessing] = useState(false);

    const lastPage = Math.max(
        1,
        Math.ceil(dentistas.total / dentistas.per_page),
    );
    const activeFilterCount = countActiveFilters(normalizedFilters);
    const hasActiveFilters = activeFilterCount > 0;
    const firstItem =
        dentistas.total === 0
            ? 0
            : (dentistas.current_page - 1) * dentistas.per_page + 1;
    const lastItem =
        dentistas.total === 0 ? 0 : firstItem + dentistas.data.length - 1;
    const pageNumbers = useMemo(
        () => getVisiblePages(dentistas.current_page, lastPage),
        [dentistas.current_page, lastPage],
    );
    const normalizedSearch = normalizedFilters.search ?? '';
    const searchTerm = searchDraft.trim();
    const canSearch = searchTerm === '' || searchTerm.length >= 2;
    const visibleIds = useMemo(
        () => dentistas.data.map((dentist) => dentist.id),
        [dentistas.data],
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

        if (storedPerPage !== null && storedPerPage !== dentistas.per_page) {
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
                    dentistas.per_page,
                ),
            );
        }, 450);

        return () => window.clearTimeout(timeoutId);
    }, [
        canSearch,
        dentistas.per_page,
        normalizedFilters,
        normalizedSearch,
        searchTerm,
    ]);

    function visitList(params: Record<string, string | number> = {}) {
        router.get('/admin/dentists', params, {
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

    function listQuery(filters: DentistFilterForm) {
        return withPerPage(filtersToQuery(filters), dentistas.per_page);
    }

    function toggleVisibleSelection(checked: boolean) {
        setSelectedIds((current) => {
            if (!checked) {
                return current.filter((id) => !visibleIds.includes(id));
            }

            return Array.from(new Set([...current, ...visibleIds]));
        });
    }

    function toggleDentistSelection(id: string, checked: boolean) {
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
            '/admin/dentists/bulk-status',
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
                            ? 'Dentistas ativados com sucesso.'
                            : 'Dentistas desativados com sucesso.',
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

    function activateDentist(dentist: Dentist) {
        router.post(
            '/admin/dentists/bulk-status',
            {
                action: 'activate',
                ids: [dentist.id],
            },
            {
                preserveScroll: true,
                onSuccess: () => toast.success('Dentista ativado com sucesso.'),
                onError: () =>
                    toast.error('Nao foi possivel ativar o dentista.'),
            },
        );
    }

    function handleDeactivate() {
        if (dentistToDeactivate === null) {
            return;
        }

        router.post(
            `/admin/dentists/${dentistToDeactivate.id}/deactivate`,
            {},
            {
                preserveScroll: true,
                onStart: () => setDeactivatingId(dentistToDeactivate.id),
                onSuccess: () => {
                    toast.success('Dentista desativado com sucesso.');
                    setDentistToDeactivate(null);
                },
                onError: () =>
                    toast.error('Nao foi possivel desativar o dentista.'),
                onFinish: () => setDeactivatingId(null),
            },
        );
    }

    return (
        <>
            <Head title="Dentistas" />

            <TooltipProvider>
                <div className="mx-auto flex w-full max-w-7xl flex-1 flex-col gap-4 p-4 sm:p-5 lg:p-6">
                    <div className="flex flex-col gap-2">
                        <Heading
                            title="Dentistas"
                            description="Consulte e administre os dentistas cadastrados."
                        />
                    </div>

                    <div className="grid gap-3 lg:grid-cols-[minmax(0,1fr)_auto] lg:items-start">
                        <DentistSearchField
                            value={searchDraft}
                            canSearch={canSearch}
                            processing={isNavigating}
                            onChange={setSearchDraft}
                            onClear={clearSearch}
                        />
                        <div className="flex flex-wrap items-center gap-2 lg:flex-nowrap lg:justify-end">
                            <DentistFiltersToolbar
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
                                <Link href="/admin/dentists/create">
                                    <Plus className="mr-2 h-4 w-4" />
                                    Novo dentista
                                </Link>
                            </Button>
                        </div>
                    </div>

                    <ListSummary
                        filters={normalizedFilters}
                        hasActiveFilters={hasActiveFilters}
                        total={dentistas.total}
                        firstItem={firstItem}
                        lastItem={lastItem}
                        perPage={dentistas.per_page}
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

                    <DentistTable
                        dentists={dentistas.data}
                        hasActiveFilters={hasActiveFilters}
                        deactivatingId={deactivatingId}
                        loading={isNavigating}
                        perPage={dentistas.per_page}
                        selectedIds={selectedIds}
                        allVisibleSelected={allVisibleSelected}
                        someVisibleSelected={someVisibleSelected}
                        onToggleAllVisible={toggleVisibleSelection}
                        onToggleSelected={toggleDentistSelection}
                        onOpenPreview={setPreviewDentist}
                        onAskDeactivate={setDentistToDeactivate}
                    />

                    <DentistMobileList
                        dentists={dentistas.data}
                        hasActiveFilters={hasActiveFilters}
                        deactivatingId={deactivatingId}
                        loading={isNavigating}
                        selectedIds={selectedIds}
                        onToggleSelected={toggleDentistSelection}
                        onOpenPreview={setPreviewDentist}
                        onAskDeactivate={setDentistToDeactivate}
                    />

                    <PaginationControls
                        currentPage={dentistas.current_page}
                        lastPage={lastPage}
                        pageNumbers={pageNumbers}
                        disabled={isNavigating}
                        onPageChange={handlePageChange}
                    />
                </div>

                <DeactivateDentistDialog
                    dentist={dentistToDeactivate}
                    processing={deactivatingId !== null}
                    onOpenChange={(open) => {
                        if (!open) {
                            setDentistToDeactivate(null);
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
                <DentistPreviewSheet
                    dentist={previewDentist}
                    processing={previewDentist?.id === deactivatingId}
                    onOpenChange={(open) => {
                        if (!open) {
                            setPreviewDentist(null);
                        }
                    }}
                    onAskDeactivate={setDentistToDeactivate}
                    onActivate={activateDentist}
                />
            </TooltipProvider>
        </>
    );
}

function DentistSearchField({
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
                    id="dentist-search"
                    value={value}
                    onChange={(event) => onChange(event.target.value)}
                    className="h-11 pr-10 pl-9 text-base"
                    placeholder="Buscar dentistas por nome, CRO, e-mail ou clinica."
                    aria-describedby={
                        showMinimumMessage ? 'dentist-search-help' : undefined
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
                    id="dentist-search-help"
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

function DentistFiltersToolbar({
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
    filters: DentistFilterForm;
    activeFilterCount: number;
    hasActiveFilters: boolean;
    open: boolean;
    processing: boolean;
    onOpenChange: (open: boolean) => void;
    onFilterChange: (filters: DentistFilterForm) => void;
    onApply: (e?: FormEvent) => void;
    onClear: () => void;
}) {
    return (
        <div className="flex flex-wrap items-center justify-end gap-2">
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
                                htmlFor="dentist-status-filter"
                                className="text-sm font-medium"
                            >
                                Status
                            </label>
                            <Select
                                value={filters.status}
                                onValueChange={(value) =>
                                    onFilterChange({
                                        ...filters,
                                        status: value as DentistStatusFilter,
                                    })
                                }
                            >
                                <SelectTrigger
                                    id="dentist-status-filter"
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
                                htmlFor="dentist-clinic-filter"
                                className="text-sm font-medium"
                            >
                                Clinica vinculada
                            </label>
                            <Select
                                value={filters.has_clinic}
                                onValueChange={(value) =>
                                    onFilterChange({
                                        ...filters,
                                        has_clinic:
                                            value as DentistClinicFilter,
                                    })
                                }
                            >
                                <SelectTrigger
                                    id="dentist-clinic-filter"
                                    className="w-full"
                                >
                                    <SelectValue />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem value="all">Todas</SelectItem>
                                    <SelectItem value="yes">Sim</SelectItem>
                                    <SelectItem value="no">Nao</SelectItem>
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
    filters: DentistFilters;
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
                        ? 'Nenhum dentista para exibir'
                        : `Mostrando ${firstItem}-${lastItem} de ${total} dentistas`}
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
                <label htmlFor="dentists-per-page">Itens por pagina</label>
                <Select
                    value={String(perPage)}
                    onValueChange={onPerPageChange}
                    disabled={processing}
                >
                    <SelectTrigger id="dentists-per-page" className="w-24">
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
                {selectedCount} dentista(s) selecionado(s)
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

function DentistTable({
    dentists,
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
    dentists: Dentist[];
    hasActiveFilters: boolean;
    deactivatingId: string | null;
    loading: boolean;
    perPage: number;
    selectedIds: string[];
    allVisibleSelected: boolean;
    someVisibleSelected: boolean;
    onToggleAllVisible: (checked: boolean) => void;
    onToggleSelected: (id: string, checked: boolean) => void;
    onOpenPreview: (dentist: Dentist) => void;
    onAskDeactivate: (dentist: Dentist) => void;
}) {
    const tableScrollRef = useRef<HTMLDivElement | null>(null);
    const fixedScrollRef = useRef<HTMLDivElement | null>(null);
    const tableMinWidth = 1040;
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
    }, [dentists.length, loading, perPage]);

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
        dentist: Dentist,
    ) {
        if (event.target !== event.currentTarget) {
            return;
        }

        if (event.key === 'Enter' || event.key === ' ') {
            event.preventDefault();
            onOpenPreview(dentist);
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
                    className="min-w-[1040px]"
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
                                    disabled={loading || dentists.length === 0}
                                    aria-label="Selecionar dentistas visiveis"
                                    onCheckedChange={(checked) =>
                                        onToggleAllVisible(checked === true)
                                    }
                                />
                            </TableHead>
                            <TableHead className="min-w-56">Dentista</TableHead>
                            <TableHead className="min-w-32">CRO</TableHead>
                            <TableHead className="min-w-52">E-mail</TableHead>
                            <TableHead className="min-w-44">Clinica</TableHead>
                            <TableHead className="min-w-28">Status</TableHead>
                            <TableHead className="sticky right-0 z-10 w-20 bg-[#FAFAFA] text-right shadow-[-12px_0_12px_-12px_hsl(var(--border))]">
                                Acoes
                            </TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        {loading ? (
                            <DentistTableSkeleton rows={perPage} />
                        ) : dentists.length === 0 ? (
                            <EmptyTableRow
                                hasActiveFilters={hasActiveFilters}
                            />
                        ) : (
                            dentists.map((dentist) => (
                                <TableRow
                                    key={dentist.id}
                                    tabIndex={0}
                                    role="button"
                                    aria-label={`Abrir previa de ${dentist.nome}`}
                                    className="group relative cursor-pointer border-l-2 border-l-transparent transition-[background-color,box-shadow,border-color] odd:bg-white even:bg-[#fcfcfc] hover:z-[1] hover:border-l-primary hover:bg-[#fafafa] hover:shadow-[0_8px_24px_-20px_rgba(15,23,42,0.35)] focus-visible:border-l-primary focus-visible:bg-[#fafafa] focus-visible:shadow-[0_8px_24px_-20px_rgba(15,23,42,0.35)] focus-visible:outline-none"
                                    onClick={() => onOpenPreview(dentist)}
                                    onKeyDown={(event) =>
                                        handleRowKeyDown(event, dentist)
                                    }
                                >
                                    <TableCell
                                        onClick={(event) =>
                                            event.stopPropagation()
                                        }
                                    >
                                        <Checkbox
                                            checked={selectedIds.includes(
                                                dentist.id,
                                            )}
                                            aria-label={`Selecionar ${dentist.nome}`}
                                            onCheckedChange={(checked) =>
                                                onToggleSelected(
                                                    dentist.id,
                                                    checked === true,
                                                )
                                            }
                                        />
                                    </TableCell>
                                    <TableCell>
                                        <div className="text-[14px] leading-tight font-semibold text-foreground">
                                            {dentist.nome}
                                        </div>
                                        <div className="mt-1 max-w-72 truncate text-[12px] text-muted-foreground">
                                            {dentist.clinica_nome ??
                                                'Sem clinica vinculada'}
                                        </div>
                                        <DentistPendingChips
                                            dentist={dentist}
                                            className="mt-2"
                                        />
                                    </TableCell>
                                    <TableCell>
                                        {dentist.cro ?? emptyValue}
                                    </TableCell>
                                    <TableCell>
                                        {dentist.email ?? emptyValue}
                                    </TableCell>
                                    <TableCell>
                                        {dentist.clinica_nome ?? 'Sem clinica'}
                                    </TableCell>
                                    <TableCell>
                                        <DentistStatus
                                            active={dentist.active}
                                        />
                                    </TableCell>
                                    <TableCell
                                        className="sticky right-0 bg-inherit text-right shadow-[-12px_0_12px_-12px_hsl(var(--border))] transition-colors group-hover:bg-[#fafafa] group-focus-visible:bg-[#fafafa]"
                                        onClick={(event) =>
                                            event.stopPropagation()
                                        }
                                    >
                                        <DesktopRowActions
                                            dentist={dentist}
                                            deactivating={
                                                deactivatingId === dentist.id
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
                        aria-label="Rolagem horizontal da tabela de dentistas"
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

function DentistMobileList({
    dentists,
    hasActiveFilters,
    deactivatingId,
    loading,
    selectedIds,
    onToggleSelected,
    onOpenPreview,
    onAskDeactivate,
}: {
    dentists: Dentist[];
    hasActiveFilters: boolean;
    deactivatingId: string | null;
    loading: boolean;
    selectedIds: string[];
    onToggleSelected: (id: string, checked: boolean) => void;
    onOpenPreview: (dentist: Dentist) => void;
    onAskDeactivate: (dentist: Dentist) => void;
}) {
    if (loading) {
        return <DentistMobileSkeleton />;
    }

    if (dentists.length === 0) {
        return (
            <div className="rounded-md border p-6 text-center md:hidden">
                <EmptyState hasActiveFilters={hasActiveFilters} />
            </div>
        );
    }

    return (
        <div className="grid gap-3 md:hidden">
            {dentists.map((dentist) => (
                <div
                    key={dentist.id}
                    role="button"
                    tabIndex={0}
                    className="rounded-md border bg-card p-4 text-left transition-colors hover:bg-muted/60 focus-visible:bg-muted/60 focus-visible:outline-none"
                    onClick={() => onOpenPreview(dentist)}
                    onKeyDown={(event) => {
                        if (event.key === 'Enter' || event.key === ' ') {
                            event.preventDefault();
                            onOpenPreview(dentist);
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
                                    checked={selectedIds.includes(dentist.id)}
                                    aria-label={`Selecionar ${dentist.nome}`}
                                    onCheckedChange={(checked) =>
                                        onToggleSelected(
                                            dentist.id,
                                            checked === true,
                                        )
                                    }
                                />
                            </div>
                            <div className="min-w-0">
                                <h3 className="truncate font-medium">
                                    {dentist.nome}
                                </h3>
                                <p className="text-sm text-muted-foreground">
                                    {dentist.cro ?? 'CRO nao informado'}
                                </p>
                                <p className="mt-1 truncate text-sm text-muted-foreground">
                                    {dentist.email ?? emptyValue}
                                </p>
                                <DentistPendingChips
                                    dentist={dentist}
                                    className="mt-2"
                                />
                            </div>
                        </div>
                        <DentistStatus active={dentist.active} />
                    </div>
                    <div className="mt-4 flex items-center gap-2 text-sm text-muted-foreground">
                        <Building2 className="h-4 w-4" />
                        {dentist.clinica_nome ?? 'Sem clinica vinculada'}
                    </div>
                    <div
                        className="mt-4 flex justify-end"
                        onClick={(event) => event.stopPropagation()}
                    >
                        <MobileRowActions
                            dentist={dentist}
                            deactivating={deactivatingId === dentist.id}
                            onAskDeactivate={onAskDeactivate}
                        />
                    </div>
                </div>
            ))}
        </div>
    );
}

function DentistMobileSkeleton() {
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
            <TableCell colSpan={7} className="h-36 text-center">
                <EmptyState hasActiveFilters={hasActiveFilters} />
            </TableCell>
        </TableRow>
    );
}

function DentistTableSkeleton({ rows }: { rows: number }) {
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
                        <Skeleton className="h-4 w-24" />
                    </TableCell>
                    <TableCell>
                        <Skeleton className="h-4 w-40" />
                    </TableCell>
                    <TableCell>
                        <Skeleton className="h-4 w-36" />
                    </TableCell>
                    <TableCell>
                        <Skeleton className="h-6 w-16" />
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
                        : 'Nenhum dentista cadastrado'}
                </p>
                <p className="mt-1 text-sm text-muted-foreground">
                    {hasActiveFilters
                        ? 'Revise os filtros aplicados ou limpe a busca para ver mais dentistas.'
                        : 'Cadastre o primeiro dentista para iniciar a gestao.'}
                </p>
            </div>
            {hasActiveFilters ? (
                <Button variant="outline" asChild>
                    <Link href="/admin/dentists">Limpar filtro</Link>
                </Button>
            ) : (
                <Button asChild>
                    <Link href="/admin/dentists/create">Novo dentista</Link>
                </Button>
            )}
        </div>
    );
}

function DesktopRowActions({
    dentist,
    deactivating,
    onAskDeactivate,
}: {
    dentist: Dentist;
    deactivating: boolean;
    onAskDeactivate: (dentist: Dentist) => void;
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
                        aria-label={`Mais acoes para ${dentist.nome}`}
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
                        <Link href={`/admin/dentists/${dentist.id}`}>
                            <Eye className="h-4 w-4" />
                            Ver detalhes
                        </Link>
                    </DropdownMenuItem>
                    <DropdownMenuItem asChild>
                        <Link href={`/admin/dentists/${dentist.id}/edit`}>
                            <Pencil className="h-4 w-4" />
                            Editar
                        </Link>
                    </DropdownMenuItem>
                    {dentist.active && (
                        <DropdownMenuItem
                            className="text-destructive focus:text-destructive"
                            disabled={deactivating}
                            onClick={() => onAskDeactivate(dentist)}
                        >
                            {deactivating ? (
                                <Spinner className="h-4 w-4" />
                            ) : (
                                <UserRoundX className="h-4 w-4" />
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
    dentist,
    deactivating,
    onAskDeactivate,
}: {
    dentist: Dentist;
    deactivating: boolean;
    onAskDeactivate: (dentist: Dentist) => void;
}) {
    return (
        <div className="flex flex-wrap items-center justify-end gap-1">
            <Button asChild variant="ghost" size="sm">
                <Link href={`/admin/dentists/${dentist.id}`}>Ver detalhes</Link>
            </Button>
            <Button asChild variant="ghost" size="sm">
                <Link href={`/admin/dentists/${dentist.id}/edit`}>
                    <Pencil className="h-4 w-4" />
                    Editar
                </Link>
            </Button>
            {dentist.active && (
                <Button
                    type="button"
                    variant="ghost"
                    size="sm"
                    className="text-destructive hover:text-destructive"
                    disabled={deactivating}
                    onClick={() => onAskDeactivate(dentist)}
                >
                    {deactivating ? (
                        <Spinner className="h-4 w-4" />
                    ) : (
                        <UserRoundX className="h-4 w-4" />
                    )}
                    Desativar
                </Button>
            )}
        </div>
    );
}

function DentistStatus({ active }: { active: boolean }) {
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

function DentistPendingChips({
    dentist,
    className,
}: {
    dentist: Dentist;
    className?: string;
}) {
    const chips = dentistPendingChips(dentist);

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

function DentistPreviewSheet({
    dentist,
    processing,
    onOpenChange,
    onAskDeactivate,
    onActivate,
}: {
    dentist: Dentist | null;
    processing: boolean;
    onOpenChange: (open: boolean) => void;
    onAskDeactivate: (dentist: Dentist) => void;
    onActivate: (dentist: Dentist) => void;
}) {
    return (
        <Sheet open={dentist !== null} onOpenChange={onOpenChange}>
            <SheetContent className="w-full overflow-y-auto sm:max-w-lg">
                <SheetHeader>
                    <SheetTitle>{dentist?.nome ?? 'Dentista'}</SheetTitle>
                    <SheetDescription>
                        Previa rapida do cadastro do dentista.
                    </SheetDescription>
                </SheetHeader>

                {dentist && (
                    <div className="grid gap-5 px-4">
                        <div className="flex flex-wrap items-center gap-2">
                            <DentistStatus active={dentist.active} />
                            <DentistPendingChips dentist={dentist} />
                        </div>

                        <dl className="grid gap-4 text-sm">
                            <PreviewField
                                label="CRO"
                                value={dentist.cro ?? emptyValue}
                            />
                            <PreviewField
                                label="E-mail"
                                value={dentist.email ?? emptyValue}
                            />
                            <PreviewField
                                label="Clinica"
                                value={dentist.clinica_nome ?? emptyValue}
                            />
                            <PreviewField
                                label="Cadastro"
                                value={formatDateTime(dentist.created_at)}
                            />
                            <PreviewField
                                label="Atualizacao"
                                value={formatDateTime(dentist.updated_at)}
                            />
                        </dl>
                    </div>
                )}

                {dentist && (
                    <SheetFooter>
                        <div className="grid gap-2 sm:grid-cols-2">
                            <Button asChild variant="outline">
                                <Link href={`/admin/dentists/${dentist.id}`}>
                                    <Eye className="h-4 w-4" />
                                    Ver detalhes
                                </Link>
                            </Button>
                            <Button asChild variant="outline">
                                <Link
                                    href={`/admin/dentists/${dentist.id}/edit`}
                                >
                                    <Pencil className="h-4 w-4" />
                                    Editar
                                </Link>
                            </Button>
                        </div>
                        {dentist.active ? (
                            <Button
                                type="button"
                                variant="destructive"
                                disabled={processing}
                                onClick={() => onAskDeactivate(dentist)}
                            >
                                {processing ? (
                                    <Spinner className="mr-2" />
                                ) : (
                                    <UserRoundX className="h-4 w-4" />
                                )}
                                Desativar
                            </Button>
                        ) : (
                            <Button
                                type="button"
                                disabled={processing}
                                onClick={() => onActivate(dentist)}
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
            aria-label="Paginacao de dentistas"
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

function DeactivateDentistDialog({
    dentist,
    processing,
    onOpenChange,
    onConfirm,
}: {
    dentist: Dentist | null;
    processing: boolean;
    onOpenChange: (open: boolean) => void;
    onConfirm: () => void;
}) {
    return (
        <Dialog open={dentist !== null} onOpenChange={onOpenChange}>
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>Desativar dentista?</DialogTitle>
                    <DialogDescription>
                        {dentist
                            ? `O dentista ${dentist.nome} nao aparecera mais na listagem de dentistas ativos. Seus contatos tambem serao desativados.`
                            : 'Confirme a desativacao do dentista selecionado.'}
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
                        Desativar dentista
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
                            ? 'Ativar dentistas selecionados?'
                            : 'Desativar dentistas selecionados?'}
                    </DialogTitle>
                    <DialogDescription>
                        Esta acao afetara {selectedCount} dentista(s)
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
                            ? 'Ativar dentistas'
                            : 'Desativar dentistas'}
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    );
}

function normalizeFilters(filters: DentistFilters): DentistFilters {
    return {
        status: filters.status ?? 'active',
        has_clinic: filters.has_clinic ?? 'all',
        search: filters.search ?? null,
    };
}

function filtersToForm(filters: DentistFilters): DentistFilterForm {
    return {
        status: filters.status,
        has_clinic: filters.has_clinic,
        search: filters.search ?? '',
    };
}

function filtersToQuery(filters: DentistFilterForm) {
    const query: Record<string, string> = {};
    const search = filters.search.trim();

    if (filters.status !== defaultFilters.status) {
        query.status = filters.status;
    }

    if (filters.has_clinic !== defaultFilters.has_clinic) {
        query.has_clinic = filters.has_clinic;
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
    filters: DentistFilterForm,
    ids: string[] | null,
) {
    const params = new URLSearchParams({
        ...filtersToQuery(filters),
        format,
    });

    ids?.forEach((id) => params.append('ids[]', id));

    return `/admin/dentists/export?${params.toString()}`;
}

function readStoredPerPage() {
    const value = window.localStorage.getItem(perPageStorageKey);
    const perPage = Number(value);

    if (perPageOptions.includes(perPage as (typeof perPageOptions)[number])) {
        return perPage;
    }

    return null;
}

function dentistPendingChips(dentist: Dentist) {
    const chips: Array<{
        label: string;
        description: string;
        tone?: 'warning';
    }> = [];

    if (!dentist.email) {
        chips.push({
            label: 'Sem e-mail',
            description: 'O cadastro nao possui e-mail informado.',
        });
    }

    if (!dentist.cro) {
        chips.push({
            label: 'Sem CRO',
            description: 'O cadastro nao possui CRO informado.',
        });
    }

    if (!dentist.clinica_id) {
        chips.push({
            label: 'Sem clinica',
            description: 'Nenhuma clinica esta vinculada ao dentista.',
            tone: 'warning',
        });
    }

    if (!dentist.active) {
        chips.push({
            label: 'Inativo',
            description: 'Dentista fora da listagem padrao de ativos.',
        });
    }

    return chips.slice(0, 4);
}

function countActiveFilters(filters: DentistFilters): number {
    return activeFilterLabels(filters).length;
}

function activeFilterLabels(filters: DentistFilters): string[] {
    const labels: string[] = [];

    if (filters.status === 'all') {
        labels.push('Status: todos');
    }

    if (filters.status === 'inactive') {
        labels.push('Status: inativos');
    }

    if (filters.has_clinic === 'yes') {
        labels.push('Com clinica');
    }

    if (filters.has_clinic === 'no') {
        labels.push('Sem clinica');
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

DentistList.layout = {
    breadcrumbs: [
        { title: 'Admin', href: '/admin' },
        { title: 'Dentistas', href: '/admin/dentists' },
    ],
};
