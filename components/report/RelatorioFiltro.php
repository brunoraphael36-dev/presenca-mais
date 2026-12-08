<?php

namespace app\components\report;

use yii\base\Model;

/**
 * Filtros comuns das telas de relatório e das exportações Excel.
 *
 * Aceita os parâmetros do próprio formulário (RelatorioFiltro[...]) e também os
 * dos formulários de busca dos módulos (PresencaSearch, ParticipanteSearch, GrupoSearch),
 * permitindo exportar exatamente o que está filtrado na listagem.
 */
class RelatorioFiltro extends Model
{
    public $data_inicio;
    public $data_fim;
    public $grupoId;
    public $matricula;
    public $presenca;
    public $nome;
    public $descricao;

    public function rules()
    {
        return [
            [['data_inicio', 'data_fim'], 'date', 'format' => 'php:d/m/Y', 'message' => 'Data inválida (use dd/mm/aaaa).'],
            [['grupoId', 'presenca'], 'integer'],
            [['presenca'], 'in', 'range' => [0, 1, 2]],
            [['matricula', 'nome', 'descricao'], 'string', 'max' => 255],
            [['matricula', 'nome', 'descricao'], 'trim'],
            [['data_fim'], 'validarPeriodo'],
        ];
    }

    /**
     * Mensagens dos filtros inválidos que foram ignorados (exibidas na tela, H9).
     *
     * @var string[] atributo => mensagem
     */
    public $avisos = [];

    /**
     * A data final não pode ser anterior à inicial.
     */
    public function validarPeriodo($attribute)
    {
        $ini = EstatisticaService::parseBrDate($this->data_inicio);
        $fim = EstatisticaService::parseBrDate($this->data_fim);
        if ($ini && $fim && $fim < $ini) {
            $this->addError($attribute, 'A data final (' . $this->data_fim . ') é anterior à data inicial (' . $this->data_inicio . ').');
        }
    }

    public function attributeLabels()
    {
        return [
            'data_inicio' => 'Data inicial',
            'data_fim'    => 'Data final',
            'grupoId'     => 'Grupo',
            'matricula'   => 'Participante',
            'presenca'    => 'Status',
            'nome'        => 'Nome',
            'descricao'   => 'Descrição',
        ];
    }

    /**
     * Carrega filtros da query string.
     *
     * @param array $params
     * @param string[] $searchForms nomes de formulários de busca aceitos além do próprio
     * @return static
     */
    public static function fromRequest(array $params, array $searchForms = [])
    {
        $model = new static();
        foreach ($searchForms as $form) {
            if (!empty($params[$form]) && is_array($params[$form])) {
                $model->setAttributes(array_intersect_key($params[$form], array_flip($model->attributes())), false);
            }
        }
        $model->load($params);
        foreach ($model->attributes() as $attr) {
            if ($model->$attr === '') {
                $model->$attr = null;
            }
        }
        if (!$model->validate()) {
            // Ignora os valores inválidos, mas avisa o usuário (antes eram descartados em silêncio)
            foreach ($model->getFirstErrors() as $attr => $msg) {
                $model->avisos[$attr] = $model->getAttributeLabel($attr) . ': ' . $msg . ' Este filtro foi ignorado.';
                $model->$attr = null;
            }
            $model->clearErrors();
        }
        return $model;
    }

    /**
     * Filtros no formato esperado por EstatisticaService.
     */
    public function toFiltros()
    {
        return [
            'data_inicio' => EstatisticaService::parseBrDate($this->data_inicio),
            'data_fim'    => EstatisticaService::parseBrDate($this->data_fim),
            'grupoId'     => $this->grupoId,
            'matricula'   => $this->matricula,
            'presenca'    => $this->presenca,
            'nome'        => $this->nome,
            'descricao'   => $this->descricao,
        ];
    }

    /**
     * Parâmetros para manter o filtro em links (ex.: botão "Exportar Excel").
     */
    public function toQueryParams()
    {
        $data = array_filter($this->getAttributes(), function ($v) {
            return $v !== null && $v !== '';
        });
        return empty($data) ? [] : [$this->formName() => $data];
    }

    public function hasFiltros()
    {
        return count($this->toQueryParams()) > 0;
    }
}
