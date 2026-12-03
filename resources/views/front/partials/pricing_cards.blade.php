<!-- ─── PRICING SHOWCASE SECTION (YEARLY PLANS + ENTERPRISE) ─── -->
@php
  \App\Models\Package::ensureRenewalPricingSchema();
  $selectedTemplate = request()->query('template');
  if (!isset($be) || empty($be)) {
      $be = \App\Models\BasicExtended::first();
  }
  $currencySymbol = !empty($be->base_currency_symbol) ? $be->base_currency_symbol : '₹';

  if (\Schema::hasTable('package_features')) {
      $allFeatures = \App\Models\PackageFeature::whereNotIn('name', ['Disqus', 'Bank Transfer Integrations', 'Tawk.to Chat Bot', 'Tawk to', 'Tawk.to'])
          ->whereNotIn('keyword', ['Disqus', 'Bank Transfer Integrations', 'Tawk.to Chat Bot', 'Tawk to', 'Tawk.to'])
          ->orderBy('serial_number', 'asc')
          ->get();
  } else {
      $allFeatures = collect();
  }

  $yearlyActivePkgs = \App\Models\Package::where('status', '1')
      ->whereRaw('LOWER(term) = ?', ['yearly'])
      ->get();

  $standardPkg = $yearlyActivePkgs->first(fn($p) => stripos($p->title, 'standard') !== false);
  $premiumPkg  = $yearlyActivePkgs->first(fn($p) => stripos($p->title, 'premium') !== false);

  $plans = collect();
  if ($standardPkg) {
      $plans->push($standardPkg);
  }
  if ($premiumPkg) {
      $plans->push($premiumPkg);
  }
  if ($plans->isEmpty()) {
      $plans = $yearlyActivePkgs->take(2)->values();
  }

  $formatPlanFeatures = function ($package) use ($allFeatures) {
      $pFeatures = json_decode($package->features, true) ?: [];
      $formatted = [];

      if ($allFeatures->isEmpty()) {
          $limitFields = [
              'categories_limit'      => 'Categories Limit : {limit}',
              'product_limit'         => 'Products Limit : {limit}',
              'order_limit'           => 'Orders Limit : {limit}',
              'post_limit'            => 'Posts Limit : {limit}',
              'number_of_custom_page' => 'Custom Pages : {limit}',
              'coupon_limit'          => '{limit} Coupons limit',
          ];
          foreach ($limitFields as $col => $labelTpl) {
              $limitVal = $package->{$col} ?? 0;
              if ($limitVal > 0 || $limitVal == 999999) {
                  $valLabel = ($limitVal == 999999) ? __('Unlimited') : $limitVal;
                  $formatted[] = ['text' => str_replace('{limit}', $valLabel, $labelTpl), 'has' => true];
              }
          }
          $fallbackFlags = [
              'Custom Domain', 'Subdomain', 'QR Builder', 'Google Login',
              'Google Analytics', 'Google Recaptcha', 'WhatsApp Chat Button',
          ];
          foreach ($fallbackFlags as $flagName) {
              if (in_array($flagName, $pFeatures)) {
                  $formatted[] = ['text' => $flagName, 'has' => true];
              }
          }
      } else {
          foreach ($allFeatures as $feature) {
              if (
                  $feature->keyword === 'AI Content & Image Generator'
                  || $feature->name === 'AI Content & Image Generator'
                  || stripos($feature->name, 'tawk') !== false
                  || stripos($feature->keyword, 'tawk') !== false
                  || stripos($feature->name, 'language') !== false
                  || stripos($feature->keyword, 'language') !== false
              ) {
                  continue;
              }

              $has = false;
              $text = str_replace(['Free .in Domain', '.in Domain'], ['Free .com Domain', '.com Domain'], $feature->name);

              if ($feature->type === 'limit') {
                  $limitVal = $package->{$feature->limit_key} ?? 0;
                  $formattedVal = ($limitVal == 999999) ? __('Unlimited') : $limitVal;
                  if ($feature->limit_key === 'order_limit' && $limitVal != 999999) {
                      $formattedVal .= '/yr';
                  }
                  $text = str_replace('{limit}', $formattedVal, $text);
                  $has = ($limitVal > 0 || $limitVal == 999999);
              } elseif ($feature->type === 'standard') {
                  $has = in_array($feature->keyword, $pFeatures);
                  if (!empty($feature->limit_key)) {
                      $limitVal = $package->{$feature->limit_key} ?? 0;
                      $formattedVal = ($limitVal == 999999) ? __('Unlimited') : $limitVal;
                      $text = str_replace('{limit}', $formattedVal, $text);
                      if ($has && $limitVal == 0 && $limitVal != 999999) {
                          $has = false;
                      }
                  }
              } elseif ($feature->type === 'custom') {
                  if (stripos($text, 'Free .com Domain') !== false || stripos($text, 'Free .in Domain') !== false) {
                      $has = in_array('Free .com Domain', $pFeatures) || in_array('Free .in Domain', $pFeatures) || in_array($feature->name, $pFeatures);
                  } else {
                      $has = in_array($feature->name, $pFeatures);
                  }
              }

              $formatted[] = ['text' => $text, 'has' => $has];
          }
      }

      $filtered = array_values(array_filter($formatted, function ($feat) {
          $txt = $feat['text'] ?? '';
          return stripos($txt, 'tawk') === false && stripos($txt, 'language') === false;
      }));

      usort($filtered, function ($a, $b) {
          return ($b['has'] ? 1 : 0) <=> ($a['has'] ? 1 : 0);
      });

      return $filtered;
  };

  $customSetting = \App\Models\CustomPackageSetting::getSettings();
  $showEnterprise = ($customSetting->enterprise_status ?? 1) == 1;

  $standardBadgeText = !empty(trim((string) ($customSetting->standard_badge_text ?? '')))
      ? trim($customSetting->standard_badge_text)
      : __('RECOMMENDED');
  $standardTrustText = !empty(trim((string) ($customSetting->standard_trust_text ?? '')))
      ? trim($customSetting->standard_trust_text)
      : __('Trusted by Ecommerce Sellers');

  $premiumBadgeText = !empty(trim((string) ($customSetting->premium_badge_text ?? '')))
      ? trim($customSetting->premium_badge_text)
      : __('BEST VALUE');
  $premiumTrustText = !empty(trim((string) ($customSetting->premium_trust_text ?? '')))
      ? trim($customSetting->premium_trust_text)
      : __('Trusted by High-Growth Brands');

  $trustGuaranteeTitle = !empty(trim((string) ($customSetting->trust_guarantee_title ?? '')))
      ? trim($customSetting->trust_guarantee_title)
      : __('10-Days Money Back Guarantee');
  $trustGuaranteeSub = !empty(trim((string) ($customSetting->trust_guarantee_subtext ?? '')))
      ? trim($customSetting->trust_guarantee_subtext)
      : __('T&C Applied');
  $trustBillingTitle = !empty(trim((string) ($customSetting->trust_billing_title ?? '')))
      ? trim($customSetting->trust_billing_title)
      : __('Transparent Annual Billing');
  $trustBillingSub = !empty(trim((string) ($customSetting->trust_billing_subtext ?? '')))
      ? trim($customSetting->trust_billing_subtext)
      : __('No hidden charges or transaction fees');
  $trustSecurityTitle = !empty(trim((string) ($customSetting->trust_security_title ?? '')))
      ? trim($customSetting->trust_security_title)
      : __('Secure Checkout');
  $trustSecuritySub = !empty(trim((string) ($customSetting->trust_security_subtext ?? '')))
      ? trim($customSetting->trust_security_subtext)
      : __('Your store and customer data stay protected');
@endphp

<section class="ls-pricing-showcase pricing-v2-section" data-aos="fade-up">
  <div class="ls-yearly-banner-note">
    <span class="ls-yearly-banner-pill">
      <i class="fas fa-gift"></i>
      <span>{{ __('Annual E-Commerce Plans · Lower Yearly Renewals (Standard ₹2,999/yr · Premium ₹4,500/yr) · Free 1st-Yr Domain on Premium & Enterprise') }}</span>
    </span>
  </div>

  <!-- Laptop: 3-Column Row (Ecom Standard | Ecom Premium | Enterprise) -->
  <!-- Mobile: 2-Column Row (Ecom Standard | Ecom Premium) + Enterprise Full Width Below -->
  <div class="ls-plans-grid {{ $showEnterprise ? 'has-enterprise' : '' }}">
    @foreach ($plans as $package)
      @php
        $rawPkgTitle = trim((string) ($package->title ?? ''));
        $titleKey = strtolower($rawPkgTitle);
        $isPremium = str_contains($titleKey, 'premium');
        $isStandard = str_contains($titleKey, 'standard');
        $displayTitle = $rawPkgTitle !== ''
            ? (stripos($rawPkgTitle, 'ecom ') === 0 ? __($rawPkgTitle) : 'Ecom ' . __($rawPkgTitle))
            : ($isPremium ? __('Ecom Premium') : __('Ecom Standard'));
        $defaultPrice = $isPremium ? 7999 : 3999;
        $rawPrice = (is_numeric($package->price) && (float) $package->price > 0) ? (float) $package->price : $defaultPrice;
        $formattedPrice = number_format($rawPrice, 0);
        $renewalPrice = $package->effectiveRenewalPrice();
        $formattedRenewalPrice = number_format($renewalPrice, 0);
        $hasLowerRenewal = $package->hasLowerRenewalPrice();
        $renewalSavings = $hasLowerRenewal ? max(0, round($rawPrice - $renewalPrice)) : 0;
        $isMonthlyTerm = strtolower((string) ($package->term ?? '')) === 'monthly';

        $customSummary = trim((string) ($package->meta_description ?? ''));
        $planSummary = $customSummary !== ''
            ? $customSummary
            : ($isPremium
                ? __('Best for growing brands needing full customization, automation, and a free 1st-year domain.')
                : __('Launch your complete online store with products, checkout, and custom domain support.'));

        $planVisual = asset('assets/front/img/' . ($isPremium ? 'plan-ecom-premium.webp' : 'plan-ecom-standard.webp'));
        $cardClasses = $isPremium
            ? 'ls-plan-card ls-plan-premium pricing-card-v2 card-best-value package-' . $package->id
            : 'ls-plan-card ls-plan-standard pricing-card-v2 card-recommended package-' . $package->id;

        $ctaHref = $selectedTemplate
            ? (Route::has('front.register.view') ? route('front.register.view', ['status' => 'regular', 'id' => $package->id]) . '?template=' . urlencode($selectedTemplate) : url('/'))
            : (Route::has('front.select.template') ? route('front.select.template', ['status' => 'regular', 'id' => $package->id]) : url('/'));

        $packageFormattedFeatures = $formatPlanFeatures($package);
        $mobileVisibleCount = 5;
      @endphp

      <article class="{{ $cardClasses }}">
        <div class="ls-plan-topbar">
          <span class="ls-plan-brand">
            <span class="ls-plan-brand-icon">
              <i class="fas {{ $isPremium ? 'fa-crown' : 'fa-rocket' }}"></i>
            </span>
            <h3 class="ls-plan-title">{{ $displayTitle }}</h3>
          </span>
          <span class="ls-plan-pill {{ $isPremium ? 'ls-plan-pill-premium' : 'ls-plan-pill-standard' }}">
            {{ $isPremium ? $premiumBadgeText : $standardBadgeText }}
          </span>
        </div>

        <header class="ls-plan-head">
          <p class="ls-plan-summary">{{ $planSummary }}</p>

          <div class="ls-plan-price-wrap">
            <div class="ls-plan-price-main">
              <span class="ls-plan-currency">{{ $currencySymbol }}</span><span class="ls-plan-amount">{{ $formattedPrice }}</span>
              <span class="ls-plan-period">/ {{ $isMonthlyTerm ? __('month') : ($hasLowerRenewal ? __('1st year') : __('year')) }}</span>
            </div>
            <div class="ls-plan-billing-tag">
              <i class="fas fa-check-circle"></i>
              <span>{{ $isMonthlyTerm ? __('Monthly Billing') : __('Yearly Billing') }}<span class="ls-billing-extra"> · {{ __('0% Transaction Fee') }}</span></span>
            </div>

            @if ($hasLowerRenewal || $isPremium || $isStandard)
              <div class="ls-plan-renewal-row">
                @if ($hasLowerRenewal)
                  <span class="ls-plan-renewal-badge">
                    <i class="fas fa-sync-alt"></i>
                    @if ($isPremium)
                      <span>{{ __('Site Renewal') }}: <strong>{{ $currencySymbol }}{{ $formattedRenewalPrice }}</strong>/{{ __('yr every year') }}</span>
                    @else
                      <span>{{ __('Renews at') }} <strong>{{ $currencySymbol }}{{ $formattedRenewalPrice }}</strong>/{{ __('yr every year') }}</span>
                    @endif
                  </span>
                  @if ($renewalSavings > 0)
                    <span class="ls-plan-save-tag">{{ __('Save') }} {{ $currencySymbol }}{{ number_format($renewalSavings, 0) }}/{{ __('yr') }}</span>
                  @endif
                @endif
                @if ($isPremium)
                  <div class="ls-plan-domain-note">
                    <i class="fas fa-globe"></i>
                    <span>{{ __('Free Domain (1st Year Only) · Domain Renewal Separate') }}</span>
                  </div>
                @elseif ($isStandard)
                  <div class="ls-plan-domain-note">
                    <i class="fas fa-info-circle"></i>
                    <span>{{ __('No Free Domain · Domain Separate (Mapping Supported)') }}</span>
                  </div>
                @endif
              </div>
            @endif
          </div>
        </header>

        <div class="ls-plan-visual">
          <img src="{{ $planVisual }}" alt="{{ $displayTitle }} Store Preview" loading="lazy">
        </div>

        <div class="ls-plan-features-block">
          <div class="ls-plan-features-label">{{ __('INCLUDED FEATURES:') }}</div>
          <ul class="ls-plan-features">
            @foreach ($packageFormattedFeatures as $featIdx => $feat)
              @php
                $cleanFeatText = str_replace(['Free .in Domain', '.in Domain'], ['Free .com Domain', '.com Domain'], $feat['text']);
                $isPremiumFreeDomain = ($isPremium && $feat['has'] && (stripos($cleanFeatText, 'Free .com Domain') !== false || stripos($cleanFeatText, 'Free Domain') !== false));
                if ($isPremiumFreeDomain && stripos($cleanFeatText, '1st') === false) {
                    $cleanFeatText .= ' (' . __('1st Year Only') . ')';
                }
                $isExtraOnMobile = ($featIdx >= $mobileVisibleCount);
              @endphp
              <li class="{{ !$feat['has'] ? 'feat-disabled' : '' }} {{ $isPremiumFreeDomain ? 'feat-free-domain-highlight' : '' }} {{ $isExtraOnMobile ? 'ls-feat-desktop-extra' : '' }}">
                <span class="ls-feat-icon">
                  @if ($isPremiumFreeDomain)
                    <i class="fas fa-globe"></i>
                  @elseif ($feat['has'])
                    <i class="fas fa-check"></i>
                  @else
                    <i class="fas fa-times"></i>
                  @endif
                </span>
                <span>{{ __($cleanFeatText) }}</span>
              </li>
            @endforeach
          </ul>

          @if (count($packageFormattedFeatures) > $mobileVisibleCount)
            <button type="button"
                    class="ls-plan-mobile-more-btn"
                    data-plan-title="{{ $displayTitle }}"
                    data-plan-price="{{ $currencySymbol }}{{ $formattedPrice }} / {{ $hasLowerRenewal ? __('1st year') : __('year') }}"
                    data-plan-renewal="{{ $hasLowerRenewal ? (($isPremium ? __('Site Renewal') : __('Renews at')) . ' ' . $currencySymbol . $formattedRenewalPrice . '/' . __('yr every year')) : '' }}"
                    data-plan-href="{{ $ctaHref }}"
                    data-plan-cta="{{ __('Select') }} {{ $displayTitle }}"
                    data-plan-tone="{{ $isPremium ? 'best-value' : 'recommended' }}"
                    data-plan-badge="{{ $isPremium ? __('BEST VALUE') : __('RECOMMENDED') }}"
                    onclick="openMobilePlanFeaturesModal('yearly-{{ $package->id }}', this)">
              <span>{{ $isPremium ? __('Advanced Features') : __('More Features') }}</span>
              <span class="ls-plan-plus-circle"><i class="fas fa-plus"></i></span>
            </button>
          @endif
        </div>

        <footer class="ls-plan-footer">
          <a href="{{ $ctaHref }}" class="ls-plan-cta {{ $isPremium ? 'ls-plan-cta-premium' : 'ls-plan-cta-standard' }}">
            <span>{{ __('Select') }} {{ $displayTitle }}</span>
            <i class="fas fa-arrow-right"></i>
          </a>
          <div class="ls-plan-trust-pill">
            {{ $isPremium ? $premiumTrustText : $standardTrustText }}
          </div>
        </footer>
      </article>
    @endforeach

    @if ($showEnterprise)
      @php
        $entRaw = !empty($customSetting->enterprise_features)
            ? $customSetting->enterprise_features
            : "Free Domain\nEverything in Premium\nUnlimited Staff Accounts\nDedicated Account Manager\nCustom Integrations\nSLA & Uptime Guarantee\nPriority 24/7 Support";
        $entLines = array_values(array_filter(array_map('trim', explode("\n", $entRaw))));

        $entTitle = !empty(trim((string) ($customSetting->enterprise_title ?? '')))
            ? trim($customSetting->enterprise_title)
            : __('Enterprise');
        $entSubtitle = !empty(trim((string) ($customSetting->enterprise_subtitle ?? '')))
            ? trim($customSetting->enterprise_subtitle)
            : __('Tailored yearly SLA, custom integrations, and dedicated account onboarding.');
        $entPrice = !empty(trim((string) ($customSetting->enterprise_price ?? '')))
            ? trim($customSetting->enterprise_price)
            : __('Custom Web Development');
        $entBillingNote = !empty(trim((string) ($customSetting->enterprise_billing_note ?? '')))
            ? trim($customSetting->enterprise_billing_note)
            : __('Mobile App Development');
        $entBadgeText = !empty(trim((string) ($customSetting->enterprise_badge_text ?? '')))
            ? trim($customSetting->enterprise_badge_text)
            : __('FULL ECOMMERCE');
        $entTrustText = !empty(trim((string) ($customSetting->enterprise_trust_text ?? '')))
            ? trim($customSetting->enterprise_trust_text)
            : __('Custom Architecture & Dedicated Support');
        $entBtnText = !empty(trim((string) ($customSetting->enterprise_button_text ?? '')))
            ? trim($customSetting->enterprise_button_text)
            : __('Talk to Sales');

        $entWaFallbackNum = !empty($be->contact_numbers) ? trim(explode(',', $be->contact_numbers)[0]) : '917200770351';
        $entRawPhone = !empty(trim((string) ($customSetting->enterprise_whatsapp_number ?? '')))
            ? trim($customSetting->enterprise_whatsapp_number)
            : $entWaFallbackNum;
        $entWaDigits = preg_replace('/[^0-9]/', '', $entRawPhone);
        if (strlen($entWaDigits) === 10) {
            $entWaDigits = '91' . $entWaDigits;
        } elseif ($entWaDigits === '') {
            $entWaDigits = '917200770351';
        }
        $entWaRawMsg = !empty(trim((string) ($customSetting->enterprise_whatsapp_message ?? '')))
            ? trim($customSetting->enterprise_whatsapp_message)
            : "Hi LaunchShop team, I want to enquire about the " . $entTitle . " Plan (Custom Architecture & Dedicated Support). Please share more details.";
        $entHref = 'https://wa.me/' . $entWaDigits . '?text=' . rawurlencode($entWaRawMsg);
      @endphp
      <article class="ls-plan-card ls-plan-enterprise pricing-card-v2 card-enterprise package-enterprise">
        <div class="ls-plan-topbar">
          <span class="ls-plan-brand">
            <span class="ls-plan-brand-icon">
              <i class="fas fa-building"></i>
            </span>
            <h3 class="ls-plan-title">{{ $entTitle }}</h3>
          </span>
          <span class="ls-plan-pill ls-plan-pill-enterprise">{{ strtoupper($entBadgeText) }}</span>
        </div>

        <header class="ls-plan-head">
          <p class="ls-plan-summary">{{ $entSubtitle }}</p>

          <div class="ls-plan-price-wrap">
            <div class="ls-plan-price-main">
              <span class="ls-plan-amount ls-plan-amount-custom">{{ $entPrice }}</span>
            </div>
            <div class="ls-plan-billing-tag">
              <i class="fas fa-plus"></i>
              <i class="fas fa-mobile-alt"></i>
              <span>{{ $entBillingNote }}</span>
            </div>
          </div>
        </header>

        <div class="ls-plan-visual">
          <img src="{{ asset('assets/front/img/plan-ecom-enterprise.webp') }}" alt="{{ __('Enterprise Commerce Control Center') }}" loading="lazy">
        </div>

        <div class="ls-plan-features-block">
          <div class="ls-plan-features-label">{{ __('INCLUDED FEATURES:') }}</div>
          <ul class="ls-plan-features">
            @foreach ($entLines as $line)
              @php
                $isDomainLine = (stripos($line, 'domain') !== false);
                $lineClean = str_ireplace(['Free .com Domain Every Year', 'Free .in Domain Every Year', 'Free .com Domain', 'Free .in Domain'], 'Free Domain', $line);
                $lineClean = str_ireplace('Unlimiters Products', 'Unlimited Products', $lineClean);
              @endphp
              <li class="{{ $isDomainLine ? 'feat-free-domain-highlight' : '' }}">
                <span class="ls-feat-icon">
                  <i class="fas {{ $isDomainLine ? 'fa-globe' : 'fa-check' }}"></i>
                </span>
                <span>{{ $lineClean }}</span>
              </li>
            @endforeach
          </ul>
        </div>

        <footer class="ls-plan-footer">
          <div class="ls-enterprise-cta-row">
            <a href="{{ $entHref }}" target="_blank" rel="noopener noreferrer" class="ls-plan-cta ls-plan-cta-enterprise">
              <span>{{ $entBtnText }}</span>
              <i class="fas fa-arrow-right"></i>
            </a>
            <a href="{{ $entHref }}" target="_blank" rel="noopener noreferrer" class="ls-enterprise-wa-btn" aria-label="Chat on WhatsApp about {{ $entTitle }} Plan">
              <i class="fab fa-whatsapp"></i>
            </a>
          </div>
          <div class="ls-plan-trust-pill">{{ $entTrustText }}</div>
        </footer>
      </article>
    @endif
  </div>

  <!-- Trust Guarantees Row -->
  <div class="ls-pricing-trust">
    <div class="ls-trust-item">
      <span class="ls-trust-icon green"><i class="fas fa-shield-alt"></i></span>
      <div class="ls-trust-copy">
        <strong>{{ $trustGuaranteeTitle }}</strong>
        <div class="ls-trust-tc-row">
          @if (stripos($trustGuaranteeSub, 'risk') === false)
            <span class="ls-trust-risk-text">{{ __('Risk-free,') }}</span>
          @endif
          <a href="{{ Route::has('front.terms-conditions') ? route('front.terms-conditions') : url('/terms-conditions') }}" class="ls-trust-tc-link">
            <i class="fas fa-info-circle"></i>
            <span>{{ $trustGuaranteeSub }}</span>
          </a>
        </div>
      </div>
    </div>
    <div class="ls-trust-item">
      <span class="ls-trust-icon orange"><i class="fas fa-sync-alt"></i></span>
      <div class="ls-trust-copy">
        <strong>{{ $trustBillingTitle }}</strong>
        <small>{{ $trustBillingSub }}</small>
      </div>
    </div>
    <div class="ls-trust-item">
      <span class="ls-trust-icon purple"><i class="fas fa-lock"></i></span>
      <div class="ls-trust-copy">
        <strong>{{ $trustSecurityTitle }}</strong>
        <small>{{ $trustSecuritySub }}</small>
      </div>
    </div>
  </div>
</section>

@once
  <div class="plan-feats-mobile-overlay" id="planFeatsMobileOverlay" role="dialog" aria-modal="true" aria-hidden="true" aria-labelledby="planFeatsModalTitle">
    <div class="plan-feats-mobile-backdrop" onclick="closeMobilePlanFeaturesModal()"></div>
    <div class="plan-feats-mobile-box">
      <span id="planFeatsModalBadge" class="plan-feats-mobile-badge"></span>
      <button type="button" class="plan-feats-mobile-close" onclick="closeMobilePlanFeaturesModal()" aria-label="Close features popup">
        <i class="fas fa-times"></i>
      </button>
      <div class="plan-feats-mobile-header">
        <h4 id="planFeatsModalTitle" class="plan-feats-mobile-title"></h4>
        <div id="planFeatsModalPrice" class="plan-feats-mobile-price"></div>
      </div>
      <div class="plan-feats-mobile-subtitle">{{ __('All Features Included') }}</div>
      <ul id="planFeatsModalList" class="ls-plan-features plan-feats-mobile-list"></ul>
      <a href="#" id="planFeatsModalCta" class="ls-plan-cta plan-feats-mobile-cta"></a>
    </div>
  </div>

  <script>
    function openMobilePlanFeaturesModal(pkgId, btn) {
      var overlay = document.getElementById('planFeatsMobileOverlay');
      if (!overlay) return false;

      var titleEl = document.getElementById('planFeatsModalTitle');
      var priceEl = document.getElementById('planFeatsModalPrice');
      var listEl  = document.getElementById('planFeatsModalList');
      var ctaEl   = document.getElementById('planFeatsModalCta');
      var boxEl   = overlay.querySelector('.plan-feats-mobile-box');
      var badgeEl = document.getElementById('planFeatsModalBadge');
      var cardEl  = btn ? btn.closest('.ls-plan-card') : null;

      var planTone = (btn && btn.getAttribute('data-plan-tone')) || 'recommended';
      var badgeText = (btn && btn.getAttribute('data-plan-badge')) || '';

      if (boxEl && badgeEl) {
        boxEl.classList.remove('tone-recommended', 'tone-best-value', 'tone-basic', 'tone-enterprise');
        badgeEl.classList.remove('badge-recommended', 'badge-best-value', 'badge-basic', 'badge-enterprise');
        boxEl.classList.add('tone-' + planTone);

        if (badgeText) {
          badgeEl.style.display = 'inline-flex';
          badgeEl.classList.add('badge-' + planTone);
          badgeEl.textContent = badgeText;
        } else {
          badgeEl.style.display = 'none';
          badgeEl.textContent = '';
        }
      }

      titleEl.textContent = (btn && btn.getAttribute('data-plan-title')) || '';
      var rawPrice = ((btn && btn.getAttribute('data-plan-price')) || '').trim();
      var renewalText = ((btn && btn.getAttribute('data-plan-renewal')) || '').trim();
      var priceParts = rawPrice.split(/\s*\/\s*/);
      if (priceParts.length >= 2) {
        priceEl.innerHTML = '';
        var amtSpan = document.createElement('span');
        amtSpan.className = 'plan-feats-mobile-amount';
        amtSpan.textContent = priceParts[0];
        var perSpan = document.createElement('span');
        perSpan.className = 'plan-feats-mobile-period';
        perSpan.textContent = '/ ' + priceParts.slice(1).join(' / ');
        priceEl.appendChild(amtSpan);
        priceEl.appendChild(perSpan);
      } else {
        priceEl.textContent = rawPrice;
      }
      if (renewalText) {
        var renSpan = document.createElement('span');
        renSpan.className = 'ls-plan-renewal-badge';
        renSpan.style.marginTop = '4px';
        renSpan.textContent = renewalText;
        priceEl.appendChild(renSpan);
      }

      ctaEl.className = 'ls-plan-cta plan-feats-mobile-cta ' + (planTone === 'best-value' ? 'ls-plan-cta-premium' : 'ls-plan-cta-standard');
      ctaEl.textContent = (btn && btn.getAttribute('data-plan-cta')) || 'Select Plan';
      ctaEl.setAttribute('href', (btn && btn.getAttribute('data-plan-href')) || '#');

      var cardUl = cardEl ? cardEl.querySelector('ul.ls-plan-features') : null;
      listEl.innerHTML = cardUl ? cardUl.innerHTML : '';

      overlay.classList.add('open');
      overlay.setAttribute('aria-hidden', 'false');
      document.body.style.overflow = 'hidden';
      return true;
    }

    function closeMobilePlanFeaturesModal() {
      var overlay = document.getElementById('planFeatsMobileOverlay');
      if (!overlay) return;
      overlay.classList.remove('open');
      overlay.setAttribute('aria-hidden', 'true');
      document.body.style.overflow = '';
    }

    document.addEventListener('keydown', function(e) {
      if (e.key === 'Escape') {
        closeMobilePlanFeaturesModal();
      }
    });
  </script>
@endonce
