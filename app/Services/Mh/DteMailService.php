<?php

namespace App\Services\Mh;

use App\Mail\DteEnviadoMail;
use App\Models\Invoice;
use App\Models\IssuerSetting;
use App\Services\DteService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Mail;

class DteMailService
{
    public function enviarComprobante(Invoice $invoice, string $destinatario, ?IssuerSetting $issuer = null): void
    {
        $invoice->loadMissing(['client', 'items']);
        $issuer ??= IssuerSetting::current();

        $qrDataUri = DteService::generarQrDataUri($invoice);
        $logoDataUri = DteService::logoDataUri();
        $urlConsulta = DteService::urlConsultaPublica($invoice);

        $pdfBinary = Pdf::loadView('invoices.pdf', compact('invoice', 'issuer', 'qrDataUri', 'logoDataUri'))
            ->setPaper('letter', 'portrait')
            ->output();

        $dteArray = DteService::construirJsonDte($invoice, $issuer);
        $jsonContent = json_encode($dteArray, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        $mailable = new DteEnviadoMail($invoice, $issuer, $pdfBinary, $jsonContent, $urlConsulta);

        if (! empty($issuer->smtp_host)) {
            $port = (int) ($issuer->smtp_port ?: 587);
            $enc = strtolower((string) ($issuer->smtp_encryption ?? ''));
            // En Laravel 12 / Symfony Mailer: smtps = SSL implícito (puerto 465), smtp = STARTTLS (puerto 587)
            $scheme = ($enc === 'ssl' || $port === 465) ? 'smtps' : 'smtp';

            $mailer = Mail::build([
                'transport' => 'smtp',
                'scheme' => $scheme,
                'host' => $issuer->smtp_host,
                'port' => $port,
                'username' => $issuer->smtp_username ?: null,
                'password' => $issuer->smtp_password ?: null,
                'timeout' => 15,
            ]);

            $mailer->to($destinatario)->send($mailable);

            return;
        }

        Mail::to($destinatario)->send($mailable);
    }
}
