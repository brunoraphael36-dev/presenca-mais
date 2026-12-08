<?php

namespace app\components\report;

use Yii;
use yii\db\Query;

/**
 * Elegibilidade dos participantes: sinaliza para o administrador quem é destaque
 * (boa frequência) e quem precisa de atenção (frequência baixa ou faltas seguidas).
 *
 * Regras (limites em Yii::$app->params['elegibilidade']):
 *  - Dados insuficientes: menos de `minimoRegistros` registros no período;
 *  - Atenção:  frequência < `atencao` OU `faltasSeguidas` faltas seguidas sem justificativa
 *              (contadas a partir do registro mais recente; faltas justificadas não contam nem interrompem);
 *  - Destaque: frequência >= `destaque` (e nenhum motivo de atenção);
 *  - Regular:  demais casos.
 *
 * Frequência = presenças / total de registros (mesma fórmula dos relatórios).
 */
class ElegibilidadeService
{
    const DESTAQUE = 'destaque';
    const REGULAR = 'regular';
    const ATENCAO = 'atencao';
    const SEM_DADOS = 'sem_dados';

    public static $classes = [
        self::DESTAQUE  => ['label' => 'Destaque',            'icon' => 'fa-star',                 'css' => 'success', 'color' => '#27ae60'],
        self::REGULAR   => ['label' => 'Regular',             'icon' => 'fa-check-circle',         'css' => 'info',    'color' => '#3c8dbc'],
        self::ATENCAO   => ['label' => 'Atenção',             'icon' => 'fa-exclamation-triangle', 'css' => 'danger',  'color' => '#e74c3c'],
        self::SEM_DADOS => ['label' => 'Dados insuficientes', 'icon' => 'fa-question-circle',      'css' => 'default', 'color' => '#95a5a6'],
    ];

    /** Opções de período (dias => rótulo). */
    public static $periodos = [
        30  => 'Últimos 30 dias',
        60  => 'Últimos 60 dias',
        90  => 'Últimos 90 dias',
        180 => 'Últimos 6 meses',
        365 => 'Último ano',
        0   => 'Todo o histórico',
    ];

    /**
     * @return array destaque, atencao, faltasSeguidas, minimoRegistros, periodoDias
     */
    public static function config()
    {
        $padrao = [
            'destaque' => 0.75,
            'atencao' => 0.50,
            'faltasSeguidas' => 3,
            'minimoRegistros' => 3,
            'periodoDias' => 90,
        ];
        $params = isset(Yii::$app->params['elegibilidade']) ? Yii::$app->params['elegibilidade'] : [];
        return array_merge($padrao, $params);
    }

    /**
     * Data inicial ('Y-m-d') para um período em dias, ou null para todo o histórico.
     */
    public static function inicioPeriodo($dias)
    {
        $dias = (int)$dias;
        return $dias > 0 ? date('Y-m-d', strtotime("-{$dias} days")) : null;
    }

    /**
     * Classifica os participantes cadastrados.
     *
     * @param array $f grupoId (opcional), dias (opcional; padrão da configuração)
     * @return array lista ordenada por nome; cada item: id, nome, matricula, grupo, grupoId,
     *               total, presentes, faltas, justificadas, percentual, faltasSeguidas,
     *               presencasSeguidas, ultimaPresenca, ultimoRegistro, classe, motivos[]
     */
    public static function classificar(array $f = [])
    {
        $cfg = self::config();
        $dias = isset($f['dias']) && $f['dias'] !== '' && $f['dias'] !== null ? (int)$f['dias'] : (int)$cfg['periodoDias'];
        $inicio = self::inicioPeriodo($dias);

        $pq = (new Query())
            ->select(['id' => 'pa.id', 'nome' => 'pa.nome', 'matricula' => 'pa.matricula', 'grupoId' => 'pa.grupoId', 'grupo' => 'g.descricao'])
            ->from(['pa' => '{{%Participante}}'])
            ->leftJoin(['g' => '{{%Grupo}}'], '[[g.id]] = [[pa.grupoId]]')
            ->orderBy(['pa.nome' => SORT_ASC]);
        if (!empty($f['grupoId'])) {
            $pq->andWhere(['pa.grupoId' => (int)$f['grupoId']]);
        }

        $participantes = [];
        foreach ($pq->all() as $p) {
            $participantes[(string)$p['matricula']] = $p + [
                'total' => 0, 'presentes' => 0, 'faltas' => 0, 'justificadas' => 0,
                'faltasSeguidas' => 0, 'presencasSeguidas' => 0,
                'ultimaPresenca' => null, 'ultimoRegistro' => null,
                '_seqFaltasAberta' => true, '_seqPresencasAberta' => true,
            ];
        }
        if (empty($participantes)) {
            return [];
        }

        // Registros do período, do mais recente para o mais antigo
        $rq = (new Query())
            ->select(['matricula' => 'p.matricula', 'data' => 'p.data', 'presenca' => 'p.presenca'])
            ->from(['p' => '{{%Presenca}}'])
            ->where(['p.matricula' => array_map('strval', array_keys($participantes))])
            ->orderBy(['p.data' => SORT_DESC, 'p.id' => SORT_DESC]);
        if ($inicio) {
            $rq->andWhere(['>=', 'p.data', $inicio]);
        }

        foreach ($rq->each(1000) as $r) {
            $m = (string)$r['matricula'];
            if (!isset($participantes[$m])) {
                continue;
            }
            $p = &$participantes[$m];
            $status = self::normalizarStatus($r['presenca']);

            $p['total']++;
            if ($p['ultimoRegistro'] === null) {
                $p['ultimoRegistro'] = $r['data'];
            }

            if ($status === 1) {
                $p['presentes']++;
                if ($p['ultimaPresenca'] === null) {
                    $p['ultimaPresenca'] = $r['data'];
                }
                $p['_seqFaltasAberta'] = false;
                if ($p['_seqPresencasAberta']) {
                    $p['presencasSeguidas']++;
                }
            } elseif ($status === 0) {
                $p['faltas']++;
                if ($p['_seqFaltasAberta']) {
                    $p['faltasSeguidas']++;
                }
                $p['_seqPresencasAberta'] = false;
            } elseif ($status === 2) {
                // Falta justificada: não conta como falta seguida, mas interrompe a sequência de presenças
                $p['justificadas']++;
                $p['_seqPresencasAberta'] = false;
            }
            unset($p);
        }

        $resultado = [];
        foreach ($participantes as $p) {
            unset($p['_seqFaltasAberta'], $p['_seqPresencasAberta']);
            $p['percentual'] = $p['total'] > 0 ? $p['presentes'] / $p['total'] : 0;
            list($p['classe'], $p['motivos']) = self::avaliar($p, $cfg);
            $resultado[] = $p;
        }
        return $resultado;
    }

    /**
     * @return array [classe, motivos[]]
     */
    protected static function avaliar(array $p, array $cfg)
    {
        $pct = function ($v) {
            return number_format($v * 100, 0, ',', '.') . '%';
        };

        if ($p['total'] < $cfg['minimoRegistros']) {
            return [self::SEM_DADOS, [
                $p['total'] == 0
                    ? 'Nenhum registro de presença no período'
                    : sprintf('Apenas %d registro(s) no período (mínimo %d)', $p['total'], $cfg['minimoRegistros']),
            ]];
        }

        $atencao = [];
        if ($p['percentual'] < $cfg['atencao']) {
            $atencao[] = sprintf('Frequência de %s (abaixo de %s)', $pct($p['percentual']), $pct($cfg['atencao']));
        }
        if ($p['faltasSeguidas'] >= $cfg['faltasSeguidas']) {
            $atencao[] = sprintf('%d faltas seguidas sem justificativa', $p['faltasSeguidas']);
        }
        if ($atencao) {
            if ($p['ultimaPresenca'] === null) {
                $atencao[] = 'Nenhuma presença no período';
            }
            return [self::ATENCAO, $atencao];
        }

        if ($p['percentual'] >= $cfg['destaque']) {
            $motivos = [sprintf('Frequência de %s', $pct($p['percentual']))];
            if ($p['presencasSeguidas'] >= 2) {
                $motivos[] = sprintf('%d presenças seguidas', $p['presencasSeguidas']);
            }
            return [self::DESTAQUE, $motivos];
        }

        $motivos = [sprintf('Frequência de %s', $pct($p['percentual']))];
        if ($p['faltasSeguidas'] > 0) {
            $motivos[] = sprintf('%d falta(s) seguida(s) recente(s)', $p['faltasSeguidas']);
        }
        return [self::REGULAR, $motivos];
    }

    /**
     * Mapa matrícula => item classificado.
     */
    public static function porMatricula(array $f = [])
    {
        $mapa = [];
        foreach (self::classificar($f) as $item) {
            $mapa[(string)$item['matricula']] = $item;
        }
        return $mapa;
    }

    /**
     * Quantidade por classe.
     */
    public static function contagem(array $itens)
    {
        $c = array_fill_keys(array_keys(self::$classes), 0);
        foreach ($itens as $i) {
            $c[$i['classe']]++;
        }
        return $c;
    }

    /**
     * Quantidade de participantes em "Atenção" no período padrão (cache de 5 min; usado no menu).
     */
    public static function totalAtencao()
    {
        $calc = function () {
            $c = ElegibilidadeService::contagem(ElegibilidadeService::classificar());
            return $c[ElegibilidadeService::ATENCAO];
        };
        try {
            return (int)Yii::$app->cache->getOrSet(self::cacheKey(), $calc, 300);
        } catch (\Exception $e) {
            Yii::warning('Falha ao calcular elegibilidade: ' . $e->getMessage(), __METHOD__);
            return 0;
        }
    }

    /**
     * Descarta o contador em cache (chamar após lançar presenças ou alterar participantes).
     */
    public static function limparCache()
    {
        Yii::$app->cache->delete(self::cacheKey());
    }

    private static function cacheKey()
    {
        return ['elegibilidade.totalAtencao', date('Y-m-d')];
    }

    /**
     * Aceita status numérico (0/1/2) ou texto ('Presente', 'Faltou', 'Falta Justificada').
     */
    public static function normalizarStatus($valor)
    {
        $mapa = ['1' => 1, 'Presente' => 1, '0' => 0, 'Faltou' => 0, '2' => 2, 'Falta Justificada' => 2];
        $valor = trim((string)$valor);
        return isset($mapa[$valor]) ? $mapa[$valor] : null;
    }

    /**
     * Selo HTML da classe.
     */
    public static function selo($classe, $title = null)
    {
        $c = isset(self::$classes[$classe]) ? self::$classes[$classe] : self::$classes[self::SEM_DADOS];
        return \yii\helpers\Html::tag(
            'span',
            '<i class="fa ' . $c['icon'] . '"></i> ' . $c['label'],
            ['class' => 'label label-' . $c['css'] . ' elegibilidade-selo', 'title' => $title]
        );
    }
}
