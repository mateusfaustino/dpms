1. Tratar datas ausentes com fallback consistente  
   Usar sempre o mesmo fallback visual para campos vazios e evitar misturar vazio, null ou caracteres quebrados.

2. Remover `confirm()` nativo  
   A ação `Desativar` usa `confirm()`. Melhor usar um modal com nome do paciente, consequência clara e botões `Cancelar` / `Desativar paciente`.

3. Formatar CPF, telefone e datas  
   CPF deveria aparecer como `000.000.000-00`, telefone como `(00) 00000-0000` e datas em formato brasileiro, inclusive `created_at` e `updated_at`.

4. Melhorar hierarquia do cabeçalho  
   Mostrar nome, status e talvez CPF logo no topo ajuda o usuário a reconhecer rapidamente quem está visualizando.

5. Usar seções visuais consistentes  
   Trocar blocos manuais por componentes `Card`, como nas telas de criar/editar, mantém consistência interna.

6. Melhorar responsividade das ações  
   Hoje os botões ficam em linha no header. Em mobile, devem quebrar bem, talvez em coluna ou menu de ações.

7. Tornar status mais semântico  
   Badge de `Ativo/Inativo` pode usar cor consistente e texto acessível, sem depender só de cor.

8. Melhorar leitura de campos longos  
   `Primeiro Caso` pode ser texto longo. Melhor exibir em bloco próprio, com largura confortável, não em uma linha `flex justify-between`.

9. Melhorar estado vazio de contatos  
   Em vez de apenas “Nenhum contato cadastrado”, usar uma mensagem com contexto e possível CTA para editar/cadastrar contato, se houver fluxo.

10. Padronizar contatos existentes  
   Contatos poderiam seguir o mesmo layout da edição: telefone formatado, ícone, badge `WhatsApp`, badge `Ativo/Inativo`.

11. Adicionar feedback ao desativar  
   Ao clicar em `Desativar`, botão deve mostrar loading e desabilitar para evitar duplo clique.

12. Melhorar acessibilidade  
   Botões com ícones devem ter labels claros, modal deve ser acessível e os dados em `dl` devem manter boa associação entre rótulo e valor.

13. Adicionar ações contextuais  
   `Voltar`, `Editar` e `Desativar` podem ficar em uma área de ações mais previsível, com ação destrutiva separada visualmente.

