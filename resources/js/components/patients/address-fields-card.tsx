import InputError from '@/components/input-error';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

export type AddressFormValues = {
    numero_endereco: string;
    rua_endereco: string;
    bairro_endereco: string;
    cidade_endereco: string;
};

type AddressField = keyof AddressFormValues;

type Props = {
    data: AddressFormValues;
    processing: boolean;
    getError: (field: AddressField) => string | undefined;
    onChange: (field: AddressField, value: string) => void;
};

const fields: Array<{
    name: AddressField;
    label: string;
    placeholder: string;
    maxLength: number;
}> = [
    {
        name: 'rua_endereco',
        label: 'Rua',
        placeholder: 'Nome da rua ou avenida',
        maxLength: 50,
    },
    {
        name: 'numero_endereco',
        label: 'Número',
        placeholder: 'Ex.: 120 ou 12A',
        maxLength: 10,
    },
    {
        name: 'bairro_endereco',
        label: 'Bairro',
        placeholder: 'Nome do bairro',
        maxLength: 50,
    },
    {
        name: 'cidade_endereco',
        label: 'Cidade',
        placeholder: 'Nome da cidade',
        maxLength: 50,
    },
];

export default function AddressFieldsCard({
    data,
    processing,
    getError,
    onChange,
}: Props) {
    return (
        <Card>
            <CardHeader>
                <CardTitle>Endereço</CardTitle>
                <CardDescription>
                    Informe onde o paciente reside. Estes dados são opcionais.
                </CardDescription>
            </CardHeader>
            <CardContent className="grid gap-6 sm:grid-cols-[minmax(0,2fr)_minmax(140px,1fr)]">
                {fields.map((field) => {
                    const error = getError(field.name);

                    return (
                        <div key={field.name} className="grid gap-2">
                            <Label htmlFor={field.name}>{field.label}</Label>
                            <Input
                                id={field.name}
                                value={data[field.name]}
                                onChange={(event) =>
                                    onChange(field.name, event.target.value)
                                }
                                placeholder={field.placeholder}
                                maxLength={field.maxLength}
                                disabled={processing}
                                aria-invalid={Boolean(error)}
                                aria-describedby={
                                    error ? `${field.name}-error` : undefined
                                }
                                autoComplete={getAutoComplete(field.name)}
                            />
                            <div id={`${field.name}-error`}>
                                <InputError message={error} />
                            </div>
                        </div>
                    );
                })}
            </CardContent>
        </Card>
    );
}

function getAutoComplete(field: AddressField) {
    const autoComplete: Record<AddressField, string> = {
        rua_endereco: 'address-line1',
        numero_endereco: 'address-line2',
        bairro_endereco: 'address-level3',
        cidade_endereco: 'address-level2',
    };

    return autoComplete[field];
}
