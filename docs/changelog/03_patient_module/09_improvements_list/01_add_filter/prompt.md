<role>
  Engenheiro de Software Fullstack especializado em PHP, React, DDD, Arquitetura monolítica modular.
</role>

<context>
Em /admin/patients deverá ter um filtro:

O filtro deverá filtrar os seguintes campos:
- Status: todos, ativos, inativos. (Por padrão só mostrar os ativos)
- Possui caso clínico: todos, sim, não.
- Nome (campo de texto)
- Email (campo de texto)

A estética do botão, bem como o modal de filtro deve seguir o mesmo padrão do filtro de /admin/production/line

Quando algum filtro está ativo haverá o número de filtros ativos no botão bem como um botão de limpar filtro nos mesmos moldes de /admin/production/line.

Ajuda muito na heurística de “controle e liberdade do usuário”, porque o gestor não precisa depender só de texto livre.

</context>

<goal>
Melhorar listagem de pacientes adicionando filtro
</goal>

<instructions>
    1. Seguindo as diretrizzes do DDD descritas em docs\spec\DDD\DDD_monolito_modular.md, crie um filtro em /admin/patients
</instructions>


<rules>
  - No frontend siga as diretrizes das 10 Heurísticas de nielsen descritas nos arquivos da pasta docs\spec\heuristics
  - No backend siga as diretrizes do arquivo docs\spec\DDD\DDD_monolito_modular.md
  - Seguir SOLID, Clean Code e PSR-12 (em PHP) ou padrões equivalentes.
  - Garantir segurança contra vulnerabilidades comuns (OWASP Top 10).
  - Estruturar em camadas (Controller, Service, Repository).
</rules>

