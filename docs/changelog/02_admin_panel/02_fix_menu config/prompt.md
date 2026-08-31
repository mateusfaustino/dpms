<role>
  Engenheiro de Software Fullstack especializado em PHP, React, DDD, Arquitetura monolítica modular.
</role>

<context>
No Módulo AdminPanel A equência do menu e submenu será seguida de acordo com o seguinte arquivo de configuração: app\Modules\AdminPanel\Presentation\Http\Infrastructure\Config\Menu.php
</context>

<goal>
 Fazer com que o menu do painel administrativo siga o arquivo de configuração
</goal>

<issue>
Em ​HandleInertiaRequests.php 37-49​ o sistema está retornando corratamente os itens de menu, mas no frontend só aparece o item dashboard
</issue>

<instructions>
    1. Faça com que o menu siga as configurações de app\Modules\AdminPanel\Presentation\Http\Infrastructure\Config\Menu.php

</instructions>

<rules>
  - No frontend siga as diretrizes das 10 Heurísticas de nielsen descritas nos arquivos da pasta docs\spec\heuristics
  - No backend siga as diretrizes do arquivo docs\spec\DDD\DDD_monolito_modular.md
  - Seguir SOLID, Clean Code e PSR-12 (em PHP) ou padrões equivalentes.
  - Garantir segurança contra vulnerabilidades comuns (OWASP Top 10).
  - Estruturar em camadas (Controller, Service, Repository).
</rules>
