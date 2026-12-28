<div class="panel-intro">
    <p>Meet the people behind JTMK. Select a photo for a closer look, or an email address to get in touch.</p>
</div>

@if ($organization['count'])
    <div class="organization-tree" data-filter-panel>
        <label class="search-field" hidden data-filter-control>
            <span>Find a staff member</span>
            <input type="search" placeholder="Search by name, position or grade" data-filter-input>
        </label>
        @if ($organization['head'])
            <div class="tree-head" data-filter-group>
                <div data-filter-row data-filter-text="{{ $organization['head']['name'] }} {{ $organization['head']['position'] }} {{ $organization['head']['grade'] }}">
                    @include('landing.person', ['person' => $organization['head'], 'eager' => true])
                </div>
            </div>
        @endif

        <div @class(['track-branches', 'has-head' => $organization['head']])>
            @foreach ($organization['tracks'] as $track)
                <section class="track-branch" data-filter-branch style="--grade-rows:{{ max(1, $track['grades']->count()) }}" aria-labelledby="track-{{ $loop->iteration }}">
                    <header class="track-header">
                        <h2 id="track-{{ $loop->iteration }}">{{ $track['name'] }}</h2>
                        <span>{{ $track['count'] }} staff</span>
                    </header>

                    @if ($track['lead'])
                        <div class="track-lead" data-filter-group>
                            <div data-filter-row data-filter-text="{{ $track['lead']['name'] }} {{ $track['lead']['position'] }} {{ $track['lead']['grade'] }}">
                                @include('landing.person', ['person' => $track['lead'], 'eager' => true])
                            </div>
                        </div>
                    @endif

                    <div class="track-grades">
                        @forelse ($track['grades'] as $grade)
                            <section @class(['grade-group', 'is-empty' => $grade['members']->isEmpty()]) data-filter-group>
                                <h3 @if ($grade['accent']) style="--accent:{{ $grade['accent'] }}" @endif>{{ $grade['title'] }}</h3>
                                @if ($grade['members']->isEmpty())
                                    <p class="grade-empty">No staff</p>
                                @endif
                                <ul class="people-grid">
                                    @foreach ($grade['members'] as $member)
                                        <li data-filter-row data-filter-text="{{ $member['name'] }} {{ $member['position'] }} {{ $member['grade'] }}">@include('landing.person', ['person' => $member, 'gradeInHeading' => true])</li>
                                    @endforeach
                                </ul>
                            </section>
                        @empty
                            <p class="empty-state">Staff list is not available yet.</p>
                        @endforelse
                    </div>
                </section>
            @endforeach
        </div>
        <p class="empty-state" role="status" hidden data-filter-empty>No matching staff found.</p>
    </div>
@else
    <p class="empty-state">Staff information is not available yet.</p>
@endif
