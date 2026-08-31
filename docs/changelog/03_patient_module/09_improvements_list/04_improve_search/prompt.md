<role>
  Engenheiro de Software Fullstack especializado em PHP, React, DDD, Arquitetura monolítica modular.
</role>

<context>
deve ser criado um search principal da tela onde se pode pesquisar por nome, cpf, email, bairro ou cidade
Em /admin/patients Melhorar a busca com feedback mais claro:

A busca já valida mínimo de 2 caracteres, o que é bom. Melhorias:

- Mostrar texto do tipo: “Buscando por nome, CPF, e-mail, rua, bairro ou cidade”.
- Permitir limpar o campo com um botão “X” dentro do input.
- Considerar debounce ou busca automática após digitação, se isso não pesar no backend.
- Manter o termo pesquisado destacado no resumo.
</context>

<goal>
Melhorar a busca com feedback mais claro
</goal>

<instructions>
    1. Seguindo as diretrizzes do DDD descritas em docs\spec\DDD\DDD_monolito_modular.md, aplique melhorias da busca com feedback mais claro.


<rules>
  - No frontend siga as diretrizes das 10 Heurísticas de nielsen descritas nos arquivos da pasta docs\spec\heuristics
  - No backend siga as diretrizes do arquivo docs\spec\DDD\DDD_monolito_modular.md
  - Seguir SOLID, Clean Code e PSR-12 (em PHP) ou padrões equivalentes.
  - Garantir segurança contra vulnerabilidades comuns (OWASP Top 10).
  - Estruturar em camadas (Controller, Service, Repository).
</rules>

