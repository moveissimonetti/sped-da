<?php
error_reporting(E_ALL);
ini_set('display_errors', 'On');
require_once '../../bootstrap.php';

use NFePHP\DA\NFe\Danfe;
use NFePHP\DA\NFe\DanfeLote;
use NFePHP\DA\NFe\DanfeRtc;

// Gera várias DANFEs em um único PDF, na ordem em que forem adicionadas ao lote.
// Todas devem ser da mesma classe: só Danfe ou só DanfeRtc.
$arquivos = [
    __DIR__ . '/fixtures/mod55-nfe_1.xml',
    __DIR__ . '/fixtures/mod55-nfe_2.xml',
    __DIR__ . '/fixtures/mod55-nfe_4.xml',
];
$logo = 'data://text/plain;base64,'. base64_encode(file_get_contents(realpath(__DIR__ . '/../images/tulipas.png')));

try {
    $lote = new DanfeLote();
    foreach ($arquivos as $arquivo) {
        // cada nota é configurada como na geração individual (ver danfe.php)
        $danfe = new DanfeRtc(file_get_contents($arquivo));
        $danfe->exibirPIS = true;
        $danfe->exibirValorTributos = true;
        $danfe->setDefaultFont('times');
        $danfe->creditsIntegratorFooter('WEBNFe Sistemas - http://www.webenf.com.br');
        $lote->adicionar($danfe);
    }

    //Gera um único PDF com todas as notas; o logo vale para todas
    $pdf = $lote->render($logo);
    header('Content-Type: application/pdf');
    echo $pdf;
} catch (\Exception $e) {
    echo "Ocorreu um erro durante o processamento :" . $e->getMessage();
}
