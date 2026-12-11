<?php
/**
 * Módulo de Conformidade Legal Pomaroli (LGPD, CDC, Decreto 7.962/2013)
 * - Dados oficiais da empresa (fonte única)
 * - Banner de consentimento de cookies + Google Consent Mode v2
 * - Faixa de rodapé legal (CNPJ, endereço, links obrigatórios)
 * - Aviso de privacidade automático em formulários
 * - Canal do Titular (formulário /lgpd/ -> AJAX -> e-mail + registro)
 * - Painel "Ferramentas -> Solicitações LGPD" no wp-admin
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Dados oficiais da empresa. Altere aqui e reflete em todo o site.
 */
function pomaroli_lps_company() {
    return [
        'fantasia' => 'Pomaroli',
        'titular'  => 'João Paulo Gomes',
        'tipo'     => 'MEI',
        'cnpj'     => '46.654.844/0001-90',
        'endereco' => 'Rua Minas Gerais, 272 — Governador Valadares/MG',
        'email'    => 'contato@pomaroli.com.br',
        'tel'      => '(33) 98460-7736',
        'wa'       => 'https://wa.me/5533984607736',
    ];
}

/**
 * Script de consentimento padrão (Google Consent Mode v2).
 * Deve ser inserido logo após <head>, ANTES de qualquer tag do Google.
 */
function pomaroli_lps_consent_head() {
    return <<<'HTML'
<script id="pomaroli-consent-default">
window.dataLayer = window.dataLayer || [];
function gtag(){dataLayer.push(arguments);}
(function(){
  var c = null;
  try { var m = document.cookie.match(/(?:^|;\s*)pomaroli_consent=([^;]*)/); c = m ? JSON.parse(decodeURIComponent(m[1])) : null; } catch(e) {}
  var stats = (c !== null) ? (c.stats === true) : false;
  gtag('consent', 'default', {
    ad_storage: 'denied',
    ad_user_data: 'denied',
    ad_personalization: 'denied',
    analytics_storage: stats ? 'granted' : 'denied',
    functionality_storage: 'granted',
    security_storage: 'granted',
    wait_for_update: 500
  });
})();
</script>
HTML;
}

/**
 * Faixa legal + banner de cookies + aviso nos formulários.
 * Inserido antes de </body>.
 *
 * @param bool $with_strip Exibe a faixa com CNPJ/endereço (as páginas legais já têm no rodapé).
 */
function pomaroli_lps_legal_footer($with_strip = true) {
    $e = pomaroli_lps_company();
    ob_start();
    ?>
<style id="pomaroli-legal-ui">
  .pm-legal-strip{background:#0d0f08;color:rgba(245,247,238,.62);font:400 12.5px/1.6 Inter,-apple-system,"Segoe UI",Roboto,sans-serif;padding:14px 0;margin:0;position:relative;z-index:5;border-top:1px solid rgba(255,255,255,.06)}
  .pm-legal-strip__in{max-width:1180px;margin:0 auto;padding:0 24px;display:flex;flex-wrap:wrap;gap:8px 24px;align-items:center;justify-content:space-between}
  .pm-legal-strip a{color:rgba(245,247,238,.82);text-decoration:none}
  .pm-legal-strip a:hover{color:#b9d806;text-decoration:underline}
  .pm-legal-strip nav{display:flex;flex-wrap:wrap;gap:6px 16px}
  .pm-ck{position:fixed;left:20px;bottom:20px;z-index:2147483000;width:min(420px,calc(100vw - 40px));background:#ffffff;color:#10120a;border:1px solid rgba(16,18,10,.12);border-radius:18px;box-shadow:0 24px 60px -12px rgba(16,18,10,.35);padding:20px;font:400 14px/1.55 Inter,-apple-system,"Segoe UI",Roboto,sans-serif;box-sizing:border-box}
  .pm-ck[hidden]{display:none!important}
  .pm-ck *{box-sizing:border-box}
  .pm-ck__t{font-weight:800;font-size:16px;margin:0 0 6px;color:#10120a}
  .pm-ck__d{margin:0 0 14px;color:#525646;font-size:13.5px}
  .pm-ck__d a{color:#596c00;font-weight:600;text-decoration:underline}
  .pm-ck__opts{display:grid;gap:10px;margin:0 0 14px;padding:12px;background:#f5f6f1;border-radius:12px}
  .pm-ck__opts[hidden]{display:none!important}
  .pm-ck__opt{display:flex;gap:10px;align-items:flex-start;font-size:13px;color:#10120a;cursor:pointer;margin:0}
  .pm-ck__opt input{width:17px;height:17px;margin:2px 0 0;flex-shrink:0;accent-color:#6e8600}
  .pm-ck__opt small{display:block;color:#8a8e7e;font-size:12px}
  .pm-ck__btns{display:grid;grid-template-columns:1fr 1fr;gap:8px}
  .pm-ck__btn{height:42px;border-radius:999px;font:700 13.5px/1 Inter,-apple-system,sans-serif;cursor:pointer;border:1.5px solid #10120a;background:#fff;color:#10120a;padding:0 12px;margin:0}
  .pm-ck__btn--pri{background:#b9d806;border-color:#b9d806;color:#0c0f02}
  .pm-ck__btn--link{grid-column:1 / -1;height:auto;border:0;background:none;text-decoration:underline;font-weight:600;color:#525646;padding:4px}
  .pm-privacy-note{font-size:12px!important;line-height:1.5!important;opacity:.78;margin:10px 0 0!important;color:inherit}
  .pm-privacy-note a{color:inherit!important;text-decoration:underline!important}
  @media (max-width:560px){.pm-ck{left:10px;right:10px;bottom:10px;width:auto}.pm-legal-strip__in{padding:0 16px}}
</style>
<?php if ($with_strip) : ?>
<div class="pm-legal-strip" role="contentinfo">
  <div class="pm-legal-strip__in">
    <span><?php echo esc_html($e['fantasia'] . ' · ' . $e['titular'] . ' — ' . $e['tipo'] . ' · CNPJ ' . $e['cnpj'] . ' · ' . $e['endereco']); ?> · <a href="mailto:<?php echo esc_attr($e['email']); ?>"><?php echo esc_html($e['email']); ?></a> · <a href="<?php echo esc_url($e['wa']); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html($e['tel']); ?></a></span>
    <nav aria-label="Links legais">
      <a href="/termos/">Termos de Uso</a>
      <a href="/privacidade/">Privacidade</a>
      <a href="/reembolso/">Reembolso</a>
      <a href="/cookies/">Cookies</a>
      <a href="/lgpd/">Seus dados (LGPD)</a>
      <a href="#" class="js-pm-cookie-prefs">Preferências de cookies</a>
    </nav>
  </div>
</div>
<?php else : ?>
<div style="text-align:center;padding:12px 0 20px;font:500 13px Inter,sans-serif;"><a href="#" class="js-pm-cookie-prefs" style="color:#596c00;text-decoration:underline;">Preferências de cookies</a></div>
<?php endif; ?>
<div class="pm-ck" id="pmCookie" role="dialog" aria-label="Preferências de cookies" hidden>
  <p class="pm-ck__t">Sua privacidade importa</p>
  <p class="pm-ck__d">Usamos cookies necessários para o site funcionar e, com a sua permissão, cookies de estatística para melhorar sua experiência. <a href="/cookies/">Saiba mais</a></p>
  <div class="pm-ck__opts" id="pmCkOpts" hidden>
    <label class="pm-ck__opt"><input type="checkbox" checked disabled /> <span>Necessários<small>Login, segurança e sua escolha de cookies. Sempre ativos.</small></span></label>
    <label class="pm-ck__opt"><input type="checkbox" id="pmCkAttr" checked /> <span>Atribuição de campanhas<small>Identifica de qual campanha ou afiliado você veio.</small></span></label>
    <label class="pm-ck__opt"><input type="checkbox" id="pmCkStats" /> <span>Estatística<small>Google Analytics, para medir audiência de forma agregada.</small></span></label>
  </div>
  <div class="pm-ck__btns">
    <button type="button" class="pm-ck__btn" data-ck="reject">Rejeitar opcionais</button>
    <button type="button" class="pm-ck__btn pm-ck__btn--pri" data-ck="accept">Aceitar todos</button>
    <button type="button" class="pm-ck__btn pm-ck__btn--link" data-ck="custom" id="pmCkCustom">Personalizar</button>
  </div>
</div>
<script id="pomaroli-legal-js">
(function(){
  var KEY = 'pomaroli_consent';
  var box = document.getElementById('pmCookie');
  var opts = document.getElementById('pmCkOpts');
  var customBtn = document.getElementById('pmCkCustom');
  var chkStats = document.getElementById('pmCkStats');
  var chkAttr = document.getElementById('pmCkAttr');
  if (!box) return;

  function onPomaroliDomain(){ return location.hostname.indexOf('pomaroli.com.br') !== -1; }
  function read(){
    try { var m = document.cookie.match(/(?:^|;\s*)pomaroli_consent=([^;]*)/); return m ? JSON.parse(decodeURIComponent(m[1])) : null; } catch(e) { return null; }
  }
  function expire(name){
    var base = name + '=; path=/; max-age=0';
    document.cookie = base;
    if (onPomaroliDomain()) { document.cookie = base + '; domain=.pomaroli.com.br'; document.cookie = base + '; domain=pomaroli.com.br'; }
  }
  function apply(v){
    if (typeof window.gtag === 'function') {
      window.gtag('consent', 'update', { analytics_storage: v.stats ? 'granted' : 'denied' });
    }
    if (!v.attr) { expire('interage_trk_origem'); }
    if (!v.stats) {
      document.cookie.split(';').forEach(function(p){
        var n = p.split('=')[0].trim();
        if (n.indexOf('_ga') === 0 || n === '_gid') expire(n);
      });
    }
  }
  function save(stats, attr){
    var v = { v: 1, stats: !!stats, attr: !!attr, ts: new Date().toISOString() };
    var c = KEY + '=' + encodeURIComponent(JSON.stringify(v)) + '; path=/; max-age=31536000; SameSite=Lax';
    if (onPomaroliDomain()) c += '; domain=.pomaroli.com.br';
    if (location.protocol === 'https:') c += '; Secure';
    document.cookie = c;
    apply(v);
    box.hidden = true;
  }
  function open(showOpts){
    var cur = read();
    if (cur) { chkStats.checked = cur.stats === true; chkAttr.checked = cur.attr !== false; }
    opts.hidden = !showOpts;
    customBtn.textContent = showOpts ? 'Salvar minhas escolhas' : 'Personalizar';
    box.hidden = false;
  }

  box.addEventListener('click', function(ev){
    var b = ev.target.closest('[data-ck]');
    if (!b) return;
    var a = b.getAttribute('data-ck');
    if (a === 'accept') save(true, true);
    else if (a === 'reject') save(false, false);
    else if (a === 'custom') {
      if (opts.hidden) open(true); else save(chkStats.checked, chkAttr.checked);
    }
  });

  document.addEventListener('click', function(ev){
    var l = ev.target.closest('.js-pm-cookie-prefs');
    if (!l) return;
    ev.preventDefault();
    open(true);
  });

  var current = read();
  if (current) { apply(current); } else { open(false); }

  // Aviso de privacidade automático em formulários que coletam e-mail ou telefone
  function addNotes(){
    document.querySelectorAll('form').forEach(function(f){
      if (f.id === 'pmLgpdForm' || f.querySelector('.pm-privacy-note')) return;
      if (!f.querySelector('input[type="email"], input[type="tel"]')) return;
      var p = document.createElement('p');
      p.className = 'pm-privacy-note';
      p.innerHTML = 'Ao enviar, você concorda com o uso dos seus dados conforme a <a href="/privacidade/" target="_blank" rel="noopener">Política de Privacidade</a>.';
      f.appendChild(p);
    });
  }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', addNotes); else addNotes();
})();
</script>
    <?php
    return ob_get_clean();
}

/**
 * Insere consentimento no <head> e a faixa legal/banner antes de </body> de um HTML completo.
 */
function pomaroli_lps_inject_legal($html, $with_strip = true) {
    $consent = pomaroli_lps_consent_head();
    if (preg_match('/<head(\s[^>]*)?>/i', $html)) {
        $html = preg_replace_callback('/<head(\s[^>]*)?>/i', function ($m) use ($consent) {
            return $m[0] . "\n" . $consent;
        }, $html, 1);
    }
    $footer = pomaroli_lps_legal_footer($with_strip);
    if (stripos($html, '</body>') !== false) {
        $pos  = strripos($html, '</body>');
        $html = substr($html, 0, $pos) . $footer . substr($html, $pos);
    } else {
        $html .= $footer;
    }
    return $html;
}

/* ==========================================================================
   CANAL DO TITULAR (LGPD) — recebimento via AJAX
   ========================================================================== */
add_action('wp_ajax_pomaroli_lgpd_request', 'pomaroli_lps_lgpd_request');
add_action('wp_ajax_nopriv_pomaroli_lgpd_request', 'pomaroli_lps_lgpd_request');

function pomaroli_lps_lgpd_request() {
    // Honeypot: robôs preenchem o campo oculto
    if (!empty($_POST['site'])) {
        wp_send_json_success(['protocolo' => 'LGPD-' . wp_date('Ymd') . '-OK']);
    }

    $ip     = isset($_SERVER['REMOTE_ADDR']) ? sanitize_text_field(wp_unslash($_SERVER['REMOTE_ADDR'])) : '';
    $rl_key = 'pmr_lgpd_rl_' . md5($ip);
    $count  = (int) get_transient($rl_key);
    if ($count >= 3) {
        wp_send_json_error(['message' => 'Muitas solicitações seguidas. Aguarde uma hora e tente novamente.'], 429);
    }
    set_transient($rl_key, $count + 1, HOUR_IN_SECONDS);

    $clean = function ($key, $max) {
        $v = isset($_POST[$key]) ? sanitize_text_field(wp_unslash($_POST[$key])) : '';
        $v = str_replace(['<', '>', '"'], '', $v);
        return function_exists('mb_substr') ? mb_substr($v, 0, $max) : substr($v, 0, $max);
    };

    $nome     = $clean('nome', 120);
    $email    = isset($_POST['email']) ? sanitize_email(wp_unslash($_POST['email'])) : '';
    $relacao  = $clean('relacao', 80);
    $tipo     = $clean('tipo', 120);
    $mensagem = isset($_POST['mensagem']) ? sanitize_textarea_field(wp_unslash($_POST['mensagem'])) : '';
    $mensagem = function_exists('mb_substr') ? mb_substr($mensagem, 0, 3000) : substr($mensagem, 0, 3000);
    $declaro  = !empty($_POST['declaro']);

    if ($nome === '' || !is_email($email) || $relacao === '' || $tipo === '' || !$declaro) {
        wp_send_json_error(['message' => 'Preencha corretamente todos os campos obrigatórios.'], 400);
    }

    $protocolo = 'LGPD-' . wp_date('Ymd') . '-' . strtoupper(wp_generate_password(5, false, false));
    $quando    = wp_date('d/m/Y H:i');

    $registro = [
        'protocolo' => $protocolo,
        'data'      => $quando,
        'nome'      => $nome,
        'email'     => $email,
        'relacao'   => $relacao,
        'tipo'      => $tipo,
        'mensagem'  => $mensagem,
        'ip'        => $ip,
        'status'    => 'aberta',
    ];

    $lista = get_option('pomaroli_lgpd_requests', []);
    if (!is_array($lista)) {
        $lista = [];
    }
    array_unshift($lista, $registro);
    $lista = array_slice($lista, 0, 1000);
    update_option('pomaroli_lgpd_requests', $lista, false);

    $e = pomaroli_lps_company();

    // Aviso interno
    $corpo = "Nova solicitação LGPD recebida pelo site.\n\n" .
        "Protocolo: {$protocolo}\nData: {$quando}\nNome: {$nome}\nE-mail: {$email}\n" .
        "Relação: {$relacao}\nPedido: {$tipo}\n\nDetalhes:\n{$mensagem}\n\n" .
        "Prazo de resposta: 15 dias.\nPainel: " . admin_url('tools.php?page=pomaroli-lgpd');
    wp_mail($e['email'], "[LGPD] {$tipo} — {$protocolo}", $corpo, ['Reply-To: ' . $nome . ' <' . $email . '>']);

    // Confirmação ao titular
    $conf = "Olá, {$nome}!\n\n" .
        "Recebemos sua solicitação sobre dados pessoais.\n\n" .
        "Protocolo: {$protocolo}\nPedido: {$tipo}\nData: {$quando}\n\n" .
        "Responderemos em até 15 dias por este e-mail. Se for necessário confirmar sua identidade, entraremos em contato por aqui.\n\n" .
        "Pomaroli — {$e['email']} — {$e['tel']}";
    wp_mail($email, "Recebemos sua solicitação LGPD — {$protocolo}", $conf, ['Reply-To: Pomaroli <' . $e['email'] . '>']);

    wp_send_json_success(['protocolo' => $protocolo]);
}

/* ==========================================================================
   PAINEL ADMIN: Ferramentas -> Solicitações LGPD
   ========================================================================== */
add_action('admin_menu', function () {
    add_management_page('Solicitações LGPD', 'Solicitações LGPD', 'manage_options', 'pomaroli-lgpd', 'pomaroli_lps_lgpd_admin_page');
});

add_action('admin_post_pomaroli_lgpd_status', function () {
    if (!current_user_can('manage_options')) {
        wp_die('Sem permissão.');
    }
    check_admin_referer('pomaroli_lgpd_status');
    $prot  = isset($_POST['protocolo']) ? sanitize_text_field(wp_unslash($_POST['protocolo'])) : '';
    $novo  = (isset($_POST['status']) && $_POST['status'] === 'respondida') ? 'respondida' : 'aberta';
    $lista = get_option('pomaroli_lgpd_requests', []);
    if (is_array($lista)) {
        foreach ($lista as $i => $r) {
            if (isset($r['protocolo']) && $r['protocolo'] === $prot) {
                $lista[$i]['status'] = $novo;
                $lista[$i]['respondida_em'] = $novo === 'respondida' ? wp_date('d/m/Y H:i') : '';
            }
        }
        update_option('pomaroli_lgpd_requests', $lista, false);
    }
    wp_safe_redirect(admin_url('tools.php?page=pomaroli-lgpd'));
    exit;
});

function pomaroli_lps_lgpd_admin_page() {
    if (!current_user_can('manage_options')) {
        return;
    }
    $lista = get_option('pomaroli_lgpd_requests', []);
    if (!is_array($lista)) {
        $lista = [];
    }
    echo '<div class="wrap"><h1>Solicitações LGPD</h1>';
    echo '<p>Pedidos enviados pelo formulário <a href="' . esc_url(home_url('/lgpd/')) . '" target="_blank">/lgpd/</a>. Prazo legal de resposta: <strong>15 dias</strong>. Responda pelo e-mail do titular.</p>';
    if (empty($lista)) {
        echo '<p><em>Nenhuma solicitação recebida até agora.</em></p></div>';
        return;
    }
    echo '<table class="widefat striped"><thead><tr><th>Data</th><th>Protocolo</th><th>Titular</th><th>Relação</th><th>Pedido</th><th>Detalhes</th><th>Status</th></tr></thead><tbody>';
    foreach ($lista as $r) {
        $status = isset($r['status']) ? $r['status'] : 'aberta';
        $prox   = $status === 'respondida' ? 'aberta' : 'respondida';
        echo '<tr>';
        echo '<td>' . esc_html($r['data'] ?? '') . '</td>';
        echo '<td><code>' . esc_html($r['protocolo'] ?? '') . '</code></td>';
        echo '<td>' . esc_html($r['nome'] ?? '') . '<br><a href="mailto:' . esc_attr($r['email'] ?? '') . '?subject=' . rawurlencode('Sua solicitação LGPD ' . ($r['protocolo'] ?? '')) . '">' . esc_html($r['email'] ?? '') . '</a></td>';
        echo '<td>' . esc_html($r['relacao'] ?? '') . '</td>';
        echo '<td>' . esc_html($r['tipo'] ?? '') . '</td>';
        echo '<td style="max-width:320px;white-space:pre-wrap;">' . esc_html($r['mensagem'] ?? '') . '</td>';
        echo '<td><strong style="color:' . ($status === 'respondida' ? '#16a34a' : '#b45309') . '">' . esc_html(ucfirst($status)) . '</strong>';
        if (!empty($r['respondida_em'])) {
            echo '<br><small>' . esc_html($r['respondida_em']) . '</small>';
        }
        echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '" style="margin-top:6px;">';
        wp_nonce_field('pomaroli_lgpd_status');
        echo '<input type="hidden" name="action" value="pomaroli_lgpd_status">';
        echo '<input type="hidden" name="protocolo" value="' . esc_attr($r['protocolo'] ?? '') . '">';
        echo '<input type="hidden" name="status" value="' . esc_attr($prox) . '">';
        echo '<button class="button button-small">' . ($prox === 'respondida' ? 'Marcar como respondida' : 'Reabrir') . '</button>';
        echo '</form></td>';
        echo '</tr>';
    }
    echo '</tbody></table></div>';
}
