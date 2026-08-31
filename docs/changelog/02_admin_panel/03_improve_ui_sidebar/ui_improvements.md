Lista de melhorias de UI para o sidebar admin em [app-sidebar.tsx](C:/dev/PHP/dpms/resources/js/components/app-sidebar.tsx:57):

1. Remover imports não usados: `BookOpen` e `FolderGit2` estão importados mas não aparecem no menu.

2. Adicionar tooltip também nos itens com submenu: hoje só itens sem submenu têm `tooltip` em [linha 95](C:/dev/PHP/dpms/resources/js/components/app-sidebar.tsx:95). No modo `collapsible="icon"`, os grupos com submenu podem ficar menos claros.

3. Melhorar o ícone fallback: `Circle` é genérico demais para itens desconhecidos. Um ícone como `PanelLeft`, `SquareMenu` ou `Folder` deixaria o menu mais informativo.

4. Indicar visualmente submenus ativos: o pai fica ativo via `isCurrentOrParentUrl`, mas os subitens poderiam ter um estado visual mais forte, como cor de fundo, barra lateral ou peso de fonte.


9. Melhorar acessibilidade do botão expansível: o trigger poderia expor estado expandido de forma mais explícita, dependendo do que o componente `CollapsibleTrigger` já fornece.

10. Considerar ícones nos submenus: se houver muitos subitens, pequenos ícones ou marcadores visuais podem ajudar na identificação rápida, desde que sem poluir.


12. Revisar espaçamento vertical: `className="px-2 py-0"` deixa o menu bem compacto. Para admin, um pouco mais de respiro pode melhorar leitura sem perder densidade.