<?php

namespace App\Mail;

use App\Models\InsuranceClaim;
use App\Models\Student;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class InsuranceStatusMail extends Mailable
{
    use Queueable, SerializesModels;

    public InsuranceClaim $claim;
    public ?Student $student;

    public function __construct(InsuranceClaim $claim)
    {
        $claim->loadMissing('student');
        $this->claim = $claim;
        $this->student = $claim->student;
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Insurance Claim Status Update',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.insurance-status',
            with: [
                'claim' => $this->claim,
                'student' => $this->student,
            ],
        );
    }
}
