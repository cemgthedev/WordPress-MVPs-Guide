# 7. Arquiteturas, produtos e estudos de caso

Este capítulo combina separação de responsabilidades, famílias de aplicações e modelos para projetos completos. Os nomes de plugins de terceiros aqui são categorias de soluções; avalie manutenção, licença, segurança e compatibilidade antes de selecionar um produto específico.

## Matriz de responsabilidades

| Necessidade | Local preferido | Motivo / exceção |
|---|---|---|
| Header, footer, estilos, templates | Tema | Apresentação; block theme favorece edição visual |
| Regras de negócio, integração, permissões | Plugin | Sobrevive à mudança de tema; pode expor APIs |
| CSS pontual no tema existente | Child theme | Evita editar parent; limite overrides |
| Funcionalidade essencial em toda instalação controlada | MU plugin | Carregamento obrigatório, distribuição mais manual |
| Seção editorial repetida | Pattern | Composição de blocos, sem nova lógica |
| Unidade interativa/editável | Bloco customizado | Atributos, controles e renderização definidos |
| Entidade de conteúdo durável com editor | CPT/taxonomia no plugin | URLs, permissões e APIs do WP |
| Transação operacional de alto volume | Tabela própria ou serviço de domínio | Índices e modelo explícito; requer migração |
| Interface para outros clientes/sistemas | REST API | Contrato estável, autenticação e autorização explícitas |
| Frontend separado | React/Next.js | Só quando o valor compensa a operação duplicada |
| Commerce com catálogo/carrinho/checkout | WooCommerce | Reutilizar domínio de e-commerce em vez de recriá-lo |

## Que soluções cabem no WordPress?

### Sites editoriais e comerciais

Institucional, landing page, portfólio, blog, notícias, restaurante, evento, imóvel ou catálogo costumam combinar páginas/posts, CPTs, taxonomias, templates, patterns, mídia, formulário e SEO. Um block theme facilita que equipe editorial monte páginas; tema clássico pode ser mais adequado para layout PHP especializado. Sistemas imobiliários/eventos podem usar plugin dedicado ou CPT e campos se requisitos forem limitados.

### WooCommerce e marketplaces

WooCommerce é uma extensão de terceiros para e-commerce, não o Core do WordPress. Define modelos/API para produtos simples/variáveis, categorias, estoque, carrinho, pedidos, pagamentos, frete, cupons, clientes, relatórios, webhooks e extensibilidade. Pedidos e linhas têm ciclos de estado; descontos, impostos, reembolsos, moedas e status precisam seguir APIs do WooCommerce. Use seus CRUD objects e hooks em vez de depender diretamente da estrutura interna/tabelas. Templates e checkout podem ser customizados; mudanças precisam acompanhar versão e modo de checkout utilizado.

Marketplace multi-vendedor, comissões, onboarding, painéis de vendedor e reconciliação normalmente exigem extensão de terceiros ou plugin de negócio próprio. Um painel de vendedor deve autorizar cada operação pelo usuário e pela loja proprietária, nunca apenas ocultar botões. Processamento de pagamento deve seguir o gateway e não guardar dados de cartão sem obrigação e certificação aplicável. Integrações logísticas usam API/webhooks e reconciliam eventos; evento duplicado deve ser idempotente.

### Outros produtos digitais

| Produto | Base WordPress possível | O que tende a exigir extensão ou domínio próprio |
|---|---|---|
| Agendamento/reservas | Conteúdo, usuários, calendário básico | disponibilidade concorrente, pagamento, timezone, cancelamento e notificações |
| LMS/cursos | Posts, mídia, usuários e acesso | progresso, certificados, cobrança, trilhas e gestão pedagógica |
| Membros/assinatura | contas, roles, conteúdo restrito | ciclo de cobrança, entitlement, renovação, dunning e impostos |
| Diretório/empregos | CPT + taxonomia + busca | moderação, expiração, candidatura, billing e busca escalável |
| CRM/ERP/gestão | plugin, REST, importação | workflows, auditoria, integrações e modelo transacional |
| Comunidade/suporte | usuários, comentários, CPT | moderação, mensagens privadas, SLAs, notificações e escala |
| SaaS multi-tenant | Multisite ou domínio próprio | isolamento, billing, limites, provisionamento e compliance |

WordPress Multisite compartilha infraestrutura/Core/plugins; não é automaticamente isolamento forte por tenant. Dados confidenciais e cobrança podem exigir arquitetura de serviços distinta.

## Estruturas profissionais

### Tema

```text
acme-theme/
├── style.css, functions.php, theme.json
├── templates/ parts/ patterns/ styles/
├── inc/{setup.php,assets.php,editor.php}
├── assets/{css,js,images,fonts}/
└── languages/
```

### Plugin modular

```text
acme-platform/
├── acme-platform.php
├── includes/{Domain,Application,Infrastructure,Admin,Rest}/
├── blocks/
├── assets/
├── languages/
├── tests/
├── composer.json
└── package.json
```

### Projeto Headless

```text
project/
├── wordpress/                 # plugin, conteúdo, configuração deploy
├── frontend/                  # Next.js, rotas, UI, testes
├── infrastructure/            # IaC/CI/CD, nunca segredos versionados
└── docs/
```

Não é obrigatório manter Core inteiro em repositório de aplicação: Composer/Bedrock ou provisionamento são opções da equipe, cada qual com contrato operacional. Defina claramente qual diretório é versionado.

## Estudos de caso

### A — Tema institucional reutilizável

**Objetivo:** servir empresas diferentes com identidade configurável. **Arquitetura:** block theme, `theme.json`, style variations, templates de página e patterns; CPTs de serviço/testimonial em plugin se o conteúdo precisa persistir. **Estrutura:** `templates/`, `parts/`, `patterns/`, `styles/`, assets e documentação. **Dados:** páginas/posts/taxonomias; formulários por extensão com política de privacidade. **Validação:** trocar paleta, fonte, logo e conteúdo sem editar PHP; testar mobile, acessibilidade e upgrade.

### B — Plataforma de gerenciamento

**Objetivo:** clientes, usuários, permissões, registros e relatórios. **Arquitetura:** plugin de domínio; CPT para entidades editoriais, tabela própria para transações relacionais/alto volume; capability por ação e regra de ownership/tenant. **Interface:** painel React ou wp-admin com endpoints REST paginados. **Segurança:** cada recurso confere permissões no servidor; auditoria para alteração. **Validação:** testes de escopo entre clientes, concorrência, exportação e migrações.

### C — Marketplace

**Objetivo:** múltiplos vendedores, catálogo, pedido, comissão e pagamentos. **Arquitetura:** WooCommerce + extensão multi-vendedor avaliada, plugin próprio para integração específica; dados de pedidos via APIs WooCommerce. Produtos, variações, estoque, cupons, checkout, pagamentos, frete e pedidos seguem modelos e APIs do WooCommerce; não trate pedido como post genérico nem atualize meta interna diretamente. **Interface:** painel do vendedor escopa consulta e ação à loja autorizada; Checkout Blocks e checkout clássico têm superfícies diferentes, então verifique suporte do gateway e hooks no fluxo escolhido. **Integrações:** gateway, logística e webhook idempotente. **Riscos:** chargeback, cancelamento, split de pagamento, impostos, privacidade e operação do seller. **Validação:** sandbox de pagamento, reconciliação, testes de reembolso/cancelamento, estoque concorrente, eventos repetidos, acessibilidade e fluxo de saída.

### D — Site comercial completo

**Objetivo:** landing pages, blog, formulários e SEO. **Arquitetura:** tema de blocos ou clássico, padrões para seções, editor gerencia conteúdo; plugin de formulário/SEO escolhido com critério. **Dados:** páginas/posts/taxonomias; leads enviados a CRM por integração. **Validação:** preview, analytics consentido, Core Web Vitals e formulário com antiabuso.

### E — Plugin comercial

**Objetivo:** recurso reutilizável com administração e integração. **Arquitetura:** bootstrap leve, namespaces, serviços, Settings API, REST quando necessário, testes e uninstall transparente. **Distribuição:** pacote versionado, documentação, licença, compatibilidade e mecanismo legítimo de atualização/licença separado da função central. **Validação:** instalação/upgrade/desativação, erros de API, ausência de permissões e migração.

### F — Biblioteca de blocos

**Objetivo:** componentes para páginas editoriais. **Arquitetura:** plugin, blocos registrados por `block.json`, build via `@wordpress/scripts`, tokens compartilhados, documentação visual e versões. **Validação:** editor/frontend, conteúdo antigo, acessibilidade, locale e performance do bundle.

### G — WordPress + Next.js

**Objetivo:** backend de publicação e frontend separado. **Arquitetura:** WordPress com custom endpoints/REST, Next para SSR/SSG/ISR conforme página, webhook para revalidação, preview protegido e CDN. **Dados:** WP fonte de verdade, contratos JSON versionados. **Validação:** slug, 404, preview, cache, mídia, SEO e indisponibilidade de backend.

### H — Portal de membros

**Objetivo:** autenticação e conteúdo exclusivo. **Arquitetura:** plugin/membership estabelecido ou domínio próprio; users/capabilities e entitlement; conteúdo via CPT/meta ou serviço. **Segurança:** sessão segura, ownership, limites de login, recuperação e minimização de dados pessoais. **Validação:** usuário expirado, cancelamento, refresh token, cache e endpoints não autenticados.

## WooCommerce e extensões de terceiros

WooCommerce, ACF e Elementor são projetos/fornecedores externos ao Core WordPress. Gutenberg/Block Editor e APIs base do WP são parte do ecossistema Core. ACF (Advanced Custom Fields) fornece fluxo de campos de terceiro; Elementor é construtor visual de terceiro; avalie lock-in, exportação, compatibilidade e licenças. Não dependa de API interna sem suporte documentado. Para extensões populares, pesquise hooks oficiais, changelog, política de dados e compatibilidade.

## Transformar desenvolvimento em produto

Temas, child themes, templates, patterns, bibliotecas de blocos, plugins, extensões, sites completos e serviços de manutenção são ofertas possíveis. Diferencie o que é pacote reutilizável e o que é serviço sob medida. Defina licença de software, assets, marca, requisitos, atualização, suporte, demo e onboarding. White-label requer limites para customização e compromisso de atualização. Importação de conteúdo de demonstração deve ser opt-in, documentada e reversível.

## Processo de engenharia para casos de estudo

Para cada produto, registre objetivo, requisitos funcionais/não funcionais, fontes de dados e papéis; desenhe modelo e fronteiras; selecione Core/terceiros/código próprio; registre endpoints/templates; planeje permissões e ameaças; implemente migração e testes; publique staging/demo; faça rollout e monitore. Não inicie por UI do dashboard antes de definir dados, origem da verdade e autorização.

## Referências

- [WooCommerce Developer Documentation](https://developer.woocommerce.com/docs/)
- [Theme Handbook](https://developer.wordpress.org/themes/)
- [Plugin Handbook](https://developer.wordpress.org/plugins/)
- [Multisite](https://developer.wordpress.org/advanced-administration/multisite/)
- [WordPress.org theme directory guidelines](https://developer.wordpress.org/themes/releasing-your-theme/)
- [Plugin directory guidelines](https://developer.wordpress.org/plugins/wordpress-org/)
