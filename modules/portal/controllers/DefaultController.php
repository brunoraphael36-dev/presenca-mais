<?php

namespace app\modules\portal\controllers;

use app\models\ParticipanteIdentity;
use app\modules\portal\models\AlterarSenhaForm;
use app\modules\portal\models\MinhaFrequencia;
use Yii;
use yii\data\ActiveDataProvider;
use yii\filters\AccessControl;
use yii\web\Controller;

class DefaultController extends Controller
{
    public function behaviors()
    {
        return [
            'access' => [
                'class' => AccessControl::class,
                'user' => 'participante',
                'rules' => [
                    ['allow' => true, 'roles' => ['@']],
                ],
            ],
        ];
    }

    /**
     * Painel inicial: resumo da frequência e últimos eventos.
     */
    public function actionIndex()
    {
        $participante = $this->participante();
        $freq = new MinhaFrequencia($participante);

        $porMes = $freq->porMes();

        return $this->render('index', [
            'participante' => $participante,
            'totais' => $freq->totais(),
            'porMes' => array_slice($porMes, -6),
            'ultimosEventos' => $freq->eventosQuery()->limit(5)->all(),
            'sequencia' => $freq->sequenciaAtual(),
        ]);
    }

    /**
     * Eventos (encontros) dos grupos do participante, com a situação dele em cada um.
     */
    public function actionEventos()
    {
        $participante = $this->participante();
        $freq = new MinhaFrequencia($participante, Yii::$app->request->queryParams);

        $dataProvider = new ActiveDataProvider([
            'query' => $freq->eventosQuery(),
            'pagination' => ['pageSize' => 15],
            'sort' => false,
        ]);

        return $this->render('eventos', [
            'participante' => $participante,
            'filtro' => $freq,
            'dataProvider' => $dataProvider,
        ]);
    }

    /**
     * Histórico detalhado de frequência.
     */
    public function actionFrequencias()
    {
        $participante = $this->participante();
        $freq = new MinhaFrequencia($participante, Yii::$app->request->queryParams);

        $dataProvider = new ActiveDataProvider([
            'query' => $freq->registrosQuery(),
            'pagination' => ['pageSize' => 20],
            'sort' => false,
        ]);

        return $this->render('frequencias', [
            'participante' => $participante,
            'filtro' => $freq,
            'totais' => $freq->totais(),
            'porMes' => $freq->porMes(),
            'dataProvider' => $dataProvider,
        ]);
    }

    public function actionSenha()
    {
        $participante = $this->participante();
        $model = new AlterarSenhaForm($participante);

        if ($model->load(Yii::$app->request->post()) && $model->salvar()) {
            // Mantém a sessão atual válida com o novo auth_key (os cookies antigos deixam de valer).
            $lembrar = Yii::$app->request->cookies->has(Yii::$app->participante->identityCookie['name']);
            Yii::$app->participante->switchIdentity($participante, $lembrar ? 3600 * 24 * 30 : 0);
            Yii::$app->session->setFlash('success', 'Senha alterada com sucesso.');
            return $this->redirect(['/portal/default/index']);
        }

        $model->senhaAtual = $model->novaSenha = $model->confirmacao = null;
        return $this->render('senha', ['model' => $model]);
    }

    /**
     * @return ParticipanteIdentity
     */
    protected function participante()
    {
        return Yii::$app->participante->identity;
    }
}
