<?php

/* @var $this yii\web\View */
/* @var $searchModel app\modules\participante\models\ParticipanteSearch */
/* @var $dataProvider yii\data\ActiveDataProvider */
/* @var $grupos app\models\Grupo[] */
/* @var $elegibilidade array matrícula => classificação (ElegibilidadeService) */
/* @var $presencas array matrícula => quantidade de registros de presença */

use app\components\helpers\UxHelper;
use app\components\report\ElegibilidadeService;
use yii\grid\GridView;
use yii\helpers\Html;
use yii\helpers\Url;

$this->title = 'Participantes';
$this->params['breadcrumbs'][] = 'Participantes';

$elegibilidade = isset($elegibilidade) ? $elegibilidade : [];
$presencas = isset($presencas) ? $presencas : [];
$cfgElegibilidade = ElegibilidadeService::config();
?>

<?= $this->render('@app/views/layouts/partials/_dica', [
    'id' => 'participante-lista',
    'titulo' => 'Participantes',
    'itens' => [
        'Busque pelo <strong>nome</strong> ou pelo <strong>número de registro</strong>.',
        'A coluna <strong>Situação</strong> mostra a elegibilidade dos últimos ' . (int)$cfgElegibilidade['periodoDias']
            . ' dias. Passe o mouse sobre o selo para ver o motivo.',
    ],
]) ?>

<div class="panel panel-default">
    <div class="panel-body acoes-topo">
        <a href="<?= Url::to(['criar']); ?>" class="btn btn-danger" role="button"><i
                class="glyphicon glyphicon-plus"></i> Adicionar novo participante</a>
        <a href="<?= Url::to(array_merge(['relatorio'], Yii::$app->request->queryParams)); ?>" class="btn btn-primary" role="button"><i
                class="fa fa-bar-chart"></i> Relatórios e gráficos</a>
        <a href="<?= Url::to(['elegibilidade']); ?>" class="btn btn-default" role="button"><i
                class="fa fa-star-half-o"></i> Elegibilidade</a>
        <a href="<?= Url::to(array_merge(['exportar'], Yii::$app->request->queryParams)); ?>" class="btn btn-excel" role="button"
           title="Exporta para Excel os dados conforme o filtro atual"><i class="fa fa-file-excel-o"></i> Exportar Excel</a>
    </div>
</div>

<div class="panel panel-default">
    <div class="panel-heading">
        <strong><i class="fa fa-filter"></i> Filtro</strong>
        <?= UxHelper::avisoFiltroRestaurado() ?>
    </div>
    <div class="panel-body">
        <?= $this->render('_search', [
            'model' => $searchModel,
            'grupos' => $grupos,
        ]) ?>
    </div>
</div>

<div class="panel panel-default">
    <div class="panel-heading"><strong>Participantes cadastrados</strong></div>
    <div class="panel-body">
        <div class="table-responsive">
            <?= GridView::widget([
                'summary' => 'Exibindo {begin} - {end} de {totalCount} participantes',
                'emptyText' => 'Nenhum participante encontrado.',
                'tableOptions' => ['class' => 'table table-bordered table-hover tabela-padrao'],
                'dataProvider' => $dataProvider,
                'columns' => [
                    [
                        'attribute' => 'nome',
                        'label' => 'Participante',
                        'format' => 'raw',
                        'value' => function ($model) {
                            return UxHelper::nomeComCodigo($model->nome, $model->matricula);
                        },
                    ],
                    [
                        'attribute' => 'idade',
                        'label' => 'Idade',
                        'headerOptions' => ['class' => 'num'],
                        'contentOptions' => ['class' => 'num'],
                    ],
                    [
                        'attribute' => 'grupoId',
                        'label' => 'Grupo',
                        'value' => function ($model) {
                            return $model->grupo ? $model->grupo->descricao : '—';
                        },
                    ],
                    [
                        'label' => 'Situação',
                        'format' => 'raw',
                        'headerOptions' => ['title' => 'Elegibilidade nos últimos ' . (int)$cfgElegibilidade['periodoDias'] . ' dias'],
                        'value' => function ($model) use ($elegibilidade) {
                            $item = isset($elegibilidade[(string)$model->matricula]) ? $elegibilidade[(string)$model->matricula] : null;
                            return $item ? ElegibilidadeService::selo($item['classe'], implode("\n", $item['motivos'])) : '';
                        },
                    ],
                    [
                        'class' => \yii\grid\ActionColumn::class,
                        'header' => 'Ações',
                        'headerOptions' => ['class' => 'col-acoes'],
                        'contentOptions' => ['class' => 'col-acoes'],
                        'template' => '{editar} {excluir}',
                        'buttons' => [
                            'editar' => function ($url, $model) {
                                return Html::a('<i class="fa fa-pencil"></i>', ['editar', 'id' => $model->id], [
                                    'class' => 'btn btn-default btn-xs', 'title' => 'Editar participante', 'aria-label' => 'Editar',
                                ]);
                            },
                            'excluir' => function ($url, $model) use ($presencas) {
                                $n = isset($presencas[(string)$model->matricula]) ? (int)$presencas[(string)$model->matricula] : 0;
                                $aviso = $n > 0
                                    ? ' Os ' . $n . ' registros de presença dele continuarão nos relatórios, mas sem vínculo com um cadastro.'
                                    : '';
                                return Html::a('<i class="fa fa-trash"></i>', ['excluir', 'id' => $model->id], [
                                    'class' => 'btn btn-default btn-xs btn-excluir',
                                    'title' => 'Excluir participante',
                                    'aria-label' => 'Excluir',
                                    'data' => [
                                        'method' => 'post',
                                        'confirm' => 'Excluir ' . $model->nome . ' (registro ' . $model->matricula . ')?' . $aviso
                                            . ' Esta ação não pode ser desfeita.',
                                        'confirm-titulo' => 'Excluir participante',
                                    ],
                                ]);
                            },
                        ],
                    ],
                ],
            ]) ?>
        </div>
    </div>
</div>
