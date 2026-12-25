@extends('layouts.master')
@section('title', 'Personal Information')
@section('content')
<div class="page-wrapper">
    <div class="content">
        <div class="page-header">
            <div class="page-title">
                <h4>Personal Information</h4>
                <h6>Fields marked <span class="text-danger">*</span> are required before you can submit an application</h6>
            </div>
        </div>

        <div class="card">
            <div class="card-body">
                @if ($errors->any())
                    <div class="alert alert-danger" role="alert">
                        <ul class="mb-0">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
                    </div>
                @endif

                <form method="POST" action="{{ route('applicant.profile.update') }}" autocomplete="on">
                    @csrf
                    @method('PUT')

                    <h5 class="mb-3">Name and identity</h5>
                    <div class="row">
                        <div class="col-lg-3 col-sm-6">
                            <div class="form-group"><label for="fname">First Name <span class="text-danger">*</span></label>
                                <input id="fname" name="fname" type="text" value="{{ old('fname', $profile->fname) }}" maxlength="100" required>
                                @error('fname') <small class="text-danger">{{ $message }}</small> @enderror</div>
                        </div>
                        <div class="col-lg-3 col-sm-6">
                            <div class="form-group"><label for="mname">Middle Name</label>
                                <input id="mname" name="mname" type="text" value="{{ old('mname', $profile->mname) }}" maxlength="100">
                                @error('mname') <small class="text-danger">{{ $message }}</small> @enderror</div>
                        </div>
                        <div class="col-lg-3 col-sm-6">
                            <div class="form-group"><label for="lname">Last Name <span class="text-danger">*</span></label>
                                <input id="lname" name="lname" type="text" value="{{ old('lname', $profile->lname) }}" maxlength="100" required>
                                @error('lname') <small class="text-danger">{{ $message }}</small> @enderror</div>
                        </div>
                        <div class="col-lg-3 col-sm-6">
                            <div class="form-group"><label for="qual">Qlfr <small class="dms-muted">(Jr., Sr., III)</small></label>
                                <input id="qual" name="qual" type="text" value="{{ old('qual', $profile->qual) }}" maxlength="50">
                                @error('qual') <small class="text-danger">{{ $message }}</small> @enderror</div>
                        </div>
                        <div class="col-lg-3 col-sm-6">
                            <div class="form-group"><label for="bdate">Birth Date <span class="text-danger">*</span></label>
                                <input id="bdate" name="bdate" type="date" value="{{ old('bdate', $profile->bdate?->format('Y-m-d')) }}" max="{{ now()->subDay()->format('Y-m-d') }}" required>
                                @error('bdate') <small class="text-danger">{{ $message }}</small> @enderror</div>
                        </div>
                        <div class="col-lg-3 col-sm-6">
                            <div class="form-group"><label for="gender">Gender <span class="text-danger">*</span></label>
                                <select id="gender" name="gender" class="select" required>
                                    <option value="">Select</option>
                                    @foreach ($genders as $gender)
                                        <option value="{{ $gender }}" @selected(old('gender', $profile->gender) === $gender)>{{ $gender }}</option>
                                    @endforeach
                                </select>
                                @error('gender') <small class="text-danger">{{ $message }}</small> @enderror</div>
                        </div>
                    </div>

                    <h5 class="mb-3 pt-3 border-top">Contact</h5>
                    <div class="row">
                        <div class="col-lg-4 col-sm-6">
                            <div class="form-group"><label for="phone">Phone <span class="text-danger">*</span></label>
                                <input id="phone" name="phone" type="tel" value="{{ old('phone', $profile->phone) }}" maxlength="30" required>
                                @error('phone') <small class="text-danger">{{ $message }}</small> @enderror</div>
                        </div>
                        <div class="col-lg-4 col-sm-6">
                            <div class="form-group"><label for="email">Email</label>
                                <input id="email" name="email" type="email" value="{{ old('email', $profile->email ?? $applicant->email) }}" maxlength="255">
                                <small class="dms-muted">Contact email. Your sign-in email ({{ $applicant->email }}) is unchanged.</small>
                                @error('email') <br><small class="text-danger">{{ $message }}</small> @enderror</div>
                        </div>
                        <div class="col-12">
                            <div class="form-group"><label for="address">Address</label>
                                <input id="address" name="address" type="text" value="{{ old('address', $profile->address) }}" maxlength="255">
                                @error('address') <small class="text-danger">{{ $message }}</small> @enderror</div>
                        </div>
                        <div class="col-lg-4 col-sm-6">
                            <div class="form-group"><label for="muni">Municipality</label>
                                <input id="muni" name="muni" type="text" value="{{ old('muni', $profile->muni) }}" maxlength="100">
                                @error('muni') <small class="text-danger">{{ $message }}</small> @enderror</div>
                        </div>
                        <div class="col-lg-4 col-sm-6">
                            <div class="form-group"><label for="province">Province</label>
                                <input id="province" name="province" type="text" value="{{ old('province', $profile->province) }}" maxlength="100">
                                @error('province') <small class="text-danger">{{ $message }}</small> @enderror</div>
                        </div>
                    </div>

                    <h5 class="mb-3 pt-3 border-top">Qualifications</h5>
                    <div class="row">
                        <div class="col-lg-6">
                            <div class="form-group"><label for="educ">Education <small class="dms-muted">(highest attainment)</small></label>
                                <input id="educ" name="educ" type="text" value="{{ old('educ', $profile->educ) }}" maxlength="255">
                                @error('educ') <small class="text-danger">{{ $message }}</small> @enderror</div>
                        </div>
                        <div class="col-lg-6">
                            <div class="form-group"><label for="eligibility">Eligibility</label>
                                <input id="eligibility" name="eligibility" type="text" value="{{ old('eligibility', $profile->eligibility) }}" maxlength="255">
                                @error('eligibility') <small class="text-danger">{{ $message }}</small> @enderror</div>
                        </div>
                    </div>

                    <div class="d-flex gap-2 pt-2">
                        <button type="submit" class="btn btn-submit"><i class="fas fa-save me-1"></i>Save Information</button>
                        <a href="{{ route('applicant.dashboard') }}" class="btn btn-cancel">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
