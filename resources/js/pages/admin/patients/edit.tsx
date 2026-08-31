import { Head, Link, router, useForm } from '@inertiajs/react';
import { ArrowLeft, Plus, Trash2 } from 'lucide-react';
import type { FormEvent, ReactNode } from 'react';
import { useMemo, useState } from 'react';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import type { AddressFormValues } from '@/components/patients/address-fields-card';
import AddressFieldsCard from '@/components/patients/address-fields-card';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardFooter,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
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
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';

type Contato = {
    id: string;
    paciente_id: string;
    numero: string;
    whatsapp: boolean;
    active: boolean;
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
};

type ContatoForm = {
    id: string | null;
    numero: string;
    whatsapp: boolean;
};

type FormValues = AddressFormValues & {
    nome: string;
    primeiro_caso: string;
    cpf: string;
    email: string;
    data_nascimento: string;
    contatos: ContatoForm[];
};

type FormErrors = Record<string, string | undefined>;

type PersonalField = Exclude<keyof FormValues, 'contatos'>;

export default function PatientEdit({
    paciente,
    contatos,
}: {
    paciente: Paciente;
    contatos: Contato[];
}) {
    const initialFormData = useMemo<FormValues>(
        () => ({
            nome: paciente.nome,
            primeiro_caso: paciente.primeiro_caso ?? '',
            cpf: onlyDigits(paciente.cpf ?? '').slice(0, 11),
            email: paciente.email ?? '',
            data_nascimento: paciente.data_nascimento ?? '',
            numero_endereco: paciente.numero_endereco ?? '',
            rua_endereco: paciente.rua_endereco ?? '',
            bairro_endereco: paciente.bairro_endereco ?? '',
            cidade_endereco: paciente.cidade_endereco ?? '',
            contatos: contatos
                .filter((contato) => contato.active)
                .map((contato) => ({
                    id: contato.id,
                    numero: onlyDigits(contato.numero).slice(0, 11),
                    whatsapp: contato.whatsapp,
                })),
        }),
        [paciente, contatos],
    );
    const { data, setData, put, processing, errors } =
        useForm<FormValues>(initialFormData);
    const [localErrors, setLocalErrors] = useState<FormErrors>({});
    const [showCancelDialog, setShowCancelDialog] = useState(false);

    const serverErrors = errors as FormErrors;
    const hasUnsavedChanges = useMemo(
        () => isDirty(data, initialFormData),
        [data, initialFormData],
    );

    function handleSubmit(e: FormEvent) {
        e.preventDefault();

        const validationErrors = validateForm(data);
        setLocalErrors(validationErrors);

        if (Object.keys(validationErrors).length > 0) {
            return;
        }

        put(`/admin/patients/${paciente.id}`);
    }

    function handleCancel() {
        if (hasUnsavedChanges) {
            setShowCancelDialog(true);

            return;
        }

        router.visit(`/admin/patients/${paciente.id}`);
    }

    function getError(field: string) {
        return serverErrors[field] ?? localErrors[field];
    }

    function updatePersonalField(field: PersonalField, value: string) {
        setData(field, value);
    }

    function addContato() {
        setData('contatos', [
            ...data.contatos,
            { id: null, numero: '', whatsapp: false },
        ]);
    }

    function removeContato(index: number) {
        setLocalErrors((currentErrors) => {
            const nextErrors = { ...currentErrors };
            delete nextErrors[`contatos.${index}.numero`];

            return nextErrors;
        });
        setData(
            'contatos',
            data.contatos.filter((_, i) => i !== index),
        );
    }

    function updateContato<K extends keyof ContatoForm>(
        index: number,
        field: K,
        value: ContatoForm[K],
    ) {
        const updated = [...data.contatos];
        updated[index] = { ...updated[index], [field]: value };
        setData('contatos', updated);
    }

    return (
        <>
            <Head title={`Editar - ${paciente.nome}`} />

            <div className="mx-auto flex w-full max-w-7xl flex-1 flex-col gap-6 p-4 sm:p-6 lg:p-8">
                <div className="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                    <Heading
                        title={`Editar: ${paciente.nome}`}
                        description="Atualize os dados e contatos do paciente"
                    />
                    <Button variant="outline" asChild>
                        <Link href={`/admin/patients/${paciente.id}`}>
                            <ArrowLeft className="mr-2 h-4 w-4" />
                            Voltar para detalhes
                        </Link>
                    </Button>
                </div>

                <form onSubmit={handleSubmit} className="space-y-6" noValidate>
                    <PersonalDataSection
                        data={data}
                        processing={processing}
                        getError={getError}
                        onChange={updatePersonalField}
                    />

                    <AddressFieldsCard
                        data={data}
                        processing={processing}
                        getError={getError}
                        onChange={updatePersonalField}
                    />

                    <ContactsSection
                        contatos={data.contatos}
                        processing={processing}
                        getError={getError}
                        onAdd={addContato}
                        onRemove={removeContato}
                        onUpdate={updateContato}
                    />

                    <FormActions
                        processing={processing}
                        hasUnsavedChanges={hasUnsavedChanges}
                        onCancel={handleCancel}
                    />
                </form>
            </div>

            <CancelPatientEditDialog
                open={showCancelDialog}
                onOpenChange={setShowCancelDialog}
                onConfirm={() => router.visit(`/admin/patients/${paciente.id}`)}
            />
        </>
    );
}

function PersonalDataSection({
    data,
    processing,
    getError,
    onChange,
}: {
    data: FormValues;
    processing: boolean;
    getError: (field: string) => string | undefined;
    onChange: (field: PersonalField, value: string) => void;
}) {
    return (
        <Card>
            <CardHeader>
                <CardTitle>Dados pessoais</CardTitle>
                <CardDescription>
                    Revise as informações principais de identificação do
                    paciente.
                </CardDescription>
            </CardHeader>
            <CardContent className="grid gap-6 md:grid-cols-2">
                <FieldGroup
                    id="nome"
                    label="Nome"
                    required
                    error={getError('nome')}
                >
                    <Input
                        id="nome"
                        value={data.nome}
                        onChange={(e) => onChange('nome', e.target.value)}
                        placeholder="Nome completo"
                        maxLength={100}
                        disabled={processing}
                        aria-invalid={Boolean(getError('nome'))}
                    />
                </FieldGroup>

                <FieldGroup
                    id="cpf"
                    label="CPF"
                    hint="Use 11 números. A formatação é aplicada automaticamente."
                    error={getError('cpf')}
                >
                    <Input
                        id="cpf"
                        inputMode="numeric"
                        value={formatCpf(data.cpf)}
                        onChange={(e) =>
                            onChange(
                                'cpf',
                                onlyDigits(e.target.value).slice(0, 11),
                            )
                        }
                        placeholder="000.000.000-00"
                        maxLength={14}
                        disabled={processing}
                        aria-invalid={Boolean(getError('cpf'))}
                    />
                </FieldGroup>

                <FieldGroup id="email" label="E-mail" error={getError('email')}>
                    <Input
                        id="email"
                        type="email"
                        value={data.email}
                        onChange={(e) => onChange('email', e.target.value)}
                        placeholder="email@exemplo.com"
                        maxLength={50}
                        disabled={processing}
                        aria-invalid={Boolean(getError('email'))}
                    />
                </FieldGroup>

                <FieldGroup
                    id="data_nascimento"
                    label="Data de nascimento"
                    error={getError('data_nascimento')}
                >
                    <Input
                        id="data_nascimento"
                        type="date"
                        value={data.data_nascimento}
                        onChange={(e) =>
                            onChange('data_nascimento', e.target.value)
                        }
                        disabled={processing}
                        aria-invalid={Boolean(getError('data_nascimento'))}
                    />
                </FieldGroup>

                <FieldGroup
                    id="primeiro_caso"
                    label="Primeiro caso"
                    hint={`${data.primeiro_caso.length}/255 caracteres`}
                    error={getError('primeiro_caso')}
                    className="md:col-span-2"
                >
                    <textarea
                        id="primeiro_caso"
                        value={data.primeiro_caso}
                        onChange={(e) =>
                            onChange('primeiro_caso', e.target.value)
                        }
                        placeholder="Descrição do primeiro caso"
                        maxLength={255}
                        disabled={processing}
                        aria-invalid={Boolean(getError('primeiro_caso'))}
                        className="flex min-h-24 w-full rounded-md border border-input bg-transparent px-3 py-2 text-base shadow-xs transition-[color,box-shadow] outline-none selection:bg-primary selection:text-primary-foreground file:text-foreground placeholder:text-muted-foreground focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 disabled:pointer-events-none disabled:cursor-not-allowed disabled:opacity-50 aria-invalid:border-destructive aria-invalid:ring-destructive/20 md:text-sm dark:aria-invalid:ring-destructive/40"
                    />
                </FieldGroup>
            </CardContent>
        </Card>
    );
}

function ContactsSection({
    contatos,
    processing,
    getError,
    onAdd,
    onRemove,
    onUpdate,
}: {
    contatos: ContatoForm[];
    processing: boolean;
    getError: (field: string) => string | undefined;
    onAdd: () => void;
    onRemove: (index: number) => void;
    onUpdate: <K extends keyof ContatoForm>(
        index: number,
        field: K,
        value: ContatoForm[K],
    ) => void;
}) {
    return (
        <Card>
            <CardHeader className="gap-4 sm:flex-row sm:items-start sm:justify-between">
                <div className="space-y-1.5">
                    <CardTitle>Contatos</CardTitle>
                    <CardDescription>
                        Liste, adicione, edite ou remova telefones do paciente.
                    </CardDescription>
                </div>
                <Button
                    type="button"
                    variant="outline"
                    size="sm"
                    onClick={onAdd}
                    disabled={processing}
                >
                    <Plus className="mr-1 h-4 w-4" />
                    Adicionar contato
                </Button>
            </CardHeader>
            <CardContent className="space-y-4">
                {contatos.length === 0 ? (
                    <div className="rounded-md border border-dashed p-6 text-center">
                        <p className="text-sm font-medium">
                            Nenhum contato adicionado
                        </p>
                        <p className="mt-1 text-sm text-muted-foreground">
                            Adicione um telefone para facilitar a comunicação
                            com o paciente.
                        </p>
                        <Button
                            type="button"
                            variant="outline"
                            size="sm"
                            className="mt-4"
                            onClick={onAdd}
                            disabled={processing}
                        >
                            <Plus className="mr-1 h-4 w-4" />
                            Adicionar contato
                        </Button>
                    </div>
                ) : (
                    contatos.map((contato, index) => (
                        <ContactRow
                            key={contato.id ?? `new-${index}`}
                            contato={contato}
                            index={index}
                            processing={processing}
                            error={getError(`contatos.${index}.numero`)}
                            onRemove={onRemove}
                            onUpdate={onUpdate}
                        />
                    ))
                )}
            </CardContent>
        </Card>
    );
}

function ContactRow({
    contato,
    index,
    processing,
    error,
    onRemove,
    onUpdate,
}: {
    contato: ContatoForm;
    index: number;
    processing: boolean;
    error: string | undefined;
    onRemove: (index: number) => void;
    onUpdate: <K extends keyof ContatoForm>(
        index: number,
        field: K,
        value: ContatoForm[K],
    ) => void;
}) {
    const numberId = `contato-${index}-numero`;
    const whatsappId = `contato-${index}-whatsapp`;

    return (
        <div className="grid gap-4 rounded-md border p-4 sm:grid-cols-[minmax(0,1fr)_auto_auto] sm:items-start">
            <FieldGroup
                id={numberId}
                label={`Número ${index + 1}`}
                required
                hint="Use DDD e número. Exemplo: (11) 99999-9999."
                error={error}
            >
                <Input
                    id={numberId}
                    inputMode="tel"
                    value={formatPhone(contato.numero)}
                    onChange={(e) =>
                        onUpdate(
                            index,
                            'numero',
                            onlyDigits(e.target.value).slice(0, 11),
                        )
                    }
                    placeholder="(00) 00000-0000"
                    maxLength={15}
                    disabled={processing}
                    aria-invalid={Boolean(error)}
                />
            </FieldGroup>

            <div className="flex items-center gap-2 sm:pt-8">
                <Checkbox
                    id={whatsappId}
                    checked={contato.whatsapp}
                    disabled={processing}
                    onCheckedChange={(checked) =>
                        onUpdate(index, 'whatsapp', checked === true)
                    }
                />
                <Label htmlFor={whatsappId}>WhatsApp</Label>
            </div>

            <Button
                type="button"
                variant="ghost"
                size="icon"
                className="justify-self-start sm:mt-6"
                onClick={() => onRemove(index)}
                disabled={processing}
                aria-label={`Remover contato ${index + 1}`}
                title={`Remover contato ${index + 1}`}
            >
                <Trash2 className="h-4 w-4" />
            </Button>
        </div>
    );
}

function FieldGroup({
    id,
    label,
    required = false,
    hint,
    error,
    className,
    children,
}: {
    id: string;
    label: string;
    required?: boolean;
    hint?: string;
    error?: string;
    className?: string;
    children: ReactNode;
}) {
    return (
        <div className={`grid gap-2 ${className ?? ''}`}>
            <Label htmlFor={id}>
                {label}{' '}
                {required && <span className="text-destructive">*</span>}
            </Label>
            {children}
            {hint && !error && (
                <p className="text-xs text-muted-foreground">{hint}</p>
            )}
            <InputError message={error} />
        </div>
    );
}

function FormActions({
    processing,
    hasUnsavedChanges,
    onCancel,
}: {
    processing: boolean;
    hasUnsavedChanges: boolean;
    onCancel: () => void;
}) {
    return (
        <Card>
            <CardFooter className="flex flex-col-reverse gap-3 sm:flex-row sm:items-center sm:justify-between">
                <p className="text-sm text-muted-foreground">
                    {hasUnsavedChanges
                        ? 'Existem alterações pendentes.'
                        : 'Sem alterações pendentes.'}
                </p>
                <div className="flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
                    <Button
                        type="button"
                        variant="outline"
                        onClick={onCancel}
                        disabled={processing}
                    >
                        Cancelar
                    </Button>
                    <Button
                        type="submit"
                        disabled={processing || !hasUnsavedChanges}
                    >
                        {processing && <Spinner className="mr-2" />}
                        {processing ? 'Salvando...' : 'Salvar alterações'}
                    </Button>
                </div>
            </CardFooter>
        </Card>
    );
}

function CancelPatientEditDialog({
    open,
    onOpenChange,
    onConfirm,
}: {
    open: boolean;
    onOpenChange: (open: boolean) => void;
    onConfirm: () => void;
}) {
    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>Descartar alterações?</DialogTitle>
                    <DialogDescription>
                        As alterações feitas neste paciente serão perdidas se
                        você sair desta tela.
                    </DialogDescription>
                </DialogHeader>
                <DialogFooter>
                    <DialogClose asChild>
                        <Button variant="outline">Continuar editando</Button>
                    </DialogClose>
                    <Button variant="destructive" onClick={onConfirm}>
                        Descartar alterações
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    );
}

function validateForm(data: FormValues): FormErrors {
    const validationErrors: FormErrors = {};

    if (data.nome.trim() === '') {
        validationErrors.nome = 'Informe o nome do paciente.';
    }

    if (data.cpf !== '' && onlyDigits(data.cpf).length !== 11) {
        validationErrors.cpf = 'Informe um CPF com 11 números.';
    }

    data.contatos.forEach((contato, index) => {
        const digits = onlyDigits(contato.numero);

        if (digits.length === 0) {
            validationErrors[`contatos.${index}.numero`] =
                'Informe o número do contato.';

            return;
        }

        if (digits.length < 10) {
            validationErrors[`contatos.${index}.numero`] =
                'Informe DDD e número do contato.';
        }
    });

    return validationErrors;
}

function isDirty(data: FormValues, initialData: FormValues) {
    return JSON.stringify(data) !== JSON.stringify(initialData);
}

function onlyDigits(value: string) {
    return value.replace(/\D/g, '');
}

function formatCpf(value: string) {
    const digits = onlyDigits(value).slice(0, 11);

    if (digits.length <= 3) {
        return digits;
    }

    if (digits.length <= 6) {
        return `${digits.slice(0, 3)}.${digits.slice(3)}`;
    }

    if (digits.length <= 9) {
        return `${digits.slice(0, 3)}.${digits.slice(3, 6)}.${digits.slice(6)}`;
    }

    return `${digits.slice(0, 3)}.${digits.slice(3, 6)}.${digits.slice(6, 9)}-${digits.slice(9)}`;
}

function formatPhone(value: string) {
    const digits = onlyDigits(value).slice(0, 11);

    if (digits.length <= 2) {
        return digits;
    }

    if (digits.length <= 6) {
        return `(${digits.slice(0, 2)}) ${digits.slice(2)}`;
    }

    if (digits.length <= 10) {
        return `(${digits.slice(0, 2)}) ${digits.slice(2, 6)}-${digits.slice(6)}`;
    }

    return `(${digits.slice(0, 2)}) ${digits.slice(2, 7)}-${digits.slice(7)}`;
}

PatientEdit.layout = {
    breadcrumbs: [
        { title: 'Admin', href: '/admin' },
        { title: 'Pacientes', href: '/admin/patients' },
        { title: 'Editar', href: '#' },
    ],
};
