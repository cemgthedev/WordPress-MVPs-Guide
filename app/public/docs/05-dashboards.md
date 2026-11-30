# 5. wp-admin, dashboards e áreas restritas

O dashboard de administração e a interface para cliente são superfícies diferentes. O wp-admin integra usuários, editor e APIs; uma página pública/restrita oferece identidade e navegação próprias. Ambos precisam de autorização no servidor; esconder botão ou link não protege dado.

## wp-admin

O Core usa menus, páginas, list tables, notificações, Settings API e REST para organizar recursos. Plugins estendem o painel sem alterar `wp-admin/`. A identidade do usuário é associada a roles e capabilities. Verifique uma capability específica (`manage_options`, `edit_posts` ou capability do domínio), não o texto da role.

## Menu e tela administrativa

```php
add_action( 'admin_menu', static function () {
	add_menu_page(
		__( 'Acme', 'acme-suite' ),
		__( 'Acme', 'acme-suite' ),
		'manage_options',
		'acme-suite',
		'acme_render_admin_page',
		'dashicons-chart-area'
	);
} );

function acme_render_admin_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'Você não tem permissão para acessar esta página.', 'acme-suite' ) );
	}
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'Painel Acme', 'acme-suite' ); ?></h1>
		<p><?php esc_html_e( 'Indicadores autorizados do serviço.', 'acme-suite' ); ?></p>
	</div>
	<?php
}
```

Use `add_submenu_page()` para seção subordinada. Para configurações simples, registre opções com Settings API, valide/sanitize no callback e mantenha capabilities. `admin_enqueue_scripts` recebe hook suffix: carregue scripts apenas na tela que os utiliza.

## Dados tabulares, filtros e paginação

Para conteúdo editável, CPT + list table nativa pode bastar. Para registros operacionais de alto volume, tabela própria, `WP_List_Table` e índices podem ser apropriados; a classe `WP_List_Table` é usada pelo Core, mas não é uma API pública estável para toda extensão. Isole dependência e teste. Qualquer edição/exclusão verifica capability, nonce e valida dados no servidor.

Filtros/search/paginação precisam:

1. validar parâmetro e restringir sort key a allowlist;
2. aplicar limite/paginação no servidor, sem carregar a tabela inteira;
3. preservar filtros nos links de página;
4. não expor colunas privadas em CSV/REST;
5. registrar auditoria quando necessário;
6. fornecer estados vazios e erros explícitos.

Para filtros de consulta, use `WP_Query`/`WP_User_Query` com valores validados e query vars permitidas; não passe diretamente todos os parâmetros HTTP para `meta_query`. Em data tables REST, descreva argumentos, valores padrão e máximos (`per_page`) no schema. CSV de exportação precisa escapar valores que poderiam ser interpretados como fórmula por planilhas e verificar capability em cada solicitação.

## Settings API e Options API

Settings API registra group, setting, sanitize callback e sections/fields; Options API persiste os valores. Nunca trate um nonce como autorização. Não guarde senha ou token em opção sem desenho explícito de secret storage; `wp-config.php`/ambiente e provedor de segredo são melhores para credenciais sensíveis.

## React administrativo

Para uma aplicação interativa, crie plugin, bundle com `@wordpress/scripts`, componentes em `@wordpress/components`, estado apropriado e endpoint REST dedicado. O endpoint deve implementar `permission_callback`; o cliente não é fronteira de segurança. APIs de dados do editor podem ser acessadas por `@wordpress/data`. Prefira REST a `admin-ajax.php` para endpoints estruturados; se legado exigir AJAX, nonce, capability, validação e resposta JSON continuam obrigatórios.

Construa interfaces com `@wordpress/components` e pacotes mantidos pelo WordPress quando fizer sentido: componentes de botão, aviso, abas e inputs reduzem divergência do admin. Use `@wordpress/api-fetch` para requisições REST e `@wordpress/i18n` para strings. O `@wordpress/data` administra stores; evite duplicar toda a API de conteúdo em estado global próprio.

```php
add_action( 'rest_api_init', static function () {
	register_rest_route(
		'acme/v1',
		'/summary',
		array(
			'methods'             => WP_REST_Server::READABLE,
			'callback'            => static function () {
				$counts = wp_count_posts( 'post' );
				return rest_ensure_response( array( 'published_posts' => (int) $counts->publish ) );
			},
			'permission_callback' => static function () {
				return current_user_can( 'manage_options' );
			},
		)
	);
} );
```

O endpoint retorna uma métrica real do Core para posts publicados, não uma métrica comercial. Uma implementação real deve consultar dados apropriados e retornar `WP_Error` com status útil diante de falhas; não publicar métrica fabricada.

## Como projetar diferentes dashboards

| Painel | Dados / fonte típica | Recursos de interface |
|---|---|---|
| Vendas | WooCommerce Orders API, filtros por período/moeda, cache de agregados | cards de receita/pedidos, série temporal, exportação autorizada |
| Clientes | usuários/CPT dedicado conforme domínio; privacidade e consentimento | busca, filtros, perfil protegido, trilha de alterações |
| Produtos | WooCommerce ou CPT de catálogo | estoque, variações, status, ações em lote com nonce/capability |
| Financeiro | ledger/transações do serviço contábil, frequentemente tabela própria ou integração | reconciliação, períodos, moeda, exportação auditável |
| Gestão empresarial | módulos de projeto/cliente/tarefa modelados por domínio | KPIs, tabelas paginadas, permissões por registro |
| Usuários e permissões | WP Users/Roles/Capabilities ou plugin de membership | matriz de capabilities, aprovação, auditoria |

Use API oficial do componente (por exemplo WooCommerce CRUD) em vez de acessar diretamente tabelas ou meta keys internas. Defina a fonte de verdade e regras de moeda/período antes de desenhar gráficos.

Para o dashboard financeiro, reconcilie fuso horário, moedas, impostos, refunds e estado do pedido. Para clientes, decida se são usuários autenticados ou registros CRM independentes; criar login para todo contato aumenta risco e coleta de dados. Para projetos empresariais, implemente relacionamento (cliente → projeto → tarefa), ownership e auditoria antes dos gráficos. Gerenciamento de usuário deve separar criar usuário, atribuir capability e suspender acesso, com proteção contra elevação de privilégios.

## Uploads, mensagens e feedback

Use Media API/REST e `media_handle_upload()` nos fluxos PHP adequados. Verifique capability, tamanho/MIME e destino; não escreva upload em pasta arbitrária. Admin notices devem ser úteis, não exibir stack trace. Ações destrutivas pedem confirmação e preservam retorno/estado; sucesso deve ser mostrado apenas depois de persistência confirmada.

## Interface externa, membros e papéis

Para portal do cliente, crie rotas/template no frontend ou bloco/plugin, proteja cada requisição e escopo cada objeto ao usuário/tenant correto. Fluxo de login usa APIs do WP ou solução de identidade estabelecida; senhas nunca são armazenadas em texto puro. Cadastro precisa validação, política de e-mail e controle de abuso.

Princípios para áreas de vendedor/cliente:

- autorização por capability e ownership do recurso no servidor;
- considerar admin, usuário desconectado, autor inválido e registro apagado;
- endpoints REST não devem retornar informação privada por padrão;
- cache de páginas não pode misturar conteúdo autenticado entre usuários;
- aprovações, alterações financeiras e ações destrutivas exigem auditoria e confirmação adequada.

Roles agrupam capabilities; custom capabilities são adequadas para domínios próprios. Não conceda `manage_options` a todo usuário de negócio.

## Referências oficiais

- [Administration Menus](https://developer.wordpress.org/plugins/administration-menus/)
- [Settings API](https://developer.wordpress.org/plugins/settings/)
- [REST API Handbook](https://developer.wordpress.org/rest-api/)
- [Roles and Capabilities](https://developer.wordpress.org/plugins/users/roles-and-capabilities/)
- [Admin screens](https://developer.wordpress.org/plugins/administration-menus/)
