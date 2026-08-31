import { Link, useForm } from '@inertiajs/react';
import { Building2, MessageCircle, Plus, Save, Trash2 } from 'lucide-react';
import type { FormEvent } from 'react';
import { useMemo, useState } from 'react';
import InputError from '@/components/input-error';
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
import type { Clinic, Dentist, DentistContact } from './types';

type FormData = {
    nome: string;
    cro: string;
    email: string;
    clinica_id: string;
    nova_clinica: null | {
        nome: string;
        numero_endereco: string;
        rua_endereco: string;
        bairro_endereco: string;
        cidade_endereco: string;
    };
    contatos: DentistContact[];
};

export function DentistForm({
    dentist,
    clinics,
    contacts = [],
}: {
    dentist?: Dentist;
    clinics: Clinic[];
    contacts?: DentistContact[];
}) {
    const editing = dentist !== undefined;
    const initial = useMemo<FormData>(
        () => ({
            nome: dentist?.nome ?? '',
            cro: dentist?.cro ?? '',
            email: dentist?.email ?? '',
            clinica_id: dentist?.clinica_id ?? '',
            nova_clinica: null,
            contatos: contacts
                .filter((contact) => contact.active !== false)
                .map((contact) => ({
                    id: contact.id,
                    numero: formatPhone(contact.numero),
                    whatsapp: contact.whatsapp,
                })),
        }),
        [dentist, contacts],
    );
    const { data, setData, post, put, processing, errors, transform } =
        useForm<FormData>(initial);
    const [localErrors, setLocalErrors] = useState<Record<string, string>>({});
    const [confirmCancel, setConfirmCancel] = useState(false);
    const dirty = JSON.stringify(data) !== JSON.stringify(initial);

    function submit(event: FormEvent) {
        event.preventDefault();
        const validation = validate(data);
        setLocalErrors(validation);

        if (Object.keys(validation).length > 0) {
            return;
        }

        transform((values) => ({
            ...values,
            cro: values.cro.trim() || null,
            email: values.email.trim() || null,
            clinica_id: values.nova_clinica ? null : values.clinica_id || null,
            contatos: values.contatos.map((contact) => ({
                ...contact,
                numero: digits(contact.numero),
            })),
        }));

        if (editing) {
            put(`/admin/dentists/${dentist.id}`);
        } else {
            post('/admin/dentists');
        }
    }

    function cancel() {
        if (dirty) {
            setConfirmCancel(true);
        } else {
            window.location.assign('/admin/dentists');
        }
    }

    function addContact() {
        if (data.contatos.length < 10) {
            setData('contatos', [
                ...data.contatos,
                { numero: '', whatsapp: false },
            ]);
        }
    }

    return (
        <>
            <form onSubmit={submit} className="grid gap-6" noValidate>
                <Card>
                    <CardHeader>
                        <CardTitle>Dados profissionais</CardTitle>
                        <CardDescription>
                            Identificação principal do dentista. Campos com *
                            são obrigatórios.
                        </CardDescription>
                    </CardHeader>
                    <CardContent className="grid gap-5 sm:grid-cols-2">
                        <Field
                            label="Nome completo"
                            id="nome"
                            required
                            error={localErrors.nome ?? errors.nome}
                            className="sm:col-span-2"
                        >
                            <Input
                                id="nome"
                                value={data.nome}
                                maxLength={100}
                                autoFocus
                                onChange={(e) =>
                                    setData('nome', e.target.value)
                                }
                                aria-invalid={Boolean(
                                    localErrors.nome ?? errors.nome,
                                )}
                            />
                        </Field>
                        <Field
                            label="CRO"
                            id="cro"
                            hint="Ex.: CE-12345"
                            error={errors.cro}
                        >
                            <Input
                                id="cro"
                                value={data.cro}
                                maxLength={15}
                                onChange={(e) =>
                                    setData('cro', e.target.value.toUpperCase())
                                }
                            />
                        </Field>
                        <Field
                            label="E-mail"
                            id="email"
                            error={localErrors.email ?? errors.email}
                        >
                            <Input
                                id="email"
                                type="email"
                                value={data.email}
                                maxLength={50}
                                autoComplete="email"
                                onChange={(e) =>
                                    setData('email', e.target.value)
                                }
                            />
                        </Field>
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader>
                        <CardTitle className="flex items-center gap-2">
                            <Building2 className="h-5 w-5" />
                            Clínica
                        </CardTitle>
                        <CardDescription>
                            Escolha uma clínica existente ou cadastre uma nova
                            sem sair desta tela.
                        </CardDescription>
                    </CardHeader>
                    <CardContent className="grid gap-4">
                        <div
                            className="flex flex-wrap gap-2"
                            role="group"
                            aria-label="Tipo de clínica"
                        >
                            <Button
                                type="button"
                                variant={
                                    data.nova_clinica === null
                                        ? 'default'
                                        : 'outline'
                                }
                                onClick={() => setData('nova_clinica', null)}
                            >
                                Clínica existente
                            </Button>
                            <Button
                                type="button"
                                variant={
                                    data.nova_clinica !== null
                                        ? 'default'
                                        : 'outline'
                                }
                                onClick={() =>
                                    setData('nova_clinica', {
                                        nome: '',
                                        numero_endereco: '',
                                        rua_endereco: '',
                                        bairro_endereco: '',
                                        cidade_endereco: '',
                                    })
                                }
                            >
                                Nova clínica
                            </Button>
                        </div>
                        {data.nova_clinica === null ? (
                            <Field
                                label="Clínica"
                                id="clinica_id"
                                hint={
                                    clinics.length === 0
                                        ? 'Nenhuma clínica cadastrada. Use “Nova clínica”.'
                                        : 'Este campo é opcional.'
                                }
                                error={errors.clinica_id}
                            >
                                <select
                                    id="clinica_id"
                                    value={data.clinica_id}
                                    onChange={(e) =>
                                        setData('clinica_id', e.target.value)
                                    }
                                    className="h-9 w-full rounded-md border border-input bg-transparent px-3 text-sm shadow-xs focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                                >
                                    <option value="">
                                        Sem clínica vinculada
                                    </option>
                                    {clinics.map((clinic) => (
                                        <option
                                            key={clinic.id}
                                            value={clinic.id}
                                        >
                                            {clinic.nome}
                                            {clinic.cidade_endereco
                                                ? ` — ${clinic.cidade_endereco}`
                                                : ''}
                                        </option>
                                    ))}
                                </select>
                            </Field>
                        ) : (
                            <div className="grid gap-4 rounded-md border bg-muted/20 p-4 sm:grid-cols-3">
                                <Field
                                    label="Nome da clínica"
                                    id="clinic-name"
                                    required
                                    error={
                                        localErrors['nova_clinica.nome'] ??
                                        errors['nova_clinica.nome']
                                    }
                                    className="sm:col-span-3"
                                >
                                    <Input
                                        id="clinic-name"
                                        maxLength={100}
                                        value={data.nova_clinica.nome}
                                        onChange={(e) =>
                                            setData('nova_clinica', {
                                                ...data.nova_clinica!,
                                                nome: e.target.value,
                                            })
                                        }
                                    />
                                </Field>
                                <Field
                                    label="Rua"
                                    id="clinic-street"
                                    error={errors['nova_clinica.rua_endereco']}
                                    className="sm:col-span-2"
                                >
                                    <Input
                                        id="clinic-street"
                                        maxLength={50}
                                        value={data.nova_clinica.rua_endereco}
                                        placeholder="Ex.: Rua Silva Jatahy"
                                        onChange={(e) =>
                                            setData('nova_clinica', {
                                                ...data.nova_clinica!,
                                                rua_endereco: e.target.value,
                                            })
                                        }
                                    />
                                </Field>
                                <Field
                                    label="Número"
                                    id="clinic-number"
                                    error={
                                        errors['nova_clinica.numero_endereco']
                                    }
                                >
                                    <Input
                                        id="clinic-number"
                                        maxLength={10}
                                        value={
                                            data.nova_clinica.numero_endereco
                                        }
                                        placeholder="Ex.: 120"
                                        onChange={(e) =>
                                            setData('nova_clinica', {
                                                ...data.nova_clinica!,
                                                numero_endereco: e.target.value,
                                            })
                                        }
                                    />
                                </Field>
                                <Field
                                    label="Bairro"
                                    id="clinic-district"
                                    error={
                                        errors['nova_clinica.bairro_endereco']
                                    }
                                >
                                    <Input
                                        id="clinic-district"
                                        maxLength={50}
                                        value={
                                            data.nova_clinica.bairro_endereco
                                        }
                                        onChange={(e) =>
                                            setData('nova_clinica', {
                                                ...data.nova_clinica!,
                                                bairro_endereco: e.target.value,
                                            })
                                        }
                                    />
                                </Field>
                                <Field
                                    label="Cidade"
                                    id="clinic-city"
                                    error={
                                        errors['nova_clinica.cidade_endereco']
                                    }
                                >
                                    <Input
                                        id="clinic-city"
                                        maxLength={50}
                                        value={
                                            data.nova_clinica.cidade_endereco
                                        }
                                        onChange={(e) =>
                                            setData('nova_clinica', {
                                                ...data.nova_clinica!,
                                                cidade_endereco: e.target.value,
                                            })
                                        }
                                    />
                                </Field>
                            </div>
                        )}
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader className="flex-row items-start justify-between gap-4">
                        <div>
                            <CardTitle>Contatos</CardTitle>
                            <CardDescription>
                                Até 10 telefones; marque os que recebem
                                WhatsApp.
                            </CardDescription>
                        </div>
                        <Button
                            type="button"
                            variant="outline"
                            size="sm"
                            onClick={addContact}
                            disabled={data.contatos.length >= 10}
                        >
                            <Plus className="mr-1 h-4 w-4" />
                            Adicionar
                        </Button>
                    </CardHeader>
                    <CardContent className="grid gap-3">
                        {data.contatos.length === 0 ? (
                            <div className="rounded-md border border-dashed p-6 text-center text-sm text-muted-foreground">
                                Nenhum contato adicionado.
                            </div>
                        ) : (
                            data.contatos.map((contact, index) => (
                                <div
                                    key={contact.id ?? index}
                                    className="grid gap-3 rounded-md border p-4 sm:grid-cols-[1fr_auto_auto] sm:items-start"
                                >
                                    <Field
                                        label={`Telefone ${index + 1}`}
                                        id={`contact-${index}`}
                                        error={
                                            localErrors[
                                                `contatos.${index}.numero`
                                            ] ??
                                            errors[`contatos.${index}.numero`]
                                        }
                                    >
                                        <Input
                                            id={`contact-${index}`}
                                            inputMode="tel"
                                            value={contact.numero}
                                            onChange={(e) => {
                                                const next = [...data.contatos];
                                                next[index] = {
                                                    ...contact,
                                                    numero: formatPhone(
                                                        e.target.value,
                                                    ),
                                                };
                                                setData('contatos', next);
                                            }}
                                            placeholder="(85) 99999-9999"
                                        />
                                    </Field>
                                    <label className="mt-7 flex h-9 cursor-pointer items-center gap-2 rounded-md border px-3 text-sm">
                                        <Checkbox
                                            checked={contact.whatsapp}
                                            onCheckedChange={(checked) => {
                                                const next = [...data.contatos];
                                                next[index] = {
                                                    ...contact,
                                                    whatsapp: checked === true,
                                                };
                                                setData('contatos', next);
                                            }}
                                        />
                                        <MessageCircle className="h-4 w-4" />
                                        WhatsApp
                                    </label>
                                    <Button
                                        type="button"
                                        variant="ghost"
                                        size="icon"
                                        className="mt-7 text-destructive"
                                        aria-label={`Remover telefone ${index + 1}`}
                                        onClick={() =>
                                            setData(
                                                'contatos',
                                                data.contatos.filter(
                                                    (_, itemIndex) =>
                                                        itemIndex !== index,
                                                ),
                                            )
                                        }
                                    >
                                        <Trash2 className="h-4 w-4" />
                                    </Button>
                                </div>
                            ))
                        )}
                    </CardContent>
                </Card>

                <Card>
                    <CardFooter className="flex flex-col-reverse gap-3 sm:flex-row sm:items-center sm:justify-between">
                        <p className="text-sm text-muted-foreground">
                            {dirty
                                ? 'Existem alterações pendentes.'
                                : editing
                                  ? 'Sem alterações pendentes.'
                                  : 'Preencha os dados para cadastrar.'}
                        </p>
                        <div className="flex gap-2">
                            <Button
                                type="button"
                                variant="outline"
                                onClick={cancel}
                                disabled={processing}
                            >
                                Cancelar
                            </Button>
                            <Button
                                type="submit"
                                disabled={processing || (editing && !dirty)}
                            >
                                {processing ? (
                                    <Spinner className="mr-2" />
                                ) : (
                                    <Save className="mr-2 h-4 w-4" />
                                )}
                                {processing
                                    ? 'Salvando...'
                                    : editing
                                      ? 'Salvar alterações'
                                      : 'Cadastrar dentista'}
                            </Button>
                        </div>
                    </CardFooter>
                </Card>
            </form>
            <Dialog open={confirmCancel} onOpenChange={setConfirmCancel}>
                <DialogContent>
                    <DialogHeader>
                        <DialogTitle>Descartar alterações?</DialogTitle>
                        <DialogDescription>
                            Os dados preenchidos nesta tela serão perdidos.
                        </DialogDescription>
                    </DialogHeader>
                    <DialogFooter>
                        <DialogClose asChild>
                            <Button variant="outline">
                                Continuar editando
                            </Button>
                        </DialogClose>
                        <Button variant="destructive" asChild>
                            <Link href="/admin/dentists">Descartar e sair</Link>
                        </Button>
                    </DialogFooter>
                </DialogContent>
            </Dialog>
        </>
    );
}

function Field({
    label,
    id,
    required,
    hint,
    error,
    className,
    children,
}: {
    label: string;
    id: string;
    required?: boolean;
    hint?: string;
    error?: string;
    className?: string;
    children: React.ReactNode;
}) {
    return (
        <div className={`grid gap-2 ${className ?? ''}`}>
            <Label htmlFor={id}>
                {label}
                {required && <span className="text-destructive"> *</span>}
            </Label>
            {children}
            {hint && !error && (
                <p className="text-xs text-muted-foreground">{hint}</p>
            )}
            <InputError message={error} />
        </div>
    );
}

function validate(data: FormData) {
    const errors: Record<string, string> = {};

    if (!data.nome.trim()) {
        errors.nome = 'Informe o nome do dentista.';
    }

    if (data.email && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(data.email)) {
        errors.email = 'Informe um e-mail válido.';
    }

    if (data.nova_clinica && !data.nova_clinica.nome.trim()) {
        errors['nova_clinica.nome'] = 'Informe o nome da nova clínica.';
    }

    data.contatos.forEach((contact, index) => {
        if (digits(contact.numero).length < 10) {
            errors[`contatos.${index}.numero`] =
                'Informe DDD e número do telefone.';
        }
    });

    return errors;
}

function digits(value: string) {
    return value.replace(/\D/g, '').slice(0, 11);
}
function formatPhone(value: string) {
    const valueDigits = digits(value);

    if (valueDigits.length <= 2) {
        return valueDigits;
    }

    if (valueDigits.length <= 6) {
        return `(${valueDigits.slice(0, 2)}) ${valueDigits.slice(2)}`;
    }

    if (valueDigits.length <= 10) {
        return `(${valueDigits.slice(0, 2)}) ${valueDigits.slice(2, 6)}-${valueDigits.slice(6)}`;
    }

    return `(${valueDigits.slice(0, 2)}) ${valueDigits.slice(2, 7)}-${valueDigits.slice(7)}`;
}
