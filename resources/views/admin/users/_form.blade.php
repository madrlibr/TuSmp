@php
    $isEdit = isset($user);
    $currentAvatarUrl = $isEdit ? $user->avatarUrl() : null;
@endphp

<div class="space-y-4">
    <div>
        <label for="user-avatar" class="mb-1.5 block text-sm font-medium text-slate-800">Foto Profil <span class="font-normal text-slate-500">(opsional, maks. 2 MB)</span></label>
        <div class="flex flex-wrap items-center gap-4">
            <div class="relative flex size-16 shrink-0 items-center justify-center overflow-hidden rounded-full bg-blue-800 text-base font-semibold text-white ring-2 ring-blue-100">
                <img
                    id="avatar-preview-img"
                    src="{{ $currentAvatarUrl ?? '' }}"
                    alt="Preview foto profil"
                    class="{{ $currentAvatarUrl ? '' : 'hidden ' }}size-full object-cover"
                />
                <span id="avatar-preview-fallback" class="{{ $currentAvatarUrl ? 'hidden' : '' }}">
                    {{ $isEdit ? $user->initials() : 'TU' }}
                </span>
            </div>

            <div class="min-w-0 flex-1 space-y-2">
                <input
                    id="user-avatar"
                    name="avatar"
                    type="file"
                    accept="image/png,image/jpeg,image/webp"
                    class="block w-full cursor-pointer rounded-lg border border-slate-200 bg-slate-50 text-xs text-slate-600 file:mr-3 file:cursor-pointer file:border-0 file:bg-blue-800 file:px-3.5 file:py-2 file:text-xs file:font-medium file:text-white hover:file:bg-blue-900"
                />
                <p class="text-xs text-slate-500">Format yang didukung: JPG, PNG, atau WebP.</p>

                @if ($isEdit && $currentAvatarUrl)
                    <label class="inline-flex cursor-pointer items-center gap-2 text-xs text-slate-600">
                        <input type="checkbox" name="remove_avatar" value="1" class="rounded border-slate-300 text-blue-800 focus:ring-blue-800" />
                        <span>Hapus foto saat ini</span>
                    </label>
                @endif
            </div>
        </div>
        @error('avatar')
            <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="user-name" class="mb-1.5 block text-sm font-medium text-slate-800">Nama Lengkap</label>
        <input
            id="user-name"
            name="name"
            type="text"
            value="{{ old('name', $user->name ?? '') }}"
            required
            autofocus
            placeholder="Masukkan nama lengkap"
            class="block h-10 w-full rounded-lg border-0 bg-slate-50 px-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 placeholder:text-slate-400 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800"
        />
        @error('name')
            <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="user-email" class="mb-1.5 block text-sm font-medium text-slate-800">Email</label>
        <input
            id="user-email"
            name="email"
            type="email"
            value="{{ old('email', $user->email ?? '') }}"
            required
            placeholder="nama@tusmp.sch.id"
            class="block h-10 w-full rounded-lg border-0 bg-slate-50 px-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 placeholder:text-slate-400 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800"
        />
        @error('email')
            <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="user-role" class="mb-1.5 block text-sm font-medium text-slate-800">Role</label>
        <select
            id="user-role"
            name="role"
            required
            class="block h-10 w-full rounded-lg border-0 bg-slate-50 px-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800"
        >
            @foreach ($roles as $roleOption)
                <option value="{{ $roleOption }}" @selected(old('role', $user->role ?? 'siswa') === $roleOption)>
                    {{ ucfirst($roleOption) }}
                </option>
            @endforeach
        </select>
        @error('role')
            <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="user-password" class="mb-1.5 block text-sm font-medium text-slate-800">
            Password
            @if ($isEdit)
                <span class="font-normal text-slate-500">(kosongkan jika tidak ingin mengubah password)</span>
            @endif
        </label>
        <div class="relative">
            <input
                id="user-password"
                name="password"
                type="password"
                @unless ($isEdit) required @endunless
                autocomplete="new-password"
                placeholder="{{ $isEdit ? 'Biarkan kosong jika tetap' : 'Minimal 8 karakter' }}"
                class="block h-10 w-full rounded-lg border-0 bg-slate-50 pl-3 pr-10 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 placeholder:text-slate-400 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800"
            />
            <button
                type="button"
                id="toggle-user-password"
                aria-label="Show password"
                aria-pressed="false"
                class="absolute inset-y-0 right-0 flex cursor-pointer items-center px-3 text-slate-500 transition-colors duration-150 hover:text-blue-800 focus-visible:outline-none focus-visible:text-blue-800"
            >
                <svg id="user-eye-open" class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M2.062 12.348a1 1 0 0 1 0-.696 10.75 10.75 0 0 1 19.876 0 1 1 0 0 1 0 .696 10.75 10.75 0 0 1-19.876 0" />
                    <circle cx="12" cy="12" r="3" />
                </svg>
                <svg id="user-eye-off" class="hidden size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M10.733 5.076a10.744 10.744 0 0 1 11.205 6.575 1 1 0 0 1 0 .696 10.747 10.747 0 0 1-1.444 2.49" />
                    <path d="M14.084 14.158a3 3 0 0 1-4.242-4.242" />
                    <path d="M17.479 17.499a10.75 10.75 0 0 1-15.417-5.151 1 1 0 0 1 0-.696 10.75 10.75 0 0 1 4.446-5.143" />
                    <path d="m2 2 20 20" />
                </svg>
            </button>
        </div>
        @error('password')
            <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
        @enderror
    </div>

    <div class="flex items-center justify-end gap-2.5 border-t border-slate-200 pt-4">
        <a
            href="{{ route('admin.users.index', $filters ?? []) }}"
            class="inline-flex h-9 items-center rounded-lg border border-slate-200 bg-white px-4 text-sm font-medium text-slate-700 transition-colors duration-150 hover:bg-slate-50"
        >
            Batal
        </a>
        <button
            type="submit"
            class="inline-flex h-9 cursor-pointer items-center rounded-lg bg-blue-800 px-4 text-sm font-medium text-white shadow-xs transition-colors duration-150 hover:bg-blue-900 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800"
        >
            {{ $isEdit ? 'Simpan Perubahan' : 'Simpan User' }}
        </button>
    </div>
</div>

<script>
    document.getElementById('user-avatar')?.addEventListener('change', function (event) {
        const file = event.target.files?.[0];
        const previewImg = document.getElementById('avatar-preview-img');
        const fallback = document.getElementById('avatar-preview-fallback');

        if (!file || !previewImg) {
            return;
        }

        const reader = new FileReader();
        reader.onload = function (e) {
            previewImg.src = e.target.result;
            previewImg.classList.remove('hidden');
            fallback?.classList.add('hidden');
        };
        reader.readAsDataURL(file);
    });

    document.getElementById('toggle-user-password')?.addEventListener('click', function () {
        const input = document.getElementById('user-password');
        const eyeOpen = document.getElementById('user-eye-open');
        const eyeOff = document.getElementById('user-eye-off');

        if (!input) {
            return;
        }

        const isHidden = input.type === 'password';
        input.type = isHidden ? 'text' : 'password';
        this.setAttribute('aria-pressed', isHidden ? 'true' : 'false');
        this.setAttribute('aria-label', isHidden ? 'Hide password' : 'Show password');
        eyeOpen?.classList.toggle('hidden', isHidden);
        eyeOff?.classList.toggle('hidden', !isHidden);
    });
</script>
