<?php
/**
 * Plugin Name: Interage - Onboarding e Apresentação do Cursinho (Landing)
 * Plugin URI: https://pomaroli.com.br
 * Description: Micro-plugin unificado Pomaroli: Onboarding interativo em 5 etapas para Donos de Cursinho + Engine de LPs ultra-rápidas ([pomaroli_lp]), SEO, GEO (/llms.txt) e Blog SSR.
 * Version: 1.2.10
 * Author: Pomaroli & Antigravity
 * License: GPL2
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

if ( ! defined( 'INTERAGE_ONBOARDING_LANDING_VERSION' ) ) {
    define( 'INTERAGE_ONBOARDING_LANDING_VERSION', '1.2.10' );
}

class Interage_Onboarding_Landing_Plugin {

    private static $instance = null;

    const ONBOARDING_SHARED_SECRET = 'pmr_onb_9f4c2a8e71b3d605a9e2c4f81d7b3a60e5c9';
    const DEFAULT_API_URL          = 'https://questoes.pomaroli.com.br/wp-json/interage/v1/onboarding-gestor';

    public static function get_instance() {
        if ( null === self::$instance ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    public function __construct() {
        add_shortcode( 'interage_onboarding_cursinho', array( $this, 'render_shortcode' ) );
        add_shortcode( 'pomaroli_onboarding_cursinho', array( $this, 'render_shortcode' ) );
        add_shortcode( 'interage_apresentacao_cursinho', array( $this, 'render_shortcode' ) );
        add_action( 'wp_ajax_interage_cadastrar_gestor_onboarding', array( $this, 'ajax_proxy_cadastrar_gestor' ) );
        add_action( 'wp_ajax_nopriv_interage_cadastrar_gestor_onboarding', array( $this, 'ajax_proxy_cadastrar_gestor' ) );
    }

    /**
     * Proxy seguro (server-to-server) que valida o nonce local e envia o segredo compartilhado para questoes.pomaroli.com.br
     */
    public function ajax_proxy_cadastrar_gestor() {
        if ( ! check_ajax_referer( 'interage_onboarding_nonce', 'nonce', false ) ) {
            wp_send_json_error( array( 'message' => 'Sessão expirada. Recarregue a página e tente novamente.' ), 403 );
        }

        $ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : 'unknown';
        $rl_key = 'pmr_onb_proxy_rl_' . md5( $ip );
        $rl_count = intval( get_transient( $rl_key ) );
        if ( $rl_count >= 5 ) {
            wp_send_json_error( array( 'message' => 'Muitas tentativas em sequência. Aguarde alguns minutos e tente novamente.' ), 429 );
        }
        set_transient( $rl_key, $rl_count + 1, 900 );

        $payload = array(
            'nome_cursinho' => isset( $_POST['nome_cursinho'] ) ? sanitize_text_field( wp_unslash( $_POST['nome_cursinho'] ) ) : '',
            'subdominio'    => isset( $_POST['subdominio'] ) ? sanitize_title( wp_unslash( $_POST['subdominio'] ) ) : '',
            'gestor_nome'   => isset( $_POST['gestor_nome'] ) ? sanitize_text_field( wp_unslash( $_POST['gestor_nome'] ) ) : '',
            'email'         => isset( $_POST['email'] ) ? sanitize_email( wp_unslash( $_POST['email'] ) ) : '',
            'telefone'      => isset( $_POST['telefone'] ) ? sanitize_text_field( wp_unslash( $_POST['telefone'] ) ) : '',
            'senha'         => isset( $_POST['senha'] ) ? (string) wp_unslash( $_POST['senha'] ) : '',
            'qtd_alunos'    => isset( $_POST['qtd_alunos'] ) ? sanitize_text_field( wp_unslash( $_POST['qtd_alunos'] ) ) : '50 a 150 alunos',
        );

        $secret = ( defined( 'INTERAGE_ONBOARDING_SECRET' ) && INTERAGE_ONBOARDING_SECRET !== '' )
            ? (string) INTERAGE_ONBOARDING_SECRET
            : self::ONBOARDING_SHARED_SECRET;

        $api_url = (string) get_option( 'interage_onboarding_api_url', self::DEFAULT_API_URL );
        if ( empty( $api_url ) ) {
            $api_url = self::DEFAULT_API_URL;
        }

        $response = wp_remote_post(
            $api_url,
            array(
                'timeout' => 30,
                'headers' => array(
                    'Content-Type'                 => 'application/json; charset=utf-8',
                    'X-Interage-Onboarding-Secret' => $secret,
                ),
                'body'    => wp_json_encode( $payload ),
            )
        );

        if ( is_wp_error( $response ) ) {
            wp_send_json_error( array( 'message' => 'Não foi possível conectar com a plataforma no momento. Tente novamente.' ), 502 );
        }

        $code = wp_remote_retrieve_response_code( $response );
        $body = json_decode( wp_remote_retrieve_body( $response ), true );

        if ( is_array( $body ) && ! empty( $body['success'] ) ) {
            wp_send_json_success( isset( $body['data'] ) ? $body['data'] : array( 'message' => 'Conta criada com sucesso!' ) );
        }

        $err_msg = ( is_array( $body ) && ! empty( $body['data']['message'] ) )
            ? $body['data']['message']
            : 'Erro ao processar seu cadastro na plataforma.';
        wp_send_json_error( array( 'message' => $err_msg ), $code >= 400 ? $code : 400 );
    }

public function render_shortcode( $atts = array() ) {
        $atts = shortcode_atts(
            array(
                'titulo'       => 'Sua Própria Plataforma de Questões White Label',
                'subtitulo'    => 'Apresentação Interativa e Credenciamento para Donos de Cursinho',
                'cor_primaria' => '#a3e635',
                'api_url'      => 'https://questoes.pomaroli.com.br/wp-json/interage/v1/onboarding-gestor',
            ),
            $atts,
            'interage_onboarding_cursinho'
        );

        $nonce = wp_create_nonce( 'interage_onboarding_nonce' );
        $ajax_url = admin_url( 'admin-ajax.php' );
        $widget_id = 'pomaroli-onb-' . wp_generate_password( 8, false );

        ob_start();
        ?>
        <div class="pomaroli-onb-fullscreen-wrap" id="<?php echo esc_attr( $widget_id ); ?>">
            <style>
                @import url('https://fonts.googleapis.com/css2?family=Newsreader:ital,opsz,wght@0,6..72,400;0,6..72,500;0,6..72,600;1,6..72,400&family=JetBrains+Mono:wght@400;500&family=Outfit:wght@300;400;500;600&display=swap');

                /* ==========================================================================
                   1. TOKENS DA DIREÇÃO EDITORIAL / PRODUTO CONFIDENTE (LINEAR / STRIPE PRESS)
                   ========================================================================== */
                :root {
                    --onb-bg-base: #0A0C12;
                    --onb-bg-surface-1: #10131D;
                    --onb-bg-surface-2: #151926;
                    --onb-bg-surface-elevated: #1B2030;
                    --onb-border-subtle: rgba(255, 255, 255, 0.05);
                    --onb-border-default: rgba(255, 255, 255, 0.08);
                    --onb-border-strong: rgba(255, 255, 255, 0.14);
                    --onb-text-headline: #FAF8F5; /* Off-white editorial humanizado */
                    --onb-text-body: #C9D2DE;
                    --onb-text-muted: #8B93A7; /* Contraste elevado garantindo padrão AA */
                    --onb-text-faint: #64748B;
                    --onb-primary: <?php echo esc_attr( $atts['cor_primaria'] ); ?>;
                    --mock-brand: #c084fc; /* Variável independente da marca exibida no mockup (Academia Jurídica default) */
                    --mock-success: #4ade80; /* Verde de sucesso suave e dessaturado interno ao mockup */
                    --onb-font-serif: 'Newsreader', Georgia, serif;
                    --onb-font-sans: 'Outfit', -apple-system, BlinkMacSystemFont, sans-serif;
                    --onb-font-mono: 'JetBrains Mono', monospace;
                    --onb-radius-sm: 6px;
                    --onb-radius-md: 10px;
                    --onb-radius-btn: 11px; /* Raio editorial 10-12px sem cara de pílula */
                    --onb-radius-lg: 14px;
                    --onb-ease-out: cubic-bezier(0.16, 1, 0.3, 1);
                    --onb-ease-spring: cubic-bezier(0.34, 1.56, 0.64, 1);
                }

                html.pomaroli-onb-active,
                body.pomaroli-onb-active {
                    margin: 0 !important;
                    padding: 0 !important;
                    width: 100vw !important;
                    height: 100% !important;
                    height: 100dvh !important;
                    overflow-x: hidden !important;
                    overflow-y: hidden !important;
                    background: var(--onb-bg-base) !important;
                }

                #<?php echo esc_attr( $widget_id ); ?>.pomaroli-onb-fullscreen-wrap {
                    --onb-primary: <?php echo esc_attr( $atts['cor_primaria'] ); ?>;
                    --mock-brand: #c084fc;
                    --mock-success: #4ade80;
                    position: fixed !important;
                    inset: 0 !important;
                    width: 100vw !important;
                    max-width: 100vw !important;
                    height: 100vh !important;
                    height: 100dvh !important;
                    z-index: 99999999 !important;
                    margin: 0 !important;
                    padding: 0 !important;
                    display: flex !important;
                    flex-direction: row !important;
                    background: var(--onb-bg-base) !important;
                    box-sizing: border-box !important;
                    overflow: hidden !important;
                    font-family: var(--onb-font-sans) !important;
                    color: var(--onb-text-body) !important;
                    -webkit-font-smoothing: antialiased;
                    -moz-osx-font-smoothing: grayscale;
                }

                /* Textura sutil de micro-grão orgânico cinematográfico */
                #<?php echo esc_attr( $widget_id ); ?>.pomaroli-onb-fullscreen-wrap::before {
                    content: '' !important;
                    position: absolute !important;
                    inset: 0 !important;
                    width: 100% !important;
                    height: 100% !important;
                    background-image: url("data:image/svg+xml,%3Csvg viewBox='0 0 200 200' xmlns='http://www.w3.org/2000/svg'%3E%3Cfilter id='noiseFilter'%3E%3CfeTurbulence type='fractalNoise' baseFrequency='0.8' numOctaves='3' stitchTiles='stitch'/%3E%3C/filter%3E%3Crect width='100%25' height='100%25' filter='url(%23noiseFilter)' opacity='0.022'/%3E%3C/svg%3E") !important;
                    pointer-events: none !important;
                    z-index: 1 !important;
                }

                #<?php echo esc_attr( $widget_id ); ?>.pomaroli-onb-fullscreen-wrap *,
                #<?php echo esc_attr( $widget_id ); ?>.pomaroli-onb-fullscreen-wrap *::before,
                #<?php echo esc_attr( $widget_id ); ?>.pomaroli-onb-fullscreen-wrap *::after {
                    box-sizing: border-box !important;
                }

                /* ==========================================================================
                   2. COLUNA ESQUERDA: MOCKUP PROTAGONISTA CENTRALIZADO COM SANGRIA SEGURA
                   ========================================================================== */
                #<?php echo esc_attr( $widget_id ); ?> .pomaroli-onb-left-col {
                    width: 54% !important;
                    flex: 0 0 54% !important;
                    max-width: 54% !important;
                    height: 100vh !important;
                    height: 100dvh !important;
                    /* Brilho radial muito suave (≤ 8%) baseado em --mock-brand e fundo base */
                    background: radial-gradient(circle at 45% 48%, color-mix(in srgb, var(--mock-brand) 7%, transparent) 0%, transparent 68%),
                                var(--onb-bg-base) !important;
                    /* Linha divisória de 1px com leve gradiente entre as colunas */
                    border-right: 1px solid rgba(255, 255, 255, 0.08) !important;
                    border-image: linear-gradient(180deg, rgba(255,255,255,0.02) 0%, rgba(255,255,255,0.12) 50%, rgba(255,255,255,0.02) 100%) 1 !important;
                    display: flex !important;
                    flex-direction: column !important;
                    align-items: center !important;
                    justify-content: center !important;
                    padding: clamp(20px, 2.8vh, 36px) clamp(20px, 2.5vw, 32px) !important;
                    position: relative !important;
                    overflow: hidden !important;
                    user-select: none !important;
                    perspective: 1200px !important;
                    z-index: 2 !important;
                }

                /* Stage do Mockup com escala ampla (100% da coluna útil), sem cortar o topo/esquerda */
                .pomaroli-illustration-stage {
                    position: relative !important;
                    z-index: 2 !important;
                    width: 100% !important;
                    max-width: 680px !important;
                    height: 100% !important;
                    max-height: 520px !important;
                    transform: rotateY(1.2deg) translateY(0);
                    display: none;
                }
                .pomaroli-illustration-stage.active {
                    display: flex !important;
                    flex-direction: column !important;
                    animation: onbMockupSlideIn 0.45s var(--onb-ease-out) forwards;
                }

                @keyframes onbMockupSlideIn {
                    from {
                        opacity: 0;
                        transform: rotateY(2deg) translateY(12px) scale(0.985);
                    }
                    to {
                        opacity: 1;
                        transform: rotateY(1.2deg) translateY(0) scale(1);
                    }
                }

                /* Janela Mockup SaaS: Altura Fixa/Mínima Única (480px) sem salto entre etapas */
                .pomaroli-mockup-window {
                    background: #11141F !important;
                    border-radius: 14px !important;
                    border: 1px solid rgba(255, 255, 255, 0.09) !important;
                    border-top: 1px solid rgba(255, 255, 255, 0.22) !important; /* Mais clara no topo */
                    box-shadow: 0 30px 70px -20px rgba(0, 0, 0, 0.9), 
                                0 0 0 1px rgba(0, 0, 0, 0.4) inset !important;
                    overflow: hidden !important;
                    display: flex !important;
                    flex-direction: column !important;
                    position: relative !important;
                    height: 100% !important;
                    min-height: 470px !important; /* Altura padronizada estável para preencher a janela */
                }

                /* Barra superior do Mockup (Address Bar Unificada) */
                .pomaroli-mockup-titlebar {
                    background: #0E111A !important;
                    padding: 10px 16px !important;
                    display: flex !important;
                    align-items: center !important;
                    gap: 12px !important;
                    border-bottom: 1px solid var(--onb-border-subtle) !important;
                    position: relative;
                    flex-shrink: 0 !important;
                }
                .pomaroli-mockup-dots {
                    display: flex !important;
                    gap: 6px !important;
                    flex-shrink: 0;
                }
                .pomaroli-mockup-dot {
                    width: 9px !important;
                    height: 9px !important;
                    border-radius: 50% !important;
                }
                .pomaroli-mockup-dot.red { background: #ef4444 !important; opacity: 0.85; }
                .pomaroli-mockup-dot.yellow { background: #eab308 !important; opacity: 0.85; }
                .pomaroli-mockup-dot.green { background: #22c55e !important; opacity: 0.85; }

                /* Barra de Endereço Unificada: Ícone SVG à esquerda, texto alinhado com gap pequeno, sem space-between */
                .pomaroli-mockup-address {
                    flex: 1 !important;
                    background: #151926 !important;
                    border: 1px solid var(--onb-border-subtle) !important;
                    border-radius: var(--onb-radius-sm) !important;
                    padding: 5px 12px !important;
                    font-size: 11.5px !important;
                    font-family: var(--onb-font-mono) !important;
                    color: var(--onb-text-muted) !important;
                    display: flex !important;
                    align-items: center !important;
                    justify-content: flex-start !important;
                    gap: 8px !important;
                    letter-spacing: -0.2px !important;
                    position: relative;
                    transition: border-color 0.25s ease, box-shadow 0.25s ease;
                }
                .pomaroli-mockup-address .url-icon {
                    display: inline-flex;
                    align-items: center;
                    color: var(--onb-text-faint);
                    flex-shrink: 0;
                }
                .pomaroli-mockup-address .url-text {
                    white-space: nowrap;
                    overflow: hidden;
                    text-overflow: ellipsis;
                }
                .pomaroli-mockup-address strong {
                    color: var(--onb-text-headline) !important;
                    font-weight: 500 !important;
                }
                .mockup-guide-tag {
                    font-size: 11px;
                    font-family: var(--onb-font-mono);
                    color: var(--onb-text-faint);
                    background: rgba(255, 255, 255, 0.05);
                    padding: 2px 7px;
                    border-radius: 4px;
                    text-transform: uppercase;
                    letter-spacing: 0.3px;
                    opacity: 0;
                    margin-left: auto;
                    transform: translateY(-2px);
                    transition: all 0.25s ease;
                    white-space: nowrap;
                }
                .highlight-active .mockup-guide-tag {
                    opacity: 1;
                    transform: translateY(0);
                    color: var(--onb-primary);
                    background: color-mix(in srgb, var(--onb-primary) 14%, transparent);
                }

                /* Realce da URL: Anel de 1px na cor primária a ~70% de opacidade e glow interno muito sutil */
                .pomaroli-mockup-address.highlight-active {
                    border-color: color-mix(in srgb, var(--onb-primary) 70%, transparent) !important;
                    box-shadow: 0 0 0 1px color-mix(in srgb, var(--onb-primary) 70%, transparent),
                                inset 0 0 8px color-mix(in srgb, var(--onb-primary) 14%, transparent) !important;
                }
                /* Realces nos elementos de cada benefício: Anel de 1px na --mock-brand em todas as etapas */
                .mockup-highlightable {
                    transition: border-color 0.25s ease, box-shadow 0.25s ease, background 0.25s ease !important;
                }
                .mockup-highlightable.highlight-active {
                    border-color: color-mix(in srgb, var(--mock-brand) 75%, transparent) !important;
                    box-shadow: 0 0 0 1px color-mix(in srgb, var(--mock-brand) 70%, transparent),
                                0 4px 18px rgba(0,0,0,0.4) !important;
                }

                /* Janela Preenchida: Flex column com gap fixo de 12-14px e rodapé ancorado embaixo */
                .pomaroli-mockup-body {
                    padding: 16px 18px !important;
                    background: linear-gradient(180deg, #11141F 0%, #0C0F17 100%) !important;
                    display: flex !important;
                    flex-direction: column !important;
                    gap: 12px !important;
                    position: relative;
                    flex: 1 1 auto !important;
                    min-height: 0 !important;
                }
                .mockup-body-main-content {
                    flex: 1 1 auto !important;
                    display: flex !important;
                    flex-direction: column !important;
                    justify-content: flex-start !important;
                    gap: 12px !important;
                    min-height: 0 !important;
                }

                /* Header da Plataforma com a Marca Própria (Unificado e sem Colisão) */
                .mockup-header-preview {
                    display: flex;
                    align-items: center;
                    justify-content: space-between;
                    background: var(--onb-bg-surface-2);
                    border: 1px solid var(--onb-border-subtle);
                    border-radius: var(--onb-radius-sm);
                    padding: 8px 14px;
                    transition: all 0.3s ease;
                    position: relative;
                    flex-shrink: 0;
                    gap: 10px;
                }
                .mockup-header-brand {
                    display: flex;
                    align-items: center;
                    gap: 10px;
                    min-width: 0;
                    flex: 1 1 auto;
                }
                .mockup-logo-icon {
                    width: 28px;
                    height: 28px;
                    border-radius: 6px;
                    background: var(--mock-brand);
                    color: #fff;
                    display: flex;
                    align-items: center;
                    justify-content: center;
                    font-weight: 700;
                    font-size: 13px;
                    transition: background 0.35s ease;
                    flex-shrink: 0;
                }
                .mockup-brand-title {
                    font-size: 12px;
                    font-weight: 600;
                    color: var(--onb-text-headline);
                    letter-spacing: -0.1px;
                    white-space: nowrap;
                    overflow: hidden;
                    text-overflow: ellipsis;
                }
                .mockup-brand-sub {
                    font-size: 11px;
                    color: var(--onb-text-muted);
                    white-space: nowrap;
                    overflow: hidden;
                    text-overflow: ellipsis;
                    max-width: 175px;
                }
                .mockup-nav-pills {
                    display: flex;
                    gap: 5px;
                    flex-shrink: 0;
                }
                .mockup-nav-pill {
                    padding: 4px 8px;
                    border-radius: var(--onb-radius-sm);
                    font-size: 11px;
                    color: var(--onb-text-muted);
                    background: rgba(255, 255, 255, 0.03);
                    border: 1px solid var(--onb-border-subtle);
                    transition: border-color 0.3s ease, color 0.3s ease;
                    white-space: nowrap;
                }
                .mockup-nav-pill.active {
                    color: var(--onb-text-headline);
                    background: rgba(255, 255, 255, 0.08);
                    font-weight: 500;
                    border-color: color-mix(in srgb, var(--mock-brand) 60%, rgba(255,255,255,0.15));
                }

                /* Grid Denso de Blocos Preenchidos: Questão Real + Painel Lateral */
                .mockup-dense-grid {
                    display: grid;
                    grid-template-columns: 1fr 200px;
                    gap: 10px;
                    flex: 1 1 auto;
                    min-height: 0;
                }
                .mockup-question-box {
                    background: var(--onb-bg-surface-2);
                    border: 1px solid var(--onb-border-subtle);
                    border-radius: var(--onb-radius-sm);
                    padding: 12px 14px;
                    display: flex;
                    flex-direction: column;
                    justify-content: space-between;
                }
                .mockup-side-stats {
                    background: var(--onb-bg-surface-2);
                    border: 1px solid var(--onb-border-subtle);
                    border-radius: var(--onb-radius-sm);
                    padding: 12px;
                    display: flex;
                    flex-direction: column;
                    justify-content: space-between;
                }
                .mockup-q-meta {
                    display: flex;
                    align-items: center;
                    gap: 8px;
                    font-size: 11px;
                    font-family: var(--onb-font-mono);
                    color: var(--onb-text-muted);
                    margin-bottom: 7px;
                }
                .mockup-q-meta span.tag {
                    padding: 2px 6px;
                    border-radius: 3px;
                    background: rgba(255, 255, 255, 0.06);
                    color: var(--onb-text-headline);
                    font-weight: 500;
                }
                .mockup-q-enunciado {
                    font-size: 12px;
                    color: var(--onb-text-headline);
                    line-height: 1.45;
                    margin-bottom: 8px;
                }
                .mockup-q-alt {
                    background: var(--onb-bg-surface-1);
                    border: 1px solid var(--onb-border-subtle);
                    border-radius: 5px;
                    padding: 6px 10px;
                    font-size: 11.5px;
                    color: var(--onb-text-body);
                    display: flex;
                    align-items: center;
                    gap: 8px;
                    margin-bottom: 4px;
                    transition: border-color 0.3s ease, background 0.3s ease;
                }
                .mockup-q-alt.correct {
                    border-color: color-mix(in srgb, var(--mock-brand) 45%, transparent);
                    background: color-mix(in srgb, var(--mock-brand) 8%, transparent);
                    color: var(--onb-text-headline);
                }
                .mockup-q-alt span.letter {
                    width: 18px;
                    height: 18px;
                    border-radius: 3px;
                    background: #202435;
                    display: flex;
                    align-items: center;
                    justify-content: center;
                    font-size: 11px;
                    font-weight: 600;
                    color: var(--onb-text-muted);
                    transition: background 0.3s ease;
                    flex-shrink: 0;
                }
                .mockup-q-alt.correct span.letter {
                    background: var(--mock-brand);
                    color: #fff;
                }

                /* Faixa de Fechamento (Strip de Rodapé) Ancorada Embaixo */
                .mockup-footer-dense-strip {
                    display: flex;
                    align-items: center;
                    justify-content: space-between;
                    background: rgba(255, 255, 255, 0.02);
                    border: 1px solid var(--onb-border-subtle);
                    border-radius: var(--onb-radius-sm);
                    padding: 8px 14px;
                    font-size: 11px;
                    color: var(--onb-text-muted);
                    margin-top: auto !important; /* Ancorada no rodapé sem deixar vácuo */
                    flex-shrink: 0;
                }
                .mockup-footer-dense-strip strong {
                    color: var(--onb-text-headline);
                    font-family: var(--onb-font-mono);
                }

                /* ==========================================================================
                   ETAPA 2 (FINANCEIRO): Número herói serifado + comparativo + barras
                   ========================================================================== */
                .mockup-finance-hero {
                    background: var(--onb-bg-surface-2);
                    border: 1px solid var(--onb-border-subtle);
                    border-radius: var(--onb-radius-sm);
                    padding: 14px 16px;
                    text-align: center;
                    display: flex;
                    flex-direction: column;
                    align-items: center;
                    justify-content: center;
                    gap: 4px;
                    flex: 1 1 auto;
                }
                .mockup-finance-hero-num {
                    font-family: var(--onb-font-serif);
                    font-size: 48px;
                    font-weight: 400;
                    color: var(--onb-text-headline);
                    line-height: 1;
                    letter-spacing: -0.02em;
                }
                .mockup-finance-hero-sub {
                    font-family: var(--onb-font-mono);
                    font-size: 11px;
                    color: var(--onb-text-muted);
                    text-transform: uppercase;
                    letter-spacing: 0.5px;
                }
                .mockup-finance-compare-box {
                    display: flex;
                    flex-direction: column;
                    gap: 8px;
                    flex-shrink: 0;
                }
                .mockup-compare-row {
                    display: flex;
                    align-items: center;
                    justify-content: space-between;
                    background: var(--onb-bg-surface-2);
                    border: 1px solid var(--onb-border-subtle);
                    border-radius: 6px;
                    padding: 9px 13px;
                    font-size: 11.5px;
                }
                .mockup-compare-row.competitor {
                    border-color: rgba(248, 113, 113, 0.2);
                    background: rgba(248, 113, 113, 0.03);
                }
                .mockup-compare-row.retained {
                    border-color: color-mix(in srgb, var(--mock-brand) 30%, rgba(255,255,255,0.1));
                    background: color-mix(in srgb, var(--mock-brand) 5%, rgba(255,255,255,0.02));
                }
                .mockup-price-struck {
                    text-decoration: line-through;
                    color: #f87171;
                    font-family: var(--onb-font-mono);
                    font-weight: 500;
                    font-size: 11.5px;
                }
                .mockup-price-retained {
                    color: var(--mock-brand);
                    font-family: var(--onb-font-mono);
                    font-weight: 600;
                    font-size: 11.5px;
                }

                /* ==========================================================================
                   ETAPA 3 (TUTOR IA + APP): Balões refinados + Overlay sem colisão (12px)
                   ========================================================================== */
                .mockup-chat-container {
                    display: flex;
                    flex-direction: column;
                    gap: 8px;
                    flex: 1 1 auto;
                    min-height: 0;
                    justify-content: center;
                }
                /* Pergunta do aluno à direita (superfície neutra) */
                .mockup-chat-bubble-user {
                    align-self: flex-end;
                    max-width: 80%;
                    background: var(--onb-bg-surface-2);
                    border: 1px solid var(--onb-border-default);
                    border-radius: 10px 10px 2px 10px;
                    padding: 8px 12px;
                    font-size: 11.5px;
                    color: var(--onb-text-headline);
                    line-height: 1.4;
                }
                .mockup-chat-bubble-user-meta {
                    font-size: 11px;
                    font-family: var(--onb-font-mono);
                    color: var(--onb-text-faint);
                    margin-bottom: 2px;
                }
                /* Resposta da IA à esquerda com avatar e rótulo */
                .mockup-chat-bubble-ai {
                    align-self: flex-start;
                    max-width: 82%;
                    background: rgba(255, 255, 255, 0.03);
                    border: 1px solid color-mix(in srgb, var(--mock-brand) 25%, var(--onb-border-default));
                    border-radius: 10px 10px 10px 2px;
                    padding: 8px 12px;
                    font-size: 11.5px;
                    line-height: 1.4;
                }
                .mockup-chat-ai-header {
                    display: flex;
                    align-items: center;
                    gap: 6px;
                    font-size: 11.5px;
                    font-weight: 500;
                    color: var(--mock-brand);
                    margin-bottom: 4px;
                }

                /* Overlay Card de App Mobile: Ancorado no canto inferior direito 12px acima da barra */
                .mockup-app-badge-float {
                    position: absolute;
                    bottom: 50px; /* 12px de folga exata acima da barra de rodapé */
                    right: 18px;
                    background: #151926;
                    border: 1px solid color-mix(in srgb, var(--mock-brand) 50%, rgba(255,255,255,0.15));
                    border-radius: 10px;
                    padding: 7px 12px;
                    display: flex;
                    align-items: center;
                    gap: 10px;
                    box-shadow: 0 16px 36px rgba(0, 0, 0, 0.85);
                    z-index: 10;
                    animation: onbAppBadgeSlideFade 0.45s var(--onb-ease-out) forwards;
                }
                @keyframes onbAppBadgeSlideFade {
                    from {
                        opacity: 0;
                        transform: translateY(12px) scale(0.96);
                    }
                    to {
                        opacity: 1;
                        transform: translateY(0) scale(1);
                    }
                }
                .mockup-app-badge-icon {
                    width: 28px;
                    height: 28px;
                    border-radius: 7px;
                    background: var(--mock-brand);
                    color: #fff;
                    display: flex;
                    align-items: center;
                    justify-content: center;
                    font-size: 13px;
                    font-weight: 700;
                    flex-shrink: 0;
                }

                /* ==========================================================================
                   ETAPA 4 (PAINEL DO GESTOR): Métricas + Matérias + Ações
                   ========================================================================== */
                .mockup-metrics-grid {
                    display: grid;
                    grid-template-columns: 1fr 1fr;
                    gap: 8px;
                    flex-shrink: 0;
                }
                .mockup-metric-box {
                    background: var(--onb-bg-surface-2);
                    border: 1px solid var(--onb-border-subtle);
                    border-radius: 6px;
                    padding: 8px 12px;
                }
                .mockup-metric-num {
                    font-size: 20px;
                    font-weight: 600;
                    font-family: var(--onb-font-mono);
                    color: var(--onb-text-headline);
                    margin: 1px 0;
                }
                .mockup-metric-sub {
                    font-size: 11px;
                    color: var(--onb-text-muted);
                }
                .mockup-disciplines-list {
                    display: flex;
                    flex-direction: column;
                    gap: 6px;
                    background: var(--onb-bg-surface-2);
                    border: 1px solid var(--onb-border-subtle);
                    border-radius: 6px;
                    padding: 10px 12px;
                    flex: 1 1 auto;
                    justify-content: center;
                }
                .mockup-discipline-row {
                    display: flex;
                    flex-direction: column;
                    gap: 3px;
                }
                .mockup-discipline-header {
                    display: flex;
                    justify-content: space-between;
                    font-size: 11px;
                    color: var(--onb-text-headline);
                }
                .mockup-bar-track {
                    width: 100%;
                    height: 5px;
                    background: rgba(255, 255, 255, 0.05);
                    border-radius: 3px;
                    overflow: hidden;
                }
                .mockup-bar-fill {
                    height: 100%;
                    border-radius: 3px;
                }
                .mockup-bar-fill.success { background: var(--mock-success); }
                .mockup-bar-fill.warning { background: #facc15; }
                .mockup-bar-fill.danger { background: #f87171; }

                .mockup-gestor-actions-strip {
                    display: flex;
                    align-items: center;
                    justify-content: space-between;
                    gap: 10px;
                    flex-shrink: 0;
                }
                .mockup-btn-inline {
                    background: rgba(255, 255, 255, 0.06);
                    border: 1px solid var(--onb-border-default);
                    border-radius: 6px;
                    padding: 6px 12px;
                    font-size: 11px;
                    font-family: var(--onb-font-mono);
                    color: var(--onb-text-headline);
                    display: inline-flex;
                    align-items: center;
                    gap: 6px;
                }
                .mockup-security-pill {
                    font-size: 11px;
                    font-family: var(--onb-font-mono);
                    color: var(--onb-text-muted);
                    background: rgba(255, 255, 255, 0.02);
                    border: 1px solid var(--onb-border-subtle);
                    padding: 5px 10px;
                    border-radius: 20px;
                    display: inline-flex;
                    align-items: center;
                    gap: 5px;
                }

                /* Mini-ranking da turma na lateral da Etapa 1 */
                .mockup-ranking-list {
                    display: flex;
                    flex-direction: column;
                    gap: 4px;
                    margin-top: 6px;
                }
                .mockup-ranking-row {
                    display: flex;
                    align-items: center;
                    justify-content: space-between;
                    background: rgba(255, 255, 255, 0.03);
                    border: 1px solid var(--onb-border-subtle);
                    border-radius: 4px;
                    padding: 3px 6px;
                    font-size: 11px;
                }
                .mockup-ranking-row.current-user {
                    border-color: color-mix(in srgb, var(--mock-brand) 40%, rgba(255,255,255,0.1));
                    background: color-mix(in srgb, var(--mock-brand) 8%, transparent);
                }

                /* Balão animado de Digitação do Tutor IA */
                .mockup-chat-typing {
                    display: inline-flex;
                    align-items: center;
                    gap: 6px;
                    align-self: flex-start;
                    background: rgba(255, 255, 255, 0.03);
                    border: 1px solid var(--onb-border-subtle);
                    border-radius: 12px;
                    padding: 4px 10px;
                    font-size: 11px;
                    color: var(--onb-text-faint);
                }
                .mockup-typing-dots {
                    display: inline-flex;
                    gap: 3px;
                }
                .mockup-typing-dot {
                    width: 4px;
                    height: 4px;
                    border-radius: 50%;
                    background: var(--mock-brand);
                    opacity: 0.4;
                    animation: onbTypingBounce 1.4s infinite ease-in-out both;
                }
                .mockup-typing-dot:nth-child(1) { animation-delay: -0.32s; }
                .mockup-typing-dot:nth-child(2) { animation-delay: -0.16s; }
                @keyframes onbTypingBounce {
                    0%, 80%, 100% { transform: scale(0.6); opacity: 0.4; }
                    40% { transform: scale(1.1); opacity: 1; }
                }

                /* Linha de passos entre cabeçalho e métricas da Etapa 5 */
                .mockup-steps-flow-line {
                    display: flex;
                    align-items: center;
                    justify-content: space-between;
                    background: rgba(255, 255, 255, 0.02);
                    border: 1px solid var(--onb-border-subtle);
                    border-radius: 6px;
                    padding: 6px 10px;
                    font-size: 11px;
                    font-family: var(--onb-font-mono);
                    color: var(--onb-text-muted);
                    flex-shrink: 0;
                }
                .mockup-steps-flow-line .step-item {
                    display: flex;
                    align-items: center;
                    gap: 4px;
                }
                .mockup-steps-flow-line .step-item.active {
                    color: var(--mock-brand);
                    font-weight: 500;
                }
                .mockup-steps-flow-line .step-sep {
                    color: var(--onb-text-faint);
                }

                /* ==========================================================================
                   ETAPA 5 (CREDENCIAMENTO/ATIVAÇÃO): Mini-Prévia Funcional do Painel ao Vivo
                   ========================================================================== */
                .mockup-dashboard-preview-card {
                    background: var(--onb-bg-surface-2);
                    border: 1px solid var(--onb-border-subtle);
                    border-radius: var(--onb-radius-sm);
                    padding: 12px 14px;
                    display: flex;
                    flex-direction: column;
                    gap: 10px;
                    flex: 1 1 auto;
                    justify-content: flex-start;
                }
                .mockup-dash-live-header {
                    display: flex;
                    align-items: center;
                    justify-content: space-between;
                    border-bottom: 1px solid var(--onb-border-subtle);
                    padding-bottom: 8px;
                }
                .mockup-dash-cursinho-name {
                    font-size: 12px;
                    font-weight: 600;
                    color: var(--onb-text-headline);
                }
                .mockup-dash-subdomain-live {
                    font-size: 11px;
                    font-family: var(--onb-font-mono);
                    color: var(--onb-primary);
                }
                .mockup-dash-stat-row {
                    display: grid;
                    grid-template-columns: 1fr 1fr 1fr;
                    gap: 8px;
                }
                .mockup-dash-stat-box {
                    background: var(--onb-bg-surface-1);
                    border: 1px solid var(--onb-border-subtle);
                    border-radius: 6px;
                    padding: 8px;
                    text-align: center;
                }
                .mockup-dash-stat-val {
                    font-size: 16px;
                    font-weight: 600;
                    font-family: var(--onb-font-mono);
                    color: var(--onb-text-headline);
                }
                .mockup-dash-stat-lbl {
                    font-size: 11px;
                    color: var(--onb-text-muted);
                }
                .mockup-dash-classes-list {
                    display: flex;
                    flex-direction: column;
                    gap: 6px;
                }
                .mockup-dash-class-item {
                    display: flex;
                    align-items: center;
                    justify-content: space-between;
                    background: var(--onb-bg-surface-1);
                    border: 1px solid var(--onb-border-subtle);
                    border-radius: 6px;
                    padding: 6px 10px;
                    font-size: 11.5px;
                }

                /* ==========================================================================
                   3. COLUNA DIREITA: ESTRUTURA EDITORIAL ANCORADA (46%)
                   ========================================================================== */
                #<?php echo esc_attr( $widget_id ); ?> .pomaroli-onb-right-col {
                    width: 46% !important;
                    flex: 0 0 46% !important;
                    max-width: 46% !important;
                    height: 100vh !important;
                    height: 100dvh !important;
                    background: var(--onb-bg-base) !important;
                    display: flex !important;
                    flex-direction: column !important;
                    justify-content: space-between !important;
                    padding: clamp(30px, 4vh, 48px) clamp(28px, 4vw, 64px) !important;
                    overflow-y: auto !important;
                    position: relative !important;
                    z-index: 2 !important;
                }

                /* Topo Limpo: "01" grande em serifada + "/05" menor em mono + linha de progresso */
                .pomaroli-onb-top-nav {
                    display: flex;
                    flex-direction: column;
                    gap: 12px;
                    margin-bottom: clamp(14px, 2.5vh, 22px);
                }
                .pomaroli-onb-meta-bar {
                    display: flex;
                    align-items: baseline;
                    justify-content: space-between;
                }
                .pomaroli-onb-step-tag {
                    display: none !important;
                }
                .pomaroli-onb-stage-hero-num {
                    display: flex;
                    align-items: baseline;
                    gap: 3px;
                }
                .pomaroli-onb-stage-num-big {
                    font-family: var(--onb-font-serif);
                    font-size: 34px;
                    font-weight: 400;
                    color: var(--onb-text-headline);
                    line-height: 1;
                }
                .pomaroli-onb-stage-total-mono {
                    font-family: var(--onb-font-mono);
                    font-size: 12px;
                    color: var(--onb-text-faint);
                    letter-spacing: 0.5px;
                }
                .pomaroli-onb-track-line {
                    width: 100%;
                    height: 1.5px;
                    background: rgba(255, 255, 255, 0.07);
                    position: relative;
                    border-radius: 1px;
                    overflow: hidden;
                }
                .pomaroli-onb-track-progress {
                    height: 100%;
                    background: var(--onb-text-headline);
                    width: 20%;
                    transition: width 0.4s var(--onb-ease-out);
                    border-radius: 1px;
                }
                .pomaroli-onb-dots-bar {
                    display: none !important;
                }

                /* Painel de Conteúdo: Centralizado e Ancorado com Revelação por Linha */
                .pomaroli-onb-content-panel {
                    flex: 1;
                    display: flex;
                    flex-direction: column;
                    justify-content: center;
                    min-height: 0;
                    padding: clamp(8px, 1.2vh, 18px) 0;
                }
                .pomaroli-pane-text {
                    display: none;
                }
                .pomaroli-pane-text.active {
                    display: block;
                    animation: onbLineReveal 0.45s var(--onb-ease-out) forwards;
                }

                @keyframes onbLineReveal {
                    from {
                        opacity: 0;
                        transform: translateY(14px);
                    }
                    to {
                        opacity: 1;
                        transform: translateY(0);
                    }
                }

                /* Tipografia Editorial Expressiva */
                .pomaroli-onb-step-h2 {
                    font-family: var(--onb-font-serif);
                    font-size: clamp(28px, 3.2vw, 40px);
                    font-weight: 400;
                    color: var(--onb-text-headline);
                    line-height: 1.14;
                    margin: 0 0 clamp(8px, 1.5vh, 14px) 0;
                    letter-spacing: -0.015em;
                }
                .pomaroli-onb-step-p {
                    font-size: clamp(13.5px, 1.2vw, 15px);
                    color: var(--onb-text-muted);
                    line-height: 1.55;
                    margin: 0 0 clamp(16px, 2.5vh, 24px) 0;
                    max-width: 530px;
                }

                /* Lista de Benefícios */
                .pomaroli-onb-bullet-list {
                    list-style: none;
                    padding: 0;
                    margin: 0;
                    display: flex;
                    flex-direction: column;
                    border-top: 1px solid var(--onb-border-subtle);
                }
                .pomaroli-onb-bullet-item {
                    display: flex;
                    align-items: baseline;
                    gap: 14px;
                    padding: 12px 0;
                    border-bottom: 1px solid var(--onb-border-subtle);
                    cursor: pointer;
                    transition: all 0.2s ease;
                }
                .pomaroli-onb-bullet-item:hover {
                    border-bottom-color: rgba(255, 255, 255, 0.16);
                }
                .pomaroli-onb-bullet-icon {
                    font-family: var(--onb-font-mono);
                    font-size: 11px;
                    font-weight: 500;
                    color: var(--onb-text-faint);
                    flex-shrink: 0;
                    transition: color 0.2s ease;
                }
                .pomaroli-onb-bullet-content {
                    display: flex;
                    flex-direction: column;
                    gap: 3px;
                }
                .pomaroli-onb-bullet-title {
                    font-family: var(--onb-font-sans);
                    font-size: 13px;
                    font-weight: 500;
                    color: #C9D2DE;
                    letter-spacing: -0.1px;
                    transition: color 0.2s ease, font-size 0.2s ease;
                }
                .pomaroli-onb-bullet-desc {
                    font-size: 12px;
                    color: #8B93A7;
                    line-height: 1.5;
                    transition: color 0.2s ease;
                }

                /* Benefício Ativo */
                .pomaroli-onb-bullet-item.active-item,
                .pomaroli-onb-bullet-item.featured {
                    padding: 14px 0;
                }
                .pomaroli-onb-bullet-item.active-item .pomaroli-onb-bullet-icon,
                .pomaroli-onb-bullet-item.featured .pomaroli-onb-bullet-icon {
                    color: var(--onb-text-headline);
                }
                .pomaroli-onb-bullet-item.active-item .pomaroli-onb-bullet-title,
                .pomaroli-onb-bullet-item.featured .pomaroli-onb-bullet-title {
                    color: var(--onb-text-headline);
                    font-size: 14.5px;
                }
                .pomaroli-onb-bullet-item.active-item .pomaroli-onb-bullet-desc,
                .pomaroli-onb-bullet-item.featured .pomaroli-onb-bullet-desc {
                    color: #FAF8F5;
                    opacity: 0.9;
                }

                /* ==========================================================================
                   4. FORMULÁRIO COMPACTO (ETAPA 5) & ESTADOS DE CAMPO COMPLETOS
                   ========================================================================== */
                .pomaroli-onb-form-compact {
                    display: flex;
                    flex-direction: column;
                    gap: 10px;
                    margin-bottom: 12px;
                }
                .pomaroli-onb-row-2 {
                    display: grid;
                    grid-template-columns: 1fr 1fr;
                    gap: 10px;
                }
                .pomaroli-onb-input-group {
                    display: flex;
                    flex-direction: column;
                    gap: 4px;
                    position: relative;
                }
                .pomaroli-onb-input-group label {
                    font-size: 11.5px;
                    font-weight: 500;
                    color: var(--onb-text-body);
                    letter-spacing: 0.1px;
                }
                .pomaroli-onb-input-group label span.req {
                    color: var(--onb-text-faint); /* Asterisco neutro */
                    font-weight: 400;
                }

                /* Inputs com Estados (Repouso, Preenchido, Foco com Anel de 2px na Primária, Erro) */
                body .pomaroli-onb-fullscreen-wrap .pomaroli-onb-right-col form input,
                body .pomaroli-onb-fullscreen-wrap .pomaroli-onb-right-col form select,
                .pomaroli-onb-input-group input,
                .pomaroli-onb-input-group select {
                    background: rgba(255, 255, 255, 0.02) !important;
                    background-color: rgba(255, 255, 255, 0.02) !important;
                    border: 1px solid var(--onb-border-strong) !important;
                    border-radius: var(--onb-radius-sm) !important;
                    padding: 8px 12px !important;
                    font-size: 13px !important;
                    font-family: var(--onb-font-sans) !important;
                    color: var(--onb-text-headline) !important;
                    outline: none !important;
                    box-shadow: none !important;
                    -webkit-box-shadow: none !important;
                    height: 38px !important;
                    box-sizing: border-box !important;
                    transition: border-color 0.2s ease, background 0.2s ease, box-shadow 0.2s ease !important;
                }
                .pomaroli-onb-input-group input.is-filled,
                .pomaroli-onb-input-group select.is-filled {
                    border-color: rgba(255, 255, 255, 0.2) !important;
                }
                .pomaroli-onb-input-group input:focus,
                .pomaroli-onb-input-group select:focus,
                body .pomaroli-onb-fullscreen-wrap .pomaroli-onb-right-col form input:focus,
                body .pomaroli-onb-fullscreen-wrap .pomaroli-onb-right-col form select:focus {
                    border-color: var(--onb-primary) !important;
                    box-shadow: 0 0 0 1px var(--onb-primary) !important;
                    background: rgba(255, 255, 255, 0.04) !important;
                }
                .pomaroli-onb-input-group input.has-error,
                .pomaroli-onb-input-group select.has-error {
                    border-color: #ef4444 !important;
                    box-shadow: 0 0 0 1px #ef4444 !important;
                }
                .pomaroli-onb-input-group input::placeholder {
                    color: var(--onb-text-faint) !important;
                    font-size: 12px !important;
                }

                /* Subdomínio com Sufixo Fixo */
                .pomaroli-subdomain-wrapper {
                    display: flex;
                    align-items: center;
                    border: 1px solid var(--onb-border-strong);
                    border-radius: var(--onb-radius-sm);
                    background: rgba(255, 255, 255, 0.02);
                    height: 38px;
                    overflow: hidden;
                    transition: border-color 0.2s ease, box-shadow 0.2s ease;
                }
                .pomaroli-subdomain-wrapper.is-filled {
                    border-color: rgba(255, 255, 255, 0.2);
                }
                .pomaroli-subdomain-wrapper:focus-within {
                    border-color: var(--onb-primary) !important;
                    box-shadow: 0 0 0 1px var(--onb-primary) !important;
                }
                .pomaroli-subdomain-wrapper input {
                    border: none !important;
                    background: transparent !important;
                    height: 100% !important;
                    flex: 1;
                    padding-right: 2px !important;
                }
                .pomaroli-subdomain-wrapper .subdomain-suffix {
                    padding: 0 10px;
                    font-family: var(--onb-font-mono);
                    font-size: 11.5px;
                    color: var(--onb-text-faint);
                    user-select: none;
                    white-space: nowrap;
                    background: rgba(255, 255, 255, 0.03);
                    height: 100%;
                    display: flex;
                    align-items: center;
                    border-left: 1px solid var(--onb-border-subtle);
                }

                /* Password Wrapper com Botão de Mostrar/Ocultar */
                .pomaroli-password-wrapper {
                    position: relative;
                    display: flex;
                    align-items: center;
                }
                .pomaroli-password-wrapper input {
                    width: 100%;
                    padding-right: 36px !important;
                }
                .pomaroli-toggle-password-btn {
                    position: absolute;
                    right: 8px;
                    background: none;
                    border: none;
                    cursor: pointer;
                    color: var(--onb-text-faint);
                    padding: 4px;
                    display: flex;
                    align-items: center;
                    justify-content: center;
                    outline: none;
                    transition: color 0.2s ease;
                }
                .pomaroli-toggle-password-btn:hover {
                    color: var(--onb-text-headline);
                }

                /* Select Estilizado com Seta Própria em SVG */
                .pomaroli-select-wrapper {
                    position: relative;
                    display: flex;
                    align-items: center;
                }
                .pomaroli-select-wrapper select {
                    width: 100%;
                    appearance: none;
                    -webkit-appearance: none;
                    -moz-appearance: none;
                    padding-right: 32px !important;
                    cursor: pointer;
                }
                .pomaroli-select-wrapper .select-arrow-icon {
                    position: absolute;
                    right: 12px;
                    pointer-events: none;
                    color: var(--onb-text-faint);
                    display: flex;
                    align-items: center;
                }
                .pomaroli-onb-input-group select option {
                    background: var(--onb-bg-surface-1) !important;
                    color: var(--onb-text-headline) !important;
                }

                /* Blindagem Autofill */
                body .pomaroli-onb-fullscreen-wrap input:-webkit-autofill,
                .pomaroli-onb-input-group input:-webkit-autofill,
                #pomaroliOnboardingForm input:-webkit-autofill {
                    -webkit-text-fill-color: var(--onb-text-headline) !important;
                    -webkit-box-shadow: 0 0 0 1000px #0A0C12 inset !important;
                    box-shadow: 0 0 0 1000px #0A0C12 inset !important;
                    border: 1px solid rgba(255, 255, 255, 0.2) !important;
                    transition: background-color 9999999s ease-in-out 0s, color 9999999s ease-in-out 0s !important;
                    caret-color: var(--onb-text-headline) !important;
                }

                .pomaroli-onb-msg-alert {
                    padding: 10px 14px;
                    border-radius: var(--onb-radius-sm);
                    font-size: 12px;
                    line-height: 1.4;
                    display: none;
                    margin-top: 6px;
                }
                .pomaroli-onb-msg-alert.is-error {
                    background: rgba(239, 68, 68, 0.12);
                    border: 1px solid rgba(239, 68, 68, 0.35);
                    color: #fca5a5;
                    display: block;
                }
                .pomaroli-onb-msg-alert.is-success {
                    background: rgba(74, 222, 128, 0.12);
                    border: 1px solid rgba(74, 222, 128, 0.35);
                    color: var(--mock-success);
                    display: block;
                }

                /* ==========================================================================
                   5. RODAPÉ DE AÇÕES: BOTÕES REFINADOS
                   ========================================================================== */
                .pomaroli-onb-footer-actions {
                    display: flex !important;
                    align-items: center !important;
                    justify-content: space-between !important;
                    padding-top: clamp(12px, 1.8vh, 18px) !important;
                    border-top: 1px solid var(--onb-border-subtle) !important;
                    gap: 14px !important;
                    flex-shrink: 0;
                }
                .pomaroli-onb-footer-left {
                    display: flex !important;
                    align-items: center !important;
                    gap: 16px !important;
                }
                .pomaroli-onb-footer-right {
                    display: flex !important;
                    align-items: center !important;
                    gap: 12px !important;
                }
                .pomaroli-onb-kbd-hint {
                    display: none !important;
                }

                .pomaroli-btn-nav {
                    font-family: var(--onb-font-sans) !important;
                    height: 38px !important;
                    min-height: 38px !important;
                    max-height: 38px !important;
                    padding: 0 18px !important;
                    border-radius: var(--onb-radius-btn) !important;
                    font-size: 13px !important;
                    font-weight: 500 !important;
                    letter-spacing: -0.1px !important;
                    align-items: center !important;
                    justify-content: center !important;
                    gap: 7px !important;
                    cursor: pointer !important;
                    box-shadow: none !important;
                    box-sizing: border-box !important;
                    transition: transform 0.2s var(--onb-ease-out), background 0.2s ease, border-color 0.2s ease !important;
                    outline: none !important;
                    -webkit-tap-highlight-color: transparent !important;
                }
                .pomaroli-btn-nav:focus {
                    outline: none !important;
                }
                .pomaroli-btn-nav:focus-visible {
                    outline: 2px solid var(--onb-primary) !important;
                    outline-offset: 2px !important;
                }
                .pomaroli-btn-nav:hover:not(:disabled) {
                    transform: translateY(-1px);
                }
                .pomaroli-btn-nav:active:not(:disabled) {
                    transform: translateY(0);
                }
                .pomaroli-btn-nav-prev {
                    background: transparent !important;
                    border: 1px solid transparent !important;
                    color: var(--onb-text-muted) !important;
                    display: inline-flex !important;
                    padding: 0 12px !important;
                }
                .pomaroli-btn-nav-prev:hover {
                    color: var(--onb-text-headline) !important;
                    background: rgba(255, 255, 255, 0.04) !important;
                    border-color: rgba(255, 255, 255, 0.08) !important;
                }

                .pomaroli-btn-nav-next {
                    background: var(--onb-primary) !important;
                    border: 1px solid transparent !important;
                    color: #000000 !important;
                    display: inline-flex !important;
                }
                .pomaroli-btn-nav-next .arrow-icon {
                    transition: transform 0.22s var(--onb-ease-out);
                    display: inline-block;
                }
                .pomaroli-btn-nav-next:hover .arrow-icon {
                    transform: translateX(4px);
                }
                .pomaroli-btn-nav-submit {
                    background: var(--onb-primary) !important;
                    border: 1px solid transparent !important;
                    color: #000000 !important;
                    display: none !important;
                    align-items: center;
                    gap: 8px;
                }
                .pomaroli-btn-nav-submit .btn-spinner {
                    display: none;
                    width: 14px;
                    height: 14px;
                    border: 2px solid rgba(0, 0, 0, 0.25);
                    border-top-color: #000000;
                    border-radius: 50%;
                    animation: onbBtnSpin 0.7s linear infinite;
                }
                @keyframes onbBtnSpin {
                    to { transform: rotate(360deg); }
                }
                .pomaroli-btn-nav-submit.is-loading .btn-spinner {
                    display: inline-block;
                }
                .pomaroli-btn-nav-submit.is-loading .btn-text {
                    opacity: 0.8;
                }
                .pomaroli-btn-nav-submit.is-success {
                    background: var(--mock-success) !important;
                    color: #000000 !important;
                }
                .pomaroli-btn-nav:disabled {
                    opacity: 0.6;
                    cursor: not-allowed !important;
                    transform: none !important;
                }

                /* ==========================================================================
                   6. RESPONSIVIDADE & MOBILE (≤ 480px / 991px)
                   ========================================================================== */
                /* Blindagem Universal: Oculta header, footer e elementos do tema WordPress/Elementor */
                html.pomaroli-onb-active header,
                html.pomaroli-onb-active footer,
                html.pomaroli-onb-active .site-header,
                html.pomaroli-onb-active .site-footer,
                html.pomaroli-onb-active .elementor-location-header,
                html.pomaroli-onb-active .elementor-location-footer,
                html.pomaroli-onb-active .page-header,
                html.pomaroli-onb-active .entry-header,
                html.pomaroli-onb-active .entry-title,
                html.pomaroli-onb-active h1.entry-title {
                    display: none !important;
                }

                /* ==========================================================================
                   REGRAS RESPONSIVAS: DESKTOP (>= 1024px), TABLET (768-1023px) E APP MÓVEL (< 768px)
                   ========================================================================== */
                .onb-desc-mobile {
                    display: none !important;
                }
                .onb-desc-desktop {
                    display: inline !important;
                }

                /* ==========================================================================
                   1. DESKTOP (>= 1024px): 100% INTACTO E PRESERVADO
                   ========================================================================== */
                @media (min-width: 1024px) {
                    .pomaroli-onb-mobile-top-bar,
                    .pomaroli-onb-scroll-fade {
                        display: none !important;
                    }
                    .pomaroli-onb-main-body {
                        display: flex !important;
                        flex-direction: row !important;
                        width: 100% !important;
                        height: 100% !important;
                        flex: 1 1 auto !important;
                        min-height: 0 !important;
                    }
                }

                /* ==========================================================================
                   2. TABLET (768px a 1023px): LAYOUT EMPILHADO FLUIDO COM STORIES
                   ========================================================================== */
                @media (min-width: 768px) and (max-width: 1023px) {
                    #<?php echo esc_attr( $widget_id ); ?>.pomaroli-onb-fullscreen-wrap {
                        display: flex !important;
                        flex-direction: column !important;
                        position: fixed !important;
                        inset: 0 !important;
                        width: 100vw !important;
                        max-width: 100vw !important;
                        height: 100% !important;
                        height: 100vh !important;
                        height: 100dvh !important;
                        overflow-x: hidden !important;
                        overflow-y: hidden !important;
                    }
                    .pomaroli-onb-mobile-top-bar {
                        display: flex !important;
                        flex-direction: column !important;
                        flex: 0 0 auto !important;
                        padding: 14px 28px 10px 28px !important;
                        background: #0A0C12 !important;
                        border-bottom: 1px solid rgba(255, 255, 255, 0.08) !important;
                        z-index: 50 !important;
                    }
                    .pomaroli-onb-right-col .pomaroli-onb-top-nav {
                        display: none !important;
                    }
                    .onb-mobile-stories-track {
                        display: flex !important;
                        gap: 8px !important;
                        height: 3px !important;
                        margin-bottom: 12px !important;
                    }
                    .onb-story-seg {
                        flex: 1 !important;
                        height: 3px !important;
                        border-radius: 3px !important;
                        background: rgba(255, 255, 255, 0.16) !important;
                        border: none !important;
                        cursor: pointer !important;
                        transition: background 0.3s ease !important;
                    }
                    .onb-story-seg.active {
                        background: var(--onb-primary) !important;
                    }
                    .onb-mobile-header-meta {
                        display: flex !important;
                        align-items: baseline !important;
                        justify-content: space-between !important;
                    }
                    .onb-counter-num {
                        font-family: var(--onb-font-serif) !important;
                        font-size: 34px !important;
                        color: #FAF8F5 !important;
                    }
                    .onb-counter-total {
                        font-family: var(--onb-font-mono) !important;
                        font-size: 13px !important;
                        color: #8B93A7 !important;
                        margin-left: 6px !important;
                    }
                    .onb-mobile-btn-skip {
                        background: transparent !important;
                        border: none !important;
                        color: #8B93A7 !important;
                        font-size: 14px !important;
                        cursor: pointer !important;
                    }
                    .pomaroli-onb-main-body {
                        flex: 1 1 0% !important;
                        min-height: 0 !important;
                        overflow-y: auto !important;
                        overflow-x: hidden !important;
                        overscroll-behavior-y: auto !important;
                        -webkit-overflow-scrolling: touch !important;
                        display: flex !important;
                        flex-direction: column !important;
                        padding: 20px 28px calc(92px + env(safe-area-inset-bottom, 16px) + 20px) 28px !important;
                        max-width: 820px !important;
                        margin: 0 auto !important;
                        width: 100% !important;
                        box-sizing: border-box !important;
                    }
                    #<?php echo esc_attr( $widget_id ); ?> .pomaroli-onb-left-col {
                        width: 100% !important;
                        max-width: 100% !important;
                        height: auto !important;
                        min-height: 260px !important;
                        padding: 0 0 20px 0 !important;
                        border-right: none !important;
                        background: transparent !important;
                    }
                    .pomaroli-illustration-stage {
                        max-width: 100% !important;
                        width: 100% !important;
                        max-height: 360px !important;
                        transform: none !important;
                    }
                    #<?php echo esc_attr( $widget_id ); ?> .pomaroli-onb-right-col {
                        width: 100% !important;
                        max-width: 100% !important;
                        padding: 0 !important;
                        height: auto !important;
                        overflow: visible !important;
                    }
                    .pomaroli-onb-step-h2 {
                        font-family: var(--onb-font-serif) !important;
                        font-size: 32px !important;
                        color: #FAF8F5 !important;
                        margin-bottom: 12px !important;
                    }
                    .pomaroli-onb-step-p {
                        font-size: 14px !important;
                        color: #8B93A7 !important;
                        margin-bottom: 16px !important;
                    }
                    #<?php echo esc_attr( $widget_id ); ?> .pomaroli-onb-footer-actions {
                        position: fixed !important;
                        bottom: 0 !important;
                        left: 0 !important;
                        right: 0 !important;
                        background: #0A0C12 !important;
                        border-top: 1px solid rgba(255, 255, 255, 0.08) !important;
                        padding: 14px 28px calc(14px + env(safe-area-inset-bottom, 16px)) 28px !important;
                        display: flex !important;
                        align-items: center !important;
                        justify-content: space-between !important;
                        z-index: 100 !important;
                    }
                }

                /* ==========================================================================
                   3. MODO APP (CELULAR < 768px): BARRA COMPACTA & COERENTE COM DESKTOP
                   ========================================================================== */
                @media (max-width: 767px) {
                    html.pomaroli-onb-active,
                    body.pomaroli-onb-active {
                        margin: 0 !important;
                        padding: 0 !important;
                        width: 100% !important;
                        height: 100% !important;
                        height: 100vh !important;
                        height: 100dvh !important;
                        /* height: auto */
                        overflow-x: hidden !important;
                        overflow-y: hidden !important;
                        position: fixed !important;
                        background: #0A0C12 !important;
                    }

                    #<?php echo esc_attr( $widget_id ); ?>.pomaroli-onb-fullscreen-wrap {
                        display: flex !important;
                        flex-direction: column !important;
                        position: fixed !important;
                        inset: 0 !important;
                        width: 100vw !important;
                        max-width: 100vw !important;
                        height: 100% !important;
                        height: 100vh !important;
                        height: 100dvh !important;
                        /* height: auto */
                        overflow-x: hidden !important;
                        overflow-y: hidden !important;
                        overscroll-behavior: auto !important;
                        background: #0A0C12 !important;
                        box-sizing: border-box !important;
                    }

                    /* 1. Topo Fixo Estilo Stories */
                    .pomaroli-onb-mobile-top-bar {
                        display: flex !important;
                        flex-direction: column !important;
                        flex: 0 0 auto !important;
                        padding: 12px 16px 8px 16px !important;
                        background: #0A0C12 !important;
                        z-index: 60 !important;
                        user-select: none !important;
                        -webkit-user-select: none !important;
                    }
                    .onb-mobile-stories-track {
                        display: flex !important;
                        gap: 6px !important;
                        width: 100% !important;
                        height: 3px !important;
                        margin-bottom: 10px !important;
                    }
                    .onb-story-seg {
                        flex: 1 1 0 !important;
                        height: 3px !important;
                        border-radius: 3px !important;
                        background: rgba(255, 255, 255, 0.16) !important;
                        border: none !important;
                        padding: 0 !important;
                        margin: 0 !important;
                        cursor: pointer !important;
                        transition: background 0.3s cubic-bezier(0.16, 1, 0.3, 1) !important;
                    }
                    .onb-story-seg.active {
                        background: var(--onb-primary) !important;
                    }
                    .onb-mobile-header-meta {
                        display: flex !important;
                        align-items: baseline !important;
                        justify-content: space-between !important;
                        width: 100% !important;
                    }
                    .onb-mobile-counter {
                        display: flex !important;
                        align-items: baseline !important;
                        gap: 6px !important;
                    }
                    .onb-counter-num {
                        font-family: var(--onb-font-serif) !important;
                        font-size: 32px !important;
                        font-weight: 500 !important;
                        color: #FAF8F5 !important;
                        line-height: 1 !important;
                        letter-spacing: -0.5px !important;
                    }
                    .onb-counter-total {
                        font-family: var(--onb-font-mono) !important;
                        font-size: 13px !important;
                        font-weight: 500 !important;
                        color: #8B93A7 !important;
                    }
                    .onb-mobile-btn-skip {
                        background: transparent !important;
                        border: none !important;
                        color: #8B93A7 !important;
                        font-family: var(--onb-font-sans) !important;
                        font-size: 14px !important;
                        font-weight: 400 !important;
                        cursor: pointer !important;
                        padding: 6px 4px !important;
                        transition: color 0.2s ease !important;
                        touch-action: manipulation !important;
                    }
                    .onb-mobile-btn-skip:hover,
                    .onb-mobile-btn-skip:active {
                        color: #FAF8F5 !important;
                    }

                    /* 2. Área Central de Conteúdo com Rolagem Vertical Independente */
                    .pomaroli-onb-main-body {
                        flex: 1 1 auto !important;
                        min-height: 0 !important;
                        height: auto !important;
                        overflow-y: scroll !important;
                        overflow-x: hidden !important;
                        -webkit-overflow-scrolling: touch !important;
                        display: block !important;
                        /* Altura da nova barra: 48px botão + 20px padding = 68px. Mais safe-area + folga de 16px */
                        padding: 4px 16px calc(68px + env(safe-area-inset-bottom, 14px) + 16px) 16px !important;
                        touch-action: pan-y !important;
                        width: 100% !important;
                        box-sizing: border-box !important;
                    }

                    /* Oculta topo desktop */
                    #<?php echo esc_attr( $widget_id ); ?> .pomaroli-onb-right-col .pomaroli-onb-top-nav {
                        display: none !important;
                    }

                    /* 3. Visual do Mockup (Sem Janela Clássica / Com Selo e Fade) */
                    #<?php echo esc_attr( $widget_id ); ?> .pomaroli-onb-left-col {
                        width: 100% !important;
                        max-width: 100% !important;
                        flex: 0 0 auto !important;
                        height: auto !important;
                        padding: 0 0 10px 0 !important;
                        border: none !important;
                        background: transparent !important;
                        overflow: visible !important;
                    }
                    .pomaroli-illustration-stage {
                        max-width: 100% !important;
                        width: 100% !important;
                        height: clamp(170px, 28dvh, 260px) !important;
                        max-height: clamp(170px, 28dvh, 260px) !important;
                        min-height: 160px !important;
                        transform: none !important;
                        overflow: hidden !important;
                        border-radius: var(--onb-radius-lg, 14px) !important;
                        position: relative !important;
                        border: 1px solid rgba(255, 255, 255, 0.08) !important;
                        background: #11141F !important;
                        box-sizing: border-box !important;
                    }
                    .pomaroli-mockup-window {
                        min-height: 0 !important;
                        height: 100% !important;
                        border: none !important;
                        box-shadow: none !important;
                        border-radius: var(--onb-radius-lg, 14px) !important;
                        background: transparent !important;
                    }
                    .pomaroli-mockup-dots {
                        display: none !important;
                    }
                    .pomaroli-mockup-titlebar {
                        background: transparent !important;
                        border-bottom: none !important;
                        padding: 8px 12px 4px 12px !important;
                    }
                    .pomaroli-mockup-address {
                        background: #151926 !important;
                        border: 1px solid color-mix(in srgb, var(--mock-brand) 55%, rgba(255,255,255,0.12)) !important;
                        padding: 6px 10px !important;
                        font-size: 11px !important;
                        position: relative !important;
                        border-radius: 8px !important;
                    }
                    .mockup-guide-tag {
                        position: absolute !important;
                        top: -10px !important;
                        right: 10px !important;
                        opacity: 1 !important;
                        transform: none !important;
                        background: var(--onb-primary) !important;
                        color: #000000 !important;
                        font-weight: 700 !important;
                        font-size: 9px !important;
                        font-family: var(--onb-font-mono) !important;
                        padding: 2px 7px !important;
                        border-radius: 4px !important;
                        letter-spacing: 0.5px !important;
                        z-index: 10 !important;
                        box-shadow: 0 2px 6px rgba(0, 0, 0, 0.4) !important;
                    }
                    .pomaroli-mockup-body {
                        padding: 8px 12px !important;
                        mask-image: linear-gradient(180deg, #000 65%, transparent 100%) !important;
                        -webkit-mask-image: linear-gradient(180deg, #000 65%, transparent 100%) !important;
                        overflow: hidden !important;
                    }
                    .mockup-dense-grid {
                        grid-template-columns: 1fr !important;
                        gap: 8px !important;
                    }
                    .mockup-header-preview {
                        padding: 6px 10px !important;
                    }
                    .mockup-nav-pills {
                        display: none !important;
                    }
                    .mockup-side-stats {
                        padding: 8px 10px !important;
                    }
                    .mockup-footer-dense-strip {
                        display: none !important;
                    }
                    .mockup-app-badge-float {
                        position: relative !important;
                        bottom: auto !important;
                        left: auto !important;
                        right: auto !important;
                        margin-top: 6px !important;
                        box-shadow: 0 4px 14px rgba(0,0,0,0.4) !important;
                    }

                    /* 4. Coluna Direita: Sem travas de altura, permitindo fluir no scroll */
                    #<?php echo esc_attr( $widget_id ); ?> .pomaroli-onb-right-col {
                        width: 100% !important;
                        max-width: 100% !important;
                        flex: 0 0 auto !important;
                        padding: 0 !important;
                        height: auto !important;
                        overflow: visible !important;
                    }
                    #<?php echo esc_attr( $widget_id ); ?> .pomaroli-onb-content-panel {
                        padding: 0 !important;
                        flex: none !important;
                        height: auto !important;
                        overflow: visible !important;
                    }
                    #<?php echo esc_attr( $widget_id ); ?> .pomaroli-pane-text {
                        height: auto !important;
                        overflow: visible !important;
                    }
                    .pomaroli-onb-step-h2 {
                        font-family: var(--onb-font-serif) !important;
                        font-size: 28px !important;
                        font-weight: 500 !important;
                        line-height: 1.15 !important;
                        color: #FAF8F5 !important;
                        letter-spacing: -0.4px !important;
                        margin: 10px 0 12px 0 !important;
                    }
                    .pomaroli-onb-step-p {
                        display: none !important;
                    }

                    /* Lista de Benefícios Compacta */
                    .pomaroli-onb-bullet-list {
                        display: flex !important;
                        flex-direction: column !important;
                        gap: 0 !important;
                        margin: 0 !important;
                        padding: 0 !important;
                        list-style: none !important;
                    }
                    .pomaroli-onb-bullet-item {
                        display: flex !important;
                        align-items: flex-start !important;
                        gap: 12px !important;
                        padding: 10px 0 !important;
                        border: none !important;
                        border-bottom: 1px solid rgba(255, 255, 255, 0.06) !important;
                        background: transparent !important;
                        border-radius: 0 !important;
                    }
                    .pomaroli-onb-bullet-item:last-child {
                        border-bottom: none !important;
                    }
                    .pomaroli-onb-bullet-icon {
                        background: transparent !important;
                        color: var(--onb-primary) !important;
                        font-family: var(--onb-font-mono) !important;
                        font-size: 13px !important;
                        font-weight: 700 !important;
                        width: auto !important;
                        height: auto !important;
                        line-height: 1.3 !important;
                        padding: 0 !important;
                        margin-top: 1px !important;
                    }
                    .pomaroli-onb-bullet-content {
                        display: flex !important;
                        flex-direction: column !important;
                        gap: 2px !important;
                        flex: 1 1 auto !important;
                    }
                    .pomaroli-onb-bullet-title {
                        font-size: 15.5px !important;
                        font-weight: 600 !important;
                        color: #FAF8F5 !important;
                        line-height: 1.25 !important;
                    }
                    .pomaroli-onb-bullet-desc {
                        font-size: 13.5px !important;
                        font-weight: 400 !important;
                        color: #8B93A7 !important;
                        line-height: 1.35 !important;
                    }
                    .onb-desc-desktop {
                        display: none !important;
                    }
                    .onb-desc-mobile {
                        display: block !important;
                    }

                    /* 5. Passo 05 (Formulário Otimizado e Compacto) */
                    #stageIllustration5 {
                        height: 165px !important;
                        max-height: 165px !important;
                        min-height: 145px !important;
                    }
                    #stageIllustration5 .pomaroli-mockup-body {
                        padding: 6px 10px !important;
                        gap: 4px !important;
                    }
                    #stageIllustration5 .mockup-header-preview {
                        padding: 4px 8px !important;
                    }
                    #stageIllustration5 .mockup-steps-flow-line {
                        margin: 4px 0 !important;
                        padding: 2px 0 !important;
                    }
                    #stageIllustration5 .mockup-dashboard-preview-card {
                        padding: 6px 8px !important;
                    }
                    #stageIllustration5 .mockup-dash-stat-row {
                        gap: 4px !important;
                        margin-bottom: 4px !important;
                    }
                    #stageIllustration5 .mockup-dash-stat-box {
                        padding: 3px 4px !important;
                    }
                    #stageIllustration5 .mockup-dash-stat-val {
                        font-size: 13px !important;
                    }
                    
                    #paneText5 .pomaroli-onb-step-h2 {
                        font-size: 22px !important;
                        margin: 6px 0 3px 0 !important;
                        line-height: 1.2 !important;
                    }
                    #paneText5 .pomaroli-onb-step-p {
                        display: block !important;
                        font-size: 12px !important;
                        line-height: 1.35 !important;
                        color: #8B93A7 !important;
                        margin-bottom: 8px !important;
                    }
                    #paneText5 .pomaroli-onb-row-2 {
                        grid-template-columns: 1fr !important;
                        gap: 0 !important;
                    }
                    #paneText5 .pomaroli-onb-form-compact {
                        display: flex !important;
                        flex-direction: column !important;
                        gap: 8px !important;
                    }
                    #paneText5 .pomaroli-onb-input-group label {
                        font-size: 11.5px !important;
                        margin-bottom: 3px !important;
                        font-weight: 500 !important;
                    }
                    #paneText5 input,
                    #paneText5 select,
                    #pomaroliOnboardingForm input,
                    #pomaroliOnboardingForm select,
                    .pomaroli-onb-input-group input,
                    .pomaroli-onb-input-group select,
                    .pomaroli-subdomain-wrapper input {
                        height: 44px !important;
                        min-height: 44px !important;
                        max-height: 44px !important;
                        font-size: 16px !important;
                        border-radius: 10px !important;
                        -webkit-text-size-adjust: 100% !important;
                    }

                    /* 6. Indicador de Rolagem: Esmaecimento Sutil Ancorado Acima da Nova Barra */
                    #<?php echo esc_attr( $widget_id ); ?> .pomaroli-onb-scroll-fade {
                        position: fixed !important;
                        bottom: calc(68px + env(safe-area-inset-bottom, 14px)) !important;
                        left: 0 !important;
                        right: 0 !important;
                        height: 40px !important;
                        background: linear-gradient(180deg, rgba(10, 12, 18, 0) 0%, rgba(10, 12, 18, 0.96) 100%) !important;
                        pointer-events: none !important;
                        z-index: 85 !important;
                        opacity: 0;
                        transition: opacity 0.25s cubic-bezier(0.16, 1, 0.3, 1) !important;
                    }
                    #<?php echo esc_attr( $widget_id ); ?> .pomaroli-onb-scroll-fade.is-visible {
                        opacity: 1 !important;
                    }

                    /* 7. Barra de Ações Fixa Compacta (48px botão + 20px padding = ~68px total) */
                    #<?php echo esc_attr( $widget_id ); ?> .pomaroli-onb-footer-actions {
                        position: fixed !important;
                        bottom: 0 !important;
                        left: 0 !important;
                        right: 0 !important;
                        width: 100vw !important;
                        max-width: 100vw !important;
                        z-index: 100 !important;
                        background: #0A0C12 !important;
                        border-top: 1px solid rgba(255, 255, 255, 0.08) !important;
                        padding: 10px 16px calc(10px + env(safe-area-inset-bottom, 0px)) 16px !important;
                        display: flex !important;
                        align-items: center !important;
                        justify-content: space-between !important;
                        gap: 10px !important;
                        margin: 0 !important;
                        box-sizing: border-box !important;
                        user-select: none !important;
                        -webkit-user-select: none !important;
                    }
                    .pomaroli-onb-footer-left {
                        flex: 0 0 auto !important;
                    }
                    .pomaroli-onb-footer-right {
                        flex: 1 1 auto !important;
                        display: flex !important;
                    }

                    /* Botão Voltar Ghost 48x48px com Raio ~14px (sem pílula/círculo) */
                    .pomaroli-btn-nav-prev {
                        width: 48px !important;
                        height: 48px !important;
                        min-width: 48px !important;
                        min-height: 48px !important;
                        max-width: 48px !important;
                        max-height: 48px !important;
                        border-radius: var(--onb-radius-lg, 14px) !important;
                        background: transparent !important;
                        border: 1px solid rgba(255, 255, 255, 0.12) !important;
                        color: #FAF8F5 !important;
                        display: inline-flex !important;
                        align-items: center !important;
                        justify-content: center !important;
                        padding: 0 !important;
                        font-size: 20px !important;
                        cursor: pointer !important;
                        touch-action: manipulation !important;
                        box-shadow: none !important;
                        transition: background 0.2s ease, border-color 0.2s ease !important;
                    }
                    .pomaroli-btn-nav-prev:hover,
                    .pomaroli-btn-nav-prev:active {
                        background: rgba(255, 255, 255, 0.05) !important;
                        border-color: rgba(255, 255, 255, 0.2) !important;
                    }
                    .btn-prev-label.desktop-only {
                        display: none !important;
                    }

                    /* Botão Primário e Submit 48px com Raio ~14px e Ícone Reduzido */
                    .pomaroli-btn-nav-next,
                    .pomaroli-btn-nav-submit {
                        height: 48px !important;
                        min-height: 48px !important;
                        max-height: 48px !important;
                        line-height: 48px !important;
                        border-radius: var(--onb-radius-lg, 14px) !important;
                        width: 100% !important;
                        flex: 1 1 auto !important;
                        background: var(--onb-primary) !important;
                        color: #000000 !important;
                        font-family: var(--onb-font-sans) !important;
                        font-size: 16px !important;
                        font-weight: 600 !important;
                        display: inline-flex !important;
                        align-items: center !important;
                        justify-content: center !important;
                        border: none !important;
                        padding: 0 16px !important;
                        cursor: pointer !important;
                        touch-action: manipulation !important;
                        box-shadow: none !important;
                        letter-spacing: -0.2px !important;
                    }
                    .pomaroli-btn-nav-next .arrow-icon {
                        font-size: 18px !important;
                        margin-left: 6px !important;
                        line-height: 1 !important;
                    }

                    /* 8. Comportamento com Teclado Aberto: Barra Estática no Fim */
                    .onb-keyboard-active #<?php echo esc_attr( $widget_id ); ?> .pomaroli-onb-footer-actions,
                    .onb-keyboard-active .pomaroli-onb-footer-actions {
                        position: static !important;
                        margin-top: 14px !important;
                        padding: 10px 0 !important;
                        background: transparent !important;
                        border-top: none !important;
                        width: 100% !important;
                    }
                    .onb-keyboard-active .pomaroli-onb-main-body {
                        padding-bottom: 20px !important;
                    }
                    .onb-keyboard-active #<?php echo esc_attr( $widget_id ); ?> .pomaroli-onb-scroll-fade,
                    .onb-keyboard-active .pomaroli-onb-scroll-fade {
                        display: none !important;
                    }
                }

                /* ==========================================================================
                   4. TELAS BAIXAS (< 700px de altura): MOCKUP COMPACTADO PARA CABER SEM ROLAR
                   ========================================================================== */
                @media (max-width: 767px) and (max-height: 700px) {
                    #<?php echo esc_attr( $widget_id ); ?> .pomaroli-illustration-stage {
                        height: clamp(160px, 26dvh, 220px) !important;
                        max-height: clamp(160px, 26dvh, 220px) !important;
                        min-height: 150px !important;
                    }
                    .pomaroli-mockup-address {
                        padding: 5px 8px !important;
                        font-size: 10px !important;
                    }
                    .pomaroli-onb-step-h2 {
                        font-size: 25px !important;
                        margin: 8px 0 10px 0 !important;
                    }
                    .pomaroli-onb-bullet-item {
                        padding: 8px 0 !important;
                    }
                    .pomaroli-onb-bullet-title {
                        font-size: 15px !important;
                    }
                    .pomaroli-onb-bullet-desc {
                        font-size: 13px !important;
                    }
                }

                /* ==========================================================================
                   5. PAISAGEM E TELAS MUITO BAIXAS (max-height: 500px): ROLAGEM NORMAL DE PÁGINA
                   ========================================================================== */
                @media (max-height: 500px), (max-width: 900px) and (orientation: landscape) and (max-height: 500px) {
                    html.pomaroli-onb-active,
                    body.pomaroli-onb-active {
                        overflow-y: auto !important;
                        overflow-x: hidden !important;
                        height: auto !important;
                        position: static !important;
                    }
                    #<?php echo esc_attr( $widget_id ); ?>.pomaroli-onb-fullscreen-wrap {
                        position: relative !important;
                        height: auto !important;
                        min-height: 100vh !important;
                        min-height: 100dvh !important;
                        overflow-y: visible !important;
                        overflow-x: hidden !important;
                        display: flex !important;
                        flex-direction: column !important;
                    }
                    #<?php echo esc_attr( $widget_id ); ?> .pomaroli-onb-mobile-top-bar {
                        position: sticky !important;
                        top: 0 !important;
                        z-index: 90 !important;
                    }
                    #<?php echo esc_attr( $widget_id ); ?> .pomaroli-onb-main-body {
                        overflow-y: scroll !important;
                        -webkit-overflow-scrolling: touch !important;
                        height: auto !important;
                        padding-top: max(8px, env(safe-area-inset-top, 0px)) !important;
                        padding-bottom: calc(80px + env(safe-area-inset-bottom, 16px)) !important;
                    }
                    #<?php echo esc_attr( $widget_id ); ?> .pomaroli-onb-footer-actions {
                        position: static !important;
                        margin-top: 24px !important;
                        border-top: 1px solid rgba(255, 255, 255, 0.08) !important;
                        width: 100% !important;
                    }
                    #<?php echo esc_attr( $widget_id ); ?> .pomaroli-onb-scroll-fade {
                        display: none !important;
                    }
                }

                @media (prefers-reduced-motion: reduce) {
                    *, *::before, *::after {
                        animation-duration: 0.01ms !important;
                        animation-iteration-count: 1 !important;
                        transition-duration: 0.01ms !important;
                    }
                }
            </style>

            
            <!-- Topo Fixo Mobile (Stories + 01/05 + Pular) -->
            <div class="pomaroli-onb-mobile-top-bar" id="onbMobileTopBar">
                <div class="onb-mobile-stories-track" id="onbMobileStoriesTrack">
                    <button type="button" class="onb-story-seg active" data-step="1" aria-label="Ir para etapa 1"></button>
                    <button type="button" class="onb-story-seg" data-step="2" aria-label="Ir para etapa 2"></button>
                    <button type="button" class="onb-story-seg" data-step="3" aria-label="Ir para etapa 3"></button>
                    <button type="button" class="onb-story-seg" data-step="4" aria-label="Ir para etapa 4"></button>
                    <button type="button" class="onb-story-seg" data-step="5" aria-label="Ir para etapa 5"></button>
                </div>
                <div class="onb-mobile-header-meta">
                    <div class="onb-mobile-counter">
                        <span class="onb-counter-num" id="onbMobileNum">01</span>
                        <span class="onb-counter-total">/ 05</span>
                    </div>
                    <button type="button" class="onb-mobile-btn-skip" id="onbBtnSkip">Pular</button>
                </div>
            </div>

            <div class="pomaroli-onb-main-body">

            <!-- ==========================================
                 LADO ESQUERDO: MOCKUP PROTAGONISTA VIVO
                 ========================================== -->
            <div class="pomaroli-onb-left-col">

                <!-- Ilustração Etapa 1: White Label & Marca Própria ao Vivo -->
                <div class="pomaroli-illustration-stage active" id="stageIllustration1">
                    <div class="pomaroli-mockup-window">
                        <div class="pomaroli-mockup-titlebar">
                            <div class="pomaroli-mockup-dots">
                                <span class="pomaroli-mockup-dot red"></span>
                                <span class="pomaroli-mockup-dot yellow"></span>
                                <span class="pomaroli-mockup-dot green"></span>
                            </div>
                            <div class="pomaroli-mockup-address mockup-highlightable" id="mockupAddressTarget">
                                <span class="url-icon">
                                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect><path d="M7 11V7a5 5 0 0 1 10 0v4"></path></svg>
                                </span>
                                <span class="url-text">questoes.<strong>academia-juridica</strong>.com.br</span>
                                <span class="mockup-guide-tag">SEU ENDEREÇO PRÓPRIO</span>
                            </div>
                        </div>
                        <div class="pomaroli-mockup-body">
                            <div class="mockup-body-main-content">
                                <!-- Header da Plataforma com a Marca Própria (Protegido contra colisão) -->
                                <div class="mockup-header-preview mockup-highlightable" id="mockupBrandTarget">
                                    <div class="mockup-header-brand">
                                        <div class="mockup-logo-icon">⚖</div>
                                        <div>
                                            <div class="mockup-brand-title">ACADEMIA JURÍDICA</div>
                                            <div class="mockup-brand-sub" title="Plataforma Oficial de Questões">Plataforma Oficial de Questões</div>
                                        </div>
                                    </div>
                                    <div class="mockup-nav-pills">
                                        <div class="mockup-nav-pill active">Questões</div>
                                        <div class="mockup-nav-pill">Simulados</div>
                                        <div class="mockup-nav-pill">Tutor IA</div>
                                        <div class="mockup-nav-pill">Minhas Turmas</div>
                                    </div>
                                    <span class="mockup-guide-tag">SUA MARCA</span>
                                </div>

                                <!-- Grade de Alta Densidade: Questão Real + Painel Lateral de Desempenho e Ranking -->
                                <div class="mockup-dense-grid mockup-highlightable" id="mockupQuestionGridTarget">
                                    <div class="mockup-question-box">
                                        <div class="mockup-q-meta">
                                            <span class="tag">DIREITO CONSTITUCIONAL</span>
                                            <span>Banca FGV</span>
                                            <span>•</span>
                                            <span>Ano 2026</span>
                                        </div>
                                        <div class="mockup-q-enunciado">
                                            Acerca dos direitos e garantias fundamentais previstos na CF/88, assinale a afirmativa correta:
                                        </div>
                                        <div class="mockup-q-alt correct">
                                            <span class="letter">A</span>
                                            <span>É livre a manifestação do pensamento, sendo vedado o anonimato.</span>
                                        </div>
                                        <div class="mockup-q-alt">
                                            <span class="letter">B</span>
                                            <span>A casa é asilo inviolável, não admitindo exceções em flagrante delito.</span>
                                        </div>
                                        <div class="mockup-q-alt">
                                            <span class="letter">C</span>
                                            <span>A criação de associações e a de cooperativas independem de autorização.</span>
                                        </div>
                                    </div>

                                    <div class="mockup-side-stats">
                                        <div>
                                            <div style="font-size:11px; font-family:var(--onb-font-mono); color:var(--onb-text-faint); text-transform:uppercase; letter-spacing:0.5px; margin-bottom:3px;">Desempenho Geral</div>
                                            <div style="font-size:20px; font-weight:600; font-family:var(--onb-font-mono); color:var(--onb-text-headline); line-height:1;">86.4%</div>
                                            <!-- Mini-gráfico de linha (SVG inline, 7 pontos, traço na --mock-brand) -->
                                            <div style="width:100%; height:24px; margin:4px 0 2px 0;">
                                                <svg width="100%" height="24" viewBox="0 0 100 24" fill="none" preserveAspectRatio="none" style="display:block;">
                                                    <defs>
                                                        <linearGradient id="mockLineGrad" x1="0" y1="0" x2="0" y2="1">
                                                            <stop offset="0%" stop-color="var(--mock-brand)" stop-opacity="0.25"/>
                                                            <stop offset="100%" stop-color="var(--mock-brand)" stop-opacity="0.0"/>
                                                        </linearGradient>
                                                    </defs>
                                                    <path d="M 0,20 L 16,15 L 33,17 L 50,10 L 67,12 L 83,5 L 100,3 L 100,24 L 0,24 Z" fill="url(#mockLineGrad)" />
                                                    <path d="M 0,20 L 16,15 L 33,17 L 50,10 L 67,12 L 83,5 L 100,3" stroke="var(--mock-brand)" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                                                    <circle cx="0" cy="20" r="1.5" fill="var(--mock-brand)"/>
                                                    <circle cx="16" cy="15" r="1.5" fill="var(--mock-brand)"/>
                                                    <circle cx="33" cy="17" r="1.5" fill="var(--mock-brand)"/>
                                                    <circle cx="50" cy="10" r="1.5" fill="var(--mock-brand)"/>
                                                    <circle cx="67" cy="12" r="1.5" fill="var(--mock-brand)"/>
                                                    <circle cx="83" cy="5" r="1.5" fill="var(--mock-brand)"/>
                                                    <circle cx="100" cy="3" r="2" fill="var(--mock-brand)"/>
                                                </svg>
                                            </div>
                                        </div>
                                        <div style="border-top:1px solid var(--onb-border-subtle); padding-top:5px; margin-top:2px;">
                                            <div style="font-size:10px; font-family:var(--onb-font-mono); color:var(--onb-text-faint); text-transform:uppercase; letter-spacing:0.4px;">Ranking da Turma</div>
                                            <div class="mockup-ranking-list">
                                                <div class="mockup-ranking-row">
                                                    <span style="color:var(--onb-text-headline);">1º Mariana S.</span>
                                                    <span style="color:var(--mock-success); font-family:var(--onb-font-mono);">94%</span>
                                                </div>
                                                <div class="mockup-ranking-row">
                                                    <span style="color:var(--onb-text-headline);">2º Lucas F.</span>
                                                    <span style="color:var(--mock-success); font-family:var(--onb-font-mono);">91%</span>
                                                </div>
                                                <div class="mockup-ranking-row current-user">
                                                    <span style="color:var(--onb-text-headline); font-weight:500;">3º Você</span>
                                                    <span style="color:var(--mock-brand); font-family:var(--onb-font-mono); font-weight:500;">86%</span>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Terceiro Bloco de Fechamento: Strip de Informações Consolidadas Ancorada Embaixo -->
                            <div class="mockup-footer-dense-strip mockup-highlightable" id="mockupFooterStripTarget">
                                <span>Ranking da Semana: <strong>3º Lugar Turma</strong></span>
                                <span>Tempo Médio: <strong>1m 42s</strong></span>
                                <span style="color:var(--mock-success);">Meta Diária: <strong>18 / 20</strong></span>
                            </div>

                        </div>
                    </div>
                </div>

                <!-- Ilustração Etapa 2: Retenção de Receita (O Aluno paga a você) -->
                <div class="pomaroli-illustration-stage" id="stageIllustration2">
                    <div class="pomaroli-mockup-window">
                        <div class="pomaroli-mockup-titlebar">
                            <div class="pomaroli-mockup-dots">
                                <span class="pomaroli-mockup-dot red"></span>
                                <span class="pomaroli-mockup-dot yellow"></span>
                                <span class="pomaroli-mockup-dot green"></span>
                            </div>
                            <div class="pomaroli-mockup-address">
                                <span class="url-icon">
                                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><rect x="1" y="4" width="22" height="16" rx="2" ry="2"></rect><line x1="1" y1="10" x2="23" y2="10"></line></svg>
                                </span>
                                <span class="url-text">financeiro.<strong>academia-juridica</strong>.com.br</span>
                            </div>
                        </div>
                        <div class="pomaroli-mockup-body">
                            <div class="mockup-body-main-content">
                                <!-- Cabeçalho de Marca -->
                                <div class="mockup-header-preview">
                                    <div class="mockup-header-brand">
                                        <div class="mockup-logo-icon">⚖</div>
                                        <div>
                                            <div class="mockup-brand-title">ACADEMIA JURÍDICA</div>
                                            <div class="mockup-brand-sub">Painel de Faturamento e Assinaturas</div>
                                        </div>
                                    </div>
                                    <div style="font-size:11px; font-family:var(--onb-font-mono); color:var(--mock-success);">● Caixa Ativo</div>
                                </div>

                                <!-- Número Herói Compacto + Linha Extra de Projeção Anual -->
                                <div class="mockup-finance-hero mockup-highlightable" id="mockupRevenueBadgeTarget" style="padding:10px 14px; gap:2px;">
                                    <div class="mockup-finance-hero-num" style="font-size:40px;">100%</div>
                                    <div class="mockup-finance-hero-sub">da receita de questões fica no seu caixa</div>
                                    <div style="font-size:11px; color:var(--onb-text-headline); margin-top:3px; background:rgba(255,255,255,0.03); padding:4px 10px; border-radius:4px; border:1px solid var(--onb-border-subtle);">
                                        Projeção anual: <strong style="color:var(--mock-brand); font-family:var(--onb-font-mono);">R$ 107.820,00</strong> retidos no seu cursinho <span style="color:var(--onb-text-faint); font-size:10px;">(exemplo)</span>
                                    </div>
                                </div>

                                <!-- Comparativo em Duas Linhas (Tachado APENAS no valor) -->
                                <div class="mockup-finance-compare-box">
                                    <!-- VERIFICAÇÃO DE VERACIDADE: R$ 59,90/mês -->
                                    <div class="mockup-compare-row competitor mockup-highlightable" id="mockupCompetitorRow">
                                        <span style="color:#f87171;">Sites de Questões Terceirizados</span>
                                        <span><span class="mockup-price-struck">R$ 59,90</span> por aluno que você perdia</span>
                                    </div>
                                    <div class="mockup-compare-row retained mockup-highlightable" id="mockupRetainedRow">
                                        <span style="color:var(--onb-text-headline);">Sua Plataforma Própria</span>
                                        <span class="mockup-price-retained">+ R$ 59,90/mês no seu caixa <span style="color:var(--onb-text-faint); font-size:10px; font-weight:400;">(exemplo)</span></span>
                                    </div>
                                </div>
                            </div>

                            <!-- Strip de Fechamento com Mini-Comparativo Ancorada Embaixo -->
                            <div class="mockup-footer-dense-strip">
                                <span>Turma Base: <strong>150 Alunos</strong></span>
                                <!-- VERIFICAÇÃO DE VERACIDADE: R$ 8.985,00/mês -->
                                <span>Retenção Estimada: <strong style="color:var(--mock-brand);">R$ 8.985,00/mês</strong> <span style="color:var(--onb-text-faint); font-size:10px;">(exemplo)</span></span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Ilustração Etapa 3: Banco Massivo com IA & Overlay do App do Cursinho -->
                <div class="pomaroli-illustration-stage" id="stageIllustration3">
                    <div class="pomaroli-mockup-window">
                        <div class="pomaroli-mockup-titlebar">
                            <div class="pomaroli-mockup-dots">
                                <span class="pomaroli-mockup-dot red"></span>
                                <span class="pomaroli-mockup-dot yellow"></span>
                                <span class="pomaroli-mockup-dot green"></span>
                            </div>
                            <div class="pomaroli-mockup-address">
                                <span class="url-icon">
                                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M12 2v4M12 18v4M4.93 4.93l2.83 2.83M16.24 16.24l2.83 2.83M2 12h4M18 12h4M4.93 19.07l2.83-2.83M16.24 7.76l2.83-2.83"></path></svg>
                                </span>
                                <span class="url-text">ia.<strong>academia-juridica</strong>.com.br</span>
                            </div>
                        </div>
                        <div class="pomaroli-mockup-body">
                            <div class="mockup-body-main-content">
                                <!-- Conversa em Balões: Pergunta à Direita, Resposta à Esquerda, Réplica e Indicador Digitando -->
                                <div class="mockup-chat-container">
                                    <!-- Pergunta do aluno à direita -->
                                    <div class="mockup-chat-bubble-user mockup-highlightable" id="mockupStudentChat">
                                        <div class="mockup-chat-bubble-user-meta">Aluno • Questão #48291 (FGV)</div>
                                        "Professor, por que a assertiva B está incorreta segundo a jurisprudência?"
                                    </div>

                                    <!-- Resposta do Tutor IA à esquerda -->
                                    <div class="mockup-chat-bubble-ai mockup-highlightable" id="mockupAiResponse">
                                        <div class="mockup-chat-ai-header">
                                            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"></polygon></svg>
                                            Tutor IA · Academia Jurídica
                                        </div>
                                        <div style="color:var(--onb-text-body); font-size:11.5px;">
                                            "A alternativa B está incorreta porque o Art. 5º, XI da CF/88 autoriza o ingresso em flagrante delito ou desastre, a qualquer hora do dia ou da noite."
                                        </div>
                                    </div>

                                    <!-- Mais uma troca rápida de mensagens para preencher a janela -->
                                    <div class="mockup-chat-bubble-user" style="max-width:72%; padding:5px 9px; font-size:11px;">
                                        "Perfeito! E qual o requisito para busca com mandado judicial?"
                                    </div>

                                    <!-- Indicador Tutor IA digitando... ao final -->
                                    <div class="mockup-chat-typing">
                                        <div class="mockup-typing-dots">
                                            <span class="mockup-typing-dot"></span>
                                            <span class="mockup-typing-dot"></span>
                                            <span class="mockup-typing-dot"></span>
                                        </div>
                                        <span>Tutor IA digitando resposta fundamentada...</span>
                                    </div>
                                </div>
                            </div>

                            <!-- Card de Fechamento com Estatística de Estudo Contínuo Ancorada Embaixo -->
                            <div class="mockup-footer-dense-strip">
                                <!-- VERIFICAÇÃO DE VERACIDADE: +400 mil questões -->
                                <span>Banco Disponível: <strong>+400 mil Questões</strong></span>
                                <!-- VERIFICAÇÃO DE VERACIDADE: 24/7 Ilimitado -->
                                <span>Tira-Dúvidas: <strong>24/7 Ilimitado</strong></span>
                            </div>

                            <!-- Overlay do Card "App do Cursinho": Ancorado com 12px de folga exata acima da barra inferior sem colisão -->
                            <div class="mockup-app-badge-float mockup-highlightable" id="mockupAppTarget">
                                <div class="mockup-app-badge-icon">⚖</div>
                                <div>
                                    <div style="font-size:11.5px; font-weight:600; color:var(--onb-text-headline);">Academia Jurídica</div>
                                    <div style="font-size:11px; color:var(--onb-text-muted);">Instalado no iPhone & Android</div>
                                </div>
                                <span class="mockup-guide-tag" style="opacity:1; color:var(--mock-brand);">APP PRÓPRIO</span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Ilustração Etapa 4: Portal do Gestor & Raio-X -->
                <div class="pomaroli-illustration-stage" id="stageIllustration4">
                    <div class="pomaroli-mockup-window">
                        <div class="pomaroli-mockup-titlebar">
                            <div class="pomaroli-mockup-dots">
                                <span class="pomaroli-mockup-dot red"></span>
                                <span class="pomaroli-mockup-dot yellow"></span>
                                <span class="pomaroli-mockup-dot green"></span>
                            </div>
                            <div class="pomaroli-mockup-address">
                                <span class="url-icon">
                                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="20" x2="18" y2="10"></line><line x1="12" y1="20" x2="12" y2="4"></line><line x1="6" y1="20" x2="6" y2="14"></line></svg>
                                </span>
                                <span class="url-text">gestor.<strong>academia-juridica</strong>.com.br</span>
                            </div>
                        </div>
                        <div class="pomaroli-mockup-body">
                            <div class="mockup-body-main-content">
                                <!-- Cabeçalho de Marca -->
                                <div class="mockup-header-preview">
                                    <div class="mockup-header-brand">
                                        <div class="mockup-logo-icon">⚖</div>
                                        <div>
                                            <div class="mockup-brand-title">ACADEMIA JURÍDICA</div>
                                            <div class="mockup-brand-sub">Portal de Coordenação Pedagógica</div>
                                        </div>
                                    </div>
                                    <div style="font-size:11px; font-family:var(--onb-font-mono); color:var(--onb-text-muted);">Turma OAB 1ª Fase</div>
                                </div>

                                <!-- Métricas do Gestor -->
                                <div class="mockup-metrics-grid">
                                    <div class="mockup-metric-box">
                                        <div class="mockup-metric-sub">Alunos Matriculados</div>
                                        <div class="mockup-metric-num">348</div>
                                        <div style="font-size:11px; color:var(--mock-success);">▲ 18% este mês</div>
                                    </div>
                                    <div class="mockup-metric-box">
                                        <div class="mockup-metric-sub">Questões Resolvidas</div>
                                        <div class="mockup-metric-num">24.590</div>
                                        <div style="font-size:11px; color:var(--onb-text-muted);">82.4% Acertos gerais</div>
                                    </div>
                                </div>

                                <!-- Lista de Matérias com Barras de Domínio e Alerta de Reforço -->
                                <div class="mockup-disciplines-list mockup-highlightable" id="mockupMetricsGridTarget">
                                    <div class="mockup-discipline-row">
                                        <div class="mockup-discipline-header">
                                            <span>Direito Constitucional</span>
                                            <strong style="color:var(--mock-success); font-family:var(--onb-font-mono);">88% Domínio</strong>
                                        </div>
                                        <div class="mockup-bar-track">
                                            <div class="mockup-bar-fill success" style="width: 88%;"></div>
                                        </div>
                                    </div>
                                    <div class="mockup-discipline-row">
                                        <div class="mockup-discipline-header">
                                            <span>Direito Processual Civil</span>
                                            <strong style="color:#facc15; font-family:var(--onb-font-mono);">68% Regular</strong>
                                        </div>
                                        <div class="mockup-bar-track">
                                            <div class="mockup-bar-fill warning" style="width: 68%;"></div>
                                        </div>
                                    </div>
                                    <div class="mockup-discipline-row">
                                        <div class="mockup-discipline-header">
                                            <span>Direito Tributário (Atenção)</span>
                                            <strong style="color:#f87171; font-family:var(--onb-font-mono);">49% • Reforço Necessário</strong>
                                        </div>
                                        <div class="mockup-bar-track">
                                            <div class="mockup-bar-fill danger" style="width: 49%;"></div>
                                        </div>
                                    </div>
                                </div>

                                <!-- Ações Rápidas do Gestor: Adicionar Turma & Selo de Segurança -->
                                <div class="mockup-gestor-actions-strip">
                                    <div class="mockup-btn-inline mockup-highlightable" id="mockupFlowTurmaTarget">
                                        <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="12" y1="5" x2="12" y2="19"></line><line x1="5" y1="12" x2="19" y2="12"></line></svg>
                                        Adicionar Nova Turma
                                    </div>
                                    <div class="mockup-security-pill mockup-highlightable" id="mockupFlowReforcoTarget">
                                        <svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path></svg>
                                        <!-- VERIFICAÇÃO DE VERACIDADE: 1 dispositivo por aluno -->
                                        Sessões protegidas · 1 dispositivo por aluno
                                    </div>
                                </div>
                            </div>

                            <!-- Strip de Fechamento Ancorada Embaixo -->
                            <div class="mockup-footer-dense-strip">
                                <span>Relatório Pedagógico: <strong>Atualizado Hoje</strong></span>
                                <span>Status da Turma: <strong style="color:var(--mock-success);">Ativo</strong></span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Ilustração Etapa 5: Mini-Prévia Funcional do Painel ao Vivo Sincronizada -->
                <div class="pomaroli-illustration-stage" id="stageIllustration5">
                    <div class="pomaroli-mockup-window">
                        <div class="pomaroli-mockup-titlebar">
                            <div class="pomaroli-mockup-dots">
                                <span class="pomaroli-mockup-dot red"></span>
                                <span class="pomaroli-mockup-dot yellow"></span>
                                <span class="pomaroli-mockup-dot green"></span>
                            </div>
                            <div class="pomaroli-mockup-address">
                                <span class="url-icon">
                                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><line x1="2" y1="12" x2="22" y2="12"></line><path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"></path></svg>
                                </span>
                                <span class="url-text"><strong id="mockupLiveSubdomainUrl">seucurso</strong>.pomaroli.com.br</span>
                            </div>
                        </div>
                        <div class="pomaroli-mockup-body">
                            <div class="mockup-body-main-content">
                                <!-- Cabeçalho de Marca Dinâmico Atualizado ao Vivo (Default: Seu Curso / SC) -->
                                <div class="mockup-header-preview">
                                    <div class="mockup-header-brand">
                                        <div class="mockup-logo-icon" id="mockupLiveCursinhoInitials">SC</div>
                                        <div>
                                            <div class="mockup-brand-title" id="mockupLiveCursinhoName">SEU CURSO</div>
                                            <div class="mockup-brand-sub">Painel de Gestão e Alunos</div>
                                        </div>
                                    </div>
                                    <div style="font-size:11px; font-family:var(--onb-font-mono); color:var(--mock-success);">7 Dias Grátis</div>
                                </div>

                                <!-- Linha de Passos Entre Cabeçalho e Métricas -->
                                <div class="mockup-steps-flow-line">
                                    <div class="step-item active">
                                        <span>1. Criar turma</span>
                                    </div>
                                    <span class="step-sep">·</span>
                                    <div class="step-item">
                                        <span>2. Convidar alunos</span>
                                    </div>
                                    <span class="step-sep">·</span>
                                    <div class="step-item">
                                        <span>3. Publicar</span>
                                    </div>
                                </div>

                                <!-- Mini-Prévia Funcional do Painel -->
                                <div class="mockup-dashboard-preview-card">
                                    <div class="mockup-dash-live-header">
                                        <span class="mockup-dash-cursinho-name">Ambiente Dedicado</span>
                                        <span class="mockup-dash-subdomain-live">Status: Ativo</span>
                                    </div>
                                    <div class="mockup-dash-stat-row">
                                        <div class="mockup-dash-stat-box">
                                            <div class="mockup-dash-stat-val">0</div>
                                            <div class="mockup-dash-stat-lbl">Alunos Ativos</div>
                                        </div>
                                        <div class="mockup-dash-stat-box">
                                            <div class="mockup-dash-stat-val">1</div>
                                            <div class="mockup-dash-stat-lbl">Turma Inicial</div>
                                        </div>
                                        <div class="mockup-dash-stat-box">
                                            <!-- VERIFICAÇÃO DE VERACIDADE: +400 mil questões -->
                                            <div class="mockup-dash-stat-val">+400k</div>
                                            <div class="mockup-dash-stat-lbl">Questões Liberadas</div>
                                        </div>
                                    </div>
                                    <div class="mockup-dash-classes-list">
                                        <div class="mockup-dash-class-item">
                                            <span style="color:var(--onb-text-headline);">Turma 01 - Boas-Vindas</span>
                                            <span style="color:var(--mock-success); font-family:var(--onb-font-mono);">Link Ativo</span>
                                        </div>
                                        <div class="mockup-dash-class-item">
                                            <span style="color:var(--onb-text-headline);">Tutor IA Tira-Dúvidas</span>
                                            <span style="color:var(--mock-brand); font-family:var(--onb-font-mono);">Pronto</span>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Strip de Fechamento Ancorada Embaixo -->
                            <div class="mockup-footer-dense-strip">
                                <span>Ativação Imediata: <strong>Sem Cartão de Crédito</strong></span>
                                <span style="color:var(--mock-success);">Status: <strong>Pronto para Uso</strong></span>
                            </div>
                        </div>
                    </div>
                </div>

            </div>

            <!-- ==========================================
                 LADO DIREITO: TEXTO EXPLICATIVO & FORMULÁRIO
                 ========================================== -->
            <div class="pomaroli-onb-right-col">

                <!-- Header de Navegação Superior Editorial (Indicador Único Sem Duplicação) -->
                <div class="pomaroli-onb-top-nav">
                    <div class="pomaroli-onb-meta-bar">
                        <div class="pomaroli-onb-stage-hero-num">
                            <span class="pomaroli-onb-stage-num-big" id="onbStageNumBig">01</span>
                            <span class="pomaroli-onb-stage-total-mono">/ 05</span>
                        </div>
                    </div>
                    <div class="pomaroli-onb-track-line">
                        <div class="pomaroli-onb-track-progress" id="onbTrackProgress" style="width: 20%;"></div>
                    </div>
                </div>

                <!-- Conteúdo Dinâmico por Etapa -->
                <div class="pomaroli-onb-content-panel">

                    <!-- TEXTO ETAPA 1 -->
                    <div class="pomaroli-pane-text active" id="paneText1">
                        <h2 class="pomaroli-onb-step-h2">Tenha a Plataforma de Questões do seu Próprio Cursinho</h2>
                        <p class="pomaroli-onb-step-p">
                            Pare de mandar seus alunos estudarem em plataformas de fora. Entregue um sistema de questões completo com a identidade do seu cursinho, fortalecendo sua marca a cada resolução.
                        </p>
                        <ul class="pomaroli-onb-bullet-list">
                            <li class="pomaroli-onb-bullet-item featured" data-mockup-target="mockupAddressTarget">
                                <span class="pomaroli-onb-bullet-icon">01</span>
                                <div class="pomaroli-onb-bullet-content">
                                    <span class="pomaroli-onb-bullet-title">Seu Endereço na Web</span>
                                    <span class="pomaroli-onb-bullet-desc onb-desc-desktop">O aluno acessa direto pelo endereço do seu cursinho (ex: questoes.seucursinho.com.br).</span>
                                    <span class="pomaroli-onb-bullet-desc onb-desc-mobile">O aluno acessa pelo endereço do seu cursinho.</span>
                                </div>
                            </li>
                            <li class="pomaroli-onb-bullet-item" data-mockup-target="mockupBrandTarget">
                                <span class="pomaroli-onb-bullet-icon">02</span>
                                <div class="pomaroli-onb-bullet-content">
                                    <span class="pomaroli-onb-bullet-title">Sua Logo e Suas Cores</span>
                                    <span class="pomaroli-onb-bullet-desc onb-desc-desktop">A plataforma assume a identidade visual oficial do seu curso, nos modos claro e escuro.</span>
                                    <span class="pomaroli-onb-bullet-desc onb-desc-mobile">A plataforma assume a identidade do seu curso.</span>
                                </div>
                            </li>
                            <li class="pomaroli-onb-bullet-item" data-mockup-target="mockupFooterStripTarget">
                                <span class="pomaroli-onb-bullet-icon">03</span>
                                <div class="pomaroli-onb-bullet-content">
                                    <span class="pomaroli-onb-bullet-title">Identidade Própria Completa</span>
                                    <span class="pomaroli-onb-bullet-desc onb-desc-desktop">Seus alunos resolvem questões e acompanham o ranking da turma na sua própria plataforma.</span>
                                    <span class="pomaroli-onb-bullet-desc onb-desc-mobile">Seus alunos resolvem questões e veem o ranking.</span>
                                </div>
                            </li>
                        </ul>
                    </div>

                    <!-- TEXTO ETAPA 2 -->
                    <div class="pomaroli-pane-text" id="paneText2">
                        <h2 class="pomaroli-onb-step-h2">Em vez de pagar para terceiros, seu aluno paga a você</h2>
                        <p class="pomaroli-onb-step-p">
                            Todo mês seus alunos pagam assinaturas em sites de questões concorrentes. Com a sua própria plataforma, essa receita fica 100% no caixa do seu cursinho.
                        </p>
                        <ul class="pomaroli-onb-bullet-list">
                            <li class="pomaroli-onb-bullet-item featured" data-mockup-target="mockupRevenueBadgeTarget">
                                <span class="pomaroli-onb-bullet-icon">01</span>
                                <div class="pomaroli-onb-bullet-content">
                                    <span class="pomaroli-onb-bullet-title">Nova Fonte de Faturamento</span>
                                    <span class="pomaroli-onb-bullet-desc onb-desc-desktop">Crie planos mensais de questões para seus alunos ou embuta no valor da sua matrícula presencial e online.</span>
                                    <span class="pomaroli-onb-bullet-desc onb-desc-mobile">Crie planos de questões e retenha 100% da receita.</span>
                                </div>
                            </li>
                            <li class="pomaroli-onb-bullet-item" data-mockup-target="mockupCompetitorRow">
                                <span class="pomaroli-onb-bullet-icon">02</span>
                                <div class="pomaroli-onb-bullet-content">
                                    <span class="pomaroli-onb-bullet-title">Seus Alunos Blindados</span>
                                    <span class="pomaroli-onb-bullet-desc onb-desc-desktop">Zero anúncios de outros cursinhos tentando roubar seus estudantes enquanto treinam.</span>
                                    <span class="pomaroli-onb-bullet-desc onb-desc-mobile">Zero anúncios de outros cursinhos enquanto treinam.</span>
                                </div>
                            </li>
                            <li class="pomaroli-onb-bullet-item" data-mockup-target="mockupRetainedRow">
                                <span class="pomaroli-onb-bullet-icon">03</span>
                                <div class="pomaroli-onb-bullet-content">
                                    <span class="pomaroli-onb-bullet-title">Fidelização do Início ao Fim</span>
                                    <span class="pomaroli-onb-bullet-desc onb-desc-desktop">O concurseiro estuda todo santo dia dentro do seu ambiente até o dia da aprovação.</span>
                                    <span class="pomaroli-onb-bullet-desc onb-desc-mobile">Seu aluno estuda no seu ambiente até ser aprovado.</span>
                                </div>
                            </li>
                        </ul>
                    </div>

                    <!-- TEXTO ETAPA 3 -->
                    <div class="pomaroli-pane-text" id="paneText3">
                        <h2 class="pomaroli-onb-step-h2">Milhares de Questões de Concurso & Tutor com IA</h2>
                        <p class="pomaroli-onb-step-p">
                            Você não precisa cadastrar milhares de perguntas do zero: entregue um banco completo de questões atualizadas de concursos, com filtros inteligentes e inteligência artificial.
                        </p>
                        <ul class="pomaroli-onb-bullet-list">
                            <li class="pomaroli-onb-bullet-item featured" data-mockup-target="mockupAiResponse">
                                <span class="pomaroli-onb-bullet-icon">01</span>
                                <div class="pomaroli-onb-bullet-content">
                                    <span class="pomaroli-onb-bullet-title">Tutor IA Tira-Dúvidas 24h</span>
                                    <span class="pomaroli-onb-bullet-desc onb-desc-desktop">Explica detalhadamente por que cada alternativa está certa ou errada em segundos.</span>
                                    <span class="pomaroli-onb-bullet-desc onb-desc-mobile">Explica alternativas certas e erradas em segundos.</span>
                                </div>
                            </li>
                            <li class="pomaroli-onb-bullet-item" data-mockup-target="mockupStudentChat">
                                <span class="pomaroli-onb-bullet-icon">02</span>
                                <div class="pomaroli-onb-bullet-content">
                                    <span class="pomaroli-onb-bullet-title">Banco Completo de Concursos</span>
                                    <span class="pomaroli-onb-bullet-desc onb-desc-desktop">Filtros por banca, cargo, ano, disciplina e assunto já prontos para seus alunos resolverem.</span>
                                    <span class="pomaroli-onb-bullet-desc onb-desc-mobile">Filtros por banca, cargo, ano e disciplina prontos.</span>
                                </div>
                            </li>
                            <li class="pomaroli-onb-bullet-item" data-mockup-target="mockupAppTarget">
                                <span class="pomaroli-onb-bullet-icon">03</span>
                                <div class="pomaroli-onb-bullet-content">
                                    <span class="pomaroli-onb-bullet-title">Aplicativo Próprio no Celular</span>
                                    <span class="pomaroli-onb-bullet-desc onb-desc-desktop">O aluno instala o app no iPhone ou Android com a marca e cores do seu curso.</span>
                                    <span class="pomaroli-onb-bullet-desc onb-desc-mobile">Instala no iPhone ou Android com a sua marca.</span>
                                </div>
                            </li>
                        </ul>
                    </div>

                    <!-- TEXTO ETAPA 4 -->
                    <div class="pomaroli-pane-text" id="paneText4">
                        <h2 class="pomaroli-onb-step-h2">Painel do Dono do Cursinho: Controle das Suas Turmas</h2>
                        <p class="pomaroli-onb-step-p">
                            Acompanhe de perto o rendimento de cada aluno e de cada turma. Saiba onde eles estão errando para orientar seus professores e garantir aprovações.
                        </p>
                        <ul class="pomaroli-onb-bullet-list">
                            <li class="pomaroli-onb-bullet-item featured" data-mockup-target="mockupMetricsGridTarget">
                                <span class="pomaroli-onb-bullet-icon">01</span>
                                <div class="pomaroli-onb-bullet-content">
                                    <span class="pomaroli-onb-bullet-title">Raio-X de Dificuldades das Turmas</span>
                                    <span class="pomaroli-onb-bullet-desc onb-desc-desktop">Descubra as matérias em que seus alunos mais erram para montar aulas de reforço certeiras.</span>
                                    <span class="pomaroli-onb-bullet-desc onb-desc-mobile">Saiba as matérias que seus alunos mais erram.</span>
                                </div>
                            </li>
                            <li class="pomaroli-onb-bullet-item" data-mockup-target="mockupFlowTurmaTarget">
                                <span class="pomaroli-onb-bullet-icon">02</span>
                                <div class="pomaroli-onb-bullet-content">
                                    <span class="pomaroli-onb-bullet-title">Gestão Simples de Alunos</span>
                                    <span class="pomaroli-onb-bullet-desc onb-desc-desktop">Adicione turmas, gere links de acesso rápido e controle quem está ativo no cursinho.</span>
                                    <span class="pomaroli-onb-bullet-desc onb-desc-mobile">Controle quem está ativo e crie turmas com um clique.</span>
                                </div>
                            </li>
                            <li class="pomaroli-onb-bullet-item" data-mockup-target="mockupFlowReforcoTarget">
                                <span class="pomaroli-onb-bullet-icon">03</span>
                                <div class="pomaroli-onb-bullet-content">
                                    <span class="pomaroli-onb-bullet-title">Segurança Anti-Rateio</span>
                                    <span class="pomaroli-onb-bullet-desc onb-desc-desktop">Sistema que bloqueia compartilhamento indevido de contas entre estudantes.</span>
                                    <span class="pomaroli-onb-bullet-desc onb-desc-mobile">Bloqueia o compartilhamento indevido de contas.</span>
                                </div>
                            </li>
                        </ul>
                    </div>

                    <!-- TEXTO ETAPA 5: FORMULÁRIO DE CADASTRO -->
                    <div class="pomaroli-pane-text" id="paneText5">
                        <h2 class="pomaroli-onb-step-h2" style="font-size:28px;">Ative a plataforma de questões do seu cursinho</h2>
                        <p class="pomaroli-onb-step-p" style="margin-bottom:18px;">
                            Preencha os dados do seu curso abaixo para liberar seu painel de gestor com 7 dias de teste grátis:
                        </p>

                        <form id="pomaroliOnboardingForm" autocomplete="off">
                            <div class="pomaroli-onb-form-compact">
                                <div class="pomaroli-onb-input-group">
                                    <label for="onb_cursinho">Nome do Cursinho / Instituição <span class="req">*</span></label>
                                    <input type="text" id="onb_cursinho" name="nome_cursinho" placeholder="Ex: Seu Curso" required>
                                </div>

                                <div class="pomaroli-onb-input-group">
                                    <label for="onb_subdominio">Endereço da Plataforma (Subdomínio) <span class="req">*</span></label>
                                    <div class="pomaroli-subdomain-wrapper">
                                        <input type="text" id="onb_subdominio" name="subdominio" placeholder="seucurso" required>
                                        <span class="subdomain-suffix">.pomaroli.com.br</span>
                                    </div>
                                </div>

                                <div class="pomaroli-onb-row-2">
                                    <div class="pomaroli-onb-input-group">
                                        <label for="onb_gestor">Nome do Gestor <span class="req">*</span></label>
                                        <input type="text" id="onb_gestor" name="gestor_nome" placeholder="Seu nome completo" required>
                                    </div>
                                    <div class="pomaroli-onb-input-group">
                                        <label for="onb_telefone">WhatsApp com DDD <span class="req">*</span></label>
                                        <input type="text" id="onb_telefone" name="telefone" placeholder="(11) 99999-8888" maxlength="15" required>
                                    </div>
                                </div>

                                <div class="pomaroli-onb-row-2">
                                    <div class="pomaroli-onb-input-group">
                                        <label for="onb_email">E-mail Corporativo <span class="req">*</span></label>
                                        <input type="email" id="onb_email" name="email" placeholder="carlos@cursinho.com" required>
                                    </div>
                                    <div class="pomaroli-onb-input-group">
                                        <label for="onb_senha">Criar Senha de Acesso <span class="req">*</span></label>
                                        <div class="pomaroli-password-wrapper">
                                            <input type="password" id="onb_senha" name="senha" placeholder="Mínimo de 6 dígitos" required>
                                            <button type="button" class="pomaroli-toggle-password-btn" id="btnTogglePassword" aria-label="Mostrar ou ocultar senha">
                                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" class="eye-open"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle></svg>
                                            </button>
                                        </div>
                                    </div>
                                </div>

                                <div class="pomaroli-onb-input-group">
                                    <label for="onb_qtd_alunos">Alunos Ativos Estimados</label>
                                    <div class="pomaroli-select-wrapper">
                                        <select id="onb_qtd_alunos" name="qtd_alunos">
                                            <option value="Até 50 alunos">Até 50 alunos</option>
                                            <option value="50 a 150 alunos" selected>50 a 150 alunos</option>
                                            <option value="150 a 500 alunos">150 a 500 alunos</option>
                                            <option value="Mais de 500 alunos">Mais de 500 alunos</option>
                                        </select>
                                        <span class="select-arrow-icon">
                                            <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 12 15 18 9"></polyline></svg>
                                        </span>
                                    </div>
                                </div>
                            </div>

                            <div class="pomaroli-onb-msg-alert" id="onbAlertBox"></div>
                        </form>
                    </div>

                </div>

                <!-- Footer de Ações Inferior -->
                <div class="pomaroli-onb-footer-actions">
                    <div class="pomaroli-onb-footer-left">
                        <button type="button" class="pomaroli-btn-nav pomaroli-btn-nav-prev" id="onbBtnPrev" style="visibility: hidden;" aria-label="Etapa Anterior">
                            <span class="btn-prev-icon">←</span>
                            <span class="btn-prev-label desktop-only"> Etapa Anterior</span>
                        </button>
                    </div>
                    <div class="pomaroli-onb-footer-right">
                        <button type="button" class="pomaroli-btn-nav pomaroli-btn-nav-next" id="onbBtnNext">
                            Próximo benefício <span class="arrow-icon">→</span>
                        </button>
                        <button type="button" class="pomaroli-btn-nav pomaroli-btn-nav-submit" id="onbBtnSubmit" style="display: none !important;">
                            <span class="btn-spinner"></span>
                            <span class="btn-text">Criar minha plataforma</span>
                        </button>
                    </div>
                </div>

            </div>
            </div> <!-- /.pomaroli-onb-main-body -->
            <div class="pomaroli-onb-scroll-fade" id="onbScrollFade"></div>
        </div>

        <script>
            window.pomaroliOnbConfig = {
                ajaxUrl: '<?php echo esc_url( $ajax_url ); ?>',
                nonce: '<?php echo esc_js( $nonce ); ?>',
                isRest: false
            };
        </script>
        <?php
        wp_enqueue_script(
            'pomaroli-onboarding-landing-js',
            plugin_dir_url( __FILE__ ) . 'public/js/onboarding-landing.js',
            array( 'jquery' ),
            INTERAGE_ONBOARDING_LANDING_VERSION . '.' . filemtime( plugin_dir_path( __FILE__ ) . 'public/js/onboarding-landing.js' ),
            true
        );

        return ob_get_clean();
    }
}

Interage_Onboarding_Landing_Plugin::get_instance();


add_action( 'wp_head', 'pomaroli_onboarding_anti_zoom_meta', 1 );
function pomaroli_onboarding_anti_zoom_meta() {
    echo '<meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no, viewport-fit=cover">' . "\n";
}

// Engine integrada de LPs ultra-rápidas, SEO, GEO (/llms.txt), UTM e Blog SSR
if ( file_exists( __DIR__ . '/lps-engine/pomaroli-lps.php' ) ) {
    require_once __DIR__ . '/lps-engine/pomaroli-lps.php';
}

/* ==========================================================================
   SEO TÉCNICO: SITEMAP NATIVO (wp-sitemap.xml) & NOINDEX OPERACIONAL
   ========================================================================== */

/**
 * Retorna os slugs de páginas operacionais internas excluídas da indexação.
 *
 * @return string[]
 */
function pomaroli_sitemaps_get_operational_slugs() {
    $slugs = array( 'dns', 'configuracao-dns', 'onboarding' );
    return apply_filters( 'pomaroli_noindex_slugs', $slugs );
}

/**
 * Verifica se um post/página deve receber noindex e sair do sitemap.
 *
 * @param int $post_id ID do post/página.
 * @return bool
 */
function pomaroli_is_noindex_post( $post_id = 0 ) {
    $post_id = absint( $post_id );
    if ( ! $post_id ) {
        return false;
    }

    // Nunca bloqueia a página inicial.
    $front_page_id = absint( get_option( 'page_on_front' ) );
    if ( $front_page_id && $post_id === $front_page_id ) {
        return false;
    }

    $slug = (string) get_post_field( 'post_name', $post_id );
    if ( '' !== $slug && in_array( $slug, pomaroli_sitemaps_get_operational_slugs(), true ) ) {
        return true;
    }

    $meta_box_val = (string) get_post_meta( $post_id, '_pomaroli_noindex', true );
    if ( '1' === $meta_box_val ) {
        return true;
    }

    $custom_val = strtolower( trim( (string) get_post_meta( $post_id, 'noindex', true ) ) );
    if ( in_array( $custom_val, array( '1', 'true', 'yes', 'sim' ), true ) ) {
        return true;
    }

    return false;
}

/**
 * 1. Remove provedores de usuários e taxonomias do wp-sitemap.xml,
 *    mantendo apenas posts (posts e pages).
 *
 * @param WP_Sitemaps_Provider|false $provider Provedor do sitemap.
 * @param string                     $name     Nome do provedor.
 * @return WP_Sitemaps_Provider|false
 */
add_filter( 'wp_sitemaps_add_provider', 'pomaroli_sitemaps_filter_providers', 10, 2 );
function pomaroli_sitemaps_filter_providers( $provider, $name ) {
    if ( 'users' === $name || 'taxonomies' === $name ) {
        return false;
    }
    return $provider;
}

/**
 * 2. Exclui páginas operacionais (dns, onboarding) e itens marcados com noindex
 *    da query do sitemap nativo.
 *
 * @param array  $args      Argumentos da WP_Query do sitemap.
 * @param string $post_type Post type atual ('post', 'page', etc.).
 * @return array
 */
add_filter( 'wp_sitemaps_posts_query_args', 'pomaroli_sitemaps_exclude_operational_pages', 10, 2 );
function pomaroli_sitemaps_exclude_operational_pages( $args, $post_type ) {
    if ( ! in_array( $post_type, array( 'post', 'page' ), true ) ) {
        return $args;
    }

    $excluded_ids  = array();
    $front_page_id = absint( get_option( 'page_on_front' ) );

    // Busca IDs pelos slugs operacionais (dns, configuracao-dns, onboarding).
    if ( 'page' === $post_type ) {
        foreach ( pomaroli_sitemaps_get_operational_slugs() as $slug ) {
            $page_obj = get_page_by_path( $slug, OBJECT, 'page' );
            if ( $page_obj && ! empty( $page_obj->ID ) ) {
                $excluded_ids[] = absint( $page_obj->ID );
            }
        }
    }

    // Busca IDs marcados com meta box (_pomaroli_noindex) ou campo personalizado (noindex).
    $noindex_query = new WP_Query(
        array(
            'post_type'              => $post_type,
            'post_status'            => 'publish',
            'posts_per_page'         => -1,
            'fields'                 => 'ids',
            'no_found_rows'          => true,
            'update_post_term_cache' => false,
            'meta_query'             => array(
                'relation' => 'OR',
                array(
                    'key'     => '_pomaroli_noindex',
                    'value'   => '1',
                    'compare' => '=',
                ),
                array(
                    'key'     => 'noindex',
                    'value'   => array( '1', 'true', 'yes', 'sim' ),
                    'compare' => 'IN',
                ),
            ),
        )
    );

    if ( ! empty( $noindex_query->posts ) ) {
        $excluded_ids = array_merge( $excluded_ids, array_map( 'absint', $noindex_query->posts ) );
    }

    // Garante que a página inicial nunca seja removida acidentalmente.
    if ( $front_page_id ) {
        $excluded_ids = array_diff( $excluded_ids, array( $front_page_id ) );
    }

    if ( ! empty( $excluded_ids ) ) {
        $current_not_in       = isset( $args['post__not_in'] ) && is_array( $args['post__not_in'] ) ? $args['post__not_in'] : array();
        $args['post__not_in'] = array_values( array_unique( array_merge( $current_not_in, $excluded_ids ) ) );
    }

    return $args;
}

/**
 * 3. Garante que a página inicial e os posts do blog tenham <lastmod> atualizado no sitemap.
 *
 * @param array   $entry     Dados da entrada do sitemap.
 * @param WP_Post $post      Objeto do post.
 * @param string  $post_type Tipo de post.
 * @return array
 */
add_filter( 'wp_sitemaps_posts_entry', 'pomaroli_sitemaps_add_lastmod', 10, 3 );
function pomaroli_sitemaps_add_lastmod( $entry, $post, $post_type ) {
    if ( $post instanceof WP_Post ) {
        $lastmod = get_post_modified_time( DATE_W3C, true, $post );
        if ( $lastmod ) {
            $entry['lastmod'] = $lastmod;
        }
    }
    return $entry;
}

/**
 * Injeta <meta name="robots" content="noindex, follow"> no wp_head para páginas
 * operacionais e conteúdos marcados com noindex.
 */
add_action( 'wp_head', 'pomaroli_output_noindex_meta', 1 );
function pomaroli_output_noindex_meta() {
    if ( is_admin() || ! is_singular() ) {
        return;
    }

    $post_id = get_queried_object_id();
    if ( pomaroli_is_noindex_post( $post_id ) ) {
        echo '<meta name="robots" content="noindex, follow" />' . "\n";
    }
}

/**
 * Meta box "Indexação (SEO)" para marcar qualquer post ou página como noindex.
 */
add_action( 'add_meta_boxes', 'pomaroli_register_noindex_metabox' );
function pomaroli_register_noindex_metabox() {
    foreach ( array( 'post', 'page' ) as $post_type ) {
        add_meta_box(
            'pomaroli_seo_noindex',
            'Indexação (SEO / Sitemap)',
            'pomaroli_render_noindex_metabox',
            $post_type,
            'side',
            'default'
        );
    }
}

/**
 * Renderiza a meta box de noindex.
 *
 * @param WP_Post $post Post atual.
 */
function pomaroli_render_noindex_metabox( $post ) {
    wp_nonce_field( 'pomaroli_save_noindex_meta', 'pomaroli_noindex_nonce' );
    $checked = ( '1' === (string) get_post_meta( $post->ID, '_pomaroli_noindex', true ) );
    ?>
    <p style="margin:0;">
        <label for="pomaroli_noindex_field">
            <input type="checkbox" id="pomaroli_noindex_field" name="pomaroli_noindex" value="1" <?php checked( $checked ); ?> />
            <strong>Ocultar dos buscadores (<code>noindex, follow</code>)</strong>
        </label>
    </p>
    <p class="description" style="margin:6px 0 0;">
        Remove esta página do <code>wp-sitemap.xml</code> e adiciona a meta tag <code>noindex, follow</code>.
    </p>
    <?php
}

/**
 * Salva o campo da meta box de noindex.
 *
 * @param int $post_id ID do post salvo.
 */
add_action( 'save_post', 'pomaroli_save_noindex_metabox' );
function pomaroli_save_noindex_metabox( $post_id ) {
    if ( ! isset( $_POST['pomaroli_noindex_nonce'] ) ) {
        return;
    }
    $nonce = sanitize_key( wp_unslash( $_POST['pomaroli_noindex_nonce'] ) );
    if ( ! wp_verify_nonce( $nonce, 'pomaroli_save_noindex_meta' ) ) {
        return;
    }
    if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
        return;
    }
    if ( ! current_user_can( 'edit_post', $post_id ) ) {
        return;
    }

    if ( ! empty( $_POST['pomaroli_noindex'] ) ) {
        update_post_meta( $post_id, '_pomaroli_noindex', '1' );
    } else {
        delete_post_meta( $post_id, '_pomaroli_noindex' );
    }
}

/**
 * 4. Nota no painel admin para limpar os permalinks após ativar/atualizar o plugin.
 */
register_activation_hook( __FILE__, 'pomaroli_sitemaps_set_permalink_notice' );
function pomaroli_sitemaps_set_permalink_notice() {
    update_option( 'pomaroli_flush_permalinks_notice', INTERAGE_ONBOARDING_LANDING_VERSION, false );
}

add_action( 'admin_notices', 'pomaroli_sitemaps_permalink_admin_notice' );
function pomaroli_sitemaps_permalink_admin_notice() {
    if ( ! current_user_can( 'manage_options' ) ) {
        return;
    }

    $saved_ver = (string) get_option( 'pomaroli_flush_permalinks_notice', '' );
    if ( '' === $saved_ver ) {
        // Exibe automaticamente após atualização via ZIP (que não dispara register_activation_hook).
        $seen_ver = (string) get_option( 'pomaroli_last_seen_version', '' );
        if ( INTERAGE_ONBOARDING_LANDING_VERSION !== $seen_ver ) {
            update_option( 'pomaroli_last_seen_version', INTERAGE_ONBOARDING_LANDING_VERSION, false );
            update_option( 'pomaroli_flush_permalinks_notice', INTERAGE_ONBOARDING_LANDING_VERSION, false );
            $saved_ver = INTERAGE_ONBOARDING_LANDING_VERSION;
        }
    }

    if ( '' === $saved_ver ) {
        return;
    }

    $screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
    if ( $screen && 'options-permalink' === $screen->id && isset( $_GET['settings-updated'] ) ) {
        delete_option( 'pomaroli_flush_permalinks_notice' );
        return;
    }

    if ( isset( $_GET['pomaroli_dismiss_permalink_notice'] ) && check_admin_referer( 'pomaroli_dismiss_permalink' ) ) {
        delete_option( 'pomaroli_flush_permalinks_notice' );
        return;
    }

    $permalink_url = admin_url( 'options-permalink.php' );
    $dismiss_url   = wp_nonce_url( add_query_arg( 'pomaroli_dismiss_permalink_notice', '1' ), 'pomaroli_dismiss_permalink' );
    ?>
    <div class="notice notice-info is-dismissible">
        <p>
            <strong>Pomaroli SEO &amp; Sitemap:</strong>
            Para aplicar as regras do <code>wp-sitemap.xml</code>, acesse
            <a href="<?php echo esc_url( $permalink_url ); ?>"><strong>Configurações → Links Permanentes</strong></a>
            e clique em <strong>Salvar Alterações</strong> (sem precisar mudar nenhuma opção).
            <a href="<?php echo esc_url( $dismiss_url ); ?>" style="margin-left:10px;">Dispensar aviso</a>
        </p>
    </div>
    <?php
}

/* ==========================================================================
   SEO DA PÁGINA INICIAL (TITLE, META DESCRIPTION & OPEN GRAPH SINCRONIZADOS)
   ========================================================================== */

/**
 * Título SEO oficial da página inicial.
 *
 * @return string
 */
function pomaroli_home_seo_title() {
    return 'Plataforma de Questões White-Label para Cursinhos e Mentores | Pomaroli';
}

/**
 * Meta description oficial da página inicial.
 *
 * @return string
 */
function pomaroli_home_seo_description() {
    return 'Tenha uma plataforma de questões white-label com a marca do seu cursinho ou mentoria. Entregue mais de 96 mil questões, simulados e métricas aos seus alunos.';
}

/**
 * 1. Define o título exato da Home com prioridade alta.
 *
 * @param string $title Título atual do documento.
 * @return string
 */
add_filter( 'pre_get_document_title', 'pomaroli_filter_home_document_title', 999 );
function pomaroli_filter_home_document_title( $title ) {
    if ( is_front_page() || is_home() ) {
        return pomaroli_home_seo_title();
    }
    return $title;
}

/**
 * 2 & 3. Injeta meta description, og:title e og:description sincronizados apenas na Home.
 */
add_action( 'wp_head', 'pomaroli_output_home_seo_meta', 1 );
function pomaroli_output_home_seo_meta() {
    if ( is_admin() || ( ! is_front_page() && ! is_home() ) ) {
        return;
    }

    $title       = pomaroli_home_seo_title();
    $description = pomaroli_home_seo_description();

    echo '<meta name="description" content="' . esc_attr( $description ) . '" />' . "\n";
    echo '<meta property="og:title" content="' . esc_attr( $title ) . '" />' . "\n";
    echo '<meta property="og:description" content="' . esc_attr( $description ) . '" />' . "\n";
    echo '<meta name="twitter:title" content="' . esc_attr( $title ) . '" />' . "\n";
    echo '<meta name="twitter:description" content="' . esc_attr( $description ) . '" />' . "\n";
}
