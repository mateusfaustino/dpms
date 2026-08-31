import { Head, router } from '@inertiajs/react';
import {
    AlertTriangle,
    CalendarClock,
    ChevronLeft,
    ChevronRight,
    Search,
    SlidersHorizontal,
    Timer,
} from 'lucide-react';
import { useState } from 'react';
import AlignerProductionCard from '@/components/cases/aligner-production-card';
import Heading from '@/components/heading';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Checkbox } from '@/components/ui/checkbox';
import {
    Dialog,
    DialogContent,
    DialogHeader,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import type {
    CaseStage,
    ProductionLineStatus,
} from '@/pages/admin/cases/types';

type ViewMode = 'period' | 'week' | 'month';
type QuickFilter = 'all' | 'overdue' | 'today' | 'next_seven';

type KanbanItem = {
    stage: CaseStage;
    case_id: string;
    patient_name: string;
};

type Column = {
    key: string;
    title: string;
    items: KanbanItem[];
};

type Props = {
    columns: Column[];
    productionLine: Record<string, ProductionLineStatus>;
    filters: { view: ViewMode; page: number };
    capabilities: { manageProductionLine: boolean };
};

const viewLabels: Record<ViewMode, string> = {
    period: 'Período',
    week: 'Semana a semana',
    month: 'Mês a mês',
};

export default function ProductionKanban({
    columns,
    productionLine,
    filters,
    capabilities,
}: Props) {
    const [quickFilter, setQuickFilter] = useState<QuickFilter>('all');
    const [hideEmpty, setHideEmpty] = useState(false);
    const [search, setSearch] = useState('');
    const [filtersOpen, setFiltersOpen] = useState(false);

    function navigate(view: ViewMode, page = 0) {
        router.get(
            '/admin/production/kanban',
            { view, ...(view === 'period' ? {} : { page }) },
            { preserveState: true, preserveScroll: true, replace: true },
        );
    }

    const allItems = columns.flatMap((column) => column.items);
    const summary = deadlineSummary(allItems);
    const filteredColumns = columns
        .map((column) => ({
            ...column,
            items: column.items.filter((item) =>
                matchesFilters(item, {
                    quickFilter,
                    search,
                }),
            ),
        }))
        .filter((column) => !hideEmpty || column.items.length > 0);
    const resultCount = filteredColumns.reduce(
        (total, column) => total + column.items.length,
        0,
    );
    const hasActiveFilters =
        quickFilter !== 'all' || search !== '' || hideEmpty;

    function clearFilters() {
        setQuickFilter('all');
        setSearch('');
        setHideEmpty(false);
    }

    return (
        <>
            <Head title="Kanban de prazos" />
            <main className="flex h-[calc(100dvh-4rem)] min-h-0 w-full flex-none flex-col gap-6 overflow-hidden p-4 group-has-data-[collapsible=icon]/sidebar-wrapper:h-[calc(100dvh-3rem)] sm:p-6 lg:p-8">
                <div className="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                    <Heading
                        title="Kanban de prazos"
                        description="Organize as etapas de alinhadores pelos próximos prazos de saída."
                    />
                    <div className="flex items-center gap-2">
                        {hasActiveFilters && (
                            <Button
                                type="button"
                                variant="ghost"
                                size="sm"
                                onClick={clearFilters}
                            >
                                Limpar filtro
                            </Button>
                        )}
                        <Dialog
                            open={filtersOpen}
                            onOpenChange={setFiltersOpen}
                        >
                            <DialogTrigger asChild>
                                <Button
                                    type="button"
                                    variant="outline"
                                    size="sm"
                                >
                                    <SlidersHorizontal />
                                    Filtro
                                    {hasActiveFilters && (
                                        <Badge
                                            variant="secondary"
                                            className="min-w-5 justify-center px-1.5"
                                            aria-label={`${resultCount} resultados com os filtros ativos`}
                                        >
                                            {resultCount}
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

                                <div className="grid gap-4">
                                    <div className="grid gap-2">
                                        <label
                                            htmlFor="kanban-view"
                                            className="text-sm font-medium"
                                        >
                                            Visualização
                                        </label>
                                        <Select
                                            value={filters.view}
                                            onValueChange={(value) =>
                                                navigate(value as ViewMode)
                                            }
                                        >
                                            <SelectTrigger id="kanban-view">
                                                <SelectValue />
                                            </SelectTrigger>
                                            <SelectContent>
                                                {Object.entries(viewLabels).map(
                                                    ([value, label]) => (
                                                        <SelectItem
                                                            key={value}
                                                            value={value}
                                                        >
                                                            {label}
                                                        </SelectItem>
                                                    ),
                                                )}
                                            </SelectContent>
                                        </Select>
                                    </div>

                                    <div className="relative">
                                        <Search className="absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-muted-foreground" />
                                        <Input
                                            value={search}
                                            onChange={(event) =>
                                                setSearch(event.target.value)
                                            }
                                            className="pl-9"
                                            placeholder="Buscar paciente, etapa ou caso"
                                            aria-label="Buscar no kanban de prazos"
                                        />
                                    </div>

                                    <DeadlineFilterBar
                                        summary={summary}
                                        total={allItems.length}
                                        activeFilter={quickFilter}
                                        onFilter={setQuickFilter}
                                    />

                                    <label className="flex items-center gap-2 text-sm">
                                        <Checkbox
                                            checked={hideEmpty}
                                            onCheckedChange={(checked) =>
                                                setHideEmpty(checked === true)
                                            }
                                        />
                                        Ocultar períodos vazios
                                    </label>

                                    {hasActiveFilters && (
                                        <Button
                                            type="button"
                                            variant="ghost"
                                            className="justify-self-start px-0"
                                            onClick={clearFilters}
                                        >
                                            Limpar filtro
                                        </Button>
                                    )}
                                </div>
                            </DialogContent>
                        </Dialog>
                    </div>
                </div>

                {filters.view !== 'period' && (
                    <div className="flex shrink-0 flex-col items-center justify-between gap-3 sm:flex-row">
                        <Button
                            type="button"
                            variant="outline"
                            disabled={filters.page === 0}
                            onClick={() =>
                                navigate(filters.view, filters.page - 1)
                            }
                        >
                            <ChevronLeft className="mr-1 h-4 w-4" />
                            Períodos anteriores
                        </Button>
                        <p className="text-center text-sm font-medium">
                            {visibleDateRange(filters.view, filters.page)}
                        </p>
                        <Button
                            type="button"
                            variant="outline"
                            onClick={() =>
                                navigate(filters.view, filters.page + 1)
                            }
                        >
                            Próximos períodos
                            <ChevronRight className="ml-1 h-4 w-4" />
                        </Button>
                    </div>
                )}

                <section
                    aria-label={`Kanban por ${viewLabels[filters.view].toLowerCase()}`}
                    className="flex min-h-0 flex-1 [scrollbar-gutter:stable] items-stretch gap-4 overflow-x-scroll overflow-y-hidden pb-2"
                >
                    {filteredColumns.map((column) => {
                        const etapas = column.items.map((item) => item.stage);
                        const metadata = Object.fromEntries(
                            column.items
                                .filter((item) => item.stage.id)
                                .map((item) => [
                                    item.stage.id as string,
                                    {
                                        patientName: item.patient_name,
                                        caseId: item.case_id,
                                    },
                                ]),
                        );

                        return (
                            <div
                                key={column.key}
                                className="flex h-full snap-start flex-col"
                            >
                                <AlignerProductionCard
                                    title={column.title}
                                    etapas={etapas}
                                    productionLine={productionLine}
                                    metadata={metadata}
                                    canManage={
                                        capabilities.manageProductionLine
                                    }
                                    caseActive
                                    column
                                    compact
                                    displayMode="deadline"
                                    columnKey={column.key}
                                    emptyMessage={deadlineEmptyMessage(
                                        column.key,
                                    )}
                                />
                            </div>
                        );
                    })}
                </section>
                {filteredColumns.length === 0 && (
                    <Card className="border-dashed">
                        <CardContent className="py-10 text-center">
                            <p className="font-medium">
                                Nenhum prazo corresponde aos filtros ativos.
                            </p>
                            <p className="mt-1 text-sm text-muted-foreground">
                                Limpe os filtros ou mostre os períodos vazios
                                para recuperar a visão completa.
                            </p>
                            <Button
                                type="button"
                                variant="outline"
                                className="mt-4"
                                onClick={() => {
                                    clearFilters();
                                }}
                            >
                                Limpar filtro
                            </Button>
                        </CardContent>
                    </Card>
                )}
            </main>
        </>
    );
}

function DeadlineFilterBar({
    summary,
    total,
    activeFilter,
    onFilter,
}: {
    summary: ReturnType<typeof deadlineSummary>;
    total: number;
    activeFilter: QuickFilter;
    onFilter: (filter: QuickFilter) => void;
}) {
    const items = [
        {
            label: 'Todos',
            value: total,
            filter: 'all' as const,
            icon: CalendarClock,
        },
        {
            label: 'Atrasadas',
            value: summary.overdue,
            filter: 'overdue' as const,
            icon: AlertTriangle,
        },
        {
            label: 'Hoje',
            value: summary.today,
            filter: 'today' as const,
            icon: CalendarClock,
        },
        {
            label: 'Próximos 7 dias',
            value: summary.nextSevenDays,
            filter: 'next_seven' as const,
            icon: Timer,
        },
    ];

    return (
        <section
            className="flex flex-wrap gap-1 rounded-lg bg-muted/50 p-1"
            aria-label="Filtro por prazo"
        >
            {items.map((item) => {
                const Icon = item.icon;

                return (
                    <button
                        key={item.label}
                        type="button"
                        aria-pressed={activeFilter === item.filter}
                        className={`flex shrink-0 items-center gap-2 rounded-md px-3 py-2 text-sm transition-colors focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none ${
                            activeFilter === item.filter
                                ? 'bg-background font-medium text-foreground'
                                : 'text-muted-foreground hover:bg-background/60 hover:text-foreground'
                        }`}
                        onClick={() => onFilter(item.filter)}
                    >
                        <Icon className="h-4 w-4" />
                        <span>{item.label}</span>
                        <span className="tabular-nums">{item.value}</span>
                    </button>
                );
            })}
        </section>
    );
}

function deadlineSummary(items: KanbanItem[]) {
    return items.reduce(
        (summary, item) => {
            const days = deadlineDifferenceInDays(item.stage.prazo_saida);

            if (days < 0) {
                summary.overdue++;
            }

            if (days === 0) {
                summary.today++;
            }

            if (days >= 0 && days <= 7) {
                summary.nextSevenDays++;
            }

            return summary;
        },
        {
            overdue: 0,
            today: 0,
            nextSevenDays: 0,
        },
    );
}

function matchesFilters(
    item: KanbanItem,
    filters: { quickFilter: QuickFilter; search: string },
) {
    const normalizedSearch = normalize(filters.search);
    const matchesSearch =
        normalizedSearch === '' ||
        [item.patient_name, item.case_id, String(item.stage.etapa)].some(
            (value) => normalize(value).includes(normalizedSearch),
        );
    const days = deadlineDifferenceInDays(item.stage.prazo_saida);
    const matchesQuick =
        filters.quickFilter === 'all' ||
        (filters.quickFilter === 'overdue' && days < 0) ||
        (filters.quickFilter === 'today' && days === 0) ||
        (filters.quickFilter === 'next_seven' && days >= 0 && days <= 7);

    return matchesSearch && matchesQuick;
}

function normalize(value: string) {
    return value
        .normalize('NFD')
        .replace(/[\u0300-\u036f]/g, '')
        .toLowerCase()
        .trim();
}

function deadlineDifferenceInDays(deadline: string) {
    const today = new Date();
    const todayUtc = Date.UTC(
        today.getFullYear(),
        today.getMonth(),
        today.getDate(),
    );
    const [year, month, day] = deadline.split('-').map(Number);

    return Math.round((Date.UTC(year, month - 1, day) - todayUtc) / 86_400_000);
}

function visibleDateRange(view: ViewMode, page: number) {
    const now = new Date();

    if (view === 'week') {
        const day = now.getDay() || 7;
        const start = new Date(now);
        start.setDate(now.getDate() - day + 1 + page * 35);
        const end = new Date(start);
        end.setDate(start.getDate() + 34);

        return `${formatShortDate(start)} — ${formatShortDate(end)}`;
    }

    const start = new Date(now.getFullYear(), now.getMonth() + page * 5, 1);
    const end = new Date(start.getFullYear(), start.getMonth() + 5, 0);

    return `${formatMonthYear(start)} — ${formatMonthYear(end)}`;
}

function formatShortDate(date: Date) {
    return new Intl.DateTimeFormat('pt-BR').format(date);
}

function formatMonthYear(date: Date) {
    return new Intl.DateTimeFormat('pt-BR', {
        month: 'long',
        year: 'numeric',
    }).format(date);
}

function deadlineEmptyMessage(columnKey: string) {
    if (columnKey === 'overdue') {
        return 'Nenhuma etapa atrasada. Todos os prazos estão sob controle.';
    }

    if (columnKey === 'today') {
        return 'Nenhuma saída prevista para hoje.';
    }

    return 'Nenhuma saída prevista para este período.';
}

ProductionKanban.layout = {
    breadcrumbs: [
        { title: 'Admin', href: '/admin' },
        { title: 'Produção', href: '/admin/production/stages' },
        { title: 'Kanban de prazos', href: '/admin/production/kanban' },
    ],
};
