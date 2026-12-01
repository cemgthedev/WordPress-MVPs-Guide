# 2. Temas clássicos, block themes e FSE

Tema é a camada responsável por apresentação, templates, estilos e composição visual. Conteúdo e capacidades de negócio devem sobreviver à troca do tema: CPTs, regras de acesso, integrações, pagamentos e rotinas pertencem a plugins ou serviços.

## Tipos de tema e ativação

| Tipo | Características | Bom uso |
|---|---|---|
| Clássico | Templates PHP como `single.php`, `header.php`; CSS e funções PHP; suporte a editor de blocos possível | Controle PHP, compatibilidade com estruturas tradicionais, renderização com template hierarchy |
| Block theme | Templates HTML de blocos em `templates/`, template parts em `parts/`, configuração em `theme.json`; personalização ampla no Site Editor | Sites em que usuários editam visualmente templates globais |
| Híbrido | Tema clássico com recursos modernos (por exemplo `theme.json`, patterns ou estilos de blocos) | Migração incremental e integração gradual com blocos |

WordPress encontra temas por metadados no cabeçalho do `style.css` e arquivos reconhecidos; ativar um tema seleciona a camada de apresentação. O tema ativo pode ser child theme; seu parent fornece os arquivos herdados. Não altere outro tema distribuído para customizar um site.

## Estrutura de um tema clássico

```text
acme-theme/
├── style.css                 # metadados obrigatórios do tema clássico + estilos
├── functions.php             # bootstrap/hook de setup do tema
├── index.php                 # fallback obrigatório da hierarchy
├── header.php                # moldura inicial, wp_head(), wp_body_open()
├── footer.php                # final do documento e wp_footer()
├── sidebar.php               # área lateral, opcional
├── front-page.php            # homepage configurada para o site
├── home.php                  # índice de posts do blog
├── singular.php              # fallback para conteúdo singular
├── single.php                # post singular
├── page.php                  # páginas
├── archive.php               # arquivos
├── category.php, tag.php     # arquivos específicos
├── taxonomy.php              # taxonomia personalizada
├── attachment.php            # anexos, se houver apresentação específica
├── search.php, 404.php       # resultados e não encontrado
├── comments.php              # comentários, se implementados
├── template-parts/           # fragmentos reutilizáveis via PHP
├── inc/                      # módulos PHP próprios
├── assets/{css,js,images}/  # assets
└── languages/                # traduções
```

Somente `style.css` com cabeçalho e `index.php` são a base mínima de tema clássico; os demais arquivos são opcionais e ativados por contexto. `functions.php` carrega no contexto do tema e pode afetar o site inteiro; mantenha-o enxuto e divida módulos sem criar dependências circulares.

### Template hierarchy

O WordPress seleciona o template mais específico existente e depois recua para alternativas genéricas. Ordem ilustrativa:

```text
front-page.php → página inicial estática
home.php → índice de posts
single-{post_type}-{slug}.php → single-{post_type}.php → single.php → singular.php → index.php
page-{slug}.php → page-{id}.php → page.php → singular.php → index.php
category-{slug}.php → category-{id}.php → category.php → archive.php → index.php
taxonomy-{taxonomy}-{term}.php → taxonomy-{taxonomy}.php → taxonomy.php → archive.php → index.php
archive-{post_type}.php → archive.php → index.php
author-{nicename}.php → author-{id}.php → author.php → archive.php → index.php
date.php → archive.php → index.php
attachment-{mime-subtype}.php → {mime-type}.php → attachment.php → single-attachment.php → single.php → singular.php → index.php
search.php → index.php
404.php → index.php
```

A lista completa e diferenças entre consultas ficam no [Template Hierarchy Handbook](https://developer.wordpress.org/themes/basics/template-hierarchy/). Para post type personalizado, `single-{post_type}.php` controla o singular e `archive-{post_type}.php` o arquivo público; arquivo não se aplica automaticamente a todo tipo. A configuração da página inicial separa homepage (`front-page`) e índice do blog (`home`); uma não substitui automaticamente a outra.

### Template parts e loop

`get_header()`, `get_footer()` e `get_sidebar()` incluem molduras convencionais; `get_template_part( 'template-parts/content', get_post_type() )` permite reaproveitar fragmentos, incluindo variantes como `content-page.php`. Não inclua arquivos arbitrários com caminho vindo de input. Use escaping no HTML e `wp_head()`, `wp_body_open()` e `wp_footer()` para permitir hooks e assets. Em `functions.php`, use `after_setup_theme` para suportes/editor features e `wp_enqueue_scripts` para CSS/JS frontend; não codifique `<script>` ou `<link>` manualmente no header.

```php
<?php get_header(); ?>
<main id="primary">
	<?php if ( have_posts() ) : ?>
		<?php while ( have_posts() ) : the_post(); ?>
			<?php get_template_part( 'template-parts/content', get_post_type() ); ?>
		<?php endwhile; ?>
		<?php the_posts_navigation(); ?>
	<?php else : ?>
		<p><?php esc_html_e( 'Nenhum conteúdo encontrado.', 'acme-theme' ); ?></p>
	<?php endif; ?>
</main>
<?php get_footer(); ?>
```

O loop consome a consulta principal. Para uma consulta secundária, use `WP_Query` e restaure contexto com `wp_reset_postdata()`. Use containers com `max-width`, `margin-inline: auto`, padding fluido e CSS Grid/Flexbox; evite fixar largura que cause overflow em telas pequenas.

## Block themes e Full Site Editing

O Gutenberg começou como projeto/editor de blocos. O Block Editor edita o conteúdo da publicação; o Site Editor (FSE) edita templates e partes do site quando o tema oferece suporte. “Bloco reutilizável” passou a ser apresentado como **synced pattern**; um pattern não sincronizado é uma cópia editável por inserção. Mudanças em pattern sincronizado propagam às instâncias.

```text
block-theme/
├── style.css
├── theme.json
├── functions.php            # opcional: hooks/registro PHP complementar
├── templates/
│   ├── index.html           # fallback
│   ├── front-page.html
│   ├── home.html
│   ├── single.html
│   ├── page.html
│   ├── archive.html
│   ├── search.html
│   └── 404.html
├── parts/
│   ├── header.html
│   └── footer.html
├── patterns/                # PHP contendo markup de blocos + cabeçalho
├── styles/                  # variações globais JSON
├── assets/
└── inc/
```

Template HTML usa comentários de bloco serializados (por exemplo `<!-- wp:template-part {"slug":"header","tagName":"header"} /-->`), não PHP como `get_header()`. `parts/` contém template parts que o Site Editor pode editar. `patterns/` costuma usar arquivos PHP de markup de blocos, com metadados no comentário; padrões em arquivos podem ser descobertos automaticamente em versões atuais. Registros programáticos têm API própria.

## `theme.json` e Global Styles

`theme.json` oferece uma superfície estruturada para presets e estilos do editor/front-end. O esquema evolui; confira `version` e documentação para a versão mínima adotada. Exemplo reduzido:

```json
{
  "$schema": "https://schemas.wp.org/wp/6.6/theme.json",
  "version": 3,
  "settings": {
    "appearanceTools": true,
    "layout": { "contentSize": "720px", "wideSize": "1200px" },
    "color": {
      "palette": [
        { "slug": "brand", "name": "Brand", "color": "#5146b9" },
        { "slug": "ink", "name": "Ink", "color": "#182230" }
      ],
      "gradients": []
    },
    "typography": {
      "fontSizes": [
        { "slug": "small", "size": "0.875rem", "name": "Small" },
        { "slug": "large", "size": "2rem", "name": "Large" }
      ]
    },
    "spacing": { "units": [ "px", "rem", "%" ], "spacingSizes": [] }
  },
  "styles": {
    "color": { "text": "var(--wp--preset--color--ink)" },
    "typography": { "fontFamily": "system-ui, sans-serif" }
  }
}
```

- `settings`: capacidades expostas no editor, presets de cores, gradientes, famílias/tamanhos tipográficos, espaçamento, layout, bordas, sombras, customização e opções por bloco.
- `styles`: valores globais, elementos (`link`, `heading`, `button`, etc.) e blocos específicos (`styles.blocks`).
- `settings.blocks`: permite habilitar/desabilitar ferramentas por bloco; `styles.blocks` aplica estilo default ao bloco, respeitando a especificidade do esquema.
- Tokens de borda, raio, largura, sombra, duotone, gradiente, tipografia fluida e espaçamento podem ser configurados com chaves documentadas. Exponha só opções que o design system suporta.
- `customTemplates`: modelos nomeados disponibilizados ao editor, com post types compatíveis quando apropriado.
- `templateParts`: partes identificadas para o Site Editor.
- `styles/`: variações JSON que oferecem combinações de tokens/estilos.
- CSS custom pode complementar regras especiais; mantenha editor e frontend visualmente coerentes.

Evite duplicar tokens em `theme.json`, CSS e controles separados sem uma fonte de verdade. Tokens podem gerar `--wp--preset--...`; não invente variáveis sem conferir preset e compatibilidade.

## Patterns e templates

Pattern é uma composição de blocos inserível. Não sincronizado: insere markup independente; synced: conteúdo ligado à entidade padrão compartilhada. Template é o esqueleto de uma rota/tipo de página; template part é uma região de template compartilhável (header/footer). Patterns não substituem CPT, templates nem lógica do plugin. No uso do Site Editor, alterações feitas a templates e partes podem ser salvas como customizações no banco e ter precedência sobre o arquivo do tema; ao distribuir ou atualizar, planeje como preservar/exportar customizações do usuário.

Arquivos de patterns podem declarar título, slug, categoria, block types, palavras-chave e viewport no cabeçalho PHP. Também é possível registrar padrões/categorias por APIs em hook adequado. Prefira arquivos para catálogo estático que acompanha o tema; registro programático quando o padrão depende de condição/configuração. Synced patterns são conteúdo compartilhado, não um mecanismo para sincronizar arquivos do tema após a instalação.

```php
<?php
/**
 * Title: Hero de serviços
 * Slug: acme-theme/hero-services
 * Categories: featured
 * Block Types: core/post-content
 */
?>
<!-- wp:group {"layout":{"type":"constrained"},"className":"hero-services"} -->
<div class="wp-block-group hero-services">
	<!-- wp:heading {"level":1} -->
	<h1 class="wp-block-heading">Serviços para equipes em crescimento</h1>
	<!-- /wp:heading -->
	<!-- wp:paragraph -->
	<p>Conteúdo editável para explicar a proposta.</p>
	<!-- /wp:paragraph -->
</div>
<!-- /wp:group -->
```

Um template block pode compor `header`, conteúdo e `footer` com blocos dinâmicos (`core/query`, `core/post-content`). Para páginas de serviço, contato ou produto, prefira padrões/variações e templates dedicados quando muda o esqueleto; mantenha dados comerciais em WooCommerce/CPT/plugin conforme o domínio.

## Child themes e personalização

Child theme declara `Template: slug-do-parent` no `style.css` e pode sobrescrever templates e estilos herdados. É apropriado para customizar um tema de terceiros quando as diferenças são poucas e a atualização do parent deve continuar viável. Mudanças em arquivos do tema pai não persistem; o child theme mantém somente substituições necessárias. Para um produto independente, forks e child theme excessivamente acoplado podem aumentar o custo de manutenção.

## Tema profissional/comercial

Arquitetura sugerida: tokens em `theme.json`, identidade em style variations, layout em templates, seções em patterns, lógica visual em componentes CSS, configuração editorial pelo Site Editor e funcionalidades de domínio em plugin companion claramente opcional. Forneça conteúdo demonstrativo como importação opt-in, traduções, changelog, guia de atualização, requisitos, acessibilidade, licença e suporte.

Antes de distribuir, verificar licenças de código, fontes e imagens; compatibilidade PHP/Core; escaping/i18n; navegação por teclado/contraste; ausência de dependência de conteúdo remoto; templates vazios/longos; versão mínima; atualização sem perda de dados; documentação e demo. WordPress.org exige padrões próprios; marketplaces comerciais têm regras contratuais distintas. GPL do WordPress não elimina licenças separadas de assets ou marcas.

Um pacote comercial deve ter instalação e ativação claras, changelog semântico, política para suporte/updates, compatibilidade testada, instruções para child theme, importador demo opt-in reversível e licença de cada asset. O tema não deve coletar telemetria nem depender de serviço remoto para renderizar o site sem consentimento explícito. Compatibilidade de plugins é uma matriz a testar, não garantia universal. Venda independente exige processo seguro de pagamento/download e canal para avisos de segurança; marketplace pode impor requisitos próprios de autoria, revisão, suporte e atualização.

## Exemplo deste workspace

`wp-content/themes/guide/` é o block theme ativo deste workspace. `theme.json` define tokens visuais, incluindo uma paleta ciano; `templates/` e `parts/` compõem o Dashboard, as páginas de capítulo e as áreas compartilhadas de header, sidebar e footer. O header centraliza o título acima de uma navbar compacta, com dropdowns categorizados e ícones. A navegação usa a lista dinâmica de páginas publicadas; o conteúdo editorial continua armazenado no WordPress e seus capítulos-fonte permanecem em `docs/`. O Dashboard é uma página inicial de navegação do manual, não um painel operacional ligado a dados de negócio.

## Referências oficiais

- [Theme Handbook](https://developer.wordpress.org/themes/)
- [Template Hierarchy](https://developer.wordpress.org/themes/basics/template-hierarchy/)
- [Theme Functions](https://developer.wordpress.org/themes/core-concepts/theme-functions/)
- [Theme Core Concepts and Block Themes](https://developer.wordpress.org/themes/core-concepts/)
- [Theme JSON](https://developer.wordpress.org/themes/global-settings-and-styles/)
- [Patterns](https://developer.wordpress.org/themes/patterns/)
- [Template Parts](https://developer.wordpress.org/themes/templates/template-parts/)
- [Child Themes](https://developer.wordpress.org/themes/advanced-topics/child-themes/)
- [Releasing a Theme](https://developer.wordpress.org/themes/releasing-your-theme/)
