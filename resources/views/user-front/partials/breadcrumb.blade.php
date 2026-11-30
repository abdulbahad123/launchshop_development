@php
  $isUrbanTheme = (!empty($userBs) && $userBs->theme == 'clothing');
  $isFashionTheme = (!empty($userBs) && $userBs->theme == 'fashion');
  $isSkinflowTheme = (!empty($userBs) && $userBs->theme == 'skinflow');
  $isJewelleryTheme = (!empty($userBs) && $userBs->theme == 'jewellery');
  $isPetTheme = (!empty($userBs) && $userBs->theme == 'pet');

  $customBreadcrumb = (!is_null($userBe) && !empty($userBe->breadcrumb) && file_exists(public_path('assets/front/img/user/' . $userBe->breadcrumb)))
    ? asset('assets/front/img/user/' . $userBe->breadcrumb)
    : null;

  if (!is_null($customBreadcrumb)) {
    $breadcrumbBgImg = $customBreadcrumb;
  } elseif ($isUrbanTheme) {
    $breadcrumbBgImg = asset('assets/front/img/shop_banner_bg.png');
  } elseif ($isFashionTheme) {
    $breadcrumbBgImg = asset('assets/front/img/fashion_banner_bg.png');
  } else {
    $breadcrumbBgImg = asset('assets/front/img/default_shop_banner.png');
  }
@endphp

<style>
  @if ($isFashionTheme)
    body.theme-fashion .header.header-fixed {
      background: #ffffff !important;
      box-shadow: 0 2px 14px rgba(15, 23, 42, 0.06);
    }
  @endif

  /* Theme-specific Breadcrumb Top Clearance for Laptop / Desktop (min-width: 992px) */
  @media (min-width: 992px) {
    .theme-pet .page-title-area.header-next {
      padding-top: 175px !important;
      padding-bottom: 50px !important;
    }
    .theme-fashion .page-title-area.header-next {
      margin-top: 112px !important;
      padding-top: 48px !important;
      padding-bottom: 48px !important;
    }
    .theme-furniture .page-title-area.header-next {
      padding-top: 145px !important;
      padding-bottom: 45px !important;
    }
    .theme-clothing .page-title-area.header-next {
      padding-top: 145px !important;
      padding-bottom: 45px !important;
    }
    .theme-jewellery .page-title-area.header-next,
    .theme-skinflow .page-title-area.header-next {
      padding-top: 35px !important;
      padding-bottom: 45px !important;
    }
    .theme-manti .page-title-area.header-next,
    .theme-electronics .page-title-area.header-next,
    .theme-kids .page-title-area.header-next {
      margin-top: 215px !important;
      padding-top: 50px !important;
      padding-bottom: 40px !important;
    }
    .theme-grocery .page-title-area.header-next,
    .theme-grocery2 .page-title-area.header-next,
    .theme-vegetables .page-title-area.header-next {
      padding-top: 50px !important;
      padding-bottom: 40px !important;
    }
  }

  /* Electronics theme large screen (1600px+) header clearance only */
  @media (min-width: 1600px) {
    .theme-electronics .page-title-area.header-next {
      margin-top: 288px !important;
    }
  }

  @media (max-width: 1199.98px) {
    .theme-manti .page-title-area.header-next,
    .theme-electronics .page-title-area.header-next,
    .theme-kids .page-title-area.header-next {
      margin-top: 80px !important;
    }
  }

  /* Theme-specific Breadcrumb Top Clearance for Mobile & Tablet (max-width: 991px) */
  @media (max-width: 991px) {
    .theme-pet .page-title-area.header-next {
      padding-top: 115px !important;
      padding-bottom: 25px !important;
    }
    .theme-fashion .page-title-area.header-next {
      margin-top: 56px !important;
      padding-top: 30px !important;
      padding-bottom: 30px !important;
    }
    .theme-furniture .page-title-area.header-next {
      padding-top: 105px !important;
      padding-bottom: 25px !important;
    }
    .theme-clothing .page-title-area.header-next {
      padding-top: 105px !important;
      padding-bottom: 25px !important;
    }
    .theme-jewellery .page-title-area.header-next,
    .theme-skinflow .page-title-area.header-next {
      padding-top: 100px !important;
      padding-bottom: 25px !important;
    }
    .theme-grocery .page-title-area.header-next,
    .theme-grocery2 .page-title-area.header-next,
    .theme-vegetables .page-title-area.header-next,
    .theme-manti .page-title-area.header-next,
    .theme-electronics .page-title-area.header-next,
    .theme-kids .page-title-area.header-next {
      padding-top: 30px !important;
      padding-bottom: 25px !important;
    }
  }
</style>

<div class="page-title-area header-next" style="background-image: url('{{ $breadcrumbBgImg }}'); background-size: cover; background-position: center center; position: relative;">
  @if(is_null($customBreadcrumb))
    @if($isUrbanTheme)
      <div class="page-title-overlay" style="position: absolute; inset: 0; background: linear-gradient(135deg, rgba(255, 255, 255, 0.4) 0%, rgba(248, 245, 240, 0.65) 100%); pointer-events: none;"></div>
    @elseif($isFashionTheme)
      <div class="page-title-overlay" style="position: absolute; inset: 0; background: linear-gradient(135deg, rgba(255, 255, 255, 0.5) 0%, rgba(250, 247, 242, 0.7) 100%); pointer-events: none;"></div>
    @endif
  @endif
  <img class="bg-img" src="{{ $breadcrumbBgImg }}" data-src="{{ $breadcrumbBgImg }}" alt="Banner" style="display:none;">
  <div class="container position-relative" style="z-index: 2;">
    <div class="row align-items-center justify-content-between">
      @hasSection('breadcrumb_right')
        <div class="col-xl-3 col-lg-3 col-md-4 col-12 mb-3 mb-md-0 shop-breadcrumb-heading-col">
          <div class="content text-start">
            <h2 style="{{ $isUrbanTheme || $isFashionTheme ? 'font-weight: 600; color: #1a1a1a; letter-spacing: -0.3px;' : '' }} word-break: break-word;">@yield('breadcrumb_title')</h2>
            <nav aria-label="breadcrumb">
              <ol class="breadcrumb justify-content-start mb-0" style="background: transparent; padding: 0;">
                <li class="breadcrumb-item"><a
                    href="{{ route('front.user.detail.view', getParam()) }}" style="{{ $isUrbanTheme || $isFashionTheme ? 'color: #666; text-decoration: none;' : '' }}">{{ $keywords['Home'] ?? __('Home') }}</a></li>
                <li class="breadcrumb-item active" aria-current="page" style="{{ $isUrbanTheme || $isFashionTheme ? 'color: #a87d52; font-weight: 500;' : '' }}">
                  @yield('breadcrumb_title')
                </li>
              </ol>
            </nav>
          </div>
        </div>
        <div class="col-xl-9 col-lg-9 col-md-8 col-12 shop-breadcrumb-slider-col">
          @yield('breadcrumb_right')
        </div>
      @else
        <div class="col-xl-7 col-lg-7 col-md-8 col-12">
          <div class="content text-start">
            <h2 style="{{ $isUrbanTheme || $isFashionTheme ? 'font-weight: 600; color: #1a1a1a; letter-spacing: -0.3px;' : '' }} word-break: break-word;">@yield('breadcrumb_title')</h2>
            <nav aria-label="breadcrumb">
              <ol class="breadcrumb justify-content-start mb-0" style="background: transparent; padding: 0;">
                <li class="breadcrumb-item"><a
                    href="{{ route('front.user.detail.view', getParam()) }}" style="{{ $isUrbanTheme || $isFashionTheme ? 'color: #666; text-decoration: none;' : '' }}">{{ $keywords['Home'] ?? __('Home') }}</a></li>
                <li class="breadcrumb-item active" aria-current="page" style="{{ $isUrbanTheme || $isFashionTheme ? 'color: #a87d52; font-weight: 500;' : '' }}">
                  @if (
                      !request()->routeIs('customer.itemcheckout.offline.success') &&
                          !request()->routeIs('customer.success.page') &&
                          !request()->routeIs('front.user.productDetails') &&
                          !request()->routeIs('user-front.blog_details'))
                    @yield('breadcrumb_title')
                  @else
                    @yield('breadcrumb_second_title')
                  @endif
                </li>
              </ol>
            </nav>
          </div>
        </div>
      @endif
    </div>
  </div>
</div>
@if ($isFashionTheme)
<script>
  (function() {
    function adjustFashionBreadcrumbOffset() {
      var banner = document.querySelector('.theme-fashion .page-title-area.header-next');
      var header = document.querySelector('header.header');
      var mobileNav = document.querySelector('.mobile-navbar');
      if (!banner) return;
      var headerH = header ? Math.round(header.getBoundingClientRect().height) : 0;
      var mobileH = mobileNav ? Math.round(mobileNav.getBoundingClientRect().height) : 0;
      var offset = Math.max(headerH, mobileH);
      if (offset > 0) {
        banner.style.setProperty('margin-top', offset + 'px', 'important');
      }
    }
    if (document.readyState === 'loading') {
      document.addEventListener('DOMContentLoaded', adjustFashionBreadcrumbOffset);
    } else {
      adjustFashionBreadcrumbOffset();
    }
    window.addEventListener('load', adjustFashionBreadcrumbOffset);
    window.addEventListener('resize', adjustFashionBreadcrumbOffset);
  })();
</script>
@endif
