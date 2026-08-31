import { Head, router } from '@inertiajs/react';
import {
    AlertTriangle,
    Clock3,
    Factory,
    RefreshCw,
    Search,
    SlidersHorizontal,
} from 'lucide-react';
import { useEffect, useMemo, useRef, useState } from 'react';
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
import type {
    CaseStage,
    ProductionLineStatus,
    ProductionStage,
} from '@/pages/admin/cases/types';

type ProductionLineItem = {
    stage: CaseStage;
    case_id: string;
    patient_name: string;
    treatment: string;
    dentist_id: string | null;
    dentist_name: string | null;
    clinic_id: string | null;
    clinic_name: string | null;
};

type ProductionLineColumn = {
    key: string;
    title: string;
    stage: ProductionStage | null;
    items: ProductionLineItem[];
};

type QuickFilter = 'all' | 'overdue' | 'due_soon';

type Props = {
    columns: ProductionLineColumn[];
    productionLine: Record<string, ProductionLineStatus>;
};

export default function ProductionLine({ columns, productionLine }: Props) {
    const boardRef = useRef<HTMLElement>(null);
    const [search, setSearch] = useState('');
    const [quickFilter, setQuickFilter] = useState<QuickFilter>(() => {
        if (typeof window === 'undefined') {
            return 'all';
        }

        const filter = new URLSearchParams(window.location.search).get(
            'filter',
        );

        return quickFilters.some((item) => item.value === filter)
            ? (filter as QuickFilter)
            : 'all';
    });
    const [hideEmpty, setHideEmpty] = useState(false);
    const [filtersOpen, setFiltersOpen] = useState(false);
    const [lastUpdatedAt, setLastUpdatedAt] = useState(() => Date.now());
    const [secondsSinceUpdate, setSecondsSinceUpdate] = useState(0);
    const [refreshAvailable, setRefreshAvailable] = useState(false);
    const [refreshing, setRefreshing] = useState(false);

    useEffect(() => {
        const timer = window.setInterval(() => {
            const seconds = Math.floor((Date.now() - lastUpdatedAt) / 1000);
            setSecondsSinceUpdate(seconds);

            if (seconds >= 60) {
                setRefreshAvailable(true);
            }
        }, 1_000);

        return () => window.clearInterval(timer);
    }, [lastUpdatedAt]);

    useEffect(() => {
        return router.on('success', () => {
            setLastUpdatedAt(Date.now());
            setSecondsSinceUpdate(0);
            setRefreshAvailable(false);
        });
    }, []);

    const allItems = useMemo(
        () => columns.flatMap((column) => column.items),
        [columns],
    );
    const summary = useMemo(
        () => operationalSummary(allItems, productionLine),
        [allItems, productionLine],
    );
    const metrics = useMemo(
        () => columnMetrics(columns, productionLine),
        [columns, productionLine],
    );
    const filteredColumns = useMemo(
        () =>
            columns
                .map((column) => ({
                    ...column,
                    items: column.items.filter((item) =>
                        matchesFilters(item, productionLine, {
                            search,
                            quickFilter,
                        }),
                    ),
                }))
                .filter((column) => !hideEmpty || column.items.length > 0),
        [columns, hideEmpty, productionLine, quickFilter, search],
    );
    const resultCount = filteredColumns.reduce(
        (total, column) => total + column.items.length,
        0,
    );
    const hasActiveFilters =
        search !== '' || quickFilter !== 'all' || hideEmpty;

    function clearFilters() {
        setSearch('');
        setQuickFilter('all');
        setHideEmpty(false);
    }

    function refreshBoard() {
        const scrollLeft = boardRef.current?.scrollLeft ?? 0;
        setRefreshing(true);
        router.reload({
            only: ['columns', 'productionLine'],
            onSuccess: () => {
                setLastUpdatedAt(Date.now());
                setSecondsSinceUpdate(0);
                setRefreshAvailable(false);
            },
            onFinish: () => {
                setRefreshing(false);
                requestAnimationFrame(() => {
                    if (boardRef.current) {
                        boardRef.current.scrollLeft = scrollLeft;
                    }
                });
            },
        });
    }

    return (
        <>
            <Head title="Linha de Produção" />
            <main className="flex h-[calc(100dvh-4rem)] min-h-0 w-full flex-none flex-col gap-6 overflow-hidden p-4 group-has-data-[collapsible=icon]/sidebar-wrapper:h-[calc(100dvh-3rem)] sm:p-6 lg:p-8">
                <div className="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
                    <div>
                        <Heading
                            title="Linha de Produção"
                            description="Acompanhe a carga, os prazos e os gargalos em cada fase do fluxo."
                        />
                    </div>
                    <div className="flex flex-col items-start gap-2 lg:items-end">
                        <div className="flex flex-wrap items-center justify-end gap-2">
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
                                        <div className="relative">
                                            <Search className="absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-muted-foreground" />
                                            <Input
                                                value={search}
                                                onChange={(event) =>
                                                    setSearch(
                                                        event.target.value,
                                                    )
                                                }
                                                className="pl-9"
                                                placeholder="Buscar paciente, etapa ou caso"
                                                aria-label="Buscar na linha de produção"
                                            />
                                        </div>

                                        <StatusFilterBar
                                            summary={summary}
                                            total={allItems.length}
                                            activeFilter={quickFilter}
                                            onFilter={setQuickFilter}
                                        />

                                        <label className="flex items-center gap-2 text-sm">
                                            <Checkbox
                                                checked={hideEmpty}
                                                onCheckedChange={(checked) =>
                                                    setHideEmpty(
                                                        checked === true,
                                                    )
                                                }
                                            />
                                            Ocultar etapas vazias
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
                        <div className="flex flex-wrap items-center gap-2">
                            <span className="text-xs text-muted-foreground">
                                Atualizado há{' '}
                                {formatUpdateAge(secondsSinceUpdate)}
                            </span>
                            <Button
                                type="button"
                                variant={
                                    refreshAvailable ? 'default' : 'outline'
                                }
                                size="sm"
                                disabled={refreshing}
                                onClick={refreshBoard}
                            >
                                <RefreshCw
                                    className={refreshing ? 'animate-spin' : ''}
                                />
                                {refreshAvailable
                                    ? 'Recarregar quadro'
                                    : 'Atualizar agora'}
                            </Button>
                        </div>
                    </div>
                </div>

                {columns.length === 0 ? (
                    <EmptyProductionConfiguration />
                ) : filteredColumns.length === 0 ? (
                    <Card className="border-dashed">
                        <CardContent className="py-12 text-center">
                            <p className="font-medium">
                                Nenhum card corresponde aos filtros ativos.
                            </p>
                            <p className="mt-1 text-sm text-muted-foreground">
                                Ajuste a busca ou limpe os filtros para
                                recuperar a visão completa.
                            </p>
                            <Button
                                type="button"
                                variant="outline"
                                className="mt-4"
                                onClick={clearFilters}
                            >
                                Limpar filtro
                            </Button>
                        </CardContent>
                    </Card>
                ) : (
                    <div className="relative min-h-0 flex-1">
                        <section
                            ref={boardRef}
                            aria-label="Quadro da linha de produção"
                            className="flex h-full min-h-0 snap-x [scrollbar-gutter:stable] items-stretch gap-4 overflow-x-scroll overflow-y-hidden pb-2"
                        >
                            <div
                                aria-hidden
                                className="pointer-events-none sticky left-0 z-20 w-px shrink-0 self-stretch bg-gradient-to-r from-background to-transparent"
                            />
                            {filteredColumns.map((column) => {
                                const etapas = column.items.map(
                                    (item) => item.stage,
                                );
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
                                const metric = metrics[column.key];

                                return (
                                    <div
                                        key={column.key}
                                        className="flex h-full snap-start flex-col gap-2"
                                        aria-label={`${column.title}, ${column.items.length} itens`}
                                    >
                                        {column.stage &&
                                            !column.stage.active && (
                                                <Badge
                                                    variant="secondary"
                                                    className="w-fit"
                                                >
                                                    Etapa inativa
                                                </Badge>
                                            )}
                                        <AlignerProductionCard
                                            title={column.title}
                                            etapas={etapas}
                                            productionLine={productionLine}
                                            metadata={metadata}
                                            canManage
                                            caseActive
                                            column
                                            compact
                                            columnSummaryOverride={
                                                metric?.summary
                                            }
                                            columnAlert={metric?.alert}
                                            emptyMessage={emptyMessageForColumn(
                                                column.key,
                                            )}
                                        />
                                    </div>
                                );
                            })}
                            <div
                                aria-hidden
                                className="pointer-events-none sticky right-0 z-20 w-px shrink-0 self-stretch bg-gradient-to-l from-background to-transparent"
                            />
                        </section>
                    </div>
                )}
            </main>
        </>
    );
}

const quickFilters: { value: QuickFilter; label: string }[] = [
    { value: 'all', label: 'Todos' },
    { value: 'overdue', label: 'Atrasadas' },
    { value: 'due_soon', label: 'Vencem em 7 dias' },
];

function StatusFilterBar({
    summary,
    total,
    activeFilter,
    onFilter,
}: {
    summary: ReturnType<typeof operationalSummary>;
    total: number;
    activeFilter: QuickFilter;
    onFilter: (filter: QuickFilter) => void;
}) {
    const items = [
        ['Todos', total, 'all', Factory],
        ['Atrasadas', summary.overdue, 'overdue', AlertTriangle],
        ['Vencem em 7 dias', summary.dueSoon, 'due_soon', Clock3],
    ] as const;

    return (
        <section
            className="flex flex-wrap gap-1 rounded-lg bg-muted/50 p-1"
            aria-label="Filtro por status da produção"
        >
            {items.map(([label, value, filter, Icon]) => (
                <button
                    key={label}
                    type="button"
                    aria-pressed={activeFilter === filter}
                    className={`flex shrink-0 items-center gap-2 rounded-md px-3 py-2 text-sm transition-colors focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none ${
                        activeFilter === filter
                            ? 'bg-background font-medium text-foreground'
                            : 'text-muted-foreground hover:bg-background/60 hover:text-foreground'
                    }`}
                    onClick={() => onFilter(filter)}
                >
                    <Icon className="h-4 w-4" />
                    <span>{label}</span>
                    <span className="tabular-nums">{value}</span>
                </button>
            ))}
        </section>
    );
}

function operationalSummary(
    items: ProductionLineItem[],
    productionLine: Record<string, ProductionLineStatus>,
) {
    return items.reduce(
        (result, item) => {
            const production = statusFor(item, productionLine);

            if (production.status === 'overdue') {
                result.overdue++;
            }

            if (production.status === 'due_soon') {
                result.dueSoon++;
            }

            return result;
        },
        {
            overdue: 0,
            dueSoon: 0,
        },
    );
}

function matchesFilters(
    item: ProductionLineItem,
    productionLine: Record<string, ProductionLineStatus>,
    filters: {
        search: string;
        quickFilter: QuickFilter;
    },
) {
    const production = statusFor(item, productionLine);
    const normalizedSearch = normalize(filters.search);
    const matchesSearch =
        normalizedSearch === '' ||
        [
            item.patient_name,
            String(item.stage.etapa),
            item.case_id,
            item.treatment,
        ].some((value) => normalize(value).includes(normalizedSearch));
    const matchesQuick =
        filters.quickFilter === 'all' ||
        (filters.quickFilter === 'overdue' &&
            production.status === 'overdue') ||
        (filters.quickFilter === 'due_soon' &&
            production.status === 'due_soon');

    return matchesSearch && matchesQuick;
}

function columnMetrics(
    columns: ProductionLineColumn[],
    productionLine: Record<string, ProductionLineStatus>,
) {
    const stageColumns = columns.filter((column) => column.stage !== null);
    const averageQueue =
        stageColumns.reduce((total, column) => total + column.items.length, 0) /
        Math.max(1, stageColumns.length);
    const durationsByColumn = Object.fromEntries(
        columns.map((column) => [
            column.key,
            column.items
                .map((item) => openDuration(statusFor(item, productionLine)))
                .filter((duration): duration is number => duration !== null),
        ]),
    );
    const averageDurations = Object.fromEntries(
        Object.entries(durationsByColumn).map(([key, durations]) => [
            key,
            durations.length
                ? durations.reduce((total, value) => total + value, 0) /
                  durations.length
                : 0,
        ]),
    );
    const largestAverage = Math.max(0, ...Object.values(averageDurations));

    return Object.fromEntries(
        columns.map((column) => {
            const statuses = column.items.map((item) =>
                statusFor(item, productionLine),
            );
            const overdue = statuses.filter(
                (status) => status.status === 'overdue',
            ).length;
            const stalled = statuses.filter(isStalled).length;
            const durations = durationsByColumn[column.key];
            const average = averageDurations[column.key];
            const largest = durations.length ? Math.max(...durations) : 0;
            const possibleBottleneck =
                column.stage !== null &&
                column.items.length > averageQueue &&
                (average === largestAverage || stalled >= 2);

            return [
                column.key,
                {
                    summary: [
                        `${overdue} atrasadas`,
                        `${stalled} paradas`,
                        `média ${formatDuration(average)}`,
                        `maior ${formatDuration(largest)}`,
                    ].join(' · '),
                    alert: possibleBottleneck
                        ? `Possível gargalo — maior permanência ${formatDuration(largest)}`
                        : undefined,
                },
            ];
        }),
    );
}

function statusFor(
    item: ProductionLineItem,
    productionLine: Record<string, ProductionLineStatus>,
) {
    return (
        productionLine[item.stage.id ?? ''] ?? {
            status: 'pending',
            completed_at: null,
            current_stage: null,
            next_stage: null,
            history: [],
            can_start: false,
            can_advance: false,
            can_complete: false,
        }
    );
}

function openDuration(production: ProductionLineStatus) {
    const open = production.history
        .filter((movement) => movement.concluido_em === null)
        .sort(
            (first, second) =>
                new Date(second.iniciado_em).getTime() -
                new Date(first.iniciado_em).getTime(),
        )[0];

    return open
        ? Math.max(0, Date.now() - new Date(open.iniciado_em).getTime())
        : null;
}

function isStalled(production: ProductionLineStatus) {
    const duration = openDuration(production);

    return duration !== null && duration >= 48 * 3_600_000;
}

function formatDuration(milliseconds: number) {
    if (milliseconds <= 0) {
        return '0h';
    }

    const hours = Math.round(milliseconds / 3_600_000);

    if (hours < 24) {
        return `${hours}h`;
    }

    const days = Math.floor(hours / 24);
    const remaining = hours % 24;

    return remaining ? `${days}d ${remaining}h` : `${days}d`;
}

function normalize(value: string) {
    return value
        .normalize('NFD')
        .replace(/[\u0300-\u036f]/g, '')
        .toLowerCase()
        .trim();
}

function emptyMessageForColumn(key: string) {
    if (key === 'not_started') {
        return 'Todas as etapas já entraram em produção.';
    }

    if (key === 'completed') {
        return 'Nenhuma conclusão registrada nas últimas 48 horas.';
    }

    return 'Nenhum item nesta fase.';
}

function formatUpdateAge(seconds: number) {
    if (seconds < 5) {
        return 'poucos segundos';
    }

    if (seconds < 60) {
        return `${seconds}s`;
    }

    return `${Math.floor(seconds / 60)}min`;
}

function EmptyProductionConfiguration() {
    return (
        <Card className="border-dashed">
            <CardContent className="flex flex-col items-center gap-3 py-12 text-center">
                <Factory className="h-10 w-10 text-muted-foreground" />
                <div>
                    <p className="font-medium">
                        A linha de produção ainda não foi configurada
                    </p>
                    <p className="text-sm text-muted-foreground">
                        Cadastre ao menos uma etapa de produção para montar o
                        fluxo.
                    </p>
                </div>
            </CardContent>
        </Card>
    );
}

ProductionLine.layout = {
    breadcrumbs: [
        { title: 'Admin', href: '/admin' },
        { title: 'Produção', href: '/admin/production/stages' },
        { title: 'Linha de Produção', href: '/admin/production/line' },
    ],
};
