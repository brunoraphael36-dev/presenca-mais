<?php

/* @var $this yii\web\View */
/* @var $searchModel app\modules\participante\models\ParticipanteSearch */
/* @var $grupos app\models\Grupo[] */
/* @var $grupo app\models\Grupo|null */
/* @var $data DateTime|null */
/* @var $dataBr string */
/* @var $filtrou bool */
/* @var $erros array */
/* @var $participantes app\models\Participante[] */
/* @var $registros app\models\Presenca[] matrícula => registro salvo */

use app\components\helpers\UxHelper;
use yii\helpers\Html;
use yii\helpers\Json;
use yii\helpers\Url;

$this->title = 'Registrar Presença';
$this->params['breadcrumbs'][] = ['label' => 'Presença', 'url' => ['index']];
$this->params['breadcrumbs'][] = 'Registrar presença';

$chamadaPronta = $grupo && $data && empty($erros);
$jaRegistrada = !empty($registros);

$normalizar = function ($v) {
    $mapa = ['1' => 1, 'Presente' => 1, '0' => 0, 'Faltou' => 0, '2' => 2, 'Falta Justificada' => 2];
    $v = trim((string)$v);
    return isset($mapa[$v]) ? $mapa[$v] : null;
};
?>

<?= $this->render('@app/views/layouts/partials/_dica', [
    'id' => 'presenca-chamada',
    'titulo' => 'Como fazer a chamada',
    'itens' => [
        'Escolha o <strong>grupo</strong> e a <strong>data</strong>: a lista carrega sozinha.',
        'Todos começam como <strong>Presente</strong>. Marque só quem faltou e use <strong>Justificar</strong> quando houver motivo.',
        'Atalhos: <kbd>↑</kbd> <kbd>↓</kbd> mudam de linha, <kbd>P</kbd> presente, <kbd>F</kbd> faltou, <kbd>J</kbd> justificar, <kbd>Ctrl</kbd>+<kbd>S</kbd> salva.',
    ],
]) ?>

<div class="panel panel-default">
    <div class="panel-heading"><strong><span class="passo">1</span> Escolha o grupo e a data</strong></div>
    <div class="panel-body">
        <?= $this->render('_searchform', [
            'model' => $searchModel,
            'grupos' => $grupos,
            'dataBr' => $dataBr,
            'erros' => $erros,
        ]) ?>
    </div>
</div>

<?php if (!$chamadaPronta): ?>
    <div class="panel panel-default">
        <div class="panel-body">
            <div class="estado-vazio">
                <?php if ($filtrou && $erros): ?>
                    <i class="fa fa-hand-o-up estado-vazio__icone text-warning" aria-hidden="true"></i>
                    <h4>Falta pouco para carregar a chamada</h4>
                    <p>Corrija o que está destacado acima:</p>
                    <ul class="estado-vazio__lista">
                        <?php foreach ($erros as $e): ?>
                            <li><?= Html::encode($e) ?></li>
                        <?php endforeach; ?>
                    </ul>
                <?php else: ?>
                    <i class="fa fa-list-alt estado-vazio__icone" aria-hidden="true"></i>
                    <h4>Selecione o grupo e a data do encontro</h4>
                    <p>A lista de participantes aparece aqui assim que os dois campos estiverem preenchidos.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>

<?php elseif (empty($participantes)): ?>
    <div class="panel panel-default">
        <div class="panel-body">
            <div class="estado-vazio">
                <i class="fa fa-users estado-vazio__icone" aria-hidden="true"></i>
                <h4>O grupo "<?= Html::encode($grupo->descricao) ?>" ainda não tem participantes</h4>
                <p>Cadastre os participantes deste grupo para poder registrar a presença.</p>
                <?= Html::a('<i class="fa fa-user-plus"></i> Cadastrar participante neste grupo',
                    ['/participante/default/criar', 'grupoId' => $grupo->id], ['class' => 'btn btn-danger']) ?>
            </div>
        </div>
    </div>

<?php else: ?>
    <div class="panel panel-default chamada" id="chamada"
         data-url="<?= Url::to(['criar']) ?>"
         data-grupo="<?= (int)$grupo->id ?>"
         data-data="<?= Html::encode($dataBr) ?>">
        <div class="panel-heading chamada__cabecalho">
            <div>
                <strong><span class="passo">2</span> Chamada de <?= Html::encode(UxHelper::dataPorExtenso($data)) ?></strong>
                <span class="chamada__grupo"><i class="fa fa-users"></i> <?= Html::encode($grupo->descricao) ?></span>
            </div>
            <?php if ($jaRegistrada): ?>
                <span class="label label-info"><i class="fa fa-pencil"></i> Chamada já registrada · editando</span>
            <?php else: ?>
                <span class="label label-warning"><i class="fa fa-exclamation-circle"></i> Nova chamada · ainda não salva</span>
            <?php endif; ?>
        </div>

        <div class="chamada__barra">
            <div class="chamada__lote" role="group" aria-label="Ações em lote">
                <span class="chamada__rotulo">Marcar todos:</span>
                <button type="button" class="btn btn-default btn-sm" data-lote="1"><i class="fa fa-check text-success"></i> Presentes</button>
                <button type="button" class="btn btn-default btn-sm" data-lote="0"><i class="fa fa-times text-danger"></i> Faltaram</button>
            </div>
            <div class="chamada__resumo" aria-live="polite">
                <span class="resumo-item resumo-item--presente"><strong data-contador="1">0</strong> presentes</span>
                <span class="resumo-item resumo-item--faltou"><strong data-contador="0">0</strong> faltas</span>
                <span class="resumo-item resumo-item--justificada"><strong data-contador="2">0</strong> justificadas</span>
                <span class="resumo-item">de <strong><?= count($participantes) ?></strong></span>
            </div>
        </div>

        <div class="table-responsive">
            <table class="table table-hover chamada__tabela">
                <thead>
                <tr>
                    <th class="col-num">#</th>
                    <th>Participante</th>
                    <th>Presença</th>
                    <th>Situação salva</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($participantes as $i => $p): ?>
                    <?php
                    $reg = isset($registros[(string)$p->matricula]) ? $registros[(string)$p->matricula] : null;
                    $salvo = $reg ? $normalizar($reg->presenca) : null;
                    $valor = $salvo === null ? 1 : $salvo; // sem registro: começa como Presente
                    $just = $reg && $salvo === 2 ? (string)$reg->justificativa : '';
                    ?>
                    <tr class="chamada__linha" tabindex="0"
                        data-matricula="<?= Html::encode($p->matricula) ?>"
                        data-nome="<?= Html::encode($p->nome) ?>"
                        data-valor="<?= $valor ?>"
                        data-salvo="<?= $salvo === null ? '' : $salvo ?>"
                        data-justificativa="<?= Html::encode($just) ?>"
                        data-justificativa-salva="<?= Html::encode($just) ?>">
                        <td class="col-num"><?= $i + 1 ?></td>
                        <td><?= UxHelper::nomeComCodigo($p->nome, $p->matricula) ?></td>
                        <td>
                            <div class="chamada__opcoes" role="radiogroup" aria-label="Presença de <?= Html::encode($p->nome) ?>">
                                <button type="button" class="opcao opcao--presente" data-opcao="1" role="radio" title="Presente (P)">
                                    <i class="fa fa-check" aria-hidden="true"></i> Presente
                                </button>
                                <button type="button" class="opcao opcao--faltou" data-opcao="0" role="radio" title="Faltou (F)">
                                    <i class="fa fa-times" aria-hidden="true"></i> Faltou
                                </button>
                                <button type="button" class="opcao opcao--justificada" data-opcao="2" role="radio" title="Falta justificada (J)">
                                    <i class="fa fa-file-text-o" aria-hidden="true"></i> Justificar
                                </button>
                            </div>
                            <div class="chamada__justificativa"></div>
                        </td>
                        <td class="chamada__salvo"><?= UxHelper::seloPresenca($salvo === null ? null : $salvo) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <div class="panel-footer chamada__rodape">
            <span class="indicador-alteracoes" data-indicador-alteracoes style="display:none">
                <i class="fa fa-circle"></i> Alterações não salvas
            </span>
            <div class="chamada__mensagem" role="status" aria-live="polite"></div>
            <div class="chamada__botoes">
                <?= Html::a('<i class="fa fa-arrow-left"></i> Voltar', ['index'], ['class' => 'btn btn-default']) ?>
                <?= Html::button('<i class="fa fa-floppy-o"></i> Salvar presença', [
                    'class' => 'btn btn-danger btn-lg',
                    'id' => 'btn-salvar-todos',
                    'title' => 'Salvar (Ctrl+S)',
                ]) ?>
            </div>
        </div>
    </div>

    <!-- Justificativa da falta -->
    <div class="modal fade" id="modal-justificativa" tabindex="-1" role="dialog" aria-labelledby="modal-justificativa-titulo">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <button type="button" class="close" data-dismiss="modal" aria-label="Fechar"><span aria-hidden="true">&times;</span></button>
                    <h4 class="modal-title" id="modal-justificativa-titulo">Justificar falta</h4>
                </div>
                <div class="modal-body">
                    <p class="text-muted" id="modal-justificativa-nome"></p>
                    <div class="form-group">
                        <label for="input-justificativa" class="control-label">Motivo da falta <span class="obrigatorio">*</span></label>
                        <textarea id="input-justificativa" class="form-control" rows="3" maxlength="255"
                                  placeholder="Ex.: consulta médica, viagem com a família, prova na escola"></textarea>
                        <p class="help-block" id="justificativa-erro" style="display:none">
                            <i class="fa fa-exclamation-circle"></i> Informe o motivo para justificar a falta.
                        </p>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">Cancelar</button>
                    <button type="button" class="btn btn-danger" id="btn-salvar-justificativa">Justificar falta</button>
                </div>
            </div>
        </div>
    </div>
<?php endif; ?>

<?php
if ($chamadaPronta && $participantes) {
    $rotulos = Json::htmlEncode([
        '1' => UxHelper::seloPresenca(1),
        '0' => UxHelper::seloPresenca(0),
        '2' => UxHelper::seloPresenca(2),
    ]);
    $this->registerJs(<<<JS
(function () {
    var UX = window.PresencaUX;
    var \$chamada = $('#chamada');
    var \$linhas = \$chamada.find('.chamada__linha');
    var selos = {$rotulos};
    var linhaJustificando = null;

    function esc(t) { return $('<div/>').text(t).html(); }

    function render(\$tr) {
        var v = String(\$tr.attr('data-valor'));
        \$tr.find('.opcao').each(function () {
            var ativo = String($(this).data('opcao')) === v;
            $(this).toggleClass('is-ativo', ativo).attr('aria-checked', ativo ? 'true' : 'false');
        });
        var j = \$tr.attr('data-justificativa') || '';
        \$tr.find('.chamada__justificativa').html(v === '2' && j
            ? '<i class="fa fa-comment-o"></i> ' + esc(j) + ' · <a href="#" class="editar-justificativa">editar</a>' : '');
        var mudou = v !== String(\$tr.attr('data-salvo')) || (v === '2' && j !== (\$tr.attr('data-justificativa-salva') || ''));
        \$tr.toggleClass('is-alterada', mudou);
    }

    function atualizarResumo() {
        var c = {'0': 0, '1': 0, '2': 0}, alterado = false;
        \$linhas.each(function () {
            c[String($(this).attr('data-valor'))]++;
            alterado = alterado || $(this).hasClass('is-alterada');
        });
        $.each(c, function (k, n) { \$chamada.find('[data-contador="' + k + '"]').text(n); });
        UX.marcarAlterado(alterado);
    }

    function definir(\$tr, valor) {
        if (String(valor) === '2') {
            abrirJustificativa(\$tr);
            return;
        }
        \$tr.attr('data-valor', valor).attr('data-justificativa', '');
        render(\$tr);
        atualizarResumo();
    }

    function abrirJustificativa(\$tr) {
        linhaJustificando = \$tr;
        $('#modal-justificativa-nome').text(\$tr.data('nome'));
        $('#input-justificativa').val(\$tr.attr('data-justificativa') || '');
        $('#justificativa-erro').hide().closest('.form-group').removeClass('has-error');
        $('#modal-justificativa').modal('show');
    }

    $('#modal-justificativa').on('shown.bs.modal', function () { $('#input-justificativa').trigger('focus'); });
    $('#modal-justificativa').on('hidden.bs.modal', function () { if (linhaJustificando) { linhaJustificando.trigger('focus'); } });

    $('#btn-salvar-justificativa').on('click', function () {
        var texto = $.trim($('#input-justificativa').val());
        if (!texto) {
            $('#justificativa-erro').show().closest('.form-group').addClass('has-error');
            $('#input-justificativa').trigger('focus');
            return;
        }
        linhaJustificando.attr('data-valor', 2).attr('data-justificativa', texto);
        render(linhaJustificando);
        atualizarResumo();
        $('#modal-justificativa').modal('hide');
    });
    $('#input-justificativa').on('keydown', function (e) {
        if (e.key === 'Enter' && !e.shiftKey) { e.preventDefault(); $('#btn-salvar-justificativa').trigger('click'); }
    });

    \$chamada.on('click', '.opcao', function () {
        var \$tr = $(this).closest('tr');
        \$tr.trigger('focus');
        definir(\$tr, $(this).data('opcao'));
    });
    \$chamada.on('click', '.editar-justificativa', function (e) {
        e.preventDefault();
        abrirJustificativa($(this).closest('tr'));
    });

    // Ações em lote: não sobrescrevem faltas justificadas
    \$chamada.on('click', '[data-lote]', function () {
        var v = String($(this).data('lote'));
        \$linhas.each(function () {
            if (String($(this).attr('data-valor')) !== '2') {
                $(this).attr('data-valor', v).attr('data-justificativa', '');
                render($(this));
            }
        });
        atualizarResumo();
    });

    // Atalhos de teclado na linha focada
    \$chamada.on('keydown', '.chamada__linha', function (e) {
        if (e.ctrlKey || e.metaKey || e.altKey) { return; }
        var \$tr = $(this), k = e.key.toLowerCase();
        if (k === 'arrowdown' || k === 'arrowup') {
            e.preventDefault();
            var \$alvo = k === 'arrowdown' ? \$tr.next() : \$tr.prev();
            if (\$alvo.length) { \$alvo.trigger('focus'); }
        } else if (k === 'p') {
            e.preventDefault(); definir(\$tr, 1); \$tr.next().trigger('focus');
        } else if (k === 'f') {
            e.preventDefault(); definir(\$tr, 0); \$tr.next().trigger('focus');
        } else if (k === 'j') {
            e.preventDefault(); definir(\$tr, 2);
        }
    });

    $(document).on('keydown', function (e) {
        if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 's') {
            e.preventDefault();
            if (!$('#modal-justificativa').hasClass('in')) { $('#btn-salvar-todos').trigger('click'); }
        }
    });

    function mensagem(tipo, html) {
        \$chamada.find('.chamada__mensagem').html('<div class="alert alert-' + tipo + ' alert-compacto">' + html + '</div>');
    }

    $('#btn-salvar-todos').on('click', function () {
        var \$btn = $(this);
        if (\$btn.prop('disabled')) { return; }
        var itens = [];
        \$linhas.each(function () {
            var v = parseInt($(this).attr('data-valor'), 10);
            itens.push({
                matricula: $(this).data('matricula'),
                presenca: v,
                justificativa: v === 2 ? $(this).attr('data-justificativa') : ''
            });
        });

        var original = \$btn.html();
        \$btn.prop('disabled', true).html('<i class="fa fa-refresh fa-spin"></i> Salvando…');
        $.ajax({
            url: \$chamada.data('url'),
            method: 'POST',
            dataType: 'json',
            headers: {'X-Requested-With': 'XMLHttpRequest'},
            data: {
                data_frequencia: \$chamada.data('data'),
                grupoId: \$chamada.data('grupo'),
                frequencias: itens,
                _csrf: yii.getCsrfToken()
            }
        }).done(function (resp) {
            if (resp && resp.success) {
                \$linhas.each(function () {
                    var v = String($(this).attr('data-valor'));
                    $(this).attr('data-salvo', v).attr('data-justificativa-salva', $(this).attr('data-justificativa') || '');
                    $(this).find('.chamada__salvo').html(selos[v]);
                    render($(this));
                });
                atualizarResumo();
                \$chamada.find('.chamada__cabecalho .label').attr('class', 'label label-success')
                    .html('<i class="fa fa-check"></i> Chamada salva');
                mensagem('success', '<i class="fa fa-check-circle"></i> ' + esc(resp.message) + ' ('
                    + \$chamada.find('[data-contador="1"]').text() + ' presentes, '
                    + \$chamada.find('[data-contador="0"]').text() + ' faltas, '
                    + \$chamada.find('[data-contador="2"]').text() + ' justificadas)');
            } else {
                mensagem('danger', '<i class="fa fa-exclamation-triangle"></i> ' + esc((resp && resp.message) || 'Não foi possível salvar.')
                    + ' Nada foi alterado; tente novamente.');
            }
        }).fail(function (xhr) {
            var msg = xhr.status === 0 ? 'Sem conexão com o servidor.'
                : (xhr.status === 403 || xhr.status === 302 ? 'Sua sessão expirou. Entre novamente e repita a chamada.' : 'Erro ao salvar (código ' + xhr.status + ').');
            mensagem('danger', '<i class="fa fa-exclamation-triangle"></i> ' + msg + ' As marcações continuam na tela.');
        }).always(function () {
            \$btn.prop('disabled', false).html(original);
        });
    });

    \$linhas.each(function () { render($(this)); });
    atualizarResumo();
})();
JS
    );
}
?>
