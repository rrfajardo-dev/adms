@php
    $hasFlash = session('success') || session('error') || session('info') || session('warning') || session('status');
@endphp
@if ($hasFlash)
    <div id="dms-flash" class="dms-flash">
        @foreach (['success' => 'alert-success', 'error' => 'alert-danger', 'info' => 'alert-info', 'warning' => 'alert-warning', 'status' => 'alert-success'] as $key => $class)
            @if (session($key))
                <div class="alert {{ $class }} alert-dismissible fade show" role="alert">
                    {{ session($key) }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            @endif
        @endforeach
    </div>
@endif
