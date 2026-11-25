<!-- CSS Files -->
{{-- fontawesome css --}}
<link rel="stylesheet" href="{{ asset('assets/front/css/all.min.css') }}">
{{-- fontawesome icon picker css --}}
<link rel="stylesheet" href="{{ asset('assets/admin/css/fontawesome-iconpicker.min.css') }}">
{{-- bootstrap css --}}
<link rel="stylesheet" href="{{ asset('assets/admin/css/bootstrap.min.css') }}">
<link rel="stylesheet" href="{{ asset('assets/admin/css/dropzone.css') }}">
<link rel="stylesheet" href="{{ asset('assets/admin/css/bootstrap-tagsinput.css') }}">
<link rel="stylesheet" href="{{ asset('assets/admin/css/jquery-ui.min.css') }}">
<link rel="stylesheet" href="{{ asset('assets/admin/css/flatpickr.min.css') }}">
<link rel="stylesheet" href="{{ asset('assets/admin/css/select2.min.css') }}">
<link rel="stylesheet" href="{{ asset('assets/admin/css/choose-color.css') }}">
<link rel="stylesheet" href="{{ asset('assets/admin/css/atlantis.css') }}">
<link rel="stylesheet" href="{{ asset('assets/admin/css/tinymce-content.css') }}">

@if (request()->cookie('user-theme') == 'dark')
  <link rel="stylesheet" href="{{ asset('assets/admin/css/dark.css') }}">
@endif


@if ($dashboard_language->rtl == 1)
  <link rel="stylesheet" href="{{ asset('assets/admin/css/rtl-style.css') }}">
@endif

<link rel="stylesheet" href="{{ asset('assets/admin/css/custom.css') }}">

<style>
  .ai-field-btn, 
  [data-ai-image-open], 
  [data-ai-slider-open], 
  #aiGenerateItemSeoBtn {
    display: none !important;
  }

  /* Locked English default language dropdowns */
  select.lang-select-locked {
    pointer-events: none !important;
    background-color: #e9ecef !important;
    color: #495057 !important;
    cursor: not-allowed !important;
    opacity: 0.92;
  }

  /* Highlighted recommended image size notice shown above uploads */
  .recommended-size-highlight {
    display: flex !important;
    width: -moz-fit-content !important;
    width: fit-content !important;
    max-width: 100%;
    align-items: center;
    gap: 6px;
    padding: 6px 12px;
    margin: 4px 0 10px 0 !important;
    border-radius: 6px;
    border-left: 4px solid #f59e0b;
    background-color: #fffbeb;
    color: #b45309 !important;
    font-size: 13px !important;
    font-weight: 700 !important;
    line-height: 1.4;
    box-shadow: 0 1px 2px rgba(245, 158, 11, 0.12);
  }
  .recommended-size-highlight.d-none {
    display: none !important;
  }
</style>

@yield('styles')
