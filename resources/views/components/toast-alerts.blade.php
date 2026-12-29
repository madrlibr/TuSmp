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
    $toastWarning = session('toast_warning') ?: session('warning');
    $toastInfo = session('toast_info') ?: session('info');
@endphp

@if ($toastSuccess || $toastError || $toastWarning || $toastInfo)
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

            @if ($toastWarning)
                window.showToast('warning', @js($toastWarning));
            @endif

            @if ($toastInfo)
                window.showToast('info', @js($toastInfo));
            @endif
        });
    </script>
@endif
