<?php

/* @var $this yii\web\View */
/* @var $searchModel app\modules\grupo\models\GrupoSearch */
/* @var $dataProvider yii\data\ActiveDataProvider */
/* @var $vinculos array grupoId => ['participantes' => int, 'presencas' => int] */

use app\components\helpers\UxHelper;
use yii\grid\GridView;
use yii\helpers\Html;
use yii\helpers\Url;

$this->title = 'Grupos';
$this->params['breadcrumbs'][] = 'Grupos';

$vinc = function ($model) use ($vinculos) {
    return isset($vinculos[$model->id]) ? $vinculos[$model->id] : ['participantes' => 0, 'presencas' => 0];
};
?>

<?= $this->render('@app/views/layouts/partials/_dica', [
    'id' => 'grupo-lista',
    'titulo' => 'Grupos',
    'itens' => [
        'Cada grupo reúne os participantes que se encontram juntos. A chamada é feita por grupo e data.',
        'Um grupo só pode ser excluído quando não tem participantes nem registros de presença.',
    ],
]) ?>

<div class="panel panel-default">
    <div class="panel-body acoes-topo">
        <a href="<?= Url::to(['criar']); ?>" class="btn btn-danger" role="button"><i
                class="glyphicon glyphicon-plus"></i> Adicionar novo grupo</a>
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
        <?= $this->render('_search', ['model' => $searchModel]) ?>
    </div>
</div>

<div class="panel panel-default">
    <div class="panel-heading"><strong>Grupos cadastrados</strong></div>
    <div class="panel-body">
        <div class="table-responsive">
            <?= GridView::widget([
                'summary' => 'Exibindo {begin} - {end} de {totalCount} grupos',
                'emptyText' => 'Nenhum grupo encontrado.',
                'tableOptions' => ['class' => 'table table-bordered table-hover tabela-padrao'],
                'dataProvider' => $dataProvider,
                'columns' => [
                    [
                        'attribute' => 'descricao',
                        'label' => 'Nome do grupo',
                    ],
                    [
                        'label' => 'Participantes',
                        'format' => 'raw',
                        'headerOptions' => ['class' => 'num'],
                        'contentOptions' => ['class' => 'num'],
                        'value' => function ($model) use ($vinc) {
                            $n = $vinc($model)['participantes'];
                            return $n > 0
                                ? Html::a($n, ['/participante/default/index', 'ParticipanteSearch[grupoId]' => $model->id], ['title' => 'Ver participantes deste grupo'])
                                : '<span class="text-muted">0</span>';
                        },
                    ],
                    [
                        'label' => 'Registros de presença',
                        'headerOptions' => ['class' => 'num'],
                        'contentOptions' => ['class' => 'num'],
                        'value' => function ($model) use ($vinc) {
                            return $vinc($model)['presencas'];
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
                                    'class' => 'btn btn-default btn-xs', 'title' => 'Editar grupo', 'aria-label' => 'Editar',
                                ]);
                            },
                            'excluir' => function ($url, $model) use ($vinc) {
                                $v = $vinc($model);
                                if ($v['participantes'] > 0 || $v['presencas'] > 0) {
                                    // Bloqueado: explica o motivo em vez de permitir a tentativa
                                    return Html::tag('span', '<i class="fa fa-trash"></i>', [
                                        'class' => 'btn btn-default btn-xs disabled',
                                        'title' => 'Não é possível excluir: o grupo possui ' . $v['participantes']
                                            . ' participante(s) e ' . $v['presencas'] . ' registro(s) de presença.',
                                        'aria-disabled' => 'true',
                                    ]);
                                }
                                return Html::a('<i class="fa fa-trash"></i>', ['excluir', 'id' => $model->id], [
                                    'class' => 'btn btn-default btn-xs btn-excluir',
                                    'title' => 'Excluir grupo',
                                    'aria-label' => 'Excluir',
                                    'data' => [
                                        'method' => 'post',
                                        'confirm' => 'Excluir o grupo "' . $model->descricao . '"? Esta ação não pode ser desfeita.',
                                        'confirm-titulo' => 'Excluir grupo',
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
