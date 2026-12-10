<?php

namespace App\Mail;

use App\Models\ScholarshipApplication;
use App\Models\Student;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ScholarshipStatusMail extends Mailable
{
    use Queueable, SerializesModels;

    public ScholarshipApplication $application;
    public ScholarshipApplication $scholarship;
    public ?Student $student;

    public function __construct(ScholarshipApplication $application)
    {
        $application->loadMissing('student');
        $this->application = $application;
        $this->scholarship = $application;
        $this->student = $application->student;
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Scholarship Application Status Update',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.scholarship-status',
            with: [
                'application' => $this->application,
                'scholarship' => $this->scholarship,
                'student' => $this->student,
            ],
        );
    }
}
