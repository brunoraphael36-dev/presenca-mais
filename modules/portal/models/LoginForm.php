<?php

namespace app\modules\portal\models;

use app\models\ParticipanteIdentity;
use Yii;
use yii\base\Model;

class LoginForm extends Model
{
    public $matricula;
    public $password;
    public $rememberMe = true;

    /** @var ParticipanteIdentity|false|null */
    private $_participante = false;

    public function rules()
    {
        return [
            [['matricula', 'password'], 'required'],
            [['matricula'], 'trim'],
            ['rememberMe', 'boolean'],
            ['password', 'validatePassword'],
        ];
    }

    public function attributeLabels()
    {
        return [
            'matricula' => 'Registro',
            'password' => 'Senha',
            'rememberMe' => 'Manter conectado',
        ];
    }

    public function validatePassword($attribute)
    {
        if ($this->hasErrors()) {
            return;
        }
        $participante = $this->getParticipante();
        if (!$participante || !$participante->validatePassword($this->password)) {
            $this->addError($attribute, 'Registro ou senha inválidos.');
        }
    }

    public function login()
    {
        if (!$this->validate()) {
            return false;
        }
        return Yii::$app->participante->login(
            $this->getParticipante(),
            $this->rememberMe ? 3600 * 24 * 30 : 0
        );
    }

    /**
     * @return ParticipanteIdentity|null
     */
    protected function getParticipante()
    {
        if ($this->_participante === false) {
            $this->_participante = ParticipanteIdentity::findByMatricula($this->matricula);
        }
        return $this->_participante;
    }
}
