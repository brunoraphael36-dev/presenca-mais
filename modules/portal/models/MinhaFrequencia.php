<?php

namespace app\modules\portal\models;

use app\models\Participante;
use app\models\Presenca;
use yii\db\Expression;
use yii\db\Query;

/**
 * Consultas do Portal do Participante, sempre restritas ao participante logado
 * (filtro por matrícula exata).
 *
 * "Evento" = um encontro (data + grupo) em que houve chamada de presença.
 *
 * O status de presença é aceito tanto no formato numérico (1 = Presente, 0 = Faltou,
 * 2 = Falta Justificada) quanto no formato texto ('Presente', 'Faltou', 'Falta Justificada').
 */
class MinhaFrequencia
{
    const PRESENTE = 1;
    const FALTOU = 0;
    const JUSTIFICADA = 2;

    /** @var Participante */
    private $participante;

    /** @var string|null 'Y-m-d' */
    public $inicio;
    /** @var string|null 'Y-m-d' */
    public $fim;
    /** @var int|null 0, 1, 2 */
    public $status;

    public function __construct(Participante $participante, array $params = [])
    {
        $this->participante = $participante;
        $this->inicio = self::parseData(isset($params['inicio']) ? $params['inicio'] : null);
        $this->fim = self::parseData(isset($params['fim']) ? $params['fim'] : null);
        if (isset($params['status']) && in_array((string)$params['status'], ['0', '1', '2'], true)) {
            $this->status = (int)$params['status'];
        }
    }

    public function temFiltro()
    {
        return $this->inicio || $this->fim || $this->status !== null;
    }

    /**
     * Converte o valor gravado (numérico ou texto) para 0/1/2, ou null se desconhecido.
     */
    public static function normalizarStatus($valor)
    {
        if ($valor === null || $valor === '') {
            return null;
        }
        $mapa = [
            '1' => self::PRESENTE, Presenca::PRESENTE => self::PRESENTE,
            '0' => self::FALTOU, Presenca::FALTOU => self::FALTOU,
            '2' => self::JUSTIFICADA, Presenca::FALTA_JUSTIFICADA => self::JUSTIFICADA,
        ];
        $valor = (string)$valor;
        return isset($mapa[$valor]) ? $mapa[$valor] : null;
    }

    /**
     * Expressão SQL que normaliza a coluna de presença para 0/1/2.
     */
    private static function statusSql($coluna)
    {
        $c = "CAST($coluna AS VARCHAR)";
        return "(CASE WHEN $c IN ('1', 'Presente') THEN 1"
            . " WHEN $c IN ('0', 'Faltou') THEN 0"
            . " WHEN $c IN ('2', 'Falta Justificada') THEN 2 END)";
    }

    private static function contagens($coluna)
    {
        $s = self::statusSql($coluna);
        return [
            'presentes' => new Expression("SUM(CASE WHEN $s = 1 THEN 1 ELSE 0 END)"),
            'faltas' => new Expression("SUM(CASE WHEN $s = 0 THEN 1 ELSE 0 END)"),
            'justificadas' => new Expression("SUM(CASE WHEN $s = 2 THEN 1 ELSE 0 END)"),
            'total' => new Expression('COUNT(*)'),
        ];
    }

    private static function normalizarContagem(array $row)
    {
        foreach (['presentes', 'faltas', 'justificadas', 'total'] as $k) {
            $row[$k] = isset($row[$k]) ? (int)$row[$k] : 0;
        }
        $row['percentual'] = $row['total'] > 0 ? $row['presentes'] / $row['total'] : 0;
        return $row;
    }

    /**
     * Registros do próprio participante no período (sem filtro de status).
     *
     * @return Query
     */
    private function meusRegistros()
    {
        $q = (new Query())
            ->from(['p' => '{{%Presenca}}'])
            ->where(['p.matricula' => (string)$this->participante->matricula]);

        if ($this->inicio) {
            $q->andWhere(['>=', 'p.data', $this->inicio]);
        }
        if ($this->fim) {
            $q->andWhere(['<=', 'p.data', $this->fim]);
        }
        return $q;
    }

    /**
     * @return array presentes, faltas, justificadas, total, percentual, ultimaData
     */
    public function totais()
    {
        $cols = self::contagens('[[p.presenca]]');
        $cols['ultimaData'] = new Expression('MAX([[p.data]])');

        $row = $this->meusRegistros()->select($cols)->one();
        return self::normalizarContagem($row ? $row : []);
    }

    /**
     * @return array [['mes' => 'AAAA-MM', 'presentes' => .., 'faltas' => .., 'justificadas' => .., 'total' => .., 'percentual' => ..], ...]
     */
    public function porMes()
    {
        $mes = new Expression("TO_CHAR([[p.data]], 'YYYY-MM')");
        $rows = $this->meusRegistros()
            ->select(array_merge(['mes' => $mes], self::contagens('[[p.presenca]]')))
            ->groupBy([$mes])
            ->orderBy([new Expression('1')])
            ->all();
        return array_map([__CLASS__, 'normalizarContagem'], $rows);
    }

    /**
     * Registros de presença do participante (com filtro de status).
     *
     * @return \yii\db\ActiveQuery
     */
    public function registrosQuery()
    {
        $q = Presenca::find()
            ->with('grupo')
            ->where(['matricula' => (string)$this->participante->matricula]);

        if ($this->inicio) {
            $q->andWhere(['>=', 'data', $this->inicio]);
        }
        if ($this->fim) {
            $q->andWhere(['<=', 'data', $this->fim]);
        }
        if ($this->status !== null) {
            $q->andWhere(new Expression(self::statusSql('[[presenca]]') . ' = :st', [':st' => $this->status]));
        }

        return $q->orderBy(['data' => SORT_DESC, 'id' => SORT_DESC]);
    }

    /**
     * Eventos (encontros) do participante: todos os do grupo atual e, de outros grupos,
     * apenas aqueles em que ele tem presença registrada — com a situação dele em cada um.
     *
     * Colunas: data, grupoId, grupo, total, presentes, minhaPresenca (0/1/2 ou null = sem registro), minhaJustificativa
     *
     * @return Query
     */
    public function eventosQuery()
    {
        $m = (string)$this->participante->matricula;

        // Encontros (data + grupo) de outros grupos em que o participante tem registro
        $meusEncontros = (new Query())
            ->select(['mp.data', 'mp.grupoId'])
            ->from(['mp' => '{{%Presenca}}'])
            ->where(['mp.matricula' => $m])
            ->andWhere(['not', ['mp.grupoId' => null]]);

        $s = self::statusSql('[[p.presenca]]');

        $q = (new Query())
            ->select([
                'data' => 'p.data',
                'grupoId' => 'p.grupoId',
                'grupo' => 'g.descricao',
                'total' => new Expression('COUNT(*)'),
                'presentes' => new Expression("SUM(CASE WHEN $s = 1 THEN 1 ELSE 0 END)"),
                'minhaPresenca' => new Expression("MAX(CASE WHEN [[p.matricula]] = :pm1 THEN $s END)", [':pm1' => $m]),
                'minhaJustificativa' => new Expression(
                    'MAX(CASE WHEN [[p.matricula]] = :pm2 THEN [[p.justificativa]] END)',
                    [':pm2' => $m]
                ),
            ])
            ->from(['p' => '{{%Presenca}}'])
            ->leftJoin(['g' => '{{%Grupo}}'], '[[g.id]] = [[p.grupoId]]')
            ->where(['or',
                ['p.grupoId' => (int)$this->participante->grupoId],
                ['in', ['p.data', 'p.grupoId'], $meusEncontros],
                ['and', ['p.grupoId' => null], ['p.matricula' => $m]],
            ])
            ->groupBy(['p.data', 'p.grupoId', 'g.descricao']);

        if ($this->inicio) {
            $q->andWhere(['>=', 'p.data', $this->inicio]);
        }
        if ($this->fim) {
            $q->andWhere(['<=', 'p.data', $this->fim]);
        }

        return $q->orderBy(['p.data' => SORT_DESC, 'g.descricao' => SORT_ASC]);
    }

    /**
     * Quantidade de presenças consecutivas mais recentes (faltas justificadas interrompem).
     */
    public function sequenciaAtual()
    {
        $status = Presenca::find()
            ->select(new Expression(self::statusSql('[[presenca]]')))
            ->where(['matricula' => (string)$this->participante->matricula])
            ->orderBy(['data' => SORT_DESC, 'id' => SORT_DESC])
            ->limit(500)
            ->column();

        $seq = 0;
        foreach ($status as $s) {
            if ((string)$s !== '1') {
                break;
            }
            $seq++;
        }
        return $seq;
    }

    private static function parseData($valor)
    {
        if (empty($valor) || !is_string($valor)) {
            return null;
        }
        $dt = \DateTime::createFromFormat('!Y-m-d', $valor);
        return ($dt && $dt->format('Y-m-d') === $valor) ? $valor : null;
    }
}
