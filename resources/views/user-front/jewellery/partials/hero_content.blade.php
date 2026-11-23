<!-- Home Hero Start -->
<section class="jewellery-hero-section overflow-hidden position-relative">
  <div class="jewellery-hero-slider"
    data-slick='{"arrows": false, "dots": true, "fade": true, "autoplay": true, "autoplaySpeed": 5000, "speed": 1000, "pauseOnHover": false, "cssEase": "cubic-bezier(0.4, 0, 0.2, 1)"}'>
    @if (!empty($hero_sliders) && count($hero_sliders) > 0)
      @foreach ($hero_sliders as $slider)
        @php
          $sliderImage = !empty($slider->img) ? $slider->img : (!empty($slider->image) ? $slider->image : '');
          $sliderUrl = !empty($sliderImage) && file_exists(public_path('assets/front/img/hero_slider/' . $sliderImage))
              ? asset('assets/front/img/hero_slider/' . $sliderImage)
              : asset('assets/user-front/images/jewellery/jewellery_banner1.png');
        @endphp
        <div class="hero-slide-item position-relative">
          <div class="hero-bg-wrap">
            <img class="hero-bg-img"
              src="{{ $sliderUrl }}"
              alt="{{ $slider->title ?? 'Jewellery Banner' }}">
          </div>
          <div class="container position-relative hero-content-container">
            <div class="row align-items-center min-vh-hero">
              <div class="col-xl-6 col-lg-7 col-md-9 col-12">
                <div class="jewellery-hero-content text-start" data-aos="fade-right" data-aos-delay="150">
                  @if (!empty($slider->subtitle))
                    <span class="hero-eyebrow">{{ $slider->subtitle }}</span>
                  @else
                    <span class="hero-eyebrow">{{ $keywords['TIMELESS ELEGANCE'] ?? __('TIMELESS ELEGANCE') }}</span>
                  @endif
                  <h1 class="hero-heading">{{ $slider->title ?? ($keywords['Discover Your Perfect Jewellery'] ?? __('Discover Your Perfect Jewellery')) }}</h1>
                  @if (!empty($slider->text))
                    <p class="hero-description">{{ $slider->text }}</p>
                  @endif
                  @if (!empty($slider->btn_name) && !empty($slider->btn_url))
                    <div class="hero-btn-wrap">
                      <a href="{{ $slider->btn_url }}" class="jewellery-btn-gold">
                        {{ $slider->btn_name }} <i class="fal fa-arrow-right ms-2"></i>
                      </a>
                    </div>
                  @elseif (!empty($slider->btn_url))
                    <div class="hero-btn-wrap">
                      <a href="{{ $slider->btn_url }}" class="jewellery-btn-gold">
                        {{ $keywords['Shop the Collection'] ?? __('Shop the Collection') }} <i class="fal fa-arrow-right ms-2"></i>
                      </a>
                    </div>
                  @else
                    <div class="hero-btn-wrap">
                      <a href="{{ route('front.user.shop', getParam()) }}" class="jewellery-btn-gold">
                        {{ $keywords['Shop the Collection'] ?? __('Shop the Collection') }} <i class="fal fa-arrow-right ms-2"></i>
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
      {{-- Default 3 Smooth Jewellery Hero Slides matching Reference Image 1 --}}
      @php
        $defaultSlides = [
            [
                'image' => asset('assets/user-front/images/jewellery/jewellery_banner1.png'),
                'eyebrow' => $keywords['TIMELESS ELEGANCE'] ?? __('TIMELESS ELEGANCE'),
                'title' => $keywords['Discover Your Perfect Jewellery'] ?? __('Discover Your Perfect Jewellery'),
                'subtitle' => $keywords['Exquisite designs. Unmatched quality. A touch of luxury for every occasion.'] ?? __('Exquisite designs. Unmatched quality. A touch of luxury for every occasion.'),
                'btn_text' => $keywords['Shop the Collection'] ?? __('Shop the Collection'),
                'btn_url' => route('front.user.shop', getParam()),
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
                'eyebrow' => $keywords['LUXURY REDEFINED'] ?? __('LUXURY REDEFINED'),
                'title' => $keywords['Heritage Of Royal Gold & Diamonds'] ?? __('Heritage Of Royal Gold & Diamonds'),
                'subtitle' => $keywords['Graceful designs created to celebrate your most precious memories.'] ?? __('Graceful designs created to celebrate your most precious memories.'),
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
