@php
    $record = $record ?? null;
@endphp

<div class="space-y-6">
    {{-- Father's Information --}}
    <div>
        <h3 class="mb-3 text-sm font-bold text-slate-800 dark:text-slate-100">{{ __('Father\'s Information') }}</h3>
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <div>
                <label for="father_name_bn" class="mb-1 block text-sm font-medium text-slate-700 dark:text-slate-200">
                    {{ __('Father\'s Name (Bangla)') }} <span class="text-rose-500">*</span>
                </label>
                <input type="text" id="father_name_bn" name="father_name_bn" value="{{ old('father_name_bn', $record?->father_name_bn) }}" required maxlength="150" class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-800 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100" />
                @error('father_name_bn')<p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>@enderror
            </div>

            <div>
                <label for="father_name_en" class="mb-1 block text-sm font-medium text-slate-700 dark:text-slate-200">
                    {{ __('Father\'s Name (English)') }} <span class="text-rose-500">*</span>
                </label>
                <input type="text" id="father_name_en" name="father_name_en" value="{{ old('father_name_en', $record?->father_name_en) }}" required maxlength="150" class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-800 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100" />
                @error('father_name_en')<p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>@enderror
            </div>

            <div>
                <label for="father_phone" class="mb-1 block text-sm font-medium text-slate-700 dark:text-slate-200">
                    {{ __('Father\'s Mobile') }} <span class="text-xs font-normal text-slate-400">({{ __('Optional') }})</span>
                </label>
                <input type="tel" id="father_phone" name="father_phone" value="{{ old('father_phone', $record?->father_phone) }}" placeholder="017XXXXXXXX" maxlength="15" class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-800 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100" />
                @error('father_phone')<p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>@enderror
            </div>

            <div>
                <label for="father_nid" class="mb-1 block text-sm font-medium text-slate-700 dark:text-slate-200">
                    {{ __('Father\'s NID') }} <span class="text-xs font-normal text-slate-400">({{ __('Optional') }})</span>
                </label>
                <input type="text" id="father_nid" name="father_nid" value="{{ old('father_nid', $record?->father_nid) }}" maxlength="30" class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-800 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100" />
                @error('father_nid')<p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>@enderror
            </div>

            <div>
                <label for="father_email" class="mb-1 block text-sm font-medium text-slate-700 dark:text-slate-200">
                    {{ __('Father\'s Email') }} <span class="text-xs font-normal text-slate-400">({{ __('Optional') }})</span>
                </label>
                <input type="email" id="father_email" name="father_email" value="{{ old('father_email', $record?->father_email) }}" maxlength="150" class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-800 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100" />
                @error('father_email')<p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>@enderror
            </div>

            <div>
                <label for="father_occupation" class="mb-1 block text-sm font-medium text-slate-700 dark:text-slate-200">
                    {{ __('Father\'s Occupation') }} <span class="text-xs font-normal text-slate-400">({{ __('Optional') }})</span>
                </label>
                <input type="text" id="father_occupation" name="father_occupation" value="{{ old('father_occupation', $record?->father_occupation) }}" maxlength="150" class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-800 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100" />
            </div>

            <div>
                <label for="father_education" class="mb-1 block text-sm font-medium text-slate-700 dark:text-slate-200">
                    {{ __('Father\'s Education') }} <span class="text-xs font-normal text-slate-400">({{ __('Optional') }})</span>
                </label>
                <input type="text" id="father_education" name="father_education" value="{{ old('father_education', $record?->father_education) }}" maxlength="150" class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-800 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100" />
            </div>

            <div>
                <label for="father_photo" class="mb-1 block text-sm font-medium text-slate-700 dark:text-slate-200">
                    {{ __('Father\'s Photo') }} <span class="text-xs font-normal text-slate-400">({{ __('Optional, max 2MB') }})</span>
                </label>
                <input type="file" id="father_photo" name="father_photo" accept="image/jpeg,image/png,image/webp" class="block w-full rounded-lg border border-slate-300 bg-white text-sm text-slate-700 file:mr-3 file:border-0 file:bg-slate-100 file:px-3 file:py-2 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200" />
                @if ($record?->father_photo)
                    <img src="{{ private_photo_url($record->father_photo) }}" alt="Father photo" class="mt-2 h-12 w-12 rounded-lg border border-slate-200 object-cover dark:border-slate-700" />
                @endif
                @error('father_photo')<p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>@enderror
            </div>
        </div>
    </div>

    {{-- Mother's Information --}}
    <div class="border-t border-slate-200 pt-6 dark:border-slate-800">
        <h3 class="mb-3 text-sm font-bold text-slate-800 dark:text-slate-100">{{ __('Mother\'s Information') }}</h3>
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <div>
                <label for="mother_name_bn" class="mb-1 block text-sm font-medium text-slate-700 dark:text-slate-200">
                    {{ __('Mother\'s Name (Bangla)') }} <span class="text-rose-500">*</span>
                </label>
                <input type="text" id="mother_name_bn" name="mother_name_bn" value="{{ old('mother_name_bn', $record?->mother_name_bn) }}" required maxlength="150" class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-800 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100" />
                @error('mother_name_bn')<p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>@enderror
            </div>

            <div>
                <label for="mother_name_en" class="mb-1 block text-sm font-medium text-slate-700 dark:text-slate-200">
                    {{ __('Mother\'s Name (English)') }} <span class="text-rose-500">*</span>
                </label>
                <input type="text" id="mother_name_en" name="mother_name_en" value="{{ old('mother_name_en', $record?->mother_name_en) }}" required maxlength="150" class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-800 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100" />
                @error('mother_name_en')<p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>@enderror
            </div>

            <div>
                <label for="mother_phone" class="mb-1 block text-sm font-medium text-slate-700 dark:text-slate-200">
                    {{ __('Mother\'s Mobile') }} <span class="text-xs font-normal text-slate-400">({{ __('Optional') }})</span>
                </label>
                <input type="tel" id="mother_phone" name="mother_phone" value="{{ old('mother_phone', $record?->mother_phone) }}" placeholder="017XXXXXXXX" maxlength="15" class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-800 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100" />
                @error('mother_phone')<p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>@enderror
            </div>

            <div>
                <label for="mother_nid" class="mb-1 block text-sm font-medium text-slate-700 dark:text-slate-200">
                    {{ __('Mother\'s NID') }} <span class="text-xs font-normal text-slate-400">({{ __('Optional') }})</span>
                </label>
                <input type="text" id="mother_nid" name="mother_nid" value="{{ old('mother_nid', $record?->mother_nid) }}" maxlength="30" class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-800 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100" />
                @error('mother_nid')<p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>@enderror
            </div>

            <div>
                <label for="mother_email" class="mb-1 block text-sm font-medium text-slate-700 dark:text-slate-200">
                    {{ __('Mother\'s Email') }} <span class="text-xs font-normal text-slate-400">({{ __('Optional') }})</span>
                </label>
                <input type="email" id="mother_email" name="mother_email" value="{{ old('mother_email', $record?->mother_email) }}" maxlength="150" class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-800 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100" />
                @error('mother_email')<p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>@enderror
            </div>

            <div>
                <label for="mother_occupation" class="mb-1 block text-sm font-medium text-slate-700 dark:text-slate-200">
                    {{ __('Mother\'s Occupation') }} <span class="text-xs font-normal text-slate-400">({{ __('Optional') }})</span>
                </label>
                <input type="text" id="mother_occupation" name="mother_occupation" value="{{ old('mother_occupation', $record?->mother_occupation) }}" maxlength="150" class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-800 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100" />
            </div>

            <div>
                <label for="mother_education" class="mb-1 block text-sm font-medium text-slate-700 dark:text-slate-200">
                    {{ __('Mother\'s Education') }} <span class="text-xs font-normal text-slate-400">({{ __('Optional') }})</span>
                </label>
                <input type="text" id="mother_education" name="mother_education" value="{{ old('mother_education', $record?->mother_education) }}" maxlength="150" class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-800 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100" />
            </div>

            <div>
                <label for="mother_photo" class="mb-1 block text-sm font-medium text-slate-700 dark:text-slate-200">
                    {{ __('Mother\'s Photo') }} <span class="text-xs font-normal text-slate-400">({{ __('Optional, max 2MB') }})</span>
                </label>
                <input type="file" id="mother_photo" name="mother_photo" accept="image/jpeg,image/png,image/webp" class="block w-full rounded-lg border border-slate-300 bg-white text-sm text-slate-700 file:mr-3 file:border-0 file:bg-slate-100 file:px-3 file:py-2 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200" />
                @if ($record?->mother_photo)
                    <img src="{{ private_photo_url($record->mother_photo) }}" alt="Mother photo" class="mt-2 h-12 w-12 rounded-lg border border-slate-200 object-cover dark:border-slate-700" />
                @endif
                @error('mother_photo')<p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>@enderror
            </div>
        </div>
    </div>
</div>
