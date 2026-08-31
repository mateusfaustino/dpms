export type Option = { id: string; nome: string };
export type PaymentOption = { value: string; label: string };

export type CaseStage = {
    id?: string;
    etapa: number;
    prazo_saida: string;
    data_saida: string | null;
    active?: boolean;
};

export type ProductionStage = {
    id: string | null;
    nome: string;
    indice_etapa: number;
    active: boolean;
};

export type ProductionHistoryItem = {
    id: string | null;
    production_stage: ProductionStage | null;
    iniciado_em: string;
    concluido_em: string | null;
};

export type ProductionLineStatus = {
    status: 'pending' | 'overdue' | 'due_soon' | 'in_production' | 'completed';
    completed_at: string | null;
    current_stage: ProductionStage | null;
    next_stage: ProductionStage | null;
    history: ProductionHistoryItem[];
    can_start: boolean;
    can_advance: boolean;
    can_complete: boolean;
};

export type ClinicalCase = {
    id: string;
    dentista_id: string;
    dentista_nome: string | null;
    tratamento: string;
    paciente_id: string;
    paciente_nome: string | null;
    valor: string;
    forma_de_pagamento: string;
    forma_de_pagamento_label: string;
    prazo_de_entrega: string;
    nota_fiscal: string | null;
    observacoes: string | null;
    active: boolean;
    created_at: string | null;
    updated_at: string | null;
};
