<?php

namespace app\components\helpers;

use Yii;
use yii\helpers\Html;
use yii\helpers\Url;

/**
 * Formatação padronizada das telas administrativas (avaliação heurística H2, H4, H6).
 */
class UxHelper
{
    private static $diasSemana = ['domingo', 'segunda-feira', 'terça-feira', 'quarta-feira', 'quinta-feira', 'sexta-feira', 'sábado'];

    /**
     * Nome em destaque com o código (registro) como informação secundária.
     */
    public static function nomeComCodigo($nome, $codigo)
    {
        if ($nome === null || $nome === '') {
            return '<span class="text-muted">Participante removido</span>'
                . '<small class="codigo-secundario">Registro ' . Html::encode($codigo) . '</small>';
        }
        return Html::encode($nome) . '<small class="codigo-secundario">Registro ' . Html::encode($codigo) . '</small>';
    }

    public static function diaSemana($data)
    {
        return self::$diasSemana[(int)date('w', strtotime($data))];
    }

    /**
     * "21/11/2026" + "sábado" (linha secundária).
     */
    public static function dataComDiaSemana($data)
    {
        if (!$data) {
            return '<span class="text-muted">—</span>';
        }
        return date('d/m/Y', strtotime($data)) . '<small class="codigo-secundario">' . self::diaSemana($data) . '</small>';
    }

    /**
     * "sábado, 21/11/2026"
     */
    public static function dataPorExtenso(\DateTime $data)
    {
        return self::$diasSemana[(int)$data->format('w')] . ', ' . $data->format('d/m/Y');
    }

    /**
     * Selo colorido do status de presença (aceita 0/1/2 ou texto).
     */
    public static function seloPresenca($valor)
    {
        $mapa = [
            '1' => ['Presente', 'presente', 'fa-check'],
            'Presente' => ['Presente', 'presente', 'fa-check'],
            '0' => ['Faltou', 'faltou', 'fa-times'],
            'Faltou' => ['Faltou', 'faltou', 'fa-times'],
            '2' => ['Falta justificada', 'justificada', 'fa-file-text-o'],
            'Falta Justificada' => ['Falta justificada', 'justificada', 'fa-file-text-o'],
        ];
        $k = trim((string)$valor);
        if (!isset($mapa[$k])) {
            return '<span class="selo-presenca selo-presenca--sem">Não registrada</span>';
        }
        list($texto, $classe, $icone) = $mapa[$k];
        return '<span class="selo-presenca selo-presenca--' . $classe . '"><i class="fa ' . $icone . '" aria-hidden="true"></i> ' . $texto . '</span>';
    }

    /**
     * Aviso exibido quando a listagem abriu com o último filtro usado (memória de filtro).
     */
    public static function avisoFiltroRestaurado()
    {
        if (!Yii::$app->request->get('restaurado')) {
            return '';
        }
        return '<span class="filtro-restaurado"><i class="fa fa-history"></i> Mostrando o último filtro usado · '
            . Html::a('limpar', [Yii::$app->controller->action->id, 'limpar' => 1]) . '</span>';
    }

    /**
     * Botões padrão do rodapé dos filtros: Filtrar + Limpar (limpa também a memória do filtro).
     */
    public static function botoesFiltro($temFiltro = null)
    {
        $temFiltro = $temFiltro === null ? !empty(Yii::$app->request->queryParams) : $temFiltro;
        $html = Html::submitButton('<i class="fa fa-search"></i> Filtrar', ['class' => 'btn btn-danger']);
        if ($temFiltro) {
            $html .= ' ' . Html::a('<i class="fa fa-eraser"></i> Limpar filtro', [Yii::$app->controller->action->id, 'limpar' => 1], ['class' => 'btn btn-default']);
        }
        return '<div class="filtro-acoes">' . $html . '</div>';
    }
}
