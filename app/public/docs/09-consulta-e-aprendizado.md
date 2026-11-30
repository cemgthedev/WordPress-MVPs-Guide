# 9. Guia de consulta e aprendizado

Use as matrizes para selecionar uma abordagem inicial. Elas não substituem requisitos de negócio, carga, privacidade, equipe e compatibilidade.

## Matriz de decisão

| Pergunta | Escolha inicial | Quando escolher outra opção |
|---|---|---|
| Preciso mudar apresentação/templates? | Tema | Plugin se a mudança cria regra ou dados de domínio |
| Preciso de lógica que sobreviva à troca de tema? | Plugin | Core nativo se já cobre o requisito |
| Só preciso adaptar tema de terceiro? | Child theme | Tema próprio quando overrides dominam ou base precisa evoluir independentemente |
| Preciso repetir uma composição editorial? | Pattern | Bloco próprio se comportamento/configuração dinâmica for necessário |
| Preciso de campo de domínio ou editorias? | Block/CPT/meta conforme semântica | Tabela própria se consultas transacionais/volume exigirem |
| Preciso armazenar um fluxo transacional? | Avaliar tabela própria/domínio | CPT quando entidade é conteúdo editável, não ledger de alto volume |
| Preciso conectar outro sistema? | REST/webhook/API oficial | Integração nativa PHP se só servidor-servidor e sem outro cliente |
| Preciso de frontend independente? | Manter tema WP até existir requisito | Headless para app/múltiplos frontends/UX que justifique operação duplicada |
| Preciso vender online? | WooCommerce avaliado | Serviço externo quando compliance/escala/domínio indicarem |
| Plugin de terceiro serve? | Avaliar manutenção, segurança, dados e licença | Solução própria se requisito é diferenciador e custo total é aceitável |
| Preciso de tarefa confiável? | Cron real + fila/worker monitorado | WP-Cron para manutenção eventual e simples |

## Onde colocar cada funcionalidade

| Item | Lugar recomendado |
|---|---|
| Header/footer e tokens de design | Tema ou Site Editor |
| CPT, regras de negócio, gerenciamento de clientes | Plugin |
| Login | Core + configuração/fluxo via plugin; frontend próprio somente por requisito |
| Formulário | Bloco/interface + plugin de processamento e privacidade |
| Pagamento | WooCommerce/gateway ou serviço especializado |
| Cores e tipografia editáveis | `theme.json` e Global Styles |
| Seção visual repetida | Pattern |
| Bloco interativo com campos | Plugin de blocos ou parte do tema se for estritamente apresentacional |
| Dashboard | Plugin para dados/regras; wp-admin ou interface externa conforme usuário |
| Serviço externo | Plugin/integração, credenciais em config segura |
| API para Next/mobile | REST com autorização e contrato versionado |

## Glossário

| Termo | Significado e uso |
|---|---|
| Action | Hook que executa efeito em ponto do ciclo |
| Admin | Área administrativa do WordPress, normalmente `/wp-admin/` |
| Application Password | Credencial revogável de usuário para autenticação via API; usar HTTPS/privilégio mínimo |
| Block | Unidade editorial/editável, com atributos e possível lógica própria |
| Block Editor | Editor de conteúdo composto por blocos |
| Block theme | Tema com templates/parts em blocos e experiência Site Editor |
| Capability | Permissão granular verificada no servidor |
| Child theme | Tema que herda outro para customizações focadas |
| Core | Código mantido pelo projeto WordPress |
| CPT | Custom Post Type: tipo de conteúdo baseado em API de posts |
| CSS | Linguagem de apresentação do navegador |
| Custom taxonomy | Vocabulário/classificação adicional para conteúdo |
| Database API | APIs do WP e `wpdb` para persistência/consulta |
| Drop-in | Arquivo especial para extensão de infraestrutura (cache, DB etc.) |
| Escaping | Codificação de saída conforme contexto para reduzir injeção |
| FSE | Full Site Editing: edição ampla do site para block themes |
| Gutenberg | Projeto/editor de blocos e ecossistema associado |
| Hook | Ponto de extensão do WordPress: action ou filter |
| HTTP API | Cliente WordPress para chamadas HTTP |
| Headless | WordPress como backend de conteúdo, frontend separado |
| i18n | Preparação de strings para tradução |
| Meta | Dado adicional associado a post/usuário/termo/comentário |
| Multisite | Uma instalação que gerencia uma rede de sites |
| MU plugin | Plugin obrigatório carregado automaticamente |
| Nonce | Token para mitigar CSRF em ação/contexto; não é autorização |
| Option | Configuração persistida em tabela de opções |
| Pattern | Composição reutilizável de blocos |
| Plugin | Extensão para funcionalidades, dados e integrações |
| REST | Estilo de API HTTP; no WordPress expõe recursos JSON |
| Role | Agrupamento de capabilities atribuído a usuários |
| Sanitização | Normalização de entrada para formato esperado |
| Settings API | API de formulário/registro de opções administrativas |
| Site Editor | Interface para editar partes/templates de block theme |
| Template | Estrutura de página escolhida segundo rota/contexto |
| Template part | Fragmento reutilizável de template, como header/footer |
| Theme | Camada de apresentação e templates |
| Transient | Cache temporário exposto por API do WordPress |
| Validation | Verificação de que entrada pertence ao conjunto esperado |
| Webhook | Notificação HTTP de evento para sistema externo |
| WP-Cron | Agendamento acionado por tráfego ou cron do servidor |
| WP-CLI | Interface de linha de comando para administração/automação |
| WooCommerce | Extensão de e-commerce mantida fora do Core WordPress |

## Mapa geral do ecossistema

```mermaid
flowchart TB
  subgraph Host[Hospedagem]
    Web[Servidor web]
    PHP[PHP + WordPress Core]
    DB[(MySQL/MariaDB)]
    Content[wp-content]
    Admin[wp-admin]
  end
  Web --> PHP
  PHP <--> DB
  PHP --> Admin
  Content --> Theme[Theme: templates e apresentação]
  Content --> Plugins[Plugins e MU plugins: capacidades]
  PHP --> Gutenberg[Block Editor / Site Editor]
  Gutenberg --> Blocks[Blocos, patterns, templates]
  Plugins --> Rest[REST API]
  PHP --> Woo[WooCommerce: extensão de comércio]
  Theme --> Browser[Frontend HTML/CSS/JS]
  Rest <--> External[React / Next.js / mobile / CRM]
  Browser --> Visitor[Visitantes e membros]
```

## Trilha de domínio técnico

| Nível | Estudar e praticar | Resultado verificável |
|---|---|---|
| 1 — Fundamentos | PHP básico, ciclo WordPress, Core/wp-content, hooks | explicar requisição e instalar cópia local |
| 2 — Temas | template hierarchy, loop, CSS, templates/parts, child themes | tema institucional responsivo com archive/single/404 |
| 3 — Gutenberg/FSE | blocos, `theme.json`, patterns, Site Editor | block theme com presets e padrões editoriais |
| 4 — Plugins | actions/filters, CPT, settings, segurança | plugin que registra conteúdo e tela com capability |
| 5 — PHP/arquitetura | namespaces, Composer, testes, persistência | plugin modular com migração e testes |
| 6 — Dashboards | queries, listagem, REST, React, roles | painel paginado com estados de erro e autorização |
| 7 — APIs/Headless | REST, auth, webhooks, Next render/cache | frontend Next com preview seguro e revalidação |
| 8 — Produto/comercial | release, licenças, suporte, observabilidade | extensão versionada com documentação e upgrade testado |

Para cada nível, implemente primeiro uma versão mínima, teste em staging e registre decisões/limitações. Avance para a arquitetura mais complexa somente quando o requisito real exigir.

## Checklist de revisão antes de publicar

- [ ] Requisito e fonte de verdade de cada dado estão definidos.
- [ ] Código próprio está fora do Core e extensões de terceiros.
- [ ] Tema/plugin têm versões mínimas e dependências declaradas.
- [ ] Entradas validadas/sanitizadas e saídas escapadas por contexto.
- [ ] Capability, ownership, nonce e autorização REST conferidos onde aplicável.
- [ ] Paginação, limite e comportamento de falha definidos.
- [ ] Tradução, acessibilidade, mobile e navegador testados.
- [ ] Migrações, backup, rollback e desinstalação documentados.
- [ ] Licenças de código, fontes, imagens e dependências verificadas.
- [ ] Não há credenciais ou dados pessoais em repositório/logs/build.

## Fontes oficiais para continuar

- [Developer Resources](https://developer.wordpress.org/)
- [Theme Handbook](https://developer.wordpress.org/themes/)
- [Plugin Handbook](https://developer.wordpress.org/plugins/)
- [Block Editor Handbook](https://developer.wordpress.org/block-editor/)
- [REST API Handbook](https://developer.wordpress.org/rest-api/)
- [WordPress APIs](https://developer.wordpress.org/apis/)
- [WordPress.org Documentation](https://wordpress.org/documentation/)
- [WordPress Core development blog](https://make.wordpress.org/core/)
- [WP-CLI](https://make.wordpress.org/cli/handbook/)
- [WooCommerce Developer Documentation](https://developer.woocommerce.com/docs/)
