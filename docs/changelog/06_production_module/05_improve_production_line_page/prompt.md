<role>
  Engenheiro de Software Fullstack especializado em PHP, React, DDD, Arquitetura monolítica modular.
</role>

<context>
Assim serão as melhorias na página /admin/production/line:

Com os cards já mais claros, as maiores oportunidades agora estão na estrutura e na operação do quadro.

## 1. Criar um resumo operacional

Acima do Kanban, exibir:

- Não iniciadas.
- Em produção.
- Atrasadas.
- Vencendo em sete dias.
- Paradas há mais de 48 horas.
- Concluídas nos últimos dois dias.

Os indicadores podem funcionar como filtros rápidos. Isso melhora a visibilidade do estado do sistema.

## 2. Melhorar o cabeçalho de cada quadro

Exemplo:

```text
Polimento                         12
3 atrasadas · 2 paradas · média 18h
```

Informações úteis:

- Quantidade atual.
- Quantidade atrasada.
- Quantidade parada.
- Tempo médio na etapa.
- Maior permanência.

As etapas com possível gargalo devem receber um aviso textual, não apenas uma cor.

## 3. Criar filtros rápidos

Filtros recomendados:

- Todos.
- Atrasados.
- Prazo próximo.
- Parados há mais de 48 horas.
- Não iniciados.
- Concluídos.

Filtros adicionais:

- Paciente.
- Dentista.
- Clínica.
- Tratamento.
- Etapa de produção.

Os filtros ativos devem permanecer visíveis e oferecer “Limpar filtros”.

## 4. Adicionar busca

Busca por:

- Nome do paciente.
- Número da etapa de alinhadores.
- Caso clínico.

O campo deve filtrar os cards imediatamente e informar a quantidade encontrada.

## 5. Permitir ocultar quadros vazios

Adicionar a opção:

```text
☑ Ocultar etapas vazias
```

O quadro “Não iniciado” e etapas com alertas podem permanecer visíveis mesmo vazios, dependendo da necessidade operacional.

## 6. Melhorar a navegação horizontal

Para muitos quadros:

- Cabeçalhos fixos durante a rolagem vertical.
- Rolagem horizontal com mouse e touchpad.
- Botões “quadro anterior” e “próximo”.
- Sombra nas bordas para indicar conteúdo fora da tela.
- Restaurar a posição horizontal após uma ação.

Isso reforça controle e liberdade do usuário.

## 7. Destacar gargalos

Uma etapa pode ser sinalizada como possível gargalo quando:

- Possui mais cards que a média dos quadros.
- Tem o maior tempo médio.
- Possui muitos itens parados.
- Apresenta crescimento da fila.

Exemplo:

```text
⚠ Possível gargalo
Maior tempo médio da linha: 2d 4h
```

A regra deve ser transparente e explicada em tooltip.

## 8. Melhorar os estados vazios

Exemplos:

- Não iniciado: “Todas as etapas já entraram em produção.”
- Etapa intermediária: “Nenhum item nesta fase.”
- Concluído: “Nenhuma conclusão registrada nas últimas 48 horas.”
- Filtros sem resultado: “Nenhum card corresponde aos filtros ativos.”

## 9. Criar modo compacto

Oferecer:

- Confortável: informações completas.
- Compacto: paciente, etapa, prazo, tempo na fase e ação principal.

A preferência pode ser salva no navegador. Isso melhora a eficiência para gestores com grande volume de produção.

## 10. Aperfeiçoar ações e feedback

Após iniciar, avançar ou concluir:

- Atualizar os contadores.
- Manter a posição horizontal e vertical.
- Realçar temporariamente o card na nova coluna.
- Mostrar toast específico.
- Desabilitar ações enquanto processa.
- Atualizar tempo e fase imediatamente.

## 11. Adicionar atualização automática controlada

A página pode verificar atualizações periodicamente, por exemplo, a cada 60 segundos.

Deve exibir:

```text
Atualizado há 20 segundos
[Atualizar agora]
```

Evite reposicionar cards enquanto o usuário está com um diálogo aberto. Quando houver mudanças externas, ofereça:

```text
3 atualizações disponíveis
[Recarregar quadro]
```

## 12. Melhorar acessibilidade

- Navegação completa por teclado.
- Foco visível.
- Títulos únicos por card.
- Regiões dos quadros identificadas por `aria-label`.
- Contadores anunciados por leitores de tela.
- Cores sempre acompanhadas de texto e ícone.
- Contraste adequado em modo claro e escuro.

## Prioridade sugerida

1. Resumo operacional.
2. Busca e filtros rápidos.
3. Cabeçalhos com métricas.
4. Ocultação de quadros vazios.
5. Destaque de gargalos.
6. Navegação horizontal aprimorada.
7. Modo compacto.
8. Atualização automática controlada.


</context>

<goal>
Melhorar aa página /admin/production/line.
</goal>

<instructions>
    1. Seguindo as diretrizzes do DDD descritas em docs\spec\DDD\AI_diretrizes_DDD_monolito_modular.md, aplique as melhorias na página /admin/production/line.
</instructions>


<rules>
  - No frontend siga as diretrizes das 10 Heurísticas de nielsen descritas nos arquivos da pasta docs\spec\heuristics
  - No backend siga as diretrizes do arquivo docs\spec\DDD\AI_diretrizes_DDD_monolito_modular.md
  - Seguir SOLID, Clean Code e PSR-12 (em PHP) ou padrões equivalentes.
  - Garantir segurança contra vulnerabilidades comuns (OWASP Top 10).
  - Estruturar em camadas (Controller, Service, Repository).
</rules>

