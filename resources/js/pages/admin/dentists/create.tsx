import { Head } from '@inertiajs/react';
import Heading from '@/components/heading';
import { DentistForm } from './dentist-form';
import type { Clinic } from './types';

export default function DentistCreate({ clinicas }: { clinicas: Clinic[] }) {
    return (
        <>
            <Head title="Adicionar dentista" />
            <div className="mx-auto flex w-full max-w-5xl flex-1 flex-col gap-6 p-4 sm:p-6 lg:p-8">
                <Heading
                    title="Adicionar dentista"
                    description="Cadastre os dados profissionais, a clínica e os contatos."
                />
                <DentistForm clinics={clinicas} />
            </div>
        </>
    );
}

DentistCreate.layout = {
    breadcrumbs: [
        { title: 'Admin', href: '/admin' },
        { title: 'Dentistas', href: '/admin/dentists' },
        { title: 'Adicionar', href: '#' },
    ],
};
