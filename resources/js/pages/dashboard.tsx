import { Head, Link, router } from '@inertiajs/react';
import {
    AlertTriangle,
    CalendarDays,
    CheckCircle2,
    Clock3,
    Filter,
    Gauge,
    RefreshCw,
    TrendingDown,
    TrendingUp,
    X,
} from 'lucide-react';
import type { ReactNode } from 'react';
import { useMemo, useState } from 'react';
import Heading from '@/components/heading';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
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

type Option = { id: string | null; name: string };
type TrendPoint = { date: string; value: number };
type SummaryCard = {
    key: string;
    label: string;
    value: number;
    percentage: number;
    previousValue: number | null;
    variation: number | null;
    href: string;
};
type StageMetric = {
    id: string;
    name: string;
    active: boolean;
    current: number;
    overdue: number;
    averageSeconds: number;
    maximumSeconds: number;
    entered: number;
    exited: number;
    slaRate: number;
    bottleneck: boolean;
};
type DashboardData = {
    summary: {
        total: number;
        cards: SummaryCard[];
        generatedAt: string;
    };
    stageMetrics: StageMetric[];
    delivery: {
        rate: number;
        onTime: number;
        late: number;
        previousRate: number;
        previousTotal: number;
        variation: number | null;
        averageDelayDays: number;
        maximumDelayDays: number;
    };
    attention: {
        stalledHours: number;
        stalledTotal: number;
    };
    forecast: {
        today: number;
        tomorrow: number;
        nextSevenDays: number;
        atRisk: number;
        averageProbability: number;
    };
    flow: {
        throughput: {
            total: number;
            previousTotal: number;
            variation: number | null;
            dailyAverage: number;
            trend: TrendPoint[];
            receivedTrend: TrendPoint[];
            backlogTrend: TrendPoint[];
        };
        leadTime: {
            averageSeconds: number;
            medianSeconds: number;
            minimumSeconds: number;
            maximumSeconds: number;
            distribution: { label: string; value: number }[];
        };
    };
    financial: {
        activeValue: number;
        overdueValue: number;
        atRiskValue: number;
        averageTicket: number;
        overduePercentage: number;
    };
    options: {
        dentists: Option[];
        clinics: Option[];
        treatments: string[];
        productionStages: Option[];
    };
    period: { start: string; end: string };
};

type Props = {
    dashboard: DashboardData;
    filters: Record<string, string | number | undefined>;
};

type Filters = {
    period: string;
    start: string;
    end: string;
    dentist_id: string;
    clinic_id: string;
    treatment: string;
    production_status: string;
    deadline_status: string;
    production_stage_id: string;
};

const PANEL =
    'gap-0 border-slate-200/80 bg-card py-0 shadow-sm shadow-slate-200/30 dark:border-slate-800 dark:shadow-none';

export default function Dashboard({ dashboard, filters }: Props) {
    const [filterOpen, setFilterOpen] = useState(false);
    const [processing, setProcessing] = useState(false);
    const [data, setData] = useState<Filters>({
        period: String(filters.period ?? 'current_month'),
        start: String(filters.start ?? dashboard.period.start),
        end: String(filters.end ?? dashboard.period.end),
        dentist_id: String(filters.dentist_id ?? 'all'),
        clinic_id: String(filters.clinic_id ?? 'all'),
        treatment: String(filters.treatment ?? 'all'),
        production_status: String(filters.production_status ?? 'all'),
        deadline_status: String(filters.deadline_status ?? 'all'),
        production_stage_id: String(filters.production_stage_id ?? 'all'),
    });
    const activeFilters = Object.entries(data).filter(
        ([key, value]) =>
            !['period', 'start', 'end'].includes(key) && value !== 'all',
    ).length;
    const cards = useMemo(
        () =>
            Object.fromEntries(
                dashboard.summary.cards.map((card) => [card.key, card]),
            ),
        [dashboard.summary.cards],
    );
    const bottleneck = useMemo(
        () =>
            dashboard.stageMetrics.find((stage) => stage.bottleneck) ??
            [...dashboard.stageMetrics].sort(
                (first, second) => second.current - first.current,
            )[0] ??
            null,
        [dashboard.stageMetrics],
    );

    function applyFilters(next = data) {
        setProcessing(true);
        router.get(
            '/admin',
            Object.fromEntries(
                Object.entries(next).filter(
                    ([key, value]) =>
                        value !== 'all' &&
                        (next.period === 'custom' ||
                            !['start', 'end'].includes(key)),
                ),
            ),
            {
                preserveState: true,
                preserveScroll: true,
                replace: true,
                onFinish: () => setProcessing(false),
                onSuccess: () => setFilterOpen(false),
            },
        );
    }

    function clearFilters() {
        const next = {
            ...data,
            period: 'current_month',
            dentist_id: 'all',
            clinic_id: 'all',
            treatment: 'all',
            production_status: 'all',
            deadline_status: 'all',
            production_stage_id: 'all',
        };
        setData(next);
        applyFilters(next);
    }

    return (
        <>
            <Head title="Visão geral da produção" />
            <main className="flex flex-1 flex-col gap-4 bg-slate-50/60 p-4 sm:p-6 dark:bg-slate-950/30">
                <header className="flex flex-col gap-4 xl:flex-row xl:items-start xl:justify-between">
                    <Heading
                        title="Visão geral da produção"
                        description="Acompanhe em tempo real o desempenho da produção de alinhadores."
                    />
                    <div className="flex flex-wrap items-center gap-2">
                        <Button variant="outline" className="bg-background">
                            <CalendarDays />
                            {formatDate(dashboard.period.start)} —{' '}
                            {formatDate(dashboard.period.end)}
                        </Button>
                        {activeFilters > 0 && (
                            <Button
                                variant="ghost"
                                size="sm"
                                onClick={clearFilters}
                            >
                                <X />
                                Limpar
                            </Button>
                        )}
                        <Dialog open={filterOpen} onOpenChange={setFilterOpen}>
                            <DialogTrigger asChild>
                                <Button
                                    variant="outline"
                                    className="bg-background"
                                >
                                    <Filter />
                                    Filtros
                                    {activeFilters > 0 && (
                                        <Badge variant="secondary">
                                            {activeFilters}
                                        </Badge>
                                    )}
                                </Button>
                            </DialogTrigger>
                            <FilterDialog
                                data={data}
                                options={dashboard.options}
                                processing={processing}
                                onChange={(key, value) =>
                                    setData((current) => ({
                                        ...current,
                                        [key]: value,
                                    }))
                                }
                                onApply={() => applyFilters()}
                                onClear={clearFilters}
                            />
                        </Dialog>
                        <Button
                            variant="outline"
                            size="icon"
                            className="bg-background"
                            aria-label="Atualizar dashboard"
                            disabled={processing}
                            onClick={() => applyFilters()}
                        >
                            <RefreshCw
                                className={processing ? 'animate-spin' : ''}
                            />
                        </Button>
                    </div>
                </header>

                <section
                    className="grid gap-3 sm:grid-cols-2 xl:grid-cols-3 2xl:grid-cols-6"
                    aria-label="Indicadores executivos"
                >
                    <KpiCard
                        title="Etapas em produção"
                        value={formatInteger(cards.in_production?.value ?? 0)}
                        variation={cards.in_production?.variation}
                        trend={dashboard.flow.throughput.receivedTrend}
                    />
                    <KpiCard
                        title="Finalizadas no período"
                        value={formatInteger(cards.completed?.value ?? 0)}
                        variation={cards.completed?.variation}
                        trend={dashboard.flow.throughput.trend}
                    />
                    <KpiCard
                        title="Atrasadas"
                        value={formatInteger(cards.overdue?.value ?? 0)}
                        variation={cards.overdue?.variation}
                        trend={dashboard.flow.throughput.backlogTrend}
                        tone="danger"
                    />
                    <KpiCard
                        title="Lead time médio"
                        value={formatCompactDays(
                            dashboard.flow.leadTime.averageSeconds,
                        )}
                        variation={null}
                        trend={dashboard.flow.throughput.trend}
                    />
                    <KpiCard
                        title="SLA cumprido"
                        value={`${dashboard.delivery.rate.toFixed(1)}%`}
                        variation={dashboard.delivery.variation}
                        trend={dashboard.flow.throughput.trend}
                        tone="success"
                    />
                    <Card className={PANEL}>
                        <CardContent className="p-4">
                            <p className="text-xs font-medium">Gargalo atual</p>
                            <p className="mt-3 truncate text-xl font-semibold text-orange-600">
                                {bottleneck?.name ?? 'Sem gargalo'}
                            </p>
                            <p className="mt-1 text-sm text-muted-foreground">
                                {bottleneck
                                    ? `${bottleneck.current} itens na fila`
                                    : 'Fluxo equilibrado'}
                            </p>
                            <p className="mt-2 text-xs">
                                tempo médio:{' '}
                                {formatDuration(
                                    bottleneck?.averageSeconds ?? 0,
                                )}
                            </p>
                        </CardContent>
                    </Card>
                </section>

                <section className="grid gap-4 xl:grid-cols-3">
                    <ChartPanel
                        title="Produção por dia"
                        subtitle="etapas finalizadas"
                        href="#production"
                    >
                        <LineChart
                            series={[
                                {
                                    label: 'Finalizadas',
                                    color: '#2563eb',
                                    values: dashboard.flow.throughput.trend,
                                },
                            ]}
                        />
                    </ChartPanel>
                    <ChartPanel
                        title="Etapas recebidas x finalizadas"
                        href="#flow"
                    >
                        <LineChart
                            series={[
                                {
                                    label: 'Recebidas',
                                    color: '#2563eb',
                                    values: dashboard.flow.throughput
                                        .receivedTrend,
                                },
                                {
                                    label: 'Finalizadas',
                                    color: '#16a34a',
                                    values: dashboard.flow.throughput.trend,
                                },
                            ]}
                        />
                    </ChartPanel>
                    <ChartPanel title="Backlog" subtitle="etapas em aberto">
                        <LineChart
                            series={[
                                {
                                    label: 'Backlog',
                                    color: '#7c3aed',
                                    values: dashboard.flow.throughput
                                        .backlogTrend,
                                    fill: true,
                                },
                            ]}
                        />
                    </ChartPanel>
                </section>

                <section className="grid gap-4 xl:grid-cols-3">
                    <BarPanel
                        title="Pipeline da produção"
                        subtitle="WIP por etapa"
                        items={dashboard.stageMetrics.map((stage) => ({
                            label: stage.name,
                            value: stage.current,
                            display: formatInteger(stage.current),
                            color: stage.bottleneck ? '#ef4444' : '#2563eb',
                        }))}
                    />
                    <BarPanel
                        title="Tempo médio por etapa"
                        items={dashboard.stageMetrics.map((stage) => ({
                            label: stage.name,
                            value: stage.averageSeconds,
                            display: formatDuration(stage.averageSeconds),
                            color: stage.bottleneck ? '#ef4444' : '#2563eb',
                        }))}
                    />
                    <BarPanel
                        title="SLA por etapa"
                        subtitle="% dentro do prazo"
                        items={dashboard.stageMetrics.map((stage) => ({
                            label: stage.name,
                            value: stage.slaRate,
                            display: `${stage.slaRate.toFixed(1)}%`,
                            color:
                                stage.slaRate >= 90
                                    ? '#16a34a'
                                    : stage.slaRate >= 75
                                      ? '#f59e0b'
                                      : '#ef4444',
                        }))}
                        maximum={100}
                    />
                </section>

                <section className="grid gap-4 xl:grid-cols-[0.8fr_1.2fr]">
                    <BarPanel
                        title="Gargalos"
                        subtitle="maior impacto no atraso"
                        items={bottleneckImpact(dashboard.stageMetrics)}
                    />
                    <ChartPanel
                        title="Lead time"
                        subtitle="distribuição das etapas"
                    >
                        <div className="grid gap-4 lg:grid-cols-[1fr_11rem]">
                            <Histogram
                                values={dashboard.flow.leadTime.distribution}
                            />
                            <dl className="grid content-center gap-3 text-sm">
                                <Stat
                                    label="Média"
                                    value={formatCompactDays(
                                        dashboard.flow.leadTime.averageSeconds,
                                    )}
                                />
                                <Stat
                                    label="Mediana"
                                    value={formatCompactDays(
                                        dashboard.flow.leadTime.medianSeconds,
                                    )}
                                />
                                <Stat
                                    label="Mínimo"
                                    value={formatCompactDays(
                                        dashboard.flow.leadTime.minimumSeconds,
                                    )}
                                />
                                <Stat
                                    label="Máximo"
                                    value={formatCompactDays(
                                        dashboard.flow.leadTime.maximumSeconds,
                                    )}
                                />
                            </dl>
                        </div>
                    </ChartPanel>
                </section>

                <section className="grid gap-px overflow-hidden rounded-xl border bg-border sm:grid-cols-2 xl:grid-cols-5">
                    <FooterMetric
                        icon={CalendarDays}
                        label="Previsão de conclusão (7 dias)"
                        value={`${formatInteger(dashboard.forecast.nextSevenDays)} etapas`}
                        tone="blue"
                    />
                    <FooterMetric
                        icon={CheckCircle2}
                        label="Throughput do período"
                        value={`${formatInteger(dashboard.flow.throughput.total)} etapas`}
                        tone="blue"
                    />
                    <FooterMetric
                        icon={AlertTriangle}
                        label="Previsões em risco"
                        value={formatInteger(dashboard.forecast.atRisk)}
                        tone="orange"
                    />
                    <FooterMetric
                        icon={Clock3}
                        label="Atraso médio"
                        value={`${dashboard.delivery.averageDelayDays.toFixed(1)} dias`}
                        tone="violet"
                    />
                    <FooterMetric
                        icon={Gauge}
                        label="Probabilidade média"
                        value={`${dashboard.forecast.averageProbability.toFixed(0)}%`}
                        tone="green"
                    />
                </section>
            </main>
        </>
    );
}

function FilterDialog({
    data,
    options,
    processing,
    onChange,
    onApply,
    onClear,
}: {
    data: Filters;
    options: DashboardData['options'];
    processing: boolean;
    onChange: (key: keyof Filters, value: string) => void;
    onApply: () => void;
    onClear: () => void;
}) {
    return (
        <DialogContent
            overlayClassName="bg-black/10"
            className="top-20 right-4 left-auto max-h-[calc(100dvh-6rem)] w-[calc(100%-2rem)] max-w-md translate-x-0 translate-y-0 overflow-y-auto sm:right-6"
        >
            <DialogHeader>
                <DialogTitle>Filtros do dashboard</DialogTitle>
            </DialogHeader>
            <div className="grid gap-4">
                <Field label="Período">
                    <Select
                        value={data.period}
                        onValueChange={(value) => onChange('period', value)}
                    >
                        <SelectTrigger>
                            <SelectValue />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem value="today">Hoje</SelectItem>
                            <SelectItem value="7_days">
                                Últimos 7 dias
                            </SelectItem>
                            <SelectItem value="current_month">
                                Mês atual
                            </SelectItem>
                            <SelectItem value="previous_month">
                                Mês anterior
                            </SelectItem>
                            <SelectItem value="custom">
                                Personalizado
                            </SelectItem>
                        </SelectContent>
                    </Select>
                </Field>
                {data.period === 'custom' && (
                    <div className="grid grid-cols-2 gap-3">
                        <Field label="Início">
                            <Input
                                type="date"
                                value={data.start}
                                onChange={(event) =>
                                    onChange('start', event.target.value)
                                }
                            />
                        </Field>
                        <Field label="Fim">
                            <Input
                                type="date"
                                value={data.end}
                                onChange={(event) =>
                                    onChange('end', event.target.value)
                                }
                            />
                        </Field>
                    </div>
                )}
                <FilterSelect
                    label="Dentista"
                    value={data.dentist_id}
                    onChange={(value) => onChange('dentist_id', value)}
                    options={options.dentists.map((option) => ({
                        value: option.id ?? '',
                        label: option.name,
                    }))}
                />
                <FilterSelect
                    label="Clínica"
                    value={data.clinic_id}
                    onChange={(value) => onChange('clinic_id', value)}
                    options={options.clinics.map((option) => ({
                        value: option.id ?? '',
                        label: option.name,
                    }))}
                />
                <FilterSelect
                    label="Tratamento"
                    value={data.treatment}
                    onChange={(value) => onChange('treatment', value)}
                    options={options.treatments.map((value) => ({
                        value,
                        label: value,
                    }))}
                />
                <FilterSelect
                    label="Etapa de produção"
                    value={data.production_stage_id}
                    onChange={(value) => onChange('production_stage_id', value)}
                    options={options.productionStages.map((option) => ({
                        value: option.id ?? '',
                        label: option.name,
                    }))}
                />
                <div className="grid grid-cols-2 gap-3">
                    <FilterSelect
                        label="Produção"
                        value={data.production_status}
                        onChange={(value) =>
                            onChange('production_status', value)
                        }
                        options={[
                            { value: 'not_started', label: 'Não iniciada' },
                            { value: 'in_production', label: 'Em produção' },
                            { value: 'completed', label: 'Finalizada' },
                        ]}
                    />
                    <FilterSelect
                        label="Prazo"
                        value={data.deadline_status}
                        onChange={(value) => onChange('deadline_status', value)}
                        options={[
                            { value: 'overdue', label: 'Atrasada' },
                            { value: 'due_soon', label: 'Prazo próximo' },
                            { value: 'on_time', label: 'No prazo' },
                        ]}
                    />
                </div>
                <div className="flex justify-between gap-3 border-t pt-4">
                    <Button variant="ghost" onClick={onClear}>
                        Limpar filtros
                    </Button>
                    <Button disabled={processing} onClick={onApply}>
                        {processing && <RefreshCw className="animate-spin" />}
                        Aplicar filtros
                    </Button>
                </div>
            </div>
        </DialogContent>
    );
}

function Field({ label, children }: { label: string; children: ReactNode }) {
    return (
        <label className="grid gap-1.5 text-sm font-medium">
            {label}
            {children}
        </label>
    );
}

function FilterSelect({
    label,
    value,
    onChange,
    options,
}: {
    label: string;
    value: string;
    onChange: (value: string) => void;
    options: { value: string; label: string }[];
}) {
    return (
        <Field label={label}>
            <Select value={value} onValueChange={onChange}>
                <SelectTrigger>
                    <SelectValue />
                </SelectTrigger>
                <SelectContent>
                    <SelectItem value="all">Todos</SelectItem>
                    {options
                        .filter((option) => option.value !== '')
                        .map((option) => (
                            <SelectItem key={option.value} value={option.value}>
                                {option.label}
                            </SelectItem>
                        ))}
                </SelectContent>
            </Select>
        </Field>
    );
}

function KpiCard({
    title,
    value,
    variation,
    trend,
    tone = 'default',
}: {
    title: string;
    value: string;
    variation: number | null | undefined;
    trend: TrendPoint[];
    tone?: 'default' | 'danger' | 'success';
}) {
    const good =
        variation !== null &&
        variation !== undefined &&
        (tone === 'danger' ? variation <= 0 : variation >= 0);
    const color =
        tone === 'danger'
            ? '#ef4444'
            : tone === 'success'
              ? '#16a34a'
              : '#2563eb';

    return (
        <Card className={PANEL}>
            <CardContent className="p-4">
                <p className="text-xs font-medium">{title}</p>
                <div className="mt-2 flex items-end gap-2">
                    <p
                        className={`text-2xl font-semibold tabular-nums ${
                            tone === 'danger'
                                ? 'text-red-600'
                                : tone === 'success'
                                  ? 'text-emerald-700'
                                  : ''
                        }`}
                    >
                        {value}
                    </p>
                    {variation !== null && variation !== undefined && (
                        <span
                            className={`mb-1 inline-flex items-center gap-0.5 text-xs font-medium ${
                                good ? 'text-emerald-600' : 'text-red-600'
                            }`}
                        >
                            {variation >= 0 ? (
                                <TrendingUp className="h-3 w-3" />
                            ) : (
                                <TrendingDown className="h-3 w-3" />
                            )}
                            {Math.abs(variation).toFixed(1)}%
                        </span>
                    )}
                </div>
                <p className="mt-1 text-xs text-muted-foreground">
                    vs. período anterior
                </p>
                <Sparkline
                    values={trend.map((item) => item.value)}
                    color={color}
                />
            </CardContent>
        </Card>
    );
}

function ChartPanel({
    title,
    subtitle,
    href,
    children,
}: {
    title: string;
    subtitle?: string;
    href?: string;
    children: ReactNode;
}) {
    return (
        <Card className={PANEL}>
            <CardHeader className="flex-row items-center justify-between px-4 py-3">
                <CardTitle className="text-sm">
                    {title}{' '}
                    {subtitle && (
                        <span className="font-normal text-muted-foreground">
                            ({subtitle})
                        </span>
                    )}
                </CardTitle>
                {href && (
                    <Link
                        href={href}
                        className="text-xs font-medium text-primary hover:underline"
                    >
                        Ver detalhes
                    </Link>
                )}
            </CardHeader>
            <CardContent className="px-4 pb-4">{children}</CardContent>
        </Card>
    );
}

function LineChart({
    series,
}: {
    series: {
        label: string;
        color: string;
        values: TrendPoint[];
        fill?: boolean;
    }[];
}) {
    const width = 520;
    const height = 190;
    const padding = { top: 16, right: 8, bottom: 28, left: 34 };
    const allValues = series.flatMap((item) =>
        item.values.map((point) => point.value),
    );
    const maximum = Math.max(1, ...allValues);
    const longest = Math.max(1, ...series.map((item) => item.values.length));
    const x = (index: number) =>
        padding.left +
        (index / Math.max(1, longest - 1)) *
            (width - padding.left - padding.right);
    const y = (value: number) =>
        height -
        padding.bottom -
        (value / maximum) * (height - padding.top - padding.bottom);

    return (
        <div>
            {series.length > 1 && (
                <div className="mb-2 flex gap-4 text-xs">
                    {series.map((item) => (
                        <span
                            key={item.label}
                            className="flex items-center gap-1.5"
                        >
                            <span
                                className="size-2 rounded-sm"
                                style={{ backgroundColor: item.color }}
                            />
                            {item.label}
                        </span>
                    ))}
                </div>
            )}
            <svg
                viewBox={`0 0 ${width} ${height}`}
                className="h-52 w-full"
                role="img"
                aria-label={series.map((item) => item.label).join(' e ')}
            >
                {[0, 0.25, 0.5, 0.75, 1].map((ratio) => (
                    <line
                        key={ratio}
                        x1={padding.left}
                        x2={width - padding.right}
                        y1={y(maximum * ratio)}
                        y2={y(maximum * ratio)}
                        stroke="currentColor"
                        className="text-slate-200 dark:text-slate-800"
                        strokeDasharray="3 3"
                    />
                ))}
                {series.map((item) => {
                    const points = item.values
                        .map((point, index) => `${x(index)},${y(point.value)}`)
                        .join(' ');
                    const area = `${x(0)},${height - padding.bottom} ${points} ${x(
                        Math.max(0, item.values.length - 1),
                    )},${height - padding.bottom}`;

                    return (
                        <g key={item.label}>
                            {item.fill && (
                                <polygon
                                    points={area}
                                    fill={item.color}
                                    opacity="0.12"
                                />
                            )}
                            <polyline
                                points={points}
                                fill="none"
                                stroke={item.color}
                                strokeWidth="2"
                                strokeLinejoin="round"
                            />
                            {item.values.map((point, index) => (
                                <circle
                                    key={`${item.label}-${point.date}`}
                                    cx={x(index)}
                                    cy={y(point.value)}
                                    r="2.5"
                                    fill={item.color}
                                />
                            ))}
                        </g>
                    );
                })}
                {series[0]?.values.map((point, index) => {
                    if (
                        index !== 0 &&
                        index !== series[0].values.length - 1 &&
                        index % Math.max(1, Math.ceil(longest / 5)) !== 0
                    ) {
                        return null;
                    }

                    return (
                        <text
                            key={point.date}
                            x={x(index)}
                            y={height - 6}
                            textAnchor="middle"
                            className="fill-muted-foreground text-[10px]"
                        >
                            {formatShortDate(point.date)}
                        </text>
                    );
                })}
            </svg>
        </div>
    );
}

function Sparkline({ values, color }: { values: number[]; color: string }) {
    const width = 180;
    const height = 38;
    const maximum = Math.max(1, ...values);
    const points = values
        .map(
            (value, index) =>
                `${(index / Math.max(1, values.length - 1)) * width},${
                    height - 4 - (value / maximum) * (height - 8)
                }`,
        )
        .join(' ');

    return (
        <svg viewBox={`0 0 ${width} ${height}`} className="mt-2 h-9 w-full">
            <polyline
                points={points}
                fill="none"
                stroke={color}
                strokeWidth="1.6"
            />
        </svg>
    );
}

function BarPanel({
    title,
    subtitle,
    items,
    maximum,
}: {
    title: string;
    subtitle?: string;
    items: {
        label: string;
        value: number;
        display: string;
        color: string;
    }[];
    maximum?: number;
}) {
    const limit = maximum ?? Math.max(1, ...items.map((item) => item.value));

    return (
        <Card className={PANEL}>
            <CardHeader className="px-4 py-3">
                <CardTitle className="text-sm">
                    {title}{' '}
                    {subtitle && (
                        <span className="font-normal text-muted-foreground">
                            ({subtitle})
                        </span>
                    )}
                </CardTitle>
            </CardHeader>
            <CardContent className="grid gap-3 px-4 pb-4">
                {items.length === 0 ? (
                    <p className="py-8 text-center text-sm text-muted-foreground">
                        Nenhum dado disponível no período.
                    </p>
                ) : (
                    items.map((item) => (
                        <div
                            key={item.label}
                            className="grid grid-cols-[minmax(7rem,0.8fr)_1.6fr_auto] items-center gap-3 text-xs"
                        >
                            <span className="truncate" title={item.label}>
                                {item.label}
                            </span>
                            <span className="h-2 overflow-hidden rounded-full bg-slate-100 dark:bg-slate-800">
                                <span
                                    className="block h-full rounded-full"
                                    style={{
                                        width: `${Math.max(
                                            item.value > 0 ? 2 : 0,
                                            (item.value / limit) * 100,
                                        )}%`,
                                        backgroundColor: item.color,
                                    }}
                                />
                            </span>
                            <span className="min-w-14 text-right tabular-nums">
                                {item.display}
                            </span>
                        </div>
                    ))
                )}
            </CardContent>
        </Card>
    );
}

function Histogram({ values }: { values: { label: string; value: number }[] }) {
    const maximum = Math.max(1, ...values.map((item) => item.value));

    return (
        <div className="flex h-48 items-end gap-3 border-b border-slate-300 px-2 dark:border-slate-700">
            {values.map((item) => (
                <div
                    key={item.label}
                    className="flex h-full min-w-0 flex-1 flex-col justify-end"
                >
                    <span className="mb-1 text-center text-[10px] text-muted-foreground">
                        {item.value}
                    </span>
                    <span
                        className="block rounded-t bg-blue-400/70"
                        style={{
                            height: `${Math.max(
                                item.value > 0 ? 5 : 0,
                                (item.value / maximum) * 85,
                            )}%`,
                        }}
                    />
                    <span className="py-2 text-center text-[10px]">
                        {item.label}
                    </span>
                </div>
            ))}
        </div>
    );
}

function FooterMetric({
    icon: Icon,
    label,
    value,
    tone,
}: {
    icon: typeof CalendarDays;
    label: string;
    value: string;
    tone: 'blue' | 'orange' | 'violet' | 'green';
}) {
    const classes = {
        blue: 'bg-blue-50 text-blue-600 dark:bg-blue-950/50',
        orange: 'bg-orange-50 text-orange-600 dark:bg-orange-950/50',
        violet: 'bg-violet-50 text-violet-600 dark:bg-violet-950/50',
        green: 'bg-green-50 text-green-600 dark:bg-green-950/50',
    }[tone];

    return (
        <div className="flex items-center gap-3 bg-card p-4">
            <span
                className={`flex size-10 shrink-0 items-center justify-center rounded-full ${classes}`}
            >
                <Icon className="h-5 w-5" />
            </span>
            <div className="min-w-0">
                <p className="truncate text-xs text-muted-foreground">
                    {label}
                </p>
                <p className="mt-1 font-semibold tabular-nums">{value}</p>
            </div>
        </div>
    );
}

function Stat({ label, value }: { label: string; value: string }) {
    return (
        <div className="flex justify-between gap-4">
            <dt className="text-muted-foreground">{label}</dt>
            <dd className="font-medium tabular-nums">{value}</dd>
        </div>
    );
}

function bottleneckImpact(metrics: StageMetric[]) {
    const weighted = metrics
        .map((stage) => ({
            label: stage.name,
            score:
                stage.overdue * 3 +
                stage.current +
                stage.averageSeconds / 3_600,
        }))
        .sort((first, second) => second.score - first.score)
        .slice(0, 5);
    const total = weighted.reduce((sum, item) => sum + item.score, 0);

    return weighted.map((item) => {
        const percentage = total === 0 ? 0 : (item.score / total) * 100;

        return {
            label: item.label,
            value: percentage,
            display: `${percentage.toFixed(0)}%`,
            color: '#ef4444',
        };
    });
}

function formatInteger(value: number) {
    return new Intl.NumberFormat('pt-BR').format(value);
}

function formatDate(value: string) {
    const [year, month, day] = value.split('-');

    return `${day}/${month}/${year}`;
}

function formatShortDate(value: string) {
    const [, month, day] = value.split('-');

    return `${day}/${month}`;
}

function formatDuration(seconds: number) {
    if (seconds <= 0) {
        return '0 min';
    }

    const hours = Math.floor(seconds / 3_600);
    const minutes = Math.round((seconds % 3_600) / 60);

    if (hours === 0) {
        return `${minutes} min`;
    }

    return minutes === 0 ? `${hours}h` : `${hours}h ${minutes}min`;
}

function formatCompactDays(seconds: number) {
    if (seconds <= 0) {
        return '0 dias';
    }

    const days = seconds / 86_400;

    if (days >= 1) {
        return `${days.toFixed(1).replace('.', ',')} dias`;
    }

    return formatDuration(seconds);
}

Dashboard.layout = {
    breadcrumbs: [{ title: 'Dashboard', href: '/admin' }],
};
