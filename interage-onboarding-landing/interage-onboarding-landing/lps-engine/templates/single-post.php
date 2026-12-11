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
    .pm-body ul, .pm-body ol { margin: 0 0 20px 22px; }
    .pm-body li { margin-bottom: 8px; }
    .pm-body strong { color: var(--text-1); }
    .pm-body blockquote {
      margin: 28px 0; padding: 18px 22px; border-left: 3px solid var(--lime);
      background: var(--card); border-radius: 0 14px 14px 0; color: var(--text-1); font-weight: 500;
    }
    .pm-body img { max-width: 100%; height: auto; border-radius: 12px; margin: 20px 0; }
    .pm-cta-box {
      margin-top: 48px; padding: 34px 28px; border-radius: 22px;
      background: #10120a; color: #f5f7ee; text-align: center;
    }
    .pm-cta-box h2 {
      font-family: "Bricolage Grotesque", sans-serif; font-size: 26px; font-weight: 800;
      margin-bottom: 10px; color: #ffffff;
    }
    .pm-cta-box p { font-size: 15px; color: rgba(245, 247, 238, 0.72); margin-bottom: 22px; }
    .pm-cta-box .pm-post-btn { height: 48px; padding: 0 26px; font-size: 15px; }
    @media (max-width: 720px) {
      .pm-post-nav { display: none; }
      .pm-article { padding: 32px 16px 60px; }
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

      <section class="pm-cta-box">
        <h2>Pratique o que mais cai na sua banca por 7 dias grátis</h2>
        <p>Acesse 96 mil+ questões reais, edital verticalizado, simulados cronometrados e diagnóstico de pontos fracos.</p>
        <a href="https://questoes.pomaroli.com.br/entrar/?convite=uhalmaUgiRmTJlxo" target="_blank" rel="noopener noreferrer" class="pm-post-btn">Experimentar 7 dias grátis →</a>
      </section>
    </article>
  </main>
  <?php if (function_exists('pomaroli_lps_legal_footer')) echo pomaroli_lps_legal_footer(true); ?>
  <?php if (function_exists('pomaroli_lps_admin_bar_footer')) echo pomaroli_lps_admin_bar_footer(); ?>
</body>
</html>
