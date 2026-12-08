<?php

/* @var $this yii\web\View */
/* @var $participante app\models\ParticipanteIdentity */
/* @var $totais array */
/* @var $porMes array */
/* @var $ultimosEventos array */
/* @var $sequencia int */

use app\modules\portal\helpers\PortalHelper;
use yii\helpers\Html;

$this->title = 'Início';
$primeiroNome = explode(' ', trim($participante->nome))[0];
$pct = $totais['total'] > 0 ? round($totais['percentual'] * 100) : 0;
?>

<h1 class="portal-page-title">Olá, <?= Html::encode($primeiroNome) ?>!</h1>
<p class="portal-page-subtitle">Aqui está o resumo da sua participação.</p>

<div class="portal-card">
    <div class="portal-hero">
        <div class="portal-ring" style="--pct: <?= $pct ?>" role="img" aria-label="Frequência de <?= $pct ?>%">
            <div class="portal-ring__inner">
                <span class="portal-ring__value"><?= $totais['total'] > 0 ? $pct . '%' : '—' ?></span>
                <span class="portal-ring__label">frequência</span>
            </div>
        </div>
        <div class="portal-hero__info">
            <strong><?= Html::encode($participante->nome) ?></strong>
            <dl>
                <dt>Registro</dt>
                <dd><?= Html::encode($participante->matricula) ?></dd>
                <dt>Grupo</dt>
                <dd><?= Html::encode($participante->grupo ? $participante->grupo->descricao : '—') ?></dd>
                <dt>Último registro</dt>
                <dd><?= PortalHelper::data(isset($totais['ultimaData']) ? $totais['ultimaData'] : null) ?></dd>
            </dl>
        </div>
    </div>
</div>

<div class="portal-kpis">
    <div class="portal-kpi">
        <div class="portal-kpi__label">Eventos registrados</div>
        <div class="portal-kpi__value"><?= (int)$totais['total'] ?></div>
    </div>
    <div class="portal-kpi portal-kpi--presente">
        <div class="portal-kpi__label">Presenças</div>
        <div class="portal-kpi__value"><?= (int)$totais['presentes'] ?></div>
    </div>
    <div class="portal-kpi portal-kpi--falta">
        <div class="portal-kpi__label">Faltas</div>
        <div class="portal-kpi__value"><?= (int)$totais['faltas'] ?></div>
    </div>
    <div class="portal-kpi portal-kpi--justificada">
        <div class="portal-kpi__label">Faltas justificadas</div>
        <div class="portal-kpi__value"><?= (int)$totais['justificadas'] ?></div>
    </div>
    <div class="portal-kpi portal-kpi--destaque">
        <div class="portal-kpi__label">Presenças seguidas</div>
        <div class="portal-kpi__value"><?= (int)$sequencia ?></div>
        <div class="portal-kpi__hint">sequência atual</div>
    </div>
</div>

<div class="row">
    <div class="col-md-7">
        <div class="portal-card">
            <h2 class="portal-card__title">
                Últimos eventos
                <?= Html::a('Ver todos <i class="fa fa-angle-right"></i>', ['eventos']) ?>
            </h2>
            <?php if (empty($ultimosEventos)): ?>
                <div class="portal-vazio"><i class="fa fa-calendar-o"></i>Nenhum evento registrado para o seu grupo ainda.</div>
            <?php else: ?>
                <ul class="portal-eventos">
                    <?php foreach ($ultimosEventos as $evento): ?>
                        <?= $this->render('_evento', ['evento' => $evento]) ?>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </div>
    </div>
    <div class="col-md-5">
        <div class="portal-card">
            <h2 class="portal-card__title">
                Frequência por mês
                <?= Html::a('Detalhes <i class="fa fa-angle-right"></i>', ['frequencias']) ?>
            </h2>
            <?= $this->render('_meses', ['porMes' => $porMes]) ?>
        </div>
    </div>
</div>
