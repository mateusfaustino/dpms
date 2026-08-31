import { Head, Link, router } from '@inertiajs/react';
import { Pencil, ToggleRight } from 'lucide-react';
import { useState } from 'react';
import type { CaseStage, ClinicalCase, ProductionLineStatus } from './types';
import AlignerProductionCard from '@/components/cases/aligner-production-card';
import Heading from '@/components/heading';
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
import { Spinner } from '@/components/ui/spinner';

export default function CaseShow({
    caso,
    etapas,
    productionLine,
    capabilities,
}: {
    caso: ClinicalCase;
    etapas: CaseStage[];
    productionLine: Record<string, ProductionLineStatus>;
    capabilities: {
        edit: boolean;
        deactivate: boolean;
        manageProductionLine: boolean;
    };
}) {
    const [confirming, setConfirming] = useState(false);
    const [processing, setProcessing] = useState(false);

    function deactivate() {
        setProcessing(true);
        router.post(
            `/admin/cases/${caso.id}/deactivate`,
            {},
            { onFinish: () => setProcessing(false) },
        );
    }

    return (
        <>
            <Head title={caso.tratamento} />
            <main className="mx-auto flex w-full max-w-6xl flex-1 flex-col gap-6 p-4 sm:p-6 lg:p-8">
                <div className="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                    <div className="flex items-start gap-3">
                        <Heading
                            title={caso.tratamento}
                            description={`Caso clínico de ${caso.paciente_nome ?? 'paciente não disponível'}.`}
                        />
                        <Badge
                            variant={caso.active ? 'default' : 'secondary'}
                            className="mt-1"
                        >
                            {caso.active ? 'Ativo' : 'Inativo'}
                        </Badge>
                    </div>
                    {caso.active && (
                        <div className="flex gap-2">
                            {capabilities.edit && (
                                <Button variant="outline" asChild>
                                    <Link href={`/admin/cases/${caso.id}/edit`}>
                                        <Pencil className="mr-2 h-4 w-4" />
                                        Editar
                                    </Link>
                                </Button>
                            )}
                            {capabilities.deactivate && (
                                <Button
                                    variant="destructive"
                                    onClick={() => setConfirming(true)}
                                >
                                    <ToggleRight className="mr-2 h-4 w-4" />
                                    Desativar
                                </Button>
                            )}
                        </div>
                    )}
                </div>

                <div className="grid gap-6 lg:grid-cols-3">
                    <Card className="lg:col-span-2">
                        <CardHeader>
                            <CardTitle>Informações do caso</CardTitle>
                        </CardHeader>
                        <CardContent className="grid gap-5 sm:grid-cols-2">
                            <Detail
                                label="Paciente"
                                value={caso.paciente_nome}
                            />
                            <Detail
                                label="Dentista responsável"
                                value={caso.dentista_nome}
                            />
                            <Detail
                                label="Valor"
                                value={formatCurrency(caso.valor)}
                            />
                            <Detail
                                label="Forma de pagamento"
                                value={caso.forma_de_pagamento_label}
                            />
                            <Detail
                                label="Prazo de entrega"
                                value={formatDate(caso.prazo_de_entrega)}
                            />
                            <Detail
                                label="Nota fiscal"
                                value={caso.nota_fiscal}
                            />
                            <Detail
                                label="Observações"
                                value={caso.observacoes}
                                className="sm:col-span-2"
                            />
                        </CardContent>
                    </Card>
                    <Card>
                        <CardHeader>
                            <CardTitle>Resumo</CardTitle>
                        </CardHeader>
                        <CardContent className="grid gap-4">
                            <Detail
                                label="Etapas de alinhadores"
                                value={String(etapas.length)}
                            />
                            <Detail
                                label="Cadastrado em"
                                value={
                                    caso.created_at
                                        ? formatDateTime(caso.created_at)
                                        : null
                                }
                            />
                            <Detail
                                label="Última atualização"
                                value={
                                    caso.updated_at
                                        ? formatDateTime(caso.updated_at)
                                        : null
                                }
                            />
                        </CardContent>
                    </Card>
                </div>

                <AlignerProductionCard
                    etapas={etapas}
                    productionLine={productionLine}
                    canManage={capabilities.manageProductionLine}
                    caseActive={caso.active}
                />
            </main>

            <Dialog
                open={confirming}
                onOpenChange={(open) =>
                    !open && !processing && setConfirming(false)
                }
            >
                <DialogContent>
                    <DialogHeader>
                        <DialogTitle>Desativar caso clínico?</DialogTitle>
                        <DialogDescription>
                            O caso e todas as etapas vinculadas ficarão
                            inativos.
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
                            onClick={deactivate}
                        >
                            {processing && <Spinner className="mr-2" />}
                            Desativar caso
                        </Button>
                    </DialogFooter>
                </DialogContent>
            </Dialog>
        </>
    );
}

function Detail({
    label,
    value,
    className,
}: {
    label: string;
    value: string | null;
    className?: string;
}) {
    return (
        <div className={className}>
            <dt className="text-xs font-medium tracking-wide text-muted-foreground uppercase">
                {label}
            </dt>
            <dd className="mt-1 text-sm">{value || 'Não informado'}</dd>
        </div>
    );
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

function formatCurrency(value: string) {
    return new Intl.NumberFormat('pt-BR', {
        style: 'currency',
        currency: 'BRL',
    }).format(Number(value));
}

CaseShow.layout = {
    breadcrumbs: [
        { title: 'Admin', href: '/admin' },
        { title: 'Casos Clínicos', href: '/admin/cases' },
        { title: 'Detalhes', href: '#' },
    ],
};
