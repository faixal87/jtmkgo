<div class="panel-intro">
    <p>Find the academic advisor for your class and get in touch by email.</p>
    @if ($academic['classCount'])
        <p class="panel-count">{{ $academic['advisorCount'] }} of {{ $academic['classCount'] }} classes have an advisor</p>
    @endif
</div>

@if ($academic['advisorGroups']->isNotEmpty())
    <div class="academic-panel" data-filter-panel>
        <label class="search-field" hidden data-filter-control>
            <span>Find an advisor or class</span>
            <input type="search" placeholder="For example, DIT1A" data-filter-input>
        </label>
        @foreach ($academic['advisorGroups'] as $group)
            <section class="semester-group advisor-group" data-filter-group>
                <h2>{{ $group['title'] }}</h2>
                <ul class="advisor-branches">
                    @foreach ($group['advisors'] as $advisor)
                        <li class="advisor-branch" data-filter-row data-filter-text="{{ $advisor['person']['name'] ?? 'Not assigned' }} {{ $advisor['classes']->implode(' ') }}">
                            @if ($advisor['person'])
                                @include('landing.person', ['person' => $advisor['person']])
                            @else
                                <p class="advisor-unassigned">Advisor not assigned</p>
                            @endif
                            <ul class="class-branches" aria-label="Classes">
                                @foreach ($advisor['classes'] as $class)
                                    <li>{{ $class }}</li>
                                @endforeach
                            </ul>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endforeach
        <p class="empty-state" role="status" hidden data-filter-empty>No matching classes or advisors found.</p>
    </div>
@else
    <p class="empty-state">Academic advisors for the current semester are not available yet.</p>
@endif
