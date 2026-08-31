import { Head, router, useForm } from '@inertiajs/react';
import {
    ArrowDown,
    ArrowUp,
    Factory,
    Pencil,
    Plus,
    Power,
    Trash2,
} from 'lucide-react';
import { useState } from 'react';
import type { FormEvent } from 'react';
import { toast } from 'sonner';
import Heading from '@/components/heading';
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

type Etapa = {
    id: string;
    nome: string;
    indice_etapa: number;
    active: boolean;
    created_at: string | null;
    updated_at: string | null;
};

type Capabilities = {
    create: boolean;
    edit: boolean;
    reorder: boolean;
    deactivate: boolean;
    delete: boolean;
};

type Props = { etapas: Etapa[]; capabilities: Capabilities };
type ConfirmAction = { type: 'deactivate' | 'delete'; etapa: Etapa } | null;

export default function ProductionStages({ etapas, capabilities }: Props) {
    const orderedStages = etapas;
    const [editing, setEditing] = useState<Etapa | null | undefined>(undefined);
    const [confirmAction, setConfirmAction] = useState<ConfirmAction>(null);
    const [movingId, setMovingId] = useState<string | null>(null);
    const [actionProcessing, setActionProcessing] = useState(false);
    const form = useForm({ nome: '' });

    const openCreate = () => {
        form.reset();
        form.clearErrors();
        setEditing(null);
    };

    const openEdit = (etapa: Etapa) => {
        form.setData('nome', etapa.nome);
        form.clearErrors();
        setEditing(etapa);
    };

    const closeForm = () => {
        if (!form.processing) {
            setEditing(undefined);
        }
    };

    const submit = (event: FormEvent) => {
        event.preventDefault();
        const options = {
            preserveScroll: true,
            onSuccess: () => {
                setEditing(undefined);
                form.reset();
                toast.success(editing ? 'Etapa atualizada.' : 'Etapa criada.');
            },
        };

        if (editing) {
            form.put(`/admin/production/stages/${editing.id}`, options);
        } else {
            form.post('/admin/production/stages', options);
        }
    };

    const move = (etapa: Etapa, direction: 'up' | 'down') => {
        const current = orderedStages.findIndex((item) => item.id === etapa.id);
        const target = direction === 'up' ? current - 1 : current + 1;

        if (target < 0 || target >= orderedStages.length) {
            return;
        }

        setMovingId(etapa.id);

        router.patch(
            `/admin/production/stages/${etapa.id}/move`,
            { direction },
            {
                preserveScroll: true,
                onSuccess: () => toast.success('Ordem atualizada.'),
                onError: () => toast.error('Não foi possível alterar a ordem.'),
                onFinish: () => setMovingId(null),
            },
        );
    };

    const confirm = () => {
        if (!confirmAction) {
            return;
        }

        setActionProcessing(true);
        const { etapa, type } = confirmAction;
        const url =
            type === 'deactivate'
                ? `/admin/production/stages/${etapa.id}/deactivate`
                : `/admin/production/stages/${etapa.id}`;
        const options = {
            preserveScroll: true,
            onSuccess: () => {
                setConfirmAction(null);
                toast.success(
                    type === 'deactivate'
                        ? 'Etapa desativada.'
                        : 'Etapa excluída.',
                );
            },
            onError: (errors: Record<string, string>) =>
                toast.error(errors.id ?? 'Não foi possível concluir a ação.'),
            onFinish: () => setActionProcessing(false),
        };

        if (type === 'deactivate') {
            router.patch(url, {}, options);
        } else {
            router.delete(url, options);
        }
    };

    return (
        <>
            <Head title="Etapas de Produção" />
            <main className="mx-auto flex w-full max-w-6xl flex-1 flex-col gap-6 p-4 sm:p-6 lg:p-8">
                <div className="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                    <Heading
                        title="Etapas de Produção"
                        description="Organize o fluxo na mesma sequência em que o trabalho acontece."
                    />
                    {capabilities.create && (
                        <Button type="button" onClick={openCreate}>
                            <Plus className="mr-2 h-4 w-4" /> Nova etapa
                        </Button>
                    )}
                </div>

                <p className="text-sm text-muted-foreground" aria-live="polite">
                    {orderedStages.length === 0
                        ? 'Nenhuma etapa cadastrada.'
                        : `${orderedStages.length} ${orderedStages.length === 1 ? 'etapa cadastrada' : 'etapas cadastradas'}.`}
                </p>

                {orderedStages.length === 0 ? (
                    <Card className="border-dashed">
                        <CardContent className="flex flex-col items-center gap-3 py-12 text-center">
                            <Factory className="h-10 w-10 text-muted-foreground" />
                            <div>
                                <p className="font-medium">
                                    A produção ainda não tem etapas
                                </p>
                                <p className="text-sm text-muted-foreground">
                                    Crie a primeira etapa para começar a montar
                                    o fluxo.
                                </p>
                            </div>
                            {capabilities.create && (
                                <Button onClick={openCreate}>
                                    Criar primeira etapa
                                </Button>
                            )}
                        </CardContent>
                    </Card>
                ) : (
                    <ol
                        className="grid gap-4 md:grid-cols-2 xl:grid-cols-3"
                        aria-label="Fluxo de produção"
                    >
                        {orderedStages.map((etapa, index) => (
                            <li key={etapa.id}>
                                <Card
                                    className={
                                        !etapa.active
                                            ? 'border-dashed opacity-75'
                                            : ''
                                    }
                                >
                                    <CardHeader className="pb-3">
                                        <div className="flex items-start justify-between gap-3">
                                            <div className="flex min-w-0 items-center gap-3">
                                                <span
                                                    className="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-primary text-sm font-semibold text-primary-foreground"
                                                    aria-label={`Posição ${index + 1}`}
                                                >
                                                    {index + 1}
                                                </span>
                                                <CardTitle className="truncate text-base">
                                                    {etapa.nome}
                                                </CardTitle>
                                            </div>
                                            <Badge
                                                variant={
                                                    etapa.active
                                                        ? 'default'
                                                        : 'secondary'
                                                }
                                            >
                                                {etapa.active
                                                    ? 'Ativa'
                                                    : 'Inativa'}
                                            </Badge>
                                        </div>
                                    </CardHeader>
                                    <CardContent className="flex flex-wrap items-center gap-2">
                                        {capabilities.reorder && (
                                            <>
                                                <Button
                                                    variant="outline"
                                                    size="icon"
                                                    disabled={
                                                        index === 0 ||
                                                        movingId !== null
                                                    }
                                                    aria-label={`Mover ${etapa.nome} para cima`}
                                                    onClick={() =>
                                                        move(etapa, 'up')
                                                    }
                                                >
                                                    {movingId === etapa.id ? (
                                                        <Spinner />
                                                    ) : (
                                                        <ArrowUp />
                                                    )}
                                                </Button>
                                                <Button
                                                    variant="outline"
                                                    size="icon"
                                                    disabled={
                                                        index ===
                                                            orderedStages.length -
                                                                1 ||
                                                        movingId !== null
                                                    }
                                                    aria-label={`Mover ${etapa.nome} para baixo`}
                                                    onClick={() =>
                                                        move(etapa, 'down')
                                                    }
                                                >
                                                    {movingId === etapa.id ? (
                                                        <Spinner />
                                                    ) : (
                                                        <ArrowDown />
                                                    )}
                                                </Button>
                                            </>
                                        )}
                                        <div className="ml-auto flex gap-2">
                                            {capabilities.edit && (
                                                <Button
                                                    variant="outline"
                                                    size="icon"
                                                    aria-label={`Editar ${etapa.nome}`}
                                                    onClick={() =>
                                                        openEdit(etapa)
                                                    }
                                                >
                                                    <Pencil />
                                                </Button>
                                            )}
                                            {etapa.active &&
                                                capabilities.deactivate && (
                                                    <Button
                                                        variant="outline"
                                                        size="icon"
                                                        aria-label={`Desativar ${etapa.nome}`}
                                                        onClick={() =>
                                                            setConfirmAction({
                                                                type: 'deactivate',
                                                                etapa,
                                                            })
                                                        }
                                                    >
                                                        <Power />
                                                    </Button>
                                                )}
                                            {!etapa.active &&
                                                capabilities.delete && (
                                                    <Button
                                                        variant="destructive"
                                                        size="icon"
                                                        aria-label={`Excluir ${etapa.nome}`}
                                                        onClick={() =>
                                                            setConfirmAction({
                                                                type: 'delete',
                                                                etapa,
                                                            })
                                                        }
                                                    >
                                                        <Trash2 />
                                                    </Button>
                                                )}
                                        </div>
                                    </CardContent>
                                </Card>
                            </li>
                        ))}
                    </ol>
                )}
            </main>

            <Dialog
                open={editing !== undefined}
                onOpenChange={(open) => !open && closeForm()}
            >
                <DialogContent>
                    <form onSubmit={submit} className="grid gap-5">
                        <DialogHeader>
                            <DialogTitle>
                                {editing
                                    ? 'Editar etapa'
                                    : 'Nova etapa de produção'}
                            </DialogTitle>
                            <DialogDescription>
                                {editing
                                    ? 'Atualize o nome exibido no fluxo.'
                                    : 'A nova etapa será adicionada ao final do fluxo.'}
                            </DialogDescription>
                        </DialogHeader>
                        <div className="grid gap-2">
                            <Label htmlFor="stage-name">Nome</Label>
                            <Input
                                id="stage-name"
                                autoFocus
                                maxLength={50}
                                value={form.data.nome}
                                onChange={(event) =>
                                    form.setData('nome', event.target.value)
                                }
                                aria-invalid={Boolean(form.errors.nome)}
                                aria-describedby={
                                    form.errors.nome
                                        ? 'stage-name-error'
                                        : undefined
                                }
                            />
                            <div className="flex justify-between gap-3">
                                <InputError
                                    id="stage-name-error"
                                    message={form.errors.nome}
                                />
                                <span className="ml-auto text-xs text-muted-foreground">
                                    {form.data.nome.length}/50
                                </span>
                            </div>
                        </div>
                        <DialogFooter>
                            <DialogClose asChild>
                                <Button
                                    type="button"
                                    variant="outline"
                                    disabled={form.processing}
                                >
                                    Cancelar
                                </Button>
                            </DialogClose>
                            <Button
                                type="submit"
                                disabled={
                                    form.processing ||
                                    form.data.nome.trim() === ''
                                }
                            >
                                {form.processing && (
                                    <Spinner className="mr-2" />
                                )}
                                {editing ? 'Salvar alterações' : 'Criar etapa'}
                            </Button>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>

            <Dialog
                open={confirmAction !== null}
                onOpenChange={(open) =>
                    !open && !actionProcessing && setConfirmAction(null)
                }
            >
                <DialogContent>
                    <DialogHeader>
                        <DialogTitle>
                            {confirmAction?.type === 'delete'
                                ? 'Excluir etapa permanentemente?'
                                : 'Desativar etapa?'}
                        </DialogTitle>
                        <DialogDescription>
                            {confirmAction?.type === 'delete'
                                ? `A etapa “${confirmAction.etapa.nome}” será excluída. Isso só será permitido se nenhum dado estiver vinculado a ela.`
                                : `A etapa “${confirmAction?.etapa.nome}” ficará inativa e poderá ser excluída depois.`}
                        </DialogDescription>
                    </DialogHeader>
                    <DialogFooter>
                        <DialogClose asChild>
                            <Button
                                variant="outline"
                                disabled={actionProcessing}
                            >
                                Cancelar
                            </Button>
                        </DialogClose>
                        <Button
                            variant="destructive"
                            disabled={actionProcessing}
                            onClick={confirm}
                        >
                            {actionProcessing && <Spinner className="mr-2" />}
                            {confirmAction?.type === 'delete'
                                ? 'Excluir etapa'
                                : 'Desativar etapa'}
                        </Button>
                    </DialogFooter>
                </DialogContent>
            </Dialog>
        </>
    );
}

ProductionStages.layout = {
    breadcrumbs: [
        { title: 'Admin', href: '/admin' },
        { title: 'Produção', href: '/admin/production/stages' },
        { title: 'Etapas de Produção', href: '/admin/production/stages' },
    ],
};
