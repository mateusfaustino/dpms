import { Head } from '@inertiajs/react';
import Heading from '@/components/heading';
import { CaseForm } from './case-form';
import type { CaseStage, ClinicalCase, Option, PaymentOption } from './types';

export default function CaseEdit({
    caso,
    etapas,
    dentistas,
    pacientes,
    formasPagamento,
}: {
    caso: ClinicalCase;
    etapas: CaseStage[];
    dentistas: Option[];
    pacientes: Option[];
    formasPagamento: PaymentOption[];
}) {
    return (
        <>
            <Head title={`Editar ${caso.tratamento}`} />
            <main className="mx-auto flex w-full max-w-5xl flex-1 flex-col gap-6 p-4 sm:p-6 lg:p-8">
                <Heading
                    title="Editar caso clínico"
                    description="Revise os dados e gere novamente as etapas caso altere a quantidade."
                />
                <CaseForm
                    clinicalCase={caso}
                    stages={etapas}
                    dentists={dentistas}
                    patients={pacientes}
                    paymentOptions={formasPagamento}
                />
            </main>
        </>
    );
}

CaseEdit.layout = {
    breadcrumbs: [
        { title: 'Admin', href: '/admin' },
        { title: 'Casos Clínicos', href: '/admin/cases' },
        { title: 'Editar', href: '#' },
    ],
};
