<?php
/**
 * Módulo interno: SEO Social (Open Graph / Twitter Cards) editável pelo admin.
 * - Tela "Pomaroli — Social": edita o card das 15 LPs da engine.
 * - Meta box "Preview em redes sociais": edita o card de posts e páginas comuns.
 * - wp_head: emite og:* em páginas WP que não passam pela engine de LPs.
 *
 * Embutido no plugin Interage - Onboarding e Apresentação do Cursinho (Landing).
 */

if (!defined('ABSPATH')) {
    exit;
}

const POMAROLI_OG_OPTION   = 'pomaroli_lps_seo_overrides';
const POMAROLI_OG_META_KEY = array(
    'title'       => '_pomaroli_og_title',
    'description' => '_pomaroli_og_description',
    'image'       => '_pomaroli_og_image',
);

/**
 * Resolve o card social de um post/página: meta custom > null (fallback do tema/template).
 */
function pomaroli_get_social_meta($post_id = null) {
    $post_id = $post_id ?: get_the_ID();
    if (!$post_id) {
        return null;
    }

    $out = array();
    foreach (POMAROLI_OG_META_KEY as $field => $key) {
        $out[$field] = (string) get_post_meta($post_id, $key, true);
    }

    if ($out['title'] === '' && $out['description'] === '' && $out['image'] === '') {
        return null;
    }
    return $out;
}

/**
 * Overrides das LPs (option) mesclados por cima do mapa hardcoded.
 */
function pomaroli_get_lps_overrides() {
    $overrides = get_option(POMAROLI_OG_OPTION, array());
    return is_array($overrides) ? $overrides : array();
}

function pomaroli_purge_cache() {
    if (function_exists('do_action')) {
        do_action('litespeed_purge_all');
    }
    if (function_exists('wp_cache_flush')) {
        wp_cache_flush();
    }
}

/* ---------------------------------------------------------------------------
 * Tela de admin: Pomaroli — Social (edita as LPs)
 * ------------------------------------------------------------------------- */

add_action('admin_menu', function () {
    add_options_page(
        'Pomaroli — Social & Shortcodes',
        'Pomaroli — Social',
        'manage_options',
        'pomaroli-social',
        'pomaroli_render_admin_social_page'
    );
});

add_action('admin_enqueue_scripts', function ($hook) {
    if ($hook !== 'settings_page_pomaroli-social' && $hook !== 'post.php' && $hook !== 'post-new.php') {
        return;
    }
    wp_enqueue_media();
});

add_action('admin_post_pomaroli_save_lps_seo', function () {
    if (!current_user_can('manage_options')) {
        wp_die('Sem permissão.');
    }
    if (!isset($_POST['pomaroli_social_nonce']) || !wp_verify_nonce(sanitize_key($_POST['pomaroli_social_nonce']), 'pomaroli_save_lps_seo')) {
        wp_die('Nonce inválido.');
    }

    $pages  = function_exists('pomaroli_lps_get_pages_map') ? pomaroli_lps_get_pages_map() : array();
    $posted = isset($_POST['lp']) && is_array($_POST['lp']) ? wp_unslash($_POST['lp']) : array();
    $saved  = array();

    foreach ($pages as $key => $defaults) {
        if (!isset($posted[$key]) || !is_array($posted[$key])) {
            continue;
        }
        $entry = $posted[$key];
        $title = isset($entry['title']) ? sanitize_text_field($entry['title']) : '';
        $desc  = isset($entry['description']) ? sanitize_textarea_field($entry['description']) : '';
        $img   = isset($entry['image']) ? esc_url_raw($entry['image']) : '';

        if ($title === $defaults['title'] && $desc === $defaults['description'] && $img === $defaults['og_image']) {
            continue;
        }
        $saved[$key] = array(
            'title'       => $title !== '' ? $title : $defaults['title'],
            'description' => $desc !== '' ? $desc : $defaults['description'],
            'image'       => $img !== '' ? $img : $defaults['og_image'],
        );
    }

    update_option(POMAROLI_OG_OPTION, $saved, false);
    pomaroli_purge_cache();

    wp_safe_redirect(add_query_arg(
        array('page' => 'pomaroli-social', 'updated' => '1'),
        admin_url('options-general.php')
    ));
    exit;
});

function pomaroli_render_admin_social_page() {
    if (!current_user_can('manage_options')) {
        return;
    }

    $pages     = pomaroli_lps_get_pages_map();
    $routes    = function_exists('pomaroli_lps_get_routes') ? pomaroli_lps_get_routes() : array();
    $overrides = pomaroli_get_lps_overrides();
    $updated   = isset($_GET['updated']);

    // Mapeia arquivo -> rota automática real
    $file_to_route = array();
    foreach ($routes as $slug => $cfg) {
        if (!empty($cfg['file']) && !isset($file_to_route[$cfg['file']])) {
            $file_to_route[$cfg['file']] = ($slug === '') ? '/' : '/' . $slug . '/';
        }
    }
    ?>
    <div class="wrap">
        <h1>Pomaroli — Shortcodes &amp; Preview nas Redes Sociais</h1>
        <p class="description">
            Copie os shortcodes abaixo para usar em qualquer página do WordPress e edite o card social (WhatsApp, Facebook, LinkedIn).
            Campos em branco voltam ao padrão. Ao salvar, o cache do LiteSpeed é limpo — valide no
            <a href="https://developers.facebook.com/tools/debug/" target="_blank" rel="noopener">Sharing Debugger</a>.
        </p>
        <?php if ($updated): ?>
            <div class="notice notice-success is-dismissible"><p>Card social salvo e cache limpo.</p></div>
        <?php endif; ?>

        <div style="background:#fff;border:1px solid #dcdcde;border-radius:12px;padding:18px 20px;margin:16px 0 24px;max-width:960px;">
            <h2 style="margin:0 0 6px;font-size:16px;">Shortcodes disponíveis (clique para copiar)</h2>
            <p class="description" style="margin:0 0 14px;">
                Cole qualquer shortcode abaixo no editor de uma página do WordPress. As rotas automáticas já funcionam mesmo sem criar página.
            </p>
            <table class="widefat striped" style="border-radius:8px;overflow:hidden;">
                <thead>
                    <tr>
                        <th>Shortcode</th>
                        <th>Página / Descrição</th>
                        <th>Rota automática</th>
                        <th style="width:90px;">Ação</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td><code>[interage_onboarding_cursinho]</code></td>
                        <td><strong>Onboarding Interativo (5 etapas)</strong> — Cadastro de cursinhos</td>
                        <td><em>Somente via shortcode</em></td>
                        <td><button type="button" class="button button-small js-pm-copy" data-copy="[interage_onboarding_cursinho]">Copiar</button></td>
                    </tr>
                    <?php foreach ($pages as $key => $defaults):
                        $sc = '[pomaroli_lp pagina="' . $key . '"]';
                        $rt = isset($file_to_route[$defaults['file']]) ? $file_to_route[$defaults['file']] : '—';
                    ?>
                        <tr>
                            <td><code><?php echo esc_html($sc); ?></code></td>
                            <td><?php echo esc_html($defaults['title']); ?></td>
                            <td>
                                <?php if ($rt !== '—'): ?>
                                    <a href="<?php echo esc_url(home_url($rt)); ?>" target="_blank" rel="noopener"><code><?php echo esc_html($rt); ?></code></a>
                                <?php else: ?>
                                    <em>Somente via shortcode</em>
                                <?php endif; ?>
                            </td>
                            <td><button type="button" class="button button-small js-pm-copy" data-copy="<?php echo esc_attr($sc); ?>">Copiar</button></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
            <input type="hidden" name="action" value="pomaroli_save_lps_seo" />
            <?php wp_nonce_field('pomaroli_save_lps_seo', 'pomaroli_social_nonce'); ?>

            <?php foreach ($pages as $key => $defaults):
                $ov    = isset($overrides[$key]) ? $overrides[$key] : array();
                $title = isset($ov['title']) ? $ov['title'] : $defaults['title'];
                $desc  = isset($ov['description']) ? $ov['description'] : $defaults['description'];
                $img   = isset($ov['image']) ? $ov['image'] : $defaults['og_image'];
                $route = isset($file_to_route[$defaults['file']]) ? $file_to_route[$defaults['file']] : 'somente shortcode';
                $sc    = '[pomaroli_lp pagina="' . $key . '"]';
            ?>
                <div class="pomaroli-og-card" style="background:#fff;border:1px solid #dcdcde;border-radius:12px;padding:18px 20px;margin:16px 0;max-width:960px;">
                    <h2 style="margin:0 0 6px;font-size:15px;"><?php echo esc_html($defaults['title']); ?></h2>
                    <p style="margin:0 0 12px;color:#646970;font-size:12px;display:flex;flex-wrap:wrap;align-items:center;gap:8px;">
                        <span>Rota: <code><?php echo esc_html($route); ?></code></span>
                        <span>·</span>
                        <span>Shortcode: <code><?php echo esc_html($sc); ?></code></span>
                        <button type="button" class="button button-small js-pm-copy" data-copy="<?php echo esc_attr($sc); ?>">Copiar shortcode</button>
                    </p>

                    <table class="form-table" style="margin:0;">
                        <tr>
                            <th style="width:160px;"><label>Título do card</label></th>
                            <td>
                                <input type="text" class="widefat" maxlength="120"
                                    name="lp[<?php echo esc_attr($key); ?>][title]"
                                    value="<?php echo esc_attr($title); ?>" />
                            </td>
                        </tr>
                        <tr>
                            <th><label>Descrição</label></th>
                            <td>
                                <textarea class="widefat" rows="2" maxlength="300"
                                    name="lp[<?php echo esc_attr($key); ?>][description]"><?php echo esc_textarea($desc); ?></textarea>
                                <p class="description">Máx. ~200 caracteres ideais para o preview.</p>
                            </td>
                        </tr>
                        <tr>
                            <th><label>Imagem do card</label></th>
                            <td>
                                <input type="url" class="widefat og-image-input"
                                    name="lp[<?php echo esc_attr($key); ?>][image]"
                                    value="<?php echo esc_attr($img); ?>" placeholder="https://..." />
                                <p style="margin:8px 0 0;">
                                    <button type="button" class="button og-select-image">Escolher imagem</button>
                                    <span class="description">Ideal: 1200×630px (proporção 1.91:1).</span>
                                </p>
                                <img class="og-image-preview" src="<?php echo esc_url($img); ?>"
                                    alt="" style="display:block;margin-top:10px;max-width:300px;border-radius:8px;border:1px solid #dcdcde;" />
                            </td>
                        </tr>
                    </table>

                    <div class="pomaroli-og-live" style="margin-top:14px;border:1px solid #e4e4e7;border-radius:10px;overflow:hidden;max-width:520px;background:#f4f4f5;">
                        <div style="display:flex;gap:14px;padding:12px;background:#fff;border-bottom:1px solid #e4e4e7;">
                            <div class="og-live-img" style="width:64px;height:64px;flex:none;border-radius:6px;background:#e4e4e7 center/cover no-repeat;background-image:url('<?php echo esc_url($img); ?>');"></div>
                            <div style="min-width:0;">
                                <div class="og-live-title" style="font-weight:700;font-size:14px;color:#10120a;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;"><?php echo esc_html($title); ?></div>
                                <div class="og-live-desc" style="font-size:13px;color:#555;line-height:1.4;margin-top:3px;max-height:3.9em;overflow:hidden;"><?php echo esc_html($desc); ?></div>
                                <div style="font-size:12px;color:#888;margin-top:6px;text-transform:lowercase;">pomaroli.com.br</div>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>

            <p class="submit"><button type="submit" class="button button-primary button-hero">Salvar cards sociais</button></p>
        </form>
    </div>

    <script>
    (function () {
        function bindCard(card) {
            var input = card.querySelector('.og-image-input');
            var img = card.querySelector('.og-image-preview');
            var live = card.querySelector('.og-live-img');
            var title = card.querySelector('.og-live-title');
            var desc = card.querySelector('.og-live-desc');
            var titleInput = card.querySelector('input[type="text"]');
            var descInput = card.querySelector('textarea');

            if (input && img) {
                card.querySelector('.og-select-image').addEventListener('click', function (e) {
                    e.preventDefault();
                    var frame = wp.media({ title: 'Escolher imagem do card', multiple: false, library: { type: 'image' } });
                    frame.on('select', function () {
                        var url = frame.state().get('selection').first().toJSON().url;
                        input.value = url;
                        img.src = url;
                        img.style.display = 'block';
                        if (live) live.style.backgroundImage = "url('" + url + "')";
                    });
                    frame.open();
                });
                input.addEventListener('input', function () {
                    if (img) img.src = input.value;
                    if (live) live.style.backgroundImage = input.value ? "url('" + input.value + "')" : '';
                });
            }
            if (titleInput && title) {
                titleInput.addEventListener('input', function () { title.textContent = titleInput.value; });
            }
            if (descInput && desc) {
                descInput.addEventListener('input', function () { desc.textContent = descInput.value; });
            }
        }
        document.querySelectorAll('.pomaroli-og-card').forEach(bindCard);

        document.addEventListener('click', function (e) {
            var btn = e.target.closest('.js-pm-copy');
            if (!btn) return;
            var txt = btn.getAttribute('data-copy');
            if (!txt) return;
            var orig = btn.textContent;
            function done() {
                btn.textContent = 'Copiado!';
                setTimeout(function () { btn.textContent = orig; }, 1400);
            }
            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(txt).then(done);
            } else {
                var ta = document.createElement('textarea');
                ta.value = txt;
                document.body.appendChild(ta);
                ta.select();
                document.execCommand('copy');
                document.body.removeChild(ta);
                done();
            }
        });
    })();
    </script>
    <?php
}

/* ---------------------------------------------------------------------------
 * Meta box: posts e páginas comuns
 * ------------------------------------------------------------------------- */

add_action('add_meta_boxes', function () {
    foreach (array('post', 'page') as $post_type) {
        add_meta_box(
            'pomaroli_og_social',
            'Preview em Redes Sociais',
            'pomaroli_render_og_metabox',
            $post_type,
            'side',
            'default'
        );
    }
});

function pomaroli_render_og_metabox($post) {
    wp_nonce_field('pomaroli_save_og_meta', 'pomaroli_og_nonce');
    $og = pomaroli_get_social_meta($post->ID);
    $title = $og ? $og['title'] : '';
    $desc  = $og ? $og['description'] : '';
    $img   = $og ? $og['image'] : '';
    ?>
    <p class="description" style="margin-top:0;">
        Deixe em branco para usar o padrão (título/excerpt do post e imagem destacada).
    </p>

    <p>
        <label for="pomaroli_og_title"><strong>Título</strong></label>
        <input type="text" id="pomaroli_og_title" name="pomaroli_og_title" class="widefat"
            maxlength="120" value="<?php echo esc_attr($title); ?>" />
    </p>
    <p>
        <label for="pomaroli_og_description"><strong>Descrição</strong></label>
        <textarea id="pomaroli_og_description" name="pomaroli_og_description" class="widefat"
            rows="3" maxlength="300"><?php echo esc_textarea($desc); ?></textarea>
    </p>
    <p>
        <label for="pomaroli_og_image"><strong>Imagem</strong></label>
        <input type="url" id="pomaroli_og_image" name="pomaroli_og_image" class="widefat"
            value="<?php echo esc_attr($img); ?>" placeholder="https://..." />
        <button type="button" class="button og-select-image" style="margin-top:6px;">Escolher imagem</button>
        <img class="og-image-preview" src="<?php echo esc_url($img); ?>" alt=""
            style="display:<?php echo $img ? 'block' : 'none'; ?>;margin-top:8px;max-width:100%;border-radius:6px;" />
    </p>
    <?php
}

add_action('save_post', function ($post_id) {
    if (!isset($_POST['pomaroli_og_nonce']) || !wp_verify_nonce(sanitize_key($_POST['pomaroli_og_nonce']), 'pomaroli_save_og_meta')) {
        return;
    }
    if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
        return;
    }
    if (!current_user_can('edit_post', $post_id)) {
        return;
    }

    $title = isset($_POST['pomaroli_og_title']) ? sanitize_text_field(wp_unslash($_POST['pomaroli_og_title'])) : '';
    $desc  = isset($_POST['pomaroli_og_description']) ? sanitize_textarea_field(wp_unslash($_POST['pomaroli_og_description'])) : '';
    $img   = isset($_POST['pomaroli_og_image']) ? esc_url_raw(wp_unslash($_POST['pomaroli_og_image'])) : '';

    foreach (array('title' => $title, 'description' => $desc, 'image' => $img) as $field => $value) {
        $key = POMAROLI_OG_META_KEY[$field];
        if ($value !== '') {
            update_post_meta($post_id, $key, $value);
        } else {
            delete_post_meta($post_id, $key);
        }
    }
    pomaroli_purge_cache();
});

add_action('admin_footer-post.php', 'pomaroli_og_metabox_script');
add_action('admin_footer-post-new.php', 'pomaroli_og_metabox_script');
function pomaroli_og_metabox_script() {
    ?>
    <script>
    (function () {
        var wrap = document.getElementById('pomaroli_og_social');
        if (!wrap || typeof wp === 'undefined' || !wp.media) return;
        var input = document.getElementById('pomaroli_og_image');
        var img = wrap.querySelector('.og-image-preview');
        wrap.querySelector('.og-select-image').addEventListener('click', function (e) {
            e.preventDefault();
            var frame = wp.media({ title: 'Escolher imagem do card', multiple: false, library: { type: 'image' } });
            frame.on('select', function () {
                input.value = frame.state().get('selection').first().toJSON().url;
                img.src = input.value;
                img.style.display = 'block';
            });
            frame.open();
        });
        input.addEventListener('input', function () {
            img.src = input.value;
            img.style.display = input.value ? 'block' : 'none';
        });
    })();
    </script>
    <?php
}

/* ---------------------------------------------------------------------------
 * wp_head: og:* em páginas WP comuns (fora da engine de LPs)
 * ------------------------------------------------------------------------- */

add_action('wp_head', function () {
    if (is_admin() || is_feed() || is_404()) {
        return;
    }
    if (defined('WPSEO_VERSION') || class_exists('RankMath') || class_exists('AIOSEO')) {
        return;
    }

    $post_id = get_queried_object_id();
    $og = pomaroli_get_social_meta($post_id);
    if (!$og) {
        return;
    }

    $canonical = get_permalink($post_id);
    $fallback_title = $post_id ? get_the_title($post_id) : get_bloginfo('name');
    $fallback_desc  = $post_id ? wp_trim_words(wp_strip_all_tags(get_the_excerpt($post_id)), 30, '...') : get_bloginfo('description');
    $fallback_img   = $post_id ? get_the_post_thumbnail_url($post_id, 'large') : '';

    $title = $og['title'] !== '' ? $og['title'] : $fallback_title;
    $desc  = $og['description'] !== '' ? $og['description'] : $fallback_desc;
    $img   = $og['image'] !== '' ? $og['image'] : $fallback_img;

    $is_home = (is_front_page() || is_home());

    echo "\n<meta property=\"og:locale\" content=\"pt_BR\" />\n";
    echo '<meta property="og:type" content="' . (is_singular('post') ? 'article' : 'website') . "\" />\n";
    echo '<meta property="og:site_name" content="' . esc_attr(get_bloginfo('name')) . "\" />\n";
    if (!$is_home) {
        echo '<meta property="og:title" content="' . esc_attr($title) . "\" />\n";
        echo '<meta property="og:description" content="' . esc_attr($desc) . "\" />\n";
    }
    echo '<meta property="og:url" content="' . esc_url($canonical) . "\" />\n";
    if ($img) {
        echo '<meta property="og:image" content="' . esc_url($img) . "\" />\n";
    }
    echo '<meta name="twitter:card" content="summary_large_image" />' . "\n";
    if (!$is_home) {
        echo '<meta name="twitter:title" content="' . esc_attr($title) . "\" />\n";
        echo '<meta name="twitter:description" content="' . esc_attr($desc) . "\" />\n";
    }
    if ($img) {
        echo '<meta name="twitter:image" content="' . esc_url($img) . "\" />\n";
    }
}, 5);
