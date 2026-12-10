/**
 * Frontend Script: Onboarding Interativo para Donos de Cursinho
 * Layout 100vh Fullscreen Dividido em 2 Partes
 *
 * @package PomaroliQuestoes
 */

(function($) {
    'use strict';

    $(document).ready(function() {
        var $wrap = $('.pomaroli-onb-fullscreen-wrap');
        if (!$wrap.length) return;

        // Anexa ao body para cobrir 100% de qualquer container, tema ou Elementor
        if (!$wrap.parent().is('body')) {
            $wrap.appendTo('body');
        }

        // Trava de tela cheia
        $('html, body').addClass('pomaroli-onb-active');

        // Meta Theme Color escuro sincronizado com o fundo
        if (!$('meta[name="theme-color"]').length) {
            $('head').append('<meta name="theme-color" content="#0A0C12">');
        } else {
            $('meta[name="theme-color"]').attr('content', '#0A0C12');
        }

        var currentStep = 1;
        var totalSteps = 5;

        var $btnPrev = $('#onbBtnPrev');
        var $btnNext = $('#onbBtnNext');
        var $btnSubmit = $('#onbBtnSubmit');
        var $tagIndicator = $('#onbStepTagIndicator');
        var $alertBox = $('#onbAlertBox');

        var titles = [
            'ETAPA 01 DE 05 - SUA MARCA PRÓPRIA',
            'ETAPA 02 DE 05 - RETENÇÃO DE RECEITA',
            'ETAPA 03 DE 05 - BANCO DE QUESTÕES & IA',
            'ETAPA 04 DE 05 - CONTROLE DE TURMAS',
            'ETAPA 05 DE 05 - CADASTRO DO CURSINHO'
        ];

        // ==========================================================================
        // INDICADOR DE ROLAGEM: ESMAECIMENTO NA BASE QUE SOME AO ATINGIR O FIM
        // ==========================================================================
        function updateScrollFade() {
            var el = $('.pomaroli-onb-main-body').get(0);
            if (!el) return;
            // Verifica se o conteúdo transborda a área visível em mais de 8px
            var canScroll = el.scrollHeight > (el.clientHeight + 8);
            // Verifica se o usuário chegou próximo ao fim (tolerância de 12px)
            var isAtBottom = (el.scrollHeight - el.scrollTop - el.clientHeight) <= 12;

            if (canScroll && !isAtBottom) {
                $('#onbScrollFade').addClass('is-visible');
            } else {
                $('#onbScrollFade').removeClass('is-visible');
            }
        }

        // Listener passivo no scroll da área central
        var mainScrollEl = $('.pomaroli-onb-main-body').get(0);
        if (mainScrollEl) {
            mainScrollEl.addEventListener('scroll', updateScrollFade, { passive: true });
        }
        $(window).on('resize orientationchange', function() {
            setTimeout(updateScrollFade, 60);
        });

        // Atualização do Indicador Numeral e Progresso
        function updateStepUI() {
            // Atualiza numeral grande serifado e linha de progresso
            $('#onbStageNumBig').text('0' + currentStep);
            $('#onbMobileNum').text('0' + currentStep);
            var progressPct = (currentStep / totalSteps) * 100;
            $('#onbTrackProgress').css('width', progressPct + '%');

            // Atualiza segmentos estilo stories no mobile/tablet
            $('.onb-story-seg').each(function(index) {
                var stepNum = index + 1;
                if (stepNum <= currentStep) {
                    $(this).addClass('active');
                } else {
                    $(this).removeClass('active');
                }
            });

            // Reseta a rolagem da área de conteúdo central para o topo
            var $mainScroll = $('.pomaroli-onb-main-body');
            if ($mainScroll.length) {
                $mainScroll.scrollTop(0);
            }

            if ($tagIndicator.length) {
                $tagIndicator.text(titles[currentStep - 1] || ('ETAPA 0' + currentStep + ' DE 05'));
            }

            // Atualiza Ilustracoes da Esquerda
            for (var i = 1; i <= totalSteps; i++) {
                var $stage = $('#stageIllustration' + i);
                if ($stage.length) {
                    if (i === currentStep) {
                        $stage.addClass('active');
                    } else {
                        $stage.removeClass('active');
                    }
                }
            }

            // Atualiza Paineis da Direita
            for (var j = 1; j <= totalSteps; j++) {
                var $pane = $('#paneText' + j);
                if ($pane.length) {
                    if (j === currentStep) {
                        $pane.addClass('active');
                    } else {
                        $pane.removeClass('active');
                    }
                }
            }

            // Botoes de Navegacao (Exclusividade Rigorosa por Etapa)
            if (currentStep === 1) {
                $btnPrev.css('visibility', 'hidden').prop('disabled', true).addClass('is-disabled');
            } else {
                $btnPrev.css('visibility', 'visible').prop('disabled', false).removeClass('is-disabled');
            }

            // Realce inicial baseado no primeiro item com data-mockup-target do painel ativo
            var $currentPane = $('#paneText' + currentStep);
            var $initialItem = $currentPane.find('.pomaroli-onb-bullet-item').first();
            if ($initialItem.length && $initialItem.data('mockup-target')) {
                highlightMockupTarget($initialItem.data('mockup-target'));
            } else {
                $('.highlight-active').removeClass('highlight-active');
            }

            if (currentStep === totalSteps) {
                $btnNext.attr('style', 'display: none !important;');
                $btnSubmit.attr('style', 'display: inline-flex !important;');
                $('#onbBtnSkip').css('visibility', 'hidden');
            } else {
                $btnNext.attr('style', 'display: inline-flex !important;');
                $btnSubmit.attr('style', 'display: none !important;');
                $('#onbBtnSkip').css('visibility', 'visible');
            }

            // Reseta a rolagem da área central para o topo e atualiza o indicador de rolagem
            var $mainScroll = $('.pomaroli-onb-main-body');
            if ($mainScroll.length) {
                $mainScroll.scrollTop(0);
            }
            setTimeout(updateScrollFade, 60);
        }

        // Função de Realce do Mockup
        function highlightMockupTarget(targetId) {
            $('.highlight-active').removeClass('highlight-active');
            if (targetId) {
                var $target = $('#' + targetId);
                if ($target.length) {
                    $target.addClass('highlight-active');
                }
            }
        }

        // ==========================================================================
        // ROTAÇÃO AUTOMÁTICA DE BENEFÍCIOS A CADA 5s (COM PAUSA NO HOVER & REDUCED MOTION)
        // ==========================================================================
        var autoCycleTimer = null;
        var isUserHoveringList = false;
        var prefersReducedMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

        function startAutoBenefitCycle() {
            if (prefersReducedMotion) return;
            clearInterval(autoCycleTimer);
            autoCycleTimer = setInterval(function() {
                if (isUserHoveringList) return;
                var $currentPane = $('#paneText' + currentStep);
                var $items = $currentPane.find('.pomaroli-onb-bullet-item');
                if ($items.length <= 1) return;

                var currentIndex = $items.index($currentPane.find('.pomaroli-onb-bullet-item.active-item'));
                var nextIndex = (currentIndex + 1) % $items.length;
                var $nextItem = $items.eq(nextIndex);

                $items.removeClass('active-item featured');
                $nextItem.addClass('active-item');
                var targetId = $nextItem.data('mockup-target');
                if (targetId) {
                    highlightMockupTarget(targetId);
                }
            }, 5000);
        }

        // Realce no Hover/Focus dos Itens de Benefício da Lista
        $(document).on('mouseenter focusin', '.pomaroli-onb-bullet-item', function() {
            isUserHoveringList = true;
            var $item = $(this);
            var targetId = $item.data('mockup-target');
            var $list = $item.closest('.pomaroli-onb-bullet-list');
            
            // Atualiza classe ativa na lista
            $list.find('.pomaroli-onb-bullet-item').removeClass('active-item featured');
            $item.addClass('active-item');

            if (targetId) {
                highlightMockupTarget(targetId);
            }
        });

        $(document).on('mouseleave focusout', '.pomaroli-onb-bullet-list', function() {
            isUserHoveringList = false;
        });

        // Inicia o ciclo de rotação dos benefícios
        startAutoBenefitCycle();

        // ==========================================================================
        // MARCA ÚNICA E COERENTE: ACADEMIA JURÍDICA EM TODAS AS ETAPAS
        // ==========================================================================
        var defaultBrand = { name: 'ACADEMIA JURÍDICA', icon: '⚖', color: '#c084fc', slug: 'academia-juridica' };
        
        function applyUniformBrand() {
            var wrapEl = $wrap.get(0);
            if (wrapEl && wrapEl.style) {
                wrapEl.style.setProperty('--mock-brand', defaultBrand.color);
            }
        }
        applyUniformBrand();

        // ==========================================================================
        // ETAPA 5: SINCRONIZAÇÃO AO VIVO DO MOCKUP COM FORMULÁRIO DIGITADO
        // ==========================================================================
        var isSubdomainManuallyEdited = false;

        function getInitials(name) {
            if (!name) return 'AJ';
            var parts = name.split(/\s+/).filter(Boolean);
            if (parts.length === 1) return parts[0].substring(0, 2).toUpperCase();
            return (parts[0][0] + parts[parts.length - 1][0]).toUpperCase();
        }

        $('#onb_cursinho').on('input', function() {
            var val = $.trim($(this).val());
            if (val) {
                $('#mockupLiveCursinhoName').text(val.toUpperCase());
                $('#mockupLiveCursinhoInitials').text(getInitials(val));
                if (!isSubdomainManuallyEdited) {
                    var slug = val.toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '').replace(/[^a-z0-9]/g, '').substring(0, 24);
                    $('#onb_subdominio').val(slug);
                    $('#mockupLiveSubdomainUrl').text(slug ? slug : 'seucurso');
                    if (slug) {
                        $('#onb_subdominio').closest('.pomaroli-subdomain-wrapper').addClass('is-filled');
                    }
                }
            } else {
                $('#mockupLiveCursinhoName').text('SEU CURSO');
                $('#mockupLiveCursinhoInitials').text('SC');
                if (!isSubdomainManuallyEdited) {
                    $('#onb_subdominio').val('');
                    $('#mockupLiveSubdomainUrl').text('seucurso');
                    $('#onb_subdominio').closest('.pomaroli-subdomain-wrapper').removeClass('is-filled');
                }
            }
        });

        $('#onb_subdominio').on('input', function() {
            isSubdomainManuallyEdited = true;
            var raw = $(this).val();
            var sanitized = raw.toLowerCase().replace(/[^a-z0-9-]/g, '').replace(/^-+|-+$/g, '');
            $(this).val(sanitized);
            $('#mockupLiveSubdomainUrl').text(sanitized ? sanitized : 'seucurso');
        });

        // Máscara inteligente de Telefone / WhatsApp: (XX) XXXXX-XXXX ou (XX) XXXX-XXXX
        $('#onb_telefone').on('input', function() {
            var v = $(this).val().replace(/\D/g, '');
            if (v.length > 11) v = v.substring(0, 11);
            if (v.length > 10) {
                v = v.replace(/^(\d{2})(\d{5})(\d{4})/, '($1) $2-$3');
            } else if (v.length > 6) {
                v = v.replace(/^(\d{2})(\d{4})(\d{0,4})/, '($1) $2-$3');
            } else if (v.length > 2) {
                v = v.replace(/^(\d{2})(\d{0,5})/, '($1) $2');
            } else if (v.length > 0) {
                v = v.replace(/^(\d*)/, '($1');
            }
            $(this).val(v);
        });

        // Alternância de Mostrar/Ocultar Senha
        $('#btnTogglePassword').on('click', function(e) {
            e.preventDefault();
            var $pass = $('#onb_senha');
            var isPass = $pass.attr('type') === 'password';
            $pass.attr('type', isPass ? 'text' : 'password');
            if (isPass) {
                $(this).html('<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"></path><line x1="1" y1="23" x2="23" y2="23"></line></svg>');
            } else {
                $(this).html('<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" class="eye-open"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle></svg>');
            }
        });

        // Estados visuais dos campos (Preenchido / Erro)
        $('#pomaroliOnboardingForm input, #pomaroliOnboardingForm select').on('blur change', function() {
            var $el = $(this);
            if ($.trim($el.val())) {
                $el.addClass('is-filled').removeClass('has-error');
                $el.closest('.pomaroli-subdomain-wrapper').addClass('is-filled').removeClass('has-error');
            } else {
                $el.removeClass('is-filled');
                $el.closest('.pomaroli-subdomain-wrapper').removeClass('is-filled');
            }
        });

        // Botoes Proximo / Anterior
        $btnNext.on('click', function(e) {
            e.preventDefault();
            if (currentStep < totalSteps) {
                currentStep++;
                updateStepUI();
            }
        });

        $btnPrev.on('click', function(e) {
            e.preventDefault();
            if (currentStep > 1) {
                currentStep--;
                updateStepUI();
            }
        });

        // Clique nos marcadores
        $wrap.on('click', '.pomaroli-onb-dot-nav', function(e) {
            e.preventDefault();
            var s = parseInt($(this).attr('data-step'), 10);
            if (s) {
                currentStep = s;
                updateStepUI();
            }
        });

        // Clique nos segmentos de stories no mobile/tablet
        $(document).on('click', '.onb-story-seg', function(e) {
            e.preventDefault();
            var s = parseInt($(this).attr('data-step'), 10);
            if (s && s >= 1 && s <= totalSteps) {
                currentStep = s;
                updateStepUI();
            }
        });

        // Botão Pular (leva direto ao cadastro final da etapa 5)
        $(document).on('click', '#onbBtnSkip', function(e) {
            e.preventDefault();
            currentStep = totalSteps;
            updateStepUI();
        });

        // ==========================================================================
        // GESTOS DE SWIPE HORIZONTAL NO CELULAR: LISTENERS PASSIVOS & SEM TRAVAR ROLAGEM
        // ==========================================================================
        var touchStartX = 0;
        var touchStartY = 0;
        var touchStartTime = 0;

        var rawWrapEl = $wrap.get(0);
        if (rawWrapEl) {
            // Listener passivo: o navegador rola verticalmente a 60fps sem qualquer travamento
            rawWrapEl.addEventListener('touchstart', function(e) {
                var t = e.touches[0] || e.changedTouches[0];
                if (!t) return;
                touchStartX = t.pageX;
                touchStartY = t.pageY;
                touchStartTime = Date.now();
            }, { passive: true });

            rawWrapEl.addEventListener('touchend', function(e) {
                if ($(e.target).closest('input, select, textarea, button, a, label').length) return;
                var t = e.changedTouches[0] || e.touches[0];
                if (!t) return;
                var diffX = t.pageX - touchStartX;
                var diffY = t.pageY - touchStartY;
                var elapsed = Date.now() - touchStartTime;

                // O gesto só é acionado quando o movimento horizontal domina estritamente (|dx| > 50px e |dx| > 1.5x |dy|)
                if (Math.abs(diffX) > 50 && Math.abs(diffX) > (1.5 * Math.abs(diffY)) && elapsed < 800) {
                    if (diffX < 0) {
                        // Swipe para esquerda -> Próximo benefício
                        if (currentStep < totalSteps) {
                            currentStep++;
                            updateStepUI();
                        }
                    } else {
                        // Swipe para direita -> Benefício anterior
                        if (currentStep > 1) {
                            currentStep--;
                            updateStepUI();
                        }
                    }
                }
            }, { passive: true });
        }

        // Navegação por teclado (Acessibilidade: Setas Esquerda/Direita)
        // Desativados quando foco dentro de inputs/selects
        $(document).on('keydown', function(e) {
            if ($(e.target).is('input, select, textarea')) return;
            if (e.key === 'ArrowRight') {
                if (currentStep < totalSteps) {
                    currentStep++;
                    updateStepUI();
                }
            } else if (e.key === 'ArrowLeft') {
                if (currentStep > 1) {
                    currentStep--;
                    updateStepUI();
                }
            }
        });

        // Envio AJAX de Cadastro com Estados Loading/Sucesso no Botão
        $btnSubmit.on('click', function(e) {
            e.preventDefault();

            var $inputCursinho = $('#onb_cursinho');
            var $inputSubdominio = $('#onb_subdominio');
            var $inputGestor = $('#onb_gestor');
            var $inputEmail = $('#onb_email');
            var $inputTelefone = $('#onb_telefone');
            var $inputSenha = $('#onb_senha');
            var $selectQtd = $('#onb_qtd_alunos');

            var cursinho = $.trim($inputCursinho.val());
            var subdominioVal = $.trim($inputSubdominio.val());
            var gestor = $.trim($inputGestor.val());
            var email = $.trim($inputEmail.val());
            var telefone = $.trim($inputTelefone.val());
            var senha = $inputSenha.val();
            var qtdAlunos = $selectQtd.val();
            if (!subdominioVal) {
                subdominioVal = cursinho.toLowerCase().replace(/[^a-z0-9]/g, '-').replace(/-+/g, '-').replace(/^-|-$/g, '');
            }

            $alertBox.removeClass('is-error is-success').empty().hide();
            $('#pomaroliOnboardingForm .has-error').removeClass('has-error');

            var hasError = false;
            if (!cursinho) { $inputCursinho.addClass('has-error'); hasError = true; }
            if (!subdominioVal) { $inputSubdominio.addClass('has-error'); hasError = true; }
            if (!gestor) { $inputGestor.addClass('has-error'); hasError = true; }
            if (!email) { $inputEmail.addClass('has-error'); hasError = true; }
            if (!telefone) { $inputTelefone.addClass('has-error'); hasError = true; }
            if (!senha) { $inputSenha.addClass('has-error'); hasError = true; }

            if (hasError) {
                $alertBox.addClass('is-error').text('Por favor, preencha todos os campos obrigatórios marcados.').show();
                return;
            }

            if (senha.length < 6) {
                $inputSenha.addClass('has-error');
                $alertBox.addClass('is-error').text('A senha precisa ter no mínimo 6 dígitos.').show();
                return;
            }

            // Estado Loading no botão
            $btnSubmit.prop('disabled', true).addClass('is-loading').removeClass('is-success');
            $btnSubmit.find('.btn-text').text('Criando sua plataforma...');

            var postData = {
                action: 'interage_cadastrar_gestor_onboarding',
                nonce: (window.pomaroliOnbConfig && window.pomaroliOnbConfig.nonce) ? window.pomaroliOnbConfig.nonce : '',
                nome_cursinho: cursinho,
                subdominio: subdominioVal,
                gestor_nome: gestor,
                email: email,
                telefone: telefone,
                senha: senha,
                qtd_alunos: qtdAlunos
            };

            var isRestApi = !!(window.pomaroliOnbConfig && window.pomaroliOnbConfig.isRest);
            var ajaxEndpoint = (window.pomaroliOnbConfig && window.pomaroliOnbConfig.ajaxUrl) ? window.pomaroliOnbConfig.ajaxUrl : '/wp-admin/admin-ajax.php';

            var ajaxOptions = {
                url: ajaxEndpoint,
                type: 'POST',
                data: isRestApi ? JSON.stringify(postData) : postData,
                contentType: isRestApi ? 'application/json; charset=utf-8' : 'application/x-www-form-urlencoded; charset=UTF-8',
                success: function(resp) {
                    if (typeof resp === 'string') {
                        try { resp = JSON.parse(resp); } catch(err) {}
                    }
                    if (resp && resp.success) {
                        // Estado Sucesso no botão
                        $btnSubmit.removeClass('is-loading').addClass('is-success');
                        $btnSubmit.find('.btn-text').text('✓ Plataforma ativada!');
                        $alertBox.addClass('is-success').text(resp.data && resp.data.message ? resp.data.message : 'Conta criada com sucesso! Redirecionando...').show();
                        setTimeout(function() {
                            var redirectUrl = (resp.data && resp.data.redirect_url) ? resp.data.redirect_url : '/gestor';
                            window.location.href = redirectUrl;
                        }, 1200);
                    } else {
                        $btnSubmit.prop('disabled', false).removeClass('is-loading is-success');
                        $btnSubmit.find('.btn-text').text('Criar minha plataforma');
                        var msg = (resp && resp.data && resp.data.message) ? resp.data.message : 'Ocorreu um erro ao criar a conta. Tente novamente.';
                        $alertBox.addClass('is-error').text(msg).show();
                    }
                },
                error: function(xhr) {
                    $btnSubmit.prop('disabled', false).removeClass('is-loading is-success');
                    $btnSubmit.find('.btn-text').text('Criar minha plataforma');
                    var errTxt = 'Erro de conexão com o servidor. Tente novamente.';
                    if (xhr && xhr.responseJSON && xhr.responseJSON.data && xhr.responseJSON.data.message) {
                        errTxt = xhr.responseJSON.data.message;
                    }
                    $alertBox.addClass('is-error').text(errTxt).show();
                }
            };

            $.ajax(ajaxOptions);
        });

        // ==========================================================================
        // GESTÃO INTELIGENTE DE TECLADO VIRTUAL NO MOBILE (PASSO 05 / FORMULÁRIO)
        // ==========================================================================
        var isKeyboardOpen = false;

        function setKeyboardActive(active, targetEl) {
            if (window.innerWidth >= 768) return;
            if (active) {
                isKeyboardOpen = true;
                $wrap.addClass('onb-keyboard-active');
                $('html, body').addClass('onb-keyboard-active');
                if (targetEl && targetEl.scrollIntoView) {
                    setTimeout(function() {
                        targetEl.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    }, 150);
                }
            } else {
                isKeyboardOpen = false;
                $wrap.removeClass('onb-keyboard-active');
                $('html, body').removeClass('onb-keyboard-active');
            }
            setTimeout(updateScrollFade, 120);
        }

        $('#pomaroliOnboardingForm').on('focusin', 'input, select, textarea', function() {
            setKeyboardActive(true, this);
        });

        $('#pomaroliOnboardingForm').on('focusout', 'input, select, textarea', function() {
            setTimeout(function() {
                var active = document.activeElement;
                if (!$(active).is('#pomaroliOnboardingForm input, #pomaroliOnboardingForm select, #pomaroliOnboardingForm textarea')) {
                    setKeyboardActive(false, null);
                }
            }, 100);
        });

        if (window.visualViewport) {
            window.visualViewport.addEventListener('resize', function() {
                if (window.innerWidth >= 768) return;
                var currentVpHeight = window.visualViewport.height;
                if (currentVpHeight < (window.innerHeight - 120)) {
                    var act = document.activeElement;
                    setKeyboardActive(true, act && $(act).is('input, select, textarea') ? act : null);
                } else {
                    if (isKeyboardOpen && !$(document.activeElement).is('input, select, textarea')) {
                        setKeyboardActive(false, null);
                    }
                }
            });
        }

        updateStepUI();
    });
})(jQuery);
