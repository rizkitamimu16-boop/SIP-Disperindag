<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class AccountCreated extends Mailable
{
    use Queueable, SerializesModels;

    public $user;
    public $setupUrl;

    /**
     * Create a new message instance.
     */
    public function __construct($user, string $setupUrl)
    {
        $this->user = $user;
        $this->setupUrl = $setupUrl;
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Aktivasi Akun Baru - SIP-PERFORMA Disperindag',
        );
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'emails.account_created',
        );
    }

    public function attachments(): array
    {
        return [];
    }
}
