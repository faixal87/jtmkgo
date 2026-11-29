<section data-step="4" x-show="step === 4" x-cloak class="space-y-5">
    <div>
        <h3 class="text-base font-semibold text-slate-950">Reason</h3>
        <p class="mt-1 text-sm text-slate-500">Choose the reason category first, then the specific reason.</p>
    </div>

    @if ($previousReasonLabel)
        <div class="rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900">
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
                class="min-w-0 rounded-xl border p-4 text-left transition duration-200 hover:border-slate-400"
                :class="reasonCategory === @js($categoryKey) ? 'border-slate-950 bg-slate-950 text-white shadow-md' : 'border-slate-200 bg-white text-slate-950'"
            >
                <span class="block text-xs font-semibold uppercase tracking-wide opacity-60">Category {{ $loop->iteration }}</span>
                <span class="mt-1 block break-words text-sm font-semibold">{{ $category['label'] }}</span>
                <span class="mt-2 block break-words text-xs leading-5 opacity-75">{{ $category['description'] }}</span>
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
            class="mt-1 block w-full rounded-lg border-slate-300 shadow-sm focus:border-slate-900 focus:ring-slate-900 disabled:bg-slate-100 disabled:text-slate-400"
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
        <textarea id="remarks" name="remarks" rows="3" x-model="remarks" required placeholder="Explain the reason for this replacement." class="mt-1 block w-full rounded-lg border-slate-300 shadow-sm focus:border-slate-900 focus:ring-slate-900"></textarea>
        <x-input-error :messages="$errors->get('remarks')" class="mt-2" />
    </div>
</section>
