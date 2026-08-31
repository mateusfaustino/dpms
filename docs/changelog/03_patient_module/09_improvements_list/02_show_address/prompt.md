<role>
  Engenheiro de Software Fullstack especializado em PHP, React, DDD, Arquitetura monolítica modular.
</role>

<context>
Em /admin/patients deverá Exibir endereço de forma resumida na listagem:
Como o CRUD agora possui endereço, a listagem deveria mostrar pelo menos:

- Cidade/bairro em uma coluna.
- Endereço completo em tooltip.

Exemplo visual: abaixo do nome do paciente, mostrar `Bairro • Cidade`. Isso aumenta reconhecimento em vez de memorização.
</context>

<goal>
Melhorar listagem de pacientes ao exibir endereço de forma resumida na listagem
</goal>

<instructions>
    1. Seguindo as diretrizzes do DDD descritas em docs\spec\DDD\DDD_monolito_modular.md, faça Exibir endereço de forma resumida na listagem em /admin/patients.


<rules>
  - No frontend siga as diretrizes das 10 Heurísticas de nielsen descritas nos arquivos da pasta docs\spec\heuristics
  - No backend siga as diretrizes do arquivo docs\spec\DDD\DDD_monolito_modular.md
  - Seguir SOLID, Clean Code e PSR-12 (em PHP) ou padrões equivalentes.
  - Garantir segurança contra vulnerabilidades comuns (OWASP Top 10).
  - Estruturar em camadas (Controller, Service, Repository).
</rules>

