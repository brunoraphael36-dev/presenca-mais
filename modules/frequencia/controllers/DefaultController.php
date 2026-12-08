<?php

namespace app\modules\frequencia\controllers;

use app\controllers\WebController;
use app\models\Participante;
use app\models\Grupo;
use app\modules\participante\models\ParticipanteSearch;
use app\modules\frequencia\models\PresencaForm;
use app\modules\frequencia\models\PresencaSearch;
use app\components\report\ElegibilidadeService;
use app\components\report\EstatisticaService;
use app\components\report\RelatorioFiltro;
use app\components\report\RelatoriosExcel;
use yii\filters\AccessControl;
use yii\data\ActiveDataProvider;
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
                        // Página de créditos: qualquer administrador logado.
                        'actions' => ['creditos'],
                        'allow' => true,
                        'roles' => ['@'],
                    ],
                    [
                        'allow' => true,
                        'roles' => ['@'],
                        'matchCallback' => function () {
                            /** @var \app\models\User $user */
                            $user = Yii::$app->user->identity;
                            return $user && $user->hasPermission('presenca.access');
                        },
                    ],
                ],
            ],
            'verbs' => [
                'class' => \yii\filters\VerbFilter::class,
                'actions' => ['excluir' => ['post']],
            ],
        ];
    }

    public function actionIndex()
    {
        if ($r = $this->filtroLembrado('presenca')) {
            return $r;
        }

        $searchModel = new PresencaSearch();
        $dataProvider = $searchModel->search(\Yii::$app->request->queryParams);
        $dataProvider->query->with(['participante']);

        $grupos = Grupo::find()->orderBy(['descricao' => SORT_ASC])->all();
        $participantes = Participante::find()->orderBy(['nome' => SORT_ASC])->all();

        return $this->render('index' , [
            'searchModel' => $searchModel,
            'dataProvider' => $dataProvider,
            'grupos' => $grupos,
            'participantes' => $participantes,
        ]);
    }

    public function actionCriar()
    {
        /** @var PresencaForm $modelFrequencia */
        $modelFrequencia = new PresencaForm();
        $grupos = Grupo::find()->orderBy(['descricao' => SORT_ASC])->all();

        $post = Yii::$app->request->post();

        if (!$post) {
            return $this->renderChamada($modelFrequencia, $grupos);
        }

        $dataBr = !empty($post['data_frequencia']) ? trim($post['data_frequencia']) : null;

        $grupoId = isset($post['grupoId']) && $post['grupoId'] !== ''
            ? (int)$post['grupoId']
            : null;
        $itens   = !empty($post['frequencias']) ? $post['frequencias'] : [];

        if (empty($dataBr)) {
            return $this->finalizeResponse(false, 'Selecione a data do encontro antes de salvar.', [
                'redirectParams' => ['grupoId' => $grupoId, 'data_frequencia' => $dataBr],
            ]);
        }
        $dt = \DateTime::createFromFormat('!d/m/Y', $dataBr);
        if ($dt === false || $dt->format('d/m/Y') !== $dataBr) {
            return $this->finalizeResponse(false, 'Data do encontro inválida. Use o formato dd/mm/aaaa.', [
                'redirectParams' => ['grupoId' => $grupoId, 'data_frequencia' => $dataBr],
            ]);
        }
        if ($dt > new \DateTime('today')) {
            return $this->finalizeResponse(false, 'Não é possível registrar presença em data futura.', [
                'redirectParams' => ['grupoId' => $grupoId, 'data_frequencia' => $dataBr],
            ]);
        }
        if (!$grupoId || !Grupo::find()->where(['id' => $grupoId])->exists()) {
            return $this->finalizeResponse(false, 'Selecione um grupo válido antes de salvar.', [
                'redirectParams' => ['grupoId' => $grupoId, 'data_frequencia' => $dataBr],
            ]);
        }
        $dataSql = $dt->format('Y-m-d');

        if (empty($itens) || !is_array($itens)) {
            return $this->finalizeResponse(false, 'Nenhuma presença enviada.', [
                'redirectParams' => ['grupoId' => $grupoId, 'data_frequencia' => $dataBr],
            ]);
        }

        $tx = Yii::$app->db->beginTransaction();
        try {
            foreach ($itens as $item) {
                $matricula     = !empty($item['matricula']) ? (string)$item['matricula'] : null;
                $presenca      = isset($item['presenca']) && $item['presenca'] !== '' ? (int)$item['presenca'] : null;
                $justificativa = !empty($item['justificativa']) ? trim((string)$item['justificativa']) : null;

                if (!$matricula || !in_array($presenca, [0, 1, 2], true)) {
                    throw new \RuntimeException('há um participante sem a presença marcada.');
                }
                if ($presenca === 2 && !$justificativa) {
                    throw new \RuntimeException('informe o motivo de todas as faltas justificadas.');
                }

                $presencaModel = \app\models\Presenca::findOne([
                    'matricula' => $matricula,
                    'data'      => $dataSql,
                    'grupoId'   => $grupoId,
                ]);

                if (!$presencaModel) {
                    $presencaModel = new \app\models\Presenca();
                    $presencaModel->matricula = $matricula;
                    $presencaModel->data      = $dataSql;
                    $presencaModel->grupoId   = $grupoId;
                }

                $presencaModel->presenca = $presenca;
                $presencaModel->justificativa = ($presenca === 2) ? $justificativa : null;

                if (!$presencaModel->save()) {
                    $erros = $presencaModel->getFirstErrors();
                    throw new \RuntimeException('Erro ao salvar presença: ' . implode('; ', $erros));
                }
            }

            $tx->commit();
            ElegibilidadeService::limparCache();
            return $this->finalizeResponse(true, 'Presenças salvas com sucesso.', [
                'redirectParams' => ['grupoId' => $grupoId, 'data_frequencia' => $dataBr],
            ]);
        } catch (\Throwable $e) {
            $tx->rollBack();
            return $this->finalizeResponse(false, 'Erro ao salvar as presenças: ' . $e->getMessage(), [
                'redirectParams' => ['grupoId' => $grupoId, 'data_frequencia' => $dataBr],
            ]);
        }
    }

    /**
     * Tela de chamada (GET): só carrega os participantes quando grupo e data são válidos;
     * caso contrário, informa o que falta (em vez de listar todo mundo).
     */
    protected function renderChamada($modelFrequencia, $grupos)
    {
        $req = Yii::$app->request;
        $searchModel = new ParticipanteSearch();
        $searchModel->load($req->queryParams);

        $filtrou = $req->get('ParticipanteSearch') !== null || $req->get('data_frequencia') !== null;
        $grupoId = ($searchModel->grupoId !== null && $searchModel->grupoId !== '') ? (int)$searchModel->grupoId : null;
        $grupo = $grupoId ? Grupo::findOne($grupoId) : null;

        $dataBr = trim((string)$req->get('data_frequencia', ''));
        $data = $dataBr !== '' ? \DateTime::createFromFormat('!d/m/Y', $dataBr) : null;
        if ($data && $data->format('d/m/Y') !== $dataBr) {
            $data = null; // ex.: 31/02/2026
        }

        $erros = [];
        if ($filtrou) {
            if (!$grupo) {
                $erros['grupo'] = $grupoId ? 'O grupo selecionado não existe mais.' : 'Selecione o grupo.';
            }
            if ($dataBr === '') {
                $erros['data'] = 'Selecione a data do encontro.';
            } elseif (!$data) {
                $erros['data'] = 'Data inválida. Use o formato dd/mm/aaaa.';
            } elseif ($data > new \DateTime('today')) {
                $erros['data'] = 'Não é possível registrar presença em data futura.';
            }
        }

        $participantes = [];
        $registros = [];
        if ($grupo && $data && empty($erros)) {
            $participantes = Participante::find()
                ->where(['grupoId' => $grupo->id])
                ->orderBy(['nome' => SORT_ASC])
                ->all();

            if ($participantes) {
                foreach (\app\models\Presenca::find()
                    ->where(['data' => $data->format('Y-m-d'), 'grupoId' => $grupo->id])
                    ->andWhere(['matricula' => array_map(function ($p) {
                        return (string)$p->matricula;
                    }, $participantes)])
                    ->all() as $r) {
                    $registros[(string)$r->matricula] = $r;
                }
            }
        }

        return $this->render('form', [
            'searchModel'   => $searchModel,
            'model'         => $modelFrequencia,
            'grupos'        => $grupos,
            'grupo'         => $grupo,
            'data'          => $data,
            'dataBr'        => $dataBr,
            'filtrou'       => $filtrou,
            'erros'         => $erros,
            'participantes' => $participantes,
            'registros'     => $registros,
        ]);
    }

    /**
     * Exclui um registro de presença (POST).
     */
    public function actionExcluir($id)
    {
        $registro = \app\models\Presenca::find()->with(['participante'])->where(['id' => (int)$id])->one();
        if (!$registro) {
            Yii::$app->session->setFlash('error', 'Registro de presença não encontrado. Ele pode já ter sido excluído.');
            return $this->redirect(['index']);
        }

        $nome = $registro->participante ? $registro->participante->nome : $registro->matricula;
        $quando = date('d/m/Y', strtotime($registro->data));

        if ($registro->delete()) {
            ElegibilidadeService::limparCache();
            Yii::$app->session->setFlash('success', "Registro de {$nome} em {$quando} excluído.");
        } else {
            Yii::$app->session->setFlash('error', 'Não foi possível excluir o registro. Tente novamente.');
        }

        return $this->redirect(Yii::$app->request->referrer ?: ['index']);
    }

    protected function finalizeResponse(bool $ok, string $message, array $extra = [])
    {
        $redirectParams = $extra['redirectParams'] ? $extra['redirectParams'] : [];
        // A tela de chamada lê o grupo em ParticipanteSearch[grupoId]
        if (array_key_exists('grupoId', $redirectParams)) {
            $redirectParams['ParticipanteSearch[grupoId]'] = $redirectParams['grupoId'];
            unset($redirectParams['grupoId']);
        }

        if (Yii::$app->request->isAjax) {
            Yii::$app->response->format = \yii\web\Response::FORMAT_JSON;
            return $this->asJson([
                'success' => $ok,
                'message' => $message,
                'redirect' => \yii\helpers\Url::to(array_merge(['criar'], $redirectParams)),
            ]);
        }

        Yii::$app->session->setFlash($ok ? 'success' : 'error', $message);
        return $this->redirect(array_merge(['criar'], $redirectParams));
    }

    public function actionCreditos()
    {
        return $this->render('_creditos');
    }

    /**
     * Tela de relatórios com gráficos.
     */
    public function actionRelatorio()
    {
        $filtro = RelatorioFiltro::fromRequest(Yii::$app->request->queryParams, ['PresencaSearch']);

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
        $filtro = RelatorioFiltro::fromRequest(Yii::$app->request->queryParams, ['PresencaSearch']);
        $xlsx = RelatoriosExcel::presenca($filtro);

        return $xlsx->send('relatorio-presenca-' . date('Y-m-d_His') . '.xlsx');
    }

    /**
     * Dados agregados exibidos na tela de relatório.
     */
    protected function dadosRelatorio(RelatorioFiltro $filtro)
    {
        $f = $filtro->toFiltros();

        $ranking = array_values(array_filter(EstatisticaService::porParticipante($f), function ($p) {
            return $p['total'] > 0;
        }));
        usort($ranking, function ($a, $b) {
            if ($a['percentual'] == $b['percentual']) {
                return $b['total'] - $a['total'];
            }
            return $a['percentual'] < $b['percentual'] ? -1 : 1;
        });

        return [
            'totais'          => EstatisticaService::totais($f),
            'porStatus'       => EstatisticaService::porStatus($f),
            'porGrupo'        => EstatisticaService::porGrupo($f),
            'porData'         => EstatisticaService::porData($f),
            'porMes'          => EstatisticaService::porMes($f),
            'menorFrequencia' => array_slice($ranking, 0, 10),
            'participantes'   => Participante::find()->orderBy(['nome' => SORT_ASC])->all(),
        ];
    }
}
