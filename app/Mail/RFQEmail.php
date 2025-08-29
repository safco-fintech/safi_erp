<?php

namespace App\Mail;

use App\Models\RequestForQuotation;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class RFQEmail extends Mailable
{
    use Queueable, SerializesModels;

    public $rfq;
    public $message;
    public $subject;

    /**
     * Create a new message instance.
     */
    public function __construct(RequestForQuotation $rfq, $subject = null, $message = null)
    {
        $this->rfq = $rfq;
        $this->subject = $subject ?? "Request for Quotation #{$rfq->rfq_number} from " . config('app.name');
        $this->message = $message ?? "We are requesting quotations for the items listed below. Please submit your quotation by {$rfq->submission_deadline->format('M d, Y')}.";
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
            view: 'emails.rfq',
            with: [
                'rfq' => $this->rfq,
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