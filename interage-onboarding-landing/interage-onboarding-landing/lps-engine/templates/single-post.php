<?php
/**
 * Template SSR (Server-Side Rendering) para Posts Individuais do Blog Pomaroli.
 * Renderiza título, categoria, autor, data, tempo de leitura, imagem destacada,
 * conteúdo completo e Schema JSON-LD BlogPosting direto no servidor (SEO + GEO 10/10).
 */

if (!defined('ABSPATH')) {
    exit;
}

the_post();

$post_id      = get_the_ID();
$title        = get_the_title();
$canonical    = get_permalink();
$content_raw  = apply_filters('the_content', get_the_content());
$plain_text   = trim(preg_replace('/\s+/', ' ', wp_strip_all_tags($content_raw)));
$word_count   = $plain_text ? str_word_count($plain_text) : 0;
$read_minutes = max(1, (int) round($word_count / 200));

$excerpt = has_excerpt() ? get_the_excerpt() : wp_trim_words($plain_text, 26, '...');
$cats    = get_the_category();
$cat_name = !empty($cats) ? $cats[0]->name : 'Blog';
$author  = get_the_author() ?: 'Equipe Pomaroli';
$date_iso = get_the_date('c');
$date_mod = get_the_modified_date('c');
$date_br  = get_the_date('d M Y');
$cover   = get_the_post_thumbnail_url($post_id, 'large');
$logo    = 'https://pomaroli.com.br/wp-content/uploads/2026/12/pomaroli-simbolo-light.png';
$og_img  = $cover ?: $logo;

$og_custom = function_exists('pomaroli_get_social_meta') ? pomaroli_get_social_meta($post_id) : null;
$og_title  = ($og_custom && $og_custom['title'] !== '') ? $og_custom['title'] : $title;
$og_desc   = ($og_custom && $og_custom['description'] !== '') ? $og_custom['description'] : $excerpt;
$og_img    = ($og_custom && $og_custom['image'] !== '') ? $og_custom['image'] : $og_img;

$schema = [
    '@context' => 'https://schema.org',
    '@graph'   => [
        [
            '@type'            => 'BlogPosting',
            'headline'         => $title,
            'description'      => $og_desc,
            'image'            => $og_img,
            'datePublished'    => $date_iso,
            'dateModified'     => $date_mod,
            'inLanguage'       => 'pt-BR',
            'wordCount'        => $word_count,
            'mainEntityOfPage' => ['@type' => 'WebPage', '@id' => $canonical],
            'author'           => ['@type' => 'Person', 'name' => $author],
            'publisher'        => [
                '@type' => 'Organization',
                'name'  => 'Pomaroli Tecnologia Educacional',
                'logo'  => ['@type' => 'ImageObject', 'url' => $logo],
            ],
        ],
        [
            '@type'           => 'BreadcrumbList',
            'itemListElement' => [
                ['@type' => 'ListItem', 'position' => 1, 'name' => 'Início', 'item' => 'https://pomaroli.com.br/'],
                ['@type' => 'ListItem', 'position' => 2, 'name' => 'Blog', 'item' => 'https://pomaroli.com.br/blog/'],
                ['@type' => 'ListItem', 'position' => 3, 'name' => $title, 'item' => $canonical],
            ],
        ],
    ],
];
?><!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title><?php echo esc_html($title); ?> — Blog Pomaroli</title>
  <meta name="description" content="<?php echo esc_attr($excerpt); ?>" />
  <link rel="canonical" href="<?php echo esc_url($canonical); ?>" />
  <link rel="icon" type="image/png" href="<?php echo esc_url($logo); ?>" />

  <meta property="og:locale" content="pt_BR" />
  <meta property="og:type" content="article" />
  <meta property="og:site_name" content="Pomaroli" />
  <meta property="og:title" content="<?php echo esc_attr($og_title); ?>" />
  <meta property="og:description" content="<?php echo esc_attr($og_desc); ?>" />
  <meta property="og:url" content="<?php echo esc_url($canonical); ?>" />
  <meta property="og:image" content="<?php echo esc_url($og_img); ?>" />
  <meta property="article:published_time" content="<?php echo esc_attr($date_iso); ?>" />
  <meta name="twitter:card" content="summary_large_image" />

  <script type="application/ld+json"><?php echo wp_json_encode($schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE); ?></script>

  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,600;12..96,700;12..96,800&family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@500;600&display=swap" rel="stylesheet" />

  <style>
    :root {
      --bg: #f5f6f1;
      --card: #ffffff;
      --text-1: #10120a;
      --text-2: rgba(16, 18, 10, 0.72);
      --text-3: rgba(16, 18, 10, 0.48);
      --lime: #b9d806;
      --lime-text: #4d5f04;
      --border: rgba(16, 18, 10, 0.1);
    }
    * { box-sizing: border-box; margin: 0; padding: 0; }
    body {
      background: var(--bg);
      color: var(--text-1);
      font-family: "Inter", -apple-system, sans-serif;
      line-height: 1.7;
      -webkit-font-smoothing: antialiased;
    }
    a { color: inherit; text-decoration: none; }
    .pm-post-header {
      position: sticky; top: 0; z-index: 50;
      background: rgba(245, 246, 241, 0.92);
      backdrop-filter: blur(14px);
      border-bottom: 1px solid var(--border);
    }
    .pm-post-header__in {
      max-width: 1100px; margin: 0 auto; padding: 0 24px; height: 68px;
      display: flex; align-items: center; justify-content: space-between; gap: 16px;
    }
    .pm-post-nav { display: flex; gap: 20px; font-size: 14px; font-weight: 500; color: var(--text-2); }
    .pm-post-nav a:hover { color: var(--text-1); }
    .pm-post-btn {
      display: inline-flex; align-items: center; justify-content: center; gap: 8px;
      height: 40px; padding: 0 18px; border-radius: 999px;
      background: var(--lime); color: #0c0f02; font-size: 13.5px; font-weight: 700;
    }
    .pm-article { max-width: 780px; margin: 0 auto; padding: 48px 24px 80px; }
    .pm-back {
      display: inline-flex; align-items: center; gap: 6px;
      font-size: 13.5px; font-weight: 600; color: var(--text-2); margin-bottom: 24px;
    }
    .pm-back:hover { color: var(--text-1); }
    .pm-cat {
      display: inline-block; font-family: "JetBrains Mono", monospace;
      font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.08em;
      color: var(--lime-text); background: rgba(185, 216, 6, 0.18);
      padding: 4px 12px; border-radius: 999px; margin-bottom: 14px;
    }
    .pm-h1 {
      font-family: "Bricolage Grotesque", sans-serif;
      font-size: clamp(30px, 4.5vw, 44px); font-weight: 800; line-height: 1.12;
      letter-spacing: -0.03em; margin-bottom: 16px;
    }
    .pm-meta {
      display: flex; flex-wrap: wrap; gap: 10px; align-items: center;
      font-size: 13.5px; color: var(--text-3); padding-bottom: 24px;
      border-bottom: 1px solid var(--border); margin-bottom: 28px;
    }
    .pm-cover {
      margin-bottom: 32px; border-radius: 18px; overflow: hidden;
      border: 1px solid var(--border);
    }
    .pm-cover img { width: 100%; height: auto; max-height: 460px; object-fit: cover; display: block; }
    .pm-body { font-size: 16.5px; color: var(--text-2); }
    .pm-body h2 {
      font-family: "Bricolage Grotesque", sans-serif; font-size: 26px; font-weight: 800;
      color: var(--text-1); margin: 36px 0 12px; line-height: 1.2; letter-spacing: -0.02em;
    }
    .pm-body h3 {
      font-family: "Bricolage Grotesque", sans-serif; font-size: 20px; font-weight: 700;
      color: var(--text-1); margin: 28px 0 10px;
    }
    .pm-body p { margin-bottom: 18px; }
    .pm-body a {
      color: var(--lime-text);
      font-weight: 600;
      text-decoration: underline;
      text-underline-offset: 3px;
    }
    .pm-body a:hover { color: var(--text-1); }
    .pm-body ul, .pm-body ol { margin: 0 0 20px 22px; }
    .pm-body li { margin-bottom: 8px; }
    .pm-body strong { color: var(--text-1); }
    .pm-body blockquote {
      margin: 28px 0; padding: 18px 22px; border-left: 3px solid var(--lime);
      background: var(--card); border-radius: 0 14px 14px 0; color: var(--text-1); font-weight: 500;
    }
    .pm-body img { max-width: 100%; height: auto; border-radius: 12px; margin: 20px 0; }
    .pm-cta-box {
      margin-top: 44px; padding: 36px 28px; border-radius: 22px;
      background: radial-gradient(ellipse 85% 65% at 50% 0%, rgba(185, 216, 6, 0.16), transparent 70%), #ffffff;
      border: 1px solid var(--border);
      box-shadow: 0 18px 40px -18px rgba(16, 18, 10, 0.1);
      color: var(--text-1); text-align: center;
    }
    .pm-cta-box__badge {
      display: inline-block; font-family: "JetBrains Mono", monospace;
      font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.06em;
      color: var(--lime-text); background: rgba(185, 216, 6, 0.2);
      padding: 4px 12px; border-radius: 999px; margin-bottom: 12px;
    }
    .pm-cta-box h2 {
      font-family: "Bricolage Grotesque", sans-serif; font-size: 26px; font-weight: 800;
      margin-bottom: 10px; color: var(--text-1); line-height: 1.2; letter-spacing: -0.02em;
    }
    .pm-cta-box p { font-size: 15px; color: var(--text-2); max-width: 560px; margin: 0 auto 22px; }
    .pm-cta-box .pm-post-btn { height: 48px; padding: 0 28px; font-size: 15px; }
    .pm-wa-box {
      margin-top: 36px; padding: 28px 26px; border-radius: 20px;
      background: #ffffff; border: 1.5px solid rgba(37, 211, 102, 0.45);
      box-shadow: 0 14px 32px -16px rgba(16, 18, 10, 0.12);
      text-align: center;
    }
    .pm-wa-box__badge {
      display: inline-flex; align-items: center; gap: 6px;
      font-family: "JetBrains Mono", monospace; font-size: 11px; font-weight: 700;
      text-transform: uppercase; letter-spacing: 0.06em;
      color: #146c36; background: rgba(37, 211, 102, 0.14);
      padding: 4px 12px; border-radius: 999px; margin-bottom: 12px;
    }
    .pm-wa-box h2 {
      font-family: "Bricolage Grotesque", sans-serif; font-size: 24px; font-weight: 800;
      margin-bottom: 8px; color: var(--text-1); line-height: 1.2;
    }
    .pm-wa-box p { font-size: 15px; color: var(--text-2); margin-bottom: 20px; }
    .pm-wa-btn {
      display: inline-flex; align-items: center; justify-content: center; gap: 10px;
      min-height: 50px; padding: 12px 26px; border-radius: 999px;
      background: #25d366; color: #072612; font-size: 15.5px; font-weight: 700;
      box-shadow: 0 12px 28px -10px rgba(37, 211, 102, 0.55);
      transition: transform 0.15s ease, background 0.15s ease;
    }
    .pm-wa-btn:hover { background: #1ebe5b; transform: translateY(-1px); }
    .pm-wa-btn svg { width: 20px; height: 20px; flex-shrink: 0; }
    .pm-post-footer {
      background: #ffffff;
      border-top: 1px solid var(--border);
      padding: 56px 0 28px;
      margin-top: 32px;
      color: var(--text-2);
    }
    .pm-post-footer__in {
      max-width: 1100px;
      margin: 0 auto;
      padding: 0 24px;
    }
    .pm-post-footer__grid {
      display: grid;
      grid-template-columns: 1.5fr 1fr 1fr 1.15fr;
      gap: 36px;
      padding-bottom: 36px;
      border-bottom: 1px solid var(--border);
    }
    .pm-post-footer__brand {
      display: inline-flex;
      align-items: center;
      gap: 10px;
      margin-bottom: 14px;
    }
    .pm-post-footer__brand span {
      font-family: "Bricolage Grotesque", sans-serif;
      font-size: 19px;
      font-weight: 800;
      letter-spacing: -0.02em;
      color: var(--text-1);
    }
    .pm-post-footer__tag {
      font-size: 13.5px;
      line-height: 1.65;
      color: var(--text-2);
      max-width: 300px;
    }
    .pm-post-footer__col h4 {
      font-family: "Bricolage Grotesque", sans-serif;
      font-size: 13px;
      font-weight: 700;
      text-transform: uppercase;
      letter-spacing: 0.06em;
      color: var(--text-1);
      margin-bottom: 14px;
    }
    .pm-post-footer__col ul {
      list-style: none;
      display: grid;
      gap: 9px;
    }
    .pm-post-footer__col a {
      font-size: 13.5px;
      color: var(--text-2);
      transition: color 0.15s ease;
    }
    .pm-post-footer__col a:hover { color: var(--text-1); }
    .pm-post-footer__bottom {
      padding-top: 22px;
      display: flex;
      flex-wrap: wrap;
      align-items: center;
      justify-content: space-between;
      gap: 12px 24px;
      font-size: 12.5px;
      color: var(--text-3);
    }
    .pm-post-footer__legal {
      line-height: 1.6;
    }
    .pm-post-footer__bottom-links {
      display: flex;
      flex-wrap: wrap;
      gap: 8px 18px;
    }
    .pm-post-footer__bottom-links a {
      color: var(--text-2);
      font-weight: 500;
    }
    .pm-post-footer__bottom-links a:hover { color: var(--text-1); text-decoration: underline; }
    @media (max-width: 860px) {
      .pm-post-footer__grid { grid-template-columns: 1fr 1fr; gap: 28px; }
    }
    @media (max-width: 720px) {
      .pm-post-nav { display: none; }
      .pm-article { padding: 32px 16px 48px; }
      .pm-wa-btn { width: 100%; }
      .pm-post-footer { padding: 40px 0 24px; }
      .pm-post-footer__grid { grid-template-columns: 1fr; gap: 24px; }
      .pm-post-footer__in { padding: 0 16px; }
    }
  </style>
  <?php if (function_exists('pomaroli_lps_consent_head')) echo pomaroli_lps_consent_head(); ?>
  <?php if (function_exists('pomaroli_lps_utm_script')) echo pomaroli_lps_utm_script(); ?>
  <?php if (function_exists('pomaroli_lps_admin_bar_head')) echo pomaroli_lps_admin_bar_head(); ?>
</head>
<body>
  <header class="pm-post-header">
    <div class="pm-post-header__in">
      <a href="/" aria-label="Pomaroli — Início">
        <img src="<?php echo esc_url($logo); ?>" alt="Pomaroli" width="28" height="32" style="display:block;object-fit:contain;" />
      </a>
      <nav class="pm-post-nav" aria-label="Navegação">
        <a href="/">Início</a>
        <a href="/blog/">Blog</a>
        <a href="/questoes-gratis/">7 Dias Grátis</a>
        <a href="/afiliados/">Afiliados</a>
      </nav>
      <a href="https://questoes.pomaroli.com.br/entrar/?convite=uhalmaUgiRmTJlxo" target="_blank" rel="noopener noreferrer" class="pm-post-btn">Testar 7 dias grátis</a>
    </div>
  </header>

  <main>
    <article class="pm-article">
      <a href="/blog/" class="pm-back">← Voltar ao blog</a>
      <div><span class="pm-cat"><?php echo esc_html($cat_name); ?></span></div>
      <h1 class="pm-h1"><?php echo esc_html($title); ?></h1>

      <div class="pm-meta">
        <span><?php echo esc_html($author); ?></span>
        <span aria-hidden="true">·</span>
        <time datetime="<?php echo esc_attr($date_iso); ?>"><?php echo esc_html($date_br); ?></time>
        <span aria-hidden="true">·</span>
        <span><?php echo esc_html($read_minutes); ?> min de leitura</span>
      </div>

      <?php if ($cover): ?>
        <figure class="pm-cover">
          <img src="<?php echo esc_url($cover); ?>" alt="<?php echo esc_attr($title); ?>" loading="eager" />
        </figure>
      <?php endif; ?>

      <div class="pm-body">
        <?php echo $content_raw; ?>
      </div>

      <?php
      $post_slug = (string) get_post_field('post_name', $post_id);
      $is_pcmg_post = (bool) preg_match('/pcmg|pol[ií]cia[\s\-]+civil[\s\-]+(de[\s\-]+)?(mg|minas)/iu', $title . ' ' . $post_slug . ' ' . $cat_name);
      if ($is_pcmg_post):
      ?>
      <section class="pm-wa-box" aria-label="Grupo de Estudos Gratuito da PCMG">
        <span class="pm-wa-box__badge">Grupo Gratuito · WhatsApp</span>
        <h2>Entre no Grupo de Estudos Gratuito da PCMG</h2>
        <p>Receba avisos do novo edital da Polícia Civil de Minas Gerais, cadernos de questões comentadas, edital verticalizado e minissimulados semanais.</p>
        <a href="https://pomaroli.com.br/grupo-pcmg/" class="pm-wa-btn">
          <svg viewBox="0 0 32 32" fill="currentColor" aria-hidden="true"><path d="M16.004 2.667C8.64 2.667 2.667 8.64 2.667 16.004c0 2.352.616 4.648 1.787 6.667L2.56 29.44l6.944-1.821a13.28 13.28 0 0 0 6.5 1.707h.005c7.36 0 13.333-5.973 13.333-13.333 0-3.563-1.387-6.912-3.904-9.429a13.24 13.24 0 0 0-9.434-3.897zm0 24.416h-.005a11.06 11.06 0 0 1-5.643-1.547l-.405-.24-4.123 1.083 1.099-4.016-.261-.421a11.03 11.03 0 0 1-1.696-5.888c0-6.112 4.976-11.088 11.093-11.088 2.96 0 5.744 1.152 7.835 3.248a11.01 11.01 0 0 1 3.248 7.845c-.005 6.112-4.981 11.024-11.142 11.024zm6.085-8.299c-.331-.165-1.973-.976-2.277-1.088-.304-.112-.528-.165-.752.165-.224.331-.864 1.088-1.061 1.312-.192.224-.389.251-.72.085-.331-.165-1.403-.517-2.672-1.648-.987-.88-1.653-1.968-1.845-2.299-.192-.331-.021-.512.144-.677.149-.149.331-.389.496-.581.165-.192.224-.331.336-.555.112-.224.053-.421-.027-.587-.085-.165-.752-1.813-1.029-2.48-.272-.651-.549-.565-.752-.576h-.64c-.224 0-.587.085-.891.416-.304.331-1.168 1.141-1.168 2.784s1.195 3.227 1.36 3.451c.165.224 2.352 3.589 5.696 5.035.795.341 1.419.549 1.904.704.8.256 1.525.219 2.101.133.64-.096 1.973-.805 2.251-1.584.277-.779.277-1.445.192-1.584-.08-.139-.304-.224-.635-.389z"/></svg>
          <span>Entrar no Grupo do WhatsApp da PCMG</span>
        </a>
      </section>
      <?php endif; ?>

      <section class="pm-cta-box">
        <span class="pm-cta-box__badge">Teste Gratuito · 7 Dias</span>
        <h2>Pratique o que mais cai na sua banca por 7 dias grátis</h2>
        <p>Acesse 96 mil+ questões reais, edital verticalizado, simulados cronometrados e diagnóstico de pontos fracos.</p>
        <a href="https://questoes.pomaroli.com.br/entrar/?convite=uhalmaUgiRmTJlxo" target="_blank" rel="noopener noreferrer" class="pm-post-btn">Experimentar 7 dias grátis →</a>
      </section>
    </article>
  </main>

  <footer class="pm-post-footer">
    <div class="pm-post-footer__in">
      <div class="pm-post-footer__grid">
        <div>
          <a href="/" class="pm-post-footer__brand" aria-label="Pomaroli — Início">
            <img src="<?php echo esc_url($logo); ?>" alt="Pomaroli" width="28" height="32" style="display:block;object-fit:contain;" />
            <span>Pomaroli</span>
          </a>
          <p class="pm-post-footer__tag">Plataforma de questões, edital verticalizado, simulados cronometrados e estudo adaptativo para aprovação em concursos públicos.</p>
        </div>
        <div class="pm-post-footer__col">
          <h4>Plataforma</h4>
          <ul>
            <li><a href="/">Início</a></li>
            <li><a href="/assinatura/">Planos Pro</a></li>
            <li><a href="https://questoes.pomaroli.com.br/entrar/?convite=uhalmaUgiRmTJlxo" target="_blank" rel="noopener noreferrer">Testar 7 dias grátis</a></li>
            <li><a href="/plataforma-de-questoes/">Para cursinhos (White-Label)</a></li>
          </ul>
        </div>
        <div class="pm-post-footer__col">
          <h4>Conteúdo</h4>
          <ul>
            <li><a href="/blog/">Blog Pomaroli</a></li>
            <li><a href="https://questoes.pomaroli.com.br/" target="_blank" rel="noopener noreferrer">Entrar na plataforma</a></li>
            <li><a href="/afiliados/">Programa de Afiliados</a></li>
            <li><a href="https://wa.me/5533984607736" target="_blank" rel="noopener noreferrer">WhatsApp: (33) 98460-7736</a></li>
          </ul>
        </div>
        <div class="pm-post-footer__col">
          <h4>Legal &amp; Privacidade</h4>
          <ul>
            <li><a href="/termos/">Termos de Uso</a></li>
            <li><a href="/privacidade/">Política de Privacidade</a></li>
            <li><a href="/reembolso/">Reembolso (7 dias)</a></li>
            <li><a href="/cookies/">Política de Cookies</a></li>
            <li><a href="/lgpd/">Seus dados (LGPD)</a></li>
          </ul>
        </div>
      </div>

      <div class="pm-post-footer__bottom">
        <div class="pm-post-footer__legal">
          © <?php echo esc_html(wp_date('Y')); ?> Pomaroli · João Paulo Gomes — MEI · CNPJ 46.654.844/0001-90 · Rua Minas Gerais, 272 — Governador Valadares/MG
        </div>
        <div class="pm-post-footer__bottom-links">
          <a href="mailto:contato@pomaroli.com.br">contato@pomaroli.com.br</a>
          <a href="#" class="js-pm-cookie-prefs">Preferências de cookies</a>
        </div>
      </div>
    </div>
  </footer>

  <?php if (function_exists('pomaroli_lps_legal_footer')) echo pomaroli_lps_legal_footer('none'); ?>
  <?php if (function_exists('pomaroli_lps_admin_bar_footer')) echo pomaroli_lps_admin_bar_footer(); ?>
</body>
</html>
