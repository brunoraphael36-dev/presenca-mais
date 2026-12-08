<?php

namespace app\modules\portal\helpers;

use app\models\Presenca;
use app\modules\portal\models\MinhaFrequencia;
use yii\helpers\Html;

class PortalHelper
{
    private static $statusLabels = [
        MinhaFrequencia::PRESENTE => Presenca::PRESENTE,
        MinhaFrequencia::FALTOU => Presenca::FALTOU,
        MinhaFrequencia::JUSTIFICADA => Presenca::FALTA_JUSTIFICADA,
    ];

    private static $meses = [
        1 => 'jan', 2 => 'fev', 3 => 'mar', 4 => 'abr', 5 => 'mai', 6 => 'jun',
        7 => 'jul', 8 => 'ago', 9 => 'set', 10 => 'out', 11 => 'nov', 12 => 'dez',
    ];

    private static $diasSemana = ['domingo', 'segunda-feira', 'terça-feira', 'quarta-feira', 'quinta-feira', 'sexta-feira', 'sábado'];

    /**
     * Selo colorido do status de presença (null/'' = sem registro).
     */
    public static function status($status)
    {
        $s = MinhaFrequencia::normalizarStatus($status);
        if ($s === null) {
            return Html::tag('span', 'Sem registro', ['class' => 'portal-status portal-status--sem']);
        }
        return Html::tag('span', Html::encode(self::$statusLabels[$s]), [
            'class' => 'portal-status portal-status--' . $s,
        ]);
    }

    public static function data($data)
    {
        return $data ? date('d/m/Y', strtotime($data)) : '—';
    }

    public static function diaSemana($data)
    {
        return self::$diasSemana[(int)date('w', strtotime($data))];
    }

    public static function dia($data)
    {
        return date('d', strtotime($data));
    }

    public static function mesAbrev($data)
    {
        return self::$meses[(int)date('n', strtotime($data))];
    }

    /**
     * 'AAAA-MM' => 'mar/26'
     */
    public static function mesAno($anoMes)
    {
        list($ano, $mes) = array_pad(explode('-', (string)$anoMes), 2, '01');
        return self::$meses[(int)$mes] . '/' . substr($ano, 2);
    }

    public static function percentual($valor)
    {
        return number_format($valor * 100, 0, ',', '.') . '%';
    }
}
