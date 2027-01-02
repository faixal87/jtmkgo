<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Facades\Log;
use Symfony\Component\Mime\MimeTypes;

/**
 * A one-off birthday email that replaces the standard greeting for one
 * celebrant on one date (for example the first JTMK birthday of a new year).
 *
 * It is content, not code: drop a folder on the server at
 * storage/app/birthday-specials/{Y-m-d}-{userId}/ holding a special.json
 * manifest and the files it names:
 *
 *     {
 *         "subject": "Happy Birthday, Hafidah!",
 *         "html": "email.html",
 *         "inline": ["photo.jpg", "highlight.gif"],
 *         "attachments": ["video.mp4"]
 *     }
 *
 * In the HTML, write {{inline:photo.jpg}} wherever an inline file's URL
 * belongs (usually an <img src>); it becomes that file's cid: URL.
 *
 * If the folder is missing or anything in it is invalid, find() returns
 * null and the standard birthday template is sent instead, so a broken
 * special never stops the greeting from going out.
 */
final class BirthdaySpecialGreeting
{
    /**
     * @param  array<string, string>  $inline  file name => absolute path
     * @param  array<string, string>  $attachments  file name => absolute path
     */
    public function __construct(
        public readonly string $subject,
        public readonly string $html,
        public readonly array $inline,
        public readonly array $attachments,
    ) {}

    public static function directory(): string
    {
        return storage_path('app/birthday-specials');
    }

    public static function find(User $celebrant, string $date): ?self
    {
        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) || ! $celebrant->getKey()) {
            return null;
        }

        $folder = self::directory().DIRECTORY_SEPARATOR.$date.'-'.$celebrant->getKey();
        $manifestPath = $folder.DIRECTORY_SEPARATOR.'special.json';

        if (! is_file($manifestPath)) {
            return null;
        }

        $manifest = json_decode((string) file_get_contents($manifestPath), true);
        $subject = is_array($manifest) ? trim((string) ($manifest['subject'] ?? '')) : '';
        $htmlPath = is_array($manifest) ? self::fileIn($folder, $manifest['html'] ?? null) : null;
        $inline = is_array($manifest) ? self::filesIn($folder, $manifest['inline'] ?? []) : null;
        $attachments = is_array($manifest) ? self::filesIn($folder, $manifest['attachments'] ?? []) : null;

        if ($subject === '' || $htmlPath === null || $inline === null || $attachments === null) {
            Log::warning('Birthday special ignored: invalid manifest or missing file; sending the standard greeting.', [
                'folder' => $folder,
            ]);

            return null;
        }

        return new self($subject, (string) file_get_contents($htmlPath), $inline, $attachments);
    }

    /**
     * MIME type for an attachment, from its extension. Video and audio types
     * win over generic ones (Symfony lists application/mp4 before video/mp4),
     * so mail clients offer to play a video instead of treating it as a file.
     */
    public static function mimeFor(string $name): string
    {
        $types = MimeTypes::getDefault()->getMimeTypes(strtolower(pathinfo($name, PATHINFO_EXTENSION)));

        foreach ($types as $type) {
            if (preg_match('#^(video|audio)/#', $type)) {
                return $type;
            }
        }

        return $types[0] ?? 'application/octet-stream';
    }

    /**
     * The HTML with each {{inline:name}} replaced by the URL $embed returns
     * for that file (a cid: URL when $embed is the mail message's embed()).
     *
     * @param  callable(string): string  $embed
     */
    public function renderHtml(callable $embed): string
    {
        return (string) preg_replace_callback(
            '/\{\{\s*inline:([^}\s]+)\s*\}\}/',
            fn (array $match): string => isset($this->inline[$match[1]]) ? $embed($this->inline[$match[1]]) : '',
            $this->html
        );
    }

    /**
     * Absolute path of a file that sits directly in $folder, or null.
     * Only bare file names are accepted, so a manifest cannot reach
     * outside its own folder.
     */
    private static function fileIn(string $folder, mixed $name): ?string
    {
        if (! is_string($name) || $name === '' || basename($name) !== $name) {
            return null;
        }

        $path = $folder.DIRECTORY_SEPARATOR.$name;

        return is_file($path) ? $path : null;
    }

    /**
     * @return array<string, string>|null file name => absolute path, or null if any is invalid
     */
    private static function filesIn(string $folder, mixed $names): ?array
    {
        if (! is_array($names)) {
            return null;
        }

        $files = [];

        foreach ($names as $name) {
            $path = self::fileIn($folder, $name);

            if ($path === null) {
                return null;
            }

            $files[$name] = $path;
        }

        return $files;
    }
}
