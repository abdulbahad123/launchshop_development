@extends('user.layout')

@section('content')
  @if ($message = Session::get('error'))
    <div class="alert alert-danger alert-block">
      <button type="button" class="close" data-dismiss="alert">×</button>
      <strong>{{ $message }}</strong>
    </div>
  @endif
  @php
    $is_switch = !empty($previousPackage) && ($checkout_package->id !== $previousPackage->id);
    $is_lifetime_or_trial = (!empty($previousPackage) && $previousPackage->term == 'lifetime') || (!empty($membership) && $membership->is_trial == 1);
    
    if ($is_switch || $is_lifetime_or_trial) {
        $calc_start_date = \Carbon\Carbon::today();
    } else {
        $calc_start_date = \Carbon\Carbon::parse($membership->expire_date ?? \Carbon\Carbon::yesterday())->addDay();
    }

    if ($checkout_package->term == 'monthly') {
        $calc_expire_date = (clone $calc_start_date)->addMonth();
    } elseif ($checkout_package->term == 'lifetime') {
        $calc_expire_date = \Carbon\Carbon::maxValue();
    } else {
        $calc_expire_date = (clone $calc_start_date)->addYear();
    }
  @endphp

  @if (!empty($membership) && ($membership->package->term == 'lifetime' || $membership->is_trial == 1 || $is_switch))
    <div class="alert bg-warning alert-warning text-white text-center" style="border-radius: 12px;">
      <h3>{{ __('If you purchase this package') }} <strong class="text-dark">({{ $checkout_package->title }})</strong>,
        {{ __('then your current package') }} <strong class="text-dark">({{ $membership->package->title }}
          @if ($membership->is_trial == 1)
            <span class="badge badge-secondary">{{ __('Trial') }}</span>
          @endif)
        </strong> {{ __('will be replaced immediately') }}</h3>
    </div>
  @endif
  <div class="row justify-content-center align-items-center mb-1">
    <div class="col-md-1 pl-md-0">
    </div>

    <div class="col-md-6 pl-md-0 pr-md-0">
      <div class="card card-pricing card-pricing-focus card-secondary">
        @php
          $defaultPlanPayment = old('payment_method');
          if (empty($defaultPlanPayment) && isset($payment_methods)) {
              $rpMethod = collect($payment_methods)->first(function ($m) {
                  return strtolower((string) ($m->keyword ?? $m->name)) === 'razorpay';
              });
              if ($rpMethod) {
                  $defaultPlanPayment = $rpMethod->name;
              }
          }
        @endphp
        <form id="my-checkout-form" action="{{ route('user.plan.checkout') }}" method="post"
          enctype="multipart/form-data">
          @csrf
          <input type="hidden" name="package_id" value="{{ $checkout_package->id }}">
          <input type="hidden" name="user_id" value="{{ auth()->id() }}">
          <input type="hidden" name="payment_method" id="payment" value="{{ $defaultPlanPayment }}">
          @php
            $effectiveBasePrice = $base_price ?? $checkout_package->price;
            $isRenewalCheckout = !empty($is_renewal);
            $effectiveFirstYearPrice = $first_year_price ?? $checkout_package->price;
            $effectiveRenewalPrice = $renewal_price ?? $checkout_package->effectiveRenewalPrice();
            $isStandardPlan = stripos($checkout_package->title, 'standard') !== false;
            $isPremiumPlan = stripos($checkout_package->title, 'premium') !== false;
          @endphp
          <div class="card-header">
            <h4 class="card-title">{{ __($checkout_package->title) }}</h4>
            <div class="card-price">
              <span
                class="price">{{ $effectiveBasePrice == 0 ? __('Free') : format_price($effectiveBasePrice) }}</span>
              <span class="text">/{{ __($checkout_package->term) }}</span>
            </div>
            @if ($isRenewalCheckout && $effectiveRenewalPrice < $effectiveFirstYearPrice)
              <div class="mt-2">
                <span class="badge badge-success" style="font-size: 11px; padding: 5px 10px; border-radius: 999px;">
                  {{ __('Renewal Rate Applied') }} ({{ __('1st Year') }}: {{ format_price($effectiveFirstYearPrice) }})
                </span>
              </div>
            @elseif ($checkout_package->hasLowerRenewalPrice())
              <div class="mt-2">
                <span class="badge badge-light" style="font-size: 11px; padding: 5px 10px; border-radius: 999px; color: #047857;">
                  {{ __('1st Year Price · Renews at') }} {{ format_price($effectiveRenewalPrice) }}/{{ __('yr every year') }}
                </span>
              </div>
            @endif
          </div>
          <div class="card-body">
            <ul class="specification-list">
              <li>
                <span class="name-specification">{{ __('Membership') }}</span>
                <span class="status-specification">{{ __('Yes') }}</span>
              </li>
              @if ($isPremiumPlan)
                <li>
                  <span class="name-specification">{{ __('Domain Coverage') }}</span>
                  <span class="status-specification">{{ $isRenewalCheckout ? __('Site Renewal Only · Domain Separate') : __('Free Domain (1st Year Only) · Renewal Separate') }}</span>
                </li>
              @elseif ($isStandardPlan)
                <li>
                  <span class="name-specification">{{ __('Domain Coverage') }}</span>
                  <span class="status-specification">{{ __('No Free Domain · Domain Separate') }}</span>
                </li>
              @endif
              <li>
                <span class="name-specification">{{ __('Start Date') }}</span>
                <input type="hidden" name="start_date" value="{{ $calc_start_date->format('d-m-Y') }}">
                <span class="status-specification">{{ $calc_start_date->format('d-m-Y') }}</span>
              </li>
              <li>
                <span class="name-specification">{{ __('Expire Date') }}</span>
                <span class="status-specification">
                  @if ($checkout_package->term == 'lifetime')
                    {{ __('Lifetime') }}
                  @else
                    {{ $calc_expire_date->format('d-m-Y') }}
                  @endif
                  <input type="hidden" name="expire_date" value="{{ $calc_expire_date->format('d-m-Y') }}">
                </span>
              </li>
              <li>
                <span class="name-specification">{{ __('Total Cost') }}</span>
                <input type="hidden" name="price" value="{{ $final_price }}">
                <span class="status-specification">
                  @if ($discount > 0)
                    <span style="text-decoration: line-through; opacity: 0.6; margin-right: 8px;">
                      {{ format_price($effectiveBasePrice) }}
                    </span>
                    <span style="font-weight: 700; color: #22c55e;">
                      {{ format_price($final_price) }}
                    </span>
                    <br>
                    <small style="color: #22c55e; font-weight: 600;">
                      ({{ __('Unused days discount') }}: -{{ format_price($discount) }})
                    </small>
                  @else
                    {{ $final_price == 0 ? __('Free') : format_price($final_price) }}
                  @endif
                </span>
              </li>
              @if ($effectiveBasePrice != 0)
                <li>
                  <div class="form-group px-0">
                    <label class="text-white">{{ __('Payment Method') }} <span class="text-danger">**</span></label>
                    <select name="payment_method" class="form-control input-solid" id="payment-gateway" required>
                      <option value="" disabled {{ empty($defaultPlanPayment) ? 'selected' : '' }}>
                        {{ __('Select a Payment Method') }}
                      </option>
                      @foreach ($payment_methods as $payment_method)
                        <option value="{{ $payment_method->name }}"
                          {{ $defaultPlanPayment == $payment_method->name ? 'selected' : '' }}>
                          {{ __($payment_method->name) }}</option>
                      @endforeach
                    </select>
                  </div>
                </li>
              @endif


              <div class="iyzico-element {{ old('payment_method') == 'Iyzico' ? '' : 'd-none' }} row">
                <div class="col-md-6">
                  <input type="text" name="zip_code" class="form-control mb-2" placeholder="{{ __('Zip Code') }} "
                    value="{{ old('zip_code') }}">
                  @error('zip_code')
                    <p class="text-danger text-left">{{ $message }}</p>
                  @enderror
                </div>
                <div class="col-md-6">
                  <input type="text" name="identity_number" class="form-control mb-2"
                    placeholder="{{ __('Identity Number') }}" value="{{ old('identity_number') }}">
                  @error('identity_number')
                    <p class="text-danger text-left">{{ $message }}</p>
                  @enderror
                </div>
                <div class="col-md-6">
                  <input type="text" name="address" class="form-control mb-2"
                    placeholder="{{ __('Address') }}" value="{{ old('address') }}">
                  @error('address')
                    <p class="text-danger text-left">{{ $message }}</p>
                  @enderror
                </div>
                <div class="col-md-6">
                  <input type="text" name="city" class="form-control mb-2"
                    placeholder="{{ __('City') }}" value="{{ old('city') }}">
                  @error('city')
                    <p class="text-danger text-left">{{ $message }}</p>
                  @enderror
                </div>
                <div class="col-md-6">
                  <input type="text" name="country" class="form-control mb-2"
                    placeholder="{{ __('Country') }}" value="{{ old('country') }}">
                  @error('country')
                    <p class="text-danger text-left">{{ $message }}</p>
                  @enderror
                </div>
                <div class="col-md-6">
                  <input type="text" name="phone" class="form-control mb-2"
                    placeholder="{{ __('Phone') }}" value="{{ old('phone') }}">
                  @error('phone')
                    <p class="text-danger text-left">{{ $message }}</p>
                  @enderror
                </div>
              </div>
              @php
                $d_none = 'none';
              @endphp
              <div class="row gateway-details pt-3 text-left" id="tab-stripe" style="display: {{ $d_none }}">

                <div class="col-md-12">
                  <div id="stripe-element" class="mb-2">
                    <!-- A Stripe Element will be inserted here. -->
                  </div>
                  <!-- Used to display form errors -->
                  <div id="stripe-errors" class="text-danger pb-2" role="alert"></div>
                </div>
              </div>

              {{-- START: Authorize.net Card Details Form --}}
              <div class="row gateway-details pt-3" id="tab-anet" style="display: {{ $d_none }}">
                <div class="col-lg-6">
                  <div class="form-group mb-3">
                    <input class="form-control" type="text" id="anetCardNumber"
                      placeholder="{{ __('Card Number') }}" disabled />
                  </div>
                </div>
                <div class="col-lg-6 mb-3">
                  <div class="form-group">
                    <input class="form-control" type="text" id="anetExpMonth"
                      placeholder="{{ __('Expire Month') }}" disabled />
                  </div>
                </div>
                <div class="col-lg-6 ">
                  <div class="form-group">
                    <input class="form-control" type="text" id="anetExpYear" placeholder="{{ __('Expire Year') }}"
                      disabled />
                  </div>
                </div>
                <div class="col-lg-6 ">
                  <div class="form-group">
                    <input class="form-control" type="text" id="anetCardCode" placeholder="{{ __('Card Code') }}"
                      disabled />
                  </div>
                </div>
                <input type="hidden" name="opaqueDataValue" id="opaqueDataValue" disabled />
                <input type="hidden" name="opaqueDataDescriptor" id="opaqueDataDescriptor" disabled />
                <ul id="anetErrors" style="display: {{ $d_none }}"></ul>
              </div>
              {{-- END: Authorize.net Card Details Form --}}

              <div id="instructions" class="text-left"></div>
              <input type="hidden" name="is_receipt" value="0" id="is_receipt">
            </ul>

          </div>
          <div class="card-footer">
            <button class="btn btn-light btn-block" type="submit"><b>{{ __('Checkout Now') }}</b></button>
          </div>
        </form>
      </div>
    </div>
    <div class="col-md-1 pr-md-0"></div>
  </div>
@endsection

@section('scripts')
  <script src="https://js.stripe.com/v3/"></script>
  <script>
    'use strict';
    let offline = @php echo json_encode($offline) @endphp;
    let instruction_url = "{{ route('front.payment.instructions') }}";
    @php
      $stripe = App\Models\PaymentGateway::where('keyword', 'stripe')->first();
      $stripe_info = $stripe->convertAutoData();
      $anet = App\Models\PaymentGateway::find(20);
      $anerInfo = $anet->convertAutoData();
      $anetTest = $anerInfo['sandbox_check'];

      if ($anetTest == 1) {
          $anetSrc = 'https://jstest.authorize.net/v1/Accept.js';
      } else {
          $anetSrc = 'https://js.authorize.net/v1/Accept.js';
      }
    @endphp
    let stripe_key = "{{ $stripe_info['key'] }}";
    let authorize_public_key = "{{ $anerInfo['public_key'] }}";
    let authorize_login_id = "{{ $anerInfo['login_id'] }}";
  </script>

  <script type="text/javascript" src="{{ $anetSrc }}" charset="utf-8"></script>
  <script src="{{ asset('assets/front/js/membership-checkout.js') }}"></script>
@endsection
