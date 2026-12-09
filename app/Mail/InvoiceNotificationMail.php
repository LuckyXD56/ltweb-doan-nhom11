<?php

namespace App\Mail;

use App\Models\HoaDon;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class InvoiceNotificationMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public HoaDon $invoice) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "Thông báo tiền phòng T{$this->invoice->thang}/{$this->invoice->nam} - {$this->invoice->room->room_name}",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.invoice',
        );
    }
}
