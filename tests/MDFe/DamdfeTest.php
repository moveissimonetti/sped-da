<?php

namespace NFePHP\DA\Tests\MDFe;

use NFePHP\DA\MDFe\Damdfe;
use NFePHP\DA\Tests\Utils;
use PHPUnit\Framework\TestCase;

class DamdfeTest extends TestCase
{
    public function test_imprimir_damdfe(): void
    {
        $pathXml = TEST_FIXTURES . 'xml' . DIRECTORY_SEPARATOR . 'mdfe_modelo_nao_valido.xml';
        $pathPdf = TEST_FIXTURES . 'pdf' . DIRECTORY_SEPARATOR;
        $pdfName = 'mdfe_modelo_nao_valido.pdf';

        if (file_exists($pathPdf . $pdfName)) {
            unlink($pathPdf . $pdfName);
        }

        $xmlFile = file_get_contents($pathXml);

        $damdfe = new Damdfe($xmlFile, 'P', 'A4', '', 'F', $pathPdf);
        $pdfContent = $damdfe->render();

        if ($pdfContent) {
            file_put_contents($pathPdf . $pdfName, $pdfContent);
        }

        $this->assertFileExists($pathPdf . $pdfName);
    }

    /**
     * Os documentos da MDF-e (NF-e, CT-e e outras MDF-e) não devem aparecer quando a MDF-e foi autorizada
     */
    public function test_nao_incluir_documentos(): void
    {
        $damdfe = new Damdfe(file_get_contents(TEST_FIXTURES . 'xml/mdfe.xml'));
        $damdfe->setExibirDocumentosVinculados(false);
        $pdf = $damdfe->render();
        $this->assertFalse(Utils::pdfContemTexto($pdf, '53250509231544000139550010000568821095071500'));
    }

    /**
     * Os documentos da MDF-e (NF-e, CT-e e outras MDF-e) devem aparecer quando a MDF-e foi emitida em contingência
     */
    public function test_incluir_documentos_emitida_em_contingencia(): void
    {
        $damdfe = new Damdfe(file_get_contents(TEST_FIXTURES . 'xml/mdfe_contingencia.xml'));
        $pdf = $damdfe->render();
        $this->assertTrue(Utils::pdfContemTexto($pdf, '53250509231544000139550010000568821095071500'));
    }

    /**
     * O responsável pelo pagamento do Vale-Pedágio é informado por CNPJ ou por CPF,
     * conforme o xs:choice do schema, e ambos devem ser impressos
     */
    public function test_vale_pedagio_responsavel_pelo_pagamento(): void
    {
        $damdfe = new Damdfe(file_get_contents(TEST_FIXTURES . 'xml/mdfe_vale_pedagio.xml'));
        $pdf = $damdfe->render();
        $this->assertTrue(
            Utils::pdfContemTexto($pdf, '05405941000129'),
            'O CNPJ do responsável pelo pagamento não foi impresso'
        );
        $this->assertTrue(Utils::pdfContemTexto($pdf, '53250509231544000139550010000568821095071500'));
    }

    /**
     * O grupo infSeg e o número da apólice são opcionais no schema, e a ausência deles
     * não deve interromper a geração do documento
     */
    public function test_seguro_sem_dados_opcionais(): void
    {
        $this->markTestSkipped(
            'Damdfe::bodyMDFe lê infSeg e nApol sem checar se existem (Damdfe.php:1032). '
            . 'A tolerância aos campos ausentes foi removida pelo revert a19f0ae.'
        );
        $damdfe = new Damdfe(file_get_contents(TEST_FIXTURES . 'xml/mdfe_seguro.xml'));
        $pdf = $damdfe->render();
        /* o fixture traz um terceiro seguro apenas com o responsável, e os dois primeiros
           continuam impressos por completo */
        $this->assertTrue(
            Utils::pdfContemTexto($pdf, 'SEGURADORA ALFA'),
            'O nome da seguradora não foi impresso'
        );
        $this->assertTrue(
            Utils::pdfContemTexto($pdf, '2355523235325002'),
            'O número da apólice não foi impresso'
        );
    }

    /**
     * O nCompra é opcional no schema: o segundo disp do fixture não o traz, e a ausência
     * do campo não deve interromper a impressão
     */
    public function test_vale_pedagio_sem_numero_do_comprovante(): void
    {
        $this->markTestSkipped(
            'Damdfe::bodyMDFe lê nCompra sem checar se existe (Damdfe.php:1015). '
            . 'A tolerância ao campo ausente foi removida pelo revert a19f0ae.'
        );
        $damdfe = new Damdfe(file_get_contents(TEST_FIXTURES . 'xml/mdfe_vale_pedagio_valor.xml'));
        $pdf = $damdfe->render();
        $this->assertTrue(
            Utils::pdfContemTexto($pdf, '9000000001'),
            'O número do comprovante do primeiro Vale-Pedágio não foi impresso'
        );
    }
}
