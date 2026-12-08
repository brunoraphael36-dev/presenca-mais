<?php

namespace app\modules\portal\models;

use app\models\ParticipanteIdentity;
use yii\base\Model;

class AlterarSenhaForm extends Model
{
    public $senhaAtual;
    public $novaSenha;
    public $confirmacao;

    /** @var ParticipanteIdentity */
    private $_participante;

    public function __construct(ParticipanteIdentity $participante, $config = [])
    {
        $this->_participante = $participante;
        parent::__construct($config);
    }

    public function rules()
    {
        return [
            [['senhaAtual', 'novaSenha', 'confirmacao'], 'required'],
            ['senhaAtual', 'validarSenhaAtual'],
            ['novaSenha', 'string', 'min' => 6, 'max' => 72],
            ['confirmacao', 'compare', 'compareAttribute' => 'novaSenha', 'message' => 'A confirmação não confere com a nova senha.'],
        ];
    }

    public function attributeLabels()
    {
        return [
            'senhaAtual' => 'Senha atual',
            'novaSenha' => 'Nova senha',
            'confirmacao' => 'Confirme a nova senha',
        ];
    }

    public function validarSenhaAtual($attribute)
    {
        if (!$this->_participante->validatePassword($this->$attribute)) {
            $this->addError($attribute, 'Senha atual incorreta.');
        }
    }

    public function salvar()
    {
        if (!$this->validate()) {
            return false;
        }
        $this->_participante->setPassword($this->novaSenha);
        return $this->_participante->save(false, ['password_hash', 'auth_key']);
    }
}
