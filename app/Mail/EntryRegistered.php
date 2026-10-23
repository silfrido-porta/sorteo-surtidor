<?php

namespace App\Mail;

use App\Models\Entry;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** Email de confirmación al participante. Se envía en segundo plano (cola). */
class EntryRegistered extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public int $tries = 3;

    public function __construct(public Entry $entry) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Tu factura quedó registrada · '.config('sorteo.titulo'));
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.entry-registered');
    }
}
