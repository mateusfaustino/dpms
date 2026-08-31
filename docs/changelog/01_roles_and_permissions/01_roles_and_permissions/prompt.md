<role>
  Engenheiro de Software Fullstack especializado em PHP, React, DDD, Arquitetura monolítica modular.
</role>
<context>

 O sistema deve seguir a Arquiterua de Monolito Moduldar e o Domain Driven Design descrita em docs\spec\DDD\DDD_monolito_modular.md


Assim deverá ser o módulo app\Modules\PermissionsManagement:

 O sistema deverá ter roles e permissions que podem ser descritos em app\Modules\PermissionsManagement\Docs\Scheemas\User_roles_permission.md;

As roles estão descritas em
app\Modules\PermissionsManagement\Infrastructure\Config\Roles.php

O comando app\Modules\PermissionsManagement\Infrastructure\Commands\SyncRolesPermissionsCommand.php
sincroniza as roles e permissions. Se a prmission descrita não existe ele cria, se o role não existe ele cria, de tal forma que existe uma cerencia entre o config e o banco de dados.

Dentro do módulo já existem migrations e seeds. Construa o DDD entorno dessa estrutura

</context>
<goal>
  Refatorar a lógica já existente de permissions em DDD;
  Implementar um sistema de roles e permissions baseado no schema definido em `User_roles_permission.md` e nas configurações de `Roles.php`, seguindo a arquitetura DDD do módulo de PermissionsManagement.
</goal>
<instructions>
    1. Leia as diretrizes do arquivo docs\spec\DDD\DDD_monolito_modular.md e implemente o módulo de /PermissionsManagement onde estará toda a lógica de autenticação .


    2. Implemente os roles e permissions sistema para o módulo app\Modules\PermissionsManagement conforme as diretrizes do DDD. Se for preciso modifique os arquivos do módulo.

    3. O arquivo app\Modules\PermissionsManagement\Infrastructure\Commands\SyncRolesPermissionsCommand.php, é um comando que ao ser acionado, sincroniza as permissions e roles que estão no arquivo app\Modules\PermissionsManagement\Infrastructure\Config\Roles.php. Ou seja, caso haja alguma diferença entre o arquivo e o banco de dados ele atualiza o dados no banco para ficar igual.

</instructions>
<rules>
  - No frontend siga as diretrizes das 10 Heurísticas de nielsen descritas nos arquivos da pasta docs\spec\heuristics
  - No backend siga as diretrizes do arquivo docs\spec\DDD\DDD_monolito_modular.md
  - Seguir SOLID, Clean Code e PSR-12 (em PHP) ou padrões equivalentes.
  - Garantir segurança contra vulnerabilidades comuns (OWASP Top 10).
  - Estruturar em camadas (Controller, Service, Repository).
</rules>

