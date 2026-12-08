/**
 * Presença+ — melhorias de usabilidade da área administrativa.
 *
 *  - Alterações não salvas (H3): formulários com [data-alteracoes] avisam antes de sair/trocar de tela.
 *  - Atualização automática (H1): formulários [data-auto-submit] recarregam ao mudar um campo.
 *  - Confirmação clara (H5): substitui o confirm() do navegador por uma janela com título e botões explícitos.
 *  - Ajuda (H10): dicas rápidas que podem ser ocultadas e guia inicial na primeira visita.
 */
(function ($, window) {
    'use strict';

    var storage = {
        get: function (k) { try { return window.localStorage.getItem(k); } catch (e) { return null; } },
        set: function (k, v) { try { window.localStorage.setItem(k, v); } catch (e) { /* modo privado */ } },
        remove: function (k) { try { window.localStorage.removeItem(k); } catch (e) { /* modo privado */ } }
    };

    var UX = window.PresencaUX = {
        alterado: false,
        mensagemSaida: 'Há alterações não salvas. Se sair agora, elas serão perdidas.',

        marcarAlterado: function (valor) {
            UX.alterado = valor !== false;
            $('body').toggleClass('ux-alterado', UX.alterado);
            $('[data-indicador-alteracoes]').toggle(UX.alterado);
        },

        /** Pergunta antes de descartar alterações. Chama `continuar` se o usuário confirmar. */
        confirmarDescarte: function (continuar, cancelar) {
            if (!UX.alterado) {
                continuar();
                return;
            }
            UX.confirmar({
                titulo: 'Descartar alterações?',
                mensagem: UX.mensagemSaida,
                botao: 'Sair sem salvar',
                classeBotao: 'btn-perigo',
                icone: 'fa-exclamation-triangle'
            }, function () {
                UX.marcarAlterado(false);
                continuar();
            }, cancelar);
        },

        /** Janela de confirmação (Bootstrap). */
        confirmar: function (opcoes, ok, cancelar) {
            var $m = $('#ux-confirmacao');
            $m.find('.ux-confirmacao__titulo').text(opcoes.titulo || 'Confirmar');
            $m.find('.ux-confirmacao__mensagem').text(opcoes.mensagem || '');
            $m.find('.ux-confirmacao__icone').attr('class', 'ux-confirmacao__icone fa ' + (opcoes.icone || 'fa-question-circle'));
            var $ok = $m.find('.ux-confirmacao__ok');
            $ok.text(opcoes.botao || 'Confirmar').attr('class', 'btn ux-confirmacao__ok ' + (opcoes.classeBotao || 'btn-primary'));

            var confirmado = false;
            $ok.off('click.ux').on('click.ux', function () {
                confirmado = true;
                $m.modal('hide');
            });
            $m.off('hidden.bs.modal.ux').on('hidden.bs.modal.ux', function () {
                if (confirmado) {
                    ok && ok();
                } else {
                    cancelar && cancelar();
                }
            });
            $m.off('shown.bs.modal.ux').on('shown.bs.modal.ux', function () {
                $m.find('.ux-confirmacao__cancelar').trigger('focus');
            });
            $m.modal('show');
        }
    };

    // ------------------------------------------------------------------ H5: confirmação clara
    // Links com data-confirm podem informar data-confirm-titulo / data-confirm-botao.
    var origemConfirmacao = null;
    $(document).on('mousedown keydown', '[data-confirm]', function () {
        origemConfirmacao = $(this);
    });
    if (window.yii) {
        window.yii.confirm = function (mensagem, ok, cancelar) {
            var $el = origemConfirmacao || $();
            var perigoso = ($el.data('method') || '').toLowerCase() === 'post' && /exclu/i.test($el.attr('href') || '');
            UX.confirmar({
                titulo: $el.data('confirm-titulo') || (perigoso ? 'Confirmar exclusão' : 'Confirmar'),
                mensagem: mensagem,
                botao: $el.data('confirm-botao') || (perigoso ? 'Excluir' : 'Confirmar'),
                classeBotao: perigoso ? 'btn-perigo' : 'btn-primary',
                icone: perigoso ? 'fa-trash' : 'fa-question-circle'
            }, ok, cancelar);
        };
    }

    // ------------------------------------------------------------------ H3: alterações não salvas
    $(document).on('input change', 'form[data-alteracoes] :input', function (e) {
        if (e.originalEvent || $(this).is('select, [type=hidden]')) {
            UX.marcarAlterado(true);
        }
    });
    $(document).on('submit', 'form[data-alteracoes]', function () {
        UX.marcarAlterado(false);
    });
    $(window).on('beforeunload', function () {
        if (UX.alterado) {
            return UX.mensagemSaida;
        }
    });
    // Links internos (menu, voltar, cancelar...) pedem confirmação se houver alterações
    $(document).on('click', 'a[href]', function (e) {
        var $a = $(this);
        var href = $a.attr('href');
        if (!UX.alterado || !href || href.charAt(0) === '#' || $a.is('[data-method], [data-toggle], [target=_blank]')
            || href.indexOf('javascript:') === 0) {
            return;
        }
        e.preventDefault();
        UX.confirmarDescarte(function () {
            window.location.href = href;
        });
    });

    // ------------------------------------------------------------------ H1: atualização automática
    $(document).on('change', 'form[data-auto-submit] :input', function () {
        var $form = $(this).closest('form');
        if ($form.data('ux-enviando')) {
            return;
        }
        var anterior = $(this).data('ux-valor-anterior');
        var $campo = $(this);
        UX.confirmarDescarte(function () {
            $form.data('ux-enviando', true);
            $form.find('[data-auto-submit-status]').show();
            $form.trigger('submit');
        }, function () {
            // Desfaz a troca se o usuário preferir continuar editando
            if (anterior !== undefined) {
                $campo.val(anterior).trigger('change.select2');
            }
        });
    });
    $(document).on('focus select2:opening', 'form[data-auto-submit] :input', function () {
        $(this).data('ux-valor-anterior', $(this).val());
    });

    // ------------------------------------------------------------------ H10: dicas rápidas
    function atualizarDicas() {
        var ocultas = 0;
        $('.dica-rapida[data-dica]').each(function () {
            var oculta = storage.get('presenca.dica.' + $(this).data('dica')) === 'oculta';
            $(this).toggle(!oculta);
            ocultas += oculta ? 1 : 0;
        });
        $('[data-mostrar-dicas]').toggle(ocultas > 0);
    }
    $(document).on('click', '.dica-rapida__fechar', function () {
        storage.set('presenca.dica.' + $(this).closest('.dica-rapida').data('dica'), 'oculta');
        atualizarDicas();
    });
    $(document).on('click', '[data-mostrar-dicas]', function (e) {
        e.preventDefault();
        $('.dica-rapida[data-dica]').each(function () {
            storage.remove('presenca.dica.' + $(this).data('dica'));
        });
        atualizarDicas();
    });

    // ------------------------------------------------------------------ H10: guia inicial
    $(document).on('click', '[data-abrir-guia]', function (e) {
        e.preventDefault();
        $('#guia-inicial').modal('show');
    });
    $(document).on('hidden.bs.modal', '#guia-inicial', function () {
        storage.set('presenca.guiaVisto', '1');
    });

    $(function () {
        atualizarDicas();
        if ($('#guia-inicial').length && !storage.get('presenca.guiaVisto')) {
            $('#guia-inicial').modal('show');
        }
    });
})(jQuery, window);
