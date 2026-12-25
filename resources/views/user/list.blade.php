@extends('layouts.master')

@section('content')
    <div class="page-wrapper">
        <div class="content">
            <div class="page-header">
                <div class="page-title">
                    <h4>User List</h4>
                    <h6>Manage your users</h6>
                </div>
                <div class="page-btn">
                    <a href="{{ route('user/new') }}" class="btn btn-added">
                        <img src="{{ asset('assets/img/icons/plus.svg') }}" alt="img" class="me-2">Add User
                    </a>
                </div>
            </div>

            <div class="card">
                <div class="card-body">
                    <div class="table-top">
                        <div class="search-set">
                            <div class="search-input">
                                <a class="btn btn-searchset">
                                    <img src="{{ asset('assets/img/icons/search-white.svg') }}" alt="img">
                                </a>
                            </div>
                        </div>
                    </div>

                    <div class="table-responsive">
                        <table class="table datanew">
                            <thead>
                                <tr>
                                    <th>Rank</th>
                                    <th>Name</th>
                                    <th>Office</th>
                                    <th>Email</th>
                                    <th>Status</th>
                                    <th class="text-end">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($users as $user)
                                    <tr>
                                        <!-- <td>{{ $user->rank_code ?: '—' }}</td> -->
                                        <td data-order="{{ $user->rank_id ?? 0 }}">{{ $user->rank_code ?: '—' }}</td>
                                        <td><a href="{{ route('user/show', $user) }}">{{ $user->name }}</a></td>
                                        <td>{{ $user->office?->code ?: '—' }}</td>
                                        <td><a href="mailto:{{ $user->email }}">{{ $user->email }}</a></td>
                                        <td>
                                            @if (strtolower((string) $user->status) === 'active')
                                                <span class="badges bg-lightgreen">Active</span>
                                            @else
                                                <span class="badges bg-lightred">{{ $user->status ?: 'Inactive' }}</span>
                                            @endif
                                        </td>
                                        <td class="text-end text-nowrap">
                                            <a class="me-3" href="{{ route('user/show', $user) }}" title="View">
                                                <img src="{{ asset('assets/img/icons/eye.svg') }}" alt="view">
                                            </a>
                                            <a class="me-3" href="{{ route('user/edit', $user) }}" title="Edit">
                                                <img src="{{ asset('assets/img/icons/edit.svg') }}" alt="edit">
                                            </a>
                                            @if (auth()->id() !== $user->id)
                                                <form method="POST" action="{{ route('user/destroy', $user) }}" class="d-inline"
                                                    onsubmit="return confirm(@js('Delete user ' . $user->name . '?'));">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="btn p-0 border-0 bg-transparent" title="Delete">
                                                        <img src="{{ asset('assets/img/icons/delete.svg') }}" alt="delete">
                                                    </button>
                                                </form>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
