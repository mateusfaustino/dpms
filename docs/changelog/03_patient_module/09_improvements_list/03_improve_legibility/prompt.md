<role>
  Engenheiro de Software Fullstack especializado em PHP, React, DDD, Arquitetura monolítica modular.
</role>

<context>
Em /admin/patients,a tabela está funcional, mas pode ficar mais escaneável:

- Tornar a linha do paciente clicável diretamente para detalhes. Não precisa do botão para isso
- Em telas largas, Manter ações alinhadas e fixas à direita em telas largas.
- Em telas largas Reduzir dependência do menu “mais ações” para ações principais como “Editar” e "Desativar".
- Deixar o hover mais evidente.
</context>

<goal>
Melhorar densidade e leitura da tabela
</goal>

<instructions>
    1. Seguindo as diretrizzes do DDD descritas em docs\spec\DDD\DDD_monolito_modular.md, aplique melhorias de densidade e leitura da tabela.


<rules>
  - No frontend siga as diretrizes das 10 Heurísticas de nielsen descritas nos arquivos da pasta docs\spec\heuristics
  - No backend siga as diretrizes do arquivo docs\spec\DDD\DDD_monolito_modular.md
  - Seguir SOLID, Clean Code e PSR-12 (em PHP) ou padrões equivalentes.
  - Garantir segurança contra vulnerabilidades comuns (OWASP Top 10).
  - Estruturar em camadas (Controller, Service, Repository).
</rules>

