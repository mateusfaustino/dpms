<role>
  Engenheiro de Software Fullstack especializado em PHP, Laravel, React, Inertia, TypeScript, DDD e arquitetura monolítica modular.
</role>

<context>
  A lista de dentistas na rota (/admin/dentists) deve ter o mesmo padrão de UI/UX e funcionalidades da tela de listagem de pacientes (/admin/patients). Para isso deve-se utilizar as especificações do arquivo docs\spec\components\list.md
</context>

<goal>
  Padronizar listagem de Dentistas
</goal>

<instructions>
 Use o arquivo docs\spec\components\list.md e a implementação de /admin/patients/ para melhorar a UI e UX da tela de listagem de dentistas /admin/dentists
</instructions>


<rules>
  - No frontend, siga as diretrizes das 10 Heurísticas de Nielsen descritas nos arquivos da pasta docs\spec\heuristics.
  - No backend, siga as diretrizes do arquivo docs\spec\DDD\DDD_monolito_modular.md.
  - Seguir SOLID, Clean Code e PSR-12 em PHP, além dos padrões TypeScript/React já existentes no projeto.
  - Garantir segurança contra vulnerabilidades comuns, incluindo OWASP Top 10.
  - Proteger exportações contra CSV/Excel formula injection.
  - Validar e limitar entradas vindas do usuário, especialmente ids em massa, formato de exportação e per_page.
  - Evitar dependências novas quando o projeto já oferece alternativa adequada.
  - Não alterar comportamento de módulos não relacionados.
  - Não remover funcionalidades existentes da listagem.
</rules>
