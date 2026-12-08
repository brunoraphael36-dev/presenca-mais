<?php

namespace app\modules\grupo\controllers;

use app\controllers\WebController;
use app\models\Grupo;
use app\modules\grupo\models\GrupoForm;
use app\modules\grupo\models\GrupoSearch;
use app\components\report\EstatisticaService;
use app\components\report\RelatorioFiltro;
use app\components\report\RelatoriosExcel;
use yii\filters\AccessControl;
use yii\filters\VerbFilter;
use Yii;

class DefaultController extends WebController
{
    public function behaviors()
    {
        return [
            'access' => [
                'class' => AccessControl::class,
                'rules' => [
                    [
                        'allow' => true,
                        'roles' => ['@'],
                        'matchCallback' => function () {
                            /** @var \app\models\User $user */
                            $user = Yii::$app->user->identity;
                            return $user && $user->hasPermission('grupo.access');
                        },
                    ],
                ],
            ],
            'verbs' => [
                'class' => VerbFilter::class,
                'actions' => ['excluir' => ['post']],
            ],
        ];
    }

    public function actionIndex()
    {
        if ($r = $this->filtroLembrado('grupo')) {
            return $r;
        }

        $grupos = new GrupoSearch();
        $dataProvider = $grupos->search(\Yii::$app->request->queryParams);

        return $this->render('index', [
            'searchModel' => $grupos,
            'dataProvider' => $dataProvider,
            'vinculos' => self::vinculos(),
        ]);
    }

    public function actionCriar()
    {
        /** @var GrupoForm $model */
        $model = new GrupoForm();

        if ($model->load(Yii::$app->request->post()) && $model->validate() && $model->Save()) {
            Yii::$app->session->setFlash('success', 'Grupo "' . $model->descricao . '" criado. Agora você pode cadastrar participantes nele.');
            return $this->redirect(['index']);
        }

        return $this->render('form', [
            'model' => $model,
            'participantes' => [],
        ]);
    }

    public function actionEditar($id)
    {
        $grupo = Grupo::findOne((int)$id);
        if (!$grupo) {
            Yii::$app->session->setFlash('error', 'Grupo não encontrado. Ele pode ter sido excluído.');
            return $this->redirect(['index']);
        }

        $model = new GrupoForm();
        $model->setId($grupo->id);

        if ($model->load(Yii::$app->request->post()) && $model->validate() && $model->Update()) {
            Yii::$app->session->setFlash('success', 'Grupo "' . $model->descricao . '" atualizado.');
            return $this->redirect(['index']);
        }

        return $this->render('form', [
            'model' => $model,
            'participantes' => $grupo->participantes,
        ]);
    }

    /**
     * Exclui o grupo apenas se não houver participantes nem registros de presença vinculados.
     */
    public function actionExcluir($id)
    {
        $grupo = Grupo::findOne((int)$id);
        if (!$grupo) {
            Yii::$app->session->setFlash('error', 'Grupo não encontrado. Ele pode já ter sido excluído.');
            return $this->redirect(['index']);
        }

        $v = self::vinculos($grupo->id);
        $v = isset($v[$grupo->id]) ? $v[$grupo->id] : ['participantes' => 0, 'presencas' => 0];
        if ($v['participantes'] > 0 || $v['presencas'] > 0) {
            $partes = [];
            if ($v['participantes'] > 0) {
                $partes[] = $v['participantes'] . ' participante(s)';
            }
            if ($v['presencas'] > 0) {
                $partes[] = $v['presencas'] . ' registro(s) de presença';
            }
            Yii::$app->session->setFlash('error', 'O grupo "' . $grupo->descricao . '" não pode ser excluído porque possui '
                . implode(' e ', $partes) . '. Mova os participantes para outro grupo antes de excluir.');
            return $this->redirect(['index']);
        }

        try {
            $grupo->delete();
            Yii::$app->session->setFlash('success', 'Grupo "' . $grupo->descricao . '" excluído.');
        } catch (\Exception $e) {
            Yii::error($e->getMessage(), __METHOD__);
            Yii::$app->session->setFlash('error', 'Não foi possível excluir o grupo. Tente novamente.');
        }

        return $this->redirect(['index']);
    }

    /**
     * Quantidade de participantes e de registros de presença por grupo.
     *
     * @return array grupoId => ['participantes' => int, 'presencas' => int]
     */
    protected static function vinculos($grupoId = null)
    {
        $part = (new \yii\db\Query())->select(['grupoId', 'n' => 'COUNT(*)'])->from('{{%Participante}}')->groupBy('grupoId');
        $pres = (new \yii\db\Query())->select(['grupoId', 'n' => 'COUNT(*)'])->from('{{%Presenca}}')->groupBy('grupoId');
        if ($grupoId) {
            $part->where(['grupoId' => (int)$grupoId]);
            $pres->where(['grupoId' => (int)$grupoId]);
        }

        $res = [];
        foreach ($part->all() as $r) {
            $res[(int)$r['grupoId']]['participantes'] = (int)$r['n'];
        }
        foreach ($pres->all() as $r) {
            if ($r['grupoId'] !== null) {
                $res[(int)$r['grupoId']]['presencas'] = (int)$r['n'];
            }
        }
        foreach ($res as $id => $v) {
            $res[$id] = array_merge(['participantes' => 0, 'presencas' => 0], $v);
        }
        return $res;
    }

    /**
     * Tela de relatórios com gráficos.
     */
    public function actionRelatorio()
    {
        $filtro = RelatorioFiltro::fromRequest(Yii::$app->request->queryParams, ['GrupoSearch']);

        return $this->render('relatorio', array_merge(
            ['filtro' => $filtro, 'grupos' => Grupo::find()->orderBy(['descricao' => SORT_ASC])->all()],
            $this->dadosRelatorio($filtro)
        ));
    }

    /**
     * Exporta o relatório em Excel (.xlsx) com gráficos, respeitando os filtros da listagem/relatório.
     */
    public function actionExportar()
    {
        $filtro = RelatorioFiltro::fromRequest(Yii::$app->request->queryParams, ['GrupoSearch']);
        $xlsx = RelatoriosExcel::grupos($filtro);

        return $xlsx->send('relatorio-grupos-' . date('Y-m-d_His') . '.xlsx');
    }

    /**
     * Dados agregados exibidos na tela de relatório.
     */
    protected function dadosRelatorio(RelatorioFiltro $filtro)
    {
        $f = $filtro->toFiltros();
        $resumo = EstatisticaService::resumoGrupos($f);

        $freq = [];
        foreach (EstatisticaService::porGrupo($f) as $row) {
            $freq[(int)$row['grupoId']] = $row;
        }

        $linhas = [];
        $totalParticipantes = 0;
        $totais = ['presentes' => 0, 'total' => 0, 'percentual' => 0];
        foreach ($resumo as $id => $g) {
            $fq = isset($freq[$id]) ? $freq[$id] : ['presentes' => 0, 'faltas' => 0, 'justificadas' => 0, 'total' => 0, 'percentual' => 0];
            $linhas[] = array_merge($g, [
                'presentes'    => $fq['presentes'],
                'faltas'       => $fq['faltas'],
                'justificadas' => $fq['justificadas'],
                'total'        => $fq['total'],
                'percentual'   => $fq['percentual'],
            ]);
            $totalParticipantes += $g['participantes'];
            $totais['presentes'] += $fq['presentes'];
            $totais['total'] += $fq['total'];
        }
        $totais['percentual'] = $totais['total'] > 0 ? $totais['presentes'] / $totais['total'] : 0;

        return [
            'linhas'             => $linhas,
            'totais'             => $totais,
            'totalParticipantes' => $totalParticipantes,
        ];
    }
}
