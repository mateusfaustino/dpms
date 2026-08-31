import { Head, Link, router } from '@inertiajs/react';
import {
    ArrowLeft,
    Building2,
    CalendarDays,
    Clock,
    Mail,
    MessageCircle,
    Pencil,
    Phone,
    UserRoundX,
} from 'lucide-react';
import { useState } from 'react';
import Heading from '@/components/heading';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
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
import type { Clinic, Dentist, DentistContact } from './types';

export default function DentistShow({
    dentista,
    clinica,
    contatos,
}: {
    dentista: Dentist;
    clinica: Clinic | null;
    contatos: DentistContact[];
}) {
    const [confirm, setConfirm] = useState(false);
    const [processing, setProcessing] = useState(false);
    function deactivate() {
        router.post(
            `/admin/dentists/${dentista.id}/deactivate`,
            {},
            {
                onStart: () => setProcessing(true),
                onFinish: () => setProcessing(false),
            },
        );
    }

    return (
        <>
            <Head title={dentista.nome} />
            <div className="mx-auto flex w-full max-w-7xl flex-1 flex-col gap-6 p-4 sm:p-6 lg:p-8">
                <div className="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                    <div>
                        <Heading
                            title={dentista.nome}
                            description="Detalhes do dentista"
                        />
                        <div className="mt-3 flex gap-2">
                            <Badge className="bg-emerald-600 text-white">
                                Ativo
                            </Badge>
                            {dentista.cro && (
                                <Badge variant="outline">
                                    CRO {dentista.cro}
                                </Badge>
                            )}
                        </div>
                    </div>
                    <div className="flex flex-wrap gap-2">
                        <Button asChild variant="outline">
                            <Link href="/admin/dentists">
                                <ArrowLeft className="mr-2 h-4 w-4" />
                                Voltar
                            </Link>
                        </Button>
                        <Button asChild>
                            <Link href={`/admin/dentists/${dentista.id}/edit`}>
                                <Pencil className="mr-2 h-4 w-4" />
                                Editar
                            </Link>
                        </Button>
                        <Button
                            variant="destructive"
                            onClick={() => setConfirm(true)}
                        >
                            <UserRoundX className="mr-2 h-4 w-4" />
                            Desativar
                        </Button>
                    </div>
                </div>
                <div className="grid gap-6 lg:grid-cols-2">
                    <Card>
                        <CardHeader>
                            <CardTitle>Dados profissionais</CardTitle>
                            <CardDescription>
                                Identificação e canais profissionais.
                            </CardDescription>
                        </CardHeader>
                        <CardContent>
                            <dl className="grid gap-4 sm:grid-cols-2">
                                <Detail label="Nome" value={dentista.nome} />
                                <Detail
                                    label="CRO"
                                    value={dentista.cro ?? 'Não informado'}
                                />
                                <div className="sm:col-span-2">
                                    <Detail
                                        label="E-mail"
                                        value={
                                            dentista.email ?? 'Não informado'
                                        }
                                        icon={<Mail className="h-4 w-4" />}
                                    />
                                </div>
                            </dl>
                        </CardContent>
                    </Card>
                    <Card>
                        <CardHeader>
                            <CardTitle>Clínica</CardTitle>
                            <CardDescription>
                                Local de atendimento vinculado.
                            </CardDescription>
                        </CardHeader>
                        <CardContent>
                            {clinica ? (
                                <dl className="grid gap-4 sm:grid-cols-2">
                                    <div className="sm:col-span-2">
                                        <Detail
                                            label="Nome"
                                            value={clinica.nome}
                                            icon={
                                                <Building2 className="h-4 w-4" />
                                            }
                                        />
                                    </div>
                                    <div className="sm:col-span-2">
                                        <Detail
                                            label="Rua"
                                            value={
                                                clinica.rua_endereco ??
                                                'Não informada'
                                            }
                                        />
                                    </div>
                                    <Detail
                                        label="Número"
                                        value={
                                            clinica.numero_endereco ??
                                            'Não informado'
                                        }
                                    />
                                    <Detail
                                        label="Bairro"
                                        value={
                                            clinica.bairro_endereco ??
                                            'Não informado'
                                        }
                                    />
                                    <Detail
                                        label="Cidade"
                                        value={
                                            clinica.cidade_endereco ??
                                            'Não informada'
                                        }
                                    />
                                </dl>
                            ) : (
                                <Empty text="Nenhuma clínica vinculada." />
                            )}
                        </CardContent>
                    </Card>
                    <Card>
                        <CardHeader>
                            <CardTitle>Contatos</CardTitle>
                            <CardDescription>
                                Telefones disponíveis para comunicação.
                            </CardDescription>
                        </CardHeader>
                        <CardContent className="grid gap-3">
                            {contatos.filter(
                                (contact) => contact.active !== false,
                            ).length ? (
                                contatos
                                    .filter(
                                        (contact) => contact.active !== false,
                                    )
                                    .map((contact, index) => (
                                        <div
                                            key={contact.id ?? index}
                                            className="flex items-center justify-between gap-3 rounded-md border p-4"
                                        >
                                            <div className="flex items-center gap-3">
                                                <Phone className="h-4 w-4 text-muted-foreground" />
                                                <div>
                                                    <p className="text-xs text-muted-foreground">
                                                        Contato {index + 1}
                                                    </p>
                                                    <p className="font-mono text-sm font-medium">
                                                        {formatPhone(
                                                            contact.numero,
                                                        )}
                                                    </p>
                                                </div>
                                            </div>
                                            {contact.whatsapp && (
                                                <Badge
                                                    variant="outline"
                                                    className="text-emerald-700"
                                                >
                                                    <MessageCircle className="h-3 w-3" />
                                                    WhatsApp
                                                </Badge>
                                            )}
                                        </div>
                                    ))
                            ) : (
                                <Empty text="Nenhum contato cadastrado." />
                            )}
                        </CardContent>
                    </Card>
                    <Card>
                        <CardHeader>
                            <CardTitle>Registro</CardTitle>
                            <CardDescription>
                                Histórico básico deste cadastro.
                            </CardDescription>
                        </CardHeader>
                        <CardContent className="grid gap-4">
                            <Detail
                                label="Criado em"
                                value={formatDateTime(dentista.created_at)}
                                icon={<CalendarDays className="h-4 w-4" />}
                            />
                            <Detail
                                label="Atualizado em"
                                value={formatDateTime(dentista.updated_at)}
                                icon={<Clock className="h-4 w-4" />}
                            />
                        </CardContent>
                    </Card>
                </div>
            </div>
            <Dialog open={confirm} onOpenChange={setConfirm}>
                <DialogContent>
                    <DialogHeader>
                        <DialogTitle>Desativar dentista?</DialogTitle>
                        <DialogDescription>
                            {dentista.nome} deixará de aparecer na lista ativa.
                            Esta ação evita novos vínculos, mas preserva o
                            histórico.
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
                            Desativar dentista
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
    icon,
}: {
    label: string;
    value: string;
    icon?: React.ReactNode;
}) {
    return (
        <div>
            <dt className="text-xs font-medium text-muted-foreground">
                {label}
            </dt>
            <dd className="mt-1 flex items-center gap-2 text-sm font-medium break-words">
                {icon}
                {value}
            </dd>
        </div>
    );
}
function Empty({ text }: { text: string }) {
    return (
        <div className="rounded-md border border-dashed p-6 text-center text-sm text-muted-foreground">
            {text}
        </div>
    );
}
function formatPhone(value: string) {
    const d = value.replace(/\D/g, '');

    return d.length === 11
        ? `(${d.slice(0, 2)}) ${d.slice(2, 7)}-${d.slice(7)}`
        : d.length === 10
          ? `(${d.slice(0, 2)}) ${d.slice(2, 6)}-${d.slice(6)}`
          : value;
}
function formatDateTime(value: string | null) {
    if (!value) {
        return 'Não informado';
    }

    const [date, time] = value.split(' ');
    const [year, month, day] = date.split('-');

    return `${day}/${month}/${year}${time ? ` às ${time.slice(0, 5)}` : ''}`;
}

DentistShow.layout = {
    breadcrumbs: [
        { title: 'Admin', href: '/admin' },
        { title: 'Dentistas', href: '/admin/dentists' },
        { title: 'Detalhes', href: '#' },
    ],
};
