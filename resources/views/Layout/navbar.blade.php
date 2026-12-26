@if (Auth::check() && Auth::user()->isAdmin())
    @include('Layout.navbar-admin')
@else
    @include('Layout.navbar-karyawan')
@endif
