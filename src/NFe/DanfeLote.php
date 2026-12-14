<?php

namespace NFePHP\DA\NFe;

/**
 * Agrupa várias DANFEs em um único PDF, na ordem em que foram adicionadas.
 * Cada nota mantém as próprias configurações e a própria numeração de folhas (1/N).
 * Todas devem ser da mesma classe (ex.: só Danfe ou só DanfeRtc), pois o acabamento
 * do Pdf (DanfeRtcPdf) é único para o documento inteiro.
 */
class DanfeLote
{
    /**
     * @var Danfe[]
     */
    protected $danfes = [];

    /**
     * @param Danfe $danfe DANFE já configurada (opções de exibição, cancelamento, créditos etc.)
     * @return $this
     */
    public function adicionar(Danfe $danfe)
    {
        if (!empty($this->danfes) && get_class($danfe) !== get_class($this->danfes[0])) {
            throw new \InvalidArgumentException(sprintf(
                'O lote só aceita DANFEs da mesma classe: %s não pode ser agrupada com %s.',
                get_class($danfe),
                get_class($this->danfes[0])
            ));
        }
        $this->danfes[] = $danfe;
        return $this;
    }

    /**
     * Renderiza todas as DANFEs do lote e retorna o PDF como raw
     *
     * @param string $logo Logo usado em todas as notas do lote
     * @return string
     */
    public function render($logo = '')
    {
        if (empty($this->danfes)) {
            throw new \LogicException('Nenhuma DANFE foi adicionada ao lote.');
        }
        $pdf = null;
        foreach ($this->danfes as $danfe) {
            $pdf = $danfe->montaNoPdf($pdf, $logo);
        }
        return $pdf->getPdf();
    }
}
