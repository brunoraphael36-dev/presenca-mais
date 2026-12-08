<?php

namespace app\models;

use Yii;
use yii\web\IdentityInterface;

/**
 * Identidade usada no Portal do Participante (componente Yii::$app->participante).
 *
 * É mantida separada de app\models\User (administradores): a sessão do participante
 * nunca concede acesso à área administrativa.
 *
 * @property string|null $password_hash
 * @property string|null $auth_key
 */
class ParticipanteIdentity extends Participante implements IdentityInterface
{
    /**
     * Só participantes com senha definida podem acessar o portal.
     */
    public static function findIdentity($id)
    {
        return static::find()
            ->where(['id' => $id])
            ->andWhere(['not', ['password_hash' => null]])
            ->one();
    }

    public static function findIdentityByAccessToken($token, $type = null)
    {
        return null;
    }

    /**
     * @param string $matricula
     * @return static|null
     */
    public static function findByMatricula($matricula)
    {
        return static::find()
            ->where(['matricula' => trim((string)$matricula)])
            ->andWhere(['not', ['password_hash' => null]])
            ->one();
    }

    public function getId()
    {
        return $this->id;
    }

    public function getAuthKey()
    {
        return $this->auth_key;
    }

    public function validateAuthKey($authKey)
    {
        return $this->auth_key !== null && $this->auth_key !== '' && $this->auth_key === $authKey;
    }

    public function validatePassword($password)
    {
        if (empty($this->password_hash)) {
            return false;
        }
        return Yii::$app->security->validatePassword($password, $this->password_hash);
    }

    /**
     * Define nova senha e renova o auth_key (invalida os cookies "lembrar-me" antigos).
     */
    public function setPassword($password)
    {
        $this->password_hash = Yii::$app->security->generatePasswordHash($password);
        $this->auth_key = Yii::$app->security->generateRandomString(32);
    }
}
