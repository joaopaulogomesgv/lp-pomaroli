<?php
/**
 * Módulo interno: Engine de LPs Rápidas, SEO, GEO (/llms.txt) e Blog SSR
 * Embutido no plugin Interage - Onboarding e Apresentação do Cursinho (Landing).
 */

if (!defined('ABSPATH')) {
    exit;
}

if (!defined('POMAROLI_LPS_DIR')) {
    define('POMAROLI_LPS_DIR', __DIR__);
}

// Pasta onde ficam os arquivos .html das LPs (por padrão, o diretório pai ou /pages/)
if (!defined('POMAROLI_LPS_PAGES_DIR')) {
    $pages_sub = __DIR__ . '/pages';
    define('POMAROLI_LPS_PAGES_DIR', is_dir($pages_sub) ? $pages_sub : dirname(__DIR__));
}

/**
 * Mapa de chaves de shortcode -> arquivo HTML + SEO/GEO.
 * Uso em qualquer página do WordPress: [pomaroli_lp pagina="alunos"]
 */
function pomaroli_lps_get_pages_map() {
    $og_image = 'https://pomaroli.com.br/wp-content/uploads/2026/12/pomaroli-simbolo-light.png';

    $pages = [
        'alunos' => [
            'file'        => 'lp-alunos-pomaroli.html',
            'title'       => 'Pomaroli — Estude o que mais cai com edital verticalizado, questões e simulados',
            'description' => 'Saiba exatamente o que estudar todo dia com edital verticalizado, 96 mil+ questões reais, simulados cronometrados e estudo que se adapta aos seus pontos fracos. Experimente 7 dias grátis.',
            'og_image'    => $og_image,
            'schema'      => 'alunos',
        ],
        'upgrade' => [
            'file'        => 'upgrade-pro.html',
            'title'       => 'Migre para o Pro — Planos e Benefícios | Pomaroli',
            'description' => 'Compare os planos da Pomaroli e faça upgrade da sua conta gratuita para liberar Tutor IA ilimitado, edital verticalizado, simulados e análise de pontos fracos.',
            'og_image'    => $og_image,
            'schema'      => 'alunos',
        ],
        'grupo-pcmg' => [
            'file'        => 'grupo-pcmg.html',
            'title'       => 'Entre no Grupo de Estudos Gratuito da PCMG (WhatsApp) | Pomaroli',
            'description' => 'Entre no Grupo de Estudos Gratuito da PCMG da Pomaroli no WhatsApp. Receba avisos do novo edital da Polícia Civil de Minas Gerais, questões comentadas, edital verticalizado e minissimulados.',
            'og_image'    => $og_image,
            'schema'      => 'grupo-pcmg',
        ],
        'whitelabel' => [
            'file'        => 'index.html',
            'title'       => 'Pomaroli — Plataforma White-Label de Questões com a Marca do Seu Curso',
            'description' => 'Entregue um banco com 96 mil+ questões, simulados e métricas com o nome, logo e domínio do seu curso preparatório. No ar em até 7 dias.',
            'og_image'    => $og_image,
            'schema'      => 'whitelabel',
        ],
        'teste-7-dias' => [
            'file'        => 'teste-gratis-7-dias.html',
            'title'       => 'Teste 7 Dias Grátis — Desmonte as Pegadinhas das Bancas | Pomaroli',
            'description' => 'Responda à questão de pegadinha Cebraspe e libere 7 dias gratuitos para experimentar 96 mil+ questões, editais verticalizados, simulados e Tutor IA.',
            'og_image'    => $og_image,
            'schema'      => 'trial',
        ],
        'afiliados' => [
            'file'        => 'afiliados.html',
            'title'       => 'Programa de Afiliados Pomaroli — Ganhe 50% de Comissão Recorrente Todo Mês',
            'description' => 'Divulgue os planos de alunos da Pomaroli (R$ 29,90 a R$ 79,90/mês) e ganhe 50% de comissão recorrente mensal via Hotmart.',
            'og_image'    => $og_image,
            'schema'      => 'afiliados',
        ],
        'blog' => [
            'file'        => 'blog.html',
            'title'       => 'Blog Pomaroli — Estratégias de Estudo, Bancas e Concursos Públicos',
            'description' => 'Artigos práticos sobre estudo por questões, revisão espaçada, editais verticalizados e preparação para concursos públicos.',
            'og_image'    => $og_image,
            'schema'      => 'blog',
        ],
        'pegadinhas' => [
            'file'        => 'erro-que-derruba.html',
            'title'       => 'Você Errou. A Banca Contava com Isso. — Pomaroli',
            'description' => 'Descubra como zerar as pegadinhas da sua banca com 96 mil+ questões comentadas, simulados e Tutor IA.',
            'og_image'    => $og_image,
            'schema'      => 'alunos',
        ],
        'hackeia' => [
            'file'        => 'hackeia.html',
            'title'       => 'Pomaroli — Treino Inteligente para Concursos Públicos',
            'description' => 'Banco com 96 mil+ questões reais, editais verticalizados e simulados no formato da sua banca.',
            'og_image'    => $og_image,
            'schema'      => 'alunos',
        ],
        'quiz' => [
            'file'        => 'quiz.html',
            'title'       => 'Diagnóstico de Estudos — Pomaroli',
            'description' => 'Descubra em 1 minuto qual estratégia e plano mais aceleram sua aprovação em concursos.',
            'og_image'    => $og_image,
            'schema'      => 'alunos',
        ],
        'questoes' => [
            'file'        => 'questoes.html',
            'title'       => 'Pomaroli Questões — Banco de Questões com IA para Concursos',
            'description' => 'Banco com 96 mil+ questões reais, editais verticalizados, flashcards e simulados cronometrados.',
            'og_image'    => $og_image,
            'schema'      => 'alunos',
        ],
        'links' => [
            'file'        => 'links.html',
            'title'       => 'Links Oficiais — Pomaroli',
            'description' => 'Acesse a plataforma de questões, teste 7 dias grátis, blog e programa de afiliados da Pomaroli.',
            'og_image'    => $og_image,
            'schema'      => 'org',
        ],
        'demo' => [
            'file'        => 'demo.html',
            'title'       => 'Solicitar Demonstração — Pomaroli',
            'description' => 'Veja a plataforma white-label da Pomaroli com a marca do seu curso em até 7 dias.',
            'og_image'    => $og_image,
            'schema'      => 'org',
        ],
        'dns' => [
            'file'        => 'configuracao-dns.html',
            'title'       => 'Configuração de Subdomínio e DNS — Pomaroli',
            'description' => 'Guia passo a passo para apontar seu domínio próprio na plataforma Pomaroli.',
            'og_image'    => $og_image,
            'schema'      => 'org',
        ],
        'termos' => [
            'file'        => 'termos.html',
            'title'       => 'Termos de Uso — Pomaroli',
            'description' => 'Termos de Uso da Pomaroli: regras para uso da plataforma de questões, planos, pagamento, teste gratuito, cancelamento e reembolso.',
            'og_image'    => $og_image,
            'schema'      => 'org',
        ],
        'privacidade' => [
            'file'        => 'privacidade.html',
            'title'       => 'Política de Privacidade — Pomaroli',
            'description' => 'Como a Pomaroli coleta, usa, compartilha e protege seus dados pessoais, em conformidade com a LGPD (Lei nº 13.709/2018).',
            'og_image'    => $og_image,
            'schema'      => 'org',
        ],
        'reembolso' => [
            'file'        => 'reembolso.html',
            'title'       => 'Política de Reembolso e Cancelamento — Pomaroli',
            'description' => 'Garantia de 7 dias com reembolso integral em todos os planos da Pomaroli. Veja como pedir reembolso, cancelar a assinatura e os prazos de estorno.',
            'og_image'    => $og_image,
            'schema'      => 'org',
        ],
        'cookies' => [
            'file'        => 'cookies.html',
            'title'       => 'Política de Cookies — Pomaroli',
            'description' => 'Quais cookies a Pomaroli usa, para que servem, por quanto tempo ficam no seu navegador e como mudar suas preferências.',
            'og_image'    => $og_image,
            'schema'      => 'org',
        ],
        'lgpd' => [
            'file'        => 'lgpd.html',
            'title'       => 'Canal do Titular de Dados (LGPD) — Pomaroli',
            'description' => 'Exerça seus direitos de titular de dados pessoais previstos na LGPD: acesso, correção, exclusão, portabilidade e revogação de consentimento.',
            'og_image'    => $og_image,
            'schema'      => 'org',
        ],
        'formulario' => [
            'file'        => 'formulario.html',
            'title'       => 'Formulário — Pomaroli',
            'description' => 'Fale com a equipe Pomaroli.',
            'og_image'    => $og_image,
            'schema'      => 'org',
        ],
    ];

    return pomaroli_lps_apply_seo_overrides($pages);
}

/**
 * Mescla os overrides editáveis no admin (Pomaroli — Social) por cima do mapa padrão.
 */
function pomaroli_lps_apply_seo_overrides($pages) {
    if (!function_exists('pomaroli_get_lps_overrides')) {
        return $pages;
    }
    $overrides = pomaroli_get_lps_overrides();
    foreach ($overrides as $key => $ov) {
        if (!isset($pages[$key]) || !is_array($ov)) {
            continue;
        }
        if (!empty($ov['title'])) {
            $pages[$key]['title'] = $ov['title'];
        }
        if (!empty($ov['description'])) {
            $pages[$key]['description'] = $ov['description'];
        }
        if (!empty($ov['image'])) {
            $pages[$key]['og_image'] = $ov['image'];
        }
    }
    return $pages;
}

/**
 * Mapa de rotas automáticas (URL -> chave de pomaroli_lps_get_pages_map()).
 * Chave '' (string vazia) = Página Inicial (https://pomaroli.com.br/).
 */
function pomaroli_lps_get_routes() {
    $pages = pomaroli_lps_get_pages_map();
    return [
        ''                       => $pages['alunos'],
        'assinatura'             => $pages['upgrade'],
        'upgrade'                => $pages['upgrade'],
        'planos'                 => $pages['upgrade'],
        'grupo-pcmg'             => $pages['grupo-pcmg'],
        'plataforma-de-questoes' => $pages['whitelabel'],
        'questoes-gratis'        => $pages['teste-7-dias'],
        'afiliados'              => $pages['afiliados'],
        'blog'                   => $pages['blog'],
        'derruba-banca'          => $pages['pegadinhas'],
        'hackeia'                => $pages['hackeia'],
        'quiz'                   => $pages['quiz'],
        'links'                  => $pages['links'],
        'demo'                   => $pages['demo'],
        'configuracao-dns'       => $pages['dns'],
        'termos'                 => $pages['termos'],
        'privacidade'            => $pages['privacidade'],
        'reembolso'              => $pages['reembolso'],
        'cookies'                => $pages['cookies'],
        'lgpd'                   => $pages['lgpd'],
    ];
}

/**
 * Helpers da Admin Bar do WordPress (carregados SOMENTE quando o admin está logado;
 * visitantes anônimos recebem 0 bytes extras).
 */
function pomaroli_lps_admin_bar_head() {
    if (!is_user_logged_in() || !is_admin_bar_showing()) {
        return '';
    }
    ob_start();
    wp_print_styles(['dashicons', 'admin-bar']);
    echo '<style id="pomaroli-admin-bar-offset">' .
        'html { margin-top: 32px !important; }' .
        '#wpadminbar { position: fixed !important; top: 0 !important; left: 0 !important; right: 0 !important; z-index: 999999 !important; }' .
        'header.nav, header.pm-nav, header.site-header, header.site-nav, header.pm-post-header, header.app-header, .topbar { top: 32px !important; }' .
        '@media screen and (max-width: 782px) {' .
            'html { margin-top: 46px !important; }' .
            'header.nav, header.pm-nav, header.site-header, header.site-nav, header.pm-post-header, header.app-header, .topbar { top: 46px !important; }' .
        '}' .
        '</style>' . "\n";
    return ob_get_clean();
}

function pomaroli_lps_admin_bar_footer() {
    if (!is_user_logged_in() || !is_admin_bar_showing()) {
        return '';
    }
    ob_start();
    if (function_exists('wp_admin_bar_render')) {
        wp_admin_bar_render();
    }
    wp_print_scripts(['admin-bar']);
    return ob_get_clean();
}

/**
 * Renderiza uma LP isolada (ultra-rápida + SEO + GEO + UTM + LiteSpeed Cache)
 */
function pomaroli_lps_render_page_config($cfg, $canonical) {
    $file_path = rtrim(POMAROLI_LPS_PAGES_DIR, '/\\') . '/' . $cfg['file'];
    if (!file_exists($file_path)) {
        return false;
    }

    $html = file_get_contents($file_path);
    if ($html === false) {
        return false;
    }

    $is_home = (is_front_page() || is_home() || trailingslashit($canonical) === trailingslashit(home_url('/')));
    if ($is_home && function_exists('pomaroli_home_seo_title') && function_exists('pomaroli_home_seo_description')) {
        $cfg['title']       = pomaroli_home_seo_title();
        $cfg['description'] = pomaroli_home_seo_description();

        $home_title_tag = '<title>' . esc_html($cfg['title']) . '</title>';
        $home_desc_tag  = '<meta name="description" content="' . esc_attr($cfg['description']) . '" />';

        if (preg_match('/<title>[\s\S]*?<\/title>/i', $html)) {
            $html = preg_replace_callback('/<title>[\s\S]*?<\/title>/i', function () use ($home_title_tag) {
                return $home_title_tag;
            }, $html, 1);
        }
        if (preg_match('/<meta\s+name=["\']description["\'][^>]*>/i', $html)) {
            $html = preg_replace_callback('/<meta\s+name=["\']description["\'][^>]*>/i', function () use ($home_desc_tag) {
                return $home_desc_tag;
            }, $html, 1);
        } else {
            $robots_meta_prefix = $home_desc_tag . "\n";
        }
    }

    $admin_head   = pomaroli_lps_admin_bar_head();
    $admin_footer = pomaroli_lps_admin_bar_footer();

    $is_noindex = in_array($cfg['file'], ['configuracao-dns.html', '404.html'], true);
    if (!$is_noindex && is_page() && function_exists('pomaroli_is_noindex_post')) {
        $is_noindex = pomaroli_is_noindex_post(get_queried_object_id());
    }
    $robots_meta = ($robots_meta_prefix ?? '') . ($is_noindex ? '<meta name="robots" content="noindex, follow" />' . "\n" : '');

    $seo_head = "\n" .
        $robots_meta .
        '<link rel="canonical" href="' . esc_url($canonical) . '" />' . "\n" .
        '<meta property="og:locale" content="pt_BR" />' . "\n" .
        '<meta property="og:type" content="website" />' . "\n" .
        '<meta property="og:site_name" content="Pomaroli" />' . "\n" .
        '<meta property="og:title" content="' . esc_attr($cfg['title']) . '" />' . "\n" .
        '<meta property="og:description" content="' . esc_attr($cfg['description']) . '" />' . "\n" .
        '<meta property="og:url" content="' . esc_url($canonical) . '" />' . "\n" .
        '<meta property="og:image" content="' . esc_url($cfg['og_image']) . '" />' . "\n" .
        '<meta name="twitter:card" content="summary_large_image" />' . "\n" .
        '<meta name="twitter:title" content="' . esc_attr($cfg['title']) . '" />' . "\n" .
        '<meta name="twitter:description" content="' . esc_attr($cfg['description']) . '" />' . "\n" .
        '<meta name="twitter:image" content="' . esc_url($cfg['og_image']) . '" />' . "\n" .
        pomaroli_lps_build_schema($cfg['schema'], $canonical, $cfg['title'], $cfg['description'], $cfg['og_image']) . "\n" .
        pomaroli_lps_utm_script() . "\n" .
        $admin_head;

    if (stripos($html, '</head>') !== false) {
        $html = preg_replace('/<\/head>/i', $seo_head . '</head>', $html, 1);
    } else {
        $html = '<!DOCTYPE html><html lang="pt-BR"><head>' .
            '<meta charset="UTF-8" />' .
            '<meta name="viewport" content="width=device-width, initial-scale=1.0" />' .
            '<title>' . esc_html($cfg['title']) . '</title>' .
            '<meta name="description" content="' . esc_attr($cfg['description']) . '" />' .
            $seo_head .
            '</head><body>' . $html . '</body></html>';
    }

    if ($admin_footer !== '') {
        if (stripos($html, '</body>') !== false) {
            $html = preg_replace('/<\/body>/i', $admin_footer . '</body>', $html, 1);
        } else {
            $html .= $admin_footer;
        }
    }

    if (function_exists('pomaroli_lps_inject_legal')) {
        $legal_pages = ['privacidade.html', 'termos.html', 'reembolso.html', 'cookies.html', 'lgpd.html'];
        $dark_pages  = ['erro-que-derruba.html', 'hackeia.html', 'teste-gratis-7-dias.html'];
        $with_strip  = !in_array($cfg['file'], $legal_pages, true);
        $dark_strip  = in_array($cfg['file'], $dark_pages, true);
        $html        = pomaroli_lps_inject_legal($html, $with_strip, $dark_strip);
    }

    if (function_exists('pomaroli_lps_whatsapp_bar')) {
        $main_pages = [
            'lp-alunos-pomaroli.html',
            'upgrade-pro.html',
            'index.html',
            'teste-gratis-7-dias.html',
            'afiliados.html',
            'erro-que-derruba.html',
            'hackeia.html',
            'questoes.html',
            'blog.html',
        ];
        if (in_array($cfg['file'], $main_pages, true)) {
            $wa_bar = pomaroli_lps_whatsapp_bar($cfg['file']);
            if (stripos($html, '</body>') !== false) {
                $pos  = strripos($html, '</body>');
                $html = substr($html, 0, $pos) . $wa_bar . substr($html, $pos);
            } else {
                $html .= $wa_bar;
            }
        }
    }

    status_header(200);
    header('Content-Type: text/html; charset=UTF-8');
    if (is_user_logged_in()) {
        header('X-LiteSpeed-Cache-Control: no-cache');
    } else {
        header('X-LiteSpeed-Cache-Control: public,max-age=604800');
    }
    echo $html;
    exit;
}

/**
 * Shortcode [pomaroli_lp pagina="alunos"]
 * Se usado em qualquer página do WordPress, o template_include abaixo intercepta
 * e entrega em modo ultra-rápido isolado. Este callback serve de fallback no editor.
 */
add_shortcode('pomaroli_lp', function ($atts) {
    $atts = shortcode_atts(['pagina' => 'alunos'], $atts, 'pomaroli_lp');
    $key = sanitize_key($atts['pagina']);
    $pages = pomaroli_lps_get_pages_map();
    if (!isset($pages[$key])) {
        return '<!-- Pomaroli LP: pagina "' . esc_html($key) . '" nao encontrada -->';
    }
    $file_path = rtrim(POMAROLI_LPS_PAGES_DIR, '/\\') . '/' . $pages[$key]['file'];
    if (!file_exists($file_path)) {
        return '<!-- Pomaroli LP: arquivo ausente -->';
    }
    return file_get_contents($file_path);
});

/**
 * 1. Serve /llms.txt automaticamente na raiz do domínio (GEO para ChatGPT, Gemini, Perplexity)
 */
add_action('init', function () {
    $req_path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
    $req_path = trim((string) $req_path, '/');

    if ($req_path === 'llms.txt') {
        $llms_file = POMAROLI_LPS_DIR . '/llms.txt';
        if (file_exists($llms_file)) {
            status_header(200);
            header('Content-Type: text/plain; charset=UTF-8');
            header('Cache-Control: public, max-age=86400');
            header('X-LiteSpeed-Cache-Control: public,max-age=86400');
            readfile($llms_file);
            exit;
        }
    }
}, 1);

/**
 * 2. Monta JSON-LD rico (SEO + GEO) conforme o tipo de página
 */
function pomaroli_lps_build_schema($type, $canonical, $title, $description, $og_image) {
    $org = [
        '@type' => 'Organization',
        '@id'   => 'https://pomaroli.com.br/#organization',
        'name'  => 'Pomaroli Tecnologia Educacional',
        'url'   => 'https://pomaroli.com.br/',
        'logo'  => [
            '@type' => 'ImageObject',
            'url'   => $og_image,
        ],
        'email' => 'contato@pomaroli.com.br',
        'areaServed' => 'BR',
    ];

    $graph = [$org];

    if ($type === 'alunos' || $type === 'trial') {
        $graph[] = [
            '@type'               => 'SoftwareApplication',
            'name'                => 'Pomaroli Questões',
            'applicationCategory' => 'EducationalApplication',
            'operatingSystem'     => 'Web, Android, iOS',
            'inLanguage'          => 'pt-BR',
            'url'                 => $canonical,
            'description'         => $description,
            'publisher'           => ['@id' => 'https://pomaroli.com.br/#organization'],
            'offers'              => [
                [
                    '@type'         => 'Offer',
                    'name'          => 'Teste Gratuito 7 Dias',
                    'price'         => '0.00',
                    'priceCurrency' => 'BRL',
                    'availability'  => 'https://schema.org/InStock',
                    'url'           => 'https://questoes.pomaroli.com.br/entrar/?convite=uhalmaUgiRmTJlxo',
                ],
                [
                    '@type'         => 'Offer',
                    'name'          => 'Plano Carreira',
                    'price'         => '29.90',
                    'priceCurrency' => 'BRL',
                    'availability'  => 'https://schema.org/InStock',
                ],
                [
                    '@type'         => 'Offer',
                    'name'          => 'Plano Policial & Carreiras',
                    'price'         => '49.90',
                    'priceCurrency' => 'BRL',
                    'availability'  => 'https://schema.org/InStock',
                ],
                [
                    '@type'         => 'Offer',
                    'name'          => 'Plano Black IA Total',
                    'price'         => '79.90',
                    'priceCurrency' => 'BRL',
                    'availability'  => 'https://schema.org/InStock',
                ],
            ],
        ];
    }

    if ($type === 'afiliados') {
        $graph[] = [
            '@type'       => 'WebPage',
            'name'        => $title,
            'description' => $description,
            'url'         => $canonical,
            'inLanguage'  => 'pt-BR',
            'publisher'   => ['@id' => 'https://pomaroli.com.br/#organization'],
        ];
    }

    if ($type === 'blog') {
        $graph[] = [
            '@type'       => 'Blog',
            'name'        => 'Blog Pomaroli',
            'description' => $description,
            'url'         => $canonical,
            'inLanguage'  => 'pt-BR',
            'publisher'   => ['@id' => 'https://pomaroli.com.br/#organization'],
        ];
    }

    if ($type === 'grupo-pcmg') {
        $graph[] = [
            '@type'       => 'WebPage',
            '@id'         => $canonical . '#webpage',
            'name'        => $title,
            'description' => $description,
            'url'         => $canonical,
            'inLanguage'  => 'pt-BR',
            'about'       => [
                '@type' => 'Thing',
                'name'  => 'Concurso Polícia Civil de Minas Gerais (PCMG)',
            ],
            'publisher'   => ['@id' => 'https://pomaroli.com.br/#organization'],
        ];

        $graph[] = [
            '@type'           => 'BreadcrumbList',
            'itemListElement' => [
                [
                    '@type'    => 'ListItem',
                    'position' => 1,
                    'name'     => 'Início',
                    'item'     => 'https://pomaroli.com.br/',
                ],
                [
                    '@type'    => 'ListItem',
                    'position' => 2,
                    'name'     => 'Grupo de Estudos PCMG',
                    'item'     => $canonical,
                ],
            ],
        ];

        $graph[] = [
            '@type'      => 'FAQPage',
            'mainEntity' => [
                [
                    '@type'          => 'Question',
                    'name'           => 'O Grupo de Estudos da PCMG da Pomaroli é realmente gratuito?',
                    'acceptedAnswer' => [
                        '@type' => 'Answer',
                        'text'  => 'Sim. A entrada e a permanência no grupo de WhatsApp da PCMG são 100% gratuitas, sem necessidade de cartão de crédito ou cadastro pago.',
                    ],
                ],
                [
                    '@type'          => 'Question',
                    'name'           => 'O que é enviado dentro do grupo de WhatsApp da PCMG?',
                    'acceptedAnswer' => [
                        '@type' => 'Answer',
                        'text'  => 'Compartilhamos avisos sobre o concurso da Polícia Civil de Minas Gerais, cadernos de questões comentadas, minissimulados, editais verticalizados e dicas práticas de revisão e estudo ativo.',
                    ],
                ],
                [
                    '@type'          => 'Question',
                    'name'           => 'O grupo serve para Investigador e Escrivão da Polícia Civil de Minas Gerais?',
                    'acceptedAnswer' => [
                        '@type' => 'Answer',
                        'text'  => 'Sim. Os conteúdos, questões e avisos atendem principalmente quem está se preparando para Investigador e Escrivão da PCMG, além de ajudar candidatos de outras carreiras policiais em Minas Gerais.',
                    ],
                ],
                [
                    '@type'          => 'Question',
                    'name'           => 'Quem tem curso tecnólogo pode fazer o concurso da PCMG?',
                    'acceptedAnswer' => [
                        '@type' => 'Answer',
                        'text'  => 'Sim. Para cargos de nível superior em qualquer área — como Investigador e Escrivão da PCMG — o diploma de curso superior tecnólogo reconhecido pelo MEC é aceito normalmente.',
                    ],
                ],
                [
                    '@type'          => 'Question',
                    'name'           => 'O grupo tem muitas mensagens paralelas ou spam?',
                    'acceptedAnswer' => [
                        '@type' => 'Answer',
                        'text'  => 'Não. O grupo é organizado pela equipe Pomaroli com foco em estudos, materiais e atualizações relevantes do concurso, evitando poluição e conversas fora de tema.',
                    ],
                ],
                [
                    '@type'          => 'Question',
                    'name'           => 'Além do grupo gratuito, posso treinar questões da PCMG na plataforma Pomaroli?',
                    'acceptedAnswer' => [
                        '@type' => 'Answer',
                        'text'  => 'Sim. Você pode liberar 7 dias de teste gratuito na plataforma Pomaroli Questões para praticar em um banco com mais de 96 mil questões reais, simulados cronometrados, flashcards e Tutor IA.',
                    ],
                ],
            ],
        ];
    }

    $payload = [
        '@context' => 'https://schema.org',
        '@graph'   => $graph,
    ];

    return '<script type="application/ld+json">' . wp_json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . '</script>';
}

/**
 * 3. Snippet de rastreamento UTM (corrigido: === -1 e readCookie válido)
 */
function pomaroli_lps_utm_script() {
    return <<<'HTML'
<script id="pomaroli-utm-tracker">
(function(){
  var COOKIE = 'interage_trk_origem';
  var KEYS = ['utm_source','utm_medium','utm_campaign','utm_term','utm_content','src','ref','sck','gclid','fbclid'];
  var SUBDOMAIN = 'questoes.pomaroli.com.br';
  var ROOT_DOMAIN = '.pomaroli.com.br';
  function readCookie(n){
    var m = document.cookie.match(new RegExp('(?:^|;\\s*)' + n + '=([^;]*)'));
    try { return m ? JSON.parse(decodeURIComponent(m[1])) : {}; } catch(e){ return {}; }
  }
  var data = readCookie(COOKIE);
  var params = new URLSearchParams(window.location.search);
  var changed = false;
  KEYS.forEach(function(k){
    var v = params.get(k);
    if (v && v.trim()) { data[k] = v.trim().substring(0, 180); changed = true; }
  });
  if (!data.referrer_origem && document.referrer && document.referrer.indexOf('pomaroli.com.br') === -1) {
    data.referrer_origem = document.referrer.substring(0, 250);
    changed = true;
  }
  if (changed && Object.keys(data).length) {
    var attrOk = true;
    try {
      var cm = document.cookie.match(/(?:^|;\s*)pomaroli_consent=([^;]*)/);
      if (cm) { var cv = JSON.parse(decodeURIComponent(cm[1])); if (cv && cv.attr === false) attrOk = false; }
    } catch(e) {}
    if (attrOk) {
      document.cookie = COOKIE + '=' + encodeURIComponent(JSON.stringify(data)) +
        '; domain=' + ROOT_DOMAIN + '; path=/; max-age=2592000; SameSite=Lax; Secure';
    }
  }
  function decorarLinks(){
    if (!Object.keys(data).length) return;
    document.querySelectorAll('a[href*="' + SUBDOMAIN + '"]').forEach(function(a){
      try {
        var u = new URL(a.href);
        KEYS.forEach(function(k){ if (data[k] && !u.searchParams.has(k)) u.searchParams.set(k, data[k]); });
        a.href = u.toString();
      } catch(e){}
    });
  }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', decorarLinks);
  else decorarLinks();
})();
</script>
HTML;
}

/**
 * 4. Intercepta as rotas das LPs e posts individuais (template_include prioridade 9999)
 *    Serve HTML puro (sem 729 KB do interage-questoes nem Elementor) + SEO/GEO + LiteSpeed Cache.
 */
add_filter('template_include', function ($template) {
    // Nunca intercepta admin, REST, cron ou preview do Elementor/Customizer
    if (is_admin() || wp_doing_ajax() || wp_doing_cron()) {
        return $template;
    }
    if (isset($_GET['elementor-preview']) || isset($_GET['preview']) || is_customize_preview()) {
        return $template;
    }

    // A) Posts individuais do blog -> Template PHP SSR (100% legível por Google e IAs sem JS!)
    if (is_singular('post')) {
        $single_tpl = POMAROLI_LPS_DIR . '/templates/single-post.php';
        if (file_exists($single_tpl)) {
            if (is_user_logged_in()) {
                header('X-LiteSpeed-Cache-Control: no-cache');
            } else {
                header('X-LiteSpeed-Cache-Control: public,max-age=604800');
            }
            return $single_tpl;
        }
    }

    // B) Página do WordPress com shortcode de onboarding -> NUNCA intercepta (deixa o onboarding rodar normal)
    if (is_page()) {
        $post_obj = get_post();
        if ($post_obj && !empty($post_obj->post_content)) {
            if (
                has_shortcode($post_obj->post_content, 'interage_onboarding_cursinho') ||
                has_shortcode($post_obj->post_content, 'pomaroli_onboarding_cursinho') ||
                has_shortcode($post_obj->post_content, 'interage_apresentacao_cursinho')
            ) {
                return $template;
            }

            // Página do WordPress que contém o shortcode [pomaroli_lp pagina="..."] -> Modo ultra-rápido isolado!
            if (has_shortcode($post_obj->post_content, 'pomaroli_lp')) {
                if (preg_match('/\[pomaroli_lp[^\]]*pagina=["\']?([a-z0-9\-_]+)["\']?/i', $post_obj->post_content, $m)) {
                    $key = sanitize_key($m[1]);
                    $pages = pomaroli_lps_get_pages_map();
                    if (isset($pages[$key])) {
                        pomaroli_lps_render_page_config($pages[$key], get_permalink($post_obj));
                    }
                }
            }
        }
    }

    // C) Rotas automáticas configuradas no array $routes
    $req_path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
    $slug = trim((string) $req_path, '/');
    $routes = pomaroli_lps_get_routes();

    if (isset($routes[$slug])) {
        $canonical = home_url($slug === '' ? '/' : '/' . $slug . '/');
        pomaroli_lps_render_page_config($routes[$slug], $canonical);
    }

    // D) Página 404 personalizada
    if (is_404()) {
        $file_404 = rtrim(POMAROLI_LPS_PAGES_DIR, '/\\') . '/404.html';
        if (file_exists($file_404)) {
            status_header(404);
            header('Content-Type: text/html; charset=UTF-8');
            readfile($file_404);
            exit;
        }
    }

    return $template;
}, 9999);

/**
 * 5. SEO Social editável no admin (cards de LPs, posts e páginas)
 */
require_once __DIR__ . '/social-meta.php';

/**
 * 6. Conformidade Legal (LGPD, CDC, Banner de Cookies, Rodapé Legal e Canal do Titular)
 */
require_once __DIR__ . '/legal.php';
