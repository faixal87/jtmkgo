<article class="person-card" @if (! empty($person['cardStyle'])) style="{{ $person['cardStyle'] }}" @endif>
    <button class="person-photo" type="button" aria-haspopup="dialog" aria-label="View {{ $person['name'] }}" data-person-open>
        <span>{{ $person['initials'] }}</span>
        @if ($person['portrait'])
            <img src="{{ $person['portrait'] }}" alt="" width="150" height="150" loading="{{ ($eager ?? false) ? 'eager' : 'lazy' }}" decoding="async">
        @endif
    </button>
    <div class="person-body">
        <div class="person-meta">
            <p class="person-role">{{ $person['position'] }}</p>
            @if (! empty($person['grade']))
                <span class="person-grade">{{ $person['grade'] }}</span>
            @elseif (array_key_exists('grade', $person) && ! ($gradeInHeading ?? false))
                <span class="person-grade grade-unknown">Grade not set</span>
            @endif
        </div>
        <p class="person-name">{{ $person['name'] }}</p>
        @if ($person['email'])
            <a class="person-email" href="mailto:{{ $person['email'] }}">{{ Str::before($person['email'], '@') }}<wbr>{{ '@'.Str::after($person['email'], '@') }}</a>
        @else
            <p class="person-email">Official email not available.</p>
        @endif
    </div>
</article>
