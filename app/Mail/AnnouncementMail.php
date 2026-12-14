<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class AnnouncementMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public string $subjectLine,
        public string $htmlBody,
        public ?string $embedPhotoPath = null,
        public array $inlineImages = [],
        public array $fileAttachments = [],
    ) {}

    public function build(): self
    {
        foreach ($this->fileAttachments as $attachment) {
            $this->attach($attachment['path'], ['as' => $attachment['name'], 'mime' => $attachment['mime']]);
        }

        return $this
            ->subject($this->subjectLine)
            ->view('emails.raw-announcement');
    }
}
