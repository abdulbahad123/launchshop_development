@extends('user-front.layout')

@section('meta-description', !empty($seo) ? $seo->home_meta_description : '')
@section('meta-keywords', !empty($seo) ? $seo->home_meta_keywords : '')
@section('page-title', $keywords['Home'] ?? __('Home'))
@section('og-meta')
  <!--- For Social Media Share Thumbnail --->
  <meta property="og:title" content="{{ $user->username }}">
  <meta property="og:image" content="{{ !empty($userBs->logo) ? asset('assets/front/img/user/' . $userBs->logo) : '' }}">
  <meta property="og:image:type" content="image/png">
  <meta property="og:image:width" content="1024">
  <meta property="og:image:height" content="1024">
  <!--- For Social Media Share Thumbnail --->
@endsection

@section('content')
  @php
    $additional_section_status = json_decode($userBs->additional_section_status, true);
  @endphp

  <!-- Home Hero Start -->
  @if ($ubs->hero_section == 1)
    @includeIf('user-front.jewellery.partials.hero_content')
    <!-- Home Hero End -->
  @endif

  @if (count($after_hero) > 0)
    @foreach ($after_hero as $cusHero)
      @if (isset($additional_section_status[$cusHero->id]))
        @if ($additional_section_status[$cusHero->id] == 1)
          @php
            $cusHeroContent = App\Models\User\AdditionalSectionContent::where([
                ['language_id', $uLang],
                ['addition_section_id', $cusHero->id],
            ])->first();
          @endphp
          <div class="mt-70">
            @includeIf('user-front.additional-section', [
                'data' => $cusHeroContent,
                'possition' => $cusHero->possition,
            ]);
          </div>
        @endif
      @endif
    @endforeach
  @endif

  @if ($ubs->featuers_section == 1)
    <!-- Trust Features Bar Start (Task 1) -->
    <section class="jewellery-trust-bar py-4 bg-white border-bottom" data-aos="fade-up" data-aos-delay="100">
      <div class="container">
        @php
          $defaultTrustItems = [
              ['icon' => 'fal fa-gem', 'title' => $keywords['Premium Quality'] ?? __('Premium Quality')],
              ['icon' => 'fal fa-shield-check', 'title' => $keywords['Secure Shopping'] ?? __('Secure Shopping')],
              ['icon' => 'fal fa-shipping-fast', 'title' => $keywords['Fast & Free Shipping'] ?? __('Fast & Free Shipping')],
              ['icon' => 'fal fa-gift', 'title' => $keywords['Elegant Gift Packing'] ?? __('Elegant Gift Packing')],
              ['icon' => 'fal fa-headset', 'title' => $keywords['Dedicated Support'] ?? __('Dedicated Support')],
          ];
          $hasCustomSteps = !empty($how_work_steps) && count($how_work_steps) > 0;
        @endphp

        <div class="jewellery-trust-grid">
          @if ($hasCustomSteps)
            @foreach ($how_work_steps as $step)
              <div class="trust-item {{ !$loop->last ? 'has-divider' : '' }}">
                <div class="trust-icon">
                  <i class="{{ $step->icon }}"></i>
                </div>
                <div class="trust-title">{{ $step->title }}</div>
              </div>
            @endforeach
          @else
            @foreach ($defaultTrustItems as $item)
              <div class="trust-item {{ !$loop->last ? 'has-divider' : '' }}">
                <div class="trust-icon">
                  <i class="{{ $item['icon'] }}"></i>
                </div>
                <div class="trust-title">{{ $item['title'] }}</div>
              </div>
            @endforeach
          @endif
        </div>
      </div>
    </section>
    <!-- Trust Features Bar End -->
  @endif


  @if (count($after_featuers) > 0)
    @foreach ($after_featuers as $cusHowWork)
      @if (isset($additional_section_status[$cusHowWork->id]))
        @if ($additional_section_status[$cusHowWork->id] == 1)
          @php
            $cusHowWorkContent = App\Models\User\AdditionalSectionContent::where([
                ['language_id', $uLang],
                ['addition_section_id', $cusHowWork->id],
            ])->first();
          @endphp
          <div class="mt-30">
            @includeIf('user-front.additional-section', [
                'data' => $cusHowWorkContent,
                'possition' => $cusHowWork->possition,
            ]);
          </div>
        @endif
      @endif
    @endforeach
  @endif

  @if ($ubs->category_section == 1)
    <!-- Category Area Start (Task 2) -->
    <section class="jewellery-category-section pt-30 pb-50 overflow-hidden" data-aos="fade-up" data-aos-delay="100">
      <div class="container">
        {{-- Centered Section Header --}}
        <div class="jewellery-section-header text-center mb-40">
          <div class="section-title-wrapper d-inline-flex align-items-center justify-content-center gap-3">
            <span class="gold-accent-line"></span>
            <h2 class="section-main-title mb-0">
              {!! !empty($userSec->category_section_title) ? trim(preg_replace('/\s+/', ' ', strip_tags(html_entity_decode(html_entity_decode($userSec->category_section_title))))) : ($keywords['Explore Top Categories'] ?? __('Explore Top Categories')) !!}
            </h2>
            <span class="gold-accent-line"></span>
          </div>
          <p class="section-subtitle mt-2 mb-0">
            {{ $userSec->category_section_subtitle ?? ($keywords['Find your favourite style'] ?? __('Find your favourite style')) }}
          </p>
        </div>

        @if (count($item_categories) == 0)
          <h5 class="title text-center mb-20 text-muted">
            {{ $keywords['NO CATEGORIES FOUND'] ?? __('NO CATEGORIES FOUND') }}
          </h5>
        @else
          <div class="jewellery-category-slider-wrapper position-relative">
            <div class="category-slider jewellery-cat-slider" id="cat-slider-gold"
              data-slick='{"dots": false, "arrows": true, "loop": true, "autoplay": true, "autoplaySpeed": 3500, "slidesToShow": {{ count($item_categories) >= 6 ? 6 : count($item_categories) }}, "slidesToScroll": 1, "responsive": [{"breakpoint": 1200, "settings": {"slidesToShow": 5}}, {"breakpoint": 992, "settings": {"slidesToShow": 4}}, {"breakpoint": 768, "settings": {"slidesToShow": 3}}, {"breakpoint": 480, "settings": {"slidesToShow": 2}}]}'>
              @foreach ($item_categories as $category)
                <div class="jewellery-cat-slide-item">
                  <a href="{{ route('front.user.shop', [getParam(), 'category' => $category->slug]) }}"
                    class="jewellery-cat-card d-block text-decoration-none">
                    <div class="cat-card-img-wrap">
                      <img class="lazyload cat-card-img"
                        data-src="{{ asset('assets/front/img/user/items/categories/' . $category->image) }}"
                        alt="{{ $category->name }}">
                    </div>
                    <div class="cat-card-info text-center">
                      <div class="cat-card-title-row d-flex align-items-center justify-content-center gap-1">
                        <span class="cat-card-name">{{ $category->name }}</span>
                        <i class="fal fa-chevron-right cat-chevron"></i>
                      </div>
                      @php
                        $category_items_count = ProductCountByCategory($uLang, $category->id);
                        if ($category_items_count == 0) {
                            $category_items_count = \App\Models\User\UserItemContent::where('category_id', $category->id)->count();
                        }
                      @endphp
                      <span class="cat-card-count">{{ $category_items_count }} {{ $category_items_count == 1 ? ($keywords['Available Item'] ?? __('Available Item')) : ($keywords['Available Items'] ?? __('Available Items')) }}</span>
                    </div>
                  </a>
                </div>
              @endforeach
            </div>
          </div>
        @endif
      </div>
    </section>
    <!-- Category Area End -->
  @endif

  @if (count($after_category) > 0)
    @foreach ($after_category as $cusCategory)
      @if (isset($additional_section_status[$cusCategory->id]))
        @if ($additional_section_status[$cusCategory->id] == 1)
          @php
            $cusCategoryContent = App\Models\User\AdditionalSectionContent::where([
                ['language_id', $uLang],
                ['addition_section_id', $cusCategory->id],
            ])->first();
          @endphp
          @includeIf('user-front.additional-section', [
              'data' => $cusCategoryContent,
              'possition' => $cusCategory->possition,
          ]);
        @endif
      @endif
    @endforeach
  @endif

  @if ($ubs->flash_section == 1)
    @include('user-front.jewellery.partials.flash_content')
  @endif

  @if (count($after_flash) > 0)
    @foreach ($after_flash as $cusFlash)
      @if (isset($additional_section_status[$cusFlash->id]))
        @if ($additional_section_status[$cusFlash->id] == 1)
          @php
            $cusFlashContent = App\Models\User\AdditionalSectionContent::where([
                ['language_id', $uLang],
                ['addition_section_id', $cusFlash->id],
            ])->first();
          @endphp
          @includeIf('user-front.additional-section', [
              'data' => $cusFlashContent,
              'possition' => $cusFlash->possition,
          ]);
        @endif
      @endif
    @endforeach
  @endif

  @if ($ubs->middle_banner_section == 1)
    <!-- Promotional Dual Banners Section Start (Task 4) -->
    <section class="jewellery-promo-section py-40 overflow-hidden">
      <div class="container">
        @php
          $middleBanners = !empty($banners) ? $banners->where('position', 'middle')->values() : collect();
          if ($middleBanners->isEmpty() && !empty($banners) && $banners->isNotEmpty()) {
              $middleBanners = $banners->values();
          }
          $bCount = count($middleBanners);
        @endphp

        <div class="row gx-xl-4 gx-3">
          {{-- Banner 1: Full Background Golden Diamond Ring Card --}}
          @php
            $b1 = $bCount > 0 ? $middleBanners[0] : null;
            $b1_title = !empty($b1->title) ? $b1->title : ($keywords['Sparkle More Save More'] ?? __('Sparkle More Save More'));
            $b1_sub = !empty($b1->subtitle) ? $b1->subtitle : ($keywords['Flat 20% OFF'] ?? __('Flat 20% OFF'));
            $b1_btn = !empty($b1->button_text) ? $b1->button_text : ($keywords['Shop Discount'] ?? __('Shop Discount'));
            $b1_url = !empty($b1->banner_url) ? $b1->banner_url : route('front.user.shop', getParam());
            
            $b1_img = asset('assets/user-front/images/jewellery/Golden Diamond Ring on Silky Fabric.png');
            if (!empty($b1->banner_img) && file_exists(public_path('assets/front/img/user/banners/' . $b1->banner_img))) {
                $b1_img = asset('assets/front/img/user/banners/' . $b1->banner_img);
            }
          @endphp

          <div class="col-lg-6 col-12 mb-30" data-aos="fade-right" data-aos-delay="100">
            <div class="jewellery-promo-card promo-card-full-bg position-relative overflow-hidden"
              style="background-image: url('{{ $b1_img }}');">

              <div class="promo-content-wrap position-relative z-2">
                <h3 class="promo-heading {{ empty($b1->title_color) ? 'text-dark' : '' }}" @if(!empty($b1->title_color)) style="color: {{ format_color($b1->title_color) }} !important;" @endif>{{ $b1_title }}</h3>
                <div class="promo-highlight-gold" @if(!empty($b1->subtitle_color)) style="color: {{ format_color($b1->subtitle_color) }} !important;" @endif>{{ $b1_sub }}</div>
                <p class="promo-subtext text-muted mb-3">{{ $keywords['On Selected Jewellery'] ?? __('On Selected Jewellery') }}</p>
                <a href="{{ $b1_url }}" class="promo-btn-dark" style="@if(!empty($b1->btn_bg_color)) background: {{ format_color($b1->btn_bg_color) }} !important; background-color: {{ format_color($b1->btn_bg_color) }} !important; border-color: {{ format_color($b1->btn_bg_color) }} !important; @endif @if(!empty($b1->btn_font_color)) color: {{ format_color($b1->btn_font_color) }} !important; @endif">
                  {{ $b1_btn }} <i class="fal fa-arrow-right ms-2"></i>
                </a>
              </div>
            </div>
          </div>

          {{-- Banner 2: Full Background Emerald Satin Necklace Card --}}
          @php
            $b2 = $bCount > 1 ? $middleBanners[1] : null;
            $b2_title = !empty($b2->title) ? $b2->title : ($keywords['Traditional Elegance Timeless Beauty'] ?? __('Traditional Elegance Timeless Beauty'));
            $b2_sub = !empty($b2->subtitle) ? $b2->subtitle : ($keywords['Classic Designs for Every Celebration'] ?? __('Classic Designs for Every Celebration'));
            $b2_btn = !empty($b2->button_text) ? $b2->button_text : ($keywords['Explore Now'] ?? __('Explore Now'));
            $b2_url = !empty($b2->banner_url) ? $b2->banner_url : route('front.user.shop', getParam());
            
            $b2_img = asset('assets/user-front/images/jewellery/Emerald Satin Temple Gold Necklace.png');
            if (!empty($b2->banner_img) && file_exists(public_path('assets/front/img/user/banners/' . $b2->banner_img))) {
                $b2_img = asset('assets/front/img/user/banners/' . $b2->banner_img);
            }
          @endphp

          <div class="col-lg-6 col-12 mb-30" data-aos="fade-left" data-aos-delay="150">
            <div class="jewellery-promo-card promo-card-full-bg position-relative overflow-hidden"
              style="background-image: url('{{ $b2_img }}');">

              <div class="promo-content-wrap position-relative z-2">
                <h3 class="promo-heading {{ empty($b2->title_color) ? 'text-gold' : '' }}" @if(!empty($b2->title_color)) style="color: {{ format_color($b2->title_color) }} !important;" @endif>{{ $b2_title }}</h3>
                <p class="promo-subtext text-light-muted mb-4" @if(!empty($b2->subtitle_color)) style="color: {{ format_color($b2->subtitle_color) }} !important;" @endif>{{ $b2_sub }}</p>
                <a href="{{ $b2_url }}" class="promo-btn-outline-gold" style="@if(!empty($b2->btn_bg_color)) background: {{ format_color($b2->btn_bg_color) }} !important; background-color: {{ format_color($b2->btn_bg_color) }} !important; border-color: {{ format_color($b2->btn_bg_color) }} !important; @endif @if(!empty($b2->btn_font_color)) color: {{ format_color($b2->btn_font_color) }} !important; @endif">
                  {{ $b2_btn }} <i class="fal fa-arrow-right ms-2"></i>
                </a>
              </div>
            </div>
          </div>

          {{-- Any remaining middle banners (if merchant configured 3+) --}}
          @if ($bCount > 2)
            @for ($k = 2; $k < $bCount; $k++)
              @php
                $bk = $middleBanners[$k];
                $isEven = $k % 2 == 0;
              @endphp
              <div class="col-lg-6 col-12 mb-30" data-aos="fade-up" data-aos-delay="200">
                <div class="jewellery-promo-card {{ $isEven ? 'promo-cream' : 'promo-emerald' }} position-relative overflow-hidden">
                  <div class="row align-items-center h-100 gx-0">
                    <div class="col-sm-7 col-12 promo-content-col">
                      <div class="promo-text-wrap">
                        <h3 class="promo-heading {{ $isEven ? 'text-dark' : 'text-gold' }}">{{ $bk->title }}</h3>
                        <div class="{{ $isEven ? 'promo-highlight-gold' : 'promo-subtext text-light-muted' }} mb-3">{{ $bk->subtitle }}</div>
                        @if (!empty($bk->button_text) && !empty($bk->banner_url))
                          <a href="{{ $bk->banner_url }}" class="{{ $isEven ? 'promo-btn-dark' : 'promo-btn-outline-gold' }}">
                            {{ $bk->button_text }} <i class="fal fa-arrow-right ms-2"></i>
                          </a>
                        @endif
                      </div>
                    </div>
                    <div class="col-sm-5 col-12 promo-img-col text-end">
                      <img class="lazyload promo-art-img"
                        data-src="{{ asset('assets/front/img/user/banners/' . $bk->banner_img) }}"
                        alt="{{ $bk->title }}">
                    </div>
                  </div>
                </div>
              </div>
            @endfor
          @endif

        </div>
      </div>
    </section>
    <!-- Promotional Dual Banners Section End -->
  @endif

  @if (count($after_middle_banner) > 0)
    @foreach ($after_middle_banner as $cusMiddleBanner)
      @if (isset($additional_section_status[$cusMiddleBanner->id]))
        @if ($additional_section_status[$cusMiddleBanner->id] == 1)
          @php
            $cusMiddleBannerContent = App\Models\User\AdditionalSectionContent::where([
                ['language_id', $uLang],
                ['addition_section_id', $cusMiddleBanner->id],
            ])->first();
          @endphp
          @includeIf('user-front.additional-section', [
              'data' => $cusMiddleBannerContent,
              'possition' => $cusMiddleBanner->possition,
          ]);
        @endif
      @endif
    @endforeach
  @endif

  @if ($ubs->top_selling_section == 1)
    @includeIf('user-front.jewellery.partials.best_selling_content')
  @endif

  @if (count($after_top_selling) > 0)
    @foreach ($after_top_selling as $cusTopSelling)
      @if (isset($additional_section_status[$cusTopSelling->id]))
        @if ($additional_section_status[$cusTopSelling->id] == 1)
          @php
            $cusTopSellingContent = App\Models\User\AdditionalSectionContent::where([
                ['language_id', $uLang],
                ['addition_section_id', $cusTopSelling->id],
            ])->first();
          @endphp
          @includeIf('user-front.additional-section', [
              'data' => $cusTopSellingContent,
              'possition' => $cusTopSelling->possition,
          ]);
        @endif
      @endif
    @endforeach
  @endif

  @if ($ubs->featured_section == 1)
    @includeIf('user-front.jewellery.partials.featured_content')
  @endif

  @if (count($after_featured) > 0)
    @foreach ($after_featured as $cusFeatured)
      @if (isset($additional_section_status[$cusFeatured->id]))
        @if ($additional_section_status[$cusFeatured->id] == 1)
          @php
            $cusFeaturedContent = App\Models\User\AdditionalSectionContent::where([
                ['language_id', $uLang],
                ['addition_section_id', $cusFeatured->id],
            ])->first();
          @endphp
          @includeIf('user-front.additional-section', [
              'data' => $cusFeaturedContent,
              'possition' => $cusFeatured->possition,
          ]);
        @endif
      @endif
    @endforeach
  @endif

  @for ($i = 0; $i < count($tabs); $i++)
    @include('user-front.jewellery.partials.product-section-content')
  @endfor

  @if (count($after_product) > 0)
    @foreach ($after_product as $cusProduct)
      @if (isset($additional_section_status[$cusProduct->id]))
        @if ($additional_section_status[$cusProduct->id] == 1)
          @php
            $cusProductContent = App\Models\User\AdditionalSectionContent::where([
                ['language_id', $uLang],
                ['addition_section_id', $cusProduct->id],
            ])->first();
          @endphp
          @includeIf('user-front.additional-section', [
              'data' => $cusProductContent,
              'possition' => $cusProduct->possition,
          ]);
        @endif
      @endif
    @endforeach
  @endif

  {{-- Variation Modal Starts --}}
  @include('user-front.partials.variation-modal')
  {{-- Variation Modal Ends --}}

  <!-- Quick View Modal Start -->
  <div class="modal custom-modal quick-view-modal fade" id="quickViewModal" tabindex="-1"
    aria-labelledby="quickViewModal">
    <div class="modal-dialog modal-dialog-centered modal-xl">
      <div class="modal-content radius-sm">
        <button type="button" class="close_modal_btn" data-bs-dismiss="modal" aria-label="Close"><i
            class="fal fa-times"></i></button>
        <div class="modal-body">
          <div class="product-single-default">
            <div class="row gx-0" id="quickViewModalContent">

            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
  <!-- Quick View Modal End -->
@endsection

@section('scripts')
  <script>
    $(document).ready(function() {
      // Initialize Jewellery Hero Slider
      if ($('.jewellery-hero-slider').length > 0 && !$('.jewellery-hero-slider').hasClass('slick-initialized')) {
        $('.jewellery-hero-slider').slick({
          arrows: false,
          dots: true,
          fade: true,
          autoplay: true,
          autoplaySpeed: 5000,
          speed: 1000,
          pauseOnHover: false,
          cssEase: 'cubic-bezier(0.4, 0, 0.2, 1)',
          rtl: $('html').attr('dir') === 'rtl'
        });
      }

      // Initialize Jewellery Category Slider
      if ($('.jewellery-cat-slider').length > 0 && !$('.jewellery-cat-slider').hasClass('slick-initialized')) {
        $('.jewellery-cat-slider').slick({
          dots: false,
          arrows: true,
          prevArrow: '<button type="button" class="slick-prev"><i class="fal fa-chevron-left"></i></button>',
          nextArrow: '<button type="button" class="slick-next"><i class="fal fa-chevron-right"></i></button>',
          infinite: true,
          autoplay: true,
          autoplaySpeed: 3500,
          slidesToShow: 6,
          slidesToScroll: 1,
          rtl: $('html').attr('dir') === 'rtl',
          responsive: [
            {
              breakpoint: 1200,
              settings: {
                slidesToShow: 5
              }
            },
            {
              breakpoint: 992,
              settings: {
                slidesToShow: 4
              }
            },
            {
              breakpoint: 768,
              settings: {
                slidesToShow: 3
              }
            },
            {
              breakpoint: 480,
              settings: {
                slidesToShow: 2
              }
            }
          ]
        });
      }
    });
  </script>
@endsection
