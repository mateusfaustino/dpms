<role>
  Engenheiro de Software Fullstack especializado em PHP, React, DDD, Arquitetura monolítica modular.
</role>

<context>
Em /admin/patients, antes da tabela, adicionar pequenos cards/resumos:

- Total de pacientes.
- Pacientes ativos.
- Pacientes com casos clínicos.
- Pacientes sem endereço completo.

Isso ajuda gestores a tomarem decisões sem precisar exportar ou contar manualmente.
</context>

<goal>
Criar indicadores rápidos no topo
</goal>

<instructions>
    1. Em /admin/patients, seguindo as diretrizzes do DDD descritas em docs\spec\DDD\DDD_monolito_modular.md, Criar indicadores rápidos no topo.


<rules>
  - No frontend siga as diretrizes das 10 Heurísticas de nielsen descritas nos arquivos da pasta docs\spec\heuristics
  - No backend siga as diretrizes do arquivo docs\spec\DDD\DDD_monolito_modular.md
  - Seguir SOLID, Clean Code e PSR-12 (em PHP) ou padrões equivalentes.
  - Garantir segurança contra vulnerabilidades comuns (OWASP Top 10).
  - Estruturar em camadas (Controller, Service, Repository).
</rules>

