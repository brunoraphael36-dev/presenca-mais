<?php

namespace app\models;

use Yii;

/**
 * This is the generic group model.
 *
 * @property int $id
 * @property string $descricao
 */
class Grupo extends \yii\db\ActiveRecord
{
    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return 'Grupo';
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['descricao'], 'required'],
            [['descricao'], 'string', 'max' => 255],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels()
    {
        return [
            'id' => 'Grupo',
            'descricao' => 'Descrição',
        ];
    }

    /**
     * @return \yii\db\ActiveQuery
     */
    public function getParticipantes()
    {
        return $this->hasMany(Participante::class, ['grupoId' => 'id'])->orderBy(['nome' => SORT_ASC]);
    }

    /**
     * Existe outro grupo com a mesma descrição (sem diferenciar maiúsculas/espaços)?
     */
    public static function descricaoDuplicada($descricao, $ignorarId = null)
    {
        $q = static::find()->where(new \yii\db\Expression(
            'LOWER(TRIM([[descricao]])) = :descricao',
            [':descricao' => mb_strtolower(trim((string)$descricao), 'UTF-8')]
        ));
        if ($ignorarId) {
            $q->andWhere(['<>', 'id', (int)$ignorarId]);
        }
        return $q->exists();
    }

    public function fields()
    {
        return [
            'id' => 'id',
            'descricao' => 'descricao',
        ];
    }
}
