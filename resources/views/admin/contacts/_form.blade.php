<div class="space-y-5">
    <div class="grid gap-4 sm:grid-cols-2">
        <div>
            <label for="label_en" class="mb-1 block text-xs font-medium text-slate-600 dark:text-slate-400">{{ __('Label (English)') }}</label>
            <input id="label_en" name="label_en" type="text" value="{{ old('label_en', $contact->label_en) }}" required maxlength="120"
                   class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-white" />
        </div>
        <div>
            <label for="label_bn" class="mb-1 block text-xs font-medium text-slate-600 dark:text-slate-400">{{ __('Label (Bengali)') }}</label>
            <input id="label_bn" name="label_bn" type="text" value="{{ old('label_bn', $contact->label_bn) }}" maxlength="120"
                   class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-white" />
        </div>
    </div>

    <div class="grid gap-4 sm:grid-cols-2">
        <div>
            <label for="person_name_en" class="mb-1 block text-xs font-medium text-slate-600 dark:text-slate-400">{{ __('Contact Person (English)') }}</label>
            <input id="person_name_en" name="person_name_en" type="text" value="{{ old('person_name_en', $contact->person_name_en) }}" maxlength="120"
                   class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-white" />
        </div>
        <div>
            <label for="person_name_bn" class="mb-1 block text-xs font-medium text-slate-600 dark:text-slate-400">{{ __('Contact Person (Bengali)') }}</label>
            <input id="person_name_bn" name="person_name_bn" type="text" value="{{ old('person_name_bn', $contact->person_name_bn) }}" maxlength="120"
                   class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-white" />
        </div>
    </div>

    <div class="grid gap-4 sm:grid-cols-2">
        <div>
            <label for="person_designation_en" class="mb-1 block text-xs font-medium text-slate-600 dark:text-slate-400">{{ __('Designation (English)') }}</label>
            <input id="person_designation_en" name="person_designation_en" type="text" value="{{ old('person_designation_en', $contact->person_designation_en) }}" maxlength="120"
                   class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-white" />
        </div>
        <div>
            <label for="person_designation_bn" class="mb-1 block text-xs font-medium text-slate-600 dark:text-slate-400">{{ __('Designation (Bengali)') }}</label>
            <input id="person_designation_bn" name="person_designation_bn" type="text" value="{{ old('person_designation_bn', $contact->person_designation_bn) }}" maxlength="120"
                   class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-white" />
        </div>
    </div>

    <div>
        <label for="address_en" class="mb-1 block text-xs font-medium text-slate-600 dark:text-slate-400">{{ __('Address (English)') }}</label>
        <textarea id="address_en" name="address_en" rows="3" required maxlength="1000"
                  class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-white">{{ old('address_en', $contact->address_en) }}</textarea>
    </div>

    <div>
        <label for="address_bn" class="mb-1 block text-xs font-medium text-slate-600 dark:text-slate-400">{{ __('Address (Bengali)') }}</label>
        <textarea id="address_bn" name="address_bn" rows="3" maxlength="1000"
                  class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-white">{{ old('address_bn', $contact->address_bn) }}</textarea>
    </div>

    <div class="grid gap-4 sm:grid-cols-2">
        <div>
            <label for="phone" class="mb-1 block text-xs font-medium text-slate-600 dark:text-slate-400">{{ __('Phone') }}</label>
            <input id="phone" name="phone" type="text" value="{{ old('phone', $contact->phone) }}" maxlength="40"
                   class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-white" />
        </div>
        <div>
            <label for="email" class="mb-1 block text-xs font-medium text-slate-600 dark:text-slate-400">{{ __('Email') }}</label>
            <input id="email" name="email" type="email" value="{{ old('email', $contact->email) }}" maxlength="120"
                   class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-white" />
        </div>
    </div>
    <p class="-mt-3 text-xs text-slate-500 dark:text-slate-400">{{ __('Provide at least a phone number or an email address.') }}</p>

    <div class="grid gap-4 sm:grid-cols-2">
        <div>
            <label for="office_hours_en" class="mb-1 block text-xs font-medium text-slate-600 dark:text-slate-400">{{ __('Office Hours (English)') }}</label>
            <input id="office_hours_en" name="office_hours_en" type="text" value="{{ old('office_hours_en', $contact->office_hours_en) }}" maxlength="160"
                   class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-white" />
        </div>
        <div>
            <label for="office_hours_bn" class="mb-1 block text-xs font-medium text-slate-600 dark:text-slate-400">{{ __('Office Hours (Bengali)') }}</label>
            <input id="office_hours_bn" name="office_hours_bn" type="text" value="{{ old('office_hours_bn', $contact->office_hours_bn) }}" maxlength="160"
                   class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-white" />
        </div>
    </div>

    <div>
        <label for="map_url" class="mb-1 block text-xs font-medium text-slate-600 dark:text-slate-400">{{ __('Map Link') }}</label>
        <input id="map_url" name="map_url" type="url" value="{{ old('map_url', $contact->map_url) }}" maxlength="500" placeholder="https://…"
               class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-white" />
        <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">{{ __('Optional. Must start with https:// or http://.') }}</p>
    </div>

    <div>
        <label for="map_embed_url" class="mb-1 block text-xs font-medium text-slate-600 dark:text-slate-400">{{ __('Map Embed URL') }}</label>
        <input id="map_embed_url" name="map_embed_url" type="url" value="{{ old('map_embed_url', $contact->map_embed_url) }}" maxlength="500" placeholder="https://…/maps?…&output=embed"
               class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-white" />
        <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">{{ __('Optional. Leave empty to build the map from the address.') }}</p>
    </div>

    <div class="grid gap-4 sm:grid-cols-2">
        <div>
            <label for="latitude" class="mb-1 block text-xs font-medium text-slate-600 dark:text-slate-400">{{ __('Latitude') }}</label>
            <input id="latitude" name="latitude" type="number" step="any" min="-90" max="90"
                   value="{{ old('latitude', $contact->latitude) }}" placeholder="24.7515773"
                   class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-white" />
        </div>
        <div>
            <label for="longitude" class="mb-1 block text-xs font-medium text-slate-600 dark:text-slate-400">{{ __('Longitude') }}</label>
            <input id="longitude" name="longitude" type="number" step="any" min="-180" max="180"
                   value="{{ old('longitude', $contact->longitude) }}" placeholder="90.4015910"
                   class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-white" />
        </div>
    </div>
    <p class="-mt-3 text-xs text-slate-500 dark:text-slate-400">{{ __('Enter both values to show a precise map and a directions link.') }}</p>

    <div class="grid gap-4 sm:grid-cols-2">
        <div>
            <label for="sort_order" class="mb-1 block text-xs font-medium text-slate-600 dark:text-slate-400">{{ __('Sort Order') }}</label>
            <input id="sort_order" name="sort_order" type="number" min="0" max="10000" value="{{ old('sort_order', $contact->sort_order ?? 0) }}" required
                   class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-white" />
        </div>
        <label class="flex items-end gap-2 pb-2 text-sm text-slate-700 dark:text-slate-200">
            <input type="checkbox" name="is_published" value="1" @checked(old('is_published', $contact->is_published))
                   class="h-4 w-4 rounded border-slate-300 text-indigo-600" />
            {{ __('Published (visible on the public contact page)') }}
        </label>
    </div>
</div>
