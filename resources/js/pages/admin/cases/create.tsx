import { Head } from '@inertiajs/react';
import Heading from '@/components/heading';
import { CaseForm } from './case-form';
import type { Option, PaymentOption } from './types';

export default function CaseCreate({
    dentistas,
    pacientes,
    formasPagamento,
}: {
    dentistas: Option[];
    pacientes: Option[];
    formasPagamento: PaymentOption[];
}) {
    return (
        <>
            <Head title="Adicionar caso clínico" />
            <main className="mx-auto flex w-full max-w-5xl flex-1 flex-col gap-6 p-4 sm:p-6 lg:p-8">
                <Heading
                    title="Adicionar caso clínico"
                    description="Cadastre os dados comerciais, o prazo e as etapas de alinhadores."
                />
                <CaseForm
                    dentists={dentistas}
                    patients={pacientes}
                    paymentOptions={formasPagamento}
                />
            </main>
        </>
    );
}

CaseCreate.layout = {
    breadcrumbs: [
        { title: 'Admin', href: '/admin' },
        { title: 'Casos Clínicos', href: '/admin/cases' },
        { title: 'Adicionar', href: '#' },
    ],
};
