<?php

namespace Tests\Feature;

use App\Jobs\SendNotificationEmail;
use App\Mail\BirthdayNotificationMail;
use App\Models\User;
use App\Support\BirthdaySpecialGreeting;
use App\Support\MailSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class BirthdaySpecialGreetingTest extends TestCase
{
    use RefreshDatabase;

    private const DATE = '2027-01-03';

    /** 1×1 transparent PNG. */
    private const PIXEL = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNkYAAAAAYAAjCB0C8AAAAASUVORK5CYII=';

    private string $storage;

    private User $celebrant;

    protected function setUp(): void
    {
        parent::setUp();

        $this->storage = sys_get_temp_dir().DIRECTORY_SEPARATOR.'jtmkgo-birthday-special-'.uniqid();
        File::ensureDirectoryExists($this->storage.'/framework/views');
        $this->app->useStoragePath($this->storage);

        $this->celebrant = User::factory()->create([
            'name' => 'HAFIDAH BINTI MAHAT',
            'account_status' => 'approved',
        ]);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->storage);

        parent::tearDown();
    }

    public function test_standard_greeting_is_sent_when_there_is_no_special(): void
    {
        $mail = new BirthdayNotificationMail($this->celebrant, celebrationDate: self::DATE);

        $mail->assertHasSubject('Happy Birthday, HAFIDAH!');
        $mail->assertSeeInHtml('A warm prayer for you');
        $mail->assertDontSeeInHtml('First Birthday Celebration of 2027');
    }

    public function test_special_replaces_the_standard_greeting_on_its_date(): void
    {
        $folder = $this->makeSpecial();

        $mail = new BirthdayNotificationMail($this->celebrant, celebrationDate: self::DATE);

        $mail->assertHasSubject('Happy Birthday, Hafidah! The First JTMK Birthday of 2027');
        $mail->assertSeeInHtml('First Birthday Celebration of 2027');
        // Rendering swaps each embedded cid: for a data URI, so this proves photo.png was embedded.
        $mail->assertSeeInHtml('src="data:image/png;base64,', false);
        $mail->assertDontSeeInHtml('{{inline:', false);
        $mail->assertDontSeeInHtml('A birthday note from NETIZEN', false);
        $mail->assertHasAttachment($folder.DIRECTORY_SEPARATOR.'video.mp4', ['as' => 'video.mp4', 'mime' => 'video/mp4']);
    }

    public function test_special_is_ignored_on_another_date_or_for_another_celebrant(): void
    {
        $this->makeSpecial();
        $colleague = User::factory()->create(['name' => 'ANIS BINTI ALI', 'account_status' => 'approved']);

        (new BirthdayNotificationMail($this->celebrant, celebrationDate: '2028-01-03'))
            ->assertHasSubject('Happy Birthday, HAFIDAH!');

        (new BirthdayNotificationMail($colleague, celebrationDate: self::DATE))
            ->assertHasSubject('Happy Birthday, ANIS!');
    }

    public function test_a_broken_special_falls_back_to_the_standard_greeting(): void
    {
        $folder = $this->makeSpecial();
        File::delete($folder.DIRECTORY_SEPARATOR.'video.mp4');

        (new BirthdayNotificationMail($this->celebrant, celebrationDate: self::DATE))
            ->assertHasSubject('Happy Birthday, HAFIDAH!');
    }

    public function test_attachment_mime_types_prefer_video_and_audio_types(): void
    {
        $this->assertSame('video/mp4', BirthdaySpecialGreeting::mimeFor('Hafidah_Birthday_2027.mp4'));
        $this->assertSame('image/gif', BirthdaySpecialGreeting::mimeFor('highlight.GIF'));
        $this->assertSame('application/pdf', BirthdaySpecialGreeting::mimeFor('card.pdf'));
        $this->assertSame('application/octet-stream', BirthdaySpecialGreeting::mimeFor('no-extension'));
    }

    public function test_a_manifest_cannot_name_files_outside_its_folder(): void
    {
        $folder = $this->makeSpecial(['attachments' => ['../secret.txt']]);
        File::put(dirname($folder).DIRECTORY_SEPARATOR.'secret.txt', 'secret');

        $this->assertNull(BirthdaySpecialGreeting::find($this->celebrant, self::DATE));
    }

    public function test_notification_job_passes_the_celebration_date_from_its_type(): void
    {
        Mail::fake();

        $job = new SendNotificationEmail(
            emailLogId: 0,
            recipientEmail: 'colleague@polimas.edu.my',
            title: 'Happy Birthday, HAFIDAH BINTI MAHAT!',
            body: 'Wishing you good health.',
            type: 'birthday:'.self::DATE.':'.$this->celebrant->id,
        );
        $job->handle(app(MailSettings::class));

        Mail::assertSent(BirthdayNotificationMail::class, fn (BirthdayNotificationMail $mail): bool => $mail->hasTo('colleague@polimas.edu.my')
            && $mail->recipient->is($this->celebrant)
            && $mail->celebrationDate === self::DATE);
    }

    /**
     * @param  array<string, mixed>  $overrides  manifest keys to replace
     */
    private function makeSpecial(array $overrides = []): string
    {
        $folder = BirthdaySpecialGreeting::directory().DIRECTORY_SEPARATOR.self::DATE.'-'.$this->celebrant->id;
        File::ensureDirectoryExists($folder);

        File::put($folder.'/photo.png', base64_decode(self::PIXEL));
        File::put($folder.'/video.mp4', 'not really a video');
        File::put($folder.'/email.html', '<html><body><h1>First Birthday Celebration of 2027</h1><img src="{{inline:photo.png}}" alt=""></body></html>');
        File::put($folder.'/special.json', json_encode(array_replace([
            'subject' => 'Happy Birthday, Hafidah! The First JTMK Birthday of 2027',
            'html' => 'email.html',
            'inline' => ['photo.png'],
            'attachments' => ['video.mp4'],
        ], $overrides)));

        return $folder;
    }
}
