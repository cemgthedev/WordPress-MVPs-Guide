# 3. Plugins, hooks e extensibilidade

Plugin implementa comportamento que pertence à aplicação e pode continuar existindo quando o tema muda. Um tema define como o site se apresenta; plugin registra tipos de conteúdo, integrações, workflows, APIs, permissões e regras de negócio.

## Quando usar tema, plugin ou recurso nativo

Use bloco/pattern para composição de conteúdo; tema para templates e identidade; plugin para recursos que mantêm significado sem um layout específico. Um pequeno ajuste visual específico pode viver no tema filho. Não crie plugin para repetir uma função já atendida de forma confiável pelo Core ou extensão existente, nem acumule regra comercial em `functions.php`.

## Estrutura

```text
acme-suite/
├── acme-suite.php            # cabeçalho obrigatório, bootstrap seguro
├── uninstall.php             # limpeza explícita, se requerida pelo produto
├── readme.txt
├── composer.json             # opcional: dependências PHP
├── includes/
│   ├── Plugin.php
│   ├── PostTypes/
│   ├── Admin/
│   ├── Rest/
│   └── Integrations/
├── admin/                    # telas/admin assets, opcional
├── public/                   # assets frontend, opcional
├── blocks/{block-name}/
├── templates/
├── languages/
├── assets/
└── tests/
```

Plugins pequenos podem começar com arquivo principal e módulos incluídos; projetos médios/grandes ganham namespaces, autoload e testes. `vendor/` e `build/` são artefatos/dependências deliberados, não obrigatórios. Não copie código ou biblioteca vendorizada sem revisar licença, atualização e namespace.

| Tamanho | Estrutura inicial | Sinal para evoluir |
|---|---|---|
| Pequeno | bootstrap + funções pequenas, arquivos de idioma e assets | responsabilidade cresce ou hooks compartilham estado |
| Médio | módulos `Admin`, `Content`, `Rest`, `Integrations`; classes com namespace | dependências/dados precisam teste isolado |
| Grande | camadas de domínio/aplicação/infra, contratos, migrations, suites de teste | equipes/releases independentes; evite arquitetura cerimonial |

## Ciclo de carregamento e ativação

WordPress lê o cabeçalho do plugin e inclui arquivos conforme ele está ativo; plugins obrigatórios (`mu-plugins/`) carregam por regra diferente. Hooks de ativação são para preparar recursos/migrações necessárias; não são executados a cada request. Desativação pode interromper tarefas ou integração, enquanto uninstall é ação distinta. Nunca apague dados sem política explícita, confirmação ou documentação transparente.

```php
<?php
/**
 * Plugin Name: Acme Suite
 * Description: Recursos de gestão para Acme.
 * Version: 1.0.0
 * Requires at least: 6.4
 * Requires PHP: 7.4
 * Text Domain: acme-suite
 */

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/includes/Plugin.php';

register_activation_hook( __FILE__, 'acme_suite_activate' );
function acme_suite_activate() {
	// Preparação idempotente e curta; não executar tarefas longas aqui.
}

add_action( 'plugins_loaded', static function () {
	Acme\Suite\Plugin::instance()->register();
} );
```

Namespace/class/autoload precisam seguir uma estrutura real; o snippet mostra pontos de integração, não define uma arquitetura universal. Verifique a versão mínima antes de usar sintaxe PHP/API mais nova.

## Actions e filters

- **Action** anuncia um ponto do ciclo para executar efeito: `add_action( 'init', 'acme_register_content' )`.
- **Filter** passa um valor a callbacks que devem retornar valor transformado: `add_filter( 'the_title', 'acme_change_title', 10, 2 )`.
- Prioridade menor executa primeiro; padrão `10`. Último parâmetro define quantos argumentos o callback recebe.
- `remove_action()`/`remove_filter()` precisam do mesmo callback e prioridade usados no registro.
- Hooks próprios formam contrato público; documente nome, argumentos, tipos e versão.

```php
add_action( 'init', 'acme_register_service_type' );
function acme_register_service_type() {
	register_post_type(
		'acme_service',
		array(
			'label'        => __( 'Services', 'acme-suite' ),
			'public'       => true,
			'show_in_rest' => true,
			'has_archive'  => true,
			'supports'     => array( 'title', 'editor', 'thumbnail', 'excerpt' ),
		)
	);
}

add_filter( 'excerpt_length', 'acme_excerpt_length' );
function acme_excerpt_length( $length ) {
	return 24;
}
```

Não use filtros para efeitos colaterais quando action é mais clara. Evite remover hooks de terceiros sem verificar dependências/versão e ofereça pontos de extensão em vez de instruir usuários a editar seu código.

## Recursos comuns

### CPT e taxonomias

Registre em plugin quando o conteúdo deve permanecer acessível após troca de tema. Defina `show_in_rest` para editor/API se necessário, capabilities e `rewrite` conscientemente. A chave do CPT deve ser estável. Não use CPT para cada linha transacional de grande volume.

### Metadados, campos e metaboxes

Metadata API é persistência de metadados; registre metadados (`register_post_meta`) com `show_in_rest`, tipo, sanitização e `auth_callback` se exposto. Metaboxes tradicionais precisam nonce, capability e sanitização no save; não confunda nonce com autorização.

```php
add_action( 'add_meta_boxes', static function () {
	add_meta_box( 'acme_reference', __( 'Reference', 'acme-suite' ), 'acme_render_reference_box', 'acme_service' );
} );

function acme_render_reference_box( $post ) {
	wp_nonce_field( 'acme_save_reference', 'acme_reference_nonce' );
	$value = get_post_meta( $post->ID, '_acme_reference', true );
	?>
	<label for="acme-reference"><?php esc_html_e( 'Reference URL', 'acme-suite' ); ?></label>
	<input id="acme-reference" name="acme_reference" type="url" value="<?php echo esc_attr( $value ); ?>">
	<?php
}

add_action( 'save_post_acme_service', static function ( $post_id ) {
	$nonce = isset( $_POST['acme_reference_nonce'] ) && is_string( $_POST['acme_reference_nonce'] )
		? sanitize_text_field( wp_unslash( $_POST['acme_reference_nonce'] ) )
		: '';

	if ( ! $nonce
		|| ! wp_verify_nonce( $nonce, 'acme_save_reference' )
		|| ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE )
		|| wp_is_post_revision( $post_id )
		|| ! current_user_can( 'edit_post', $post_id )
	) {
		return;
	}
	$value = isset( $_POST['acme_reference'] ) ? esc_url_raw( wp_unslash( $_POST['acme_reference'] ) ) : '';
	update_post_meta( $post_id, '_acme_reference', $value );
} );
```

O exemplo ilustra nonce, autosave e capability; produção deve considerar revisions, importações, campos REST, unicidade e política para campo vazio. A verificação de nonce precisa tratar input como escalar e erro explicitamente no código robusto.

### Administração e Settings API

Registre página em `admin_menu`, verifique capability e use Settings API para configurações. Sanitize na gravação; escape na exibição. Enqueue scripts apenas na página do plugin. Para interface React, use componentes WordPress e REST endpoints com autenticação/permissão.

### Shortcodes, widgets, formulários e uploads

Shortcode é útil para compatibilidade curta, mas conteúdo estruturado novo tende a funcionar melhor como bloco. Formulário valida servidor, nonce contra CSRF, capability se a ação é restrita, honeypot/rate limit quando necessário e mensagens sem revelar dados. Upload deve restringir MIME/tamanho, usar APIs de mídia, e verificar autorização; extensão do arquivo não comprova conteúdo.

Widgets legados registram áreas/classes com APIs de widgets; novos fluxos editoriais devem avaliar block widgets e blocos. Import/export pode usar formatos e APIs do WP, com dry-run, relatório, validação, tratamento de conflitos e controle de autorização; não desserialize input arbitrário. Rotinas em lote devem limitar cada execução e poder retomar com segurança. Para usuários, use Users API, Roles/Capabilities e Metadata API; prefira capabilities próprias à comparação com o nome da role.

### HTTP e integrações

Prefira `wp_remote_get()`/`wp_remote_post()`, timeout limitado, validação do status/corpo e segredo fora do repositório. Planeje retries idempotentes, limites de taxa, webhook com assinatura/segredo e logs sem dados pessoais/tokens. Integrações indisponíveis devem reportar erro em vez de fingir sucesso.

### Cron e tarefas demoradas

Agende com WP-Cron para tarefas oportunistas. Para execução pontual/confiável, implemente fila/retries ou use Action Scheduler quando extensão apropriada (por exemplo WooCommerce) fornece essa dependência. WP-Cron é disparado por tráfego; veja [operação](08-qualidade-e-operacao.md).

## Arquitetura de plugin maior

```text
Request/Hook → Controller → Application Service → Domain Model/Policy
                                          ↓
                         Repository / WordPress APIs / gateway externo
```

OCP não exige framework. Use namespaces e Composer PSR-4 quando reduzir acoplamento, serviços pequenos para regra de uso, repositories quando abstração de persistência traz benefício e DI por construtor para dependências testáveis. Singleton global pode esconder dependências e dificultar testes; não use por padrão. Compatibilidade de classes/functions em sites com versões diferentes requer prefixos/namespaces próprios.

MVC pode ajudar a separar controller/template/model em uma interface, mas o modelo WordPress não precisa ser forçado em ORM externo. Uma camada de serviço é útil para casos de uso; Repository abstrai consulta quando existem regras de persistência ou mais de uma fonte; Factory só quando construção tem variantes reais. Event-driven ajuda integração assíncrona, mas exige idempotência, entrega e observabilidade. Prefira organização por feature quando módulos de cliente, projeto e cobrança mudam juntos; arquitetura em camadas é valiosa para fronteiras claras, não para criar uma classe por função trivial.

Migrações de plugin devem manter versão do schema, executar passos idempotentes e respeitar multisite. Não assuma que hook de ativação executará ao atualizar todos os sites/rede. Defina política de uninstall: reter dados por padrão ou oferecer remoção explícita com consentimento/documentação. Tarefas potencialmente longas devem continuar após timeout/retry seguro.

## MU plugins e drop-ins

`mu-plugins/` é para código que precisa ser carregado obrigatoriamente, como política de infraestrutura; plugins colocados diretamente nesse diretório são carregados automaticamente e não aparecem como plugin comum. Evite concentrar a aplicação inteira ali se operadores precisam atualizar/ativar normalmente.

Drop-ins como `object-cache.php`, `advanced-cache.php` e `db.php` são arquivos especiais reconhecidos pelo Core/infraestrutura, não plugin comum. Só instale com instruções da solução de cache/banco, porque falha ou conflito pode afetar toda a inicialização.

## Distribuição e produto comercial

Inclua cabeçalho e licença, changelog, versão/mínimo PHP/Core, documentação, text domain, desinstalação explícita e processo de update. Não inclua telemetria sem consentimento/transparência. Licenciamento do plugin e de dependências/serviços não é substituído por promessas vagas. WordPress.org e marketplaces têm requisitos e processo de revisão distintos.

## Referências oficiais

- [Plugin Developer Handbook](https://developer.wordpress.org/plugins/)
- [Plugin Basics](https://developer.wordpress.org/plugins/plugin-basics/)
- [Hooks](https://developer.wordpress.org/plugins/hooks/)
- [Custom Post Types](https://developer.wordpress.org/plugins/post-types/)
- [Taxonomies](https://developer.wordpress.org/plugins/taxonomies/)
- [Settings API](https://developer.wordpress.org/plugins/settings/)
- [HTTP API](https://developer.wordpress.org/plugins/http-api/)
- [Cron API](https://developer.wordpress.org/plugins/cron/)
- [Must-use Plugins](https://developer.wordpress.org/advanced-administration/plugins/mu-plugins/)
- [Plugin submission](https://developer.wordpress.org/plugins/wordpress-org/)
