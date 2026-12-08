<?php

namespace app\controllers;

use Yii;
use yii\web\Controller;

class WebController extends Controller
{
    public function beforeAction($action)
    {
        if (!parent::beforeAction($action)) {
            return false;
        }

        return true;
    }

    /**
     * Memória de filtro: guarda na sessão o último filtro usado na listagem e o
     * restaura quando o usuário volta à tela sem parâmetros.
     *
     * - `?limpar=1` apaga o filtro guardado;
     * - paginação/ordenação não são guardadas.
     *
     * @param string $chave identificador da listagem
     * @return \yii\web\Response|null redirecionamento (quando restaura/limpa) ou null
     */
    protected function filtroLembrado($chave)
    {
        $req = Yii::$app->request;
        $session = Yii::$app->session;
        $key = 'filtro.' . $chave;
        $rota = [$this->action->id];

        if ($req->get('limpar')) {
            $session->remove($key);
            return $this->redirect($rota);
        }

        $params = $req->queryParams;
        $filtros = $params;
        unset($filtros['page'], $filtros['per-page'], $filtros['sort'], $filtros['_pjax'], $filtros['restaurado']);

        if (!empty($filtros)) {
            if (self::temValor($filtros)) {
                $session->set($key, $filtros);
            } else {
                $session->remove($key);
            }
            return null;
        }

        if (empty($params)) {
            $salvo = $session->get($key);
            if ($salvo) {
                return $this->redirect(array_merge($rota, $salvo, ['restaurado' => 1]));
            }
        }
        return null;
    }

    /**
     * Algum valor não vazio (em qualquer nível do array)?
     */
    protected static function temValor($valor)
    {
        if (is_array($valor)) {
            foreach ($valor as $v) {
                if (self::temValor($v)) {
                    return true;
                }
            }
            return false;
        }
        return $valor !== null && $valor !== '';
    }
}
