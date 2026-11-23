<!-- Home Hero Start -->
<section class="home-hero home-hero-8 jewellery-hero-section overflow-hidden header-next position-relative">
  <div class="jewellery-hero-slider"
    data-slick='{"arrows": false, "dots": true, "fade": true, "autoplay": true, "autoplaySpeed": 5000, "speed": 1000, "pauseOnHover": false, "cssEase": "cubic-bezier(0.4, 0, 0.2, 1)"}'>
    @if (!empty($hero_sliders) && count($hero_sliders) > 0)
      @foreach ($hero_sliders as $slider)
        <div class="hero-slide-item position-relative">
          <div class="hero-bg-wrap">
            <img class="hero-bg-img"
              src="{{ asset('assets/front/img/hero-slider/' . $slider->image) }}"
              alt="{{ $slider->title ?? 'Jewellery Banner' }}">
          </div>
          <div class="container position-relative hero-content-container">
            <div class="row align-items-center min-vh-hero">
              <div class="col-xl-6 col-lg-7 col-md-9 col-12">
                <div class="jewellery-hero-content text-start" data-aos="fade-right" data-aos-delay="150">
                  <span class="hero-eyebrow">{{ $keywords['TIMELESS ELEGANCE'] ?? __('TIMELESS ELEGANCE') }}</span>
                  <h1 class="hero-heading">{{ $slider->title }}</h1>
                  @if (!empty($slider->subtitle))
                    <p class="hero-description">{{ $slider->subtitle }}</p>
                  @endif
                  @if (!empty($slider->btn_name) && !empty($slider->btn_url))
                    <div class="hero-btn-wrap">
                      <a href="{{ $slider->btn_url }}" class="jewellery-btn-gold">
                        {{ $slider->btn_name }} <i class="fal fa-arrow-right ms-2"></i>
                      </a>
                    </div>
                  @endif
                </div>
              </div>
            </div>
          </div>
        </div>
      @endforeach
    @else
      {{-- Default 3 Smooth Slider Items using Updated Banner Assets --}}
      @php
        $defaultSlides = [
            [
                'image' => !empty($static_hero_section->background_image)
                    ? asset('assets/front/img/hero-section/' . $static_hero_section->background_image)
                    : asset('assets/user-front/images/jewellery/jewellery_banner1.png'),
                'eyebrow' => $keywords['TIMELESS ELEGANCE'] ?? __('TIMELESS ELEGANCE'),
                'title' => $static_hero_section->title ?? ($keywords['Discover Your Perfect Jewellery'] ?? __('Discover Your Perfect Jewellery')),
                'subtitle' => $static_hero_section->subtitle ?? ($keywords['Exquisite designs. Unmatched quality. A touch of luxury for every occasion.'] ?? __('Exquisite designs. Unmatched quality. A touch of luxury for every occasion.')),
                'btn_text' => !empty($static_hero_section->button_text) ? $static_hero_section->button_text : ($keywords['Shop the Collection'] ?? __('Shop the Collection')),
                'btn_url' => !empty($static_hero_section->button_url) ? $static_hero_section->button_url : route('front.user.shop', getParam()),
            ],
            [
                'image' => asset('assets/user-front/images/jewellery/jewellery_banner2.png'),
                'eyebrow' => $keywords['HANDCRAFTED PERFECTION'] ?? __('HANDCRAFTED PERFECTION'),
                'title' => $keywords['Shine Bright With Pure Elegance'] ?? __('Shine Bright With Pure Elegance'),
                'subtitle' => $keywords['Discover authentic craftsmanship crafted with passion and precision.'] ?? __('Discover authentic craftsmanship crafted with passion and precision.'),
                'btn_text' => $keywords['Explore Collection'] ?? __('Explore Collection'),
                'btn_url' => route('front.user.shop', getParam()),
            ],
            [
                'image' => asset('assets/user-front/images/jewellery/jewellery_banner3.png'),
                'eyebrow' => $keywords['EXCLUSIVE DESIGNS'] ?? __('EXCLUSIVE DESIGNS'),
                'title' => $keywords['A Legacy of Grace and Luxury'] ?? __('A Legacy of Grace and Luxury'),
                'subtitle' => $keywords['Celebrate your unforgettable moments with timeless gold and diamonds.'] ?? __('Celebrate your unforgettable moments with timeless gold and diamonds.'),
                'btn_text' => $keywords['View New Arrivals'] ?? __('View New Arrivals'),
                'btn_url' => route('front.user.shop', getParam()),
            ],
        ];
      @endphp

      @foreach ($defaultSlides as $slide)
        <div class="hero-slide-item position-relative">
          <div class="hero-bg-wrap">
            <img class="hero-bg-img"
              src="{{ $slide['image'] }}"
              alt="{{ $slide['title'] }}">
          </div>
          <div class="container position-relative hero-content-container">
            <div class="row align-items-center min-vh-hero">
              <div class="col-xl-6 col-lg-7 col-md-9 col-12">
                <div class="jewellery-hero-content text-start">
                  <span class="hero-eyebrow">{{ $slide['eyebrow'] }}</span>
                  <h1 class="hero-heading">{{ $slide['title'] }}</h1>
                  <p class="hero-description">{{ $slide['subtitle'] }}</p>
                  <div class="hero-btn-wrap">
                    <a href="{{ $slide['btn_url'] }}" class="jewellery-btn-gold">
                      {{ $slide['btn_text'] }} <i class="fal fa-arrow-right ms-2"></i>
                    </a>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>
      @endforeach
    @endif
  </div>
</section>
<!-- Home Hero End -->
