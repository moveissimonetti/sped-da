<?php

namespace NFePHP\DA\NFe\Traits;

use NFePHP\DA\Legacy\Pdf;

/**
 * IBS, CBS e IS no DANFE NFC-e (Manual DANFE NFC-e v6.1, itens 3.1.2 e 3.1.3): bloco
 * "TRIBUTOS MERAMENTE INFORMATIVOS" após as formas de pagamento e, opcionalmente, a linha
 * de tributos de cada item. Só entram valores informados no XML; nada é estimado.
 */
trait TraitTributosInformativos
{
    /**
     * Bloco com os totais da operação; não é impresso quando o XML não traz IBSCBSTot nem ISTot.
     *
     * @param float $y
     * @return float
     */
    protected function blocoTributos($y)
    {
        $linhas = $this->linhasTributosTotais();
        if (empty($linhas)) {
            return $y;
        }
        $fontes = $this->fontesTributos();
        $w = $this->wPrint;
        $yIni = $y + 1;
        $y = $yIni + 0.5;
        $y += $this->pdf->textBox(
            $this->margem,
            $y,
            $w,
            3,
            'TRIBUTOS MERAMENTE INFORMATIVOS',
            $fontes['titulo'],
            'T',
            'C',
            false,
            '',
            false
        );
        $y += $this->pdf->textBox(
            $this->margem,
            $y,
            $w,
            3,
            '(Já incluídos no valor a pagar)',
            $fontes['nota'],
            'T',
            'C',
            false,
            '',
            false
        );
        foreach ($linhas as $linha) {
            foreach ($this->quebrarEntradas($linha, $w - 2, $fontes['valor']) as $texto) {
                $y += $this->pdf->textBox(
                    $this->margem + 1,
                    $y,
                    $w - 2,
                    3,
                    $texto,
                    $fontes['valor'],
                    'T',
                    'C',
                    false,
                    '',
                    false
                );
            }
        }
        $y += $this->pdf->textBox(
            $this->margem + 1,
            $y,
            $w - 2,
            3,
            "Valores exibidos apenas para transparência tributária.\n"
                . "Não alteram o valor total da NF-e nem o valor a pagar.",
            $fontes['nota'],
            'T',
            'C',
            false,
            '',
            false
        );
        $this->pdf->rect($this->margem, $yIni, $w, $this->blocoTributosH - 2);
        return $yIni - 1 + $this->blocoTributosH;
    }

    /**
     * @return float
     */
    protected function calculateHeightTributos()
    {
        $linhas = $this->linhasTributosTotais();
        if (empty($linhas)) {
            return 0.0;
        }
        $fontes = $this->fontesTributos();
        $n = 0;
        foreach ($linhas as $linha) {
            $n += count($this->quebrarEntradas($linha, $this->larguraImpressao() - 2, $fontes['valor']));
        }
        // o textBox avança uma linha pelo tamanho da fonte em mm
        $mm = 25.4 / 72;
        $caixa = 0.5
            + $fontes['titulo']['size'] * $mm
            + $fontes['nota']['size'] * $mm * 3
            + $fontes['valor']['size'] * $mm * $n
            + 1;
        // 1 mm antes e depois da caixa
        return $caixa + 2;
    }

    /**
     * Linha "Meramente informativo" de um item, ou '' quando ele não tem IBS, CBS nem IS.
     *
     * @param \DOMElement $det
     * @return string
     */
    protected function tributosDoItem($det)
    {
        $imposto = $det->getElementsByTagName('imposto')->item(0);
        $ibscbs = $this->filhoTributo($imposto, 'IBSCBS');
        $gIbsCbs = $this->filhoTributo($ibscbs, 'gIBSCBS');
        $gMono = $this->filhoTributo($ibscbs, 'gIBSCBSMono');
        $entradas = array_filter([
            $this->entradaTributo('CBS', $this->filhoTributo($gIbsCbs, 'gCBS'), 'vCBS'),
            $this->entradaTributo('IBS', $gIbsCbs, 'vIBS'),
            $this->entradaTributo('IS', $this->filhoTributo($imposto, 'IS'), 'vIS'),
            $this->entradaTributo('CBS Monof.', $gMono, 'vTotCBSMonoItem', true),
            $this->entradaTributo('IBS Monof.', $gMono, 'vTotIBSMonoItem', true),
        ]);
        if (empty($entradas)) {
            return '';
        }
        return 'Meramente informativo  ' . implode(' | ', $entradas);
    }

    /**
     * Totais de IBSCBSTot e ISTot, em uma linha para os tributos e outra para a monofasia.
     * A monofasia só aparece com valor: a lib de emissão grava gMono zerado em toda nota.
     *
     * @return array<int, array<int, string>>
     */
    protected function linhasTributosTotais()
    {
        if (empty($this->IBSCBSTot) && empty($this->ISTot)) {
            return [];
        }
        $gIbs = $this->filhoTributo($this->IBSCBSTot, 'gIBS');
        $gMono = $this->filhoTributo($this->IBSCBSTot, 'gMono');
        $linhas = [
            array_values(array_filter([
                $this->entradaTributo('CBS', $this->filhoTributo($this->IBSCBSTot, 'gCBS'), 'vCBS'),
                $this->entradaTributo('IBS UF', $this->filhoTributo($gIbs, 'gIBSUF'), 'vIBSUF'),
                $this->entradaTributo('IBS Mun', $this->filhoTributo($gIbs, 'gIBSMun'), 'vIBSMun'),
                $this->entradaTributo('IS', $this->ISTot, 'vIS'),
            ])),
            array_values(array_filter([
                $this->entradaTributo('CBS Monof.', $gMono, 'vCBSMono', true),
                $this->entradaTributo('IBS Monof.', $gMono, 'vIBSMono', true),
                $this->entradaTributo('CBS Monof. Ret.', $gMono, 'vCBSMonoReten', true),
                $this->entradaTributo('IBS Monof. Ret.', $gMono, 'vIBSMonoReten', true),
            ])),
        ];
        return array_values(array_filter($linhas));
    }

    /**
     * @param string $rotulo
     * @param \DOMNode|null $node
     * @param string $tag
     * @param bool $somentePositivo
     * @return string
     */
    protected function entradaTributo($rotulo, $node, $tag, $somentePositivo = false)
    {
        $campo = $this->filhoTributo($node, $tag);
        if (empty($campo) || trim($campo->nodeValue) === '') {
            return '';
        }
        $valor = (float) $campo->nodeValue;
        if ($somentePositivo && $valor <= 0) {
            return '';
        }
        return $rotulo . ' R$ ' . number_format($valor, 2, ',', '.');
    }

    /**
     * Filho direto pelo nome, para não confundir grupos homônimos (ex.: vIBS do item e do gMono).
     *
     * @param \DOMNode|null $node
     * @param string $nome
     * @return \DOMElement|null
     */
    protected function filhoTributo($node, $nome)
    {
        if (empty($node)) {
            return null;
        }
        foreach ($node->childNodes as $child) {
            if ($child->nodeType === XML_ELEMENT_NODE && $child->localName === $nome) {
                return $child;
            }
        }
        return null;
    }

    /**
     * Agrupa as entradas em linhas que cabem na largura, sem separar rótulo e valor.
     *
     * @param array<int, string> $entradas
     * @param float $largura
     * @param array $aFont
     * @return array<int, string>
     */
    protected function quebrarEntradas(array $entradas, $largura, array $aFont)
    {
        $medidor = new Pdf();
        $medidor->setFont($aFont['font'], $aFont['style'], $aFont['size']);
        $linhas = [];
        $atual = '';
        foreach ($entradas as $entrada) {
            $tentativa = $atual === '' ? $entrada : $atual . ' | ' . $entrada;
            $larguraTexto = $medidor->getStringWidth(mb_convert_encoding($tentativa, 'ISO-8859-1', 'UTF-8'));
            if ($atual !== '' && $larguraTexto > $largura) {
                $linhas[] = $atual;
                $atual = $entrada;
            } else {
                $atual = $tentativa;
            }
        }
        if ($atual !== '') {
            $linhas[] = $atual;
        }
        return $linhas;
    }

    /**
     * @return array<string, array>
     */
    protected function fontesTributos()
    {
        $pequeno = $this->paperwidth < 70;
        return [
            'titulo' => ['font' => $this->fontePadrao, 'size' => $pequeno ? 6 : 7, 'style' => 'B'],
            'valor' => ['font' => $this->fontePadrao, 'size' => $pequeno ? 5 : 6, 'style' => ''],
            'nota' => ['font' => $this->fontePadrao, 'size' => $pequeno ? 4 : 5, 'style' => ''],
        ];
    }

    /**
     * Largura útil; calculada aqui porque a altura do papel é medida antes de wPrint existir.
     *
     * @return float
     */
    protected function larguraImpressao()
    {
        return $this->paperwidth - (2 * $this->margem);
    }
}
