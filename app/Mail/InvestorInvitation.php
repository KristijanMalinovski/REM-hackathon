<?php

namespace App\Mail;

use App\Models\Invitation;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class InvestorInvitation extends Mailable
{
    public function __construct(public Invitation $invitation, public string $url) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: __('invest.mail.title'));
    }

    public function content(): Content
    {
        return new Content(view: 'emails.invitation');
    }
}
