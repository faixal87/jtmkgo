<?php

namespace App\Jobs;

use App\Mail\AnnouncementMail;
use App\Models\EmailLog;
use App\Models\Setting;
use App\Models\User;
use App\Support\AnnouncementTemplates;
use App\Support\MailSettings;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

class SendOrganizationChartAnnouncementEmail implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 1;

    public int $timeout = 120;

    public function __construct(public string $campaignKey, public int $recipientUserId, public int $emailLogId) {}

    public function handle(MailSettings $mailSettings): void
    {
        $log = EmailLog::findOrFail($this->emailLogId);
        if ($log->status !== EmailLog::STATUS_QUEUED) {
            return;
        }
        try {
            $campaign = json_decode(Setting::where('setting_key', $this->campaignKey)->value('setting_value') ?? '{}', true);
            if (($campaign['approved'] ?? false) !== true) {
                throw new RuntimeException('The announcement is awaiting review and has not been approved.');
            }
            $recipient = User::approvedStaff()->findOrFail($this->recipientUserId);
            if (! in_array($recipient->id, $campaign['recipient_ids'] ?? [], true)) {
                throw new RuntimeException('This recipient is not in the reviewed staff list.');
            }
            $files = [];
            // A campaign has either one chart image with a PDF, or a list of images keyed by their token.
            $images = $campaign['images'] ?? [];
            $reviewed = $images
                ? ['html' => $campaign['files']['html'] ?? [], ...$images]
                : array_replace(['html' => [], 'image' => [], 'pdf' => []], $campaign['files'] ?? []);
            foreach ($reviewed as $kind => $file) {
                $path = Storage::disk('local')->path($file['path'] ?? '');
                if (! is_file($path) || ! hash_equals($file['sha256'] ?? '', hash_file('sha256', $path))) {
                    throw new RuntimeException('The reviewed '.$kind.' attachment is missing or has changed.');
                }
                $files[$kind] = $path;
            }
            // Claim once before contacting SMTP. An uncertain delivery is never automatically resent.
            if (EmailLog::whereKey($log->id)->where('status', EmailLog::STATUS_QUEUED)->update(['status' => 'sending', 'recipient_email' => $recipient->email]) !== 1) {
                return;
            }
            $mailSettings->applyToRuntimeConfig();
            Mail::to($recipient->email)->send(new AnnouncementMail(
                $campaign['subject'],
                AnnouncementTemplates::personalize(file_get_contents($files['html']), e($recipient->name)),
                inlineImages: $images ? array_intersect_key($files, $images) : ['orgchart_cid' => $files['image']],
                fileAttachments: isset($files['pdf'])
                    ? [['path' => $files['pdf'], 'name' => 'Carta-Organisasi-JTMK-Simple.pdf', 'mime' => 'application/pdf']]
                    : [],
            ));
            $log->markSent();
        } catch (Throwable $exception) {
            $log->markFailed($exception->getMessage());
            throw $exception;
        }
    }

    public function failed(?Throwable $exception): void
    {
        $log = EmailLog::find($this->emailLogId);
        if ($log && $log->status !== EmailLog::STATUS_SENT) {
            $log->markFailed($exception?->getMessage() ?? 'Unknown announcement delivery error.');
        }
    }
}
