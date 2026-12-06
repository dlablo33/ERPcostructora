<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;

class ReciboNominaMail extends Mailable
{
    public function __construct(
        private string $folio,
        private string $pdf,
        private string $xml,
    ) {}

    public function build(): self
    {
        return $this->subject('Recibo de nómina ' . $this->folio)
            ->html('<p>Adjuntamos tu recibo de nómina timbrado en PDF y XML.</p>')
            ->attachData($this->pdf, $this->folio . '.pdf', ['mime' => 'application/pdf'])
            ->attachData($this->xml, $this->folio . '.xml', ['mime' => 'application/xml']);
    }
}
