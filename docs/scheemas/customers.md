Table pacientes {
    id: <<PK>> UUID 
    nome: varchar(100) NOT NULL
    primeiro_caso: varchar(255)
    cpf: varchar(13)
    data_nascimento: Date
    active: Bool
    created_at: timestamp NULL DEFAULT NULL
    updated_at: timestamp NULL DEFAULT NULL
}

Table casos {
    id: <<PK>> UUID 
    dentista: varchar(100) 
    tratamento: varchar(100) 
    paciente_id: <<FK>> para pacientes
    valor: decimal 
    forma_de_pagaento: FormaPagamento
    prazo_de_entrega: Date
    nota_fiscal: varchar(100) 
    observacoes: varchar(255) 
    active: Bool
    created_at: timestamp NULL DEFAULT NULL
    updated_at: timestamp NULL DEFAULT NULL
}

Table etapa_alinhadores_pares {
    id: <<PK>> UUID
    etapa: unsigned int
    caso_id: <<FK>> para casos
    prazo_saida: Date
    data_saida: Date
    active: Bool
    created_at: timestamp NULL DEFAULT NULL
    updated_at: timestamp NULL DEFAULT NULL
} 

Enum FormaPagamento {
    DINHEIRO
    PIX
    CARTAO_DEBITO
    CARTAO_CREDITO
    TRANSFERENCIA_BANCARIA
    BOLETO_BANCARIO
}
