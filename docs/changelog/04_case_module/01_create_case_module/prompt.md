<role>
  Engenheiro de Software Fullstack especializado em PHP, React, DDD, Arquitetura monolítica modular.
</role>

<context>
Assim funcionará o módulo CaseManagement:

haverá uma opção no menu chamada Casos Clínicos, com os submenus "Listar Casos" e "Adicionar Caso" será adicionado esses menus e submenus em app\Modules\AdminPanel\Presentation\Http\Infrastructure\Config\Menu.php

Haverá uma tabela de casos conforme este escheema em UML:
```

Table casos {
    id: <<PK>> UUID 
    dentista: <<FK>> para dentistas 
    tratamento: varchar(100) 
    paciente_id: <<FK>> para pacientes
    valor: decimal 
    forma_de_pagamento: FormaPagamento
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
    ESPECIE
    PIX
    CARTAO_DEBITO
    CARTAO_CREDITO
    TRANSFERENCIA_BANCARIA
    BOLETO_BANCARIO
}

```

Haverá as opções de adiconar, editar e listar, ver detalhes e desativar caso.

 Haverá um campo para a quantidade de etapas de alinhadores pares. Ao preencher esse campo aparecerá um botão de gerar etapas. As etapas aparecerão abaixo com a possibilidade de preencher os capos de cada etapa.

 Ao visualizar os detalhes do caso, o usuário poderá visualizar os detalhes daquele caso, as etapas de alinhadores pares.

</context>

<goal>
 Criar o módulo de CaseManagement
</goal>

<instructions>
    1. Seguindo as diretrizzes do DDD descritas em docs\spec\DDD\AI_diretrizes_DDD_monolito_modular.md, crie o módulo CaseManagement.
    2. Crie as opções de Menu no app\Modules\AdminPanel\Presentation\Http\Infrastructure\Config\Menu.php
    3. Crie as novas permissions do módulo em app\Modules\PermissionsManagement\Infrastructure\Config\Roles.php nas roles ADMIN, dev, production e comercial.

</instructions>

<rules>
  - No frontend siga as diretrizes das 10 Heurísticas de nielsen descritas nos arquivos da pasta docs\spec\heuristics
  - No backend siga as diretrizes do arquivo docs\spec\DDD\AI_diretrizes_DDD_monolito_modular.md
  - Seguir SOLID, Clean Code e PSR-12 (em PHP) ou padrões equivalentes.
  - Garantir segurança contra vulnerabilidades comuns (OWASP Top 10).
  - Estruturar em camadas (Controller, Service, Repository).
</rules>

