<role>
  Engenheiro de Software Fullstack especializado em PHP, React, DDD, Arquitetura monolítica modular.
</role>

<goal>
 Adiconar endereço no crud de paciente (PatientManagement)
</goal>

<context>
No módulo de pacientes (PatientManagement) deve ter no CRUD o enndereço do paciente, deve-se adicionar à tabela de pacientes os seguintes campos:
```
  numero_endereco: varchar(10)
  rua_endereco: varchar(50)
  bairro_endereco: varchar(50)
  cidade_endereco: varchar(50)
```
</context>

<instructions>
    Implemente o crud de endereços no módulo de pacientes (PatientManagement)
</instructions>

<rules>
  - No frontend siga as diretrizes das 10 Heurísticas de nielsen descritas nos arquivos da pasta docs\spec\heuristics e utilizar boas práticas de componentização.
  - No backend siga as diretrizes do arquivo docs\spec\DDD\DDD_monolito_modular.md
  - Seguir SOLID, Clean Code e PSR-12 (em PHP) ou padrões equivalentes.
  - Garantir segurança contra vulnerabilidades comuns (OWASP Top 10).
  - Estruturar em camadas (Controller, Service, Repository).
</rules>
