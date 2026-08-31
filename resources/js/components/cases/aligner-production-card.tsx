import { Link, useForm } from '@inertiajs/react';
import {
    AlertTriangle,
    ArrowRight,
    CalendarClock,
    CheckCircle2,
    Clock3,
    Eye,
    Play,
    Timer,
} from 'lucide-react';
import { useState } from 'react';
import { toast } from 'sonner';
import InputError from '@/components/input-error';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import type {
    CaseStage,
    ProductionLineStatus,
} from '@/pages/admin/cases/types';

type ActionType = 'start' | 'advance' | 'complete';
type SelectedAction = {
    type: ActionType;
    etapa: CaseStage;
    production: ProductionLineStatus;
} | null;

type DeadlineRisk = {
    level: 'critical' | 'high' | 'stalled' | 'normal';
    label: string;
};

type Props = {
    etapas: CaseStage[];
    productionLine: Record<string, ProductionLineStatus>;
    canManage: boolean;
    caseActive: boolean;
    title?: string;
    metadata?: Record<string, { patientName: string; caseId: string }>;
    column?: boolean;
    displayMode?: 'default' | 'line' | 'deadline';
    columnKey?: string;
    compact?: boolean;
    columnSummaryOverride?: string;
    columnAlert?: string;
    emptyMessage?: string;
};

const statusPresentation: Record<
    ProductionLineStatus['status'],
    { label: string; cardClassName: string; badgeClassName?: string }
> = {
    pending: { label: 'Pendente', cardClassName: 'bg-background' },
    overdue: {
        label: 'Atrasada',
        cardClassName:
            'border-red-300 bg-red-50 dark:border-red-900 dark:bg-red-950/40',
        badgeClassName:
            'border-red-300 bg-red-100 text-red-800 dark:border-red-800 dark:bg-red-950 dark:text-red-200',
    },
    due_soon: {
        label: 'Prazo próximo',
        cardClassName:
            'border-amber-300 bg-amber-50 dark:border-amber-900 dark:bg-amber-950/40',
        badgeClassName:
            'border-amber-300 bg-amber-100 text-amber-800 dark:border-amber-800 dark:bg-amber-950 dark:text-amber-200',
    },
    in_production: {
        label: 'Em produção',
        cardClassName:
            'border-blue-300 bg-blue-50 dark:border-blue-900 dark:bg-blue-950/40',
        badgeClassName:
            'border-blue-300 bg-blue-100 text-blue-800 dark:border-blue-800 dark:bg-blue-950 dark:text-blue-200',
    },
    completed: {
        label: 'Finalizada',
        cardClassName:
            'border-emerald-300 bg-emerald-50 dark:border-emerald-900 dark:bg-emerald-950/40',
        badgeClassName:
            'border-emerald-300 bg-emerald-100 text-emerald-800 dark:border-emerald-800 dark:bg-emerald-950 dark:text-emerald-200',
    },
};

export default function AlignerProductionCard({
    etapas,
    productionLine,
    canManage,
    caseActive,
    title = 'Etapas de alinhadores pares',
    metadata = {},
    column = false,
    displayMode = column ? 'line' : 'default',
    columnKey,
    compact = false,
    columnSummaryOverride,
    columnAlert,
    emptyMessage = 'Este caso não possui etapas de alinhadores.',
}: Props) {
    const [selectedAction, setSelectedAction] = useState<SelectedAction>(null);
    const [details, setDetails] = useState<{
        etapa: CaseStage;
        production: ProductionLineStatus;
        metadata: { patientName: string; caseId: string } | null;
    } | null>(null);
    const form = useForm({
        iniciado_em: '',
        concluido_em: '',
        proximo_iniciado_em: '',
    });

    function openAction(
        type: ActionType,
        etapa: CaseStage,
        production: ProductionLineStatus,
    ) {
        const now = currentLocalDateTime();

        form.clearErrors();
        form.setData({
            iniciado_em: now,
            concluido_em: now,
            proximo_iniciado_em: now,
        });
        setSelectedAction({ type, etapa, production });
    }

    function submitAction() {
        if (!selectedAction?.etapa.id) {
            return;
        }

        const actionType = selectedAction.type;
        form.post(
            `/admin/production/line/aligner-stages/${selectedAction.etapa.id}/${selectedAction.type}`,
            {
                preserveScroll: true,
                onSuccess: () => {
                    setSelectedAction(null);
                    form.reset();
                    toast.success(actionSuccessMessage(actionType));
                },
                onError: () =>
                    toast.error(
                        'Não foi possível atualizar a produção. Revise os dados informados.',
                    ),
            },
        );
    }

    const sortedEtapas = column
        ? [...etapas].sort((first, second) =>
              compareBoardStages(first, second, productionLine),
          )
        : etapas;
    const columnSummary = column
        ? (columnSummaryOverride ??
          (displayMode === 'deadline'
              ? summarizeDeadlineColumn(sortedEtapas, productionLine)
              : summarizeColumn(sortedEtapas, productionLine)))
        : null;
    const minimalBoardColumn =
        column &&
        (displayMode === 'line' || (displayMode === 'deadline' && compact));

    return (
        <>
            <div
                className={
                    minimalBoardColumn
                        ? 'flex min-h-0 w-[24rem] flex-1 shrink-0 flex-col self-start sm:w-[26rem]'
                        : 'contents'
                }
            >
                {minimalBoardColumn && (
                    <CardHeader className="mb-2 min-h-18 gap-2 rounded-xl border border-border/60 bg-muted px-4 py-3 shadow-sm dark:bg-muted/70">
                        <CardTitle className="flex items-start justify-between gap-3">
                            <span
                                className="notranslate leading-tight"
                                translate="no"
                            >
                                {title}
                            </span>
                            <Badge
                                variant="secondary"
                                aria-label={`${etapas.length} ${etapas.length === 1 ? 'item' : 'itens'} neste quadro`}
                            >
                                {etapas.length}
                            </Badge>
                        </CardTitle>
                        {columnSummary && (
                            <p className="text-xs text-muted-foreground">
                                {columnSummary}
                            </p>
                        )}
                        {columnAlert && (
                            <p
                                className="flex items-center gap-1.5 text-xs font-medium text-amber-700 dark:text-amber-300"
                                title="Sinalizado quando o quadro combina fila acima da média com maior permanência ou itens parados há mais de 48 horas."
                            >
                                <AlertTriangle className="h-3.5 w-3.5" />
                                {columnAlert}
                            </p>
                        )}
                    </CardHeader>
                )}
                <Card
                    className={
                        minimalBoardColumn
                            ? 'min-h-0 w-full flex-1 [scrollbar-gutter:stable] gap-2 overflow-x-hidden overflow-y-auto border-0 bg-muted py-3 shadow-none dark:bg-muted/70'
                            : column
                              ? `w-[24rem] shrink-0 self-start overflow-hidden border-slate-200 bg-slate-100/80 shadow-sm sm:w-[26rem] dark:border-slate-800 dark:bg-slate-900/65 ${displayMode === 'deadline' ? deadlineColumnClassName(columnKey) : ''}`
                              : undefined
                    }
                >
                    <CardHeader
                        className={
                            minimalBoardColumn
                                ? 'hidden'
                                : column
                                  ? 'sticky top-0 z-10 gap-2 border-b border-slate-200 bg-slate-50/95 backdrop-blur dark:border-slate-800 dark:bg-slate-950/90'
                                  : 'gap-2'
                        }
                    >
                        <CardTitle className="flex items-start justify-between gap-3">
                            <span
                                className="notranslate leading-tight"
                                translate="no"
                            >
                                {title}
                            </span>
                            <Badge
                                variant="secondary"
                                aria-label={`${etapas.length} ${etapas.length === 1 ? 'item' : 'itens'} neste quadro`}
                            >
                                {etapas.length}
                            </Badge>
                        </CardTitle>
                        {columnSummary && (
                            <p className="text-xs text-muted-foreground">
                                {columnSummary}
                            </p>
                        )}
                        {columnAlert && (
                            <p
                                className="flex items-center gap-1.5 text-xs font-medium text-amber-700 dark:text-amber-300"
                                title="Sinalizado quando o quadro combina fila acima da média com maior permanência ou itens parados há mais de 48 horas."
                            >
                                <AlertTriangle className="h-3.5 w-3.5" />
                                {columnAlert}
                            </p>
                        )}
                    </CardHeader>
                    <CardContent
                        className={
                            minimalBoardColumn
                                ? 'bg-transparent pr-7 pb-3 pl-3'
                                : column
                                  ? 'bg-slate-100/65 dark:bg-slate-900/45'
                                  : undefined
                        }
                    >
                        {etapas.length === 0 ? (
                            <div className="rounded-lg border border-dashed py-10 text-center text-sm text-muted-foreground">
                                {emptyMessage}
                            </div>
                        ) : (
                            <ol
                                className={
                                    column
                                        ? 'grid min-w-0 grid-cols-[minmax(0,1fr)] gap-4'
                                        : 'grid gap-4 md:grid-cols-2 xl:grid-cols-3'
                                }
                            >
                                {sortedEtapas.map((etapa) => {
                                    const production =
                                        productionLine[etapa.id ?? ''] ??
                                        fallbackStatus(etapa);

                                    return (
                                        <AlignerStageItem
                                            key={etapa.id ?? etapa.etapa}
                                            etapa={etapa}
                                            production={production}
                                            canManage={canManage && caseActive}
                                            metadata={
                                                metadata[etapa.id ?? ''] ?? null
                                            }
                                            boardMode={column}
                                            displayMode={displayMode}
                                            compact={compact}
                                            onAction={openAction}
                                            onDetails={() =>
                                                setDetails({
                                                    etapa,
                                                    production,
                                                    metadata:
                                                        metadata[
                                                            etapa.id ?? ''
                                                        ] ?? null,
                                                })
                                            }
                                        />
                                    );
                                })}
                            </ol>
                        )}
                    </CardContent>
                </Card>
            </div>

            <ProductionActionDialog
                action={selectedAction}
                processing={form.processing}
                data={form.data}
                errors={form.errors}
                onDataChange={form.setData}
                onOpenChange={(open) => {
                    if (!open && !form.processing) {
                        setSelectedAction(null);
                        form.clearErrors();
                    }
                }}
                onConfirm={submitAction}
            />

            <ProductionDetailsDialog
                details={details}
                canManage={canManage && caseActive}
                onAction={(type, etapa, production) => {
                    setDetails(null);
                    openAction(type, etapa, production);
                }}
                onOpenChange={(open) => !open && setDetails(null)}
            />
        </>
    );
}

function AlignerStageItem({
    etapa,
    production,
    canManage,
    metadata,
    boardMode,
    displayMode,
    compact,
    onAction,
    onDetails,
}: {
    etapa: CaseStage;
    production: ProductionLineStatus;
    canManage: boolean;
    metadata: { patientName: string; caseId: string } | null;
    boardMode: boolean;
    displayMode: 'default' | 'line' | 'deadline';
    compact: boolean;
    onAction: (
        type: ActionType,
        etapa: CaseStage,
        production: ProductionLineStatus,
    ) => void;
    onDetails: () => void;
}) {
    const presentation = statusPresentation[production.status];
    const deadlineDescription = deadlineRelativeDescription(etapa.prazo_saida);
    const currentStartedAt = currentMovementStartedAt(production);
    const primaryAction = productionAction(production);
    const PrimaryActionIcon = primaryAction?.icon;

    if (displayMode === 'deadline' && compact) {
        return (
            <CompactDeadlineStageItem
                etapa={etapa}
                production={production}
                metadata={metadata}
                onDetails={onDetails}
            />
        );
    }

    if (displayMode === 'deadline') {
        return (
            <DeadlineStageItem
                etapa={etapa}
                production={production}
                metadata={metadata}
                canManage={canManage}
                primaryAction={primaryAction}
                onAction={onAction}
                onDetails={onDetails}
            />
        );
    }

    if (boardMode && compact) {
        return (
            <CompactLineStageItem
                etapa={etapa}
                production={production}
                metadata={metadata}
                onDetails={onDetails}
            />
        );
    }

    if (boardMode) {
        return (
            <li
                className={`rounded-lg border-l-4 p-4 ${presentation.cardClassName}`}
            >
                <div className="flex items-start justify-between gap-3">
                    <div className="min-w-0">
                        <p
                            className="truncate font-semibold"
                            title={metadata?.patientName}
                        >
                            {metadata?.patientName ?? 'Paciente não disponível'}
                        </p>
                        <p className="mt-0.5 text-sm text-muted-foreground">
                            Alinhador — Etapa {etapa.etapa}
                        </p>
                    </div>
                    <StatusBadge
                        production={production}
                        deadline={etapa.prazo_saida}
                    />
                </div>

                <div className="mt-4 grid gap-3">
                    <div>
                        <div className="flex items-center gap-2 text-xs font-medium text-muted-foreground">
                            <CalendarClock className="h-4 w-4" />
                            Prazo de entrega
                        </div>
                        <p className="mt-1 font-medium">
                            {formatDate(etapa.prazo_saida)}
                        </p>
                        <p
                            className={`mt-0.5 text-sm ${production.status === 'overdue' ? 'font-medium text-red-700 dark:text-red-300' : 'text-muted-foreground'}`}
                        >
                            {deadlineDescription}
                        </p>
                    </div>

                    {currentStartedAt && (
                        <div className="flex items-start gap-2 text-sm">
                            <Timer className="mt-0.5 h-4 w-4 shrink-0 text-muted-foreground" />
                            <p>
                                Nesta fase há{' '}
                                <span className="font-medium">
                                    {formatElapsedTime(currentStartedAt)}
                                </span>
                            </p>
                        </div>
                    )}

                    {production.status === 'completed' &&
                        production.completed_at && (
                            <div className="flex items-start gap-2 text-sm">
                                <CheckCircle2 className="mt-0.5 h-4 w-4 shrink-0 text-emerald-600" />
                                <p>
                                    Concluído{' '}
                                    {formatRelativeDateTime(
                                        production.completed_at,
                                    )}
                                </p>
                            </div>
                        )}
                </div>

                {canManage && primaryAction && PrimaryActionIcon && (
                    <Button
                        type="button"
                        className="mt-5 h-auto min-h-9 w-full py-2 text-center whitespace-normal"
                        onClick={() =>
                            onAction(primaryAction.type, etapa, production)
                        }
                    >
                        <PrimaryActionIcon className="h-4 w-4" />
                        {primaryAction.label}
                    </Button>
                )}

                <div className="mt-2 flex items-center justify-between gap-2">
                    <Button
                        type="button"
                        variant="ghost"
                        size="sm"
                        onClick={onDetails}
                    >
                        <Eye className="h-4 w-4" />
                        Detalhes
                    </Button>
                    {metadata && (
                        <Button type="button" variant="link" size="sm" asChild>
                            <Link href={`/admin/cases/${metadata.caseId}`}>
                                Ver caso
                            </Link>
                        </Button>
                    )}
                </div>
            </li>
        );
    }

    return (
        <li
            className={`rounded-lg border-l-4 p-4 shadow-sm transition-[border-color,box-shadow,transform] hover:-translate-y-0.5 hover:shadow-md ${presentation.cardClassName}`}
        >
            <div className="flex items-start justify-between gap-3">
                <div className="min-w-0">
                    <h3 className="font-semibold">
                        Etapa de alinhadores {etapa.etapa}
                    </h3>
                    <p className="mt-0.5 text-sm text-muted-foreground">
                        {production.current_stage
                            ? `${production.current_stage.nome} em andamento`
                            : production.status === 'completed'
                              ? 'Produção finalizada'
                              : 'Produção ainda não iniciada'}
                    </p>
                </div>
                <StatusBadge
                    production={production}
                    deadline={etapa.prazo_saida}
                />
            </div>

            <div className="mt-4 rounded-md border bg-background/70 p-3">
                <div className="flex items-center gap-2 text-xs font-medium text-muted-foreground">
                    <CalendarClock className="h-4 w-4" />
                    Prazo de entrega
                </div>
                <div className="mt-1 flex flex-wrap items-baseline justify-between gap-2">
                    <p className="font-medium">
                        {formatDate(etapa.prazo_saida)}
                    </p>
                    <p
                        className={`text-sm ${production.status === 'overdue' ? 'font-medium text-red-700 dark:text-red-300' : 'text-muted-foreground'}`}
                    >
                        {deadlineDescription}
                    </p>
                </div>
            </div>

            <ProductionProgress production={production} />

            <div className="mt-4 grid gap-2 text-sm">
                {currentStartedAt && (
                    <div className="flex items-start gap-2">
                        <Timer className="mt-0.5 h-4 w-4 shrink-0 text-muted-foreground" />
                        <p>
                            Nesta fase há{' '}
                            <span className="font-medium">
                                {formatElapsedTime(currentStartedAt)}
                            </span>
                        </p>
                    </div>
                )}
                {production.status === 'completed' &&
                    production.completed_at && (
                        <>
                            <div className="flex items-start gap-2">
                                <CheckCircle2 className="mt-0.5 h-4 w-4 shrink-0 text-emerald-600" />
                                <p>
                                    Finalizada em{' '}
                                    <span className="font-medium">
                                        {formatDateTime(
                                            production.completed_at,
                                        )}
                                    </span>
                                </p>
                            </div>
                            {productionDuration(production) && (
                                <div className="flex items-start gap-2">
                                    <Clock3 className="mt-0.5 h-4 w-4 shrink-0 text-muted-foreground" />
                                    <p>
                                        Duração total:{' '}
                                        <span className="font-medium">
                                            {productionDuration(production)}
                                        </span>
                                    </p>
                                </div>
                            )}
                        </>
                    )}
            </div>

            {canManage && primaryAction && PrimaryActionIcon && (
                <Button
                    type="button"
                    className="mt-5 h-auto min-h-9 w-full py-2 text-center whitespace-normal"
                    onClick={() =>
                        onAction(primaryAction.type, etapa, production)
                    }
                >
                    <PrimaryActionIcon className="h-4 w-4" />
                    {primaryAction.label}
                </Button>
            )}

            <div className="mt-2 flex justify-end">
                <Button
                    type="button"
                    variant="ghost"
                    size="sm"
                    onClick={onDetails}
                >
                    <Eye className="h-4 w-4" />
                    Ver histórico da produção
                </Button>
            </div>
        </li>
    );
}

function StatusBadge({
    production,
    deadline,
}: {
    production: ProductionLineStatus;
    deadline: string;
}) {
    const presentation = statusPresentation[production.status];
    const Icon =
        production.status === 'overdue'
            ? AlertTriangle
            : production.status === 'completed'
              ? CheckCircle2
              : production.status === 'in_production'
                ? Timer
                : Clock3;

    return (
        <Badge
            variant="outline"
            className={`${presentation.badgeClassName ?? ''} max-w-[10.5rem]`}
        >
            <Icon />
            <span className="truncate">
                {statusLabel(production.status, deadline)}
            </span>
        </Badge>
    );
}

function DeadlineStageItem({
    etapa,
    production,
    metadata,
    canManage,
    primaryAction,
    onAction,
    onDetails,
}: {
    etapa: CaseStage;
    production: ProductionLineStatus;
    metadata: { patientName: string; caseId: string } | null;
    canManage: boolean;
    primaryAction: ReturnType<typeof productionAction>;
    onAction: (
        type: ActionType,
        etapa: CaseStage,
        production: ProductionLineStatus,
    ) => void;
    onDetails: () => void;
}) {
    const presentation = statusPresentation[production.status];
    const PrimaryActionIcon = primaryAction?.icon;
    const currentStartedAt = currentMovementStartedAt(production);
    const risk = deadlineRisk(etapa, production);

    return (
        <li
            className={`rounded-lg border-l-4 p-4 shadow-sm transition-[border-color,box-shadow,transform] hover:-translate-y-0.5 hover:shadow-md ${presentation.cardClassName}`}
        >
            <div className="flex items-start justify-between gap-3">
                <div className="min-w-0">
                    <p
                        className="truncate font-semibold"
                        title={metadata?.patientName}
                    >
                        {metadata?.patientName ?? 'Paciente não disponível'}
                    </p>
                    <p className="mt-0.5 text-sm text-muted-foreground">
                        Alinhador — Etapa {etapa.etapa}
                    </p>
                </div>
                <RiskBadge risk={risk} />
            </div>

            <div className="mt-4 rounded-md border bg-background/80 p-3">
                <div className="flex items-center gap-2 text-xs font-medium text-muted-foreground">
                    <CalendarClock className="h-4 w-4" />
                    Prazo de entrega
                </div>
                <p className="mt-1 text-lg font-semibold">
                    {formatDate(etapa.prazo_saida)}
                </p>
                <p
                    className={`mt-0.5 text-sm ${production.status === 'overdue' ? 'font-semibold text-red-700 dark:text-red-300' : 'text-muted-foreground'}`}
                >
                    {deadlineRelativeDescription(etapa.prazo_saida)}
                </p>
            </div>

            <div className="mt-4 grid gap-2 text-sm">
                <div className="flex items-start gap-2">
                    <Timer className="mt-0.5 h-4 w-4 shrink-0 text-muted-foreground" />
                    <p>
                        {production.current_stage ? (
                            <>
                                Em{' '}
                                <span className="font-medium">
                                    {production.current_stage.nome}
                                </span>
                                {currentStartedAt
                                    ? ` há ${formatElapsedTime(currentStartedAt)}`
                                    : ''}
                            </>
                        ) : (
                            <span className="font-medium">
                                Produção não iniciada
                            </span>
                        )}
                    </p>
                </div>
                {production.next_stage && (
                    <p className="pl-6 text-xs text-muted-foreground">
                        Próxima fase: {production.next_stage.nome}
                    </p>
                )}
            </div>

            {canManage && primaryAction && PrimaryActionIcon && (
                <Button
                    type="button"
                    className="mt-5 h-auto min-h-9 w-full py-2 text-center whitespace-normal"
                    onClick={() =>
                        onAction(primaryAction.type, etapa, production)
                    }
                >
                    <PrimaryActionIcon className="h-4 w-4" />
                    {primaryAction.label}
                </Button>
            )}

            <div className="mt-2 flex items-center justify-between gap-2">
                <Button
                    type="button"
                    variant="ghost"
                    size="sm"
                    onClick={onDetails}
                >
                    <Eye className="h-4 w-4" />
                    Detalhes
                </Button>
                {metadata && (
                    <Button type="button" variant="link" size="sm" asChild>
                        <Link href={`/admin/cases/${metadata.caseId}`}>
                            Ver caso
                        </Link>
                    </Button>
                )}
            </div>
        </li>
    );
}

function CompactDeadlineStageItem({
    etapa,
    production,
    metadata,
    onDetails,
}: {
    etapa: CaseStage;
    production: ProductionLineStatus;
    metadata: { patientName: string; caseId: string } | null;
    onDetails: () => void;
}) {
    const presentation = statusPresentation[production.status];
    const currentStartedAt = currentMovementStartedAt(production);

    return (
        <li>
            <button
                type="button"
                className={`w-full max-w-full overflow-hidden rounded-lg border-l-4 p-3 text-left shadow-sm transition-shadow hover:shadow-md focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none ${presentation.cardClassName}`}
                onClick={onDetails}
            >
                <span className="flex min-w-0 items-start justify-between gap-3">
                    <span className="flex min-w-0 items-start gap-2">
                        <span
                            className="flex size-7 shrink-0 items-center justify-center rounded-full bg-slate-800 text-xs font-semibold text-white dark:bg-slate-200 dark:text-slate-900"
                            aria-label={`Etapa ${etapa.etapa}`}
                        >
                            {etapa.etapa}
                        </span>
                        <span className="min-w-0">
                            <span className="block truncate font-semibold">
                                {metadata?.patientName ??
                                    'Paciente não disponível'}
                            </span>
                            <span className="block text-xs text-muted-foreground">
                                {formatDate(etapa.prazo_saida)} ·{' '}
                                {deadlineRelativeDescription(etapa.prazo_saida)}
                            </span>
                        </span>
                    </span>
                    <StatusBadge
                        production={production}
                        deadline={etapa.prazo_saida}
                    />
                </span>
                <span className="mt-2 block text-xs text-muted-foreground">
                    {production.current_stage
                        ? `${production.current_stage.nome}${currentStartedAt ? ` há ${formatElapsedTime(currentStartedAt)}` : ''}`
                        : 'Produção não iniciada'}
                </span>
            </button>
        </li>
    );
}

function CompactLineStageItem({
    etapa,
    production,
    metadata,
    onDetails,
}: {
    etapa: CaseStage;
    production: ProductionLineStatus;
    metadata: { patientName: string; caseId: string } | null;
    onDetails: () => void;
}) {
    const presentation = statusPresentation[production.status];
    const currentStartedAt = currentMovementStartedAt(production);

    return (
        <li>
            <button
                type="button"
                className={`w-full max-w-full overflow-hidden rounded-lg border-l-4 p-3 text-left shadow-sm transition-shadow hover:shadow-md focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none ${presentation.cardClassName}`}
                onClick={onDetails}
            >
                <div className="flex min-w-0 items-start justify-between gap-3">
                    <span className="flex min-w-0 items-start gap-2">
                        <span
                            className="flex size-7 shrink-0 items-center justify-center rounded-full bg-slate-800 text-xs font-semibold text-white dark:bg-slate-200 dark:text-slate-900"
                            aria-label={`Etapa ${etapa.etapa}`}
                        >
                            {etapa.etapa}
                        </span>
                        <span className="min-w-0">
                            <span className="block truncate font-semibold">
                                {metadata?.patientName ??
                                    'Paciente não disponível'}
                            </span>
                            <span className="block text-xs text-muted-foreground">
                                {deadlineRelativeDescription(etapa.prazo_saida)}
                            </span>
                        </span>
                    </span>
                    <StatusBadge
                        production={production}
                        deadline={etapa.prazo_saida}
                    />
                </div>
                <span className="mt-2 block text-xs text-muted-foreground">
                    {currentStartedAt
                        ? `Na fase há ${formatElapsedTime(currentStartedAt)}`
                        : 'Produção não iniciada'}
                </span>
            </button>
        </li>
    );
}

function RiskBadge({ risk }: { risk: DeadlineRisk }) {
    const Icon =
        risk.level === 'critical'
            ? AlertTriangle
            : risk.level === 'high'
              ? CalendarClock
              : risk.level === 'stalled'
                ? Timer
                : Clock3;
    const className = {
        critical:
            'border-red-300 bg-red-100 text-red-800 dark:border-red-800 dark:bg-red-950 dark:text-red-200',
        high: 'border-amber-300 bg-amber-100 text-amber-800 dark:border-amber-800 dark:bg-amber-950 dark:text-amber-200',
        stalled:
            'border-violet-300 bg-violet-100 text-violet-800 dark:border-violet-800 dark:bg-violet-950 dark:text-violet-200',
        normal: 'bg-background text-muted-foreground',
    }[risk.level];

    return (
        <Badge variant="outline" className={`${className} max-w-[10.5rem]`}>
            <Icon />
            <span className="truncate">{risk.label}</span>
        </Badge>
    );
}

function ProductionProgress({
    production,
}: {
    production: ProductionLineStatus;
}) {
    const completedStages = production.history.filter(
        (movement) => movement.concluido_em !== null,
    );
    const currentMovement = production.history.find(
        (movement) => movement.concluido_em === null,
    );
    const steps = [
        ...completedStages.map((movement) => ({
            key: movement.id ?? movement.iniciado_em,
            name: movement.production_stage?.nome ?? 'Etapa removida',
            state: 'completed' as const,
        })),
        ...(currentMovement
            ? [
                  {
                      key: currentMovement.id ?? currentMovement.iniciado_em,
                      name:
                          currentMovement.production_stage?.nome ??
                          'Etapa atual',
                      state: 'current' as const,
                  },
              ]
            : []),
        ...(production.next_stage
            ? [
                  {
                      key: `next-${production.next_stage.id}`,
                      name: production.next_stage.nome,
                      state: 'next' as const,
                  },
              ]
            : []),
    ];

    if (steps.length === 0) {
        return (
            <p className="mt-4 rounded-md border border-dashed p-3 text-sm text-muted-foreground">
                A produção ainda não foi iniciada.
            </p>
        );
    }

    return (
        <div className="mt-4">
            <p className="text-xs font-medium tracking-wide text-muted-foreground uppercase">
                Progresso da produção
            </p>
            <ol
                className="mt-2 flex flex-wrap items-center gap-2"
                aria-label="Progresso da produção"
            >
                {steps.map((step, index) => (
                    <li
                        key={step.key}
                        className="flex min-w-0 items-center gap-2"
                    >
                        <span
                            className={`inline-flex max-w-40 items-center gap-1.5 rounded-full border px-2.5 py-1 text-xs font-medium ${
                                step.state === 'completed'
                                    ? 'border-emerald-300 bg-emerald-50 text-emerald-800 dark:border-emerald-800 dark:bg-emerald-950 dark:text-emerald-200'
                                    : step.state === 'current'
                                      ? 'border-blue-300 bg-blue-50 text-blue-800 dark:border-blue-800 dark:bg-blue-950 dark:text-blue-200'
                                      : 'bg-muted text-muted-foreground'
                            }`}
                        >
                            {step.state === 'completed' ? (
                                <CheckCircle2 className="h-3.5 w-3.5 shrink-0" />
                            ) : step.state === 'current' ? (
                                <Timer className="h-3.5 w-3.5 shrink-0" />
                            ) : (
                                <Clock3 className="h-3.5 w-3.5 shrink-0" />
                            )}
                            <span className="truncate" title={step.name}>
                                {step.name}
                            </span>
                        </span>
                        {index < steps.length - 1 && (
                            <ArrowRight
                                className="h-3.5 w-3.5 shrink-0 text-muted-foreground"
                                aria-hidden
                            />
                        )}
                    </li>
                ))}
            </ol>
        </div>
    );
}

function ProductionActionDialog({
    action,
    processing,
    data,
    errors,
    onDataChange,
    onOpenChange,
    onConfirm,
}: {
    action: SelectedAction;
    processing: boolean;
    data: {
        iniciado_em: string;
        concluido_em: string;
        proximo_iniciado_em: string;
    };
    errors: Partial<Record<string, string>>;
    onDataChange: (
        field: 'iniciado_em' | 'concluido_em' | 'proximo_iniciado_em',
        value: string,
    ) => void;
    onOpenChange: (open: boolean) => void;
    onConfirm: () => void;
}) {
    if (!action) {
        return null;
    }

    const isStart = action.type === 'start';
    const isAdvance = action.type === 'advance';
    const title = isStart
        ? 'Iniciar produção?'
        : isAdvance
          ? 'Avançar na linha de produção?'
          : 'Concluir produção?';

    return (
        <Dialog open onOpenChange={onOpenChange}>
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>{title}</DialogTitle>
                    <DialogDescription>
                        {isStart
                            ? `A etapa ${action.etapa.etapa} entrará em ${action.production.next_stage?.nome ?? 'a primeira etapa ativa da produção'}.`
                            : isAdvance
                              ? `A etapa atual será concluída e a produção seguirá para ${action.production.next_stage?.nome}.`
                              : 'A etapa atual será concluída e esta etapa de alinhadores será marcada como finalizada.'}
                    </DialogDescription>
                </DialogHeader>

                <div className="grid gap-4 py-2">
                    {isStart ? (
                        <DateTimeField
                            id="iniciado_em"
                            label="Início da produção"
                            value={data.iniciado_em}
                            error={errors.iniciado_em}
                            disabled={processing}
                            onChange={(value) =>
                                onDataChange('iniciado_em', value)
                            }
                        />
                    ) : (
                        <>
                            <DateTimeField
                                id="concluido_em"
                                label={
                                    isAdvance
                                        ? 'Término da etapa atual'
                                        : 'Conclusão da produção'
                                }
                                value={data.concluido_em}
                                error={errors.concluido_em}
                                disabled={processing}
                                onChange={(value) =>
                                    onDataChange('concluido_em', value)
                                }
                            />
                            {isAdvance && (
                                <DateTimeField
                                    id="proximo_iniciado_em"
                                    label="Início da próxima etapa"
                                    value={data.proximo_iniciado_em}
                                    error={errors.proximo_iniciado_em}
                                    disabled={processing}
                                    onChange={(value) =>
                                        onDataChange(
                                            'proximo_iniciado_em',
                                            value,
                                        )
                                    }
                                />
                            )}
                        </>
                    )}
                    <InputError message={errors.id} />
                </div>

                <DialogFooter>
                    <DialogClose asChild>
                        <Button variant="outline" disabled={processing}>
                            Cancelar
                        </Button>
                    </DialogClose>
                    <Button disabled={processing} onClick={onConfirm}>
                        {processing && <Spinner className="mr-2" />}
                        {isStart
                            ? 'Confirmar início'
                            : isAdvance
                              ? 'Confirmar avanço'
                              : 'Confirmar conclusão'}
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    );
}

function ProductionDetailsDialog({
    details,
    canManage,
    onAction,
    onOpenChange,
}: {
    details: {
        etapa: CaseStage;
        production: ProductionLineStatus;
        metadata: { patientName: string; caseId: string } | null;
    } | null;
    canManage: boolean;
    onAction: (
        type: ActionType,
        etapa: CaseStage,
        production: ProductionLineStatus,
    ) => void;
    onOpenChange: (open: boolean) => void;
}) {
    if (!details) {
        return null;
    }

    const presentation = statusPresentation[details.production.status];
    const primaryAction = productionAction(details.production);
    const PrimaryActionIcon = primaryAction?.icon;

    return (
        <Dialog open onOpenChange={onOpenChange}>
            <DialogContent className="max-h-[85vh] overflow-y-auto sm:max-w-2xl">
                <DialogHeader>
                    <DialogTitle>Detalhes da produção</DialogTitle>
                    <DialogDescription>
                        Situação atual e histórico percorrido na linha de
                        produção.
                    </DialogDescription>
                </DialogHeader>

                <div className="grid gap-5">
                    <div className="grid gap-4 rounded-lg border p-4 sm:grid-cols-2">
                        <Detail
                            label="Paciente"
                            value={
                                details.metadata?.patientName ??
                                'Paciente não disponível'
                            }
                        />
                        <Detail
                            label="Etapa do alinhador"
                            value={`Alinhador ${details.etapa.etapa}`}
                        />
                        <Detail label="Situação" value={presentation.label} />
                        <Detail
                            label="Prazo de entrega"
                            value={formatDate(details.etapa.prazo_saida)}
                        />
                    </div>

                    <div className="flex flex-wrap gap-2">
                        {details.metadata && (
                            <Button type="button" variant="outline" asChild>
                                <Link
                                    href={`/admin/cases/${details.metadata.caseId}`}
                                >
                                    Ver caso
                                </Link>
                            </Button>
                        )}
                        {canManage && primaryAction && PrimaryActionIcon && (
                            <Button
                                type="button"
                                onClick={() =>
                                    onAction(
                                        primaryAction.type,
                                        details.etapa,
                                        details.production,
                                    )
                                }
                            >
                                <PrimaryActionIcon className="h-4 w-4" />
                                {primaryAction.label}
                            </Button>
                        )}
                    </div>

                    <div>
                        <h3 className="text-sm font-semibold">
                            Histórico de produção
                        </h3>
                        {details.production.history.length === 0 ? (
                            <p className="mt-3 rounded-lg border border-dashed p-5 text-center text-sm text-muted-foreground">
                                A produção ainda não foi iniciada.
                            </p>
                        ) : (
                            <ol className="mt-3 grid gap-3">
                                {details.production.history.map(
                                    (movement, index) => (
                                        <li
                                            key={
                                                movement.id ??
                                                `${movement.iniciado_em}-${index}`
                                            }
                                            className="flex gap-3 rounded-lg border p-4"
                                        >
                                            <Clock3 className="mt-0.5 h-4 w-4 shrink-0 text-muted-foreground" />
                                            <div className="grid min-w-0 flex-1 gap-2 sm:grid-cols-2">
                                                <p className="font-medium sm:col-span-2">
                                                    {movement.production_stage
                                                        ?.nome ??
                                                        'Etapa removida'}
                                                </p>
                                                <Detail
                                                    label="Início"
                                                    value={formatDateTime(
                                                        movement.iniciado_em,
                                                    )}
                                                />
                                                <Detail
                                                    label="Término"
                                                    value={
                                                        movement.concluido_em
                                                            ? formatDateTime(
                                                                  movement.concluido_em,
                                                              )
                                                            : 'Em andamento'
                                                    }
                                                />
                                            </div>
                                        </li>
                                    ),
                                )}
                            </ol>
                        )}
                    </div>
                </div>

                <DialogFooter>
                    <DialogClose asChild>
                        <Button>Fechar</Button>
                    </DialogClose>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    );
}

function DateTimeField({
    id,
    label,
    value,
    error,
    disabled,
    onChange,
}: {
    id: string;
    label: string;
    value: string;
    error?: string;
    disabled: boolean;
    onChange: (value: string) => void;
}) {
    return (
        <div className="grid gap-2">
            <Label htmlFor={id}>{label}</Label>
            <Input
                id={id}
                type="datetime-local"
                value={value}
                disabled={disabled}
                aria-invalid={Boolean(error)}
                onChange={(event) => onChange(event.target.value)}
            />
            <InputError message={error} />
        </div>
    );
}

function Detail({ label, value }: { label: string; value: string }) {
    return (
        <div>
            <dt className="text-xs font-medium tracking-wide text-muted-foreground uppercase">
                {label}
            </dt>
            <dd className="mt-1 text-sm break-words">{value}</dd>
        </div>
    );
}

function fallbackStatus(etapa: CaseStage): ProductionLineStatus {
    return {
        status: etapa.data_saida ? 'completed' : 'pending',
        completed_at: null,
        current_stage: null,
        next_stage: null,
        history: [],
        can_start: false,
        can_advance: false,
        can_complete: false,
    };
}

function productionAction(production: ProductionLineStatus) {
    if (production.can_start) {
        return {
            type: 'start' as const,
            label: 'Iniciar produção',
            icon: Play,
        };
    }

    if (production.can_advance) {
        return {
            type: 'advance' as const,
            label: production.next_stage
                ? `Avançar para ${production.next_stage.nome}`
                : 'Avançar etapa',
            icon: ArrowRight,
        };
    }

    if (production.can_complete) {
        return {
            type: 'complete' as const,
            label: 'Concluir produção',
            icon: CheckCircle2,
        };
    }

    return null;
}

function actionSuccessMessage(action: ActionType) {
    return {
        start: 'Produção iniciada.',
        advance: 'Produção avançada para a próxima etapa.',
        complete: 'Produção concluída.',
    }[action];
}

function statusLabel(status: ProductionLineStatus['status'], deadline: string) {
    if (status === 'overdue') {
        const days = Math.abs(deadlineDifferenceInDays(deadline));

        return days === 1 ? '1 dia atrasada' : `${days} dias atrasada`;
    }

    return statusPresentation[status].label;
}

function deadlineRelativeDescription(deadline: string) {
    const days = deadlineDifferenceInDays(deadline);

    if (days < 0) {
        const overdueDays = Math.abs(days);

        return overdueDays === 1
            ? '1 dia de atraso'
            : `${overdueDays} dias de atraso`;
    }

    if (days === 0) {
        return 'Vence hoje';
    }

    if (days === 1) {
        return 'Vence amanhã';
    }

    return `Faltam ${days} dias`;
}

function deadlineDifferenceInDays(deadline: string) {
    const today = new Date();
    const todayUtc = Date.UTC(
        today.getFullYear(),
        today.getMonth(),
        today.getDate(),
    );
    const [year, month, day] = deadline.split('-').map(Number);
    const deadlineUtc = Date.UTC(year, month - 1, day);

    return Math.round((deadlineUtc - todayUtc) / 86_400_000);
}

function currentMovementStartedAt(production: ProductionLineStatus) {
    const openMovements = production.history.filter(
        (movement) => movement.concluido_em === null,
    );

    return openMovements.reduce<string | null>((latest, movement) => {
        if (
            latest === null ||
            new Date(movement.iniciado_em).getTime() >
                new Date(latest).getTime()
        ) {
            return movement.iniciado_em;
        }

        return latest;
    }, null);
}

function productionDuration(production: ProductionLineStatus) {
    if (production.history.length === 0 || production.completed_at === null) {
        return null;
    }

    const firstStartedAt = production.history.reduce(
        (earliest, movement) =>
            new Date(movement.iniciado_em).getTime() <
            new Date(earliest).getTime()
                ? movement.iniciado_em
                : earliest,
        production.history[0].iniciado_em,
    );
    const duration = Math.max(
        0,
        new Date(production.completed_at).getTime() -
            new Date(firstStartedAt).getTime(),
    );

    return formatCompactDuration(duration);
}

function formatElapsedTime(startedAt: string) {
    const elapsedMinutes = Math.max(
        0,
        Math.floor((Date.now() - new Date(startedAt).getTime()) / 60_000),
    );
    const days = Math.floor(elapsedMinutes / 1_440);
    const hours = Math.floor((elapsedMinutes % 1_440) / 60);
    const minutes = elapsedMinutes % 60;

    if (days > 0) {
        return hours > 0
            ? `${days} ${days === 1 ? 'dia' : 'dias'} e ${hours}h`
            : `${days} ${days === 1 ? 'dia' : 'dias'}`;
    }

    if (hours > 0) {
        return minutes > 0 ? `${hours}h ${minutes}min` : `${hours}h`;
    }

    return `${minutes}min`;
}

function formatRelativeDateTime(value: string) {
    const elapsedMinutes = Math.max(
        0,
        Math.floor((Date.now() - new Date(value).getTime()) / 60_000),
    );

    if (elapsedMinutes < 60) {
        return `há ${elapsedMinutes}min`;
    }

    const hours = Math.floor(elapsedMinutes / 60);

    if (hours < 24) {
        return `há ${hours}h`;
    }

    const days = Math.floor(hours / 24);

    return `há ${days} ${days === 1 ? 'dia' : 'dias'}`;
}

function compareBoardStages(
    first: CaseStage,
    second: CaseStage,
    productionLine: Record<string, ProductionLineStatus>,
) {
    const firstProduction =
        productionLine[first.id ?? ''] ?? fallbackStatus(first);
    const secondProduction =
        productionLine[second.id ?? ''] ?? fallbackStatus(second);
    const priorityDifference =
        statusPriority(firstProduction.status) -
        statusPriority(secondProduction.status);

    if (priorityDifference !== 0) {
        return priorityDifference;
    }

    const deadlineDifference =
        dateOnlyTimestamp(first.prazo_saida) -
        dateOnlyTimestamp(second.prazo_saida);

    if (deadlineDifference !== 0) {
        return deadlineDifference;
    }

    const firstStartedAt = currentMovementStartedAt(firstProduction);
    const secondStartedAt = currentMovementStartedAt(secondProduction);

    return (
        (firstStartedAt ? new Date(firstStartedAt).getTime() : Infinity) -
        (secondStartedAt ? new Date(secondStartedAt).getTime() : Infinity)
    );
}

function statusPriority(status: ProductionLineStatus['status']) {
    return {
        overdue: 0,
        due_soon: 1,
        in_production: 2,
        pending: 3,
        completed: 4,
    }[status];
}

function dateOnlyTimestamp(value: string) {
    const [year, month, day] = value.split('-').map(Number);

    return Date.UTC(year, month - 1, day);
}

function summarizeColumn(
    etapas: CaseStage[],
    productionLine: Record<string, ProductionLineStatus>,
) {
    if (etapas.length === 0) {
        return null;
    }

    const productions = etapas.map(
        (stage) => productionLine[stage.id ?? ''] ?? fallbackStatus(stage),
    );
    const overdue = productions.filter(
        (production) => production.status === 'overdue',
    ).length;
    const durations = productions
        .map(currentMovementStartedAt)
        .filter((value): value is string => value !== null)
        .map((value) => Math.max(0, Date.now() - new Date(value).getTime()));
    const averageDuration =
        durations.length > 0
            ? formatCompactDuration(
                  durations.reduce((total, duration) => total + duration, 0) /
                      durations.length,
              )
            : null;
    const parts = [];

    if (overdue > 0) {
        parts.push(overdue === 1 ? '1 atrasada' : `${overdue} atrasadas`);
    }

    if (averageDuration) {
        parts.push(`tempo médio ${averageDuration}`);
    }

    return parts.length > 0 ? parts.join(' · ') : 'Sem alertas no momento';
}

function summarizeDeadlineColumn(
    etapas: CaseStage[],
    productionLine: Record<string, ProductionLineStatus>,
) {
    if (etapas.length === 0) {
        return null;
    }

    const productions = etapas.map(
        (stage) => productionLine[stage.id ?? ''] ?? fallbackStatus(stage),
    );
    const inProduction = productions.filter(
        (production) => production.current_stage !== null,
    ).length;
    const notStarted = productions.filter(
        (production) => production.history.length === 0,
    ).length;
    const overdueDays = etapas
        .map((stage) =>
            Math.max(0, -deadlineDifferenceInDays(stage.prazo_saida)),
        )
        .filter((days) => days > 0);

    if (overdueDays.length > 0) {
        const average = Math.round(
            overdueDays.reduce((total, days) => total + days, 0) /
                overdueDays.length,
        );
        const largest = Math.max(...overdueDays);

        return `atraso médio ${average}d · maior ${largest}d`;
    }

    return `${inProduction} em produção · ${notStarted} não iniciadas`;
}

function deadlineRisk(
    etapa: CaseStage,
    production: ProductionLineStatus,
): DeadlineRisk {
    const days = deadlineDifferenceInDays(etapa.prazo_saida);
    const currentStartedAt = currentMovementStartedAt(production);
    const stalled =
        currentStartedAt !== null &&
        Date.now() - new Date(currentStartedAt).getTime() >= 48 * 3_600_000;

    if (days < 0) {
        const overdue = Math.abs(days);

        return {
            level: 'critical',
            label:
                overdue === 1 ? '1 dia atrasada' : `${overdue} dias atrasada`,
        };
    }

    if (production.history.length === 0 && days <= 2) {
        return { level: 'critical', label: 'Risco alto' };
    }

    if (production.history.length === 0 && days <= 7) {
        return { level: 'high', label: 'Atenção' };
    }

    if (stalled) {
        return { level: 'stalled', label: 'Parada +48h' };
    }

    return {
        level: 'normal',
        label: days === 0 ? 'Vence hoje' : 'No prazo',
    };
}

function deadlineColumnClassName(columnKey?: string) {
    if (columnKey === 'overdue') {
        return 'border-t-4 border-t-red-500';
    }

    if (columnKey === 'today') {
        return 'border-t-4 border-t-orange-500';
    }

    if (columnKey === 'this_week') {
        return 'border-t-4 border-t-amber-500';
    }

    if (columnKey === 'next_week') {
        return 'border-t-4 border-t-blue-500';
    }

    return 'border-t-4 border-t-slate-300 dark:border-t-slate-700';
}

function formatCompactDuration(milliseconds: number) {
    const hours = Math.max(0, Math.round(milliseconds / 3_600_000));

    if (hours < 24) {
        return `${hours}h`;
    }

    const days = Math.floor(hours / 24);
    const remainingHours = hours % 24;

    return remainingHours > 0 ? `${days}d ${remainingHours}h` : `${days}d`;
}

function currentLocalDateTime() {
    const now = new Date();
    const local = new Date(now.getTime() - now.getTimezoneOffset() * 60_000);

    return local.toISOString().slice(0, 16);
}

function formatDate(value: string) {
    return new Intl.DateTimeFormat('pt-BR', { timeZone: 'UTC' }).format(
        new Date(`${value}T00:00:00Z`),
    );
}

function formatDateTime(value: string) {
    return new Intl.DateTimeFormat('pt-BR', {
        dateStyle: 'short',
        timeStyle: 'short',
    }).format(new Date(value));
}
