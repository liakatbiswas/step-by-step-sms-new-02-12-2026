<x-app-layout :title="__('My Profile')" :crumbs="['My Profile' => null]">
    <div class="mx-auto max-w-3xl space-y-5">
        @if (session('status') === 'profile-information-updated')
            <div
                class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-700 dark:border-emerald-500/30 dark:bg-emerald-500/10 dark:text-emerald-300">
                {{ __('Profile information updated successfully.') }}
            </div>
        @endif

        @if (session('warning'))
            <div class="rounded-lg border border-amber-300 bg-amber-50 px-4 py-3 text-sm text-amber-800 dark:border-amber-500/30 dark:bg-amber-500/10 dark:text-amber-200">
                {{ session('warning') }}
            </div>
        @endif

        @if (!$user->profileIsReady())
            <div
                class="rounded-xl border border-amber-300 bg-amber-50 p-5 text-sm text-amber-900 dark:border-amber-500/40 dark:bg-amber-500/10 dark:text-amber-200">
                <h2 class="font-semibold">{{ __('Complete your profile and contact verification') }}</h2>
                <p class="mt-1 text-xs">
                    {{ __('Add your name and valid Bangladeshi mobile number, then ask an authorized administrator to verify your email and mobile number to access the dashboard.') }}
                </p>
                <div class="mt-3 flex flex-wrap gap-3 text-xs font-medium">
                    <span>{{ __('Email') }}:
                        {{ $user->email_verified_at ? __('Verified') : __('Pending verification') }}</span>
                    <span>&bull;</span>
                    <span>{{ __('Mobile') }}:
                        {{ $user->phone_verified_at ? __('Verified') : __('Pending verification') }}</span>
                </div>
            </div>
        @endif

        <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-xs dark:border-slate-800 dark:bg-slate-900">
            <p class="mt-1 mb-5 text-xs text-slate-500 dark:text-slate-400">
                {{ __('Update your personal details. Changing your email or mobile number requires re-verification.') }}
            </p>

            <form method="POST" action="{{ route('user-profile-information.update') }}" enctype="multipart/form-data"
                class="space-y-4">
                @csrf
                @method('PUT')

                <div class="flex items-center gap-4">
                    @if ($user->avatar)
                        <img src="{{ Storage::disk('public')->url($user->avatar) }}" alt="{{ $user->name }}"
                            class="size-16 rounded-full object-cover ring-2 ring-slate-200 dark:ring-slate-700">
                    @else
                        <span
                            class="grid size-16 place-items-center rounded-full bg-linear-to-br from-indigo-500 to-purple-500 text-lg font-bold text-white">
                            {{ Str::of($user->name)->explode(' ')->filter()->take(3)->map(fn($w) => mb_strtoupper(mb_substr($w, 0, 1)))->join('') }}
                        </span>
                    @endif

                    <div>
                        <label for="avatar"
                            class="mb-1 block text-sm font-medium text-slate-800 dark:text-slate-200">{{ __('Photo (Optional)') }}</label>
                        <input id="avatar" type="file" name="avatar" accept="image/jpeg,image/png,image/webp"
                            class="text-xs text-slate-500 file:mr-3 file:cursor-pointer file:rounded-md file:border-0 file:bg-slate-100 file:px-3 file:py-1.5 file:font-medium file:text-slate-700 dark:file:bg-slate-800 dark:file:text-slate-200">
                        @error('avatar', 'updateProfileInformation')
                            <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                        @enderror
                        @if ($user->avatar)
                            <label class="mt-2 flex items-center gap-2 text-xs text-slate-500">
                                <input type="checkbox" name="remove_avatar" value="1"
                                    class="size-3.5 accent-indigo-600" id="remove_avatar">
                                {{ __('Remove current photo') }}
                            </label>
                        @endif
                    </div>

                    {{-- Photo preview (updates as soon as a file is chosen) --}}
                    <div class="shrink-0">
                        <img id="avatar-preview-image"
                             src="{{ $user->avatar ? Storage::disk('public')->url($user->avatar) : '' }}"
                             alt="{{ __('Photo preview') }}"
                             class="h-16 w-16 rounded-lg object-cover ring-2 ring-slate-200 dark:ring-slate-700 {{ $user->avatar ? '' : 'hidden' }}">
                        <span id="avatar-preview-initials"
                              class="grid h-16 w-16 place-items-center rounded-lg bg-linear-to-br from-indigo-500 to-purple-500 text-sm font-bold text-white {{ $user->avatar ? 'hidden' : '' }}">
                            {{ Str::of($user->name)->explode(' ')->filter()->take(3)->map(fn($w) => mb_strtoupper(mb_substr($w, 0, 1)))->join('') }}
                        </span>
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label for="name"
                            class="mb-1 block text-sm font-medium text-slate-800 dark:text-slate-200">{{ __('Full Name') }}
                            *</label>
                        <input id="name" type="text" name="name" value="{{ old('name', $user->name) }}"
                            required
                            class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-800 dark:text-white">
                        @error('name', 'updateProfileInformation')
                            <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="phone" class="mb-1 block text-sm font-medium text-slate-800 dark:text-slate-200">
                            {{ __('Mobile Number') }} {{ $user->requiresAdministrativeProfile() ? '*' : '' }}
                        </label>
                        <input id="phone" type="text" name="phone" value="{{ old('phone', $user->phone) }}"
                            placeholder="01712345678" @required($user->requiresAdministrativeProfile())
                            class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-800 dark:text-white">
                        @error('phone', 'updateProfileInformation')
                            <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="email"
                            class="mb-1 block text-sm font-medium text-slate-800 dark:text-slate-200">{{ __('Email Address') }}
                            *</label>
                        <input id="email" type="email" name="email" value="{{ old('email', $user->email) }}"
                            required
                            class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-800 dark:text-white">
                        @error('email', 'updateProfileInformation')
                            <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="current_password"
                            class="mb-1 block text-sm font-medium text-slate-800 dark:text-slate-200">
                            {{ __('Current Password (only to change email)') }}
                        </label>
                        <input id="current_password" type="password" name="current_password"
                            autocomplete="current-password"
                            class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-800 dark:text-white">
                        @error('current_password', 'updateProfileInformation')
                            <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div>
                    <label for="address"
                        class="mb-1 block text-sm font-medium text-slate-800 dark:text-slate-200">{{ __('Address (Optional)') }}</label>
                    <input id="address" type="text" name="address" value="{{ old('address', $user->address) }}"
                        class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-800 dark:text-white">
                </div>

                <div>
                    <label for="bio"
                        class="mb-1 block text-sm font-medium text-slate-800 dark:text-slate-200">{{ __('Short Bio (Optional)') }}</label>
                    <textarea id="bio" name="bio" rows="3"
                        class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-800 dark:text-white">{{ old('bio', $user->bio) }}</textarea>
                </div>

                <div class="flex justify-end">
                    <button type="submit"
                        class="cursor-pointer rounded-lg bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-700">
                        {{ __('Save Changes') }}
                    </button>
                </div>
            </form>
        </div>
    </div>

    {{-- Two-factor authentication --}}
    <div class="mx-auto mt-8 max-w-3xl rounded-xl border border-slate-200 bg-white p-6 shadow-xs dark:border-slate-800 dark:bg-slate-900">
        <div class="flex items-start justify-between gap-4">
            <div>
                <h2 class="text-base font-semibold text-slate-900 dark:text-white">{{ __('Two-Factor Authentication') }}</h2>
                <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">
                    {{ __('Add a time-based one-time password (TOTP) layer to your account using an authenticator app.') }}
                </p>
            </div>
            <span class="shrink-0 rounded-full px-2.5 py-1 text-xs font-medium {{ $user->two_factor_confirmed_at ? 'bg-emerald-100 text-emerald-800 dark:bg-emerald-500/15 dark:text-emerald-300' : 'bg-slate-100 text-slate-600 dark:bg-slate-700 dark:text-slate-300' }}">
                {{ $user->two_factor_confirmed_at ? __('Enabled') : __('Not enabled') }}
            </span>
        </div>

        @if ($user->two_factor_secret && ! $user->two_factor_confirmed_at)
            <div class="mt-5 grid gap-5 sm:grid-cols-2">
                <div class="flex flex-col items-center gap-2">
                    {{-- Fortify's two-factor.qr-code route returns JSON, not an image; render its SVG inline. --}}
                    <div class="size-44 overflow-hidden rounded-lg border border-slate-200 bg-white p-2 dark:border-slate-700 [&>svg]:size-full"
                         role="img" aria-label="{{ __('Authenticator QR code') }}">
                        {!! $user->twoFactorQrCodeSvg() !!}
                    </div>
                    <span class="text-xs text-slate-500 dark:text-slate-400">{{ __('Scan with your authenticator app') }}</span>
                </div>
                <form method="POST" action="{{ route('two-factor.confirm') }}" class="space-y-3">
                    @csrf
                    <div>
                        <label for="two_factor_code" class="mb-1 block text-sm font-medium text-slate-800 dark:text-slate-200">
                            {{ __('6-digit code from the app') }}</label>
                        <input id="two_factor_code" type="text" name="code" inputmode="numeric" autocomplete="one-time-code"
                               required maxlength="6"
                               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm tracking-widest dark:border-slate-700 dark:bg-slate-800 dark:text-white">
                        @error('code')
                            <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>
                    <button type="submit"
                            class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">
                        {{ __('Enable Two-Factor Authentication') }}
                    </button>
                </form>
            </div>
        @elseif (! $user->two_factor_secret)
            <div class="mt-5 flex flex-col gap-4 rounded-lg border border-slate-200 bg-slate-50/70 p-4 sm:flex-row sm:items-center sm:justify-between dark:border-slate-800 dark:bg-slate-800/40">
                <div class="flex items-start gap-3">
                    <span class="grid size-9 shrink-0 place-items-center rounded-lg bg-emerald-100 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300">
                        <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"
                             stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z" />
                            <path d="m9 12 2 2 4-4" />
                        </svg>
                    </span>
                    <div>
                        <p class="text-sm font-medium text-slate-800 dark:text-slate-100">{{ __('Secure your account with 2FA') }}</p>
                        <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">
                            {{ __('Use an authenticator app to scan the QR code and confirm a 6-digit code.') }}
                        </p>
                    </div>
                </div>
                <form method="POST" action="{{ route('two-factor.enable') }}" class="shrink-0">
                    @csrf
                    <button type="submit"
                            class="inline-flex items-center gap-2 rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">
                        {{ __('Enable Two-Factor Authentication') }}
                    </button>
                </form>
            </div>
        @endif

        @if ($user->two_factor_confirmed_at)
            <div class="mt-5 flex flex-wrap items-center gap-3 border-t border-slate-200 pt-4 dark:border-slate-800">
                <a href="{{ route('two-factor.recovery-codes') }}"
                   class="text-sm font-medium text-indigo-600 hover:underline dark:text-indigo-400">
                    {{ __('View recovery codes') }}
                </a>
                <form method="POST" action="{{ route('two-factor.regenerate-recovery-codes') }}">
                    @csrf
                    <button type="submit" class="text-sm font-medium text-indigo-600 hover:underline dark:text-indigo-400">
                        {{ __('Regenerate recovery codes') }}
                    </button>
                </form>
                <form method="POST" action="{{ route('two-factor.disable') }}">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="text-sm font-medium text-rose-600 hover:underline dark:text-rose-400">
                        {{ __('Disable Two-Factor Authentication') }}
                    </button>
                </form>
            </div>
        @elseif ($user->two_factor_secret)
            <form method="POST" action="{{ route('two-factor.disable') }}" class="mt-4">
                @csrf
                @method('DELETE')
                <button type="submit" class="text-xs font-medium text-rose-600 hover:underline dark:text-rose-400">
                    {{ __('Cancel setup') }}
                </button>
            </form>
        @endif
    </div>

    {{-- Photo crop / zoom dialog --}}
    <div id="avatar-crop-modal" role="dialog" aria-modal="true"
         class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-950/60 p-4">
        <div class="w-full max-w-lg rounded-xl border border-slate-200 bg-white p-5 shadow-xl dark:border-slate-700 dark:bg-slate-900">
            <h2 class="text-base font-semibold text-slate-900 dark:text-white">{{ __('Adjust Photo') }}</h2>
            <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">
                {{ __('Drag the image to reposition, then zoom. The cropped square will be used as your photo.') }}
            </p>

            <div class="relative mx-auto mt-4 overflow-hidden rounded-lg bg-slate-100 dark:bg-slate-800"
                 style="width: 288px; height: 288px;">
                <canvas id="avatar-crop-canvas" class="absolute left-0 top-0 cursor-move touch-none"
                        style="width: 100%; height: 100%;"></canvas>
            </div>

            <div class="mt-4 flex items-center gap-3">
                <label for="avatar-zoom" class="text-xs font-medium text-slate-700 dark:text-slate-300">{{ __('Zoom') }}</label>
                <input id="avatar-zoom" type="range" min="1" max="3" step="0.01" value="1"
                       class="flex-1 accent-indigo-600">
            </div>

            <div class="mt-5 flex justify-end gap-2">
                <button type="button" id="avatar-crop-cancel"
                        class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:text-slate-300 dark:hover:bg-slate-800">
                    {{ __('Cancel') }}
                </button>
                <button type="button" id="avatar-crop-apply"
                        class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">
                    {{ __('Apply Photo') }}
                </button>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const input = document.getElementById('avatar');
            const image = document.getElementById('avatar-preview-image');
            const initials = document.getElementById('avatar-preview-initials');
            const remove = document.getElementById('remove_avatar');
            const modal = document.getElementById('avatar-crop-modal');
            const canvas = document.getElementById('avatar-crop-canvas');
            const zoomInput = document.getElementById('avatar-zoom');
            const cancelBtn = document.getElementById('avatar-crop-cancel');
            const applyBtn = document.getElementById('avatar-crop-apply');

            if (!input || !image || !initials || !modal || !canvas || !zoomInput) {
                return;
            }

            const ctx = canvas.getContext('2d');
            const SIZE = 512;
            canvas.width = SIZE;
            canvas.height = SIZE;

            let sourceImage = null;
            let sourceUrl = null;
            let previewUrl = null;
            let zoom = 1;
            let offsetX = 0;
            let offsetY = 0;
            let dragging = false;
            let lastX = 0;
            let lastY = 0;

            function currentScale() {
                return Math.max(SIZE / sourceImage.width, SIZE / sourceImage.height) * zoom;
            }

            function clampOffsets() {
                if (!sourceImage) {
                    return;
                }

                const scale = currentScale();
                offsetX = Math.min(0, Math.max(SIZE - sourceImage.width * scale, offsetX));
                offsetY = Math.min(0, Math.max(SIZE - sourceImage.height * scale, offsetY));
            }

            function draw() {
                ctx.clearRect(0, 0, SIZE, SIZE);
                ctx.fillStyle = '#ffffff';
                ctx.fillRect(0, 0, SIZE, SIZE);
                if (!sourceImage) {
                    return;
                }

                const scale = currentScale();
                ctx.drawImage(
                    sourceImage,
                    offsetX,
                    offsetY,
                    sourceImage.width * scale,
                    sourceImage.height * scale
                );
            }

            function openModal(file) {
                if (sourceUrl) {
                    URL.revokeObjectURL(sourceUrl);
                }

                sourceUrl = URL.createObjectURL(file);
                sourceImage = new Image();
                sourceImage.onload = function () {
                    zoom = 1;
                    zoomInput.value = '1';
                    const scale = currentScale();
                    offsetX = (SIZE - sourceImage.width * scale) / 2;
                    offsetY = (SIZE - sourceImage.height * scale) / 2;
                    clampOffsets();
                    draw();

                    modal.classList.remove('hidden');
                    modal.classList.add('flex');
                };
                sourceImage.onerror = function () {
                    window.alert('{{ __('The selected file could not be opened as an image.') }}');
                    closeModal();
                };
                sourceImage.src = sourceUrl;
            }

            function closeModal() {
                modal.classList.add('hidden');
                modal.classList.remove('flex');
                dragging = false;
                if (sourceUrl) {
                    URL.revokeObjectURL(sourceUrl);
                    sourceUrl = null;
                }
                sourceImage = null;
            }

            input.addEventListener('change', function () {
                const file = this.files && this.files[0];
                if (!file) {
                    return;
                }

                if (remove) {
                    remove.checked = false;
                }
                openModal(file);
            });

            zoomInput.addEventListener('input', function () {
                zoom = parseFloat(this.value) || 1;
                clampOffsets();
                draw();
            });

            canvas.addEventListener('pointerdown', function (event) {
                if (!sourceImage) {
                    return;
                }
                dragging = true;
                lastX = event.clientX;
                lastY = event.clientY;
                canvas.setPointerCapture(event.pointerId);
            });

            canvas.addEventListener('pointermove', function (event) {
                if (!dragging || !sourceImage) {
                    return;
                }

                const rect = canvas.getBoundingClientRect();
                const factor = SIZE / rect.width;
                offsetX += (event.clientX - lastX) * factor;
                offsetY += (event.clientY - lastY) * factor;
                lastX = event.clientX;
                lastY = event.clientY;
                clampOffsets();
                draw();
            });

            canvas.addEventListener('pointerup', function () { dragging = false; });
            canvas.addEventListener('pointercancel', function () { dragging = false; });

            cancelBtn.addEventListener('click', function () {
                input.value = '';
                closeModal();
            });

            applyBtn.addEventListener('click', function () {
                if (!sourceImage) {
                    return;
                }

                canvas.toBlob(function (blob) {
                    if (!blob) {
                        return;
                    }

                    const transfer = new DataTransfer();
                    transfer.items.add(new File([blob], 'avatar.jpg', { type: 'image/jpeg' }));
                    input.files = transfer.files;

                    if (previewUrl) {
                        URL.revokeObjectURL(previewUrl);
                    }
                    previewUrl = URL.createObjectURL(blob);
                    image.src = previewUrl;
                    image.classList.remove('hidden');
                    initials.classList.add('hidden');

                    closeModal();
                }, 'image/jpeg', 0.9);
            });

            if (remove) {
                remove.addEventListener('change', function () {
                    if (!this.checked) {
                        return;
                    }

                    image.classList.add('hidden');
                    initials.classList.remove('hidden');
                    input.value = '';
                });
            }
        });
    </script>
</x-app-layout>
