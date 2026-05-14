<div class="space-y-6">
    {{-- Cutoff Type --}}
    <div>
        <label class="block text-sm font-medium text-gray-700">{{ __('Payroll Frequency') }}</label>
        <select name="type" required
                class="mt-1 block w-full rounded-md border-gray-300 bg-white shadow-sm focus:border-slate-500 focus:ring-slate-500 sm:text-sm">
            <option value="">{{ __('Select frequency...') }}</option>
            @foreach (['Weekly', 'Bi-Weekly', 'Semi-Monthly', 'Monthly'] as $t)
                <option value="{{ $t }}" @selected(old('type', $cutoff->type ?? '') === $t)>{{ $t }}</option>
            @endforeach
        </select>
        @error('type')
            <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
        @enderror
    </div>

    {{-- Dates --}}
    <div class="grid gap-4 sm:grid-cols-3">
        <div>
            <label class="block text-sm font-medium text-gray-700">{{ __('Cutoff Start Date') }}</label>
            <input type="date" name="start_date" required
                   value="{{ old('start_date', isset($cutoff) ? $cutoff->start_date->format('Y-m-d') : '') }}"
                   class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-slate-500 focus:ring-slate-500 sm:text-sm" />
            @error('start_date')
                <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
            @enderror
        </div>
        <div>
            <label class="block text-sm font-medium text-gray-700">{{ __('Cutoff End Date') }}</label>
            <input type="date" name="end_date" required
                   value="{{ old('end_date', isset($cutoff) ? $cutoff->end_date->format('Y-m-d') : '') }}"
                   class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-slate-500 focus:ring-slate-500 sm:text-sm" />
            @error('end_date')
                <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
            @enderror
        </div>
        <div>
            <label class="block text-sm font-medium text-gray-700">{{ __('Payroll Release Date') }}</label>
            <input type="date" name="release_date" required
                   value="{{ old('release_date', isset($cutoff) ? $cutoff->release_date->format('Y-m-d') : '') }}"
                   class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-slate-500 focus:ring-slate-500 sm:text-sm" />
            @error('release_date')
                <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
            @enderror
        </div>
    </div>

    {{-- Notes --}}
    <div>
        <label class="block text-sm font-medium text-gray-700">{{ __('Notes') }} <span class="text-gray-400">({{ __('optional') }})</span></label>
        <textarea name="notes" rows="3"
                  class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-slate-500 focus:ring-slate-500 sm:text-sm">{{ old('notes', $cutoff->notes ?? '') }}</textarea>
    </div>

    {{-- Actions --}}
    <div class="flex items-center gap-3">
        <button type="submit"
                class="inline-flex items-center rounded-md bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-700 focus:outline-none focus:ring-2 focus:ring-slate-500 focus:ring-offset-2">
            {{ isset($cutoff) ? __('Update Cutoff') : __('Create Cutoff') }}
        </button>
        <a href="{{ route('finance.cutoffs.index') }}"
           class="text-sm font-semibold text-gray-600 hover:text-gray-900">
            {{ __('Cancel') }}
        </a>
    </div>
</div>
