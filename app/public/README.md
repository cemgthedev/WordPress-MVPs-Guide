# Manual de engenharia WordPress

Guia técnico de arquitetura, temas, plugins, blocos, dados, APIs e operação para desenvolver soluções profissionais com WordPress. O objetivo é ajudar a escolher a tecnologia certa, entender onde cada parte deve viver e evoluir de um site gerenciável até uma aplicação integrada.

> **Escopo observado neste workspace:** o arquivo `wp-includes/version.php` informa WordPress **7.1.5** e o PHP CLI do ambiente Local é **8.2.29**. Em `wp-content/themes/` estão `guide` (block theme ativo), `twentytwentythree`, `twentytwentyfour` e `twentytwentyfive`. A página publicada `Dashboard` é a página inicial; os nove capítulos de `docs/` também estão publicados como páginas WordPress. O diretório `wp-content/plugins/` contém apenas o arquivo de proteção `index.php`, e a opção do banco `active_plugins` está vazia. As páginas foram importadas dos arquivos Markdown: o banco guarda o conteúdo publicado, mas editar um `.md` não atualiza automaticamente sua página.
>
> Os detalhes da instalação são uma fotografia local, não uma afirmação sobre todas as instalações WordPress. Os exemplos dos capítulos são didáticos e não foram executados como funcionalidades do site. O manual descreve o ecossistema WordPress atual e chama atenção a diferenças quando relevantes.

## Como usar este manual

- Leia [Arquitetura e instalação](docs/01-arquitetura-e-dados.md) para entender o Core, a requisição e o armazenamento.
- Consulte [Temas](docs/02-temas.md) ao implementar layouts, hierarquia de templates, FSE, `theme.json` ou um produto comercial.
- Consulte [Plugins](docs/03-plugins.md), [Blocos Gutenberg](docs/04-gutenberg.md) e [Dashboards](docs/05-dashboards.md) para funcionalidades e interfaces.
- Consulte [REST API e Headless](docs/06-api-e-headless.md) para integrações, aplicações externas e autenticação.
- Use [Arquiteturas e estudos de caso](docs/07-arquiteturas-e-produtos.md) para tomar decisões de implementação e estruturar produtos completos.
- Use [Qualidade, segurança e operação](docs/08-qualidade-e-operacao.md) para testes, performance, deploy e manutenção.
- O [guia de consulta](docs/09-consulta-e-aprendizado.md) reúne matrizes de decisão, glossário e trilha de estudos.

## Índice

1. [Arquitetura, requisições e diretórios](docs/01-arquitetura-e-dados.md)
2. [Temas clássicos, block themes e FSE](docs/02-temas.md)
3. [Plugins, hooks e extensibilidade](docs/03-plugins.md)
4. [Gutenberg e blocos personalizados](docs/04-gutenberg.md)
5. [wp-admin, dashboards e áreas restritas](docs/05-dashboards.md)
6. [REST API, integrações e Headless](docs/06-api-e-headless.md)
7. [Arquiteturas, produtos e estudos de caso](docs/07-arquiteturas-e-produtos.md)
8. [Segurança, performance, ferramentas e operação](docs/08-qualidade-e-operacao.md)
9. [Matrizes, glossário e trilha de domínio](docs/09-consulta-e-aprendizado.md)

## Modelo mental em uma página

O Core fornece APIs e ciclo de vida; plugins implementam capacidades e regras de negócio que devem sobreviver a uma troca de tema; o tema controla apresentação; blocos estruturam conteúdo e interfaces editáveis; banco guarda conteúdo e opções; REST API conecta outras interfaces. Uma aplicação externa só é necessária quando a experiência ou a escala justificam o custo adicional de manter outro frontend.

```mermaid
flowchart LR
  Browser[Navegador ou app] --> Web[Servidor web]
  Web --> PHP[PHP e WordPress Core]
  PHP --> DB[(MySQL ou MariaDB)]
  PHP --> Plugins[Plugins e MU plugins]
  PHP --> Theme[Tema ativo]
  Plugins --> API[APIs do WordPress]
  Theme --> Render[HTML, CSS e JavaScript]
  API --> Gutenberg[Gutenberg e wp-admin]
  API --> REST[REST API]
  REST --> External[React, Next.js, mobile e integrações]
  Render --> Browser
  REST --> External
```

## Princípios de implementação

1. Não altere arquivos do Core. Estenda o sistema por APIs, hooks, plugins e temas.
2. Mantenha apresentação no tema e regras de negócio/dados em plugin quando precisam persistir após trocar o tema.
3. Use a API oficial antes de SQL manual ou abstrações próprias.
4. Valide e sanitize entradas, verifique permissões em toda operação e escape dados na saída.
5. Escolha block theme, tema clássico, plugin ou frontend externo pelo requisito real; nenhum é automaticamente melhor para todos os casos.
6. Trate dados de demonstração como demonstração. O Dashboard deste workspace é a página inicial editorial do manual, não um painel operacional conectado a dados de negócio.

## Referências oficiais prioritárias

- [WordPress Developer Resources](https://developer.wordpress.org/)
- [Theme Developer Handbook](https://developer.wordpress.org/themes/)
- [Plugin Developer Handbook](https://developer.wordpress.org/plugins/)
- [Block Editor Handbook](https://developer.wordpress.org/block-editor/)
- [REST API Handbook](https://developer.wordpress.org/rest-api/)
- [WordPress APIs](https://developer.wordpress.org/apis/)
- [WP-CLI Handbook](https://make.wordpress.org/cli/handbook/)
- [WordPress Documentation](https://wordpress.org/documentation/)
- [WooCommerce Developer Documentation](https://developer.woocommerce.com/docs/)
- [WordPress Coding Standards](https://developer.wordpress.org/coding-standards/)

Os capítulos usam links oficiais por assunto e exemplos ilustrativos. Sempre confira a versão mínima declarada pelo projeto e a documentação da API antes de publicar uma extensão.
