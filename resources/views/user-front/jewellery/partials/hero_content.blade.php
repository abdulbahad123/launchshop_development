<!-- Home Hero Start -->
<section class="jewellery-hero-section overflow-hidden position-relative">
  <div class="jewellery-hero-slider"
    data-slick='{"arrows": false, "dots": true, "fade": true, "autoplay": true, "autoplaySpeed": 5000, "speed": 1000, "pauseOnHover": false, "cssEase": "cubic-bezier(0.4, 0, 0.2, 1)"}'>
    @php
      $slides = [];

      // 1. If merchant has sliders in the Sliders table (HeroSlider), use them directly
      if (!empty($hero_sliders) && count($hero_sliders) > 0) {
          foreach ($hero_sliders as $slider) {
              $sImg = !empty($slider->img) ? $slider->img : (!empty($slider->image) ? $slider->image : '');
              if (!empty($sImg) && file_exists(public_path('assets/front/img/hero_slider/' . $sImg))) {
                  $sUrl = asset('assets/front/img/hero_slider/' . $sImg);
              } elseif (!empty($sImg) && file_exists(public_path('assets/user-front/images/jewellery/' . $sImg))) {
                  $sUrl = asset('assets/user-front/images/jewellery/' . $sImg);
              } elseif (!empty($sImg) && file_exists(public_path('assets/front/img/hero-section/' . $sImg))) {
                  $sUrl = asset('assets/front/img/hero-section/' . $sImg);
              } else {
                  $sUrl = asset('assets/front/img/hero_slider/jewellery_banner1.png');
              }

              $slides[] = [
                  'image' => $sUrl,
                  'eyebrow' => !empty($slider->subtitle) ? $slider->subtitle : ($keywords['HANDCRAFTED PERFECTION'] ?? __('HANDCRAFTED PERFECTION')),
                  'title' => $slider->title ?? '',
                  'subtitle' => !empty($slider->text) ? $slider->text : '',
                  'title_color' => !empty($slider->title_color) ? format_color($slider->title_color) : '',
                  'subtitle_color' => !empty($slider->subtitle_color) ? format_color($slider->subtitle_color) : (!empty($slider->text_color) ? format_color($slider->text_color) : ''),
                  'btn_bg_color' => !empty($slider->btn_bg_color) ? format_color($slider->btn_bg_color) : '',
                  'btn_font_color' => !empty($slider->btn_font_color) ? format_color($slider->btn_font_color) : '',
                  'btn_text' => !empty($slider->btn_name) ? $slider->btn_name : ($keywords['Shop the Collection'] ?? __('Shop the Collection')),
                  'btn_url' => !empty($slider->btn_url)
                      ? (str_starts_with($slider->btn_url, 'http') || str_starts_with($slider->btn_url, '/')
                          ? $slider->btn_url
                          : route('front.user.shop', getParam()))
                      : route('front.user.shop', getParam()),
              ];
          }
      } elseif (!empty($static_hero_section) && !empty($static_hero_section->background_image) && file_exists(public_path('assets/front/img/hero-section/' . $static_hero_section->background_image))) {
          // Fallback: Merchant configured a single static hero banner
          $slides[] = [
              'image' => asset('assets/front/img/hero-section/' . $static_hero_section->background_image),
              'eyebrow' => $keywords['TIMELESS ELEGANCE'] ?? __('TIMELESS ELEGANCE'),
              'title' => !empty($static_hero_section->title) ? $static_hero_section->title : ($keywords['Discover Your Perfect Jewellery'] ?? __('Discover Your Perfect Jewellery')),
              'subtitle' => !empty($static_hero_section->subtitle) ? $static_hero_section->subtitle : '',
              'btn_text' => !empty($static_hero_section->button_text) ? $static_hero_section->button_text : ($keywords['Shop the Collection'] ?? __('Shop the Collection')),
              'btn_url' => !empty($static_hero_section->button_url)
                  ? (str_starts_with($static_hero_section->button_url, 'http') || str_starts_with($static_hero_section->button_url, '/')
                      ? $static_hero_section->button_url
                      : route('front.user.shop', getParam()))
                  : route('front.user.shop', getParam()),
          ];
          $slides[] = [
              'image' => asset('assets/front/img/hero_slider/jewellery_banner2.png'),
              'eyebrow' => $keywords['HANDCRAFTED PERFECTION'] ?? __('HANDCRAFTED PERFECTION'),
              'title' => $keywords['Shine Bright With Pure Elegance'] ?? __('Shine Bright With Pure Elegance'),
              'subtitle' => $keywords['Discover authentic craftsmanship crafted with passion and precision.'] ?? __('Discover authentic craftsmanship crafted with passion and precision.'),
              'btn_text' => $keywords['Explore Collection'] ?? __('Explore Collection'),
              'btn_url' => route('front.user.shop', getParam()),
          ];
          $slides[] = [
              'image' => asset('assets/front/img/hero_slider/jewellery_banner3.png'),
              'eyebrow' => $keywords['LUXURY REDEFINED'] ?? __('LUXURY REDEFINED'),
              'title' => $keywords['Heritage Of Royal Gold & Diamonds'] ?? __('Heritage Of Royal Gold & Diamonds'),
              'subtitle' => $keywords['Graceful designs created to celebrate your most precious memories.'] ?? __('Graceful designs created to celebrate your most precious memories.'),
              'btn_text' => $keywords['View New Arrivals'] ?? __('View New Arrivals'),
              'btn_url' => route('front.user.shop', getParam()),
          ];
      } else {
          // Default initial 3 jewellery slides
          $slides[] = [
              'image' => asset('assets/front/img/hero_slider/jewellery_banner1.png'),
              'eyebrow' => $keywords['TIMELESS ELEGANCE'] ?? __('TIMELESS ELEGANCE'),
              'title' => $keywords['Discover Your Perfect Jewellery'] ?? __('Discover Your Perfect Jewellery'),
              'subtitle' => $keywords['Exquisite designs. Unmatched quality. A touch of luxury for every occasion.'] ?? __('Exquisite designs. Unmatched quality. A touch of luxury for every occasion.'),
              'btn_text' => $keywords['Shop the Collection'] ?? __('Shop the Collection'),
              'btn_url' => route('front.user.shop', getParam()),
          ];
          $slides[] = [
              'image' => asset('assets/front/img/hero_slider/jewellery_banner2.png'),
              'eyebrow' => $keywords['HANDCRAFTED PERFECTION'] ?? __('HANDCRAFTED PERFECTION'),
              'title' => $keywords['Shine Bright With Pure Elegance'] ?? __('Shine Bright With Pure Elegance'),
              'subtitle' => $keywords['Discover authentic craftsmanship crafted with passion and precision.'] ?? __('Discover authentic craftsmanship crafted with passion and precision.'),
              'btn_text' => $keywords['Explore Collection'] ?? __('Explore Collection'),
              'btn_url' => route('front.user.shop', getParam()),
          ];
          $slides[] = [
              'image' => asset('assets/front/img/hero_slider/jewellery_banner3.png'),
              'eyebrow' => $keywords['LUXURY REDEFINED'] ?? __('LUXURY REDEFINED'),
              'title' => $keywords['Heritage Of Royal Gold & Diamonds'] ?? __('Heritage Of Royal Gold & Diamonds'),
              'subtitle' => $keywords['Graceful designs created to celebrate your most precious memories.'] ?? __('Graceful designs created to celebrate your most precious memories.'),
              'btn_text' => $keywords['View New Arrivals'] ?? __('View New Arrivals'),
              'btn_url' => route('front.user.shop', getParam()),
          ];
      }
    @endphp

    @foreach ($slides as $slide)
      <div class="hero-slide-item position-relative">
        {{-- Desktop Full-Width Background Image --}}
        <div class="hero-bg-wrap d-none d-md-block">
          <img class="hero-bg-img"
            src="{{ $slide['image'] }}"
            alt="{{ $slide['title'] }}">
        </div>

        <div class="container position-relative hero-content-container">
          <div class="row align-items-center">
            <div class="col-xl-6 col-lg-7 col-md-8 col-12">
              <div class="jewellery-hero-content text-start" data-aos="fade-right" data-aos-delay="150">
                <span class="hero-eyebrow" @if(!empty($slide['subtitle_color'])) style="color: {{ format_color($slide['subtitle_color']) }} !important;" @endif>{{ $slide['eyebrow'] }}</span>
                <h1 class="hero-heading" @if(!empty($slide['title_color'])) style="color: {{ format_color($slide['title_color']) }} !important;" @endif>{{ $slide['title'] }}</h1>
                @if (!empty($slide['subtitle']))
                  <p class="hero-description" @if(!empty($slide['subtitle_color'])) style="color: {{ format_color($slide['subtitle_color']) }} !important;" @endif>{{ $slide['subtitle'] }}</p>
                @endif
                <div class="hero-btn-wrap">
                  <a href="{{ $slide['btn_url'] }}" class="jewellery-btn-gold" style="@if(!empty($slide['btn_bg_color'])) background: {{ format_color($slide['btn_bg_color']) }} !important; background-color: {{ format_color($slide['btn_bg_color']) }} !important; border-color: {{ format_color($slide['btn_bg_color']) }} !important; @endif @if(!empty($slide['btn_font_color'])) color: {{ format_color($slide['btn_font_color']) }} !important; @endif">
                    {{ $slide['btn_text'] }} <i class="fal fa-arrow-right ms-2"></i>
                  </a>
                </div>
              </div>
            </div>
          </div>

          {{-- Mobile Banner Image Box (Placed below content on mobile view, matching Reference Image 4) --}}
          <div class="hero-mobile-img-box d-block d-md-none">
            <img class="hero-mobile-img"
              src="{{ $slide['image'] }}"
              alt="{{ $slide['title'] }}">
          </div>
        </div>
      </div>
    @endforeach
  </div>
</section>
<!-- Home Hero End -->
