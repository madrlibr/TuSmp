@php
    $toastSuccess = session('toast_success') ?: session('success');
    $status = session('status');

    if (! $toastSuccess && $status) {
        $toastSuccess = match ($status) {
            'profile-updated' => 'Profil berhasil diperbarui.',
            'password-updated' => 'Password berhasil diperbarui.',
            'verification-link-sent' => 'Tautan verifikasi baru telah dikirim.',
            default => $status,
        };
    }

    $toastError = session('toast_error') ?: session('error') ?: ($errors->any() ? $errors->first() : null);
@endphp

@if ($toastSuccess || $toastError)
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            if (typeof window.showToast !== 'function') {
                return;
            }

            @if ($toastSuccess)
                window.showToast('success', @js($toastSuccess));
            @endif

            @if ($toastError)
                window.showToast('error', @js($toastError));
            @endif
        });
    </script>
@endif
