@extends('layouts.master')
@section('content')
    <!-- Page-content -->
    <div class="page-wrapper">
        <div class="content">
            <div class="page-header">
                <div class="page-title">
                    <h4>My Profile</h4>
                    <h6>View your details and update your account settings</h6>
                </div>
            </div>

            <div class="card">
                <div class="card-body">
                    <div class="d-flex align-items-center flex-wrap gap-3 pb-3 mb-4 border-bottom">
                        <img src="{{ $user->avatar_url }}" alt="avatar" class="profile-avatar" id="avatarPreview"
                            data-current-src="{{ $user->avatar_url }}">
                        <div class="me-auto">
                            <h4 class="mb-1">{{ $user->display_name }}</h4>
                            <span class="text-muted">{{ $user->role_label }}</span>
                        </div>

                        {{-- AVATAR UPLOAD / REMOVE --}}
                        <div class="avatar-actions">
                            <form method="POST" action="{{ route('profile/avatar') }}" enctype="multipart/form-data" class="d-flex flex-wrap align-items-center gap-2">
                                @csrf
                                <input type="file" name="avatar" id="avatarInput" class="d-none" accept="image/jpeg,image/png,image/gif,image/webp">
                                <label for="avatarInput" class="btn btn-outline-primary btn-sm mb-0">
                                    <i class="fas fa-camera me-1"></i>{{ $user->uploadedAvatarPath() ? 'Change Photo' : 'Upload Photo' }}
                                </label>
                                <button type="submit" class="btn btn-primary btn-sm d-none" id="avatarSaveButton">
                                    <i class="fas fa-save me-1"></i>Save Photo
                                </button>
                                <button type="button" class="btn btn-light btn-sm d-none" id="avatarCancelButton">Cancel</button>
                                @if ($user->uploadedAvatarPath())
                                    <button type="submit" form="avatarRemoveForm" class="btn btn-outline-danger btn-sm" id="avatarRemoveButton">
                                        <i class="fas fa-trash-alt me-1"></i>Remove Photo
                                    </button>
                                @endif
                            </form>
                            @if ($user->uploadedAvatarPath())
                                <form method="POST" action="{{ route('profile/avatar.remove') }}" id="avatarRemoveForm"
                                    onsubmit="return confirm('Remove your photo? Your default avatar will be shown instead.');">
                                    @csrf
                                    @method('DELETE')
                                </form>
                            @endif
                            <small class="text-muted d-block mt-1" id="avatarHint">JPG, PNG, GIF or WEBP, up to 2 MB.</small>
                            @error('avatar', 'avatar') <small class="text-danger d-block">{{ $message }}</small> @enderror
                        </div>
                    </div>

                    {{-- READ-ONLY DETAILS (maintained by administrators in User Management) --}}
                    <h5 class="mb-3">Personal Information</h5>
                    <div class="row">
                        @foreach ([
                            'Account Number' => $user->acct_nr,
                            'Rank'           => $user->rank_code,
                            'Office'         => $user->office?->name,
                            'First Name'     => $user->display_fname,
                            'Middle Name'    => $user->display_mname,
                            'Last Name'      => $user->display_lname,
                            'Qualifier'      => $user->display_qual,
                            'Badge'          => $user->badge,
                            'Gender'         => $user->gender,
                        ] as $label => $value)
                            <div class="col-lg-4 col-sm-6 col-12">
                                <div class="form-group">
                                    <label>{{ $label }}</label>
                                    <input type="text" value="{{ $value ?: '—' }}" readonly class="profile-readonly" tabindex="-1">
                                </div>
                            </div>
                        @endforeach
                    </div>
                    <p class="text-muted small mb-4">
                        <i class="fas fa-info-circle me-1"></i> To correct these details, please contact an administrator.
                    </p>

                    {{-- EDITABLE ACCOUNT SETTINGS --}}
                    <h5 class="mb-3 pt-3 border-top">Account Settings</h5>

                    @if ($errors->any())
                        <div class="alert alert-danger" role="alert">
                            <ul class="mb-0">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <form method="POST" action="{{ route('profile/update') }}" autocomplete="off">
                        @csrf
                        @method('PUT')

                        <div class="row">
                            <div class="col-lg-4 col-sm-6 col-12">
                                <div class="form-group">
                                    <label for="email">Email</label>
                                    <input id="email" type="email" name="email" value="{{ old('email', $user->email) }}" required>
                                    @error('email') <small class="text-danger">{{ $message }}</small> @enderror
                                </div>
                            </div>
                            <div class="col-lg-4 col-sm-6 col-12">
                                <div class="form-group">
                                    <label for="phone">Phone</label>
                                    <input id="phone" type="text" name="phone" value="{{ old('phone', $user->phone) }}">
                                    @error('phone') <small class="text-danger">{{ $message }}</small> @enderror
                                </div>
                            </div>
                            <div class="col-lg-4 col-sm-6 col-12">
                                <div class="form-group">
                                    <label for="theme_preference">Theme</label>
                                    @php($selectedTheme = old('theme_preference', $user->theme_preference ?? 'light'))
                                    <select id="theme_preference" name="theme_preference" class="select" required>
                                        @foreach ($themes as $theme)
                                            <option value="{{ $theme }}" @selected($selectedTheme === $theme)>{{ ucfirst($theme) }}</option>
                                        @endforeach
                                    </select>
                                    @error('theme_preference') <small class="text-danger">{{ $message }}</small> @enderror
                                </div>
                            </div>

                            <div class="col-lg-4 col-sm-6 col-12">
                                <div class="form-group">
                                    <label for="password">New Password</label>
                                    <div class="pass-group">
                                        <input id="password" type="password" name="password" class="pass-input" autocomplete="new-password">
                                        <span class="fas toggle-password fa-eye-slash"></span>
                                    </div>
                                    @error('password') <small class="text-danger">{{ $message }}</small> @enderror
                                </div>
                            </div>
                            <div class="col-lg-4 col-sm-6 col-12">
                                <div class="form-group">
                                    <label for="password_confirmation">Confirm New Password</label>
                                    <div class="pass-group">
                                        <input id="password_confirmation" type="password" name="password_confirmation" class="pass-input" autocomplete="new-password">
                                        <span class="fas toggle-password fa-eye-slash"></span>
                                    </div>
                                </div>
                            </div>
                            <div class="col-lg-4 col-sm-12 col-12 d-flex align-items-center">
                                <p class="text-muted small mb-3">
                                    Leave both password fields blank to keep your current password. A new password needs at least 8 characters.
                                </p>
                            </div>

                            <div class="col-12">
                                <button type="submit" class="btn btn-submit me-2">Save Changes</button>
                                <a href="{{ route('profile') }}" class="btn btn-cancel">Cancel</a>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
    <!-- End Page-content -->

    <style>
        .profile-avatar {
            width: 72px;
            height: 72px;
            border-radius: 50%;
            object-fit: cover;
        }

        .form-group input.profile-readonly {
            background-color: #f5f6f8;
            cursor: default;
        }

        [data-theme="dark"] .form-group input.profile-readonly {
            background-color: rgba(255, 255, 255, .05);
        }

        /* The theme only styles text/password inputs; match the email field to them. */
        .form-group input[type=email] {
            border: 1px solid rgba(145, 158, 171, .32);
            height: 40px;
            width: 100%;
            font-size: 14px;
            font-weight: 500;
            color: #637381;
            padding: 0 15px;
            border-radius: 5px;
        }

        .form-group input[type=email]:focus {
            border-color: #ff9f43;
            outline: none;
        }
    </style>
@section('script')
    <script>
        $(function () {
            var $preview = $('#avatarPreview');
            var $input = $('#avatarInput');
            var objectUrl = null;

            function reset() {
                if (objectUrl) URL.revokeObjectURL(objectUrl);
                objectUrl = null;
                $input.val('');
                $preview.attr('src', $preview.data('currentSrc'));
                $('#avatarSaveButton, #avatarCancelButton').addClass('d-none');
                $('#avatarRemoveButton').removeClass('d-none');
                $('#avatarHint').text('JPG, PNG, GIF or WEBP, up to 2 MB.');
            }

            // Preview the chosen image before it is saved.
            $input.on('change', function () {
                var file = this.files && this.files[0];
                if (!file) return reset();

                if (objectUrl) URL.revokeObjectURL(objectUrl);
                objectUrl = URL.createObjectURL(file);
                $preview.attr('src', objectUrl);
                $('#avatarSaveButton, #avatarCancelButton').removeClass('d-none');
                $('#avatarRemoveButton').addClass('d-none');
                $('#avatarHint').text('Preview of ' + file.name + '. Click “Save Photo” to keep it.');
            });

            $('#avatarCancelButton').on('click', reset);
        });
    </script>
@endsection
@endsection
