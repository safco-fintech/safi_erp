<?php

namespace App\Mail;

use App\Models\Sales\SalesInvoice;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class SalesInvoiceMail extends Mailable
{
    use Queueable, SerializesModels;

    public $invoice;
    public $message;
    public $subject;

    /**
     * Create a new message instance.
     */
    public function __construct(SalesInvoice $invoice, $subject = null, $message = null)
    {
        $this->invoice = $invoice;
        $this->subject = $subject ?? "Invoice #{$invoice->invoice_number} from " . config('app.name');
        $this->message = $message ?? "Please find attached invoice #{$invoice->invoice_number} for your records.";
    }

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        return new Envelope(
            subject: $this->subject,
        );
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        return new Content(
            view: 'emails.sales-invoice',
            with: [
                'invoice' => $this->invoice,
                'message' => $this->message,
            ],
        );
    }

    /**
     * Get the attachments for the message.
     *
     * @return array<int, \Illuminate\Mail\Mailables\Attachment>
     */
    public function attachments(): array
    {
        return [
            // You can add PDF attachment here later
        ];
    }
}
