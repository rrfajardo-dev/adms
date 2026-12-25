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
                            <div class="form-group"><label for="region_id">Region</label>
                                <select id="region_id" name="region_id" class="form-select js-location-search" data-placeholder="Search or select a region">
                                    <option value=""></option>
                                    @foreach ($regions as $region)
                                        <option value="{{ $region->id }}" @selected((string) $location['region_id'] === (string) $region->id)>{{ $region->name }}</option>
                                    @endforeach
                                </select>
                                @error('region_id') <small class="text-danger">{{ $message }}</small> @enderror</div>
                        </div>
                        <div class="col-lg-4 col-sm-6">
                            <div class="form-group"><label for="province_area">Province</label>
                                <select id="province_area" name="province_area" class="form-select js-location-search" data-placeholder="Search or select a province" disabled>
                                    <option value=""></option>
                                </select>
                                @error('province_area') <small class="text-danger">{{ $message }}</small> @enderror</div>
                        </div>
                        <div class="col-lg-4 col-sm-6">
                            <div class="form-group"><label for="locality">City / Municipality</label>
                                <select id="locality" name="locality" class="form-select js-location-search" data-placeholder="Search or select a city or municipality" disabled>
                                    <option value=""></option>
                                </select>
                                @error('locality') <small class="text-danger">{{ $message }}</small> @enderror</div>
                        </div>
                        <div class="col-lg-4 col-sm-6" id="district-field" hidden>
                            <div class="form-group"><label for="sub_municipality_id">District</label>
                                <select id="sub_municipality_id" name="sub_municipality_id" class="form-select js-location-search" data-placeholder="Search or select a district" disabled>
                                    <option value=""></option>
                                </select>
                                @error('sub_municipality_id') <small class="text-danger">{{ $message }}</small> @enderror</div>
                        </div>
                        <div class="col-lg-4 col-sm-6">
                            <div class="form-group"><label for="barangay_id">Barangay</label>
                                <select id="barangay_id" name="barangay_id" class="form-select js-location-search" data-placeholder="Search or select a barangay" disabled>
                                    <option value=""></option>
                                    @if ($location['barangay_id'] && $location['barangay_name'])
                                        <option value="{{ $location['barangay_id'] }}" selected>{{ $location['barangay_name'] }}</option>
                                    @endif
                                </select>
                                @error('barangay_id') <small class="text-danger">{{ $message }}</small> @enderror</div>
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

@section('script')
<script>
    $(function () {
        var saved = @json($location);
        var urls = {
            provinces: @json(route('applicant.locations.provinces')),
            localities: @json(route('applicant.locations.localities')),
            districts: @json(route('applicant.locations.sub-municipalities')),
            barangays: @json(route('applicant.locations.barangays'))
        };

        var $region = $('#region_id');
        var $province = $('#province_area');
        var $locality = $('#locality');
        var $district = $('#sub_municipality_id');
        var $barangay = $('#barangay_id');
        var $districtField = $('#district-field');
        var restoring = false;

        function initSearch($select) {
            if ($select.hasClass('select2-hidden-accessible')) {
                $select.select2('destroy');
            }

            $select.select2({
                width: '100%',
                placeholder: $select.data('placeholder'),
                allowClear: true,
                minimumResultsForSearch: 0
            });

            $select.off('select2:open.location').on('select2:open.location', function () {
                var search = document.querySelector('.select2-container--open .select2-search__field');
                if (search) {
                    search.setAttribute('placeholder', 'Type to search');
                    search.focus();
                }
            });
        }

        function setEnabled($select, enabled) {
            $select.prop('disabled', !enabled);
            initSearch($select);
        }

        function fillOptions($select, results, selected) {
            $select.empty().append(new Option('', '', false, false));

            (results || []).forEach(function (item) {
                if (item.children) {
                    var group = document.createElement('optgroup');
                    group.label = item.text;
                    item.children.forEach(function (child) {
                        group.appendChild(new Option(child.text, child.id, false, String(child.id) === String(selected || '')));
                    });
                    $select.append(group);
                    return;
                }

                $select.append(new Option(item.text, item.id, false, String(item.id) === String(selected || '')));
            });

            $select.val(selected || null).trigger('change.select2');
        }

        function getJson(url, params) {
            return $.getJSON(url, params);
        }

        function cityIdFromLocality(value) {
            return value && String(value).indexOf('c-') === 0 ? String(value).slice(2) : '';
        }

        function municipalityIdFromLocality(value) {
            return value && String(value).indexOf('m-') === 0 ? String(value).slice(2) : '';
        }

        function resetBarangay() {
            $barangay.empty().append(new Option('', '', false, false));
            setEnabled($barangay, false);
        }

        function initBarangay(selectedId, selectedName) {
            var locality = $locality.val();
            var cityId = cityIdFromLocality(locality);
            var municipalityId = municipalityIdFromLocality(locality);
            var districtId = $district.val();
            var districtRequired = !$districtField.prop('hidden');

            if ((!cityId && !municipalityId) || (districtRequired && !districtId)) {
                resetBarangay();
                return;
            }

            $barangay.empty().append(new Option('', '', false, false));
            if (selectedId && selectedName) {
                $barangay.append(new Option(selectedName, selectedId, true, true));
            }

            if ($barangay.hasClass('select2-hidden-accessible')) {
                $barangay.select2('destroy');
            }

            $barangay.prop('disabled', false).select2({
                width: '100%',
                placeholder: $barangay.data('placeholder'),
                allowClear: true,
                minimumResultsForSearch: 0,
                ajax: {
                    url: urls.barangays,
                    dataType: 'json',
                    delay: 200,
                    data: function (params) {
                        return {
                            q: params.term || '',
                            city_id: districtRequired ? '' : cityId,
                            municipality_id: municipalityId,
                            sub_municipality_id: districtRequired ? districtId : ''
                        };
                    },
                    processResults: function (data) {
                        return { results: data.results || [] };
                    }
                }
            });

            $barangay.off('select2:open.location').on('select2:open.location', function () {
                var search = document.querySelector('.select2-container--open .select2-search__field');
                if (search) {
                    search.setAttribute('placeholder', 'Type to search barangays');
                    search.focus();
                }
            });
        }

        function loadDistricts(selectedDistrict, selectedBarangay, selectedBarangayName) {
            var cityId = cityIdFromLocality($locality.val());

            $districtField.prop('hidden', true);
            $district.empty().append(new Option('', '', false, false));
            setEnabled($district, false);

            if (!cityId) {
                initBarangay(selectedBarangay, selectedBarangayName);
                return $.Deferred().resolve().promise();
            }

            return getJson(urls.districts, { city_id: cityId }).then(function (data) {
                if (!data.required) {
                    initBarangay(selectedBarangay, selectedBarangayName);
                    return;
                }

                $districtField.prop('hidden', false);
                fillOptions($district, data.results, selectedDistrict);
                setEnabled($district, true);
                initBarangay(selectedBarangay, selectedBarangayName);
            });
        }

        function loadLocalities(selectedLocality, selectedDistrict, selectedBarangay, selectedBarangayName) {
            setEnabled($locality, false);
            fillOptions($locality, [], null);
            resetBarangay();

            if (!$region.val() || !$province.val()) {
                return $.Deferred().resolve().promise();
            }

            return getJson(urls.localities, {
                region_id: $region.val(),
                province_area: $province.val()
            }).then(function (data) {
                fillOptions($locality, data.results, selectedLocality);
                setEnabled($locality, true);
                return loadDistricts(selectedDistrict, selectedBarangay, selectedBarangayName);
            });
        }

        function loadProvinces(selectedProvince, selectedLocality, selectedDistrict, selectedBarangay, selectedBarangayName) {
            setEnabled($province, false);
            fillOptions($province, [], null);
            setEnabled($locality, false);
            fillOptions($locality, [], null);
            resetBarangay();

            if (!$region.val()) {
                return $.Deferred().resolve().promise();
            }

            return getJson(urls.provinces, { region_id: $region.val() }).then(function (data) {
                fillOptions($province, data.results, selectedProvince);
                setEnabled($province, true);
                return loadLocalities(selectedLocality, selectedDistrict, selectedBarangay, selectedBarangayName);
            });
        }

        initSearch($region);
        initSearch($province);
        initSearch($locality);
        initSearch($district);
        initSearch($barangay);

        $region.on('change', function () {
            if (!restoring) {
                loadProvinces(null, null, null, null, null);
            }
        });

        $province.on('change', function () {
            if (!restoring) {
                loadLocalities(null, null, null, null);
            }
        });

        $locality.on('change', function () {
            if (!restoring) {
                loadDistricts(null, null, null);
            }
        });

        $district.on('change', function () {
            if (!restoring) {
                initBarangay(null, null);
            }
        });

        if (saved.region_id) {
            restoring = true;
            loadProvinces(saved.province_area, saved.locality, saved.sub_municipality_id, saved.barangay_id, saved.barangay_name)
                .always(function () {
                    restoring = false;
                });
        }
    });
</script>
@endsection
