<?php

namespace NFePHP\DA\Tests\NFe;

use NFePHP\DA\NFe\Danfe;
use NFePHP\DA\NFe\DanfeLote;
use NFePHP\DA\NFe\DanfeRtc;
use PHPUnit\Framework\TestCase;
use Smalot\PdfParser\Parser;

class DanfeLoteTest extends TestCase
{
    public function testLoteTemAsFolhasDeTodasAsNotasNaOrdem(): void
    {
        $arquivos = ['nfe_rtc_itens.xml', 'nfe_rtc_mono.xml', 'nfe_rtc_completa.xml'];
        $lote = new DanfeLote();
        $folhasSeparadas = [];
        foreach ($arquivos as $arquivo) {
            $xml = file_get_contents(TEST_FIXTURES . 'xml/' . $arquivo);
            $folhasSeparadas[] = (new Parser())->parseContent((new DanfeRtc($xml))->render())->getPages();
            $lote->adicionar(new DanfeRtc($xml));
        }

        $folhasLote = (new Parser())->parseContent($lote->render())->getPages();

        $esperadas = array_merge(...$folhasSeparadas);
        $this->assertCount(count($esperadas), $folhasLote);
        foreach ($esperadas as $i => $folha) {
            $this->assertSame($folha->getText(), $folhasLote[$i]->getText(), "Folha " . ($i + 1));
        }
    }

    public function testLoteComDanfeQueReajustaAFolha1NaoDeixaFolhasExtras(): void
    {
        $xml = file_get_contents(TEST_FIXTURES . 'xml/nfe.xml');
        $avulsa = count((new Parser())->parseContent((new Danfe($xml))->render())->getPages());

        $pdf = (new DanfeLote())->adicionar(new Danfe($xml))->adicionar(new Danfe($xml))->render();

        $this->assertCount(2 * $avulsa, (new Parser())->parseContent($pdf)->getPages());
    }

    public function testLoteRecusaClassesDiferentes(): void
    {
        $xml = file_get_contents(TEST_FIXTURES . 'xml/nfe_rtc_itens.xml');
        $lote = (new DanfeLote())->adicionar(new Danfe($xml));

        $this->expectException(\InvalidArgumentException::class);
        $lote->adicionar(new DanfeRtc($xml));
    }

    public function testLoteVazio(): void
    {
        $this->expectException(\LogicException::class);
        (new DanfeLote())->render();
    }
}
