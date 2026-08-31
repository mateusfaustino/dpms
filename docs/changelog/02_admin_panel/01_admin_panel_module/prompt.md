<role>
  Engenheiro de Software Fullstack especializado em PHP, React, DDD, Arquitetura monolítica modular.
</role>

<context>
O Módulo AdminPanel administrará o painel onde o admin se loga. Funcionará assim:
As rotas de admin serão protegidas. Apenas os usuários que Têm o permission "access_admin_panel" podem ter acesso à painel, caso contrário ele deverá ser edirecionado para uma página custmozada de não autorizado.

</context>

<goal>
 Criar um painel administrativo.
</goal>

<instructions>
    1. Leia as diretrizes do arquivo docs\spec\DDD\DDD_monolito_modular.md e implemente o módulo AdminPanel.

</instructions>


<rules>
  - No frontend siga as diretrizes das 10 Heurísticas de nielsen descritas nos arquivos da pasta docs\spec\heuristics
  - No backend siga as diretrizes do arquivo docs\spec\DDD\DDD_monolito_modular.md
  - Seguir SOLID, Clean Code e PSR-12 (em PHP) ou padrões equivalentes.
  - Garantir segurança contra vulnerabilidades comuns (OWASP Top 10).
  - Estruturar em camadas (Controller, Service, Repository).
</rules>