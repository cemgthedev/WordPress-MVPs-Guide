# 1. Arquitetura, requisições e dados

Este capítulo apresenta o WordPress como plataforma de aplicação: PHP inicializa o Core, o banco persiste conteúdo e configuração, plugins registram capacidades, o tema renderiza páginas e APIs oficiais permitem estender sem modificar arquivos internos.

## WordPress: CMS, framework e plataforma

WordPress é um sistema de publicação e gerenciamento de conteúdo de código aberto, escrito principalmente em PHP e normalmente executado com MySQL ou MariaDB. O HTML resultante é entregue ao navegador; CSS define a apresentação e JavaScript adiciona interações. O Block Editor também usa JavaScript e React no ecossistema de desenvolvimento.

É principalmente um **CMS** com APIs que permitem construir aplicações. Não é um framework genérico de aplicação no mesmo sentido de Laravel ou Symfony: fornece ciclo de vida, armazenamento, usuários, capabilities, hooks, HTTP, REST, mídia, tradução e editor. Usar essas APIs costuma trazer compatibilidade, mas não significa que toda lógica de domínio caiba bem em posts ou que o WordPress seja a escolha certa para qualquer produto.

| Produto | O que se obtém | Controle técnico |
|---|---|---|
| WordPress.org (software) | Software instalável em hospedagem própria; acesso a arquivos, banco, plugins e temas | Depende da hospedagem e de quem administra |
| WordPress.com | Serviço hospedado da Automattic com planos e capacidades diferentes | Varia por plano; não equivale automaticamente a uma instalação autogerenciada |

## Ciclo de uma requisição

Uma visita a uma URL pública normalmente passa por servidor HTTP, `index.php`, carregamento do Core, roteamento por rewrite rules, consulta, template e resposta. Caches, CDN, REST, AJAX, multisite e regras do servidor podem alterar o caminho.

```mermaid
sequenceDiagram
  participant B as Browser
  participant S as Servidor web
  participant I as index.php
  participant C as Core WordPress
  participant P as Plugins e tema
  participant D as Banco
  B->>S: GET /artigos/exemplo/
  S->>I: encaminha URL não encontrada no filesystem
  I->>C: carrega wp-blog-header.php
  C->>C: carrega wp-config.php e wp-settings.php
  C->>P: carrega MU plugins, plugins e tema
  C->>D: consulta opções, conteúdo e metadados
  D-->>C: resultados
  C->>P: hooks, main query e template hierarchy
  P-->>B: HTML, CSS, JS e headers
```

O fluxo exato e as prioridades de hooks variam conforme endpoint e versão. A sequência é um modelo mental, não uma promessa de que cada solicitação consulte o banco (cache pode responder antes). No frontend clássico, `WP_Query` representa a consulta principal; `template-loader.php` escolhe o template de acordo com o contexto. REST API e endpoints administrativos seguem rotas próprias.

## Estrutura de diretórios

Uma instalação comum contém arquivos de bootstrap, Core e `wp-content`. A disposição pode mudar, por exemplo colocando `wp-content` fora da raiz ou usando diretório próprio para uploads.

```text
wordpress/
├── index.php                 # ponto de entrada público
├── wp-config.php             # configuração local e segredos; proteger
├── wp-load.php               # carrega configuração
├── wp-settings.php           # inicializa serviços e extensões do Core
├── wp-blog-header.php        # prepara a consulta e carrega template
├── wp-login.php              # fluxos de autenticação
├── wp-cron.php               # disparo de eventos agendados por acesso
├── wp-comments-post.php      # submissão de comentários
├── wp-admin/                 # aplicação administrativa do Core
├── wp-includes/              # bibliotecas e APIs do Core
└── wp-content/
    ├── plugins/              # extensões ativáveis
    ├── mu-plugins/           # plugins carregados automaticamente (opcional)
    ├── themes/               # temas e child themes
    ├── uploads/              # mídia enviada (local padrão, pode mudar)
    ├── languages/            # traduções
    ├── upgrade/              # arquivos temporários de atualização
    └── cache/                # criado por certas configurações/extensões
```

### Arquivos da raiz

| Arquivo | Papel e cautela |
|---|---|
| `index.php` | Entrada de fallback; geralmente encaminha para `wp-blog-header.php`. Não é o lugar de código de site. |
| `wp-config.php` | Credenciais, salts, prefixo, debug e constantes. Nunca versionar segredos reais; manter fora da raiz pública quando possível e com permissões restritas. |
| `wp-load.php` | Encontra e carrega a configuração; parte do bootstrap. |
| `wp-settings.php` | Inicializa o Core, plugins ativos, tema e hooks. Não editar. |
| `wp-blog-header.php` | Inicializa o ambiente de publicação e inicia a consulta/template. |
| `wp-login.php` | Interface e fluxo de login do Core. Personalize via hooks ou plugin, não editando o arquivo. |
| `wp-cron.php` | Aciona tarefas agendadas. Para tarefas críticas, configure cron real no servidor. |
| `wp-comments-post.php` | Processa submissões de comentários do Core. |
| `wp-activate.php`, `wp-signup.php` | Ativação e cadastro do Multisite; relevância depende da configuração. |
| `wp-mail.php` | Rotina de publicação por e-mail legado; não é uma API genérica de envio. |
| `xmlrpc.php` | Endpoint legado que algumas integrações usam. Desabilitar/restringir se não for necessário, considerando compatibilidade. |
| `wp-admin/`, `wp-includes/` | Core distribuído com o WordPress. Atualizar por mecanismos oficiais; nunca guardar customizações neles. |
| `readme.html`, `license.txt` | Documentação/licença do pacote; não executam a lógica do site. |

### `wp-admin/`, `wp-includes/` e `wp-content/`

`wp-admin/` contém telas e controladores do painel (posts, páginas, usuários, opções, mídia, atualização). Para acrescentar telas, use menus administrativos, Settings API, REST e componentes do editor; não inclua arquivos PHP próprios ali.

`wp-includes/` agrupa Core: APIs de banco (`wpdb`), HTTP, REST, arquivos, mídia, usuários, formatação, consultas, hooks, blocos, cron e funções. Algumas funções pluggable podem ser substituídas em contexto específico, mas isso não autoriza edição do Core; escolha APIs e hooks documentados.

`wp-content/` é o espaço típico de extensões e conteúdo do site:

- `themes/`: apresentação e templates; customizações aqui devem viver em tema próprio ou child theme.
- `plugins/`: funcionalidades ativáveis. O diretório `plugins/index.php` costuma apenas impedir listagem.
- `mu-plugins/`: extensões de carregamento obrigatório, úteis para políticas/integridade do site; não oferecem o mesmo fluxo comum de ativar/desativar nem descoberta recursiva automática.
- `uploads/`: arquivos de mídia, frequentemente não versionados e sujeitos a backup.
- `languages/`: arquivos de tradução.
- `upgrade/`, `cache/`: áreas temporárias/cache; conteúdo pode ser recriado, conforme o componente.
- Plugins podem adicionar subdiretórios ou tabelas; documente quem os cria e como remover dados.

### O que modificar e como atualizar

| Categoria | Exemplos | Estratégia |
|---|---|---|
| Core | `wp-admin/`, `wp-includes/`, bootstrap | Nunca modificar diretamente; aplicar atualizações oficiais |
| Código da aplicação | tema próprio, plugins próprios, MU plugins | Versionar em Git e implantar com processo controlado |
| Conteúdo/dados do site | posts, opções, usuários, uploads | Backup e migração; não tratar como código descartável |
| Artefato gerado/cache | cache, builds quando regeneráveis | Regenerar segundo documentação; evitar versionar se não for fonte |
| Segredos/configuração | `wp-config.php`, variáveis de ambiente | Não publicar nem copiar para repositórios ou exemplos |

Atualização: backup testado → staging → atualização de Core/plugins/tema → testes de fluxo → deploy/rollback documentado. Customizações no Core são substituídas, além de criarem riscos de segurança e suporte.

## Banco de dados: entidades e relacionamentos

O prefixo real pode não ser `wp_`; use `$wpdb->prefix` e APIs. A instalação padrão distribui conteúdo e configurações por tabelas:

| Tabela | Responsabilidade |
|---|---|
| `wp_posts` | Posts, páginas, anexos, revisões e itens de tipos personalizados |
| `wp_postmeta` | Metadados associados a `post_id` |
| `wp_users`, `wp_usermeta` | Contas e metadados de usuário |
| `wp_options` | Opções do site; em multisite há também opções de rede |
| `wp_terms`, `wp_term_taxonomy`, `wp_term_relationships`, `wp_termmeta` | Termos, taxonomias, associação entre termos e posts, metadados |
| `wp_comments`, `wp_commentmeta` | Comentários e metadados |
| `wp_links` | Tabela legada de links/blogroll; em geral não é fundamento de novos projetos |

`wp_posts` contém `post_type`; `wp_term_relationships` associa objeto e `term_taxonomy_id`; `wp_term_taxonomy` separa vocabulário (categoria, tag ou taxonomia registrada). Metadados são pares chave/valor e não equivalem a um modelo relacional rígido. Opções com autoload devem ser pequenas e consultadas com critério.

## APIs de consulta e persistência

Prefira APIs para preservar filtros, cache, multisite, serialização e compatibilidade:

```php
// Consultar publicações publicadas sem escrever SQL.
$query = new WP_Query(
	array(
		'post_type'      => 'post',
		'post_status'    => 'publish',
		'posts_per_page' => 10,
		'paged'          => max( 1, get_query_var( 'paged' ) ),
	)
);

if ( $query->have_posts() ) {
	while ( $query->have_posts() ) {
		$query->the_post();
		printf(
			'<article><a href="%1$s">%2$s</a></article>',
			esc_url( get_permalink() ),
			esc_html( get_the_title() )
		);
	}
	wp_reset_postdata();
}
```

| API | Uso típico |
|---|---|
| `WP_Query`, `get_posts()` | Conteúdo e consultas de posts; `WP_Query` oferece paginação e contexto de template |
| `WP_User_Query` | Busca/paginação de usuários segundo permissões e critérios |
| `WP_Term_Query` | Consultar termos de taxonomias |
| Metadata API | `get_post_meta`, `update_post_meta`, APIs equivalentes para user/term/comment |
| Options API | `get_option`, `update_option`, configurações pequenas; rede usa APIs específicas |
| Settings API | Registrar configurações administrativas com formulário e validação/callbacks |
| Transients API | Cache temporário; dados podem desaparecer antes da expiração |
| `wpdb` | SQL excepcional, com `$wpdb->prepare()` e tabelas dinâmicas prefixadas corretamente |

Não monte SQL juntando entrada do usuário. Placeholder SQL protege valores, não nomes de tabela/coluna nem lógica de autorização. Sempre valide campos estruturais por allowlist.

## Escolha do armazenamento

| Tipo de dado | Armazenamento usual | Atenção |
|---|---|---|
| Artigo ou entidade publicável com editor/URL/taxonomia | CPT e metadados ou blocos | Registrar CPT em plugin se os dados não devem desaparecer com troca de tema |
| Campo complementar a post/usuário/termo | Metadata API | Muitos metadados não substituem esquema de consulta/índices |
| Configuração global de plugin | Options API + Settings API | Evitar opções gigantes/autoload desnecessário |
| Cache recalculável | Transients/Object Cache | Nunca usar como fonte única de verdade |
| Dados relacionais volumosos, relatórios com consultas específicas | Tabela própria versionada pelo plugin | Exige migrações, índices, limpeza e APIs de persistência próprias |
| Configuração flexível simples | JSON/option | Validar esquema, tamanho e migrações; não serializar tudo sem modelagem |

Tabelas próprias fazem sentido quando a forma de consulta e o volume justificam; não são automaticamente mais rápidas nem mais simples. Crie-as com `$wpdb->prefix`, índices adequados e migração idempotente (por exemplo `dbDelta()`), registre versão do esquema e respeite multisite.

### Exemplo seguro de SQL excepcional

```php
global $wpdb;

$table = $wpdb->prefix . 'acme_records';
$status = sanitize_key( $requested_status );

if ( ! in_array( $status, array( 'open', 'closed' ), true ) ) {
	return array();
}

$rows = $wpdb->get_results(
	$wpdb->prepare(
		"SELECT id, title FROM {$table} WHERE status = %s ORDER BY id DESC LIMIT %d",
		$status,
		20
	)
);
```

O nome da tabela vem do código e prefixo do WordPress, não da requisição; valores usam placeholders. A consulta ainda precisa de autorização, paginação apropriada e tratamento explícito de erro no código real. Veja [segurança e operação](08-qualidade-e-operacao.md).

## Referências oficiais

- [WordPress APIs](https://developer.wordpress.org/apis/)
- [Database API](https://developer.wordpress.org/apis/handbook/database/)
- [WP_Query](https://developer.wordpress.org/reference/classes/wp_query/)
- [Metadata API](https://developer.wordpress.org/apis/metadata/)
- [Options API](https://developer.wordpress.org/apis/options/)
- [Settings API](https://developer.wordpress.org/plugins/settings/)
