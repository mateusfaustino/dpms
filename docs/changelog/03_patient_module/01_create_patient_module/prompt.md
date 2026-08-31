<role>
  Engenheiro de Software Fullstack especializado em PHP, React, DDD, Arquitetura monolítica modular.
</role>

<context>
Assim funcionará o módulo PatientManagement:

haverá uma opção no menu chamada Clientes, com os submenus "Listar clientes" e "Adicionar clientes" conforme app\Modules\AdminPanel\Presentation\Http\Infrastructure\Config\Menu.php

Haverá uma tabela de pacientes conforme este escheema em UML:
```
Table pacientes {
    id: <<PK>> UUID 
    nome: varchar(100) NOT NULL
    primeiro_caso: varchar(255)
    cpf: varchar(13)
    email: varchar(50)
    data_nascimento: Date
    active: Bool
    created_at: timestamp NULL DEFAULT NULL
    updated_at: timestamp NULL DEFAULT NULL
}

Table contatos {
  id: <<PK>> UUID 
  paciente_id: <<FK>> para pacientes
  numero: varchar(20)
  whatsapp: Bool
  active: Bool
  created_at: timestamp NULL DEFAULT NULL
  updated_at: timestamp NULL DEFAULT NULL
}


```

Haverá as opções de adiconar, editar e listar, ver detalhes e desativar paciente. 

</context>

<goal>
 Criar um painel administrativo.
</goal>

<instructions>
    1. O módulo app\Modules\PatientManagement está implementado. Seguindo as diretrizzes do DDD descritas em docs\spec\DDD\AI_diretrizes_DDD_monolito_modular.md, verifique se o módulo está nos conformes e integre ele ao resto do sistema. Este módulo usa customers como nome do paciente. Use Patient como linguagem ubíquoa.

    2. Verifique o frontend do módulo e faça as adaptações necessárias.

</instructions>


<rules>
  - No frontend siga as diretrizes das 10 Heurísticas de nielsen descritas nos arquivos da pasta docs\spec\heuristics
  - No backend siga as diretrizes do arquivo docs\spec\DDD\AI_diretrizes_DDD_monolito_modular.md
  - Seguir SOLID, Clean Code e PSR-12 (em PHP) ou padrões equivalentes.
  - Garantir segurança contra vulnerabilidades comuns (OWASP Top 10).
  - Estruturar em camadas (Controller, Service, Repository).
</rules>

<tone>
  Direto e profissional.
</tone>
