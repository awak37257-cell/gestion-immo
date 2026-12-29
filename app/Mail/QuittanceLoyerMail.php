<?php

namespace App\Mail;

use App\Models\Paiement;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class QuittanceLoyerMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly Paiement $paiement,
        private readonly string $pdfContent,
    ) {}

    public function envelope(): Envelope
    {
        $mois = $this->paiement->mois
            ? \Illuminate\Support\Carbon::parse($this->paiement->mois)->translatedFormat('F Y')
            : '';

        return new Envelope(
            subject: 'Quittance de loyer — '.trim(($this->paiement->bail->bien->libelle ?? 'Location').' '.$mois),
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.quittance-loyer',
        );
    }

    public function attachments(): array
    {
        return [
            Attachment::fromData(fn () => $this->pdfContent, "quittance-{$this->paiement->id}.pdf")
                ->withMime('application/pdf'),
        ];
    }
}
