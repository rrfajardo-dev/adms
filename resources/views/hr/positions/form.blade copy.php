@extends('layouts.master')
@php($editing = $position->exists)
@section('title', $editing ? 'Edit Position' : 'New Position')
@section('content')
<div class="page-wrapper">
    <div class="content">
        <div class="page-header">
            <div class="page-title">
                <h4>{{ $editing ? 'Edit Job Position' : 'New Job Position' }}</h4>
                <h6>{{ $editing ? 'Update the posting, qualifications and required documents' : 'Save as a draft, then publish when applicants may apply' }}</h6>
            </div>
            <div class="page-btn">
                <a href="{{ $editing ? route('hr.positions.show', $position) : route('hr.positions.index') }}" class="btn btn-cancel">Back</a>
            </div>
        </div>

        <div class="card">
            <div class="card-body">
                @if ($errors->any())
                    <div class="alert alert-danger" role="alert">
                        <ul class="mb-0">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
                    </div>
                @endif

                <form method="POST" action="{{ $editing ? route('hr.positions.update', $position) : route('hr.positions.store') }}">
                    @csrf
                    @if ($editing) @method('PUT') @endif

                    <div class="row">
                        <div class="col-lg-8">
                            <div class="form-group">
                                <label for="title">Position title <span class="text-danger">*</span></label>
                                <input id="title" name="title" type="text" value="{{ old('title', $position->title) }}" maxlength="255" required>
                                @error('title') <small class="text-danger">{{ $message }}</small> @enderror
                            </div>
                        </div>
                        <div class="col-lg-4">
                            <div class="form-group">
                                <label for="Plantilla item_number">Plantilla item number</label>
                                <input id="item_number" name="item_number" type="text" value="{{ old('item_number', $position->item_number) }}" maxlength="50">
                                @error('item_number') <small class="text-danger">{{ $message }}</small> @enderror
                            </div>
                        </div>
                        <div class="col-lg-4">
                            <div class="form-group">
                                <label for="closing_date">Closing date</label>
                                <input id="closing_date" name="closing_date" type="date" value="{{ old('closing_date', optional($position->closing_date)->format('Y-m-d')) }}">
                                @error('closing_date') <small class="text-danger">{{ $message }}</small> @enderror
                            </div>
                        </div>
                        <div class="col-lg-6">
                            <div class="form-group">
                                <label for="station_id">Station <span class="text-danger">*</span></label>
                                <select id="station_id" name="station_id" class="form-select js-station-search" required data-placeholder="Search or select a station">
                                    <option value=""></option>
                                    @foreach ($stations as $station)
                                        <option value="{{ $station->id }}" @selected((string) old('station_id', $position->station_id) === (string) $station->id)>{{ $station->name }}</option>
                                    @endforeach
                                </select>
                                @error('station_id') <small class="text-danger">{{ $message }}</small> @enderror
                            </div>
                        </div>
                        <div class="col-lg-6">
                            <div class="form-group">
                                <label for="office_id">Office <span class="text-danger">*</span></label>
                                <select id="office_id" name="office_id" class="form-select" required>
                                    <option value="">Select an office</option>
                                    @foreach ($offices as $office)
                                        <option value="{{ $office->id }}" @selected((string) old('office_id', $position->office_id) === (string) $office->id)>{{ $office->name }}</option>
                                    @endforeach
                                </select>
                                @error('office_id') <small class="text-danger">{{ $message }}</small> @enderror
                            </div>
                        </div>
                        <div class="col-lg-4">
                            <div class="form-group">
                                <label for="salary_grade">Salary Grade <span class="text-danger">*</span></label>
                                <input id="salary_grade" name="salary_grade" type="text" value="{{ old('salary_grade', $position->salary_grade) }}" maxlength="50" required>
                                @error('salary_grade') <small class="text-danger">{{ $message }}</small> @enderror
                            </div>
                        </div>
                        <div class="col-lg-4">
                            <div class="form-group">
                                <label for="salary">Annual Salary</label>
                                <input id="salary" name="salary" type="number" step="0.01" min="0" value="{{ old('salary', $position->salary) }}">
                                @error('salary') <small class="text-danger">{{ $message }}</small> @enderror
                            </div>
                        </div>
                        <div class="col-12">
                            <div class="form-group">
                                <label for="eligibility">Eligibility</label>
                                <textarea id="eligibility" name="eligibility" rows="3">{{ old('eligibility', $position->eligibility) }}</textarea>
                                @error('eligibility') <small class="text-danger">{{ $message }}</small> @enderror
                            </div>
                        </div>
                        <div class="col-12">
                            <div class="form-group">
                                <label for="training">Training</label>
                                <textarea id="training" name="training" rows="3">{{ old('training', $position->training) }}</textarea>
                                @error('training') <small class="text-danger">{{ $message }}</small> @enderror
                            </div>
                        </div>
                        <div class="col-12">
                            <div class="form-group">
                                <label for="experience">Experience</label>
                                <textarea id="experience" name="experience" rows="3">{{ old('experience', $position->experience) }}</textarea>
                                @error('experience') <small class="text-danger">{{ $message }}</small> @enderror
                            </div>
                        </div>
                        <div class="col-12">
                            <div class="form-group">
                                <label for="competency">Competency</label>
                                <textarea id="competency" name="competency" rows="3">{{ old('competency', $position->competency) }}</textarea>
                                @error('competency') <small class="text-danger">{{ $message }}</small> @enderror
                            </div>
                        </div>
                        <div class="col-12">
                            <div class="form-group">
                                <label for="description">Job description <span class="text-danger">*</span></label>
                                <textarea id="description" name="description" rows="6" required>{{ old('description', $position->description) }}</textarea>
                                @error('description') <small class="text-danger">{{ $message }}</small> @enderror
                            </div>
                        </div>
                        <div class="col-12">
                            <div class="form-group">
                                <label for="qualifications">Qualifications <span class="text-danger">*</span></label>
                                <textarea id="qualifications" name="qualifications" rows="6" required>{{ old('qualifications', $position->qualifications) }}</textarea>
                                @error('qualifications') <small class="text-danger">{{ $message }}</small> @enderror
                            </div>
                        </div>
                    </div>

                    <h5 class="mb-2">Required application documents</h5>
                    <p class="dms-muted small">Tick the documents applicants must upload for this position. Mark a document as required when the application cannot be submitted without it.</p>
                    @error('documents') <div class="alert alert-danger">{{ $message }}</div> @enderror

                    <div class="table-responsive mb-3">
                        <table class="table">
                            <thead><tr><th>Include</th><th>Document</th><th>Required</th></tr></thead>
                            <tbody>
                            @foreach ($documentTypes as $type)
                                <tr>
                                    <td>
                                        <input type="checkbox" name="documents[{{ $type->id }}][include]" value="1" @checked(old('documents.'.$type->id.'.include', isset($selected[$type->id])))>
                                    </td>
                                    <td>
                                        <strong>{{ $type->name }}</strong>
                                        @if ($type->description)<div class="small dms-muted">{{ $type->description }}</div>@endif
                                    </td>
                                    <td>
                                        <input type="checkbox" name="documents[{{ $type->id }}][required]" value="1" @checked(old('documents.'.$type->id.'.required', in_array($type->id, $requiredIds, true)))>
                                    </td>
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                    </div>

                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-submit">{{ $editing ? 'Save changes' : 'Create draft' }}</button>
                        <a href="{{ $editing ? route('hr.positions.show', $position) : route('hr.positions.index') }}" class="btn btn-cancel">Cancel</a>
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
        var $station = $('#station_id');

        $station.select2({
            width: '100%',
            placeholder: $station.data('placeholder'),
            allowClear: false,
            minimumResultsForSearch: 0
        });

        $station.on('select2:open', function () {
            var search = document.querySelector('.select2-container--open .select2-search__field');
            if (search) {
                search.setAttribute('placeholder', 'Type to search stations');
                search.focus();
            }
        });

        $station.get(0).addEventListener('invalid', function (event) {
            event.preventDefault();
            $station.select2('open');
        });
    });
</script>
@endsection
