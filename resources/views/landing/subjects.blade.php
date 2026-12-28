<div class="panel-intro">
    <p>Select a subject to see which classes are taking it.</p>
    @if ($academic['subjectCount'])
        <p class="panel-count">{{ $academic['subjectCount'] }} {{ Str::plural('subject', $academic['subjectCount']) }}</p>
    @endif
</div>

@if ($academic['subjectGroups']->isNotEmpty())
    <div class="academic-panel" data-filter-panel>
        <label class="search-field" hidden data-filter-control>
            <span>Find a subject</span>
            <input type="search" placeholder="Search by code or name" data-filter-input>
        </label>
        @foreach ($academic['subjectGroups'] as $group)
            <section class="semester-group subject-group" data-filter-group>
                <h2>{{ $group['title'] }} <small>{{ $group['subjects']->count() }} {{ Str::plural('subject', $group['subjects']->count()) }}</small></h2>
                <ul class="subject-list">
                    @foreach ($group['subjects'] as $subject)
                        <li data-filter-row data-filter-text="{{ $subject['code'] }} {{ $subject['name'] }}">
                            <details>
                                <summary>
                                    <span class="subject-identity"><strong>{{ $subject['code'] }}</strong><span>{{ $subject['name'] }}</span></span>
                                    <span class="subject-class-count">{{ $subject['classes']->count() }} {{ Str::plural('class', $subject['classes']->count()) }}</span>
                                </summary>
                                <ul class="subject-classes" aria-label="Classes taking {{ $subject['code'] }}">
                                    @foreach ($subject['classes'] as $class)
                                        <li>{{ $class }}</li>
                                    @endforeach
                                </ul>
                            </details>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endforeach
        <p class="empty-state" role="status" hidden data-filter-empty>No matching subjects found.</p>
    </div>
@else
    <p class="empty-state">Subjects for the current semester are not available yet.</p>
@endif
