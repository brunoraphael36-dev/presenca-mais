<?php

namespace app\modules\participante\models;

use app\models\Participante;
use yii\base\Model;
use yii\web\HttpException;

class ParticipanteForm extends Model
{
    public $id;

    public $nome;

    public $matricula;

    public $grupoId;

    public $idade;

    /** Senha de acesso ao Portal do Participante (opcional; em branco mantém a atual). */
    public $senhaPortal;

    /** Remove o acesso do participante ao portal. */
    public $removerAcessoPortal = false;

    /** @var bool */
    public $temAcessoPortal = false;

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['nome', 'matricula'], 'trim'],
            [['nome'], 'required', 'message' => 'Informe o nome completo do participante.'],
            [['matricula'], 'required', 'message' => 'Informe o número de registro (ex.: 2026017).'],
            [['grupoId'], 'required', 'message' => 'Selecione o grupo do participante.'],
            [['idade'], 'required', 'message' => 'Informe a idade.'],
            [['nome'], 'string', 'min' => 3, 'max' => 255],
            [['matricula'], 'string', 'max' => 50],
            [['matricula'], 'match', 'pattern' => '/^[\w.-]+$/u', 'message' => 'Use apenas letras, números, ponto, hífen ou sublinhado (sem espaços).'],
            [['matricula'], 'validarRegistroUnico'],
            [['grupoId'], 'integer'],
            [['grupoId'], 'exist', 'targetClass' => \app\models\Grupo::class, 'targetAttribute' => 'id', 'message' => 'Grupo inválido.'],
            [['idade'], 'integer', 'min' => 1, 'max' => 120, 'message' => 'A idade deve ser um número inteiro.',
                'tooSmall' => 'Idade inválida.', 'tooBig' => 'Idade inválida.'],
            [['senhaPortal'], 'string', 'min' => 6, 'max' => 72],
            [['removerAcessoPortal'], 'boolean'],
        ];
    }

    /**
     * Registro único, também na edição (antes só era verificado ao criar).
     */
    public function validarRegistroUnico($attribute)
    {
        $q = Participante::find()->where(['matricula' => $this->$attribute]);
        if ($this->id) {
            $q->andWhere(['<>', 'id', (int)$this->id]);
        }
        if ($q->exists()) {
            $this->addError($attribute, 'Já existe um participante com o registro "' . $this->$attribute . '".');
        }
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels()
    {
        return [
            'id' => 'Participante ID',
            'nome' => 'Nome completo',
            'matricula' => 'Número de registro',
            'grupoId' => 'Grupo',
            'idade' => 'Idade',
            'senhaPortal' => 'Senha do Portal do Participante',
            'removerAcessoPortal' => 'Remover acesso ao portal',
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
            $participante = new Participante();

            $participante->nome = $this->nome;
            $participante->matricula = $this->matricula;
            $participante->grupoId = $this->grupoId;
            $participante->idade = $this->idade;
            $this->aplicarAcessoPortal($participante);

            if (!$participante->save()) {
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
            $participante = Participante::findOne(['id' => $this->id]);

            $participante->nome = $this->nome;
            $participante->matricula = $this->matricula;
            $participante->grupoId = $this->grupoId;
            $participante->idade = $this->idade;
            $this->aplicarAcessoPortal($participante);

            if (!$participante->save()) {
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
        $model = Participante::findOne($id);
        if (empty($model)) {
            throw new \yii\web\NotFoundHttpException('Participante não encontrado. Ele pode ter sido excluído.');
        }
        $this->attributes = $model->attributes;
        $this->temAcessoPortal = $model->hasAttribute('password_hash') && !empty($model->getAttribute('password_hash'));

        return $this;
    }

    /**
     * Define ou remove a senha do Portal do Participante.
     */
    protected function aplicarAcessoPortal(Participante $participante)
    {
        if ($this->removerAcessoPortal) {
            $participante->password_hash = null;
            $participante->auth_key = null;
            return;
        }
        if ($this->senhaPortal !== null && $this->senhaPortal !== '') {
            $participante->password_hash = \Yii::$app->security->generatePasswordHash($this->senhaPortal);
            $participante->auth_key = \Yii::$app->security->generateRandomString(32);
        }
    }
}


