import { Head, Link, router } from '@inertiajs/react';
import {
    ArrowLeft,
    CalendarDays,
    Clock,
    MapPin,
    MessageCircle,
    Pencil,
    Phone,
    ToggleRight,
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

type Contato = {
    id: string;
    paciente_id: string;
    numero: string;
    whatsapp: boolean;
    active: boolean;
    created_at: string | null;
    updated_at: string | null;
};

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
    active: boolean;
    created_at: string | null;
    updated_at: string | null;
};

const emptyValue = '—';

export default function PatientShow({
    paciente,
    contatos,
}: {
    paciente: Paciente;
    contatos: Contato[];
}) {
    const [showDeactivateDialog, setShowDeactivateDialog] = useState(false);
    const [isDeactivating, setIsDeactivating] = useState(false);

    function handleDeactivate() {
        router.post(
            `/admin/patients/${paciente.id}/deactivate`,
            {},
            {
                preserveScroll: true,
                onStart: () => setIsDeactivating(true),
                onSuccess: () => setShowDeactivateDialog(false),
                onFinish: () => setIsDeactivating(false),
            },
        );
    }

    return (
        <>
            <Head title={`Paciente - ${paciente.nome}`} />

            <div className="mx-auto flex w-full max-w-7xl flex-1 flex-col gap-6 p-4 sm:p-6 lg:p-8">
                <div className="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                    <div className="space-y-3">
                        <Heading
                            title={paciente.nome}
                            description="Detalhes do paciente"
                        />
                        <div className="flex flex-wrap items-center gap-2">
                            <PatientStatus active={paciente.active} />
                            <Badge variant="outline">
                                CPF {formatCpf(paciente.cpf)}
                            </Badge>
                        </div>
                    </div>

                    <div className="flex flex-col-reverse gap-2 sm:flex-row sm:items-center">
                        <Button asChild variant="outline" size="sm">
                            <Link href="/admin/patients">
                                <ArrowLeft className="mr-1 h-4 w-4" />
                                Voltar
                            </Link>
                        </Button>
                        <Button asChild size="sm">
                            <Link href={`/admin/patients/${paciente.id}/edit`}>
                                <Pencil className="mr-1 h-4 w-4" />
                                Editar
                            </Link>
                        </Button>
                        {paciente.active && (
                            <Button
                                variant="destructive"
                                size="sm"
                                onClick={() => setShowDeactivateDialog(true)}
                                disabled={isDeactivating}
                            >
                                {isDeactivating ? (
                                    <Spinner className="mr-1 h-4 w-4" />
                                ) : (
                                    <ToggleRight className="mr-1 h-4 w-4" />
                                )}
                                Desativar
                            </Button>
                        )}
                    </div>
                </div>

                <div className="grid gap-6 lg:grid-cols-[minmax(0,1fr)_minmax(320px,420px)]">
                    <div className="space-y-6">
                        <PatientInfoCard paciente={paciente} />
                        <AddressCard paciente={paciente} />
                        <FirstCaseCard primeiroCaso={paciente.primeiro_caso} />
                    </div>

                    <div className="space-y-6">
                        <ContactsCard contatos={contatos} />
                        <RegistryCard paciente={paciente} />
                    </div>
                </div>
            </div>

            <DeactivatePatientDialog
                open={showDeactivateDialog}
                paciente={paciente}
                processing={isDeactivating}
                onOpenChange={setShowDeactivateDialog}
                onConfirm={handleDeactivate}
            />
        </>
    );
}

function PatientInfoCard({ paciente }: { paciente: Paciente }) {
    return (
        <Card>
            <CardHeader>
                <CardTitle>Informações pessoais</CardTitle>
                <CardDescription>
                    Dados principais para identificação do paciente.
                </CardDescription>
            </CardHeader>
            <CardContent>
                <dl className="grid gap-4 sm:grid-cols-2">
                    <DetailItem label="Nome" value={paciente.nome} />
                    <DetailItem label="CPF" value={formatCpf(paciente.cpf)} />
                    <DetailItem
                        label="E-mail"
                        value={paciente.email ?? emptyValue}
                    />
                    <DetailItem
                        label="Data de nascimento"
                        value={formatDate(paciente.data_nascimento)}
                    />
                    <div className="sm:col-span-2">
                        <dt className="text-xs font-medium text-muted-foreground">
                            Status
                        </dt>
                        <dd className="mt-1">
                            <PatientStatus active={paciente.active} />
                        </dd>
                    </div>
                </dl>
            </CardContent>
        </Card>
    );
}

function AddressCard({ paciente }: { paciente: Paciente }) {
    const addressLines = [
        [paciente.rua_endereco, paciente.numero_endereco]
            .filter(Boolean)
            .join(', '),
        [paciente.bairro_endereco, paciente.cidade_endereco]
            .filter(Boolean)
            .join(' — '),
    ].filter(Boolean);

    return (
        <Card>
            <CardHeader>
                <CardTitle>Endereço</CardTitle>
                <CardDescription>
                    Local de residência informado para o paciente.
                </CardDescription>
            </CardHeader>
            <CardContent>
                {addressLines.length === 0 ? (
                    <div className="rounded-md border border-dashed p-6 text-center">
                        <p className="text-sm font-medium">
                            Endereço não informado
                        </p>
                        <p className="mt-1 text-sm text-muted-foreground">
                            Edite o paciente para adicionar os dados de
                            endereço.
                        </p>
                    </div>
                ) : (
                    <div className="flex items-start gap-3">
                        <MapPin className="mt-0.5 h-4 w-4 shrink-0 text-muted-foreground" />
                        <address className="text-sm leading-6 not-italic">
                            {addressLines.map((line) => (
                                <div key={line}>{line}</div>
                            ))}
                        </address>
                    </div>
                )}
            </CardContent>
        </Card>
    );
}

function FirstCaseCard({ primeiroCaso }: { primeiroCaso: string | null }) {
    return (
        <Card>
            <CardHeader>
                <CardTitle>Primeiro caso</CardTitle>
                <CardDescription>
                    Registro inicial associado ao paciente.
                </CardDescription>
            </CardHeader>
            <CardContent>
                <p className="text-sm leading-6 whitespace-pre-wrap">
                    {primeiroCaso ?? emptyValue}
                </p>
            </CardContent>
        </Card>
    );
}

function ContactsCard({ contatos }: { contatos: Contato[] }) {
    return (
        <Card>
            <CardHeader>
                <CardTitle>Contatos</CardTitle>
                <CardDescription>
                    Telefones cadastrados para comunicação com o paciente.
                </CardDescription>
            </CardHeader>
            <CardContent>
                {contatos.length === 0 ? (
                    <div className="rounded-md border border-dashed p-6 text-center">
                        <p className="text-sm font-medium">
                            Nenhum contato cadastrado
                        </p>
                        <p className="mt-1 text-sm text-muted-foreground">
                            Edite o paciente para revisar os dados cadastrais
                            disponíveis.
                        </p>
                    </div>
                ) : (
                    <div className="grid gap-3">
                        {contatos.map((contato, index) => (
                            <ContactPreview
                                key={contato.id}
                                contato={contato}
                                index={index}
                            />
                        ))}
                    </div>
                )}
            </CardContent>
        </Card>
    );
}

function ContactPreview({
    contato,
    index,
}: {
    contato: Contato;
    index: number;
}) {
    return (
        <div className="grid gap-3 rounded-md border p-4 sm:grid-cols-[minmax(0,1fr)_auto] sm:items-center">
            <div className="flex min-w-0 items-center gap-3">
                <Phone className="h-4 w-4 shrink-0 text-muted-foreground" />
                <div className="min-w-0">
                    <p className="text-sm font-medium">Contato {index + 1}</p>
                    <p className="font-mono text-sm text-muted-foreground">
                        {formatPhone(contato.numero)}
                    </p>
                </div>
            </div>
            <div className="flex flex-wrap gap-2 sm:justify-end">
                {contato.whatsapp && (
                    <Badge
                        variant="outline"
                        className="border-emerald-200 bg-emerald-50 text-emerald-700 dark:border-emerald-900 dark:bg-emerald-950 dark:text-emerald-300"
                    >
                        <MessageCircle className="h-3 w-3" />
                        WhatsApp
                    </Badge>
                )}
                <Badge variant={contato.active ? 'default' : 'secondary'}>
                    {contato.active ? 'Ativo' : 'Inativo'}
                </Badge>
            </div>
        </div>
    );
}

function RegistryCard({ paciente }: { paciente: Paciente }) {
    return (
        <Card>
            <CardHeader>
                <CardTitle>Registro</CardTitle>
                <CardDescription>
                    Datas de criação e última atualização.
                </CardDescription>
            </CardHeader>
            <CardContent>
                <dl className="grid gap-4">
                    <div className="flex items-start gap-3">
                        <CalendarDays className="mt-0.5 h-4 w-4 text-muted-foreground" />
                        <DetailItem
                            label="Criado em"
                            value={formatDateTime(paciente.created_at)}
                        />
                    </div>
                    <div className="flex items-start gap-3">
                        <Clock className="mt-0.5 h-4 w-4 text-muted-foreground" />
                        <DetailItem
                            label="Atualizado em"
                            value={formatDateTime(paciente.updated_at)}
                        />
                    </div>
                </dl>
            </CardContent>
        </Card>
    );
}

function DetailItem({ label, value }: { label: string; value: string }) {
    return (
        <div>
            <dt className="text-xs font-medium text-muted-foreground">
                {label}
            </dt>
            <dd className="mt-1 text-sm font-medium break-words">{value}</dd>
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

function DeactivatePatientDialog({
    open,
    paciente,
    processing,
    onOpenChange,
    onConfirm,
}: {
    open: boolean;
    paciente: Paciente;
    processing: boolean;
    onOpenChange: (open: boolean) => void;
    onConfirm: () => void;
}) {
    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>Desativar paciente?</DialogTitle>
                    <DialogDescription>
                        O paciente {paciente.nome} não aparecerá mais na
                        listagem de pacientes ativos.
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

function onlyDigits(value: string) {
    return value.replace(/\D/g, '');
}

function formatCpf(value: string | null) {
    if (!value) {
        return emptyValue;
    }

    const digits = onlyDigits(value).slice(0, 11);

    if (digits.length !== 11) {
        return value;
    }

    return `${digits.slice(0, 3)}.${digits.slice(3, 6)}.${digits.slice(6, 9)}-${digits.slice(9)}`;
}

function formatPhone(value: string) {
    const digits = onlyDigits(value).slice(0, 11);

    if (digits.length <= 2) {
        return digits || emptyValue;
    }

    if (digits.length <= 6) {
        return `(${digits.slice(0, 2)}) ${digits.slice(2)}`;
    }

    if (digits.length <= 10) {
        return `(${digits.slice(0, 2)}) ${digits.slice(2, 6)}-${digits.slice(6)}`;
    }

    return `(${digits.slice(0, 2)}) ${digits.slice(2, 7)}-${digits.slice(7)}`;
}

function formatDate(value: string | null) {
    if (!value) {
        return emptyValue;
    }

    const [year, month, day] = value.split('-');

    if (!year || !month || !day) {
        return value;
    }

    return `${day}/${month}/${year}`;
}

function formatDateTime(value: string | null) {
    if (!value) {
        return emptyValue;
    }

    const [date, time] = value.split(' ');
    const formattedDate = formatDate(date);

    if (!time || formattedDate === date) {
        return formattedDate;
    }

    return `${formattedDate} às ${time.slice(0, 5)}`;
}

PatientShow.layout = {
    breadcrumbs: [
        { title: 'Admin', href: '/admin' },
        { title: 'Pacientes', href: '/admin/patients' },
        { title: 'Detalhes', href: '#' },
    ],
};
