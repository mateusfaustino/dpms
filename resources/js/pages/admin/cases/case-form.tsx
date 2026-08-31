import { Link, useForm } from '@inertiajs/react';
import { Layers3, Save, Sparkles } from 'lucide-react';
import type { FormEvent, ReactNode } from 'react';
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
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import type { CaseStage, ClinicalCase, Option, PaymentOption } from './types';

type FormData = {
    dentista_id: string;
    tratamento: string;
    paciente_id: string;
    valor: string;
    forma_de_pagamento: string;
    prazo_de_entrega: string;
    nota_fiscal: string;
    observacoes: string;
    quantidade_etapas: number;
    etapas: CaseStage[];
};

export function CaseForm({
    clinicalCase,
    stages = [],
    dentists,
    patients,
    paymentOptions,
}: {
    clinicalCase?: ClinicalCase;
    stages?: CaseStage[];
    dentists: Option[];
    patients: Option[];
    paymentOptions: PaymentOption[];
}) {
    const editing = clinicalCase !== undefined;
    const initial = useMemo<FormData>(
        () => ({
            dentista_id: clinicalCase?.dentista_id ?? '',
            tratamento: clinicalCase?.tratamento ?? '',
            paciente_id: clinicalCase?.paciente_id ?? '',
            valor: clinicalCase?.valor ?? '',
            forma_de_pagamento: clinicalCase?.forma_de_pagamento ?? '',
            prazo_de_entrega: clinicalCase?.prazo_de_entrega ?? '',
            nota_fiscal: clinicalCase?.nota_fiscal ?? '',
            observacoes: clinicalCase?.observacoes ?? '',
            quantidade_etapas: stages.length,
            etapas: stages.map((stage) => ({ ...stage })),
        }),
        [clinicalCase, stages],
    );
    const { data, setData, post, put, processing, errors, transform } =
        useForm<FormData>(initial);
    const [localError, setLocalError] = useState('');
    const generated = data.etapas.length === data.quantidade_etapas;

    function generateStages() {
        if (data.quantidade_etapas < 0 || data.quantidade_etapas > 50) {
            setLocalError('Informe uma quantidade entre 0 e 50 etapas.');

            return;
        }

        setLocalError('');
        setData(
            'etapas',
            Array.from({ length: data.quantidade_etapas }, (_, index) => ({
                etapa: index + 1,
                prazo_saida: data.etapas[index]?.prazo_saida ?? '',
                data_saida: data.etapas[index]?.data_saida ?? null,
            })),
        );
    }

    function updateStage(
        index: number,
        field: 'prazo_saida' | 'data_saida',
        value: string,
    ) {
        setData(
            'etapas',
            data.etapas.map((stage, current) =>
                current === index
                    ? {
                          ...stage,
                          [field]:
                              value === '' && field === 'data_saida'
                                  ? null
                                  : value,
                      }
                    : stage,
            ),
        );
    }

    function submit(event: FormEvent) {
        event.preventDefault();

        if (!generated) {
            setLocalError('Clique em “Gerar etapas” antes de salvar o caso.');

            return;
        }

        transform((values) => ({
            ...values,
            nota_fiscal: values.nota_fiscal.trim() || null,
            observacoes: values.observacoes.trim() || null,
        }));

        if (editing) {
            put(`/admin/cases/${clinicalCase.id}`);
        } else {
            post('/admin/cases');
        }
    }

    return (
        <form onSubmit={submit} className="grid gap-6" noValidate>
            <Card>
                <CardHeader>
                    <CardTitle>Dados do caso clínico</CardTitle>
                    <CardDescription>
                        Campos com * são obrigatórios.
                    </CardDescription>
                </CardHeader>
                <CardContent className="grid gap-5 sm:grid-cols-2">
                    <Field
                        label="Dentista responsável"
                        id="dentista_id"
                        required
                        error={errors.dentista_id}
                    >
                        <NativeSelect
                            id="dentista_id"
                            value={data.dentista_id}
                            onChange={(value) => setData('dentista_id', value)}
                        >
                            <option value="">Selecione um dentista</option>
                            {dentists.map((item) => (
                                <option key={item.id} value={item.id}>
                                    {item.nome}
                                </option>
                            ))}
                        </NativeSelect>
                    </Field>
                    <Field
                        label="Paciente"
                        id="paciente_id"
                        required
                        error={errors.paciente_id}
                    >
                        <NativeSelect
                            id="paciente_id"
                            value={data.paciente_id}
                            onChange={(value) => setData('paciente_id', value)}
                        >
                            <option value="">Selecione um paciente</option>
                            {patients.map((item) => (
                                <option key={item.id} value={item.id}>
                                    {item.nome}
                                </option>
                            ))}
                        </NativeSelect>
                    </Field>
                    <Field
                        label="Tratamento"
                        id="tratamento"
                        required
                        error={errors.tratamento}
                        className="sm:col-span-2"
                    >
                        <Input
                            id="tratamento"
                            autoFocus
                            maxLength={100}
                            value={data.tratamento}
                            onChange={(event) =>
                                setData('tratamento', event.target.value)
                            }
                        />
                    </Field>
                    <Field
                        label="Valor"
                        id="valor"
                        required
                        error={errors.valor}
                    >
                        <Input
                            id="valor"
                            type="number"
                            min="0"
                            max="9999999999.99"
                            step="0.01"
                            inputMode="decimal"
                            value={data.valor}
                            onChange={(event) =>
                                setData('valor', event.target.value)
                            }
                        />
                    </Field>
                    <Field
                        label="Forma de pagamento"
                        id="forma_de_pagamento"
                        required
                        error={errors.forma_de_pagamento}
                    >
                        <NativeSelect
                            id="forma_de_pagamento"
                            value={data.forma_de_pagamento}
                            onChange={(value) =>
                                setData('forma_de_pagamento', value)
                            }
                        >
                            <option value="">
                                Selecione a forma de pagamento
                            </option>
                            {paymentOptions.map((item) => (
                                <option key={item.value} value={item.value}>
                                    {item.label}
                                </option>
                            ))}
                        </NativeSelect>
                    </Field>
                    <Field
                        label="Prazo de entrega"
                        id="prazo_de_entrega"
                        required
                        error={errors.prazo_de_entrega}
                    >
                        <Input
                            id="prazo_de_entrega"
                            type="date"
                            value={data.prazo_de_entrega}
                            onChange={(event) =>
                                setData('prazo_de_entrega', event.target.value)
                            }
                        />
                    </Field>
                    <Field
                        label="Nota fiscal"
                        id="nota_fiscal"
                        error={errors.nota_fiscal}
                    >
                        <Input
                            id="nota_fiscal"
                            maxLength={100}
                            value={data.nota_fiscal}
                            onChange={(event) =>
                                setData('nota_fiscal', event.target.value)
                            }
                        />
                    </Field>
                    <Field
                        label="Observações"
                        id="observacoes"
                        error={errors.observacoes}
                        className="sm:col-span-2"
                    >
                        <textarea
                            id="observacoes"
                            rows={3}
                            maxLength={255}
                            value={data.observacoes}
                            onChange={(event) =>
                                setData('observacoes', event.target.value)
                            }
                            className="w-full rounded-md border border-input bg-transparent px-3 py-2 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-3 focus-visible:ring-ring/50"
                        />
                        <span className="text-xs text-muted-foreground">
                            {data.observacoes.length}/255 caracteres
                        </span>
                    </Field>
                </CardContent>
            </Card>

            <Card>
                <CardHeader>
                    <CardTitle className="flex items-center gap-2">
                        <Layers3 className="h-5 w-5" />
                        Etapas de alinhadores pares
                    </CardTitle>
                    <CardDescription>
                        Informe a quantidade e gere os campos. Dados já
                        preenchidos serão preservados enquanto a posição
                        existir.
                    </CardDescription>
                </CardHeader>
                <CardContent className="grid gap-5">
                    <div className="flex flex-col items-start gap-3 sm:flex-row sm:items-end">
                        <Field
                            label="Quantidade de etapas"
                            id="quantidade_etapas"
                            required
                            error={localError || errors.quantidade_etapas}
                            className="w-full sm:max-w-xs"
                        >
                            <Input
                                id="quantidade_etapas"
                                type="number"
                                min={0}
                                max={50}
                                value={data.quantidade_etapas}
                                onChange={(event) =>
                                    setData(
                                        'quantidade_etapas',
                                        Number(event.target.value),
                                    )
                                }
                            />
                        </Field>
                        <Button
                            type="button"
                            variant={generated ? 'outline' : 'default'}
                            onClick={generateStages}
                        >
                            <Sparkles className="mr-2 h-4 w-4" />
                            {generated ? 'Gerar novamente' : 'Gerar etapas'}
                        </Button>
                    </div>
                    <InputError message={errors.etapas} />

                    {data.etapas.length === 0 ? (
                        <div className="rounded-lg border border-dashed p-6 text-center text-sm text-muted-foreground">
                            Nenhuma etapa gerada.
                        </div>
                    ) : (
                        <ol className="grid gap-4">
                            {data.etapas.map((stage, index) => (
                                <li
                                    key={stage.etapa}
                                    className="grid gap-4 rounded-lg border p-4 sm:grid-cols-[auto_1fr_1fr] sm:items-start"
                                >
                                    <span
                                        className="flex h-9 w-9 items-center justify-center rounded-full bg-primary font-semibold text-primary-foreground"
                                        aria-label={`Etapa ${stage.etapa}`}
                                    >
                                        {stage.etapa}
                                    </span>
                                    <Field
                                        label="Prazo de entrega"
                                        id={`etapas.${index}.prazo_saida`}
                                        required
                                        error={
                                            errors[
                                                `etapas.${index}.prazo_saida`
                                            ]
                                        }
                                    >
                                        <Input
                                            id={`etapas.${index}.prazo_saida`}
                                            type="date"
                                            value={stage.prazo_saida}
                                            onChange={(event) =>
                                                updateStage(
                                                    index,
                                                    'prazo_saida',
                                                    event.target.value,
                                                )
                                            }
                                        />
                                    </Field>
                                    <Field
                                        label="Data de saída"
                                        id={`etapas.${index}.data_saida`}
                                        hint="Preencha quando a etapa sair."
                                        error={
                                            errors[`etapas.${index}.data_saida`]
                                        }
                                    >
                                        <Input
                                            id={`etapas.${index}.data_saida`}
                                            type="date"
                                            value={stage.data_saida ?? ''}
                                            onChange={(event) =>
                                                updateStage(
                                                    index,
                                                    'data_saida',
                                                    event.target.value,
                                                )
                                            }
                                        />
                                    </Field>
                                </li>
                            ))}
                        </ol>
                    )}
                </CardContent>
                <CardFooter className="flex flex-col-reverse gap-3 border-t pt-6 sm:flex-row sm:justify-end">
                    <Button type="button" variant="outline" asChild>
                        <Link
                            href={
                                editing
                                    ? `/admin/cases/${clinicalCase.id}`
                                    : '/admin/cases'
                            }
                        >
                            Cancelar
                        </Link>
                    </Button>
                    <Button type="submit" disabled={processing || !generated}>
                        {processing ? (
                            <Spinner className="mr-2" />
                        ) : (
                            <Save className="mr-2 h-4 w-4" />
                        )}
                        {editing ? 'Salvar alterações' : 'Criar caso clínico'}
                    </Button>
                </CardFooter>
            </Card>
        </form>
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
    children: ReactNode;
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

function NativeSelect({
    id,
    value,
    onChange,
    children,
}: {
    id: string;
    value: string;
    onChange: (value: string) => void;
    children: ReactNode;
}) {
    return (
        <select
            id={id}
            value={value}
            onChange={(event) => onChange(event.target.value)}
            className="h-9 w-full rounded-md border border-input bg-transparent px-3 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-3 focus-visible:ring-ring/50"
        >
            {children}
        </select>
    );
}
