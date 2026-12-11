<?php
error_reporting(E_ALL);
ini_set('display_errors', 'On');
require_once '../../bootstrap.php';

use NFePHP\DA\NFe\Danfce;

try {
    //NFC-e com IBS, CBS e IS; para uma NFC-e sem os grupos da reforma tributária use fixtures/NFCeProd1.xml
    $docxml = file_get_contents(__DIR__ . "/fixtures/NFCeRtc.xml");
    $logo = 'data://text/plain;base64,'. base64_encode(file_get_contents(realpath(__DIR__ . '/../images/logo.jpeg')));
    $logo = realpath(__DIR__ . '/../images/logo-nfce.png');

    $danfce = new Danfce($docxml);
    $danfce->debugMode(false);//seta modo debug, deve ser false em produção
    $danfce->setPaperWidth(80); //seta a largura do papel em mm max=80 e min=58
    $danfce->setMargins(2);//seta as margens
    $danfce->setDefaultFont('arial');//altera o font pode ser 'times' ou 'arial'
    $danfce->setOffLineDoublePrint(true); //ativa ou desativa a impressão conjunta das via do consumidor e da via do estabelecimento qnado a nfce for emitida em contingência OFFLINE
    //o bloco "TRIBUTOS MERAMENTE INFORMATIVOS" com os totais de IBS, CBS e IS é sempre impresso quando o XML os traz
    $danfce->setExibirTributosItem(true); //ativa ou desativa a linha de IBS, CBS e IS abaixo de cada item (facultativa)
    //$danfce->setPrintResume(true); //ativa ou desativa a impressao apenas do resumo
    //$danfce->setViaEstabelecimento(); //altera a via do consumidor para a via do estabelecimento, quando a NFCe for emitida em contingência OFFLINE
    //$danfce->setAsCanceled(); //força marcar nfce como cancelada
    $danfce->creditsIntegratorFooter('WEBNFe Sistemas - http://www.webnfe.com.br');
    $pdf = $danfce->render($logo);
    header('Content-Type: application/pdf');
    echo $pdf;
} catch (\Exception $e) {
    echo $e->getMessage();
}
