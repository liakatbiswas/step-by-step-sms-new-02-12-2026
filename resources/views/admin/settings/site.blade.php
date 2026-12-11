<x-app-layout :title="__('Site Settings')" :crumbs="['Site Settings' => null]">
    <div class="max-w-4xl space-y-6">
        @php
            $hasOldInput = session()->hasOldInput();
            $isChecked = fn (string $field, bool $saved): bool => (bool) old($field, $hasOldInput ? false : $saved);
        @endphp
        <div>
            <h1 class="text-2xl font-bold text-slate-900 dark:text-white">{{ __('Site Settings') }}</h1>
            <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
                {{ __('Manage the school identity and public site content shown to visitors.') }}
            </p>
        </div>

        @if (session('status'))
            <div class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800 dark:border-emerald-800 dark:bg-emerald-950/40 dark:text-emerald-200">
                {{ session('status') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800 dark:border-rose-800 dark:bg-rose-950/40 dark:text-rose-200">
                <ul class="list-disc pl-5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="POST" action="{{ route('admin.settings.site.update') }}" enctype="multipart/form-data"
              class="space-y-6">
            @csrf
            @method('PUT')

            <section class="rounded-xl border border-slate-200 bg-white p-6 dark:border-slate-800 dark:bg-slate-900">
                <h2 class="font-display text-lg font-semibold text-slate-900 dark:text-white">{{ __('School Identity') }}</h2>
                <div class="mt-4 grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="school_name_en" class="mb-1 block text-xs font-medium text-slate-600 dark:text-slate-400">{{ __('School Name (English)') }}</label>
                        <input id="school_name_en" name="school_name_en" type="text" required maxlength="150"
                               value="{{ old('school_name_en', $site->school_name_en) }}"
                               class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-white" />
                    </div>
                    <div>
                        <label for="school_name_bn" class="mb-1 block text-xs font-medium text-slate-600 dark:text-slate-400">{{ __('School Name (Bengali)') }}</label>
                        <input id="school_name_bn" name="school_name_bn" type="text" maxlength="150"
                               value="{{ old('school_name_bn', $site->school_name_bn) }}"
                               class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-white" />
                    </div>
                    <div>
                        <label for="ein" class="mb-1 block text-xs font-medium text-slate-600 dark:text-slate-400">{{ __('EIN') }}</label>
                        <input id="ein" name="ein" type="text" maxlength="50" value="{{ old('ein', $site->ein) }}"
                               class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-white" />
                    </div>
                    <div>
                        <label for="school_code" class="mb-1 block text-xs font-medium text-slate-600 dark:text-slate-400">{{ __('School Code') }}</label>
                        <input id="school_code" name="school_code" type="text" maxlength="50" value="{{ old('school_code', $site->school_code) }}"
                               class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-white" />
                    </div>
                    <div>
                        <label for="established_year" class="mb-1 block text-xs font-medium text-slate-600 dark:text-slate-400">{{ __('Established Year') }}</label>
                        <input id="established_year" name="established_year" type="number" min="1800" max="2100"
                               value="{{ old('established_year', $site->established_year) }}"
                               class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-white" />
                    </div>
                </div>
            </section>

            <section class="rounded-xl border border-slate-200 bg-white p-6 dark:border-slate-800 dark:bg-slate-900">
                <h2 class="font-display text-lg font-semibold text-slate-900 dark:text-white">{{ __('Public Text') }}</h2>
                <div class="mt-4 space-y-4">
                    <div>
                        <label for="tagline_en" class="mb-1 block text-xs font-medium text-slate-600 dark:text-slate-400">{{ __('Tagline (English)') }}</label>
                        <textarea id="tagline_en" name="tagline_en" rows="2" maxlength="500"
                                  class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-white">{{ old('tagline_en', $site->tagline_en) }}</textarea>
                    </div>
                    <div>
                        <label for="tagline_bn" class="mb-1 block text-xs font-medium text-slate-600 dark:text-slate-400">{{ __('Tagline (Bengali)') }}</label>
                        <textarea id="tagline_bn" name="tagline_bn" rows="2" maxlength="500"
                                  class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-white">{{ old('tagline_bn', $site->tagline_bn) }}</textarea>
                    </div>
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label for="motto_en" class="mb-1 block text-xs font-medium text-slate-600 dark:text-slate-400">{{ __('Motto (English)') }}</label>
                            <input id="motto_en" name="motto_en" type="text" maxlength="150" value="{{ old('motto_en', $site->motto_en) }}"
                                   class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-white" />
                        </div>
                        <div>
                            <label for="motto_bn" class="mb-1 block text-xs font-medium text-slate-600 dark:text-slate-400">{{ __('Motto (Bengali)') }}</label>
                            <input id="motto_bn" name="motto_bn" type="text" maxlength="150" value="{{ old('motto_bn', $site->motto_bn) }}"
                                   class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-white" />
                        </div>
                    </div>
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label for="footer_note_en" class="mb-1 block text-xs font-medium text-slate-600 dark:text-slate-400">{{ __('Footer Note (English)') }}</label>
                            <input id="footer_note_en" name="footer_note_en" type="text" maxlength="200" value="{{ old('footer_note_en', $site->footer_note_en) }}"
                                   class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-white" />
                        </div>
                        <div>
                            <label for="footer_note_bn" class="mb-1 block text-xs font-medium text-slate-600 dark:text-slate-400">{{ __('Footer Note (Bengali)') }}</label>
                            <input id="footer_note_bn" name="footer_note_bn" type="text" maxlength="200" value="{{ old('footer_note_bn', $site->footer_note_bn) }}"
                                   class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-white" />
                        </div>
                    </div>
                </div>
            </section>

            <section class="rounded-xl border border-slate-200 bg-white p-6 dark:border-slate-800 dark:bg-slate-900">
                <h2 class="font-display text-lg font-semibold text-slate-900 dark:text-white">{{ __('Branding') }}</h2>
                <div class="mt-4 grid gap-5 sm:grid-cols-2">
                    <div>
                        <label for="logo" class="mb-1 block text-xs font-medium text-slate-600 dark:text-slate-400">{{ __('Logo') }}</label>
                        <img id="logo-preview" src="{{ $site->logoUrl() }}" alt="{{ __('School Logo') }}" class="mb-2 h-12 w-auto rounded-lg object-contain" />
                        <input id="logo" name="logo" type="file" accept="image/png,image/jpeg,image/webp"
                               class="block w-full text-sm text-slate-600 file:mr-3 file:cursor-pointer file:rounded-lg file:border-0 file:bg-slate-100 file:px-3 file:py-2 file:font-medium file:text-slate-700 hover:file:bg-slate-200 dark:text-slate-400 dark:file:bg-slate-700 dark:file:text-slate-200" />
                        <label class="mt-2 inline-flex items-center gap-1.5 text-xs text-slate-600 dark:text-slate-300">
                            <input type="checkbox" name="remove_logo" value="1" @checked($isChecked('remove_logo', false)) class="h-4 w-4 rounded border-slate-300 text-indigo-600" />
                            {{ __('Remove logo') }}
                        </label>
                        <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">{{ __('PNG, JPG or WebP, max 2MB.') }}</p>
                    </div>
                    <div>
                        <label for="favicon" class="mb-1 block text-xs font-medium text-slate-600 dark:text-slate-400">{{ __('Favicon') }}</label>
                        <img id="favicon-preview" src="{{ $site->faviconUrl() }}" alt="{{ __('Favicon') }}" class="mb-2 h-8 w-8 rounded object-contain" />
                        <input id="favicon" name="favicon" type="file" accept="image/png,image/jpeg,image/webp"
                               class="block w-full text-sm text-slate-600 file:mr-3 file:cursor-pointer file:rounded-lg file:border-0 file:bg-slate-100 file:px-3 file:py-2 file:font-medium file:text-slate-700 hover:file:bg-slate-200 dark:text-slate-400 dark:file:bg-slate-700 dark:file:text-slate-200" />
                        <label class="mt-2 inline-flex items-center gap-1.5 text-xs text-slate-600 dark:text-slate-300">
                            <input type="checkbox" name="remove_favicon" value="1" @checked($isChecked('remove_favicon', false)) class="h-4 w-4 rounded border-slate-300 text-indigo-600" />
                            {{ __('Remove favicon') }}
                        </label>
                        <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">{{ __('PNG, JPG or WebP, max 2MB.') }}</p>
                    </div>
                </div>
            </section>

            <section class="rounded-xl border border-slate-200 bg-white p-6 dark:border-slate-800 dark:bg-slate-900">
                <h2 class="font-display text-lg font-semibold text-slate-900 dark:text-white">{{ __('Social Links') }}</h2>
                <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">{{ __('Optional. Leave empty to hide a link in the footer.') }}</p>
                <div class="mt-4 grid gap-4 sm:grid-cols-3">
                    @foreach (['facebook' => 'Facebook', 'instagram' => 'Instagram', 'youtube' => 'YouTube', 'whatsapp' => 'WhatsApp'] as $network => $networkLabel)
                        <div>
                            <label for="social_{{ $network }}" class="mb-1 block text-xs font-medium text-slate-600 dark:text-slate-400">{{ __($networkLabel) }}</label>
                            <input id="social_{{ $network }}" name="social_links[{{ $network }}]" type="url" maxlength="300"
                                   value="{{ old('social_links.'.$network, data_get($site->social_links, $network)) }}" placeholder="https://…"
                                   class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-white" />
                        </div>
                    @endforeach
                </div>
            </section>

            <section class="rounded-xl border border-slate-200 bg-white p-6 dark:border-slate-800 dark:bg-slate-900">
                <h2 class="font-display text-lg font-semibold text-slate-900 dark:text-white">{{ __('Public Navigation') }}</h2>
                <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">{{ __('Hide links that are not relevant for this school website.') }}</p>
                <div class="mt-4 grid gap-3 sm:grid-cols-2">
                    @foreach ([
                        'show_notice_board' => 'Show Notice Board',
                        'show_contact_page' => 'Show Contact Page',
                        'show_selected_list' => 'Show Selected List',
                        'show_online_admission' => 'Show Online Admission',
                    ] as $field => $label)
                        <label class="flex items-center gap-2 text-sm text-slate-700 dark:text-slate-200">
                            <input type="checkbox" name="{{ $field }}" value="1" @checked($isChecked($field, (bool) $site->{$field}))
                                   class="h-4 w-4 rounded border-slate-300 text-indigo-600" />
                            {{ __($label) }}
                        </label>
                    @endforeach
                </div>
            </section>

            <div class="flex justify-end">
                <button type="submit"
                        class="cursor-pointer rounded-lg bg-indigo-600 px-5 py-2 text-sm font-semibold text-white hover:bg-indigo-700">{{ __('Save Changes') }}</button>
            </div>
        </form>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const previews = [
                { input: document.getElementById('logo'), image: document.getElementById('logo-preview') },
                { input: document.getElementById('favicon'), image: document.getElementById('favicon-preview') },
            ];
            const objectUrls = {};

            previews.forEach(function (preview) {
                if (!preview.input || !preview.image) {
                    return;
                }

                preview.input.addEventListener('change', function () {
                    const file = this.files && this.files[0];
                    if (!file) {
                        return;
                    }

                    if (objectUrls[preview.input.id]) {
                        URL.revokeObjectURL(objectUrls[preview.input.id]);
                    }
                    objectUrls[preview.input.id] = URL.createObjectURL(file);
                    preview.image.src = objectUrls[preview.input.id];
                    preview.image.classList.remove('hidden');
                });
            });
        });
    </script>
</x-app-layout>
