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

@php
  $additional_section_status = json_decode($userBs->additional_section_status, true);
@endphp

@section('styles')
<style>
  /* --- Facilo (Fashion) Theme Scoped Storefront UI/UX --- */
  body.theme-fashion .header.header-fixed {
    background: rgba(255, 255, 255, 0.98) !important;
    box-shadow: 0 2px 14px rgba(15, 23, 42, 0.06);
  }

  /* Hero Section (Reference Image 1) */
  .fashion-v2-hero {
    position: relative;
    width: 100%;
    overflow: hidden;
    background: #1b1814;
    margin-top: 112px;
  }
  @media (max-width: 1199.98px) {
    .fashion-v2-hero {
      margin-top: 68px;
    }
  }
  .fashion-v2-hero-slider {
    margin-bottom: 0 !important;
  }
  .fashion-v2-hero-slide {
    position: relative;
    min-height: 540px;
    display: flex !important;
    align-items: center;
    background: #1b1814;
    overflow: hidden;
  }
  .fashion-v2-hero-bg {
    position: absolute;
    inset: 0;
    width: 100%;
    height: 100%;
    object-fit: cover;
    object-position: center top;
    z-index: 0;
  }
  .fashion-v2-hero-overlay {
    position: absolute;
    inset: 0;
    background: linear-gradient(90deg, rgba(18, 17, 14, 0.90) 0%, rgba(18, 17, 14, 0.68) 46%, rgba(18, 17, 14, 0.14) 100%);
    z-index: 1;
    pointer-events: none;
  }
  .fashion-v2-hero-inner {
    position: relative;
    z-index: 2;
    width: 100%;
    padding: 72px 0 84px;
  }
  .fashion-v2-hero-copy {
    max-width: 560px;
  }
  .fashion-v2-hero-kicker {
    display: inline-flex;
    align-items: center;
    gap: 14px;
    color: #f3efe8;
    font-size: 13px;
    font-weight: 600;
    letter-spacing: 0.14em;
    text-transform: uppercase;
    margin-bottom: 14px;
  }
  .fashion-v2-hero-kicker::after {
    content: "";
    display: inline-block;
    width: 38px;
    height: 2px;
    background: #dfb261;
  }
  .fashion-v2-hero-title {
    color: #ffffff;
    font-family: var(--font-family-body, 'Mulish', sans-serif);
    font-size: clamp(2rem, 3.5vw, 3.25rem);
    font-weight: 800;
    line-height: 1.15;
    margin-bottom: 16px;
  }
  .fashion-v2-hero-text {
    color: rgba(255, 255, 255, 0.86);
    font-size: 16px;
    line-height: 1.6;
    max-width: 470px;
    margin-bottom: 28px;
  }
  .fashion-v2-hero-btn {
    display: inline-flex;
    align-items: center;
    gap: 10px;
    padding: 13px 28px;
    border-radius: 50px;
    background: #dfb261;
    color: #161411;
    font-size: 15px;
    font-weight: 700;
    text-decoration: none;
    transition: transform 0.2s ease, box-shadow 0.2s ease, filter 0.2s ease;
    box-shadow: 0 8px 20px rgba(0, 0, 0, 0.25);
  }
  .fashion-v2-hero-btn:hover {
    color: #161411;
    transform: translateY(-2px);
    filter: brightness(1.05);
  }
  .fashion-v2-hero-slider .slick-arrow {
    position: absolute;
    top: 50%;
    transform: translateY(-50%);
    z-index: 4;
    width: 44px;
    height: 44px;
    border-radius: 50%;
    border: 1px solid rgba(255, 255, 255, 0.22);
    background: rgba(0, 0, 0, 0.45);
    color: #ffffff;
    display: inline-flex !important;
    align-items: center;
    justify-content: center;
    font-size: 16px;
    transition: background 0.2s ease, border-color 0.2s ease;
  }
  .fashion-v2-hero-slider .slick-arrow:hover {
    background: #dfb261;
    border-color: #dfb261;
    color: #161411;
  }
  .fashion-v2-hero-slider .slick-prev { left: 22px; }
  .fashion-v2-hero-slider .slick-next { right: 22px; }
  .fashion-v2-hero-slider .slick-dots {
    position: absolute;
    bottom: 22px;
    left: 50%;
    transform: translateX(-50%);
    z-index: 4;
    display: flex !important;
    align-items: center;
    gap: 8px;
    margin: 0;
    padding: 0;
    list-style: none;
  }
  .fashion-v2-hero-slider .slick-dots li button {
    width: 11px;
    height: 11px;
    padding: 0;
    border-radius: 50%;
    border: 0;
    font-size: 0;
    background: rgba(255, 255, 255, 0.72);
    transition: all 0.25s ease;
  }
  .fashion-v2-hero-slider .slick-dots li.slick-active button {
    background: #dfb261;
    transform: scale(1.18);
  }
  @media (max-width: 991.98px) {
    .fashion-v2-hero-slide { min-height: 440px; }
    .fashion-v2-hero-slider .slick-prev { left: 12px; }
    .fashion-v2-hero-slider .slick-next { right: 12px; }
  }
  @media (max-width: 575.98px) {
    .fashion-v2-hero-slide { min-height: 390px; }
    .fashion-v2-hero-overlay {
      background: linear-gradient(180deg, rgba(18, 17, 14, 0.55) 0%, rgba(18, 17, 14, 0.85) 100%);
    }
    .fashion-v2-hero-inner { padding: 48px 0 64px; }
    .fashion-v2-hero-slider .slick-arrow { width: 36px; height: 36px; font-size: 13px; }
  }

  /* Section 2: 6-Tile Banner Strip (Reference Image 3 replacing Image 2) */
  .fashion-v2-collections {
    padding: 46px 0 28px;
    background: #ffffff;
  }
  .fashion-v2-coll-grid {
    display: grid;
    grid-template-columns: repeat(6, minmax(0, 1fr));
    gap: 18px;
  }
  .fashion-v2-coll-grid.is-fewer-tiles {
    grid-template-columns: repeat(auto-fit, minmax(165px, 1fr));
  }
  .fashion-v2-coll-card {
    background: #faf3ea;
    border: 1px solid rgba(197, 155, 95, 0.16);
    border-radius: 14px;
    padding: 18px 14px 16px;
    text-align: center;
    text-decoration: none;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: space-between;
    transition: transform 0.25s ease, box-shadow 0.25s ease, border-color 0.25s ease;
  }
  .fashion-v2-coll-card:hover {
    transform: translateY(-4px);
    box-shadow: 0 10px 24px rgba(24, 18, 11, 0.08);
    border-color: rgba(197, 155, 95, 0.45);
  }
  .fashion-v2-coll-img {
    width: 100%;
    height: 112px;
    display: flex;
    align-items: center;
    justify-content: center;
    margin-bottom: 12px;
    overflow: hidden;
  }
  .fashion-v2-coll-img img {
    max-width: 100%;
    max-height: 100%;
    object-fit: contain;
    transition: transform 0.3s ease;
  }
  .fashion-v2-coll-card:hover .fashion-v2-coll-img img {
    transform: scale(1.06);
  }
  .fashion-v2-coll-title {
    margin: 0;
    font-family: var(--font-family-body, 'Mulish', sans-serif);
    font-size: 15px;
    font-weight: 700;
    line-height: 1.3;
    color: #1f1f1f;
  }
  @media (max-width: 1199.98px) {
    .fashion-v2-coll-grid,
    .fashion-v2-coll-grid.is-fewer-tiles {
      grid-template-columns: repeat(3, minmax(0, 1fr));
    }
  }
  @media (max-width: 575.98px) {
    .fashion-v2-collections { padding: 28px 0 18px; }
    .fashion-v2-coll-grid,
    .fashion-v2-coll-grid.is-fewer-tiles {
      grid-template-columns: repeat(2, minmax(0, 1fr));
      gap: 12px;
    }
    .fashion-v2-coll-img { height: 92px; }
  }

  /* Shared Centered Heading with Flanking Lines (Reference Images 4 & 6) */
  .fashion-v2-section-head {
    text-align: center;
    margin-bottom: 34px;
  }
  .fashion-v2-section-title-row {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 18px;
    max-width: 100%;
  }
  .fashion-v2-section-title-row::before,
  .fashion-v2-section-title-row::after {
    content: "";
    display: inline-block;
    width: 48px;
    height: 2px;
    background: #c59b5f;
    flex-shrink: 0;
  }
  .fashion-v2-section-title-row h2 {
    margin: 0;
    font-family: var(--font-family-body, 'Mulish', sans-serif);
    font-size: clamp(1.5rem, 2.3vw, 2rem);
    font-weight: 800;
    color: #161411;
    letter-spacing: -0.02em;
  }
  .fashion-v2-section-sub {
    margin: 8px 0 0;
    color: #6b6660;
    font-size: 14px;
    font-weight: 500;
  }
  @media (max-width: 575.98px) {
    .fashion-v2-section-title-row::before,
    .fashion-v2-section-title-row::after {
      width: 24px;
    }
  }

  /* Section 3: Shop by Category (Reference Image 4) */
  .fashion-v2-categories {
    padding: 36px 0 64px;
    background: #ffffff;
  }
  .fashion-v2-cat-slide {
    padding: 0 10px;
  }
  .fashion-v2-cat-card {
    position: relative;
    display: block;
    height: 265px;
    border-radius: 14px;
    overflow: hidden;
    background: #ede8e1;
    text-decoration: none;
    box-shadow: 0 6px 18px rgba(17, 17, 17, 0.06);
  }
  .fashion-v2-cat-card img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    transition: transform 0.45s ease;
  }
  .fashion-v2-cat-card:hover img {
    transform: scale(1.06);
  }
  .fashion-v2-cat-overlay {
    position: absolute;
    inset: 0;
    background: linear-gradient(180deg, rgba(16, 15, 13, 0) 42%, rgba(16, 15, 13, 0.84) 100%);
    display: flex;
    flex-direction: column;
    justify-content: flex-end;
    padding: 18px 20px;
  }
  .fashion-v2-cat-name {
    margin: 0 0 8px;
    color: #ffffff;
    font-family: var(--font-family-body, 'Mulish', sans-serif);
    font-size: 21px;
    font-weight: 700;
    line-height: 1.2;
  }
  .fashion-v2-cat-cta {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    width: fit-content;
    padding: 5px 12px;
    border-radius: 50px;
    background: rgba(20, 18, 15, 0.55);
    backdrop-filter: blur(4px);
    color: #ffffff;
    font-size: 13px;
    font-weight: 600;
  }
  .fashion-v2-cat-cta i {
    color: #dfb261;
    transition: transform 0.2s ease;
  }
  .fashion-v2-cat-card:hover .fashion-v2-cat-cta i {
    transform: translateX(3px);
  }
  .fashion-v2-cat-slider .slick-dots {
    display: flex !important;
    justify-content: center;
    gap: 8px;
    margin-top: 22px;
    padding: 0;
    list-style: none;
  }
  .fashion-v2-cat-slider .slick-dots li button {
    width: 9px;
    height: 9px;
    padding: 0;
    border-radius: 50%;
    border: 0;
    font-size: 0;
    background: #d8d2c9;
  }
  .fashion-v2-cat-slider .slick-dots li.slick-active button {
    background: #c59b5f;
    width: 22px;
    border-radius: 99px;
  }
  @media (max-width: 575.98px) {
    .fashion-v2-categories { padding: 26px 0 44px; }
    .fashion-v2-cat-card { height: 210px; }
    .fashion-v2-cat-slide { padding: 0 6px; }
    .fashion-v2-cat-name { font-size: 17px; }
  }

  /* Section 4: Flash Sale Products (Reference Image 6 UI/UX + Timer) */
  .fashion-v2-flash {
    padding: 56px 0 68px;
    background: #faf8f5;
    position: relative;
  }
  .fashion-v2-flash-wrap {
    position: relative;
  }
  .fashion-v2-flash-slider .slick-track {
    display: flex !important;
  }
  .fashion-v2-flash-slider .slick-slide {
    height: auto !important;
  }
  .fashion-v2-flash-slider .slick-slide > div {
    height: 100%;
  }
  .fashion-v2-flash-slider .slick-list {
    margin: 0 -10px;
  }
  .fashion-v2-flash-slide {
    padding: 0 10px;
    height: auto;
  }
  .fashion-v2-prod-card {
    background: #ffffff;
    border: 1px solid #ece6dd;
    border-radius: 16px;
    padding: 14px;
    height: 100%;
    display: flex;
    flex-direction: column;
    transition: transform 0.25s ease, box-shadow 0.25s ease;
  }
  .fashion-v2-prod-card:hover {
    transform: translateY(-4px);
    box-shadow: 0 14px 28px rgba(24, 18, 11, 0.08);
  }
  .fashion-v2-prod-img-box {
    position: relative;
    height: 215px;
    border-radius: 12px;
    background: #f5f2ed;
    overflow: hidden;
    display: flex;
    align-items: center;
    justify-content: center;
    margin-bottom: 12px;
  }
  .fashion-v2-prod-img-box a.prod-link {
    display: flex;
    width: 100%;
    height: 100%;
    align-items: center;
    justify-content: center;
    padding: 10px;
  }
  .fashion-v2-prod-img-box img {
    max-width: 100%;
    max-height: 100%;
    object-fit: contain;
    transition: transform 0.35s ease;
  }
  .fashion-v2-prod-card:hover .fashion-v2-prod-img-box img {
    transform: scale(1.05);
  }
  .fashion-v2-discount-badge {
    position: absolute;
    top: 10px;
    left: 10px;
    z-index: 2;
    background: #b58d52;
    color: #ffffff;
    font-size: 12px;
    font-weight: 700;
    padding: 4px 10px;
    border-radius: 99px;
    line-height: 1.1;
  }
  .fashion-v2-wish-btn {
    position: absolute;
    top: 10px;
    right: 10px;
    z-index: 2;
    width: 34px;
    height: 34px;
    border-radius: 50%;
    background: rgba(255, 255, 255, 0.92);
    border: 1px solid #e7e1d8;
    color: #3a352f;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-size: 14px;
    text-decoration: none;
    transition: all 0.2s ease;
  }
  .fashion-v2-wish-btn:hover,
  .fashion-v2-wish-btn.active {
    background: #b58d52;
    border-color: #b58d52;
    color: #ffffff;
  }
  .fashion-v2-quick-actions {
    position: absolute;
    right: 10px;
    bottom: 10px;
    z-index: 2;
    display: flex;
    gap: 6px;
    opacity: 0;
    transform: translateY(4px);
    transition: all 0.2s ease;
  }
  .fashion-v2-prod-card:hover .fashion-v2-quick-actions {
    opacity: 1;
    transform: translateY(0);
  }
  .fashion-v2-quick-actions a {
    width: 32px;
    height: 32px;
    border-radius: 50%;
    background: rgba(255, 255, 255, 0.94);
    border: 1px solid #e7e1d8;
    color: #2b2620;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-size: 13px;
    text-decoration: none;
  }
  .fashion-v2-quick-actions a:hover {
    background: #23180d;
    border-color: #23180d;
    color: #ffffff;
  }
  .fashion-v2-countdown {
    display: grid !important;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 6px;
    margin-bottom: 10px;
  }
  .fashion-v2-countdown .count {
    background: #f5f2ed;
    border-radius: 8px;
    padding: 5px 4px;
    text-align: center;
    line-height: 1.15;
    width: auto !important;
    height: auto !important;
    margin: 0 !important;
    border: 1px solid #ece6dd;
  }
  .fashion-v2-countdown .count span:first-child {
    display: block;
    font-size: 13px;
    font-weight: 800;
    color: #1f1a14;
  }
  .fashion-v2-countdown .count .count-period {
    display: block;
    font-size: 10px;
    font-weight: 600;
    color: #7c756c;
    text-transform: uppercase;
  }
  .fashion-v2-prod-title {
    margin: 0 0 6px;
    font-family: var(--font-family-body, 'Mulish', sans-serif);
    font-size: 15px;
    font-weight: 700;
    line-height: 1.35;
    color: #1f1a14;
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
    min-height: 40px;
  }
  .fashion-v2-prod-title a {
    color: inherit;
    text-decoration: none;
  }
  .fashion-v2-prod-title a:hover {
    color: #b58d52;
  }
  .fashion-v2-prod-price {
    display: flex;
    align-items: baseline;
    gap: 8px;
    margin-bottom: 6px;
  }
  .fashion-v2-prod-price .new-price {
    font-size: 16px;
    font-weight: 800;
    color: #1f1a14;
  }
  .fashion-v2-prod-price .old-price {
    font-size: 13px;
    color: #9e978e;
    text-decoration: line-through;
  }
  .fashion-v2-prod-rating {
    display: flex;
    align-items: center;
    gap: 6px;
    margin-bottom: 12px;
  }
  .fashion-v2-prod-rating .ratings-total {
    font-size: 12px;
    color: #6b6660;
    font-weight: 600;
  }
  .fashion-v2-cart-btn {
    margin-top: auto;
    width: 100%;
    padding: 10px 14px;
    border-radius: 50px;
    background: #23180d;
    color: #ffffff !important;
    font-size: 13px;
    font-weight: 700;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    text-decoration: none;
    cursor: pointer;
    transition: background 0.2s ease, transform 0.2s ease;
  }
  .fashion-v2-cart-btn:hover {
    background: #b58d52;
    color: #ffffff !important;
  }
  .fashion-v2-flash-slider .slick-arrow {
    position: absolute;
    top: 42%;
    transform: translateY(-50%);
    z-index: 5;
    width: 40px;
    height: 40px;
    border-radius: 50%;
    border: 1px solid #e2dbd0;
    background: rgba(255, 255, 255, 0.96);
    color: #23180d;
    box-shadow: 0 6px 16px rgba(0, 0, 0, 0.08);
    display: inline-flex !important;
    align-items: center;
    justify-content: center;
    font-size: 14px;
    transition: all 0.2s ease;
  }
  .fashion-v2-flash-slider .slick-arrow:hover {
    background: #23180d;
    border-color: #23180d;
    color: #ffffff;
  }
  .fashion-v2-flash-slider .slick-prev { left: -10px; }
  .fashion-v2-flash-slider .slick-next { right: -10px; }
  @media (max-width: 575.98px) {
    .fashion-v2-flash { padding: 36px 0 46px; }
    .fashion-v2-flash-slide { padding: 0 6px; }
    .fashion-v2-prod-img-box { height: 160px; }
    .fashion-v2-flash-slider .slick-prev { left: 2px; }
    .fashion-v2-flash-slider .slick-next { right: 2px; }
  }
</style>
@endsection

@section('content')
  @if ($ubs->slider_section == 1)
    <!-- Fashion Hero Banner Start (Dynamic User Dashboard Sliders) -->
    <section class="fashion-v2-hero">
      @if (count($sliders) > 0)
        <div class="fashion-v2-hero-slider" id="fashion-v2-hero-slider">
          @foreach ($sliders as $heroSlide)
            @php
              $slideImgUrl = !empty($heroSlide->img)
                  ? asset('assets/front/img/hero_slider/' . $heroSlide->img)
                  : (!is_null(@$hero_slider->hero_section_background_image)
                      ? asset('assets/front/img/hero_slider/' . $hero_slider->hero_section_background_image)
                      : asset('assets/user-front/images/fashion/banner/banner-1.jpg'));
              $slideTitleColor = !empty($heroSlide->title_color) ? format_color($heroSlide->title_color) : '';
              $slideSubColor = !empty($heroSlide->subtitle_color) ? format_color($heroSlide->subtitle_color) : '';
              $slideTextColor = !empty($heroSlide->text_color) ? format_color($heroSlide->text_color) : $slideSubColor;
              $slideBtnBg = !empty($heroSlide->btn_bg_color) ? format_color($heroSlide->btn_bg_color) : '';
              $slideBtnFont = !empty($heroSlide->btn_font_color) ? format_color($heroSlide->btn_font_color) : '';
              $slideBtnHref = !empty($heroSlide->btn_url) ? $heroSlide->btn_url : route('front.user.shop', getParam());
            @endphp
            <div class="fashion-v2-hero-slide">
              <img class="fashion-v2-hero-bg" src="{{ $slideImgUrl }}" alt="{{ $heroSlide->title ?? ($userBs->website_title ?? 'Hero Banner') }}">
              <div class="fashion-v2-hero-overlay"></div>
              <div class="fashion-v2-hero-inner">
                <div class="container">
                  <div class="fashion-v2-hero-copy">
                    @if (!empty($heroSlide->subtitle))
                      <span class="fashion-v2-hero-kicker" @if($slideSubColor) style="color: {{ $slideSubColor }};" @endif>{{ $heroSlide->subtitle }}</span>
                    @endif
                    @if (!empty($heroSlide->title))
                      <h1 class="fashion-v2-hero-title" @if($slideTitleColor) style="color: {{ $slideTitleColor }};" @endif>{{ $heroSlide->title }}</h1>
                    @endif
                    @if (!empty($heroSlide->text))
                      <p class="fashion-v2-hero-text" @if($slideTextColor) style="color: {{ $slideTextColor }};" @endif>{{ $heroSlide->text }}</p>
                    @endif
                    @if (!empty($heroSlide->btn_name) || !empty($heroSlide->btn_url))
                      <a href="{{ $slideBtnHref }}" class="fashion-v2-hero-btn"
                        style="{{ $slideBtnBg ? 'background:' . $slideBtnBg . ';' : '' }}{{ $slideBtnFont ? 'color:' . $slideBtnFont . ';' : '' }}">
                        <span>{{ !empty($heroSlide->btn_name) ? $heroSlide->btn_name : ($keywords['Shop Now'] ?? __('Shop Now')) }}</span>
                        <i class="fal fa-arrow-right"></i>
                      </a>
                    @endif
                  </div>
                </div>
              </div>
            </div>
          @endforeach
        </div>
      @else
        @php
          $fallbackHeroBg = !is_null(@$hero_slider->hero_section_background_image)
              ? asset('assets/front/img/hero_slider/' . $hero_slider->hero_section_background_image)
              : asset('assets/user-front/images/fashion/banner/banner-1.jpg');
        @endphp
        <div class="fashion-v2-hero-slide">
          <img class="fashion-v2-hero-bg" src="{{ $fallbackHeroBg }}" alt="{{ $userBs->website_title ?? 'Hero Banner' }}">
          <div class="fashion-v2-hero-overlay"></div>
          <div class="fashion-v2-hero-inner">
            <div class="container">
              <div class="fashion-v2-hero-copy">
                <span class="fashion-v2-hero-kicker">{{ $keywords['New Arrivals'] ?? __('New Arrivals') }}</span>
                <h1 class="fashion-v2-hero-title">{{ $userBs->website_title ?? ($keywords['Explore Our Collection'] ?? __('Explore Our Collection')) }}</h1>
                <a href="{{ route('front.user.shop', getParam()) }}" class="fashion-v2-hero-btn">
                  <span>{{ $keywords['Shop Now'] ?? __('Shop Now') }}</span>
                  <i class="fal fa-arrow-right"></i>
                </a>
              </div>
            </div>
          </div>
        </div>
      @endif
    </section>
    <!-- Fashion Hero Banner End -->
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
          @includeIf('user-front.additional-section', [
              'data' => $cusHeroContent,
              'possition' => $cusHero->possition,
          ]);
        @endif
      @endif
    @endforeach
  @endif

  @if ($ubs->middle_banner_section == 1 && count($banners) > 0)
    <!-- Collection Tiles Start (Reference Image 3, Dynamic User Dashboard Banners) -->
    <section class="fashion-v2-collections">
      <div class="container">
        <div class="fashion-v2-coll-grid {{ count($banners) < 6 ? 'is-fewer-tiles' : '' }}">
          @foreach ($banners as $banner)
            @php
              $tileTitle = $banner->title ?: ($banner->subtitle ?: '');
              $tileColor = !empty($banner->title_color) ? format_color($banner->title_color) : '';
            @endphp
            <a href="{{ !empty($banner->banner_url) ? $banner->banner_url : route('front.user.shop', getParam()) }}" class="fashion-v2-coll-card">
              <div class="fashion-v2-coll-img">
                <img class="lazyload blur-up" src="{{ asset('assets/front/images/placeholder.png') }}"
                  data-src="{{ asset('assets/front/img/user/banners/' . $banner->banner_img) }}"
                  alt="{{ $tileTitle ?: 'Collection Banner' }}">
              </div>
              @if (!empty($tileTitle))
                <h3 class="fashion-v2-coll-title" @if($tileColor) style="color: {{ $tileColor }};" @endif>{{ $tileTitle }}</h3>
              @endif
            </a>
          @endforeach
        </div>
      </div>
    </section>
    <!-- Collection Tiles End -->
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

  @if ($ubs->category_section == 1)
    <!-- Shop by Category Start (Reference Image 4) -->
    <section class="fashion-v2-categories">
      <div class="container">
        <div class="fashion-v2-section-head">
          <div class="fashion-v2-section-title-row">
            <h2>{{ $userSec->category_section_title ?? ($keywords['Shop by Category'] ?? __('Shop by Category')) }}</h2>
          </div>
          @if (!empty($userSec->category_section_subtitle))
            <p class="fashion-v2-section-sub">{{ $userSec->category_section_subtitle }}</p>
          @endif
        </div>

        @if (count($item_categories) == 0)
          <h5 class="title text-center mb-20">
            {{ $keywords['NO CATEGORIES FOUND'] ?? __('NO CATEGORIES FOUND') }}
          </h5>
        @else
          <div class="fashion-v2-cat-slider" id="fashion-v2-cat-slider">
            @foreach ($item_categories as $cat)
              <div class="fashion-v2-cat-slide">
                <a href="{{ route('front.user.shop', [getParam(), 'category=' . $cat->slug]) }}" class="fashion-v2-cat-card">
                  <img class="lazyload blur-up" src="{{ asset('assets/front/images/placeholder.png') }}"
                    data-src="{{ asset('assets/front/img/user/items/categories/' . $cat->image) }}" alt="{{ $cat->name }}">
                  <div class="fashion-v2-cat-overlay">
                    <h3 class="fashion-v2-cat-name">{{ $cat->name }}</h3>
                    <span class="fashion-v2-cat-cta">
                      {{ $keywords['Explore Now'] ?? __('Explore Now') }} <i class="fal fa-arrow-right"></i>
                    </span>
                  </div>
                </a>
              </div>
            @endforeach
          </div>
        @endif
      </div>
    </section>
    <!-- Shop by Category End -->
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
    @include('user-front.fashion.flash_content')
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

  @if ($ubs->tab_section == 1)
    @include('user-front.fashion.tab_content')
  @endif

  @if (count($after_tab) > 0)
    @foreach ($after_tab as $cusTab)
      @if (isset($additional_section_status[$cusTab->id]))
        @if ($additional_section_status[$cusTab->id] == 1)
          @php
            $cusTabContent = App\Models\User\AdditionalSectionContent::where([
                ['language_id', $uLang],
                ['addition_section_id', $cusTab->id],
            ])->first();
          @endphp
          @includeIf('user-front.additional-section', [
              'data' => $cusTabContent,
              'possition' => $cusTab->possition,
          ]);
        @endif
      @endif
    @endforeach
  @endif

  @if ($ubs->video_banner_section == 1)
    <!-- Video Banner Start -->
    <section class="video-banner video-banner-2 pt-100 pb-70">
      <!-- Background Image -->
      <div class="bg-overlay">
        <img class="bg-img" src="{{ asset('assets/front/images/placeholder.png') }}"
          data-src="{{ $userSec ? asset('assets/front/img/hero_slider/' . $userSec->video_background_image) : asset('assets/user-front/images/fashion/banner/video-banner.jpg') }}"
          alt="Bg-img">
      </div>
      <div class="container">
        <div class="row">
          <div class="col-lg-5">
            <div class="content mb-30">
              <h2 class="title text-white mb-10">
                {{ $userSec->video_section_title ?? __('Your Favorite Fashionable Collection Brand') }}</h2>
              <span class="line line-2 mb-40"></span>
              <a href="{{ $userSec->video_section_button_url ?? route('front.user.shop', getParam()) }}"
                class="btn btn-lg btn-primary rounded-pill">
                {{ $userSec->video_section_button_name ?? ($keywords['All Collection'] ?? __('All Collection')) }}</a>
            </div>
          </div>
          <div class="col-lg-7">
            <div class="text-end h-100 position-relative video-btn-area">
              <a href="{{ $userSec->video_url ?? '' }}" class="btn video-btn youtube-popup p-absolute">
                <i class="fas fa-play"></i>
              </a>
            </div>
          </div>
        </div>
      </div>
    </section>
    <!-- Video Banner End -->
  @endif

  @if (count($after_video) > 0)
    @foreach ($after_video as $cusVideo)
      @if (isset($additional_section_status[$cusVideo->id]))
        @if ($additional_section_status[$cusVideo->id] == 1)
          @php
            $cusVideoContent = App\Models\User\AdditionalSectionContent::where([
                ['language_id', $uLang],
                ['addition_section_id', $cusVideo->id],
            ])->first();
          @endphp
          @includeIf('user-front.additional-section', [
              'data' => $cusVideoContent,
              'possition' => $cusVideo->possition,
          ]);
        @endif
      @endif
    @endforeach
  @endif

  <!-- Featured Start -->
  @if ($ubs->featuers_section == 1)
    <section class="featured featured-2 pb-70">
      <div class="container">
        <div class="row align-items-center gx-xl-5">
          @foreach ($how_work_steps as $how_work_step)
            <div class="col-xxl-1-5 col-xl-4 col-lg-4 col-sm-6 mb-30">
              <div class="featured-item">
                <div class="icon color-primary">
                  <i class="{{ $how_work_step->icon }}"></i>
                </div>
                <div class="content">
                  <h5>{{ $how_work_step->title }}</h5>
                  <p class="text-sm">{{ $how_work_step->text }}</p>
                </div>
              </div>
            </div>
          @endforeach
        </div>
      </div>
    </section>
  @endif
  <!-- Featured End -->

  @if (count($after_featuers) > 0)
    @foreach ($after_featuers as $cusFeatuers)
      @if (isset($additional_section_status[$cusFeatuers->id]))
        @if ($additional_section_status[$cusFeatuers->id] == 1)
          @php
            $cusFeatuersContent = App\Models\User\AdditionalSectionContent::where([
                ['language_id', $uLang],
                ['addition_section_id', $cusFeatuers->id],
            ])->first();
          @endphp
          @includeIf('user-front.additional-section', [
              'data' => $cusFeatuersContent,
              'possition' => $cusFeatuers->possition,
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
            <div class="row" id="quickViewModalContent">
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
    var isRtl = $('html').attr('dir') === 'rtl';

    // Keep hero cleanly below the fixed fashion header across laptop, 1600px+ and mobile
    function adjustFashionHeroOffset() {
      var hero = document.querySelector('.fashion-v2-hero');
      var header = document.querySelector('header.header');
      if (hero && header) {
        var h = Math.round(header.getBoundingClientRect().height);
        if (h > 0) {
          hero.style.marginTop = h + 'px';
        }
      }
    }
    adjustFashionHeroOffset();
    $(window).on('load resize', adjustFashionHeroOffset);

    // Task 1: Hero Slider
    var $hero = $('#fashion-v2-hero-slider');
    if ($hero.length && !$hero.hasClass('slick-initialized')) {
      var slideCount = $hero.children().length;
      $hero.slick({
        slidesToShow: 1,
        slidesToScroll: 1,
        arrows: slideCount > 1,
        dots: slideCount > 1,
        autoplay: slideCount > 1,
        autoplaySpeed: 5500,
        speed: 650,
        fade: true,
        cssEase: 'ease-in-out',
        rtl: isRtl,
        prevArrow: '<button type="button" class="slick-prev" aria-label="Previous"><i class="fal fa-angle-left"></i></button>',
        nextArrow: '<button type="button" class="slick-next" aria-label="Next"><i class="fal fa-angle-right"></i></button>'
      });
    }

    // Shop by Category Slider (4 columns desktop matching Reference Image 4)
    var $catSlider = $('#fashion-v2-cat-slider');
    if ($catSlider.length && !$catSlider.hasClass('slick-initialized')) {
      var catCount = $catSlider.children().length;
      $catSlider.slick({
        slidesToShow: 4,
        slidesToScroll: 1,
        arrows: false,
        dots: catCount > 4,
        autoplay: catCount > 4,
        autoplaySpeed: 3500,
        infinite: catCount > 4,
        swipeToSlide: true,
        rtl: isRtl,
        responsive: [
          { breakpoint: 1200, settings: { slidesToShow: 3, dots: catCount > 3, infinite: catCount > 3 } },
          { breakpoint: 768, settings: { slidesToShow: 2, dots: catCount > 2, infinite: catCount > 2 } }
        ]
      });
    }

    // Task 3: Flash Sale Product Slider (4 columns desktop matching Reference Image 6)
    var $flashSlider = $('#fashion-v2-flash-slider');
    if ($flashSlider.length && !$flashSlider.hasClass('slick-initialized')) {
      var flashCount = $flashSlider.children().length;
      $flashSlider.slick({
        slidesToShow: 4,
        slidesToScroll: 1,
        arrows: flashCount > 4,
        dots: false,
        autoplay: false,
        infinite: flashCount > 4,
        swipeToSlide: true,
        rtl: isRtl,
        prevArrow: '<button type="button" class="slick-prev" aria-label="Previous"><i class="fal fa-angle-left"></i></button>',
        nextArrow: '<button type="button" class="slick-next" aria-label="Next"><i class="fal fa-angle-right"></i></button>',
        responsive: [
          { breakpoint: 1200, settings: { slidesToShow: 3, arrows: flashCount > 3, infinite: flashCount > 3 } },
          { breakpoint: 992, settings: { slidesToShow: 2, arrows: flashCount > 2, infinite: flashCount > 2 } },
          { breakpoint: 576, settings: { slidesToShow: 2, arrows: flashCount > 2, infinite: flashCount > 2 } }
        ]
      });
    }
  });
</script>
@endsection
