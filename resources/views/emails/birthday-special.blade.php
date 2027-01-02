{{-- A one-off birthday email from storage/app/birthday-specials (see App\Support\BirthdaySpecialGreeting). --}}
{!! $special->renderHtml(fn (string $path): string => $message->embed($path)) !!}
