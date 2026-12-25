@extends('layouts.app')
@section('content')
    <div class="login-wrapper">
        <div class="login-img">
            <img src="{{ asset('assets/img/login.jpg') }}?v={{ filemtime(public_path('assets/img/login.jpg')) }}" alt="Applicant Document Management System">
        </div>
        <div class="login-content">
            <div class="login-userset">
                <div class="login-logo">
                    <img src="{{ asset('assets/img/logo.png') }}?v={{ filemtime(public_path('assets/img/logo.png')) }}" alt="Applicant Document Management System">
                </div>
                <div class="login-userheading">
                    <h3>Create an Account</h3>
                    <h4>Continue where you left off</h4>
                </div>
                <form action="{{ route('register') }}" class="mt-10" method="POST">
                    @csrf
                    @if ($errors->any())
                        <div class="alert alert-danger" role="alert">
                            <ul class="mb-0">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif
                    <div class="form-login">
                        <label>First Name</label>
                        <div class="form-addons">
                            <input type="text" name="fname" value="{{ old('fname') }}" placeholder="Enter your first name" required autofocus>
                            <img src="{{ asset('assets/img/icons/users1.svg') }}" alt="img">
                        </div>
                        @error('fname') <small class="text-danger">{{ $message }}</small> @enderror
                    </div>
                    <div class="form-login">
                        <label>Middle Name</label>
                        <div class="form-addons">
                            <input type="text" name="mname" value="{{ old('mname') }}" placeholder="Enter your middle name" required>
                            <img src="{{ asset('assets/img/icons/users1.svg') }}" alt="img">
                        </div>
                        @error('mname') <small class="text-danger">{{ $message }}</small> @enderror
                    </div>
                    <div class="form-login">
                        <label>Last Name</label>
                        <div class="form-addons">
                            <input type="text" name="lname" value="{{ old('lname') }}" placeholder="Enter your last name" required>
                            <img src="{{ asset('assets/img/icons/users1.svg') }}" alt="img">
                        </div>
                        @error('lname') <small class="text-danger">{{ $message }}</small> @enderror
                    </div>
                    <div class="form-login">
                        <label>Rank</label>
                        <div class="form-addons">
                            <select name="rank_id" required>
                                <option value="">Select your rank</option>
                                @foreach ($ranks as $rank)
                                    <option value="{{ $rank->id }}" @selected(old('rank_id') == $rank->id)>{{ $rank->code }}</option>
                                @endforeach
                            </select>
                        </div>
                        @error('rank_id') <small class="text-danger">{{ $message }}</small> @enderror
                    </div>
                    <div class="form-login">
                        <label>Email</label>
                        <div class="form-addons">
                            <input type="email" name="email" value="{{ old('email') }}" placeholder="Enter your email address" required>
                            <img src="{{ asset('assets/img/icons/mail.svg') }}" alt="img">
                        </div>
                        @error('email') <small class="text-danger">{{ $message }}</small> @enderror
                    </div>
                    <div class="form-login">
                        <label>Password</label>
                        <div class="pass-group">
                            <input type="password" class="pass-input" name="password" placeholder="Enter your password" required>
                            <span class="fas toggle-password fa-eye-slash"></span>
                        </div>
                        @error('password') <small class="text-danger">{{ $message }}</small> @enderror
                    </div>
                    <div class="form-login">
                        <label>Password Confirmation</label>
                        <div class="pass-group">
                            <input type="password" class="pass-input" name="password_confirmation" placeholder="Enter your password confirmation" required>
                            <span class="fas toggle-password fa-eye-slash"></span>
                        </div>
                    </div>
                    <div class="form-login">
                        <button type="submit" class="btn btn-login">Sign Up</button>
                    </div>
                </form>
          <!--      <div class="signinform text-center">
                    <h4>Already a user? <a href="{{ route('login') }}" class="hover-a">Sign In</a></h4>
                </div>
                <div class="form-setlogin">
                    <h4>Or sign up with</h4>
                </div>
                <div class="form-sociallink">
                    <ul>
                        <li>
                            <a href="javascript:void(0);">
                                <img src="{{ asset('assets/img/icons/google.png') }}" class="me-2" alt="google">
                                Sign Up using Google
                            </a>
                        </li>
                        <li>
                            <a href="javascript:void(0);">
                                <img src="{{ asset('assets/img/icons/facebook.png') }}" class="me-2" alt="google">
                                Sign Up using Facebook
                            </a>
                        </li>
                    </ul>
                </div>  -->
            </div>
        </div>
    </div>
@endsection
