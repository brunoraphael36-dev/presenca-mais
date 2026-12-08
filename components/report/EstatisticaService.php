<?php

namespace app\components\report;

use yii\db\Expression;
use yii\db\Query;

/**
 * Consultas agregadas usadas pelos relatórios (telas de gráficos e exportações Excel).
 *
 * Filtros aceitos (todos opcionais):
 *  - data_inicio / data_fim : 'Y-m-d'
 *  - grupoId                : grupo do registro de presença
 *  - grupoParticipanteId    : grupo atual do participante
 *  - matricula              : registro do participante (busca parcial)
 *  - presenca               : 0 (faltou), 1 (presente), 2 (falta justificada)
 *  - nome                   : nome do participante (busca parcial)
 */
class EstatisticaService
{
    const PRESENTE = 1;
    const FALTOU = 0;
    const JUSTIFICADA = 2;

    public static $statusLabels = [
        self::PRESENTE    => 'Presente',
        self::FALTOU      => 'Faltou',
        self::JUSTIFICADA => 'Falta Justificada',
    ];

    /** Cores (hex sem #) por status, usadas no Excel e na web. */
    public static $statusColors = [
        self::PRESENTE    => '27AE60',
        self::FALTOU      => 'E74C3C',
        self::JUSTIFICADA => 'F39C12',
    ];

    /**
     * Consulta base de presenças com participante e grupo, já filtrada.
     *
     * Aliases: p = Presenca, pa = Participante, g = Grupo (do registro), gp = Grupo (do participante)
     *
     * @param array $f
     * @return Query
     */
    public static function presencaQuery(array $f = [])
    {
        $q = (new Query())
            ->from(['p' => '{{%Presenca}}'])
            ->leftJoin(['pa' => '{{%Participante}}'], '[[pa.matricula]] = [[p.matricula]]')
            ->leftJoin(['g' => '{{%Grupo}}'], '[[g.id]] = [[p.grupoId]]')
            ->leftJoin(['gp' => '{{%Grupo}}'], '[[gp.id]] = [[pa.grupoId]]');

        if (!empty($f['data_inicio'])) {
            $q->andWhere(['>=', 'p.data', $f['data_inicio']]);
        }
        if (!empty($f['data_fim'])) {
            $q->andWhere(['<=', 'p.data', $f['data_fim']]);
        }
        if (isset($f['grupoId']) && $f['grupoId'] !== '' && $f['grupoId'] !== null) {
            $q->andWhere(['p.grupoId' => (int)$f['grupoId']]);
        }
        if (isset($f['grupoParticipanteId']) && $f['grupoParticipanteId'] !== '' && $f['grupoParticipanteId'] !== null) {
            $q->andWhere(['pa.grupoId' => (int)$f['grupoParticipanteId']]);
        }
        if (isset($f['presenca']) && $f['presenca'] !== '' && $f['presenca'] !== null) {
            $q->andWhere(new Expression('CAST([[p.presenca]] AS VARCHAR) = :st', [':st' => (string)(int)$f['presenca']]));
        }
        if (!empty($f['matricula'])) {
            $q->andWhere(['like', 'p.matricula', $f['matricula']]);
        }
        if (!empty($f['nome'])) {
            $q->andWhere(['ilike', 'pa.nome', $f['nome']]);
        }

        return $q;
    }

    /**
     * Expressões SUM(CASE ...) para contagem por status.
     */
    private static function statusColumns()
    {
        return [
            'presentes'    => new Expression("SUM(CASE WHEN CAST([[p.presenca]] AS VARCHAR) = '1' THEN 1 ELSE 0 END)"),
            'faltas'       => new Expression("SUM(CASE WHEN CAST([[p.presenca]] AS VARCHAR) = '0' THEN 1 ELSE 0 END)"),
            'justificadas' => new Expression("SUM(CASE WHEN CAST([[p.presenca]] AS VARCHAR) = '2' THEN 1 ELSE 0 END)"),
            'total'        => new Expression('COUNT(*)'),
        ];
    }

    /**
     * Converte contagens para inteiros e calcula percentuais (0..1).
     */
    private static function normalize(array $row)
    {
        foreach (['presentes', 'faltas', 'justificadas', 'total', 'participantes'] as $k) {
            if (array_key_exists($k, $row)) {
                $row[$k] = (int)$row[$k];
            }
        }
        $total = isset($row['total']) ? $row['total'] : 0;
        $row['percentual'] = $total > 0 ? $row['presentes'] / $total : 0;
        $row['percentualFaltas'] = $total > 0 ? ($row['faltas'] + $row['justificadas']) / $total : 0;
        return $row;
    }

    /**
     * Totais gerais.
     *
     * @return array presentes, faltas, justificadas, total, percentual, participantes, grupos, dias
     */
    public static function totais(array $f = [])
    {
        $cols = self::statusColumns();
        $cols['participantes'] = new Expression('COUNT(DISTINCT [[p.matricula]])');
        $cols['dias'] = new Expression('COUNT(DISTINCT [[p.data]])');
        $cols['primeiraData'] = new Expression('MIN([[p.data]])');
        $cols['ultimaData'] = new Expression('MAX([[p.data]])');

        $row = self::presencaQuery($f)->select($cols)->one();
        if (!$row) {
            $row = ['presentes' => 0, 'faltas' => 0, 'justificadas' => 0, 'total' => 0, 'participantes' => 0, 'dias' => 0];
        }
        $row = self::normalize($row);
        $row['dias'] = (int)$row['dias'];
        return $row;
    }

    /**
     * Quantidade por status (para gráficos de pizza).
     *
     * @return array [['status' => 1, 'label' => 'Presente', 'total' => 10, 'percentual' => 0.5], ...]
     */
    public static function porStatus(array $f = [])
    {
        $t = self::totais($f);
        $map = [
            self::PRESENTE    => $t['presentes'],
            self::FALTOU      => $t['faltas'],
            self::JUSTIFICADA => $t['justificadas'],
        ];
        $rows = [];
        foreach ($map as $status => $qtd) {
            $rows[] = [
                'status'     => $status,
                'label'      => self::$statusLabels[$status],
                'total'      => $qtd,
                'percentual' => $t['total'] > 0 ? $qtd / $t['total'] : 0,
            ];
        }
        return $rows;
    }

    /**
     * Evolução por data de chamada.
     */
    public static function porData(array $f = [])
    {
        $cols = array_merge(['data' => 'p.data'], self::statusColumns());
        $rows = self::presencaQuery($f)
            ->select($cols)
            ->groupBy(['p.data'])
            ->orderBy(['p.data' => SORT_ASC])
            ->all();
        return array_map([__CLASS__, 'normalize'], $rows);
    }

    /**
     * Evolução por mês (AAAA-MM).
     */
    public static function porMes(array $f = [])
    {
        $mes = new Expression("TO_CHAR([[p.data]], 'YYYY-MM')");
        $cols = array_merge(['mes' => $mes], self::statusColumns());
        $rows = self::presencaQuery($f)
            ->select($cols)
            ->groupBy([$mes])
            ->orderBy([new Expression('1')])
            ->all();
        return array_map([__CLASS__, 'normalize'], $rows);
    }

    /**
     * Frequência agrupada pelo grupo do registro de presença.
     */
    public static function porGrupo(array $f = [])
    {
        $cols = array_merge([
            'grupoId'       => 'p.grupoId',
            'grupo'         => new Expression("COALESCE([[g.descricao]], 'Sem grupo')"),
            'participantes' => new Expression('COUNT(DISTINCT [[p.matricula]])'),
        ], self::statusColumns());

        $rows = self::presencaQuery($f)
            ->select($cols)
            ->groupBy(['p.grupoId', 'g.descricao'])
            ->orderBy(['g.descricao' => SORT_ASC])
            ->all();
        return array_map([__CLASS__, 'normalize'], $rows);
    }

    /**
     * Frequência por participante. Indexado por matrícula.
     */
    public static function porParticipante(array $f = [])
    {
        $cols = array_merge([
            'matricula' => 'p.matricula',
            'nome'      => new Expression("COALESCE([[pa.nome]], '(não cadastrado)')"),
            'idade'     => 'pa.idade',
            'grupo'     => new Expression("COALESCE([[gp.descricao]], '-')"),
            'ultimaPresenca' => new Expression("MAX(CASE WHEN CAST([[p.presenca]] AS VARCHAR) = '1' THEN [[p.data]] END)"),
        ], self::statusColumns());

        $rows = self::presencaQuery($f)
            ->select($cols)
            ->groupBy(['p.matricula', 'pa.nome', 'pa.idade', 'gp.descricao'])
            ->orderBy(['nome' => SORT_ASC])
            ->all();

        $result = [];
        foreach ($rows as $row) {
            $result[$row['matricula']] = self::normalize($row);
        }
        return $result;
    }

    /**
     * Registros detalhados de presença (para a aba "Registros" do Excel).
     */
    public static function registros(array $f = [], $limit = 100000)
    {
        return self::presencaQuery($f)
            ->select([
                'data'          => 'p.data',
                'matricula'     => 'p.matricula',
                'nome'          => new Expression("COALESCE([[pa.nome]], '(não cadastrado)')"),
                'grupo'         => new Expression("COALESCE([[g.descricao]], 'Sem grupo')"),
                'presenca'      => 'p.presenca',
                'justificativa' => 'p.justificativa',
            ])
            ->orderBy(['p.data' => SORT_DESC, 'nome' => SORT_ASC])
            ->limit($limit)
            ->all();
    }

    /**
     * Resumo cadastral dos grupos (participantes, idades).
     *
     * @param array $f aceita 'grupoId' e 'descricao'
     */
    public static function resumoGrupos(array $f = [])
    {
        $q = (new Query())
            ->select([
                'id'            => 'g.id',
                'grupo'         => 'g.descricao',
                'participantes' => new Expression('COUNT([[pa.id]])'),
                'idadeMedia'    => new Expression('AVG([[pa.idade]])'),
                'idadeMin'      => new Expression('MIN([[pa.idade]])'),
                'idadeMax'      => new Expression('MAX([[pa.idade]])'),
            ])
            ->from(['g' => '{{%Grupo}}'])
            ->leftJoin(['pa' => '{{%Participante}}'], '[[pa.grupoId]] = [[g.id]]')
            ->groupBy(['g.id', 'g.descricao'])
            ->orderBy(['g.descricao' => SORT_ASC]);

        if (!empty($f['grupoId'])) {
            $q->andWhere(['g.id' => (int)$f['grupoId']]);
        }
        if (!empty($f['descricao'])) {
            $q->andWhere(['ilike', 'g.descricao', $f['descricao']]);
        }

        $rows = [];
        foreach ($q->all() as $row) {
            $row['participantes'] = (int)$row['participantes'];
            $row['idadeMedia'] = $row['idadeMedia'] !== null ? round((float)$row['idadeMedia'], 1) : null;
            $row['idadeMin'] = $row['idadeMin'] !== null ? (int)$row['idadeMin'] : null;
            $row['idadeMax'] = $row['idadeMax'] !== null ? (int)$row['idadeMax'] : null;
            $rows[(int)$row['id']] = $row;
        }
        return $rows;
    }

    /**
     * Participantes cadastrados (com grupo), respeitando filtros de nome e grupo.
     */
    public static function participantes(array $f = [])
    {
        $q = (new Query())
            ->select([
                'id'        => 'pa.id',
                'nome'      => 'pa.nome',
                'matricula' => 'pa.matricula',
                'idade'     => 'pa.idade',
                'grupoId'   => 'pa.grupoId',
                'grupo'     => new Expression("COALESCE([[g.descricao]], '-')"),
            ])
            ->from(['pa' => '{{%Participante}}'])
            ->leftJoin(['g' => '{{%Grupo}}'], '[[g.id]] = [[pa.grupoId]]')
            ->orderBy(['g.descricao' => SORT_ASC, 'pa.nome' => SORT_ASC]);

        if (!empty($f['grupoId'])) {
            $q->andWhere(['pa.grupoId' => (int)$f['grupoId']]);
        }
        if (!empty($f['nome'])) {
            $q->andWhere(['ilike', 'pa.nome', $f['nome']]);
        }

        return $q->all();
    }

    /**
     * Distribuição de participantes por faixa etária.
     *
     * @param array $participantes resultado de participantes()
     */
    public static function faixasEtarias(array $participantes)
    {
        $faixas = [
            'Até 10 anos'    => [0, 10],
            '11 a 14 anos'   => [11, 14],
            '15 a 17 anos'   => [15, 17],
            '18 a 25 anos'   => [18, 25],
            'Acima de 25'    => [26, PHP_INT_MAX],
        ];
        $result = [];
        foreach ($faixas as $label => $limits) {
            $result[$label] = 0;
        }
        foreach ($participantes as $p) {
            $idade = (int)$p['idade'];
            foreach ($faixas as $label => $limits) {
                if ($idade >= $limits[0] && $idade <= $limits[1]) {
                    $result[$label]++;
                    break;
                }
            }
        }
        $rows = [];
        foreach ($result as $label => $qtd) {
            $rows[] = ['faixa' => $label, 'total' => $qtd];
        }
        return $rows;
    }

    /**
     * Converte 'dd/mm/yyyy' em 'Y-m-d' (ou null).
     */
    public static function parseBrDate($value)
    {
        if (empty($value)) {
            return null;
        }
        $dt = \DateTime::createFromFormat('d/m/Y', $value);
        return $dt ? $dt->format('Y-m-d') : null;
    }

    /**
     * Descrição legível do período filtrado.
     */
    public static function descricaoPeriodo(array $f)
    {
        $ini = !empty($f['data_inicio']) ? date('d/m/Y', strtotime($f['data_inicio'])) : null;
        $fim = !empty($f['data_fim']) ? date('d/m/Y', strtotime($f['data_fim'])) : null;
        if ($ini && $fim) {
            return "Período: {$ini} a {$fim}";
        }
        if ($ini) {
            return "Período: a partir de {$ini}";
        }
        if ($fim) {
            return "Período: até {$fim}";
        }
        return 'Período: todos os registros';
    }

    public static function statusLabel($status)
    {
        return isset(self::$statusLabels[(int)$status]) ? self::$statusLabels[(int)$status] : 'Não informado';
    }
}
