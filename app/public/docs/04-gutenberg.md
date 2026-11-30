# 4. Gutenberg e blocos personalizados

Gutenberg é o projeto de evolução da experiência de edição do WordPress. O Block Editor é a interface para editar posts/páginas usando blocos; o Site Editor é a interface para editar templates e partes de um block theme. Os blocos também são uma plataforma extensível para conteúdo e aplicações.

## Serialização, parsing e renderização

Um bloco representa uma unidade (parágrafo, imagem, grupo ou bloco próprio) com nome, atributos, conteúdo interno e, opcionalmente, blocos filhos. O editor serializa conteúdo em `post_content` usando comentários delimitadores e HTML; no carregamento ele analisa o markup e reconstrói a árvore. O frontend pode usar esse HTML salvo ou renderizar dados atuais por PHP em um bloco dinâmico.

| Tipo | Como funciona | Exemplo de uso |
|---|---|---|
| Estático | `save()` serializa markup que fica no conteúdo | apresentação autocontida cuja saída permanece válida |
| Dinâmico | `save()` normalmente retorna `null`; `render.php` ou callback PHP gera saída | dados que mudam sem reabrir cada post, query de conteúdo, integração |

Mudanças incompatíveis no formato estático podem causar “bloco inválido”; planeje `deprecated`/migrações no bloco. Para lógica de negócio com dados externos, normalmente persista no plugin e faça o bloco consumir/renderizar por APIs controladas.

## Criar um bloco

O scaffold oficial é `@wordpress/create-block`, baseado em `@wordpress/scripts`. Faça isso em ambiente Node controlado e confirme requisitos da versão instalada:

```bash
npx @wordpress/create-block@latest acme/notice
cd notice
npm start
npm run build
```

Estrutura típica:

```text
notice/
├── block.json       # metadados, atributos, editorScript/style/render
├── edit.js          # componente no editor
├── save.js          # serialização estática (ou null)
├── render.php       # saída PHP de bloco dinâmico, opcional
├── style.scss       # estilos compartilhados/frontend
├── editor.scss      # somente editor
└── index.js         # registro/imports
```

PHP registra blocos pelo metadado:

```php
add_action( 'init', static function () {
	register_block_type( __DIR__ . '/build' );
} );
```

`block.json` é fonte declarativa para nome, atributos, supports, script/style, API version e saída dinâmica. Build gera `build/` e `*.asset.php` com dependências. Registre bibliotecas por `wp_enqueue_script()`/`wp_enqueue_style()` e dependências fornecidas pelo WordPress; não empacote outra cópia incompatível de React no editor.

## Exemplo conceitual de bloco dinâmico

`block.json`:

```json
{
  "apiVersion": 3,
  "name": "acme/notice",
  "title": "Aviso Acme",
  "category": "widgets",
  "attributes": {
    "message": { "type": "string", "default": "" }
  },
  "editorScript": "file:./index.js",
  "style": "file:./style-index.css",
  "render": "file:./render.php",
  "supports": { "html": false }
}
```

`edit.js` (trecho):

```jsx
import { useBlockProps, RichText } from '@wordpress/block-editor';

export default function Edit( { attributes, setAttributes } ) {
	return (
		<div { ...useBlockProps() }>
			<RichText
				tagName="p"
				value={ attributes.message }
				onChange={ ( message ) => setAttributes( { message } ) }
				placeholder="Escreva o aviso"
			/>
		</div>
	);
}
```

`save.js` retorna `null` para bloco renderizado no servidor. `render.php`:

```php
<?php
$message = isset( $attributes['message'] ) ? $attributes['message'] : '';
if ( '' !== $message ) :
	?>
	<div <?php echo get_block_wrapper_attributes( array( 'class' => 'acme-notice' ) ); ?>>
		<?php echo wp_kses_post( $message ); ?>
	</div>
	<?php
endif;
```

O snippet é um esqueleto didático: para HTML simples prefira `esc_html()`, e permita markup (`wp_kses_post`) apenas se o contrato espera HTML permitido. A validação do atributo não substitui sanitização/escaping.

## APIs úteis

- `InspectorControls`: opções no painel lateral do bloco.
- `BlockControls`: controles contextuais na barra do bloco.
- `RichText`: edição inline de texto com formato.
- `MediaUpload`: seleção/upload integrado à biblioteca; não substitua autorização do servidor.
- `InnerBlocks`: permitir composição de blocos filhos, com template/allowed blocks.
- Block Supports: alinhar, cor, tipografia, spacing, anchor, HTML customizado; habilite só o que faz sentido.
- Variations: configurações iniciais alternativas para um bloco já existente.
- `@wordpress/i18n`: funções de tradução JS (`__`, `_x`, `sprintf`).
- `@wordpress/api-fetch`: cliente HTTP com middlewares REST.
- `@wordpress/data`: stores e dados do editor/admin.
- `@wordpress/components` e `@wordpress/element`: componentes/React fornecidos pelo WordPress.

`@wordpress/editor` e `@wordpress/block-editor` têm papéis relacionados, mas não são intercambiáveis em todo contexto. Use import do pacote documentado pela API que o código necessita e não dependa de detalhes internos do Gutenberg sem compatibilidade.

## Bibliotecas e registro programático

Plugins podem registrar coleções de blocos, assets compartilhados e categorias. Mantenha cada bloco com schema e responsabilidades pequenas; compartilhe primitives de UI no pacote interno. Faça versionamento semântico, lint, build reprodutível e teste em múltiplas versões de WP declaradas.

Extensões PHP podem ajustar registros via `register_block_type_args`/`block_type_metadata` e filtros documentados. Não mutile blocos de terceiros sem escopo e teste de compatibilidade.

## Patterns, synced patterns e blocos

Um pattern é uma composição pronta de blocos. Um bloco customizado é uma unidade de comportamento/edição. Use pattern para layout editorial reutilizável; use bloco quando uma unidade precisa de interface, atributo, lógica ou saída própria. Synced patterns compartilham alterações entre instâncias; não sincronizados são independentes após inserção.

## Testes e acessibilidade

Teste edição, inserção, salvar/reabrir, markup frontend, mobile, navegação por teclado, labels de controles, foco e compatibilidade de conteúdo antigo. Escreva testes JS com ferramentas do projeto e teste PHP de renderização quando houver regra server-side. Cheque aviso de bloco inválido depois de atualizar `save()`.

## Referências oficiais

- [Block Editor Handbook](https://developer.wordpress.org/block-editor/)
- [Create a block](https://developer.wordpress.org/block-editor/getting-started/create-block/)
- [Block metadata](https://developer.wordpress.org/block-editor/reference-guides/block-api/block-metadata/)
- [Static blocks](https://developer.wordpress.org/block-editor/getting-started/fundamentals/static-dynamic-rendering/)
- [Block supports](https://developer.wordpress.org/block-editor/reference-guides/block-api/block-supports/)
- [Patterns](https://developer.wordpress.org/block-editor/reference-guides/block-api/block-patterns/)
- [Block Editor packages](https://developer.wordpress.org/block-editor/reference-guides/packages/)
