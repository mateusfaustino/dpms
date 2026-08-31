<role>
  Engenheiro de Software Fullstack especializado em PHP, React, DDD, Arquitetura monolítica modular.
</role>

<context>
Assim funcionará o módulo DentistManagement:

haverá uma opção no menu chamada Dentistas, com os submenus "Listar Dentistas" e "Adicionar Dentistas" conforme app\Modules\AdminPanel\Presentation\Http\Infrastructure\Config\Menu.php

Haverá uma tabela de dentistas conforme este escheema em UML:
```
Table dentista {
    id: <<PK>> UUID 
    nome: varchar(100) NOT NULL
    cro: varchar(15)
    email: varchar(50)
    clinica_id: <<FK>> para clinica
    active: Bool
    created_at: timestamp NULL DEFAULT NULL
    updated_at: timestamp NULL DEFAULT NULL
}

Table contatos_dentista {
  id: <<PK>> UUID 
  dentista_id: <<FK>> para dentista
  numero: varchar(20)
  whatsapp: Bool
  active: Bool
  created_at: timestamp NULL DEFAULT NULL
  updated_at: timestamp NULL DEFAULT NULL
}

Table clinica {
  id: <<PK>> UUID 
  nome: varchar(100) NOT NULL
  numero_endereco: varchar(10)
  rua_endereco: varchar(50)
  bairro_endereco: varchar(50)
  cidade_endereco: varchar(50)
  active: Bool
  created_at: timestamp NULL DEFAULT NULL
  updated_at: timestamp NULL DEFAULT NULL
}

```

Haverá as opções de adiconar, editar e listar, ver detalhes e desativar dentista.

Ao editar ou adiconar dentista pode-se ecolher uma clínica existente, ou adiconar uma nova clínica, bem como administrar contatos tal como no módulo app\Modules\PatientManagement

</context>

<goal>
 Criar o Módulo de dentistas.
</goal>

<instructions>
    1. Seguindo as diretrizzes do DDD descritas em docs\spec\DDD\DDD_monolito_modular.md, Implemente o módulo app\Modules\DentistManagement 

    2. Implemente o frontend do módulo.

</instructions>


<rules>
  - No frontend siga as diretrizes das 10 Heurísticas de nielsen descritas nos arquivos da pasta docs\spec\heuristics
  - No backend siga as diretrizes do arquivo docs\spec\DDD\DDD_monolito_modular.md
  - Seguir SOLID, Clean Code e PSR-12 (em PHP) ou padrões equivalentes.
  - Garantir segurança contra vulnerabilidades comuns (OWASP Top 10).
  - Estruturar em camadas (Controller, Service, Repository).
</rules>
