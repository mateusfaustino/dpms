# Especificação genérica de páginas Kanban

## 1. Objetivo

Este documento define o padrão reutilizável para qualquer página futura que apresente informações em formato Kanban.

Ele descreve:

- estrutura visual;
- contratos de dados;
- filtros;
- navegação;
- comportamento das colunas;
- comportamento dos cards;
- detalhes e ações;
- responsividade;
- acessibilidade;
- estados vazios;
- critérios de aceite.

Esta não é a especificação de uma rota ou domínio específico. Termos como “item”, “coluna”, “status” e “ação” devem ser adaptados ao contexto de cada módulo.

Uma implementação pode acrescentar regras de negócio próprias, desde que preserve os padrões de interação e apresentação definidos aqui.

---

## 2. Princípios de design

Toda página Kanban deve seguir estes princípios:

- interface minimalista;
- prioridade para leitura e comparação rápidas;
- cartões compactos;
- ausência de controles duplicados;
- filtros ocultos até serem solicitados;
- ações secundárias disponíveis sob demanda;
- cores utilizadas como informação, não decoração;
- cabeçalhos visualmente separados do corpo das colunas;
- scroll horizontal como navegação principal entre colunas;
- scroll vertical independente em cada coluna;
- página limitada à altura disponível da viewport;
- densidade visual consistente;
- mesma linguagem visual entre diferentes módulos.

Evitar:

- painéis de resumo redundantes;
- filtros repetidos em mais de um local;
- ações em excesso diretamente nos cards;
- cabeçalhos coloridos por status;
- sombras fortes;
- múltiplos níveis de bordas e caixas;
- alternadores de densidade;
- botões para mover o Kanban horizontalmente.

---

## 3. Terminologia

### Kanban

Área horizontal que contém todas as colunas.

### Coluna

Agrupamento de itens segundo uma regra do domínio, como status, prazo, responsável, prioridade ou período.

### Cabeçalho da coluna

Card independente que identifica a coluna, apresenta a quantidade de itens e, opcionalmente, um resumo curto.

### Corpo da coluna

Área com scroll vertical que contém os cards.

### Card

Representação compacta de um item. O card inteiro deve ser clicável.

### Modal de detalhes

Camada aberta ao clicar em um card. Contém informações completas, histórico e ações.

### Filtros locais

Filtros aplicados no cliente sobre os dados já carregados.

### Navegação estrutural

Controles que alteram o conjunto de dados carregado, como período, página, grupo ou visualização. Diferentemente dos filtros locais, normalmente são persistidos na URL.

---

## 4. Arquitetura recomendada

A página deve ser dividida em:

1. cabeçalho da página;
2. ações globais;
3. navegação estrutural opcional;
4. área Kanban;
5. modal de filtros;
6. modal de detalhes;
7. modal de confirmação de ação, quando necessário.

Estrutura conceitual:

```tsx
<Page>
    <PageHeader />
    <StructuralNavigation />

    <KanbanViewport>
        <KanbanColumn>
            <ColumnHeader />
            <ColumnBody>
                <KanbanCard />
            </ColumnBody>
        </KanbanColumn>
    </KanbanViewport>

    <FilterDialog />
    <DetailsDialog />
    <ActionDialog />
</Page>
```

---

## 5. Contrato genérico de dados

O contrato pode ser estendido, mas deve manter uma separação clara entre coluna, item, status e permissões.

```ts
type KanbanItem = {
    id: string;
    title: string;
    subtitle?: string | null;
    sequence?: number | string | null;
    status: string;
    metadata?: Record<string, unknown>;
};

type KanbanColumn = {
    key: string;
    title: string;
    items: KanbanItem[];
    summary?: string | null;
    alert?: string | null;
    active?: boolean;
};

type KanbanCapabilities = {
    canViewDetails: boolean;
    canManageItems: boolean;
};

type KanbanPageProps = {
    columns: KanbanColumn[];
    capabilities: KanbanCapabilities;
    filters?: Record<string, string | number | boolean | null>;
};
```

Recomendações:

- `id` deve ser estável;
- `column.key` deve ser único;
- dados formatados para exibição podem vir do backend;
- regras temporais sensíveis devem utilizar o timezone de negócio;
- permissões devem vir explicitamente do backend;
- o frontend não deve inferir permissões a partir do conteúdo.

---

## 6. Layout da página

A página deve ocupar a altura disponível da viewport e impedir que o documento cresça verticalmente.

Classe de referência:

```text
flex h-[calc(100dvh-var(--app-header-height))]
min-h-0 w-full flex-none flex-col
gap-6 overflow-hidden
p-4 sm:p-6 lg:p-8
```

Se o sistema possuir cabeçalhos com alturas diferentes, use variáveis ou variantes:

```css
--app-header-height
```

Não espalhar valores de `calc()` específicos pelo componente.

O scroll vertical deve ficar nas colunas, não no documento.

---

## 7. Cabeçalho da página

O cabeçalho contém:

- título;
- descrição curta opcional;
- ações globais no lado superior direito.

Desktop:

```text
título e descrição à esquerda
ações à direita
```

Mobile:

```text
blocos empilhados
```

Estrutura de referência:

```text
flex flex-col gap-4
sm:flex-row sm:items-start sm:justify-between
```

Não exibir permanentemente:

- total de itens visíveis;
- cards de resumo;
- filtros expandidos;
- alternador confortável/compacto;
- botões de scroll horizontal.

---

## 8. Botão de filtro

O filtro deve ser aberto por um único botão no canto superior direito.

Características:

- variante `outline`;
- tamanho pequeno;
- ícone de ajustes ou filtros;
- texto curto, preferencialmente `Filtro`;
- badge de resultados quando houver filtro ativo.

Exemplo:

```text
[ícone] Filtro [12]
```

O número representa a quantidade de resultados após a aplicação dos filtros, não a quantidade de critérios ativos.

Classe de referência para o badge:

```text
min-w-5 justify-center px-1.5
```

Texto acessível:

```text
12 resultados com os filtros ativos
```

---

## 9. Modal de filtros

O botão abre um modal pequeno alinhado ao lado superior direito.

O modal deve:

- fechar ao clicar fora;
- fechar pelo botão `X`;
- possuir overlay sutil;
- não ocupar a tela inteira em desktop;
- permitir scroll interno quando necessário;
- manter foco acessível.

Classes de referência:

```text
overlay:
bg-black/10

content:
top-20 right-4 left-auto
w-[calc(100%-2rem)] max-w-sm
translate-x-0 translate-y-0
gap-5 sm:right-6
```

Título sugerido:

```text
Filtro
```

Ordem recomendada:

1. navegação estrutural, quando fizer sentido;
2. busca;
3. filtros rápidos;
4. filtros adicionais;
5. opção para ocultar colunas vazias;
6. ação de limpar filtros.

Não duplicar os controles do modal fora dele.

---

## 10. Busca

A busca deve:

- ocorrer no cliente quando os dados já estiverem carregados;
- ignorar caixa;
- ignorar acentos;
- remover espaços nas extremidades;
- pesquisar nos campos principais do item.

Normalização:

```ts
function normalize(value: string) {
    return value
        .normalize('NFD')
        .replace(/[\u0300-\u036f]/g, '')
        .toLowerCase()
        .trim();
}
```

O placeholder deve explicar quais campos são pesquisáveis.

Exemplo genérico:

```text
Buscar por título, código ou responsável
```

O campo deve possuir ícone de busca à esquerda e um label acessível.

---

## 11. Filtros rápidos

Filtros mutuamente exclusivos devem aparecer como uma barra compacta, nunca como vários cards grandes.

Estrutura:

```text
flex flex-wrap gap-1 rounded-lg bg-muted/50 p-1
```

Botão:

```text
flex shrink-0 items-center gap-2
rounded-md px-3 py-2 text-sm
```

Estado ativo:

```text
bg-background font-medium text-foreground
```

Estado inativo:

```text
text-muted-foreground
hover:bg-background/60 hover:text-foreground
```

Cada opção pode exibir:

- ícone;
- label;
- contador.

Cada opção deve utilizar:

```tsx
aria-pressed={active}
```

Sempre incluir uma opção equivalente a:

```text
Todos
```

Limitar o conjunto aos filtros realmente úteis para a tarefa principal.

---

## 12. Filtros adicionais

Filtros adicionais podem incluir:

- responsável;
- categoria;
- prioridade;
- intervalo;
- unidade;
- status secundário;
- tags.

Regras:

- devem permanecer dentro do modal;
- não devem competir visualmente com os filtros rápidos;
- devem usar labels claros;
- devem possuir opção neutra equivalente a “Todos”;
- filtros dependentes devem ser recalculados quando seu filtro pai mudar.

---

## 13. Ocultar colunas vazias

Quando aplicável, disponibilizar:

```text
Ocultar colunas vazias
```

Ao marcar, remover da renderização colunas cujo array filtrado esteja vazio.

Ao desmarcar, manter as colunas e mostrar seu estado vazio.

O texto pode ser adaptado ao domínio:

```text
Ocultar períodos vazios
Ocultar etapas vazias
Ocultar responsáveis sem itens
```

---

## 14. Limpar filtros

A ação deve aparecer somente quando houver algum filtro local ativo.

Locais recomendados:

- ao lado do botão de filtro;
- dentro do modal;
- no estado vazio global.

Texto:

```text
Limpar filtro
```

Ao executar:

- restaurar a busca;
- selecionar `Todos`;
- restaurar checkboxes;
- restaurar filtros adicionais.

Não alterar a navegação estrutural, salvo se essa for uma regra explícita da página.

---

## 15. Navegação estrutural

Alguns Kanbans podem trocar conjuntos de dados por:

- período;
- página;
- agrupamento;
- equipe;
- unidade;
- modo de visualização.

Esses controles devem:

- preferencialmente ficar dentro do modal de filtro;
- persistir seu estado na URL;
- usar valores validados;
- preservar scroll e estado quando possível;
- diferenciar navegação estrutural de filtros locais.

Se houver navegação anterior/próxima entre conjuntos de dados, ela pode ficar acima do Kanban.

Esses botões não devem ser confundidos com navegação horizontal entre colunas.

---

## 16. Área do Kanban

O Kanban deve ocupar todo o espaço vertical restante.

Classes de referência:

```text
flex min-h-0 flex-1 items-stretch gap-4
overflow-x-scroll overflow-y-hidden
pb-2 [scrollbar-gutter:stable]
```

Requisitos:

- scroll horizontal sempre reservado;
- navegação lateral por mouse, trackpad, toque ou scrollbar;
- não criar botões de coluna anterior/próxima;
- não ocultar a scrollbar horizontal;
- colunas não encolhem;
- o documento não possui scroll vertical causado pelo Kanban.

Opcionalmente:

```text
snap-x
```

Cada coluna pode utilizar:

```text
snap-start
```

---

## 17. Estrutura da coluna

Cada coluna é composta por:

1. cabeçalho independente;
2. corpo com scroll vertical.

Estrutura:

```tsx
<div className="flex h-full min-h-0 shrink-0 flex-col">
    <ColumnHeader />
    <ColumnBody />
</div>
```

Largura padrão recomendada:

```text
w-[24rem] sm:w-[26rem]
```

A largura pode variar conforme o produto, mas deve ser:

- uniforme entre colunas;
- suficiente para leitura sem linhas excessivamente quebradas;
- fixa durante o scroll horizontal.

---

## 18. Cabeçalho da coluna

O cabeçalho deve ficar fora do corpo rolável e parecer um pequeno card.

Classes de referência:

```text
mb-2 min-h-18 gap-2
rounded-xl
border border-border/60
bg-muted dark:bg-muted/70
px-4 py-3
shadow-sm
```

Regras:

- todos os cabeçalhos possuem a mesma altura mínima;
- `min-h-18` corresponde a `18 × --spacing`;
- não usar borda superior colorida;
- não alterar o fundo conforme status;
- usar fundo cinza neutro;
- manter mesma largura do corpo;
- conteúdo excedente não deve aumentar desnecessariamente a altura.

Conteúdo:

- título;
- badge com quantidade;
- resumo curto opcional;
- alerta curto opcional.

Badge:

```text
N itens neste quadro
```

O resumo deve ter no máximo uma ou duas linhas.

Estilo:

```text
text-xs text-muted-foreground
```

Se dados opcionais não existirem, a altura reservada deve permanecer visualmente uniforme.

---

## 19. Corpo da coluna

Classes de referência:

```text
min-h-0 w-full flex-1
overflow-x-hidden overflow-y-auto
border-0
bg-muted dark:bg-muted/70
py-3 shadow-none
```

Conteúdo:

```text
bg-transparent px-3 pb-3
```

Lista:

```text
grid gap-4
```

O corpo e o cabeçalho devem compartilhar o mesmo tom de fundo, mas continuar sendo blocos separados.

---

## 20. Ordenação dos cards

A ordenação deve ser determinística.

Ordem recomendada:

1. criticidade;
2. prioridade;
3. prazo;
4. tempo no estado atual;
5. título ou identificador como desempate.

Exemplo:

```ts
items.sort((first, second) => {
    return (
        compareCriticality(first, second) ||
        comparePriority(first, second) ||
        compareDeadline(first, second) ||
        compareAge(first, second) ||
        first.title.localeCompare(second.title)
    );
});
```

A regra exata deve ser documentada na especificação do módulo.

Não depender da ordem acidental recebida do backend.

---

## 21. Card compacto

Todos os cards devem ser compactos.

Não disponibilizar alternância confortável/compacto.

O card inteiro deve ser um botão.

Classes de referência:

```text
w-full rounded-lg
border-l-4
p-3 text-left
shadow-sm transition-shadow hover:shadow-md
focus-visible:ring-2 focus-visible:ring-ring
focus-visible:outline-none
```

O card deve possuir:

- identificação visual curta;
- título principal;
- subtítulo ou metadado relevante;
- badge de status;
- informação operacional secundária.

Não colocar várias ações diretamente no card.

---

## 22. Marcador circular

Quando o item possuir número, sequência, posição ou abreviação curta, exibi-lo em um círculo escuro ao lado do título.

Classes:

```text
flex size-7 shrink-0 items-center justify-center
rounded-full
bg-slate-800 text-white
text-xs font-semibold
dark:bg-slate-200 dark:text-slate-900
```

Exemplos:

```text
3
12
A
P1
```

Adicionar label acessível contextual:

```text
Etapa 3
Prioridade 1
Posição 12
```

Se não existir valor curto adequado, o marcador pode ser omitido.

---

## 23. Conteúdo do card

### Linha principal

- marcador circular opcional;
- título truncado;
- badge de status à direita.

Título:

```text
truncate font-semibold
```

### Linha secundária

Usar para um dado relevante, como:

- prazo;
- responsável;
- categoria;
- valor;
- localização;
- descrição curta.

Estilo:

```text
text-xs text-muted-foreground
```

### Rodapé compacto

Usar para estado operacional:

- tempo no estado;
- próxima ação;
- última atualização;
- responsável atual.

Não mostrar informações que já aparecem no título ou badge.

---

## 24. Status e cores

As cores devem ser configuráveis pelo domínio.

Mapeamento recomendado:

```ts
type StatusPresentation = {
    label: string;
    cardClassName: string;
    badgeClassName?: string;
};
```

Paleta sugerida:

### Neutro

```text
bg-background
```

### Crítico

```text
border-red-300 bg-red-50
dark:border-red-900 dark:bg-red-950/40
```

### Atenção

```text
border-amber-300 bg-amber-50
dark:border-amber-900 dark:bg-amber-950/40
```

### Em andamento

```text
border-blue-300 bg-blue-50
dark:border-blue-900 dark:bg-blue-950/40
```

### Concluído

```text
border-emerald-300 bg-emerald-50
dark:border-emerald-900 dark:bg-emerald-950/40
```

Regras:

- cores ficam nos cards;
- cabeçalhos permanecem neutros;
- não depender somente da cor;
- sempre exibir label textual;
- manter contraste adequado.

---

## 25. Clique no card

O card inteiro deve abrir o modal de detalhes.

Não limitar a abertura a um pequeno botão ou somente ao título.

O clique deve:

- abrir os detalhes do item correto;
- preservar a posição do Kanban;
- não executar ações destrutivas;
- funcionar por teclado;
- possuir foco visível.

Ações de gestão ficam no modal.

---

## 26. Modal de detalhes

O modal deve apresentar:

- título descritivo;
- descrição curta;
- campos principais;
- status;
- ações disponíveis;
- histórico ou timeline;
- ação de fechar.

Dimensões recomendadas:

```text
max-h-[85vh] overflow-y-auto sm:max-w-2xl
```

Estrutura:

```tsx
<Dialog>
    <DialogHeader />
    <SummaryGrid />
    <Actions />
    <History />
    <DialogFooter />
</Dialog>
```

### Resumo

```text
grid gap-4 rounded-lg border p-4 sm:grid-cols-2
```

Cada campo:

```text
label:
text-xs font-medium tracking-wide
text-muted-foreground uppercase

value:
mt-1 text-sm break-words
```

### Ações

Exibir somente ações:

- autorizadas;
- válidas no estado atual;
- relevantes para o item.

Uma ação principal pode usar variante padrão.

Ações secundárias usam `outline`, `ghost` ou `link`.

### Histórico

Cada evento deve apresentar:

- nome;
- início;
- término ou estado em andamento;
- autor, quando relevante;
- observação, quando relevante.

Se não houver histórico, mostrar estado vazio explícito.

---

## 27. Modal de ação

Ações que exigem dados adicionais ou confirmação devem abrir um segundo modal.

Fluxo:

1. usuário abre detalhes;
2. escolhe uma ação;
3. modal de detalhes fecha;
4. modal da ação abre;
5. usuário confirma ou cancela;
6. interface preserva o scroll;
7. sucesso ou erro é informado.

Requisitos:

- bloquear confirmação durante processamento;
- mostrar indicador de carregamento;
- manter erros próximos aos campos;
- não fechar modal durante processamento;
- usar mensagens claras;
- atualizar somente os dados necessários.

---

## 28. Estados vazios

### Coluna vazia

Cada coluna deve possuir mensagem contextual.

Estilo:

```text
rounded-lg border border-dashed
py-10 text-center
text-sm text-muted-foreground
```

Exemplos:

```text
Nenhum item nesta coluna.
Nenhum item corresponde a este período.
Todos os itens já avançaram desta etapa.
```

### Kanban sem resultados

Quando filtros removerem todos os resultados, exibir um card global:

```text
Nenhum item corresponde aos filtros ativos.
```

Descrição:

```text
Limpe ou ajuste os filtros para recuperar a visão completa.
```

Botão:

```text
Limpar filtro
```

### Kanban sem configuração

Quando não houver colunas configuradas, exibir um estado diferente do vazio causado por filtros.

Ele deve explicar:

- o que está ausente;
- qual ação de configuração é necessária;
- quem pode realizá-la, quando relevante.

---

## 29. Responsividade

### Mobile

- título e ações empilhados;
- modal usa quase toda a largura;
- colunas mantêm largura fixa;
- navegação horizontal por toque;
- controles estruturais podem ficar empilhados;
- corpo das colunas mantém scroll vertical.

### Tablet

- ações podem ficar na mesma linha;
- colunas continuam com largura fixa;
- modal permanece alinhado à direita quando houver espaço.

### Desktop

- cabeçalho distribuído horizontalmente;
- Kanban ocupa todo o restante da viewport;
- scrollbar horizontal permanece na base;
- várias colunas ficam parcialmente visíveis para indicar continuidade.

---

## 30. Acessibilidade

Requisitos:

- Kanban possui `aria-label`;
- cada coluna possui nome acessível;
- contagem usa singular e plural corretamente;
- card é um botão real;
- foco do card é visível;
- filtros rápidos usam `aria-pressed`;
- campos possuem `label` ou `aria-label`;
- modais possuem título;
- botão `X` possui texto para leitor de tela;
- badge de resultados possui descrição contextual;
- marcador circular possui label;
- estados não dependem somente de cor;
- controles desabilitados usam `disabled`;
- ordem do DOM acompanha a ordem visual.

---

## 31. Performance

Para Kanbans grandes:

- usar `useMemo` para filtragem e agrupamento;
- evitar recalcular metadados por renderização;
- usar chaves estáveis;
- evitar leitura individual repetitiva de dados;
- considerar virtualização quando houver centenas de cards por coluna;
- atualizar somente props necessárias após ações;
- preservar scroll horizontal e vertical em recarregamentos;
- evitar animações caras em muitos cards.

Não virtualizar antecipadamente se a quantidade de cards for pequena.

---

## 32. Componentes recomendados

Um design system baseado em React, Tailwind e Radix pode usar:

```text
Heading
Badge
Button
Card
CardContent
CardHeader
CardTitle
Checkbox
Dialog
DialogContent
DialogHeader
DialogTitle
DialogTrigger
Input
Select
SelectContent
SelectItem
SelectTrigger
SelectValue
```

Ícones comuns:

```text
Search
SlidersHorizontal
AlertTriangle
CalendarClock
Clock
Timer
ChevronLeft
ChevronRight
```

Os nomes podem variar conforme a biblioteca adotada.

---

## 33. Configuração por domínio

Cada implementação concreta deve documentar separadamente:

- rota;
- permissão de acesso;
- permissões de gestão;
- contrato específico do item;
- origem das colunas;
- regra de agrupamento;
- regra de ordenação;
- filtros disponíveis;
- status e cores;
- campos do card;
- campos do modal;
- ações;
- endpoints;
- mensagens;
- estados vazios;
- timezone;
- navegação estrutural.

Sugestão:

```ts
type KanbanConfiguration<TItem> = {
    getItemId(item: TItem): string;
    getItemTitle(item: TItem): string;
    getItemSequence(item: TItem): string | number | null;
    getItemStatus(item: TItem): string;
    getItemMetadata(item: TItem): string[];
    compareItems(first: TItem, second: TItem): number;
    statusPresentation: Record<string, StatusPresentation>;
};
```

---

## 34. Restrições

Não implementar por padrão:

- cards grandes de métricas acima do Kanban;
- filtros duplicados;
- filtros sempre abertos;
- múltiplos modos de densidade;
- cards em modo confortável;
- botões de scroll horizontal;
- cabeçalhos com bordas coloridas;
- cabeçalhos dentro do corpo rolável;
- alturas diferentes entre cabeçalhos;
- ações operacionais diretamente nos cards;
- scroll vertical no documento;
- sombras intensas;
- decoração sem significado.

Exceções precisam ser justificadas pela necessidade do domínio.

---

## 35. Checklist de aceite

### Página

- [ ] A página ocupa a altura disponível da viewport.
- [ ] O documento não possui scroll vertical causado pelo Kanban.
- [ ] Título e ações seguem a hierarquia definida.
- [ ] Não existem resumos ou filtros duplicados.

### Filtro

- [ ] Existe apenas um botão principal de filtro.
- [ ] O modal abre no lado superior direito.
- [ ] O modal fecha pelo `X`.
- [ ] O modal fecha ao clicar fora.
- [ ] O badge mostra quantidade de resultados.
- [ ] A busca ignora acentos e caixa.
- [ ] A ação de limpar aparece somente quando necessária.

### Kanban

- [ ] O scroll horizontal permanece disponível.
- [ ] Não existem botões para mover lateralmente as colunas.
- [ ] Cada coluna possui scroll vertical próprio.
- [ ] Colunas possuem largura uniforme.
- [ ] Cabeçalho e corpo são blocos separados.

### Cabeçalhos

- [ ] Todos usam `min-h-18` ou token equivalente.
- [ ] Todos possuem o mesmo fundo neutro.
- [ ] Não há bordas coloridas.
- [ ] Quantidade aparece em badge.
- [ ] Resumos não causam desalinhamento excessivo.

### Cards

- [ ] Todos são compactos.
- [ ] O card inteiro é clicável.
- [ ] Existe sombra sutil.
- [ ] O hover aumenta levemente a sombra.
- [ ] O título trunca corretamente.
- [ ] Status possui texto e cor.
- [ ] Ações não aparecem diretamente no card.

### Detalhes

- [ ] O modal apresenta os dados principais.
- [ ] Permissões são respeitadas.
- [ ] Ações são condicionais ao estado.
- [ ] Histórico possui estado vazio.
- [ ] O modal é rolável em telas pequenas.

### Acessibilidade

- [ ] Todos os controles funcionam por teclado.
- [ ] O foco é visível.
- [ ] Modais possuem título.
- [ ] Filtros rápidos usam `aria-pressed`.
- [ ] Contagens possuem labels contextuais.
- [ ] A cor não é a única indicação de estado.

---

## 36. Prompt genérico para uma IA

> Construa uma página Kanban seguindo integralmente `docs/spec/components/kanban.md`. Use os componentes e tokens do design system existente. A página deve ocupar a altura disponível da viewport, possuir scroll horizontal permanente, colunas com scroll vertical independente, cabeçalhos externos neutros e uniformes, cards sempre compactos e inteiramente clicáveis, filtros em modal lateral direito e modal de detalhes com ações condicionadas por permissão e estado. Antes de implementar, defina o contrato do domínio, regras de agrupamento, ordenação, filtros, status, ações e estados vazios. Não adicione controles ou variações visuais que contrariem a especificação.
