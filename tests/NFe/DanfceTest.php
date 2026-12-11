<?php

namespace NFePHP\DA\Tests\NFe;

use NFePHP\DA\NFe\Danfce;
use NFePHP\DA\Tests\Utils;
use PHPUnit\Framework\TestCase;

/**
 * IBS, CBS e IS no DANFE NFC-e conforme o Manual DANFE NFC-e v6.1 (itens 3.1.2 e 3.1.3)
 */
class DanfceTest extends TestCase
{
    public function test_bloco_de_tributos_traz_os_totais_do_xml(): void
    {
        $texto = $this->texto(new Danfce($this->xml()));

        $this->assertStringContainsString('TRIBUTOS MERAMENTE INFORMATIVOS', $texto);
        $this->assertStringContainsString('(Já incluídos no valor a pagar)', $texto);
        $this->assertStringContainsString('CBS R$ 18,45', $texto);
        $this->assertStringContainsString('IBS UF R$ 1,03', $texto);
        $this->assertStringContainsString('IBS Mun R$ 1,02', $texto);
        $this->assertStringContainsString('IS R$ 2,00', $texto);
    }

    /**
     * O bloco vem depois das formas de pagamento e antes da consulta pela chave de acesso
     */
    public function test_bloco_de_tributos_fica_apos_o_pagamento(): void
    {
        $texto = $this->texto(new Danfce($this->xml()));

        $pagamento = strpos($texto, 'FORMA PAGAMENTO');
        $tributos = strpos($texto, 'TRIBUTOS MERAMENTE INFORMATIVOS');
        $consulta = strpos($texto, 'Consulte pela Chave de Acesso');
        $this->assertNotFalse($consulta);
        $this->assertGreaterThan($pagamento, $tributos);
        $this->assertLessThan($consulta, $tributos);
    }

    /**
     * Tributo sem valor no XML não é impresso: aqui sem ISTot e com gMono zerado
     */
    public function test_omite_tributos_sem_valor_no_xml(): void
    {
        $xml = preg_replace('#<ISTot>.*?</ISTot>#s', '', $this->xml());
        $texto = $this->texto(new Danfce($xml));

        $this->assertStringContainsString('CBS R$ 18,45', $texto);
        $this->assertStringNotContainsString('IS R$', $texto);
        $this->assertStringNotContainsString('Monof.', $texto);
    }

    public function test_monofasia_aparece_quando_tem_valor(): void
    {
        $xml = str_replace(
            ['<vIBSMono>0.00</vIBSMono>', '<vCBSMono>0.00</vCBSMono>'],
            ['<vIBSMono>0.62</vIBSMono>', '<vCBSMono>5.58</vCBSMono>'],
            $this->xml()
        );
        $texto = $this->texto(new Danfce($xml));

        $this->assertStringContainsString('CBS Monof. R$ 5,58', $texto);
        $this->assertStringContainsString('IBS Monof. R$ 0,62', $texto);
        $this->assertStringNotContainsString('Monof. Ret.', $texto);
    }

    /**
     * NFC-e sem os grupos da reforma tributária continua sem o bloco
     */
    public function test_nfce_sem_ibs_cbs_nao_imprime_o_bloco(): void
    {
        $xml = preg_replace(
            ['#<ISTot>.*?</ISTot>#s', '#<IBSCBSTot>.*?</IBSCBSTot>#s', '#<vNFTot>.*?</vNFTot>#s'],
            '',
            $this->xml()
        );
        $texto = $this->texto(new Danfce($xml));

        $this->assertStringNotContainsString('TRIBUTOS MERAMENTE INFORMATIVOS', $texto);
        $this->assertStringContainsString('2.500,00', $texto);
    }

    public function test_valor_a_pagar_usa_o_vnftot(): void
    {
        $texto = $this->texto(new Danfce($this->xml()));

        $this->assertMatchesRegularExpression('#Valor a Pagar R\$\s*2\.522,50#', $texto);
    }

    public function test_tributos_por_item_ficam_desligados_por_padrao(): void
    {
        $texto = $this->texto(new Danfce($this->xml()));

        $this->assertStringNotContainsString('Meramente informativo', $texto);
    }

    public function test_tributos_por_item_quando_habilitados(): void
    {
        $danfce = new Danfce($this->xml());
        $danfce->setExibirTributosItem(true);
        $texto = $this->texto($danfce);

        $this->assertSame(2, substr_count($texto, 'Meramente informativo'));
        $this->assertStringContainsString('CBS R$ 9,00 | IBS R$ 1,00 | IS R$ 1,00', $texto);
        $this->assertStringContainsString('CBS R$ 9,45 | IBS R$ 1,05 | IS R$ 1,00', $texto);
    }

    /**
     * Sem a Divisão II (impressão resumida) não há tributos por item, mas o bloco de totais permanece
     */
    public function test_resumida_mantem_so_o_bloco_de_totais(): void
    {
        $danfce = new Danfce($this->xml());
        $danfce->setExibirTributosItem(true);
        $danfce->setPrintResume(true);
        $texto = $this->texto($danfce);

        $this->assertStringNotContainsString('Meramente informativo', $texto);
        $this->assertStringContainsString('TRIBUTOS MERAMENTE INFORMATIVOS', $texto);
    }

    private function xml(): string
    {
        return file_get_contents(TEST_FIXTURES . 'xml/nfce_rtc.xml');
    }

    private function texto(Danfce $danfce): string
    {
        return Utils::textoPdf($danfce->render());
    }
}
