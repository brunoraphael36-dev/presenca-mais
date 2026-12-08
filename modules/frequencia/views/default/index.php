<?php

/* @var $this yii\web\View */
/* @var $searchModel app\modules\frequencia\models\PresencaSearch */
/* @var $dataProvider yii\data\ActiveDataProvider */
/* @var $grupos app\models\Grupo[] */
/* @var $participantes app\models\Participante[] */

use app\components\helpers\UxHelper;
use yii\grid\GridView;
use yii\helpers\Html;
use yii\helpers\Url;

$this->title = 'Registro de Presença';
$this->params['breadcrumbs'][] = 'Presença';
?>

<?= $this->render('@app/views/layouts/partials/_dica', [
    'id' => 'presenca-lista',
    'titulo' => 'Histórico de presenças',
    'itens' => [
        'Para fazer a chamada de um encontro, use <strong>Registrar presença</strong>.',
        'Para corrigir um registro, clique em <i class="fa fa-pencil"></i>: a chamada daquele grupo e data é aberta já preenchida.',
        'O último filtro usado fica guardado. Use <strong>Limpar filtro</strong> para ver tudo novamente.',
    ],
]) ?>

<div class="panel panel-default">
    <div class="panel-body acoes-topo">
        <a href="<?= Url::to(['criar']); ?>" class="btn btn-danger" role="button"><i
                class="glyphicon glyphicon-plus"></i> Registrar presença</a>
        <a href="<?= Url::to(array_merge(['relatorio'], Yii::$app->request->queryParams)); ?>" class="btn btn-primary" role="button"><i
                class="fa fa-bar-chart"></i> Relatórios e gráficos</a>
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
            'participantes' => $participantes,
        ]) ?>
    </div>
</div>

<div class="panel panel-default">
    <div class="panel-heading"><strong>Registros de presença</strong></div>
    <div class="panel-body">
        <div class="table-responsive">
            <?= GridView::widget([
                'summary' => 'Exibindo {begin} - {end} de {totalCount} registros',
                'emptyText' => 'Nenhum registro encontrado para o filtro atual.',
                'tableOptions' => ['class' => 'table table-bordered table-hover tabela-padrao'],
                'dataProvider' => $dataProvider,
                'columns' => [
                    [
                        'attribute' => 'matricula',
                        'label' => 'Participante',
                        'format' => 'raw',
                        'value' => function ($model) {
                            return UxHelper::nomeComCodigo(
                                $model->participante ? $model->participante->nome : null,
                                $model->matricula
                            );
                        },
                    ],
                    [
                        'attribute' => 'data',
                        'label' => 'Data',
                        'format' => 'raw',
                        'value' => function ($model) {
                            return UxHelper::dataComDiaSemana($model->data);
                        },
                    ],
                    [
                        'attribute' => 'presenca',
                        'label' => 'Presença',
                        'format' => 'raw',
                        'value' => function ($model) {
                            return UxHelper::seloPresenca($model->presenca);
                        },
                    ],
                    [
                        'attribute' => 'justificativa',
                        'label' => 'Justificativa',
                        'format' => 'raw',
                        'value' => function ($model) {
                            return $model->justificativa !== null && $model->justificativa !== ''
                                ? Html::encode($model->justificativa)
                                : '<span class="text-muted">—</span>';
                        },
                    ],
                    [
                        'attribute' => 'grupoDescricao',
                        'label' => 'Grupo',
                        'value' => function ($model) {
                            return $model->grupo ? $model->grupo->descricao : '—';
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
                                if (!$model->grupoId) {
                                    return '';
                                }
                                return Html::a('<i class="fa fa-pencil"></i>', [
                                    'criar',
                                    'ParticipanteSearch[grupoId]' => $model->grupoId,
                                    'data_frequencia' => date('d/m/Y', strtotime($model->data)),
                                ], [
                                    'class' => 'btn btn-default btn-xs',
                                    'title' => 'Corrigir na chamada deste grupo e data',
                                    'aria-label' => 'Corrigir',
                                ]);
                            },
                            'excluir' => function ($url, $model) {
                                $nome = $model->participante ? $model->participante->nome : $model->matricula;
                                return Html::a('<i class="fa fa-trash"></i>', ['excluir', 'id' => $model->id], [
                                    'class' => 'btn btn-default btn-xs btn-excluir',
                                    'title' => 'Excluir este registro',
                                    'aria-label' => 'Excluir',
                                    'data' => [
                                        'method' => 'post',
                                        'confirm' => 'Excluir o registro de presença de ' . $nome . ' em '
                                            . date('d/m/Y', strtotime($model->data)) . '? Esta ação não pode ser desfeita.',
                                        'confirm-titulo' => 'Excluir registro de presença',
                                    ],
                                ]);
                            },
                        ],
                    ],
                ],
            ]); ?>
        </div>
    </div>
</div>
