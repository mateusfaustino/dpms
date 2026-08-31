import { Head } from '@inertiajs/react';
import Heading from '@/components/heading';
import { DentistForm } from './dentist-form';
import type { Clinic, Dentist, DentistContact } from './types';

export default function DentistEdit({
    dentista,
    clinicas,
    contatos,
}: {
    dentista: Dentist;
    clinicas: Clinic[];
    contatos: DentistContact[];
}) {
    return (
        <>
            <Head title={`Editar ${dentista.nome}`} />
            <div className="mx-auto flex w-full max-w-5xl flex-1 flex-col gap-6 p-4 sm:p-6 lg:p-8">
                <Heading
                    title={`Editar ${dentista.nome}`}
                    description="Atualize os dados profissionais, a clínica e os contatos."
                />
                <DentistForm
                    dentist={dentista}
                    clinics={clinicas}
                    contacts={contatos}
                />
            </div>
        </>
    );
}

DentistEdit.layout = {
    breadcrumbs: [
        { title: 'Admin', href: '/admin' },
        { title: 'Dentistas', href: '/admin/dentists' },
        { title: 'Editar', href: '#' },
    ],
};
