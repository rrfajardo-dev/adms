@extends('layouts.master')
@php($editing = $station->exists)
@section('title', $editing ? 'Edit Station' : 'New Station')
@section('content')
<div class="page-wrapper">
    <div class="content">
        <div class="page-header">
            <div class="page-title">
                <h4>{{ $editing ? 'Edit Station' : 'New Station' }}</h4>
                <h6>{{ $editing ? 'Update the station name used on job positions' : 'Add a station that can be selected on job positions' }}</h6>
            </div>
            <div class="page-btn">
                <a href="{{ route('hr.stations.index') }}" class="btn btn-cancel">Back</a>
            </div>
        </div>

        <div class="card">
            <div class="card-body">
                @if ($errors->any())
                    <div class="alert alert-danger" role="alert">
                        <ul class="mb-0">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
                    </div>
                @endif

                <form method="POST" action="{{ $editing ? route('hr.stations.update', $station) : route('hr.stations.store') }}">
                    @csrf
                    @if ($editing) @method('PUT') @endif

                    <div class="form-group">
                        <label for="name">Station name <span class="text-danger">*</span></label>
                        <input id="name" name="name" type="text" value="{{ old('name', $station->name) }}" maxlength="255" required>
                        @error('name') <small class="text-danger">{{ $message }}</small> @enderror
                    </div>

                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-submit">{{ $editing ? 'Save changes' : 'Add station' }}</button>
                        <a href="{{ route('hr.stations.index') }}" class="btn btn-cancel">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
