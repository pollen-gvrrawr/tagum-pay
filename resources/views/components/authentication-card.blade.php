{{-- Centered card used by forgot/reset password, 2FA, and confirm-password screens --}}
<div class="min-h-screen flex flex-col justify-center items-center px-4 py-10 bg-gray-50">
    <div>
        {{ $logo }}
    </div>

    <div class="w-full sm:max-w-md mt-8 p-6 sm:p-8 bg-white border border-gray-200 shadow-sm rounded-2xl">
        {{ $slot }}
    </div>
</div>
