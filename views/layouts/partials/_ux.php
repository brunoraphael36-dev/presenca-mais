<?php

use yii\helpers\Url;

/* @var $this \yii\web\View */

/** @var \app\models\User|null $user */
$user = Yii::$app->user->identity;
$pode = function ($perm) use ($user) {
    return $user && $user->hasPermission($perm);
};
?>

<!-- Janela de confirmação (substitui o confirm() do navegador) -->
<div class="modal fade ux-confirmacao" id="ux-confirmacao" tabindex="-1" role="dialog" aria-labelledby="ux-confirmacao-titulo">
    <div class="modal-dialog modal-sm" role="document">
        <div class="modal-content">
            <div class="modal-body">
                <div class="ux-confirmacao__cabecalho">
                    <i class="ux-confirmacao__icone fa fa-question-circle" aria-hidden="true"></i>
                    <h4 class="ux-confirmacao__titulo" id="ux-confirmacao-titulo">Confirmar</h4>
                </div>
                <p class="ux-confirmacao__mensagem"></p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-default ux-confirmacao__cancelar" data-dismiss="modal">Cancelar</button>
                <button type="button" class="btn btn-primary ux-confirmacao__ok">Confirmar</button>
            </div>
        </div>
    </div>
</div>

<!-- Guia inicial (abre na primeira visita e pelo botão "Ajuda" do topo) -->
<div class="modal fade guia-inicial" id="guia-inicial" tabindex="-1" role="dialog" aria-labelledby="guia-inicial-titulo">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal" aria-label="Fechar"><span aria-hidden="true">&times;</span></button>
                <h4 class="modal-title" id="guia-inicial-titulo"><i class="fa fa-compass"></i> Guia rápido do Presença+</h4>
            </div>
            <div class="modal-body">
                <p class="guia-inicial__intro">Para registrar a primeira chamada, siga estes passos nesta ordem:</p>
                <ol class="guia-passos">
                    <li>
                        <span class="guia-passos__num">1</span>
                        <div>
                            <strong>Cadastre os grupos</strong>
                            <p>Cada grupo reúne os participantes que se encontram juntos (ex.: "Grupo Aventura").</p>
                            <?php if ($pode('grupo.access')): ?>
                                <a href="<?= Url::to(['/grupo/default/index']) ?>">Ir para Grupos <i class="fa fa-angle-right"></i></a>
                            <?php endif; ?>
                        </div>
                    </li>
                    <li>
                        <span class="guia-passos__num">2</span>
                        <div>
                            <strong>Cadastre os participantes</strong>
                            <p>Informe nome, número de registro, idade e grupo. Se quiser, defina uma senha para o Portal do Participante.</p>
                            <?php if ($pode('participante.access')): ?>
                                <a href="<?= Url::to(['/participante/default/index']) ?>">Ir para Participantes <i class="fa fa-angle-right"></i></a>
                            <?php endif; ?>
                        </div>
                    </li>
                    <li>
                        <span class="guia-passos__num">3</span>
                        <div>
                            <strong>Registre a presença</strong>
                            <p>Escolha o grupo e a data: a lista carrega sozinha. Marque quem faltou (todos começam como presentes),
                                justifique se necessário e clique em <em>Salvar presença</em>.</p>
                            <p class="guia-atalhos">Atalhos na chamada: <kbd>↑</kbd> <kbd>↓</kbd> mudam de linha,
                                <kbd>P</kbd> presente, <kbd>F</kbd> faltou, <kbd>J</kbd> justificar e <kbd>Ctrl</kbd>+<kbd>S</kbd> salva.</p>
                            <?php if ($pode('presenca.access')): ?>
                                <a href="<?= Url::to(['/frequencia/default/criar']) ?>">Registrar presença <i class="fa fa-angle-right"></i></a>
                            <?php endif; ?>
                        </div>
                    </li>
                    <li>
                        <span class="guia-passos__num">4</span>
                        <div>
                            <strong>Acompanhe os resultados</strong>
                            <p>Use <em>Relatórios</em> para gráficos e planilhas, e <em>Elegibilidade</em> para ver os destaques
                                e quem precisa de atenção por excesso de faltas.</p>
                        </div>
                    </li>
                </ol>
                <p class="text-muted small guia-inicial__rodape">
                    <i class="fa fa-lightbulb-o"></i> Em cada tela há uma <strong>dica rápida</strong> no topo. Você pode ocultá-la e
                    reabrir este guia a qualquer momento pelo botão <i class="fa fa-question-circle"></i> <strong>Ajuda</strong>, no canto superior.
                </p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-primary" data-dismiss="modal">Entendi, começar</button>
            </div>
        </div>
    </div>
</div>
