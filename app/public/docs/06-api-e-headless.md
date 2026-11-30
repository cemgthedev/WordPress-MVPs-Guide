# 6. REST API, integrações e Headless

A REST API do WordPress representa conteúdo e recursos por endpoints HTTP e JSON. É usada pelo editor de blocos, extensões e aplicações externas; não é requisito para todo tema ou plugin. Use-a quando uma interface cliente/serviço independente realmente precisa de contrato HTTP.

## Endpoints e métodos

Prefixo padrão: `/wp-json/`. Descubra recursos pela index route ou pela documentação da extensão. Endpoints Core comuns incluem `/wp/v2/posts`, `/wp/v2/pages`, `/wp/v2/media`, `/wp/v2/users` (com restrições). Coleções suportam geralmente `page`, `per_page`, `search`, `orderby`, `order` e filtros específicos; consulte schema do endpoint. Não presuma que endpoint de terceiro compartilha convenções.

| Método | Semântica usual |
|---|---|
| GET | Ler recurso ou coleção |
| POST | Criar ou executar ação não idempotente |
| PUT/PATCH | Atualizar; APIs concretas podem implementar subconjuntos |
| DELETE | Remover |

Respostas usam status HTTP, JSON, paginação via headers e erros estruturados. Operações precisam lidar com timeout, resposta não-JSON, limites e falhas. Não exponha endpoints privados sem autorização.

```bash
curl -sS "https://example.test/wp-json/wp/v2/posts?per_page=5&_fields=id,slug,title,link"
```

Para usuário autenticado em mesma origem, cookie + nonce REST (`X-WP-Nonce`) é o modelo comum de sessão. Para integrações externas, Application Passwords via HTTPS podem servir a autenticação de usuário/serviço; use conta com privilégio mínimo. OAuth/JWT normalmente depende de extensão/serviço adicional, não é uma autenticação universal embutida do Core. Nonce é mitigação CSRF em contexto de sessão, não token de autorização nem credencial de longo prazo.

## Registrar rota personalizada

```php
add_action( 'rest_api_init', static function () {
	register_rest_route(
		'acme/v1',
		'/items/(?P<id>\d+)',
		array(
			'methods'             => WP_REST_Server::READABLE,
			'callback'            => 'acme_get_item',
			'permission_callback' => 'acme_can_read_item',
			'args'                => array(
				'id' => array(
					'validate_callback' => static function ( $value ) {
						return is_numeric( $value ) && (int) $value > 0;
					},
					'sanitize_callback' => 'absint',
				),
			),
		)
	);
} );

function acme_can_read_item( WP_REST_Request $request ) {
	$item = get_post( (int) $request['id'] );
	if ( ! $item ) {
		return new WP_Error( 'acme_not_found', 'Item não encontrado.', array( 'status' => 404 ) );
	}
	if ( ! current_user_can( 'read_post', $item->ID ) ) {
		return new WP_Error( 'acme_forbidden', 'Acesso negado.', array( 'status' => 403 ) );
	}
	return true;
}

function acme_get_item( WP_REST_Request $request ) {
	return rest_ensure_response(
		array( 'id' => (int) $request['id'], 'title' => get_the_title( (int) $request['id'] ) )
	);
}
```

Em uma rota que já possui `permission_callback`, evite duplicar consultas; o esqueleto acima privilegia legibilidade. Validação de propriedade/tenant precisa entrar na permissão e consulta. Para escrita, defina `methods`, validação, sanitização, autorização e códigos de resposta; nonce não substitui `current_user_can()`.

### Validação, schema e exposição de conteúdo

Registre CPT com `show_in_rest` quando apropriado; registre campos REST com tipo, sanitização e permissão explícitos. Evite retornar objetos inteiros ou dados sensíveis. Paginação sempre limitada; `per_page` tem teto no Core para endpoints nativos, mas custom endpoints precisam impor o próprio. Respostas devem ter shape documentado e estável.

## Cliente PHP para APIs externas

Use HTTP API (`wp_remote_get`, `wp_remote_post`), timeout, allowlist de host quando URL configurável, checagem de `is_wp_error()`, status e parsing. Não aceite URL arbitrária sem defesa SSRF. Proteja credenciais, limite payload e faça retry somente para operações idempotentes ou com chave de idempotência.

```php
$response = wp_remote_get(
	'https://api.example.test/v1/status',
	array( 'timeout' => 8, 'headers' => array( 'Accept' => 'application/json' ) )
);
if ( is_wp_error( $response ) ) {
	// Registrar falha sem segredos/dados pessoais; informar status não disponível.
	return $response;
}
$status = wp_remote_retrieve_response_code( $response );
if ( 200 !== $status ) {
	return new WP_Error( 'acme_api_status', 'Serviço externo indisponível.' );
}
$data = json_decode( wp_remote_retrieve_body( $response ), true );
if ( ! is_array( $data ) ) {
	return new WP_Error( 'acme_api_json', 'Resposta inválida do serviço externo.' );
}
```

## Webhooks e sincronização

Valide assinatura HMAC sobre o corpo bruto, timestamp/anti-replay, allowlist de eventos, identidade do recurso e idempotência. Responda rapidamente e processe ação pesada em fila. Defina política de retry e dead-letter/alerta; sincronização bidirecional precisa resolver conflito de versões e evitar loop. Não logue assinatura, token, cartão, senha ou payload pessoal sem necessidade e controles.

## Headless WordPress

WordPress pode ser backend de conteúdo e Next.js/React frontend via REST ou GraphQL fornecido por plugin de terceiros. O frontend próprio traz controle visual, equipe desacoplada e renderização específica; também traz deploy, cache, preview, autenticação, SEO, links de mídia, roteamento e outra superfície de segurança.

```mermaid
flowchart LR
  Editor[Editores] --> Admin[WordPress wp-admin]
  Admin --> WP[WordPress Core e plugins]
  WP <--> DB[(MySQL/MariaDB)]
  WP --> REST[REST API / endpoints próprios]
  Webhook[Webhook de publicação] --> Rebuild[Revalidação ou build]
  WP --> Webhook
  REST --> Next[Next.js: SSR, SSG, ISR conforme necessidade]
  Next --> CDN[CDN / hospedagem frontend]
  CDN --> Visitor[Visitante]
```

SSR rende em request; SSG gera em build; ISR/revalidação atualiza páginas pré-renderizadas conforme plataforma e arquitetura. Nenhum modo substitui autorização e cache correto. Para conteúdo público, leitura pode ser pública; preview/autoreship/login exigem backend autenticado e controle de token. Nunca coloque segredo editorial em bundle client-side.

### Headless: decisão e implementação

Escolha se há requisito concreto: app existente, múltiplos frontends, equipe frontend especializada ou UX altamente específica. Mantenha o WordPress como fonte de verdade, defina modelo e contratos REST, preview autenticado, revalidação via webhook, tratamento de slugs/404/redirecionamento, SEO/canonical/metadata, sitemap, mídia e fallback durante indisponibilidade.

REST não fornece automaticamente todo dado customizado nem GraphQL. A exposição de meta exige registro e permissões. Para sites institucionais convencionais, tema PHP/block theme pode ter menor custo operacional e melhor integração ao editor.

## Referências oficiais

- [REST API Handbook](https://developer.wordpress.org/rest-api/)
- [Routes and endpoints](https://developer.wordpress.org/rest-api/extending-the-rest-api/routes-and-endpoints/)
- [Schema](https://developer.wordpress.org/rest-api/extending-the-rest-api/schema/)
- [Authentication](https://developer.wordpress.org/rest-api/using-the-rest-api/authentication/)
- [Application Passwords](https://developer.wordpress.org/rest-api/using-the-rest-api/authentication/#basic-authentication-with-application-passwords)
- [HTTP API](https://developer.wordpress.org/plugins/http-api/)
- [Next.js: Fetching Data](https://nextjs.org/docs/app/getting-started/fetching-data)
- [Next.js: Caching and Revalidating](https://nextjs.org/docs/app/guides/caching-without-cache-components)
