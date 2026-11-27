@extends('admin.layout')

@section('styles')
<style>
  #addUserModal .modal-content {
    border: none;
    border-radius: 18px;
    overflow: hidden;
    box-shadow: 0 25px 50px -12px rgba(15, 23, 42, 0.28);
  }
  #addUserModal .add-user-modal-header {
    background: linear-gradient(135deg, #0f172a 0%, #1e293b 60%, #312e81 100%);
    color: #ffffff;
    padding: 1.35rem 1.75rem;
    border-bottom: none;
  }
  #addUserModal .add-user-modal-header .close {
    color: #cbd5e1;
    opacity: 0.9;
    text-shadow: none;
    font-size: 1.5rem;
  }
  #addUserModal .add-user-modal-header .close:hover {
    color: #ffffff;
  }
  #addUserModal .modal-section-card {
    background: #f8fafc;
    border: 1px solid #e2e8f0;
    border-radius: 14px;
    padding: 1.15rem 1.25rem;
    margin-bottom: 1.1rem;
  }
  #addUserModal .modal-section-title {
    font-size: 0.78rem;
    font-weight: 800;
    text-transform: uppercase;
    letter-spacing: 0.06em;
    color: #4f46e5;
    margin-bottom: 0.9rem;
    display: flex;
    align-items: center;
    gap: 8px;
  }
  #addUserModal label {
    font-size: 0.82rem;
    font-weight: 700;
    color: #1e293b;
    margin-bottom: 0.35rem;
  }
  #addUserModal .form-control {
    border-radius: 10px;
    border: 1px solid #cbd5e1;
    background-color: #ffffff !important;
    color: #0f172a;
    font-size: 0.88rem;
    height: 42px;
    transition: border-color 0.2s, box-shadow 0.2s;
  }
  #addUserModal .form-control:focus {
    border-color: #6366f1;
    box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.14);
  }
  #addUserModal .input-group-text-domain {
    background: #eef2ff;
    color: #4338ca;
    border: 1px solid #cbd5e1;
    border-left: none;
    border-radius: 0 10px 10px 0;
    font-size: 0.8rem;
    font-weight: 700;
    padding: 0 12px;
    display: flex;
    align-items: center;
  }
  #addUserModal .avail-feedback {
    font-size: 0.76rem;
    font-weight: 600;
    margin-top: 4px;
    min-height: 18px;
  }
  #addUserModal .theme-grid {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 10px;
    width: 100%;
    overflow: visible;
  }
  @media (max-width: 767px) {
    #addUserModal .theme-grid {
      grid-template-columns: repeat(2, minmax(0, 1fr));
    }
  }
  @media (max-width: 480px) {
    #addUserModal .theme-grid {
      grid-template-columns: 1fr;
    }
  }
  #addUserModal .theme-option-card {
    background: #ffffff;
    border: 1.5px solid #e2e8f0;
    border-radius: 12px;
    padding: 10px 26px 10px 10px;
    cursor: pointer;
    transition: all 0.18s ease;
    position: relative;
    display: flex;
    align-items: center;
    gap: 10px;
    min-width: 0;
  }
  #addUserModal .theme-option-card:hover {
    border-color: #a5b4fc;
    transform: translateY(-1px);
    box-shadow: 0 4px 12px rgba(79, 70, 229, 0.08);
  }
  #addUserModal .theme-option-card.active {
    border-color: #4f46e5;
    background: #eef2ff;
    box-shadow: 0 4px 14px rgba(79, 70, 229, 0.14);
  }
  #addUserModal .theme-option-check {
    position: absolute;
    top: 8px;
    right: 8px;
    font-size: 0.82rem;
    color: #4f46e5;
    opacity: 0;
    transition: opacity 0.15s ease;
  }
  #addUserModal .theme-option-card.active .theme-option-check {
    opacity: 1;
  }
  #addUserModal .theme-option-icon {
    width: 34px;
    height: 34px;
    border-radius: 9px;
    background: #f1f5f9;
    color: #4f46e5;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 0.95rem;
    flex-shrink: 0;
  }
  #addUserModal .theme-option-card.active .theme-option-icon {
    background: #4f46e5;
    color: #ffffff;
  }
  #addUserModal .theme-option-text {
    min-width: 0;
    flex: 1;
  }
  #addUserModal .theme-option-name {
    font-size: 0.79rem;
    font-weight: 700;
    color: #0f172a;
    line-height: 1.25;
    word-break: break-word;
  }
  #addUserModal .theme-option-slug {
    font-size: 0.68rem;
    color: #64748b;
    font-weight: 600;
    margin-top: 2px;
  }
  #addUserModal .pw-toggle-btn {
    position: absolute;
    right: 10px;
    top: 50%;
    transform: translateY(-50%);
    border: none;
    background: transparent;
    color: #64748b;
    cursor: pointer;
    padding: 4px 6px;
  }
  body[data-background-color="dark"] #addUserModal .modal-content {
    background: #1a2035;
    color: #e2e8f0;
  }
  body[data-background-color="dark"] #addUserModal .form-control {
    background-color: #161d30 !important;
    border-color: #2f3b5c;
    color: #f8fafc;
  }
  body[data-background-color="dark"] #addUserModal .modal-section-card {
    background: #202940;
    border-color: #2f3b5c;
  }
  body[data-background-color="dark"] #addUserModal label {
    color: #e2e8f0;
  }
  body[data-background-color="dark"] #addUserModal .theme-option-card {
    background: #161d30;
    border-color: #2f3b5c;
  }
  body[data-background-color="dark"] #addUserModal .theme-option-card.active {
    background: #282f55;
    border-color: #818cf8;
  }
  body[data-background-color="dark"] #addUserModal .theme-option-name {
    color: #f8fafc;
  }
</style>
@endsection

@section('content')
  <div class="page-header">
    <h4 class="page-title">
      {{ __('Registered Users') }}
    </h4>
    <ul class="breadcrumbs">
      <li class="nav-home">
        <a href="{{ route('admin.dashboard') }}">
          <i class="fas fa-home"></i>
        </a>
      </li>
      <li class="separator">
        <i class="fas fa-chevron-right"></i>
      </li>
      <li class="nav-item">
        <a href="#">{{ __('Users Management') }}</a>
      </li>
      <li class="separator">
        <i class="fas fa-chevron-right"></i>
      </li>
      <li class="nav-item">
        <a href="#">{{ __('Registered Users') }}</a>
      </li>
    </ul>
  </div>

  <div class="row">
    <div class="col-md-12">

      {{-- Tab Navigation (Matching Reference Image 2) --}}
      <div class="d-flex align-items-center gap-3 mb-4">
        <a class="btn {{ request()->input('active_tab') !== 'verified' ? 'btn-primary-purple' : 'btn-light text-muted' }} px-4 py-2"
          id="registered-tab" href="{{ route('admin.register.user') }}" style="border-radius: 12px; font-weight: 700;">
          <i class="fas fa-users mr-2"></i> {{ __('Registered Customers') }}
          @if(isset($users) && method_exists($users, 'total'))
            <span class="badge badge-light text-primary ml-2 px-2 py-1" style="border-radius: 20px;">{{ $users->total() }}</span>
          @endif
        </a>

        <a class="btn {{ request()->input('active_tab') === 'verified' ? 'btn-primary-purple' : 'btn-light text-muted' }} px-4 py-2"
          id="verified-tab" href="{{ route('admin.register.user', ['active_tab' => 'verified', 'lead_filter' => request()->input('lead_filter', 'all')]) }}" style="border-radius: 12px; font-weight: 700;">
          <i class="fas fa-phone-square-alt mr-2"></i> {{ __('Verified Users') }}
          @php
            try { $leadCount = \App\Models\VerifiedPhoneLead::count(); } catch(\Exception $e) { $leadCount = 0; }
          @endphp
          @if($leadCount > 0)
            <span class="badge badge-success ml-2 px-2 py-1" style="border-radius: 20px;">{{ $leadCount }}</span>
          @endif
        </a>
      </div>

      {{-- ============================================================= --}}
      {{-- TAB 1 : Registered Customers --}}
      {{-- ============================================================= --}}
      @if(request()->input('active_tab') !== 'verified')
      <div class="card">
        <div class="card-header d-flex flex-column flex-lg-row align-items-lg-center justify-content-between gap-3">
          <div class="card-title m-0">
            {{ __('Registered Users') }}
            @if(isset($users) && method_exists($users, 'total'))
              <span class="badge badge-pill badge-primary font-weight-bold ml-2 px-3 py-1" style="border-radius: 20px; font-size: 0.78rem;">{{ $users->total() }} {{ __('Clients Total') }}</span>
            @endif
          </div>
          <div class="d-flex align-items-center gap-3">
            <button class="btn btn-danger btn-sm d-none bulk-delete"
              data-href="{{ route('register.user.bulk.delete') }}"><i class="flaticon-interface-5"></i>
              {{ __('Delete') }}</button>
            <form action="{{ url()->full() }}" class="m-0">
              <input type="text" name="term" class="form-control" value="{{ request()->input('term') }}"
                placeholder="{{ __('Search by Username / Email') }}" style="min-width: 260px;">
            </form>
            <a href="{{ route('admin.restore_ecom_grocery') }}" class="btn btn-sm btn-outline-success m-0 font-weight-bold" onclick="return confirm('Restore and activate Ecom Grocery demo theme?');" title="Restore Ecom Grocery Demo Theme">
              <i class="fas fa-undo mr-1"></i> {{ __('Restore Ecom Grocery') }}
            </a>
            <button class="btn-primary-purple m-0" data-toggle="modal" data-target="#addUserModal">
              <i class="fas fa-plus"></i> {{ __('Add User') }}
            </button>
          </div>
        </div>

        <div class="card-body">
          <div class="row">
            <div class="col-lg-12">
              @if (count($users) == 0)
                <h3 class="text-center py-4 text-muted">{{ __('NO USER FOUND') }}</h3>
              @else
                <div class="table-responsive">
                  <table class="table table-striped align-middle">
                    <thead>
                      <tr>
                        <th scope="col" style="width: 40px;">
                          <input type="checkbox" class="bulk-check" data-val="all">
                        </th>
                        <th scope="col">{{ __('Shop Name') }}</th>
                        <th scope="col">{{ __('Username') }}</th>
                        <th scope="col">{{ __('Email') }}</th>
                        <th scope="col">{{ __('Package Plan') }}</th>
                        <th scope="col">{{ __('Preview Template') }}</th>
                        <th scope="col">{{ __('WhatsApp') }}</th>
                        <th scope="col">{{ __('Account') }}</th>
                        <th scope="col" class="text-right">{{ __('Action') }}</th>
                      </tr>
                    </thead>
                    <tbody>
                      @foreach ($users as $key => $user)
                        @php
                            $uInitials = strtoupper(substr($user->username, 0, 2));
                            $avatarClasses = ['a-purple', 'a-orange', 'a-green', 'a-blue'];
                            $avatarClass = $avatarClasses[$key % 4];
                        @endphp
                        <tr>
                          <td>
                            @if ($user->preview_template != 1)
                              <input type="checkbox" class="bulk-check" data-val="{{ $user->id }}">
                            @else
                              <span class="badge badge-light text-muted px-2 py-1" style="font-size: 0.72rem; border-radius: 4px;" title="{{ __('Demo Theme Store (Protected)') }}">
                                <i class="fas fa-shield-alt text-success mr-1"></i>Demo
                              </span>
                            @endif
                          </td>
                          <td>
                            <span class="font-weight-bold text-dark">{{ $user->shop_name ?? '-' }}</span>
                          </td>
                          <td>
                            <div class="d-flex align-items-center">
                              <span class="user-avatar-initials {{ $avatarClass }}">
                                {{ $uInitials }}
                              </span>
                              <span class="font-weight-bold">{{ $user->username }}</span>
                            </div>
                          </td>
                          <td>{{ $user->email }}</td>
                          @php
                            $currMemb = \App\Http\Helpers\UserPermissionHelper::currMembOrPending($user->id);
                            $userPackage = $currMemb ? \App\Models\Package::find($currMemb->package_id) : null;
                          @endphp
                          <td>
                            @if (!empty($userPackage))
                              <span class="badge badge-primary px-2 py-1 font-weight-bold" style="background-color: #2563eb; color: #fff; font-size: 11px; border-radius: 4px; display: inline-flex; align-items: center; gap: 4px;">
                                <i class="fas fa-crown" style="font-size: 9px;"></i> {{ $userPackage->title }}
                              </span>
                              @if (!empty($currMemb->payment_method))
                                <br>
                                <span class="badge badge-info px-2 py-1 mt-1 font-weight-bold" style="background-color: #0284c7; color: #fff; font-size: 10px; border-radius: 4px;">
                                  {{ ucfirst($currMemb->payment_method) }}
                                </span>
                              @endif
                            @else
                              <span class="badge badge-secondary px-2 py-1" style="font-size: 11px; border-radius: 4px;">{{ __('No Plan') }}</span>
                            @endif
                          </td>

                          <td>
                            <div class="d-inline-block">
                              <select data-user_id="{{ $user->id }}"
                                class="template-select form-control form-control-sm {{ $user->preview_template == 1 ? 'status-pill-active' : 'status-pill-deactive' }}"
                                name="preview_template" style="height:32px;">
                                <option value="1" {{ $user->preview_template == 1 ? 'selected' : '' }}>{{ __('Yes') }}</option>
                                <option value="0" {{ $user->preview_template == 0 ? 'selected' : '' }}>{{ __('No') }}</option>
                              </select>
                            </div>
                            @if ($user->preview_template == 1)
                              <button type="button" class="btn btn-primary btn-sm ml-1" data-toggle="modal"
                                data-target="#templateImgModal{{ $user->id }}">{{ __('Edit') }}</button>
                            @endif
                          </td>

                          @includeIf('admin.register_user.template-modal')
                          @includeIf('admin.register_user.template-image-modal')

                          <td>
                            <form id="whatsappForm{{ $user->id }}" class="d-inline-block"
                              action="{{ route('register.user.whatsapp') }}" method="post">
                              @csrf
                              <select
                                class="form-control form-control-sm {{ $user->whatsapp_status == 1 ? 'status-pill-active' : 'status-pill-deactive' }}"
                                name="whatsapp_status"
                                onchange="document.getElementById('whatsappForm{{ $user->id }}').submit();" style="height:32px;">
                                <option value="1" {{ $user->whatsapp_status == 1 ? 'selected' : '' }}>{{ __('Enable') }}</option>
                                <option value="0" {{ $user->whatsapp_status == 0 ? 'selected' : '' }}>{{ __('Disable') }}</option>
                              </select>
                              <input type="hidden" name="user_id" value="{{ $user->id }}">
                            </form>
                          </td>

                          <td>
                            <form id="statusForm{{ $user->id }}" class="d-inline-block"
                              action="{{ route('register.user.ban') }}" method="post">
                              @csrf
                              <select
                                class="form-control form-control-sm {{ $user->status == 1 ? 'status-pill-active' : 'status-pill-deactive' }}"
                                name="status"
                                onchange="document.getElementById('statusForm{{ $user->id }}').submit();" style="height:32px;">
                                <option value="1" {{ $user->status == 1 ? 'selected' : '' }}>{{ __('Active') }}</option>
                                <option value="0" {{ $user->status == 0 ? 'selected' : '' }}>{{ __('Deactive') }}</option>
                              </select>
                              <input type="hidden" name="user_id" value="{{ $user->id }}">
                            </form>
                          </td>
                          <td class="text-right">
                            <div class="dropdown d-inline-block">
                              <button class="btn btn-primary-purple btn-sm dropdown-toggle" type="button"
                                id="dropdownMenuButton" data-toggle="dropdown" aria-haspopup="true"
                                aria-expanded="false" style="padding: 0.35rem 0.85rem; font-size: 0.8rem;">
                                {{ __('Actions') }}
                              </button>
                              <div class="dropdown-menu dropdown-menu-right" aria-labelledby="dropdownMenuButton">
                                <a class="dropdown-item" href="{{ route('register.user.view', $user->id) }}"><i class="fas fa-info-circle mr-2"></i>{{ __('Details') }}</a>
                                <a class="dropdown-item" href="{{ route('register.user.changePass', $user->id) }}"><i class="fas fa-key mr-2"></i>{{ __('Change Password') }}</a>
                                @if ($user->preview_template != 1)
                                  <form class="deleteform d-block" action="{{ route('register.user.delete') }}" method="post">
                                    @csrf
                                    <input type="hidden" name="user_id" value="{{ $user->id }}">
                                    <button type="submit" class="dropdown-item text-danger">
                                      <i class="fas fa-trash mr-2"></i>{{ __('Delete') }}
                                    </button>
                                  </form>
                                @endif
                                <a target="_blank" class="dropdown-item" href="{{ route('register.user.secret_login', $user->id) }}"><i class="fas fa-sign-in-alt mr-2"></i>{{ __('Secret Login') }}</a>
                              </div>
                            </div>
                          </td>
                        </tr>
                      @endforeach
                    </tbody>
                  </table>
                </div>
              @endif
            </div>
          </div>
        </div>
        <div class="card-footer">
          <div class="row">
            <div class="d-inline-block mx-auto">
              {{ $users->appends(['term' => request()->input('term')])->links() }}
            </div>
          </div>
        </div>
      </div>
      @endif

      {{-- ============================================================= --}}
      {{-- TAB 2 : Verified Users --}}
      {{-- ============================================================= --}}
      @if(request()->input('active_tab') === 'verified')
      <div class="card">
        <div class="card-header d-flex flex-column flex-lg-row align-items-lg-center justify-content-between gap-3">
          <div class="card-title m-0">
            <i class="fas fa-phone-square-alt mr-2 text-info"></i>
            {{ __('Verified Users') }}
            <small class="text-muted ml-2">{{ __('Users who requested OTP during registration') }}</small>
          </div>
          <div class="d-flex align-items-center gap-3">
            <form action="{{ route('admin.register.user') }}" method="GET" class="d-flex align-items-center gap-2 m-0">
              <input type="hidden" name="active_tab" value="verified">
              <select name="lead_filter" class="form-control form-control-sm" onchange="this.form.submit()" style="min-width:170px;">
                <option value="all" {{ $leadFilter === 'all' ? 'selected' : '' }}>{{ __('All Verified Users') }}</option>
                <option value="purchased" {{ $leadFilter === 'purchased' ? 'selected' : '' }}>{{ __('Purchased Plan') }}</option>
                <option value="not_purchased" {{ $leadFilter === 'not_purchased' ? 'selected' : '' }}>{{ __('Not Purchased') }}</option>
              </select>
            </form>
          </div>
        </div>
        <div class="card-body">
          @php
            $tableReady = true;
            try { \App\Models\VerifiedPhoneLead::first(); } catch(\Exception $e) { $tableReady = false; }
          @endphp
          @if(!$tableReady)
            <div class="alert alert-warning">
              <i class="fas fa-exclamation-triangle mr-1"></i>
              {{ __('The verified_phone_leads table does not exist yet.') }}
            </div>
          @elseif($verifiedLeads->total() === 0)
            <h3 class="text-center text-muted py-4">
              <i class="fas fa-phone-slash d-block mb-2" style="font-size:48px;"></i>
              {{ __('No verified phone leads found') }}
            </h3>
          @else
            <div class="table-responsive">
              <table class="table table-striped align-middle">
                <thead>
                  <tr>
                    <th>#</th>
                    <th>{{ __('Name') }}</th>
                    <th>{{ __('Phone Number') }}</th>
                    <th>{{ __('Country Code') }}</th>
                    <th>{{ __('Plan Status') }}</th>
                    <th>{{ __('OTP Sent At') }}</th>
                    <th class="text-right">{{ __('Action') }}</th>
                  </tr>
                </thead>
                <tbody>
                  @foreach($verifiedLeads as $lead)
                  <tr id="lead-row-{{ $lead->id }}">
                    <td>{{ $lead->id }}</td>
                    <td>{{ $lead->name ?: '-' }}</td>
                    <td><strong>{{ $lead->phone }}</strong></td>
                    <td>{{ $lead->country_code ?: '-' }}</td>
                    <td id="lead-status-cell-{{ $lead->id }}">
                      @if($lead->purchased)
                        <span class="status-pill-active"><i class="fas fa-check mr-1"></i>{{ __('Purchased') }}</span>
                      @else
                        <span class="status-pill-deactive"><i class="fas fa-clock mr-1"></i>{{ __('Not Purchased') }}</span>
                      @endif
                    </td>
                    <td>{{ $lead->otp_sent_at ? \Carbon\Carbon::parse($lead->otp_sent_at, 'UTC')->setTimezone(config('app.timezone', 'Asia/Kolkata'))->format('d M Y, h:i A') : '-' }}</td>
                    <td class="text-right">
                      <button class="btn-action-square b-edit view-lead-btn" 
                              data-id="{{ $lead->id }}"
                              data-name="{{ $lead->name }}"
                              data-phone="{{ $lead->phone }}"
                              data-country_code="{{ $lead->country_code }}"
                              data-email="{{ $lead->email }}"
                              data-purchased="{{ $lead->purchased ? 1 : 0 }}"
                              data-status="{{ $lead->status ?: 'Not Purchased' }}"
                              data-status_date="{{ $lead->status_date ? \Carbon\Carbon::parse($lead->status_date, 'UTC')->setTimezone(config('app.timezone', 'Asia/Kolkata'))->format('Y-m-d\TH:i') : '' }}"
                              data-otp_sent_at="{{ $lead->otp_sent_at ? \Carbon\Carbon::parse($lead->otp_sent_at, 'UTC')->setTimezone(config('app.timezone', 'Asia/Kolkata'))->format('d M Y, h:i A') : '-' }}"
                              data-toggle="modal" 
                              data-target="#viewLeadModal">
                        <i class="fas fa-eye"></i>
                      </button>
                    </td>
                  </tr>
                  @endforeach
                </tbody>
              </table>
            </div>
          @endif
        </div>
        @if(isset($verifiedLeads) && $verifiedLeads->total() > 0)
        <div class="card-footer">
          <div class="row">
            <div class="d-inline-block mx-auto">
              {{ $verifiedLeads->appends(['active_tab' => 'verified', 'lead_filter' => $leadFilter])->links() }}
            </div>
          </div>
        </div>
        @endif
      </div>
      @endif

    </div>
  </div>

  {{-- Add User Modal --}}
  <div class="modal fade" id="addUserModal" tabindex="-1" role="dialog" aria-labelledby="addUserModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable" role="document">
      <div class="modal-content">
        <div class="modal-header add-user-modal-header align-items-center">
          <div>
            <h5 class="modal-title font-weight-bold mb-1" id="addUserModalLabel" style="font-size: 1.15rem;">
              <i class="fas fa-store mr-2 text-warning"></i>{{ __('Launch New Merchant Store') }}
            </h5>
            <p class="mb-0" style="font-size: 0.8rem; color: #cbd5e1;">{{ __('Create a merchant account, assign theme design, and activate their subscription.') }}</p>
          </div>
          <button type="button" class="close" data-dismiss="modal" aria-label="Close">
            <span aria-hidden="true">&times;</span>
          </button>
        </div>
        <div class="modal-body p-4">
          <form id="ajaxForm" class="modal-form" action="{{ route('register.user.store') }}" method="POST" autocomplete="off">
            @csrf
            {{-- Hidden decoy inputs to block Chrome password-manager autofill --}}
            <input type="text" name="fake_usernameremembered" style="display:none" tabindex="-1" autocomplete="username">
            <input type="password" name="fake_passwordremembered" style="display:none" tabindex="-1" autocomplete="current-password">

            {{-- Section 1: Store & Account Identity --}}
            <div class="modal-section-card">
              <div class="modal-section-title">
                <i class="fas fa-id-card"></i> {{ __('Store & Account Identity') }}
              </div>
              <div class="row">
                <div class="col-md-6">
                  <div class="form-group px-0 pt-0">
                    <label for="add_username">{{ __('Subdomain / Username') }} <span class="text-danger">*</span></label>
                    <div class="input-group">
                      <input type="text" id="add_username" class="form-control check-unique-field" data-field="username" name="username"
                        autocomplete="off" readonly onfocus="this.removeAttribute('readonly');"
                        placeholder="{{ __('e.g. mybrand') }}" style="border-radius: 10px 0 0 10px;">
                      <span class="input-group-text-domain">.{{ env('WEBSITE_HOST', 'launchshop.in') }}</span>
                    </div>
                    <div id="avail_username" class="avail-feedback"></div>
                    <p id="errusername" class="mb-0 text-danger em"></p>
                  </div>
                </div>
                <div class="col-md-6">
                  <div class="form-group px-0 pt-0">
                    <label for="add_shop_name">{{ __('Shop Name') }} <span class="text-danger">*</span></label>
                    <input type="text" id="add_shop_name" class="form-control check-unique-field" data-field="shop_name" name="shop_name"
                      autocomplete="off" placeholder="{{ __('e.g. Urban Threads') }}">
                    <div id="avail_shop_name" class="avail-feedback"></div>
                    <p id="errshop_name" class="mb-0 text-danger em"></p>
                  </div>
                </div>
                <div class="col-md-6">
                  <div class="form-group px-0 pb-0">
                    <label for="add_email">{{ __('Email Address') }} <span class="text-danger">*</span></label>
                    <input type="email" id="add_email" class="form-control check-unique-field" data-field="email" name="email"
                      autocomplete="off" readonly onfocus="this.removeAttribute('readonly');"
                      placeholder="{{ __('merchant@example.com') }}">
                    <div id="avail_email" class="avail-feedback"></div>
                    <p id="erremail" class="mb-0 text-danger em"></p>
                  </div>
                </div>
                <div class="col-md-6">
                  <div class="form-group px-0 pb-0">
                    <label for="add_phone">{{ __('Phone Number') }}</label>
                    <input type="text" id="add_phone" class="form-control" name="phone" autocomplete="off"
                      placeholder="{{ __('Enter WhatsApp / phone number') }}">
                    <p id="errphone" class="mb-0 text-danger em"></p>
                  </div>
                </div>
              </div>
            </div>

            {{-- Section 2: Theme Selection --}}
            <div class="modal-section-card">
              <div class="d-flex justify-content-between align-items-center mb-2">
                <div class="modal-section-title mb-0">
                  <i class="fas fa-palette"></i> {{ __('Theme Selection') }} <span class="text-danger">*</span>
                </div>
                <span class="badge badge-primary px-2 py-1" style="border-radius: 20px; font-size: 0.72rem;">
                  {{ count($themes ?? []) }} {{ __('Themes Available') }}
                </span>
              </div>
              @php $firstThemeVal = !empty($themes) ? $themes[0]['value'] : 'vegetables|ecomgrocery'; @endphp
              <input type="hidden" id="add_theme" name="theme" value="{{ $firstThemeVal }}">
              <div class="theme-grid" id="addThemeGrid">
                @foreach(($themes ?? []) as $tIdx => $themeChoice)
                  <div class="theme-option-card {{ $tIdx === 0 ? 'active' : '' }}" data-theme-value="{{ $themeChoice['value'] }}">
                    <i class="fas fa-check-circle theme-option-check"></i>
                    <div class="theme-option-icon">
                      <i class="{{ $themeChoice['icon'] }}"></i>
                    </div>
                    <div class="theme-option-text">
                      <div class="theme-option-name">{{ $themeChoice['label'] }}</div>
                      <div class="theme-option-slug">{{ $themeChoice['theme'] }}</div>
                    </div>
                  </div>
                @endforeach
              </div>
              <p id="errtheme" class="mb-0 text-danger em mt-2"></p>
            </div>

            {{-- Section 3: Package, Gateway & Visibility --}}
            <div class="modal-section-card">
              <div class="modal-section-title">
                <i class="fas fa-crown"></i> {{ __('Subscription Plan & Visibility') }}
              </div>
              <div class="row">
                <div class="col-md-4">
                  <div class="form-group px-0 py-0">
                    <label for="add_package_id">{{ __('Package') }} <span class="text-danger">*</span></label>
                    <select id="add_package_id" class="form-control" name="package_id">
                      <option value="" selected disabled>{{ __('Select a Package') }}</option>
                      @foreach($packages as $package)
                        <option value="{{ $package->id }}">{{ $package->title }} ({{ $package->term }})</option>
                      @endforeach
                    </select>
                    <p id="errpackage_id" class="mb-0 text-danger em"></p>
                  </div>
                </div>
                <div class="col-md-4">
                  <div class="form-group px-0 py-0">
                    <label for="add_payment_gateway">{{ __('Payment Gateway') }} <span class="text-danger">*</span></label>
                    <select id="add_payment_gateway" class="form-control" name="payment_gateway">
                      <option value="" selected disabled>{{ __('Select a Gateway') }}</option>
                      @foreach($gateways as $gateway)
                        <option value="{{ $gateway->name }}" {{ strtolower((string) ($gateway->keyword ?? $gateway->name)) === 'razorpay' ? 'selected' : '' }}>{{ $gateway->name }}</option>
                      @endforeach
                    </select>
                    <p id="errpayment_gateway" class="mb-0 text-danger em"></p>
                  </div>
                </div>
                <div class="col-md-4">
                  <div class="form-group px-0 py-0">
                    <label for="add_online_status">{{ __('Publicly Hidden') }} <span class="text-danger">*</span></label>
                    <select id="add_online_status" class="form-control" name="online_status">
                      <option value="1" selected>{{ __('No (Visible)') }}</option>
                      <option value="0">{{ __('Yes (Hidden)') }}</option>
                    </select>
                    <p id="erronline_status" class="mb-0 text-danger em"></p>
                  </div>
                </div>
              </div>
            </div>

            {{-- Section 4: Security Credentials --}}
            <div class="modal-section-card mb-0">
              <div class="modal-section-title">
                <i class="fas fa-lock"></i> {{ __('Login Credentials') }}
              </div>
              <div class="row">
                <div class="col-md-6">
                  <div class="form-group px-0 py-0">
                    <label for="add_password">{{ __('Password') }} <span class="text-danger">*</span></label>
                    <div class="position-relative">
                      <input type="password" id="add_password" class="form-control pr-5" name="password"
                        autocomplete="new-password" readonly onfocus="this.removeAttribute('readonly');"
                        placeholder="{{ __('Min. 6 characters') }}">
                      <button type="button" class="pw-toggle-btn" data-target="#add_password" tabindex="-1"><i class="fas fa-eye"></i></button>
                    </div>
                    <p id="errpassword" class="mb-0 text-danger em"></p>
                  </div>
                </div>
                <div class="col-md-6">
                  <div class="form-group px-0 py-0">
                    <label for="add_password_confirmation">{{ __('Confirm Password') }} <span class="text-danger">*</span></label>
                    <div class="position-relative">
                      <input type="password" id="add_password_confirmation" class="form-control pr-5" name="password_confirmation"
                        autocomplete="new-password" readonly onfocus="this.removeAttribute('readonly');"
                        placeholder="{{ __('Re-enter password') }}">
                      <button type="button" class="pw-toggle-btn" data-target="#add_password_confirmation" tabindex="-1"><i class="fas fa-eye"></i></button>
                    </div>
                    <p id="errpassword_confirmation" class="mb-0 text-danger em"></p>
                  </div>
                </div>
              </div>
            </div>
          </form>
        </div>
        <div class="modal-footer px-4 py-3" style="background: #f8fafc; border-top: 1px solid #e2e8f0;">
          <button type="button" class="btn btn-light px-4 font-weight-bold" data-dismiss="modal" style="border-radius: 10px;">{{ __('Cancel') }}</button>
          <button id="submitBtn" type="button" class="btn-primary-purple px-4 py-2 font-weight-bold">
            <i class="fas fa-rocket mr-1"></i> {{ __('Create & Launch Store') }}
          </button>
        </div>
      </div>
    </div>
  </div>
@endsection

@section('scripts')
<script>
  (function($) {
    "use strict";

    const availUrl = "{{ route('register.user.check_availability') }}";
    const dupState = { username: false, shop_name: false, email: false };
    const timers = {};

    function updateSubmitLock() {
      const hasDup = dupState.username || dupState.shop_name || dupState.email;
      $('#submitBtn').prop('disabled', hasDup);
    }

    // Theme Selection Card Click
    $(document).on('click', '#addThemeGrid .theme-option-card', function() {
      $('#addThemeGrid .theme-option-card').removeClass('active');
      $(this).addClass('active');
      $('#add_theme').val($(this).data('theme-value'));
      $('#errtheme').text('');
    });

    // Password Eye Toggle
    $(document).on('click', '#addUserModal .pw-toggle-btn', function() {
      const $inp = $($(this).data('target'));
      const isPw = $inp.attr('type') === 'password';
      $inp.attr('type', isPw ? 'text' : 'password');
      $(this).find('i').toggleClass('fa-eye fa-eye-slash');
    });

    // Normalize subdomain characters + live availability check
    $(document).on('input', '#addUserModal .check-unique-field', function() {
      const $el = $(this);
      const field = $el.data('field');
      let val = $el.val();

      if (field === 'username') {
        val = val.toLowerCase().replace(/[^a-z0-9]/g, '');
        $el.val(val);
      }

      const $feedback = $('#avail_' + field);
      clearTimeout(timers[field]);

      if (!val.trim()) {
        dupState[field] = false;
        $feedback.html('');
        updateSubmitLock();
        return;
      }

      $feedback.html('<span class="text-muted"><i class="fas fa-spinner fa-spin mr-1"></i>Checking...</span>');

      timers[field] = setTimeout(function() {
        $.get(availUrl, { field: field, value: val.trim() }, function(res) {
          if (res && res.available) {
            dupState[field] = false;
            $feedback.html('<span class="text-success"><i class="fas fa-check-circle mr-1"></i>' + res.message + '</span>');
          } else {
            dupState[field] = true;
            $feedback.html('<span class="text-danger"><i class="fas fa-times-circle mr-1"></i>' + (res && res.message ? res.message : 'Already registered') + '</span>');
          }
          updateSubmitLock();
        });
      }, 320);
    });

    // Clean state whenever Add User modal opens
    $('#addUserModal').on('show.bs.modal', function() {
      dupState.username = false;
      dupState.shop_name = false;
      dupState.email = false;
      $('#addUserModal .avail-feedback').html('');
      $('#addUserModal .em').html('');
      updateSubmitLock();
    });
  })(jQuery);
</script>
@endsection

