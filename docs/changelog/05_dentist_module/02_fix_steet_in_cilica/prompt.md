<role>
  Engenheiro de Software Fullstack especializado em PHP, React, DDD, Arquitetura monolítica modular.
</role>

<issue>
no módulo DentistManagement esqueci de adicionar a rua na tabela da clínica

Assims erá a tabela de clínica conforme este escheema em UML:
```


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



</issue>

<goal>
 Adicionar rua na tabela da clínica
</goal>

<instructions>
    1. Crie a migration para adicionar a rua da clínica.
    2. Adapte o frontend do módulo, incluindo o CRUD dos dentistas.

</instructions>


<rules>
  - No frontend siga as diretrizes das 10 Heurísticas de nielsen descritas nos arquivos da pasta docs\spec\heuristics
  - No backend siga as diretrizes do arquivo docs\spec\DDD\DDD_monolito_modular.md
  - Seguir SOLID, Clean Code e PSR-12 (em PHP) ou padrões equivalentes.
  - Garantir segurança contra vulnerabilidades comuns (OWASP Top 10).
  - Estruturar em camadas (Controller, Service, Repository).
</rules>
