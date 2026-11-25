<!-- Fashion (Fashclo) Theme Footer Start (Reference Image 5 Scoped Design) -->
<style>
  .fashion-v2-footer {
    background: #ffffff !important;
    border-top: 1px solid #f0ebe3;
    padding-top: 56px;
    color: #55504a;
  }
  .fashion-v2-footer .fashion-v2-footer-top {
    padding-bottom: 44px;
  }
  .fashion-v2-footer-brand img {
    max-height: 62px;
    max-width: 200px;
    width: auto;
    height: auto;
    object-fit: contain;
    display: block;
    margin-bottom: 12px;
  }
  .fashion-v2-footer-tagline {
    margin: 0;
    font-size: 13.5px;
    line-height: 1.6;
    color: #6e6860;
    max-width: 240px;
  }
  .fashion-v2-footer-widget h4 {
    margin: 0 0 16px;
    font-family: var(--font-family-body, 'Mulish', sans-serif);
    font-size: 15px;
    font-weight: 800;
    color: #161411;
  }
  .fashion-v2-footer-list {
    list-style: none;
    margin: 0;
    padding: 0;
    display: flex;
    flex-direction: column;
    gap: 10px;
  }
  .fashion-v2-footer-list a {
    color: #57524c;
    font-size: 14px;
    font-weight: 500;
    text-decoration: none;
    transition: color 0.2s ease, transform 0.2s ease;
    display: inline-block;
  }
  .fashion-v2-footer-list a:hover {
    color: #c59b5f;
    transform: translateX(2px);
  }
  .fashion-v2-social-links {
    display: flex;
    flex-wrap: wrap;
    gap: 10px;
  }
  .fashion-v2-social-links a {
    width: 36px;
    height: 36px;
    border-radius: 50%;
    background: #2b2723;
    color: #ffffff;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-size: 14px;
    text-decoration: none;
    transition: background 0.2s ease, transform 0.2s ease;
  }
  .fashion-v2-social-links a:hover {
    background: #c59b5f;
    color: #ffffff;
    transform: translateY(-2px);
  }
  .fashion-v2-copy-bar {
    background: #faf3ea;
    border-top: 1px solid rgba(197, 155, 95, 0.14);
    padding: 16px 0;
    font-size: 13px;
    color: #5e5952;
  }
  .fashion-v2-copy-inner {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: center;
    text-align: center;
    gap: 6px;
    line-height: 1.5;
  }
  .fashion-v2-copy-inner p,
  .fashion-v2-copy-inner div,
  .fashion-v2-copy-inner span {
    display: inline !important;
    margin: 0 !important;
  }
  @media (min-width: 768px) {
    .fashion-v2-copy-inner {
      white-space: nowrap;
    }
  }
  body.theme-fashion .go-top {
    background: #c59b5f !important;
    color: #ffffff !important;
    border-radius: 6px !important;
    width: 38px !important;
    height: 38px !important;
    box-shadow: 0 4px 12px rgba(197, 155, 95, 0.35);
  }
</style>

<footer class="fashion-v2-footer">
  <div class="fashion-v2-footer-top">
    <div class="container">
      @php
        $quickMenuLinks = json_decode($userMenus ?? '[]', true);
        if (!is_array($quickMenuLinks)) {
            $quickMenuLinks = [];
        }
        $footerCats = isset($categories) ? collect($categories)->take(5) : collect();
      @endphp
      <div class="row gy-4 gx-xl-5 justify-content-between">
        <div class="col-xl-3 col-lg-3 col-md-6 col-12">
          <div class="fashion-v2-footer-brand">
            <a href="{{ route('front.user.detail.view', getParam()) }}">
              <img src="{{ !empty($footer->footer_logo) ? asset('assets/front/img/footer/' . $footer->footer_logo) : (!empty($userBs->dark_logo) ? asset('assets/front/img/user/' . $userBs->dark_logo) : (!empty($userBs->logo) ? asset('assets/front/img/user/' . $userBs->logo) : asset('assets/front/img/logo.png'))) }}"
                alt="{{ $userBs->website_title ?? 'Logo' }}">
            </a>
            @if (!empty(@$footer->footer_text))
              <p class="fashion-v2-footer-tagline">{{ $footer->footer_text }}</p>
            @endif
          </div>
        </div>

        <div class="col-xl-2 col-lg-2 col-md-3 col-6">
          <div class="fashion-v2-footer-widget">
            <h4>{{ $keywords['Quick Links'] ?? __('Quick Links') }}</h4>
            <ul class="fashion-v2-footer-list">
              @if (count($quickMenuLinks) > 0)
                @foreach (array_slice($quickMenuLinks, 0, 5) as $qLink)
                  @php
                    $qHref = getUserHref($qLink, $userCurrentLang->id);
                  @endphp
                  <li>
                    <a href="{{ $qHref }}" target="{{ $qLink['target'] ?? '_self' }}">{{ $qLink['text'] }}</a>
                  </li>
                @endforeach
              @else
                <li><a href="{{ route('front.user.detail.view', getParam()) }}">{{ $keywords['Home'] ?? __('Home') }}</a></li>
                <li><a href="{{ route('front.user.shop', getParam()) }}">{{ $keywords['Shop'] ?? __('Shop') }}</a></li>
                <li><a href="{{ route('front.user.blogs', getParam()) }}">{{ $keywords['Blog'] ?? __('Blog') }}</a></li>
                <li><a href="{{ route('front.user.contact', getParam()) }}">{{ $keywords['Contact'] ?? __('Contact') }}</a></li>
              @endif
            </ul>
          </div>
        </div>

        <div class="col-xl-2 col-lg-2 col-md-3 col-6">
          <div class="fashion-v2-footer-widget">
            <h4>{{ $keywords['Categories'] ?? __('Categories') }}</h4>
            <ul class="fashion-v2-footer-list">
              @if (count($footerCats) > 0)
                @foreach ($footerCats as $fCat)
                  <li>
                    <a href="{{ route('front.user.shop', [getParam(), 'category=' . $fCat->slug]) }}">{{ $fCat->name }}</a>
                  </li>
                @endforeach
              @else
                <li><a href="{{ route('front.user.shop', getParam()) }}">{{ $keywords['All Products'] ?? __('All Products') }}</a></li>
              @endif
            </ul>
          </div>
        </div>

        <div class="col-xl-2 col-lg-2 col-md-6 col-6">
          <div class="fashion-v2-footer-widget">
            <h4>{{ @$footer->useful_links_title ?? ($keywords['Useful Links'] ?? __('Useful Links')) }}</h4>
            @php
              $fashionPolicyDefs = [
                  'privacy-policy' => [
                      'label' => $keywords['Privacy Policy'] ?? __('Privacy Policy'),
                      'url'   => route('front.user.privacy_policy', getParam()),
                  ],
                  'terms-and-conditions' => [
                      'label' => $keywords['Terms & Conditions'] ?? __('Terms & Conditions'),
                      'url'   => route('front.user.terms_conditions', getParam()),
                  ],
                  'refund-policy' => [
                      'label' => $keywords['Cancellation & Refund Policy'] ?? __('Cancellation & Refund Policy'),
                      'url'   => route('front.user.refund_policy', getParam()),
                  ],
                  'shipping-policy' => [
                      'label' => $keywords['Shipping & Delivery Policy'] ?? __('Shipping & Delivery Policy'),
                      'url'   => route('front.user.shipping_policy', getParam()),
                  ],
              ];

              $dbActivePages = collect([]);
              if (!empty($user) && !empty($userCurrentLang)) {
                  $dbActivePages = \App\Models\User\UserPage::join('user_page_contents', 'user_page_contents.page_id', '=', 'user_pages.id')
                      ->where('user_pages.user_id', $user->id)
                      ->where('user_pages.status', 1)
                      ->where('user_page_contents.language_id', $userCurrentLang->id)
                      ->select('user_page_contents.title', 'user_page_contents.slug')
                      ->orderBy('user_pages.serial_number', 'asc')
                      ->get();
              }

              $fashionUsefulLinks = collect([]);
              $matchedSlugs = [];

              foreach ($fashionPolicyDefs as $pSlug => $pDef) {
                  $matchedPage = $dbActivePages->first(function ($pg) use ($pSlug) {
                      return strtolower((string) $pg->slug) === $pSlug || \Illuminate\Support\Str::contains(strtolower((string) $pg->slug), $pSlug);
                  });
                  if ($matchedPage) {
                      $matchedSlugs[] = $matchedPage->slug;
                      $fashionUsefulLinks->push((object)[
                          'name' => $matchedPage->title,
                          'url'  => $pDef['url'],
                      ]);
                  } else {
                      $fashionUsefulLinks->push((object)[
                          'name' => $pDef['label'],
                          'url'  => $pDef['url'],
                      ]);
                  }
              }

              foreach ($dbActivePages as $extraPage) {
                  if (!in_array($extraPage->slug, $matchedSlugs, true)) {
                      $fashionUsefulLinks->push((object)[
                          'name' => $extraPage->title,
                          'url'  => route('front.user.custom.page', [getParam(), $extraPage->slug]),
                      ]);
                  }
              }
            @endphp
            <ul class="fashion-v2-footer-list">
              @foreach ($fashionUsefulLinks->take(6) as $fUsefulLink)
                <li>
                  <a href="{{ $fUsefulLink->url }}">{{ $fUsefulLink->name }}</a>
                </li>
              @endforeach
            </ul>
          </div>
        </div>

        <div class="col-xl-3 col-lg-3 col-md-6 col-6">
          <div class="fashion-v2-footer-widget">
            <h4>{{ $keywords['Follow Us'] ?? __('Follow Us') }}</h4>
            @if (count($social_medias) > 0)
              <div class="fashion-v2-social-links mb-3">
                @foreach ($social_medias as $social)
                  @php
                    $url = preg_match('/^https?:\/\//', $social->url) ? $social->url : 'http://' . $social->url;
                  @endphp
                  <a href="{{ $url }}" target="_blank" rel="noopener noreferrer">
                    <i class="{{ $social->icon }}"></i>
                  </a>
                @endforeach
              </div>
            @endif
            @includeIf('user-front.partials.pwa-app-button')
          </div>
        </div>
      </div>
    </div>
  </div>

  <div class="fashion-v2-copy-bar">
    <div class="container">
      <div class="fashion-v2-copy-inner">
        <div>
          <span>
            {!! replaceBaseUrl($footer->copyright_text ?? null) ?: ('&copy; ' . date('Y') . ' ' . ($userBs->website_title ?? 'FASHCLO') . '. All rights reserved.') !!}
            <span class="powered-by-link"> | Powered by <a href="https://launchshop.in/" target="_blank" rel="noopener noreferrer" style="color: inherit; text-decoration: underline; font-weight: 600;">launchshop.in</a> | <a href="javascript:void(0)" class="launchshop-disclaimer-trigger" style="color: inherit; text-decoration: underline; font-weight: 600;"><i class="fal fa-shield-alt mr-1"></i> Disclaimer</a></span>
          </span>
        </div>
      </div>
    </div>
  </div>
</footer>
<!-- Fashion (Fashclo) Theme Footer End -->


<div class="mobile-menu-overlay"></div>
<!-- Responsive Mobile Menu -->
<div class="mobile-menu">
  <div class="mobile-menu-wrapper">
    <div class="mobile-menu-top">

      <div class="logo">
        <!-- logo -->
        <a href="{{ route('front.user.detail.view', getParam()) }}" class="logo">
          <img class="lazyload" src="{{ asset('assets/front/images/placeholder.png') }}"
            data-src="{{ !empty(@$userBs->mobile_logo) ? asset('assets/front/img/user/' . @$userBs->mobile_logo) : (!empty(@$userBs->logo) ? asset('assets/front/img/user/' . @$userBs->logo) : asset('assets/front/img/logo.png')) }}" alt="logo">
        </a>
      </div>
      <span class="mobile-menu-close"><i class="fal fa-times"></i></span>

    </div>
  </div>

  <!-- menu-item-action-wrapper -->
  @includeIf('user-front.partials.mobile-menu')
  <!-- menu-item-action-wrapper -->

</div>
<!-- Responsive Mobile Menu -->
