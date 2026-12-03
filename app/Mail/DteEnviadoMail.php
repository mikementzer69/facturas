<?php

namespace App\Mail;

use App\Models\Invoice;
use App\Models\IssuerSetting;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class DteEnviadoMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public Invoice $invoice,
        public IssuerSetting $issuer,
        public string $pdfBinary,
        public string $jsonContent,
        public string $urlConsulta
    ) {}

    public function envelope(): Envelope
    {
        $fromAddress = $this->issuer->smtp_from_address ?: ($this->issuer->correo ?: config('mail.from.address'));
        $fromName = $this->issuer->smtp_from_name ?: ($this->issuer->nombre_comercial ?: $this->issuer->nombre);

        return new Envelope(
            from: new Address($fromAddress, $fromName),
            subject: "{$this->invoice->tipo_dte_nombre} Electrónica {$this->invoice->numero_control} - {$fromName}",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.dte',
        );
    }

    /**
     * @return array<int, Attachment>
     */
    public function attachments(): array
    {
        return [
            Attachment::fromData(fn () => $this->pdfBinary, $this->invoice->numero_control . '.pdf')
                ->withMime('application/pdf'),
            Attachment::fromData(fn () => $this->jsonContent, $this->invoice->codigo_generacion . '.json')
                ->withMime('application/json'),
        ];
    }
}
