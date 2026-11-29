<x-app-layout>
    <x-slot name="header">
        <div>
            <h2 class="text-xl font-semibold leading-tight text-[var(--color-text)]">Import Subject Offerings</h2>
            <p class="mt-1 text-sm text-[var(--color-muted)]">Upload a CSV to create subjects, class groups and offerings for one semester in bulk. Nothing is saved until you confirm the preview.</p>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-5xl space-y-6 px-4 sm:px-6 lg:px-8">
            <x-toast />

            @if ($semesters->isEmpty())
                <div class="enterprise-card rounded-xl border p-6 text-sm text-[var(--color-muted)] shadow-sm">
                    There is no open semester to import into. Create or activate a semester first.
                </div>
            @else
                <form method="POST" action="{{ route('academic-core.offerings.import.preview') }}" enctype="multipart/form-data" class="enterprise-card space-y-6 rounded-xl border p-6 shadow-sm">
                    @csrf

                    <div class="grid gap-4 md:grid-cols-2">
                        <div class="min-w-0">
                            <x-input-label for="academic_semester_id" value="Semester" />
                            <select id="academic_semester_id" name="academic_semester_id" required class="mt-1 block w-full rounded-lg border-[var(--color-border)] bg-[var(--color-surface)] text-sm text-[var(--color-text)] shadow-sm focus:border-[var(--color-accent)] focus:ring-[var(--color-accent)]">
                                @foreach ($semesters as $semester)
                                    <option value="{{ $semester->id }}" @selected((int) old('academic_semester_id', $defaultSemesterId) === $semester->id)>
                                        {{ $semester->name }} ({{ $semester->academic_session }}){{ $semester->is_current ? ' - current' : '' }}
                                    </option>
                                @endforeach
                            </select>
                            <x-input-error :messages="$errors->get('academic_semester_id')" class="mt-2" />
                        </div>

                        <div class="min-w-0">
                            <x-input-label for="programme_id" value="Programme" />
                            <select id="programme_id" name="programme_id" required class="mt-1 block w-full rounded-lg border-[var(--color-border)] bg-[var(--color-surface)] text-sm text-[var(--color-text)] shadow-sm focus:border-[var(--color-accent)] focus:ring-[var(--color-accent)]">
                                @foreach ($programmes as $programme)
                                    <option value="{{ $programme->id }}" @selected((int) old('programme_id', $defaultProgrammeId) === $programme->id)>{{ $programme->code }} - {{ $programme->name }}</option>
                                @endforeach
                            </select>
                            <x-input-error :messages="$errors->get('programme_id')" class="mt-2" />
                        </div>
                    </div>

                    <div>
                        <x-input-label for="file" value="CSV file" />
                        <input id="file" name="file" type="file" accept=".csv,text/csv" required class="mt-1 block w-full text-sm text-[var(--color-text)]" />
                        <x-input-error :messages="$errors->get('file')" class="mt-2" />
                        <p class="mt-2 break-words text-xs text-[var(--color-muted)]">
                            One row per subject and class. Required columns: <code>course_code</code>, <code>course_name</code>, <code>class_name</code>.
                            Optional: <code>coordinator</code> (staff email or short code). Other columns are ignored.
                        </p>
                    </div>

                    <div class="flex flex-wrap gap-3">
                        <x-primary-button>Preview Import</x-primary-button>
                        <a href="{{ route('academic-core.offerings.import.template') }}" class="theme-button-secondary rounded-lg px-4 py-2 text-xs font-semibold uppercase tracking-widest">Download Template</a>
                        <a href="{{ route('academic-core.offerings.index') }}" class="theme-button-secondary rounded-lg px-4 py-2 text-xs font-semibold uppercase tracking-widest">Back</a>
                    </div>
                </form>
            @endif
        </div>
    </div>
</x-app-layout>
