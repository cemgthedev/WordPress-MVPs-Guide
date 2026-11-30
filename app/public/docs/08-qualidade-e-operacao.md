# 8. Segurança, performance, ferramentas e operação

Software WordPress opera em sites com dados, usuários e plugins de origens variadas. Qualidade significa tratar entrada como não confiável, aplicar autorização no servidor, testar fluxos reais, limitar custo das consultas e manter dependências.

## Segurança: entrada, saída e autorização

Três operações diferentes:

1. **Validar**: aceitar apenas valores no domínio previsto; rejeitar o resto.
2. **Sanitizar**: normalizar quando uma entrada aceitável pode ser transformada.
3. **Escapar**: codificar saída para o contexto de uso (HTML, atributo, URL, JS).

```php
$email = isset( $_POST['email'] )
	? sanitize_email( wp_unslash( $_POST['email'] ) )
	: '';

if ( ! is_email( $email ) ) {
	wp_die( esc_html__( 'Informe um e-mail válido.', 'acme-suite' ) );
}

echo esc_html( $email );
```

POST precisa verificar nonce (`check_admin_referer()` ou `wp_verify_nonce()` segundo fluxo), capability (`current_user_can()`), tipo/ownership, sanitização e saída escapada. GET não deve causar ação destrutiva. `esc_html`, `esc_attr`, `esc_url`, `wp_kses_post` têm contextos diferentes; escape o mais tarde possível. Nonce reduz CSRF, não comprova identidade/permissão.

| Risco | Defesa do desenvolvedor |
|---|---|
| SQL injection | APIs WordPress; para SQL próprio `$wpdb->prepare()` para valores e allowlist de identificadores |
| XSS | Escape por contexto; HTML rico somente via allowlist KSES; não concatenar script inseguro |
| CSRF | Nonce no fluxo de formulário/AJAX + verificação de capability |
| Acesso indevido/IDOR | Revalidar capability e propriedade de cada objeto no servidor, inclusive REST |
| Upload malicioso | API de upload, MIME/tamanho permitidos, autorização e armazenamento apropriado |
| SSRF | Não aceitar URL arbitrária; allowlist de host/protocolo, bloquear destinos internos conforme ambiente |
| Segredo exposto | Segredos fora de código, logs, bundle, Git, exemplos e configuração pública |
| Abuso/spam | Rate limit, quotas, validação e controles proporcionais; mensagens que não revelem dados |

Senhas devem ser tratadas pelas APIs de usuário; não invente criptografia de senha. Use HTTPS e política de atualização, mínimo privilégio, backup e monitoramento. Considerar privacidade, retenção e exportação/remoção de dados pessoais.

## Performance

- Reduza chamadas/consultas no loop; peça apenas campos necessários.
- Use paginação no servidor e índices coerentes com filtros mais frequentes.
- Cache de página/CDN para conteúdo público; invalidar quando conteúdo muda.
- Object Cache/transients para cálculo caro; são caches, não fontes de verdade.
- Evite opção autoload gigante e chamadas HTTP bloqueantes em renderizações frequentes.
- Enqueue assets por página/contexto; use dependências, build/minificação e versões de cache coerentes.
- Otimize imagem (formato/tamanho, dimensão, `srcset`), lazy load abaixo da dobra sem atrasar o hero indevidamente.
- Meça antes de otimizar: Query Monitor, profiling, logs e Core Web Vitals.
- Crons pesados vão para fila/worker; tarefas assíncronas precisam retry, idempotência e observabilidade.

CDN/cache pode quebrar áreas autenticadas, formulários, nonce, preview e comércio. Exclua rotas/dados privados e valide comportamento de purge/cookies.

## Acessibilidade, internacionalização e compatibilidade

HTML semântico, foco visível, ordem de teclado, labels, mensagens de erro, contraste WCAG, zoom e respeito a `prefers-reduced-motion` são parte da implementação. Teste teclado e leitor de tela, não somente auditoria automática. Gráficos precisam resumo/tabela alternativa; ícones decorativos `aria-hidden`.

Use funções gettext com text domain, strings extraíveis e pluralização contextual. Escape sem quebrar a extração, respeite locale, moeda/timezone e não concatene fragmentos de frases traduzíveis. Garanta fontes e mídia com licença clara.

## Ferramentas por finalidade

| Ferramenta | Para que serve |
|---|---|
| VS Code | edição, busca, debug e extensões; valide ferramentas e versões locais |
| Git/GitHub | histórico, review, branches, releases; nunca commit de segredos/uploads de cliente |
| Node.js/npm | build/lint/teste de JS e blocos |
| Composer | dependências/autoload PHP; trave versões e revise licença |
| WP-CLI | operações WordPress via shell, migração e automação |
| LocalWP | ambientes locais; o workspace atual fica em Local, PHP CLI detectado é 8.2.29 |
| Docker | ambientes reproduzíveis quando equipe domina imagens, volumes e secrets |
| XAMPP | stack PHP/MySQL local tradicional |
| WordPress Playground | experimentar WordPress sem servidor tradicional; não substitui staging real |
| PHPUnit / WP_UnitTestCase | teste PHP e APIs WP com bootstrap de teste |
| Jest / Testing Library | teste de lógica e componentes JS |
| Playwright | testes end-to-end em browser |
| PHPCS + WPCS | estilo e práticas WordPress em PHP |
| ESLint / Prettier | análise/formatação JS/CSS conforme configuração |
| Query Monitor / Debug Bar | diagnóstico de queries, hooks, erros e tempo em ambiente controlado |
| Vite | build frontend genérico com HMR; não substitui APIs de build WordPress nem gestão correta de dependências externas |

Não instale toolchain por reflexo: siga os arquivos de dependência e scripts existentes. `@wordpress/scripts` é fluxo oficial frequente para blocos. Vite faz sentido para frontend próprio, mas bindings do WordPress ainda precisam ser registrados e dependências distribuídas corretamente.

## Testes e qualidade

Pirâmide razoável: unitários para regra pura; integração para banco/APIs/hooks; E2E para login, checkout e fluxo editorial. Teste versão mínima e versão corrente declaradas, permissões positivas e negativas, conteúdo legado, dados vazios, falhas de serviço e upgrade. Snapshot sozinho não prova autorização.

Adicione format/lint ao pipeline e mantenha baseline de diagnóstico conhecido. PHP_CodeSniffer com WordPress Coding Standards verifica convenções; PHPUnit e `WP_UnitTestCase` exercitam comportamento com Core; Jest/Testing Library testam estado/componente; Playwright testa o fluxo completo em browser real. Testes automatizados não substituem revisão de acessibilidade, revisão de segurança e staging. Extensões com integração a WooCommerce/editor também precisam testar os modos e versões que suportam.

WP-CLI oferece comandos como `wp core version`, `wp plugin list`, `wp theme list`, `wp user list`, `wp db export` e `wp search-replace`; confirme target e backup antes de mutação. Comandos são ferramentas operacionais, não devem ser executados em produção sem procedimento e confirmação.

## Multisite

Multisite permite uma rede de sites em uma instalação, com administração de rede, usuários compartilhados em níveis de associação e ativação de plugins/temas por rede/site. Use para governança central e sites relacionados. Não equivale a multi-tenancy seguro por si: plugins precisam suportar multisite, dados são particionados parcialmente, capacidades e mídia variam por site, e custo de migração/desacoplamento pode ser alto.

## WP-Cron, tarefas e integrações

WP-Cron agenda hooks e é acionado por visitas; site com tráfego baixo pode atrasar. Para rotina previsível, servidor executa cron real que chama mecanismo WP-CLI/endpoint apropriado conforme hospedagem. Tarefas devem ser idempotentes, limitadas, monitoradas e ter política de falha. Action Scheduler é uma biblioteca/fila de terceiros utilizada por produtos como WooCommerce, não o próprio WP-Cron.

Gateways, e-mail, CRM, ERP, armazenamento, logística, analytics e apps mobile devem ter contrato de API, timeout, autenticação, retries, rate limit, reconciliação e rotação de credenciais. Para pagamentos: usar gateway validado; evitar guardar PAN/CVV. Para webhooks: assinatura e idempotência; nunca confiar somente em IP ou URL não autenticada.

## Distribuição, licenças e atualização

O diretório WordPress.org tem critérios de revisão e distribuição; ThemeForest/CodeCanyon e marketplaces comerciais têm contratos/regras próprios; venda independente exige canal de instalação, atualização e suporte. Declare versões, dependências, licença GPL e licenças de assets/fontes; entregue changelog, guia, demo, política de suporte e procedimento de migração. Um atualizador comercial deve proteger credenciais de download e não desativar funcionalidades essenciais por licença expirada sem contrato transparente.

## Ambientes de desenvolvimento

LocalWP fornece ambiente local gerenciado; Playground permite experimentação rápida; Docker oferece reprodução por imagem/configuração; XAMPP é stack local manual. Nenhum substitui staging com configuração semelhante à produção e sem dados pessoais desnecessários. O workspace atual fica sob `app/public`; o PHP CLI 8.2.29 foi encontrado nos serviços do Local. A versão real do site pode depender da configuração Local e não é garantida pelo CLI isolado.

## Deploy e manutenção

```text
Local → testes automatizados → staging com backup mascarado → aprovação
      → release versionada → produção → smoke test → monitoramento
      → rollback documentado quando necessário
```

Separar configuração de ambiente, backups restauráveis, TLS, gestão de DNS, permissões do filesystem, logs, política de retenção e plano de rollback. Versionar código customizado; normalmente não versionar uploads, cache, segredos ou banco com dados reais. Migrações de esquema precisam funcionar também em instalações já existentes.

CI/CD pode executar lint, testes, build e deploy de artefatos imutáveis. Plugins/temas de terceiro precisam processo de atualização e verificação de compatibilidade. Faça atualização de Core e extensões em staging; rollback de código sem rollback do banco pode ser inseguro se migração foi destrutiva.

## Referências oficiais

- [Security](https://developer.wordpress.org/apis/security/)
- [Sanitizing](https://developer.wordpress.org/apis/security/sanitizing/)
- [Validating](https://developer.wordpress.org/apis/security/data-validation/)
- [Escaping](https://developer.wordpress.org/apis/security/escaping/)
- [Coding Standards](https://developer.wordpress.org/coding-standards/)
- [Internationalization](https://developer.wordpress.org/apis/internationalization/)
- [WP-CLI Handbook](https://make.wordpress.org/cli/handbook/)
- [Multisite](https://developer.wordpress.org/advanced-administration/multisite/)
- [Cron](https://developer.wordpress.org/plugins/cron/)
