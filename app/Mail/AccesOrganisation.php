<?php

namespace App\Mail;

use App\Models\Agence;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class AccesOrganisation extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Agence $agence, public string $emailConnexion) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Votre espace ImmoSuite est prêt');
    }

    public function content(): Content
    {
        return new Content(view: 'emails.acces-organisation');
    }
}
