@extends('applicant.auth.frame')
@section('heading', $context === 'setup' ? 'Two-factor authentication is on' : 'New recovery codes')
@section('subheading', 'Save these recovery codes now')
@section('body')
    <div class="alert alert-warning">
        <i class="fas fa-exclamation-triangle me-1"></i>
        These codes are shown <strong>only once</strong>. Each one can be used a single time to sign in if you lose access to Google Authenticator.
        Store them somewhere safe, such as a password manager or a printout.
    </div>

    <div class="dms-recovery-codes mb-3" id="recoveryCodes">
        @foreach ($codes as $code)
            <span>{{ $code }}</span>
        @endforeach
    </div>

    <div class="d-flex gap-2 mb-3">
        <button type="button" class="btn btn-outline-primary btn-sm" id="copyCodes"><i class="fas fa-copy me-1"></i>Copy</button>
        <button type="button" class="btn btn-outline-primary btn-sm" onclick="window.print()"><i class="fas fa-print me-1"></i>Print</button>
    </div>

    <div class="form-login">
        <a href="{{ route('applicant.dashboard') }}" class="btn btn-login">I have saved my codes. Continue</a>
    </div>
@endsection
@section('script')
    <script>
        document.getElementById('copyCodes')?.addEventListener('click', function () {
            var text = Array.from(document.querySelectorAll('#recoveryCodes span')).map(function (el) { return el.textContent; }).join('\n');
            if (navigator.clipboard) { navigator.clipboard.writeText(text).then(function () { this.textContent = 'Copied'; }.bind(this)); }
        });
    </script>
@endsection
