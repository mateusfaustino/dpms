export type Dentist = {
    id: string;
    nome: string;
    cro: string | null;
    email: string | null;
    clinica_id: string | null;
    clinica_nome?: string | null;
    active: boolean;
    created_at: string | null;
    updated_at: string | null;
};

export type Clinic = {
    id: string;
    nome: string;
    numero_endereco: string | null;
    rua_endereco: string | null;
    bairro_endereco: string | null;
    cidade_endereco: string | null;
};

export type DentistContact = {
    id?: string;
    numero: string;
    whatsapp: boolean;
    active?: boolean;
};
