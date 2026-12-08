<?php

namespace app\modules\grupo\models;

use app\models\Grupo;
use yii\base\Model;
use yii\web\HttpException;

class GrupoForm extends Model
{
    public $id;

    public $descricao;

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['descricao'], 'trim'],
            [['descricao'], 'required', 'message' => 'Informe o nome do grupo.'],
            [['descricao'], 'string', 'min' => 3, 'max' => 255],
            [['descricao'], 'validarDuplicidade'],
        ];
    }

    /**
     * Impede dois grupos com o mesmo nome (ignora maiúsculas e espaços nas pontas).
     */
    public function validarDuplicidade($attribute)
    {
        if (Grupo::descricaoDuplicada($this->$attribute, $this->id)) {
            $this->addError($attribute, 'Já existe um grupo chamado "' . $this->$attribute . '".');
        }
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels()
    {
        return [
            'id' => 'Grupo',
            'descricao' => 'Nome do grupo',
        ];
    }

    /**
     * @return bool
     * @throws HttpException
     */
    public function Save()
    {
        $transaction = \Yii::$app->db->beginTransaction();

        try {
            $grupo = new Grupo();

            $grupo->descricao = $this->descricao;

            if (!$grupo->save()) {
                throw new \Exception();
            }

            $transaction->commit();
            return true;
        } catch (\Exception $ex) {
            $transaction->rollBack();
            throw new HttpException(500, $ex->getMessage());
        }
    }

    public function Update()
    {
        $transaction = \Yii::$app->db->beginTransaction();

        try {
            $grupo = Grupo::findOne(['id' => $this->id]);

            $grupo->descricao = $this->descricao;

            if (!$grupo->save()) {
                throw new \Exception();
            }

            $transaction->commit();
            return true;
        } catch (\Exception $ex) {
            $transaction->rollBack();
            throw new HttpException(500, $ex->getMessage());
        }
    }

    public function setId($id)
    {
        $this->id = $id;
        $model = Grupo::findOne($id);
        if (empty($model)) {
            throw new \yii\web\NotFoundHttpException('Grupo não encontrado. Ele pode ter sido excluído.');
        }
        $this->attributes = $model->attributes;

        return $this;
    }
}
