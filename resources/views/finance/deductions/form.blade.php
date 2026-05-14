<div class="space-y-6">

    {{-- Name --}}
    <div>
        <label class="block text-sm font-medium text-gray-700">{{ __('Deduction Name') }}</label>
        <input type="text" name="name" required
               value="{{ old('name', $deduction->name ?? '') }}"
               placeholder="{{ __('e.g. SSS, Pag-IBIG, Salary Loan') }}"
               class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-slate-500 focus:ring-slate-500 sm:text-sm" />
        @error('name')
            <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
        @enderror
    </div>

    {{-- Category --}}
    <div>
        <label class="block text-sm font-medium text-gray-700">{{ __('Category') }}</label>
        <select name="category" required
                class="mt-1 block w-full rounded-md border-gray-300 bg-white shadow-sm focus:border-slate-500 focus:ring-slate-500 sm:text-sm">
            @foreach (['government' => 'Government', 'loans' => 'Loans', 'custom' => 'Custom'] as $val => $label)
                <option value="{{ $val }}" @selected(old('category', $deduction->category ?? '') === $val)>{{ $label }}</option>
            @endforeach
        </select>
        @error('category')
            <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
        @enderror
    </div>

    {{-- Computation Type --}}
    <div x-data="{ compType: '{{ old('computation_type', $deduction->computation_type ?? 'fixed') }}' }">
        <label class="block text-sm font-medium text-gray-700">{{ __('Computation Type') }}</label>
        <div class="mt-2 flex gap-6">
            <label class="flex items-center gap-2 text-sm">
                <input type="radio" name="computation_type" value="fixed" x-model="compType"
                       class="text-slate-900 focus:ring-slate-500" />
                {{ __('Fixed Amount') }}
            </label>
            <label class="flex items-center gap-2 text-sm">
                <input type="radio" name="computation_type" value="percentage" x-model="compType"
                       class="text-slate-900 focus:ring-slate-500" />
                {{ __('Percentage of Salary') }}
            </label>
        </div>

        <div class="mt-3" x-show="compType === 'fixed'">
            <label class="block text-sm font-medium text-gray-700">{{ __('Fixed Amount (₱)') }}</label>
            <input type="number" name="amount" step="0.01" min="0"
                   value="{{ old('amount', $deduction->amount ?? '') }}"
                   class="mt-1 block w-48 rounded-md border-gray-300 shadow-sm focus:border-slate-500 focus:ring-slate-500 sm:text-sm" />
        </div>
        <div class="mt-3" x-show="compType === 'percentage'">
            <label class="block text-sm font-medium text-gray-700">{{ __('Rate (%)') }}</label>
            <input type="number" name="rate" step="0.01" min="0" max="100"
                   value="{{ old('rate', $deduction->rate ?? '') }}"
                   class="mt-1 block w-32 rounded-md border-gray-300 shadow-sm focus:border-slate-500 focus:ring-slate-500 sm:text-sm" />
        </div>
    </div>

    {{-- Cutoff Schedule --}}
    <div>
        <label class="block text-sm font-medium text-gray-700">{{ __('Applies to Cutoff') }}</label>
        <select name="cutoff_schedule" required
                class="mt-1 block w-full rounded-md border-gray-300 bg-white shadow-sm focus:border-slate-500 focus:ring-slate-500 sm:text-sm">
            @foreach ([
                'every' => 'Every Cutoff',
                'first_only' => 'First Cutoff Only',
                'second_only' => 'Second Cutoff Only',
                'specific' => 'Specific Periods',
            ] as $val => $label)
                <option value="{{ $val }}" @selected(old('cutoff_schedule', $deduction->cutoff_schedule ?? 'every') === $val)>{{ __($label) }}</option>
            @endforeach
        </select>
        @error('cutoff_schedule')
            <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
        @enderror
        <p class="mt-1 text-xs text-gray-500">
            {{ __('Controls which payroll periods this deduction is applied.') }}
        </p>
    </div>

    {{-- Applies To (employees) --}}
    <div>
        <label class="block text-sm font-medium text-gray-700">{{ __('Applies To') }}</label>
        <select name="applies_to"
                class="mt-1 block w-full rounded-md border-gray-300 bg-white shadow-sm focus:border-slate-500 focus:ring-slate-500 sm:text-sm">
            <option value="all" @selected(old('applies_to', $deduction->applies_to ?? 'all') === 'all')>{{ __('All Employees') }}</option>
            @foreach ($teams ?? [] as $team)
                <option value="team:{{ $team->id }}" @selected(old('applies_to', $deduction->applies_to ?? '') === 'team:'.$team->id)>
                    {{ __('Team:') }} {{ $team->name }}
                </option>
            @endforeach
        </select>
    </div>

    {{-- Notes --}}
    <div>
        <label class="block text-sm font-medium text-gray-700">{{ __('Notes') }} <span class="text-gray-400">({{ __('optional') }})</span></label>
        <textarea name="notes" rows="2"
                  class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-slate-500 focus:ring-slate-500 sm:text-sm">{{ old('notes', $deduction->notes ?? '') }}</textarea>
    </div>

    {{-- Actions --}}
    <div class="flex items-center gap-3">
        <button type="submit"
                class="inline-flex items-center rounded-md bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-700 focus:outline-none focus:ring-2 focus:ring-slate-500 focus:ring-offset-2">
            {{ isset($deduction) ? __('Update Deduction') : __('Create Deduction') }}
        </button>
        <a href="{{ route('finance.deductions.index') }}"
           class="text-sm font-semibold text-gray-600 hover:text-gray-900">
            {{ __('Cancel') }}
        </a>
    </div>
</div>
