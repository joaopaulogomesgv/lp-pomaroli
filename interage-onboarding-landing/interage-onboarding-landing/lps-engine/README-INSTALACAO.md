# Como integrar no seu Micro Plugin de Onboarding (ou usar como plugin próprio)

## Opção 1 — Embutir dentro do seu micro plugin de onboarding (Recomendado)
1. Copie a pasta `pomaroli-lps-plugin/` para dentro da pasta do seu micro plugin de onboarding no WordPress.
2. Copie os arquivos `.html` da raiz deste repositório (`lp-alunos-pomaroli.html`, `index.html`, `afiliados.html`, `teste-gratis-7-dias.html`, `blog.html`, etc.) para dentro de `pomaroli-lps-plugin/pages/`.
3. No arquivo PHP principal do seu micro plugin de onboarding, adicione apenas esta linha:
   ```php
   require_once __DIR__ . '/pomaroli-lps-plugin/pomaroli-lps.php';
   ```
4. No WordPress → **LiteSpeed Cache** → clique em **Limpar tudo** *(Purge All)*.

## Opção 2 — Subir como plugin independente (`.zip` pronto)
1. Envie o arquivo `interage-onboarding-landing.zip` em **WordPress → Plugins → Adicionar novo → Enviar plugin**.
2. Ative o plugin, acesse **Configurações → Links Permanentes** e clique em **Salvar Alterações** (para atualizar o `wp-sitemap.xml`).
3. Clique em **LiteSpeed Cache → Limpar tudo** *(Purge All)*.

## Shortcodes disponíveis (opcional — para substituir qualquer página pela URL que você quiser)
Ao colocar qualquer shortcode abaixo em uma página do WordPress, o plugin intercepta a página e entrega o HTML completo em modo ultra-rápido isolado:

| Shortcode | Página | Arquivo |
|---|---|---|
| `[pomaroli_lp pagina="alunos"]` | LP Alunos (Principal) | `lp-alunos-pomaroli.html` |
| `[pomaroli_lp pagina="upgrade"]` | LP Upgrade Pro (Gratuito → Pago) | `upgrade-pro.html` |
| `[pomaroli_lp pagina="grupo-pcmg"]` | Grupo de Estudos Gratuito da PCMG | `grupo-pcmg.html` |
| `[pomaroli_lp pagina="whitelabel"]` | LP White-Label / Cursos | `index.html` |
| `[pomaroli_lp pagina="teste-7-dias"]` | Teste 7 Dias Grátis | `teste-gratis-7-dias.html` |
| `[pomaroli_lp pagina="afiliados"]` | Programa de Afiliados (50%) | `afiliados.html` |
| `[pomaroli_lp pagina="blog"]` | Página Inicial do Blog | `blog.html` |
| `[pomaroli_lp pagina="pegadinhas"]` | Pegadinha das Bancas | `erro-que-derruba.html` |
| `[pomaroli_lp pagina="hackeia"]` | Hackeia | `hackeia.html` |
| `[pomaroli_lp pagina="quiz"]` | Diagnóstico / Quiz | `quiz.html` |
| `[pomaroli_lp pagina="questoes"]` | Questões | `questoes.html` |
| `[pomaroli_lp pagina="links"]` | Bio / Links Oficiais | `links.html` |
| `[pomaroli_lp pagina="demo"]` | Solicitar Demonstração | `demo.html` |
| `[pomaroli_lp pagina="dns"]` | Configuração de DNS | `configuracao-dns.html` |
| `[pomaroli_lp pagina="termos"]` | Termos de Uso | `termos.html` |
| `[pomaroli_lp pagina="privacidade"]` | Política de Privacidade | `privacidade.html` |
| `[pomaroli_lp pagina="reembolso"]` | Política de Reembolso e Cancelamento | `reembolso.html` |
| `[pomaroli_lp pagina="cookies"]` | Política de Cookies | `cookies.html` |
| `[pomaroli_lp pagina="lgpd"]` | Canal do Titular de Dados (LGPD) | `lgpd.html` |
| `[pomaroli_lp pagina="formulario"]` | Formulário | `formulario.html` |

## O que passa a funcionar automaticamente:
- **Todas as LPs ultra-rápidas (~70 KB em vez de 1,31 MB):** sem Elementor, sem tema Twenty Twenty-Five e sem os 729 KB duplicados do `interage-questoes`.
- **SEO + GEO automático em todas as rotas:** `canonical`, Open Graph (`og:*`), Twitter Cards e Schemas JSON-LD (`Organization`, `SoftwareApplication` com os 3 preços reais + 7 dias grátis, `Blog`).
- **`https://pomaroli.com.br/llms.txt`:** servido automaticamente na raiz para ChatGPT, Gemini, Perplexity e Claude.
- **Posts do Blog em SSR (`templates/single-post.php`):** 100% renderizados no servidor com `BlogPosting` + `BreadcrumbList` JSON-LD, sem depender de JavaScript.
- **Rastreador de UTM corrigido (`=== -1`)** em todas as LPs.
