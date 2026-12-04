<!DOCTYPE html>
<html lang="ar">

<head>
    <meta http-equiv="Content-Type" content="text/html; charset=UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge" />
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta content='width=device-width, initial-scale=1.0, shrink-to-fit=no' name='viewport' />
    <title>{{ $bs->website_title }} - {{ __('User Dashboard') }}</title>
    <link rel="icon" href="{{ !empty($userBs->favicon) ? asset('assets/front/img/user/' . $userBs->favicon) : '' }}">
    @includeif('user.partials.styles')
    @php
        $selLang = App\Models\Language::where('code', request()->input('language'))->first();
    @endphp
  
    @yield('styles')

</head>

<body @if (request()->cookie('user-theme') == 'dark') data-background-color="dark" @endif
    data-form-language="{{ @$selLang->rtl == 1 ? 'rtl' : '' }}"
    data-dashboard-language="{{ $dashboard_language->rtl == 1 ? 'rtl' : '' }}">
    <div class="wrapper">

        {{-- top navbar area start --}}
        @includeif('user.partials.top-navbar')
        {{-- top navbar area end --}}

        {{-- side navbar area start --}}
        @includeif('user.partials.side-navbar')
        {{-- side navbar area end --}}

        @include('user.partials.ai-image-modal')
        @include('user.partials.ai-content-modal')
        
        <div class="main-panel">
            <div class="content">
                <div class="page-inner">
                    @if (Auth::guard('web')->check() && (int) (Auth::guard('web')->user()->preview_template ?? 0) === 1)
                        <div class="alert alert-warning d-flex align-items-center justify-content-between mb-3 border-left border-warning shadow-sm" role="alert" style="border-left-width: 4px !important;">
                            <div>
                                <i class="fas fa-lock mr-2"></i>
                                <strong>{{ __('Demo Template Preview (Read-Only):') }}</strong>
                                {{ __('Creating, editing, updating, and deleting items or settings are disabled on demo template accounts.') }}
                            </div>
                        </div>
                    @endif
                    @includeIf('user.partials.pending-payment-banner')
                    @yield('content')
                </div>
            </div>
            @includeif('user.partials.footer')
        </div>
    </div>

    @includeif('user.partials.scripts')

    {{-- Loader --}}
    <div class="request-loader">
        <img src="{{ asset('assets/admin/img/loader.gif') }}" alt="">
    </div>
    {{-- Loader --}}
</body>

</html>
