<section data-step="4" x-show="step === 4" x-cloak class="space-y-5">
    <div>
        <h3 class="{{ $headingClass }}">Reason</h3>
        <p class="mt-1 {{ $mutedClass }}">Choose the reason category first, then the specific reason.</p>
    </div>

    @if ($previousReasonLabel)
        <div class="rounded-xl border border-[var(--color-accent)] bg-[var(--color-accent-soft)] p-4 text-sm text-[var(--color-accent-text)]">
            Previous reason: <span class="font-semibold">{{ $previousReasonLabel }}</span>.
            Please choose a reason from the updated list.
        </div>
    @endif

    <input type="hidden" name="reason_category" :value="reasonCategory">

    <div class="grid gap-3 md:grid-cols-3" role="radiogroup" aria-label="Reason category">
        @foreach ($reasonCategories as $categoryKey => $category)
            <button
                type="button"
                role="radio"
                @click="selectCategory(@js($categoryKey))"
                :aria-checked="reasonCategory === @js($categoryKey) ? 'true' : 'false'"
                class="min-w-0 rounded-xl border p-4 text-left transition duration-200 hover:border-[var(--color-accent)]"
                :class="reasonCategory === @js($categoryKey)
                    ? 'border-[var(--color-accent)] bg-[var(--color-accent-soft)] text-[var(--color-accent-text)] shadow-md ring-2 ring-[var(--color-accent)]'
                    : 'border-[var(--color-border)] bg-[var(--color-surface)] text-[var(--color-text)]'"
            >
                <span class="block text-xs font-semibold uppercase tracking-wide opacity-70">Category {{ $loop->iteration }}</span>
                <span class="mt-1 block break-words text-sm font-semibold">{{ $category['label'] }}</span>
                <span class="mt-2 block break-words text-xs leading-5 opacity-80">{{ $category['description'] }}</span>
            </button>
        @endforeach
    </div>
    <p x-show="categoryError" x-cloak class="text-sm font-medium text-red-600">Please choose a reason category.</p>
    <x-input-error :messages="$errors->get('reason_category')" class="mt-2" />

    <div>
        <x-input-label for="reason" value="Reason" />
        <select
            id="reason"
            name="reason"
            x-model="reason"
            :disabled="!reasonCategory"
            required
            class="{{ $fieldClass }} disabled:cursor-not-allowed disabled:opacity-60"
        >
            <option value="" x-text="reasonCategory ? 'Select reason' : 'Choose a category first'">Choose a category first</option>
            <template x-for="option in reasonsFor()" :key="option.value">
                <option :value="option.value" x-text="option.label" :selected="option.value === reason"></option>
            </template>
        </select>
        <x-input-error :messages="$errors->get('reason')" class="mt-2" />
    </div>

    <div>
        <x-input-label for="remarks" value="Remarks" />
        <textarea id="remarks" name="remarks" rows="3" x-model="remarks" required placeholder="Explain the reason for this replacement." class="{{ $fieldClass }}"></textarea>
        <x-input-error :messages="$errors->get('remarks')" class="mt-2" />
    </div>
</section>
