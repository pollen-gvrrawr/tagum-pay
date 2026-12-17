{{-- add/edit user form, blank password keeps the old one --}}
@props(['user', 'member' => null, 'action', 'method' => 'POST', 'cancelUrl', 'submitLabel'])

@php
    $selectClasses = 'mt-1.5 block w-full rounded-lg border-gray-300 bg-white text-gray-900 shadow-sm focus:border-brand-500 focus:ring-brand-500';
    $errorClasses = '!border-red-500 !bg-red-50 focus:!border-red-500 focus:!ring-red-500';
    $editing = $method !== 'POST';
    $isSelf = $editing && $user->user_id == Auth::user()->user_id;
@endphp

{{-- show our own error messages --}}
<form method="POST" action="{{ $action }}" enctype="multipart/form-data" class="grid grid-cols-1 gap-6 lg:grid-cols-3" novalidate
      x-data="{
          firstName: @js((string) old('first_name', $user->first_name)),
          lastName: @js((string) old('last_name', $user->last_name)),
          username: @js((string) old('username', $user->username)),
          role: @js((string) old('role', $user->role ? $user->role : 'member')),
          status: @js((string) old('acc_status', $user->acc_status ? $user->acc_status : 'active')),
      }">
    @csrf
    @if ($editing)
        @method($method)
    @endif

    <div class="overflow-hidden rounded-2xl border border-brand-100 bg-white lg:col-span-2">
        <div class="flex items-center gap-3 border-b border-brand-100 bg-brand-50 px-6 py-4">
            <span class="flex size-10 shrink-0 items-center justify-center rounded-full bg-brand-700 text-white" aria-hidden="true">
                <svg class="size-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 5.25a3 3 0 0 1 3 3m3 0a6 6 0 0 1-7.029 5.912c-.563-.097-1.159.026-1.563.43L10.5 17.25H8.25v2.25H6v2.25H2.25v-2.818c0-.597.237-1.17.659-1.591l6.499-6.499c.404-.404.527-1 .43-1.563A6 6 0 1 1 21.75 8.25Z" /></svg>
            </span>
            <div>
                <h2 class="text-base font-semibold text-brand-900">Account Information</h2>
                <p class="text-sm text-brand-700">Enter the person's name, how they log in, and what they can do.</p>
            </div>
        </div>

        <div class="divide-y divide-gray-100">
            {{-- step 1: the name --}}
            <section class="p-6">
                <div class="flex items-center gap-3">
                    <span class="flex size-7 items-center justify-center rounded-full bg-brand-700 text-xs font-bold text-white">1</span>
                    <h3 class="font-semibold text-brand-900">Name</h3>
                </div>

                <div class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-3">
                    <div>
                        <x-label for="first_name" value="First name" required />
                        <x-input id="first_name" name="first_name" type="text" x-model="firstName"
                                 class="mt-1.5 block w-full {{ $errors->has('first_name') ? $errorClasses : '' }}" required maxlength="255" autocomplete="off"
                                 aria-invalid="{{ $errors->has('first_name') ? 'true' : 'false' }}" />
                        <x-input-error for="first_name" class="mt-1.5" />
                    </div>
                    <div>
                        <x-label for="middle_name" value="Middle name" />
                        <x-input id="middle_name" name="middle_name" type="text" :value="old('middle_name', $user->middle_name)"
                                 class="mt-1.5 block w-full {{ $errors->has('middle_name') ? $errorClasses : '' }}" maxlength="255" autocomplete="off"
                                 aria-invalid="{{ $errors->has('middle_name') ? 'true' : 'false' }}" />
                        <x-input-error for="middle_name" class="mt-1.5" />
                    </div>
                    <div>
                        <x-label for="last_name" value="Last name" required />
                        <x-input id="last_name" name="last_name" type="text" x-model="lastName"
                                 class="mt-1.5 block w-full {{ $errors->has('last_name') ? $errorClasses : '' }}" required maxlength="255" autocomplete="off"
                                 aria-invalid="{{ $errors->has('last_name') ? 'true' : 'false' }}" />
                        <x-input-error for="last_name" class="mt-1.5" />
                    </div>
                </div>
            </section>

            {{-- step 2: username and email --}}
            <section class="p-6">
                <div class="flex items-center gap-3">
                    <span class="flex size-7 items-center justify-center rounded-full bg-brand-700 text-xs font-bold text-white">2</span>
                    <h3 class="font-semibold text-brand-900">Login</h3>
                </div>

                <div class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <x-label for="username" value="Username" required />
                        <x-input id="username" name="username" type="text" x-model="username"
                                 class="mt-1.5 block w-full {{ $errors->has('username') ? $errorClasses : '' }}" required minlength="3" maxlength="50" autocomplete="off"
                                 aria-invalid="{{ $errors->has('username') ? 'true' : 'false' }}" aria-describedby="username-hint" />
                        <p id="username-hint" class="mt-1 text-xs text-brand-600">Letters, numbers, dots, dashes, and underscores only.</p>
                        <x-input-error for="username" class="mt-1.5" />
                    </div>
                    <div>
                        <x-label for="email" value="Email" required />
                        <x-input id="email" name="email" type="email" :value="old('email', $user->email)"
                                 class="mt-1.5 block w-full {{ $errors->has('email') ? $errorClasses : '' }}" required maxlength="255" autocomplete="off"
                                 aria-invalid="{{ $errors->has('email') ? 'true' : 'false' }}" />
                        <x-input-error for="email" class="mt-1.5" />
                    </div>
                </div>
            </section>

            {{-- step 3: role and account status --}}
            <section class="p-6">
                <div class="flex items-center gap-3">
                    <span class="flex size-7 items-center justify-center rounded-full bg-brand-700 text-xs font-bold text-white">3</span>
                    <h3 class="font-semibold text-brand-900">Role and Status</h3>
                </div>

                <div class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <x-label for="role" value="Role" required />
                        <select id="role" name="role" x-model="role" class="{{ $selectClasses }} {{ $errors->has('role') ? $errorClasses : '' }}" required
                                aria-invalid="{{ $errors->has('role') ? 'true' : 'false' }}">
                            <option value="admin">Admin</option>
                            <option value="employee">Employee</option>
                            <option value="member">Member</option>
                        </select>
                        @if ($isSelf)
                            <p class="mt-1 text-xs text-brand-600">You cannot change your own role.</p>
                        @elseif ($member)
                            <p class="mt-1 text-xs text-brand-600">Linked to member {{ $member->first_name }} {{ $member->last_name }}, so the role must stay member.</p>
                        @endif
                        <x-input-error for="role" class="mt-1.5" />
                    </div>
                    <div>
                        <x-label for="acc_status" value="Account status" required />
                        <select id="acc_status" name="acc_status" x-model="status" class="{{ $selectClasses }} {{ $errors->has('acc_status') ? $errorClasses : '' }}" required
                                aria-invalid="{{ $errors->has('acc_status') ? 'true' : 'false' }}">
                            <option value="active">Active</option>
                            <option value="inactive">Inactive</option>
                        </select>
                        <p class="mt-1 text-xs text-brand-600">Inactive accounts cannot log in.</p>
                        <x-input-error for="acc_status" class="mt-1.5" />
                    </div>
                </div>
            </section>

            {{-- step 4: password --}}
            <section class="p-6">
                <div class="flex items-center gap-3">
                    <span class="flex size-7 items-center justify-center rounded-full bg-brand-700 text-xs font-bold text-white">4</span>
                    <h3 class="font-semibold text-brand-900">Password</h3>
                </div>
                @if ($editing)
                    <p class="mt-2 text-sm text-brand-700">Leave both fields blank to keep the current password.</p>
                @endif

                <div class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <x-label for="password" value="{{ $editing ? 'New password' : 'Password' }}" :required="! $editing" />
                        <x-input id="password" name="password" type="password"
                                 class="mt-1.5 block w-full {{ $errors->has('password') ? $errorClasses : '' }}" :required="! $editing" minlength="8" autocomplete="new-password"
                                 aria-invalid="{{ $errors->has('password') ? 'true' : 'false' }}" aria-describedby="password-hint" />
                        <p id="password-hint" class="mt-1 text-xs text-brand-600">At least 8 characters, with one uppercase letter and one number.</p>
                        <x-input-error for="password" class="mt-1.5" />
                    </div>
                    <div>
                        <x-label for="password_confirmation" value="Confirm password" :required="! $editing" />
                        <x-input id="password_confirmation" name="password_confirmation" type="password"
                                 class="mt-1.5 block w-full" :required="! $editing" minlength="8" autocomplete="new-password" />
                    </div>
                </div>
            </section>

            {{-- step 5: profile picture --}}
            <section class="p-6">
                <div class="flex items-center gap-3">
                    <span class="flex size-7 items-center justify-center rounded-full bg-brand-700 text-xs font-bold text-white">5</span>
                    <h3 class="font-semibold text-brand-900">Profile Picture</h3>
                </div>
                <p class="mt-2 text-sm text-brand-700">
                    Optional. JPG or PNG, up to 2MB.{{ $editing && $user->profile_picture ? ' Choose a new file to replace the current picture.' : '' }}
                </p>

                <div class="mt-4 flex items-center gap-4">
                    @if ($editing)
                        <x-profile-picture :user="$user" class="size-16 text-lg" />
                    @endif
                    <div class="flex-1">
                        <x-label for="profile_picture" value="Picture" />
                        <input id="profile_picture" name="profile_picture" type="file" accept="image/png, image/jpeg"
                               class="mt-1.5 block w-full rounded-lg border border-gray-300 text-sm text-gray-700 file:me-3 file:border-0 file:bg-brand-50 file:px-4 file:py-2 file:font-semibold file:text-brand-700 hover:file:bg-brand-100 {{ $errors->has('profile_picture') ? $errorClasses : '' }}"
                               aria-invalid="{{ $errors->has('profile_picture') ? 'true' : 'false' }}" />
                        <x-input-error for="profile_picture" class="mt-1.5" />
                    </div>
                </div>
            </section>
        </div>

        <div class="flex flex-col-reverse gap-3 border-t border-brand-100 bg-brand-50/50 px-6 py-4 sm:flex-row sm:justify-end">
            <a href="{{ $cancelUrl }}"
               class="inline-flex items-center justify-center rounded-lg border border-gray-300 bg-white px-5 py-2.5 text-sm font-semibold text-gray-700 shadow-sm hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-brand-500 focus:ring-offset-2">
                Cancel
            </a>
            <x-button>{{ $submitLabel }}</x-button>
        </div>
    </div>

    {{-- account preview --}}
    <aside class="relative h-fit overflow-hidden rounded-2xl bg-brand-900 p-6 text-white">
        <div class="absolute -right-14 -top-14 size-40 rounded-full bg-brand-700/50" aria-hidden="true"></div>

        <div class="relative">
            <p class="text-sm font-semibold text-gold-400">Account Summary</p>

            <p class="mt-2 text-lg font-bold" x-text="(firstName + ' ' + lastName).trim() || 'New user'">
                {{ trim($user->first_name.' '.$user->last_name) ?: 'New user' }}
            </p>
            <p class="text-sm text-brand-200" x-text="username ? '@' + username : 'No username yet'">
                {{ $user->username ? '@'.$user->username : 'No username yet' }}
            </p>

            <dl class="mt-5 space-y-2 text-sm">
                <div class="flex justify-between gap-4">
                    <dt class="text-brand-200">Role</dt>
                    <dd class="font-medium capitalize" x-text="role">{{ old('role', $user->role ? $user->role : 'member') }}</dd>
                </div>
                <div class="flex justify-between gap-4">
                    <dt class="text-brand-200">Status</dt>
                    <dd class="font-medium capitalize" x-bind:class="status == 'active' ? 'text-gold-400' : 'text-red-200'" x-text="status">{{ old('acc_status', $user->acc_status ? $user->acc_status : 'active') }}</dd>
                </div>
                @if ($editing)
                    <div class="flex justify-between gap-4">
                        <dt class="text-brand-200">Date created</dt>
                        <dd class="font-medium">{{ date('M j, Y', strtotime($user->created_at)) }}</dd>
                    </div>
                @endif
            </dl>

            <div class="mt-4 border-t border-brand-700 pt-4 text-sm text-brand-200">
                <p x-show="role == 'admin'">Admins can manage everything, including users and logs.</p>
                <p x-show="role == 'employee'" x-cloak>Employees manage members, loans, loan types, and payments.</p>
                <p x-show="role == 'member'" x-cloak>Members can apply for loans and see their own loans.</p>
            </div>

            <p x-show="status == 'inactive'" x-cloak
               class="mt-4 rounded-lg bg-red-500/20 px-3 py-2 text-sm font-semibold text-red-100">
                This account will not be able to log in.
            </p>
        </div>
    </aside>
</form>
