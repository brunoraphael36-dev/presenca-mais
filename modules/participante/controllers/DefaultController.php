<?php

namespace app\modules\participante\controllers;

use app\controllers\WebController;
use app\models\Participante;
use app\models\Grupo;
use app\modules\participante\models\ParticipanteForm;
use app\modules\participante\models\ParticipanteSearch;
use app\components\report\ElegibilidadeService;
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
                            return $user && $user->hasPermission('participante.access');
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
        if ($r = $this->filtroLembrado('participante')) {
            return $r;
        }

        $participantes = new ParticipanteSearch();
        $dataProvider = $participantes->search(\Yii::$app->request->queryParams);

        $grupos = Grupo::find()->orderBy(['descricao' => SORT_ASC])->all();

        // Registros de presença por participante (usado no aviso de exclusão)
        $presencas = (new \yii\db\Query())
            ->select(['n' => 'COUNT(*)', 'matricula'])
            ->from('{{%Presenca}}')
            ->groupBy('matricula')
            ->indexBy('matricula')
            ->column();

        return $this->render('index', [
            'searchModel' => $participantes,
            'dataProvider' => $dataProvider,
            'grupos' => $grupos,
            'elegibilidade' => ElegibilidadeService::porMatricula(),
            'presencas' => $presencas,
        ]);
    }

    /**
     * Elegibilidade: destaques (boa frequência) e pontos de atenção (faltas).
     */
    public function actionElegibilidade()
    {
        $cfg = ElegibilidadeService::config();
        $req = Yii::$app->request;

        $dias = (int)$req->get('dias', $cfg['periodoDias']);
        if (!array_key_exists($dias, ElegibilidadeService::$periodos)) {
            $dias = (int)$cfg['periodoDias'];
        }
        $grupoId = $req->get('grupoId');
        $grupoId = ($grupoId !== null && $grupoId !== '') ? (int)$grupoId : null;
        $classe = (string)$req->get('classe', '');
        $classe = array_key_exists($classe, ElegibilidadeService::$classes) ? $classe : null;

        $itens = ElegibilidadeService::classificar(['dias' => $dias, 'grupoId' => $grupoId]);

        // Atenção: mais faltas seguidas primeiro, depois menor frequência
        $atencao = array_values(array_filter($itens, function ($i) {
            return $i['classe'] === ElegibilidadeService::ATENCAO;
        }));
        usort($atencao, function ($a, $b) {
            if ($a['faltasSeguidas'] != $b['faltasSeguidas']) {
                return $b['faltasSeguidas'] - $a['faltasSeguidas'];
            }
            return $a['percentual'] == $b['percentual'] ? 0 : ($a['percentual'] < $b['percentual'] ? -1 : 1);
        });

        // Destaques: maior frequência primeiro, depois maior sequência de presenças
        $destaques = array_values(array_filter($itens, function ($i) {
            return $i['classe'] === ElegibilidadeService::DESTAQUE;
        }));
        usort($destaques, function ($a, $b) {
            if ($a['percentual'] != $b['percentual']) {
                return $a['percentual'] > $b['percentual'] ? -1 : 1;
            }
            return $b['presencasSeguidas'] - $a['presencasSeguidas'];
        });

        $lista = $classe === null ? $itens : array_values(array_filter($itens, function ($i) use ($classe) {
            return $i['classe'] === $classe;
        }));

        return $this->render('elegibilidade', [
            'cfg' => $cfg,
            'dias' => $dias,
            'grupoId' => $grupoId,
            'classe' => $classe,
            'grupos' => Grupo::find()->orderBy(['descricao' => SORT_ASC])->all(),
            'contagem' => ElegibilidadeService::contagem($itens),
            'atencao' => $atencao,
            'destaques' => $destaques,
            'lista' => $lista,
        ]);
    }

    public function actionCriar()
    {
        /** @var ParticipanteForm $model */
        $model = new ParticipanteForm();

        $grupos = Grupo::find()->orderBy(['descricao' => SORT_ASC])->all();
        $post = \Yii::$app->request->post();

        // Grupo pré-selecionado quando se vem da edição de um grupo ("Adicionar participante neste grupo")
        $grupoSugerido = (int)Yii::$app->request->get('grupoId');
        if ($grupoSugerido && !$post) {
            $model->grupoId = $grupoSugerido;
        }

        // A unicidade do registro é validada no próprio formulário (validarRegistroUnico)
        if ($model->load($post) && $model->validate() && $model->Save()) {
            ElegibilidadeService::limparCache();
            Yii::$app->session->setFlash('success', 'Participante "' . $model->nome . '" cadastrado.');
            return $this->redirect(['index']);
        }

        return $this->render('form', [
            'model' => $model,
            'grupos' => $grupos,
        ]);
    }

    public function actionEditar($id)
    {
        if (!Participante::find()->where(['id' => (int)$id])->exists()) {
            Yii::$app->session->setFlash('error', 'Participante não encontrado. Ele pode ter sido excluído.');
            return $this->redirect(['index']);
        }

        $model = new ParticipanteForm();
        $model->setId((int)$id);

        $grupos = Grupo::find()->orderBy(['descricao' => SORT_ASC])->all();

        if ($model->load(Yii::$app->request->post()) && $model->validate() && $model->Update()) {
            ElegibilidadeService::limparCache();
            Yii::$app->session->setFlash('success', 'Dados de "' . $model->nome . '" atualizados.');
            return $this->redirect(['index']);
        }

        return $this->render('form', [
            'grupos' => $grupos,
            'model' => $model,
        ]);
    }

    /**
     * Exclui o participante. O histórico de presença é mantido nos relatórios.
     */
    public function actionExcluir($id)
    {
        $model = Participante::findOne((int)$id);
        if (!$model) {
            Yii::$app->session->setFlash('error', 'Participante não encontrado. Ele pode já ter sido excluído.');
            return $this->redirect(['index']);
        }

        try {
            $model->delete();
            ElegibilidadeService::limparCache();
            Yii::$app->session->setFlash('success', 'Participante "' . $model->nome . '" excluído. O histórico de presença dele foi mantido nos relatórios.');
        } catch (\Exception $ex) {
            Yii::error($ex->getMessage(), __METHOD__);
            Yii::$app->session->setFlash('error', 'Não foi possível excluir o participante. Tente novamente.');
        }

        return $this->redirect(['index']);
    }

    /**
     * Tela de relatórios com gráficos.
     */
    public function actionRelatorio()
    {
        $filtro = RelatorioFiltro::fromRequest(Yii::$app->request->queryParams, ['ParticipanteSearch']);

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
        $filtro = RelatorioFiltro::fromRequest(Yii::$app->request->queryParams, ['ParticipanteSearch']);
        $xlsx = RelatoriosExcel::participantes($filtro);

        return $xlsx->send('relatorio-participantes-' . date('Y-m-d_His') . '.xlsx');
    }

    /**
     * Dados agregados exibidos na tela de relatório.
     */
    protected function dadosRelatorio(RelatorioFiltro $filtro)
    {
        $f = $filtro->toFiltros();

        $lista = EstatisticaService::participantes($f);
        $freq = EstatisticaService::porParticipante(array_merge($f, [
            'grupoId' => null, 'nome' => null, 'grupoParticipanteId' => $filtro->grupoId,
        ]));
        $dados = RelatoriosExcel::participantesComFrequencia($lista, $freq);

        $porGrupo = [];
        foreach ($dados as $d) {
            $porGrupo[$d['grupo']] = isset($porGrupo[$d['grupo']]) ? $porGrupo[$d['grupo']] + 1 : 1;
        }
        ksort($porGrupo);

        $comRegistro = array_filter($dados, function ($d) {
            return $d['total'] > 0;
        });
        $somaPerc = 0;
        foreach ($comRegistro as $d) {
            $somaPerc += $d['percentual'];
        }
        $idades = array_map(function ($d) {
            return (int)$d['idade'];
        }, $dados);

        return [
            'dados'           => $dados,
            'porGrupo'        => $porGrupo,
            'faixasEtarias'   => EstatisticaService::faixasEtarias($dados),
            'faixasFrequencia'=> RelatoriosExcel::faixasFrequencia($dados),
            'idadeMedia'      => count($idades) ? array_sum($idades) / count($idades) : 0,
            'comRegistro'     => count($comRegistro),
            'mediaPercentual' => count($comRegistro) ? $somaPerc / count($comRegistro) : 0,
        ];
    }
}
