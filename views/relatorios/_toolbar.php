<?php

use app\components\report\RelatoriosExcel;
use yii\helpers\Html;

/* @var $this yii\web\View */
/* @var $filtro app\components\report\RelatorioFiltro */
/* @var $voltarLabel string */
?>

<div class="panel panel-default relatorio-toolbar">
    <div class="panel-body">
        <?= Html::a('<i class="fa fa-arrow-left"></i> ' . Html::encode($voltarLabel), ['index'], ['class' => 'btn btn-default']) ?>
        <?= Html::a(
            '<i class="fa fa-file-excel-o"></i> Exportar Excel',
            array_merge(['exportar'], $filtro->toQueryParams()),
            ['class' => 'btn btn-excel', 'data-pjax' => 0, 'title' => 'Baixar planilha .xlsx com tabelas e gráficos']
        ) ?>
        <?= Html::button('<i class="fa fa-print"></i> Imprimir', ['class' => 'btn btn-default', 'onclick' => 'window.print()']) ?>
        <div class="relatorio-filtros-resumo pull-right" style="margin: 7px 0 0">
            <i class="fa fa-info-circle"></i>
            <?= Html::encode(implode(' · ', RelatoriosExcel::descricaoFiltros($filtro))) ?>
        </div>
    </div>
</div>
