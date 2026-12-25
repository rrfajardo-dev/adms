@extends('layouts.master')

@section('content')
    @php($editing = isset($user))
    <div class="page-wrapper">
        <div class="content">
            <div class="page-header">
                <div class="page-title">
                    <h4>{{ $editing ? 'Edit User' : 'New User2' }}</h4>
                    <h6>{{ $editing ? 'Update user details' : 'Create a user account' }}</h6>
                </div>
            </div>

            <div class="card">
                <div class="card-body">
                    @if ($errors->any())
                        <div class="alert alert-danger" role="alert">
                            <ul class="mb-0">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <form method="POST" action="{{ $editing ? route('user/update', $user) : route('user/store') }}">
                        @csrf
                        @if ($editing) @method('PUT') @endif

                        {{-- Fields flow left to right, four per row; the fourth column is 60% as wide as the others. --}}
                        <div class="user-form-grid">
                            {{-- Row 1 --}}
                            <div class="form-group">
                                <label for="acct_nr">Account Number</label>
                                <input id="acct_nr" type="text" name="acct_nr" value="{{ old('acct_nr', $user->acct_nr ?? '') }}" required>
                                @error('acct_nr') <small class="text-danger">{{ $message }}</small> @enderror
                            </div>
                            <div class="form-group">
                                <label for="rank_id">Rank</label>
                                <select id="rank_id" name="rank_id" class="select" required>
                                    <option value="">Select rank</option>
                                    @foreach ($ranks as $rank)
                                        <option value="{{ $rank->id }}" @selected(old('rank_id', $user->rank_id ?? '') == $rank->id)>{{ $rank->code }}</option>
                                    @endforeach
                                </select>
                                @error('rank_id') <small class="text-danger">{{ $message }}</small> @enderror
                            </div>
                            <div class="form-group">
                                <label for="email">Email</label>
                                <input id="email" type="email" name="email" value="{{ old('email', $user->email ?? '') }}" required>
                                @error('email') <small class="text-danger">{{ $message }}</small> @enderror
                            </div>
                            <div class="form-group">
                                <label for="badge">Badge</label>
                                <input id="badge" type="text" name="badge" value="{{ old('badge', $user->badge ?? '') }}">
                                @error('badge') <small class="text-danger">{{ $message }}</small> @enderror
                            </div>

                            {{-- Row 2 --}}
                            <div class="form-group">
                                <label for="fname">First Name</label>
                                <input id="fname" type="text" name="fname" value="{{ old('fname', $user->fname ?? '') }}" required>
                                @error('fname') <small class="text-danger">{{ $message }}</small> @enderror
                            </div>
                            <div class="form-group">
                                <label for="mname">Middle Name</label>
                                <input id="mname" type="text" name="mname" value="{{ old('mname', $user->mname ?? '') }}" required>
                                @error('mname') <small class="text-danger">{{ $message }}</small> @enderror
                            </div>
                            <div class="form-group">
                                <label for="lname">Last Name</label>
                                <input id="lname" type="text" name="lname" value="{{ old('lname', $user->lname ?? '') }}" required>
                                @error('lname') <small class="text-danger">{{ $message }}</small> @enderror
                            </div>
                            <div class="form-group">
                                <label for="qual">Qualifier</label>
                                <input id="qual" type="text" name="qual" value="{{ old('qual', $user->qual ?? '') }}">
                                @error('qual') <small class="text-danger">{{ $message }}</small> @enderror
                            </div>

                            {{-- Row 3 --}}
                            <div class="form-group">
                                <label for="office_id">Office</label>
                                <select id="office_id" name="office_id" class="select">
                                    <option value="">No office assigned</option>
                                    @foreach ($offices as $office)
                                        <option value="{{ $office->id }}" @selected(old('office_id', $user->office_id ?? '') == $office->id)>{{ $office->name }}</option>
                                    @endforeach
                                </select>
                                @error('office_id') <small class="text-danger">{{ $message }}</small> @enderror
                            </div>
                            <div class="form-group">
                                <label for="gender">Gender</label>
                                <select id="gender" name="gender" class="select">
                                    <option value="">Not specified</option>
                                    @foreach (['Male', 'Female', 'Other'] as $gender)
                                        <option value="{{ $gender }}" @selected(old('gender', $user->gender ?? '') === $gender)>{{ $gender }}</option>
                                    @endforeach
                                </select>
                                @error('gender') <small class="text-danger">{{ $message }}</small> @enderror
                            </div>
                            <div class="form-group">
                                <label for="phone">Phone</label>
                                <input id="phone" type="text" name="phone" value="{{ old('phone', $user->phone ?? '') }}">
                                @error('phone') <small class="text-danger">{{ $message }}</small> @enderror
                            </div>
                            <div class="form-group">
                                <label for="bdate">Birth Date</label>
                                <input id="bdate" type="date" name="bdate" value="{{ old('bdate', isset($user) && $user->bdate ? $user->bdate->format('Y-m-d') : '') }}">
                                @error('bdate') <small class="text-danger">{{ $message }}</small> @enderror
                            </div>

                            {{-- Row 4 --}}
                            <div class="form-group user-form-row-start">
                                <label for="status">Status</label>
                                <select id="status" name="status" class="select" required>
                                    @foreach (['Active', 'Inactive'] as $status)
                                        <option value="{{ $status }}" @selected(old('status', $user->status ?? 'Active') === $status)>{{ $status }}</option>
                                    @endforeach
                                </select>
                                @error('status') <small class="text-danger">{{ $message }}</small> @enderror
                            </div>
                            <div class="form-group">
                                <label for="role">Role</label>
                                @if ($canAssignRole)
                                    <select id="role" name="role" class="select" required>
                                        @foreach ($roles as $role)
                                            <option value="{{ $role->name }}" @selected(old('role', $currentRole) === $role->name)>{{ ucwords($role->name) }}</option>
                                        @endforeach
                                    </select>
                                @else
                                    <input id="role" type="text" value="{{ ucwords($currentRole) }}" disabled>
                                @endif
                                @error('role') <small class="text-danger">{{ $message }}</small> @enderror
                            </div>
                            <div class="form-group">
                                    <label for="password">Password {{ $editing ? '(leave blank to keep current password)' : '' }}</label>
                                    <div class="pass-group">
                                        <input id="password" type="password" name="password" class="pass-input" {{ $editing ? '' : 'required' }}>
                                        <span class="fas toggle-password fa-eye-slash"></span>
                                    </div>
                                    @error('password') <small class="text-danger">{{ $message }}</small> @enderror
                            </div>
                            <div class="form-group">
                                    <label for="password_confirmation">Confirm Password</label>
                                    <div class="pass-group">
                                        <input id="password_confirmation" type="password" name="password_confirmation" class="pass-input">
                                        <span class="fas toggle-password fa-eye-slash"></span>
                                    </div>
                            </div>

                        </div>


                        <div class="mt-2">
                            <button type="submit" class="btn btn-submit me-2">{{ $editing ? 'Update User' : 'Create User' }}</button>
                            <a href="{{ route('user/list') }}" class="btn btn-cancel">Cancel</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <style>
        .user-form-grid {
            display: grid;
            grid-template-columns: minmax(0, 1fr);
            column-gap: 20px;
        }

        @media (min-width: 576px) {
            .user-form-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }

        @media (min-width: 992px) {
            .user-form-grid {
                grid-template-columns: repeat(3, minmax(0, 1fr)) minmax(0, 0.6fr);
            }
        }

        .user-form-grid .user-form-row-start {
            grid-column-start: 1;
        }

        /* Same 40px height for every control: the theme only sizes text/password inputs. */
        .user-form-grid input[type=text],
        .user-form-grid input[type=email],
        .user-form-grid input[type=date] {
            border: 1px solid rgba(145, 158, 171, .32);
            height: 40px;
            width: 100%;
            font-size: 14px;
            font-weight: 500;
            color: #637381;
            padding: 0 15px;
            border-radius: 5px;
        }

        .user-form-grid input[type=email]:focus,
        .user-form-grid input[type=date]:focus {
            border-color: #ff9f43;
            background: #fff;
            outline: none;
        }

        .user-form-grid .select2-container {
            width: 100% !important;
        }

        .user-form-grid .select2-container--default .select2-selection--single {
            height: 40px;
        }

        .user-form-grid .select2-container--default .select2-selection--single .select2-selection__rendered {
            line-height: 38px;
        }

        .user-form-grid .select2-container--default .select2-selection--single .select2-selection__arrow {
            height: 38px;
        }
    </style>
@endsection
