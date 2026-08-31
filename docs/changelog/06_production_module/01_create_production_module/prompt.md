<role>
  Engenheiro de Software Fullstack especializado em PHP, React, DDD, Arquitetura monolítica modular.
</role>

<context>
Assim funcionará o módulo ProductionManagement:

haverá uma opção no menu chamada Produção, com o submenu "Etapas de Produção" que será adicionado em app\Modules\AdminPanel\Presentation\Http\Infrastructure\Config\Menu.php

Haverá uma tabela de casos conforme este escheema em UML:
```

Table etapa_producao {
    id: <<PK>> UUID
    nome: varchar(50)
    indice_etapa: int
    active: Bool
    created_at: timestamp NULL DEFAULT NULL
    updated_at: timestamp NULL DEFAULT NULL
} 


```

O campo indice_etapa representa a ordem de etapa da produção. Exemplo: a etapa A tem índice 1 e a etapa B tem índice 2, isso quer dizer que a etapa A vem antes que a Etapa B.

As etapas aparecerão em forma de cards, haverá uma forma de ordenar de forma fácil.

haverá um botão para criar nova etapa de produção

também será possível desativar e editar etapa de produção.

Quando uma etapa de produção está ativa, o usuário poderá desativar e quando está desativada ele poderá deletar. Só poderá ser deletado se estiver inativo e não haver nenhum dado de tabelas com a FK da tabela etapa_producao.

</context>

<goal>
 Criar um painel administrativo.
</goal>

<instructions>
    1. Seguindo as diretrizzes do DDD descritas em docs\spec\DDD\AI_diretrizes_DDD_monolito_modular.md, crie o módulo ProductionManagement.
    2. Crie as opções de Menu no app\Modules\AdminPanel\Presentation\Http\Infrastructure\Config\Menu.php
    3. Crie as novas permissions do módulo em app\Modules\PermissionsManagement\Infrastructure\Config\Roles.php nas roles ADMIN, dev e production

</instructions>


<rules>
  - No frontend siga as diretrizes das 10 Heurísticas de nielsen descritas nos arquivos da pasta docs\spec\heuristics
  - No backend siga as diretrizes do arquivo docs\spec\DDD\AI_diretrizes_DDD_monolito_modular.md
  - Seguir SOLID, Clean Code e PSR-12 (em PHP) ou padrões equivalentes.
  - Garantir segurança contra vulnerabilidades comuns (OWASP Top 10).
  - Estruturar em camadas (Controller, Service, Repository).
</rules>

