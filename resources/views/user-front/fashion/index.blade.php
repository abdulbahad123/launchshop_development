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

  /* Keep Fashclo fixed header cleanly white so banner never bleeds behind top bar */
  body.theme-fashion .header.header-fixed {
    background: #ffffff !important;
    box-shadow: 0 2px 14px rgba(15, 23, 42, 0.05);
  }

  /* Hero Section (Reference Image 1) */
  .fashion-v2-hero {
    position: relative;
    width: 100%;
    overflow: hidden;
    background: transparent !important;
    padding: 0 !important;
    border: 0 !important;
    margin-top: 112px;
  }
  .fashion-v2-hero-slider {
    touch-action: pan-y;
    margin: 0 !important;
    padding: 0 !important;
  }
  .fashion-v2-hero-slider .slick-list {
    margin: 0 !important;
    padding: 0 !important;
  }
  .fashion-v2-hero-slider .slick-track,
  .fashion-v2-flash-slider .slick-track {
    left: 0 !important;
  }
  .fashion-v2-flash-slider .slick-list {
    margin: 0 -10px !important;
    padding: 4px 0 8px !important;
  }
  @media (max-width: 1199.98px) {
    .fashion-v2-hero {
      margin-top: 56px !important;
    }
  }
  .fashion-v2-hero-slider,
  .fashion-v2-hero-slider.slick-dotted.slick-slider {
    margin-bottom: 0 !important;
    padding: 0 !important;
  }
  .fashion-v2-hero-slider .slick-slide {
    margin: 0 !important;
    padding: 0 !important;
    border: 0 !important;
  }
  .fashion-v2-hero-slide {
    position: relative;
    display: block !important;
    min-height: 0;
    background: transparent !important;
    padding: 0 !important;
    border: 0 !important;
    overflow: hidden;
  }
  .fashion-v2-hero-bg {
    position: relative !important;
    width: 100% !important;
    height: auto !important;
    min-width: 100% !important;
    min-height: 360px !important;
    max-width: 100% !important;
    max-height: none !important;
    object-fit: cover !important;
    object-position: center center !important;
    transform: none !important;
    margin: 0 !important;
    padding: 0 !important;
    border: 0 !important;
    display: block !important;
    z-index: 0;
  }
  .fashion-v2-hero-inner {
    position: absolute;
    inset: 0;
    z-index: 2;
    width: 100%;
    display: flex;
    align-items: center;
    padding: 24px 0;
  }
  .fashion-v2-hero-copy {
    max-width: 560px;
  }
  @media (min-width: 768px) and (max-width: 1599.98px) {
    .fashion-v2-hero-copy {
      padding-left: 42px;
    }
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
  .fashion-v2-hero-slider .slick-prev::before,
  .fashion-v2-hero-slider .slick-next::before,
  .fashion-v2-hero-slider .slick-dots li button::before,
  .fashion-v2-cat-slider .slick-dots li button::before,
  .fashion-v2-flash-slider .slick-prev::before,
  .fashion-v2-flash-slider .slick-next::before {
    content: none !important;
    display: none !important;
  }
  .fashion-v2-hero-slider .slick-arrow {
    position: absolute;
    top: 50%;
    transform: translateY(-50%);
    z-index: 5;
    width: 44px !important;
    height: 44px !important;
    border-radius: 50% !important;
    border: 1px solid rgba(255, 255, 255, 0.28) !important;
    background: rgba(0, 0, 0, 0.5) !important;
    color: #ffffff !important;
    display: inline-flex !important;
    align-items: center;
    justify-content: center;
    font-size: 0 !important;
    line-height: 1 !important;
    padding: 0 !important;
    cursor: pointer;
    transition: background 0.2s ease, border-color 0.2s ease;
  }
  .fashion-v2-hero-slider .slick-arrow i {
    font-size: 16px !important;
    line-height: 1 !important;
    color: inherit !important;
  }
  .fashion-v2-hero-slider .slick-arrow:hover {
    background: #dfb261 !important;
    border-color: #dfb261 !important;
    color: #161411 !important;
  }
  .fashion-v2-hero-slider .slick-prev { left: 22px !important; right: auto !important; }
  .fashion-v2-hero-slider .slick-next { right: 22px !important; left: auto !important; }
  .fashion-v2-hero-slider .slick-dots {
    position: absolute !important;
    bottom: 22px !important;
    left: 50% !important;
    right: auto !important;
    width: auto !important;
    transform: translateX(-50%) !important;
    z-index: 5;
    display: flex !important;
    align-items: center;
    justify-content: center;
    gap: 10px;
    margin: 0 !important;
    padding: 0 !important;
    list-style: none !important;
  }
  .fashion-v2-hero-slider .slick-dots li {
    width: auto !important;
    height: auto !important;
    background: transparent !important;
    margin: 0 !important;
    padding: 0 !important;
    display: inline-flex !important;
    align-items: center;
    justify-content: center;
  }
  .fashion-v2-hero-slider .slick-dots li button {
    width: 11px !important;
    height: 11px !important;
    padding: 0 !important;
    border-radius: 50% !important;
    border: 0 !important;
    font-size: 0 !important;
    background: rgba(255, 255, 255, 0.78) !important;
    cursor: pointer;
    transition: all 0.25s ease;
  }
  .fashion-v2-hero-slider .slick-dots li.slick-active button {
    background: #dfb261 !important;
    transform: scale(1.22);
  }
  @media (max-width: 991.98px) {
    .fashion-v2-hero-slider .slick-prev { left: 12px !important; }
    .fashion-v2-hero-slider .slick-next { right: 12px !important; }
  }
  @media (max-width: 767.98px) {
    .fashion-v2-hero {
      background: #ffffff !important;
      padding: 12px 12px 8px !important;
      box-sizing: border-box !important;
    }
    .fashion-v2-hero-slider,
    .fashion-v2-hero-slider .slick-list,
    .fashion-v2-hero-slider .slick-track {
      margin: 0 !important;
      padding: 0 !important;
    }
    .fashion-v2-hero-slider .slick-slide {
      padding: 0 !important;
      margin: 0 !important;
      box-sizing: border-box !important;
    }
    .fashion-v2-hero-slide {
      display: block !important;
      min-height: 0 !important;
      background: #ffffff !important;
      overflow: visible !important;
    }
    .fashion-v2-hero-bg {
      display: none !important;
    }
    .fashion-v2-hero-inner {
      position: relative !important;
      inset: auto !important;
      display: block !important;
      padding: 4px 0 16px !important;
      background: transparent !important;
      border: 0 !important;
      border-radius: 0 !important;
      box-shadow: none !important;
    }
    .fashion-v2-hero-inner > .container {
      padding: 0 !important;
    }
    .fashion-v2-hero-copy {
      max-width: 100%;
    }
    .fashion-v2-hero-kicker {
      color: #b58d52 !important;
      font-size: 12.5px;
      letter-spacing: 0.05em;
      margin-bottom: 6px;
    }
    .fashion-v2-hero-kicker::after {
      display: none !important;
    }
    .fashion-v2-hero-title {
      color: #161411 !important;
      font-size: 25px !important;
      font-weight: 800;
      line-height: 1.2;
      margin-bottom: 8px;
    }
    .fashion-v2-hero-text {
      color: #5f5951 !important;
      font-size: 13.5px;
      line-height: 1.48;
      margin-bottom: 14px;
    }
    .fashion-v2-hero-btn {
      padding: 10px 22px;
      border-radius: 10px;
      font-size: 14px;
      box-shadow: 0 4px 12px rgba(223, 178, 97, 0.28);
    }
    .fashion-v2-hero-mobile-img {
      width: 100%;
      margin: 2px 0 0 !important;
      border-radius: 14px;
      overflow: hidden;
      box-shadow: 0 6px 18px rgba(0, 0, 0, 0.06);
    }
    .fashion-v2-hero-mobile-img img {
      width: 100% !important;
      height: 245px !important;
      object-fit: cover !important;
      object-position: center center !important;
      display: block !important;
      border-radius: 14px !important;
    }
    .fashion-v2-hero-slider .slick-arrow {
      display: none !important;
    }
    .fashion-v2-hero-slider .slick-dots {
      position: static !important;
      left: auto !important;
      width: 100% !important;
      transform: none !important;
      margin-top: 14px !important;
      margin-bottom: 4px !important;
      gap: 8px;
    }
    .fashion-v2-hero-slider .slick-dots li button {
      width: 8px !important;
      height: 8px !important;
      background: rgba(181, 141, 82, 0.35) !important;
    }
    .fashion-v2-hero-slider .slick-dots li.slick-active button {
      width: 26px !important;
      height: 8px !important;
      border-radius: 99px !important;
      background: #b58d52 !important;
      transform: none;
    }
  }

  /* Section 2 (Below Categories): Scrollable Banner Tiles Strip with Box Shadows */
  .fashion-v2-collections {
    padding: 8px 0 42px;
    background: #ffffff;
  }
  .fashion-v2-coll-wrap {
    position: relative;
  }
  .fashion-v2-coll-grid {
    display: flex;
    flex-wrap: nowrap;
    gap: 16px;
    overflow-x: auto;
    overflow-y: hidden;
    scroll-behavior: smooth;
    scroll-snap-type: x proximity;
    -webkit-overflow-scrolling: touch;
    scrollbar-width: none;
    padding: 8px 4px 16px;
  }
  .fashion-v2-coll-grid::-webkit-scrollbar {
    display: none;
  }
  .fashion-v2-coll-card {
    flex: 0 0 calc((100% - 80px) / 6);
    min-width: calc((100% - 80px) / 6);
    scroll-snap-align: start;
    background: #faf3ea;
    border: 1px solid rgba(197, 155, 95, 0.22);
    border-radius: 14px;
    padding: 18px 14px 16px;
    text-align: center;
    text-decoration: none;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: space-between;
    box-shadow: 0 6px 18px rgba(24, 18, 11, 0.08);
    transition: transform 0.25s ease, box-shadow 0.25s ease, border-color 0.25s ease;
  }
  .fashion-v2-coll-card:hover {
    transform: translateY(-4px);
    box-shadow: 0 12px 26px rgba(24, 18, 11, 0.13);
    border-color: rgba(197, 155, 95, 0.48);
  }
  .fashion-v2-coll-arrow {
    position: absolute;
    top: 50%;
    transform: translateY(-50%);
    z-index: 6;
    width: 34px;
    height: 34px;
    border-radius: 50%;
    background: #ffffff;
    color: #1f1f1f;
    border: 1px solid rgba(22, 20, 17, 0.14);
    box-shadow: 0 4px 14px rgba(0, 0, 0, 0.12);
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-size: 12px;
    padding: 0;
    cursor: pointer;
    transition: all 0.2s ease;
  }
  .fashion-v2-coll-arrow:hover:not(:disabled) {
    background: #c59b5f;
    border-color: #c59b5f;
    color: #ffffff;
  }
  .fashion-v2-coll-arrow:disabled {
    opacity: 0.35;
    cursor: default;
    pointer-events: none;
  }
  .fashion-v2-coll-arrow.prev { left: -10px; }
  .fashion-v2-coll-arrow.next { right: -10px; }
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
    mix-blend-mode: multiply;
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
    .fashion-v2-coll-card {
      flex: 0 0 calc((100% - 32px) / 3);
      min-width: calc((100% - 32px) / 3);
    }
  }
  @media (max-width: 767.98px) {
    .fashion-v2-collections { padding: 4px 0 26px; }
    .fashion-v2-coll-grid {
      gap: 12px;
      padding: 6px 2px 14px;
    }
    .fashion-v2-coll-card {
      flex: 0 0 144px !important;
      min-width: 144px !important;
      padding: 14px 10px 12px;
    }
    .fashion-v2-coll-arrow { display: none !important; }
    .fashion-v2-coll-img { height: 84px; margin-bottom: 8px; }
    .fashion-v2-coll-title { font-size: 13px; }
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
  .fashion-v2-cat-wrap {
    position: relative;
  }
  .fashion-v2-cat-track {
    display: flex;
    gap: 18px;
    overflow-x: auto;
    overflow-y: hidden;
    scroll-behavior: smooth;
    scroll-snap-type: x mandatory;
    -webkit-overflow-scrolling: touch;
    scrollbar-width: none;
    padding: 2px 0 6px;
  }
  .fashion-v2-cat-track::-webkit-scrollbar {
    display: none;
  }
  .fashion-v2-cat-slide {
    flex: 0 0 calc((100% - 54px) / 4);
    min-width: calc((100% - 54px) / 4);
    scroll-snap-align: start;
    scroll-snap-stop: always;
    padding: 0;
  }
  .fashion-v2-cat-spacer {
    display: none;
    pointer-events: none;
    flex-shrink: 0;
  }
  .fashion-v2-cat-card {
    position: relative;
    display: block;
    height: 275px;
    border-radius: 14px;
    overflow: hidden;
    background: #faf6f0;
    border: 1px solid #ece6dd;
    text-decoration: none;
    box-shadow: 0 6px 18px rgba(17, 17, 17, 0.06);
  }
  .fashion-v2-cat-card img {
    width: 100%;
    height: 100%;
    object-fit: contain !important;
    object-position: center center !important;
    padding: 14px 14px 76px !important;
    box-sizing: border-box;
    transition: transform 0.4s ease;
  }
  .fashion-v2-cat-card:hover img {
    transform: scale(1.05);
  }
  .fashion-v2-cat-overlay {
    position: absolute;
    inset: 0;
    background: linear-gradient(180deg, rgba(20, 18, 15, 0) 62%, rgba(20, 18, 15, 0.78) 100%);
    display: flex;
    flex-direction: column;
    justify-content: flex-end;
    padding: 16px 18px;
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
  .fashion-v2-cat-arrow {
    position: absolute;
    top: 50%;
    transform: translateY(-50%);
    z-index: 6;
    width: 38px;
    height: 38px;
    border-radius: 50%;
    background: #ffffff;
    color: #1f1f1f;
    border: 1px solid rgba(22, 20, 17, 0.14);
    box-shadow: 0 4px 14px rgba(0, 0, 0, 0.12);
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-size: 13px;
    line-height: 1;
    padding: 0;
    cursor: pointer;
    transition: background 0.2s ease, color 0.2s ease, border-color 0.2s ease, opacity 0.2s ease;
  }
  .fashion-v2-cat-arrow:hover:not(:disabled) {
    background: #c59b5f;
    border-color: #c59b5f;
    color: #ffffff;
  }
  .fashion-v2-cat-arrow.prev { left: -12px; }
  .fashion-v2-cat-arrow.next { right: -12px; }
  .fashion-v2-cat-arrow:disabled {
    opacity: 0.35;
    cursor: default;
    pointer-events: none;
  }
  @media (max-width: 1199.98px) {
    .fashion-v2-cat-slide {
      flex: 0 0 calc((100% - 36px) / 3);
      min-width: calc((100% - 36px) / 3);
    }
  }
  @media (max-width: 767.98px) {
    .fashion-v2-cat-track {
      gap: 12px;
    }
    .fashion-v2-cat-slide {
      flex: 0 0 calc((100% - 12px) / 2);
      min-width: calc((100% - 12px) / 2);
    }
    .fashion-v2-cat-arrow {
      width: 32px;
      height: 32px;
      font-size: 12px;
    }
    .fashion-v2-cat-arrow.prev { left: 4px; }
    .fashion-v2-cat-arrow.next { right: 4px; }
  }
  @media (max-width: 575.98px) {
    .fashion-v2-categories { padding: 26px 0 44px; }
    .fashion-v2-cat-card { height: 220px; }
    .fashion-v2-cat-card img { padding: 10px 10px 64px !important; }
    .fashion-v2-cat-overlay { padding: 12px 14px; }
    .fashion-v2-cat-name { font-size: 16.5px; }
  }

  /* Section 4: Flash Sale Products (Reference Image 6 UI/UX + Timer) */
  .fashion-v2-flash {
    padding: 52px 0 64px;
    background: #faf8f5;
    position: relative;
  }
  .fashion-v2-flash-wrap {
    position: relative;
  }
  .fashion-v2-flash-slider {
    margin: 0 !important;
    padding: 0 !important;
  }
  .fashion-v2-flash-slider .slick-track {
    display: flex !important;
    left: 0 !important;
  }
  .fashion-v2-flash-slider .slick-slide {
    height: auto !important;
  }
  .fashion-v2-flash-slider .slick-slide > div {
    height: 100%;
  }
  .fashion-v2-flash-slider .slick-list {
    margin: 0 -8px !important;
    padding: 6px 0 14px !important;
  }
  .fashion-v2-flash-slide {
    padding: 0 8px !important;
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
    background: #f5efe6;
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
    padding: 12px;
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
  .fashion-v2-wish-btn {
    position: absolute;
    top: 10px;
    right: 10px;
    z-index: 4;
    width: 34px;
    height: 34px;
    border-radius: 50%;
    background: rgba(255, 255, 255, 0.94);
    border: 1px solid #e7e1d8;
    color: #3a352f;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-size: 14px;
    text-decoration: none;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
    transition: all 0.2s ease;
  }
  .fashion-v2-wish-btn:hover,
  .fashion-v2-wish-btn.active {
    background: #b58d52;
    border-color: #b58d52;
    color: #ffffff;
  }
  /* Flash Sale Countdown Pill inside Image Box (Hides on Hover to reveal Quick Actions + Add to Cart) */
  .fashion-v2-flash-badge {
    position: absolute;
    bottom: 12px;
    left: 50%;
    transform: translateX(-50%);
    background: rgba(17, 24, 39, 0.9);
    backdrop-filter: blur(4px);
    color: #ffffff;
    padding: 5px 12px;
    border-radius: 20px;
    font-size: 12.5px;
    font-weight: 600;
    z-index: 5;
    display: inline-flex;
    align-items: center;
    gap: 4px;
    line-height: 1.2;
    white-space: nowrap;
    transition: opacity 0.25s ease, visibility 0.25s ease, transform 0.25s ease;
  }
  .fashion-v2-flash-badge .colon-sep {
    opacity: 0.6;
    margin: 0 1px;
  }
  .fashion-v2-flash-badge .text-gold {
    color: #dfb261 !important;
    font-size: 12.5px;
  }
  .fashion-v2-prod-card:hover .fashion-v2-flash-badge,
  .fashion-v2-prod-img-box:hover .fashion-v2-flash-badge {
    opacity: 0 !important;
    visibility: hidden !important;
    pointer-events: none !important;
    transform: translateX(-50%) translateY(6px);
  }
  .fashion-v2-hover-actions {
    position: absolute;
    bottom: 12px;
    left: 50%;
    transform: translateX(-50%) translateY(12px);
    opacity: 0;
    z-index: 6;
    display: flex;
    gap: 8px;
    pointer-events: none;
    transition: all 0.28s ease;
  }
  .fashion-v2-prod-card:hover .fashion-v2-hover-actions,
  .fashion-v2-prod-img-box:hover .fashion-v2-hover-actions {
    opacity: 1;
    transform: translateX(-50%) translateY(0);
    pointer-events: auto;
  }
  .fashion-v2-hover-actions .btn-action-circle {
    width: 34px;
    height: 34px;
    border-radius: 50%;
    background: #ffffff;
    border: 1px solid #e7e1d8;
    color: #2b2620;
    box-shadow: 0 3px 10px rgba(0, 0, 0, 0.12);
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-size: 13px;
    text-decoration: none;
    transition: all 0.2s ease;
  }
  .fashion-v2-hover-actions .btn-action-circle:hover {
    background: #b58d52;
    border-color: #b58d52;
    color: #ffffff;
  }
  .fashion-v2-prod-title {
    margin: 0 0 6px;
    font-family: var(--font-family-body, 'Mulish', sans-serif);
    font-size: 15px;
    font-weight: 700;
    line-height: 1.35;
    color: #1f1a14;
    display: -webkit-box;
    -webkit-line-clamp: 1;
    -webkit-box-orient: vertical;
    overflow: hidden;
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
    align-items: center;
    flex-wrap: wrap;
    gap: 8px;
    margin-bottom: 6px;
  }
  .fashion-v2-prod-price .new-price {
    font-size: 15.5px;
    font-weight: 800;
    color: #1f1a14;
  }
  .fashion-v2-prod-price .old-price {
    font-size: 13px;
    color: #9e978e;
    text-decoration: line-through;
  }
  .fashion-v2-inline-discount {
    background: #b58d52;
    color: #ffffff;
    font-size: 11px;
    font-weight: 700;
    padding: 3px 8px;
    border-radius: 5px;
    line-height: 1.1;
    letter-spacing: 0.02em;
  }
  .fashion-v2-prod-rating {
    display: flex;
    align-items: center;
    gap: 6px;
    margin-bottom: 0;
  }
  .fashion-v2-prod-rating .ratings-total {
    font-size: 12px;
    color: #6b6660;
    font-weight: 600;
  }
  .fashion-v2-flash-slider .slick-arrow {
    position: absolute;
    top: 42%;
    transform: translateY(-50%);
    z-index: 5;
    width: 40px !important;
    height: 40px !important;
    border-radius: 50% !important;
    border: 1px solid #e2dbd0 !important;
    background: rgba(255, 255, 255, 0.96) !important;
    color: #23180d !important;
    box-shadow: 0 6px 16px rgba(0, 0, 0, 0.08);
    display: inline-flex !important;
    align-items: center;
    justify-content: center;
    font-size: 0 !important;
    line-height: 1 !important;
    padding: 0 !important;
    cursor: pointer;
    transition: all 0.2s ease;
  }
  .fashion-v2-flash-slider .slick-arrow i {
    font-size: 15px !important;
    line-height: 1 !important;
    color: inherit !important;
  }
  .fashion-v2-flash-slider .slick-arrow:hover,
  .fashion-v2-flash-slider .slick-arrow:focus {
    background: #23180d !important;
    border-color: #23180d !important;
    color: #ffffff !important;
  }
  .fashion-v2-flash-slider .slick-prev { left: -10px !important; right: auto !important; }
  .fashion-v2-flash-slider .slick-next { right: -10px !important; left: auto !important; }
  @media (max-width: 575.98px) {
    .fashion-v2-flash { padding: 40px 0 48px; }
    .fashion-v2-flash-slider .slick-list { margin: 0 -6px !important; padding: 6px 0 12px !important; }
    .fashion-v2-flash-slide { padding: 0 6px !important; }
    .fashion-v2-prod-img-box { height: 165px; }
    .fashion-v2-flash-badge {
      font-size: 10px !important;
      padding: 4px 7px !important;
      gap: 2px !important;
      bottom: 8px !important;
      max-width: calc(100% - 8px);
    }
    .fashion-v2-flash-badge .text-gold {
      font-size: 10px !important;
      margin-right: 2px !important;
    }
    .fashion-v2-hover-actions {
      bottom: 8px !important;
      gap: 5px !important;
    }
    .fashion-v2-hover-actions .btn-action-circle {
      width: 28px !important;
      height: 28px !important;
      font-size: 11px !important;
    }
    .fashion-v2-flash-slider .slick-prev { left: 2px !important; }
    .fashion-v2-flash-slider .slick-next { right: 2px !important; }
  }

  /* Section 5: Ref Image 5 Trust Strip + Dark Newsletter Banner */
  .fashion-v2-trust-bar {
    background: #faf3ea;
    border-top: 1px solid rgba(197, 155, 95, 0.14);
    padding: 28px 0;
  }
  .fashion-v2-trust-grid {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    align-items: center;
  }
  .fashion-v2-trust-item {
    display: flex;
    flex-direction: column;
    align-items: center;
    text-align: center;
    padding: 8px 18px;
    position: relative;
  }
  .fashion-v2-trust-item:not(:last-child)::after {
    content: "";
    position: absolute;
    right: 0;
    top: 18%;
    height: 64%;
    width: 1px;
    background: rgba(140, 127, 112, 0.22);
  }
  .fashion-v2-trust-icon {
    font-size: 28px;
    color: #2b2723;
    margin-bottom: 10px;
    line-height: 1;
  }
  .fashion-v2-trust-item h5 {
    margin: 0 0 4px;
    font-family: var(--font-family-body, 'Mulish', sans-serif);
    font-size: 16px;
    font-weight: 800;
    color: #161411;
  }
  .fashion-v2-trust-item p {
    margin: 0;
    font-size: 13px;
    color: #6b6660;
    line-height: 1.4;
  }
  @media (max-width: 991.98px) {
    .fashion-v2-trust-grid {
      grid-template-columns: repeat(2, minmax(0, 1fr));
      row-gap: 18px;
    }
    .fashion-v2-trust-item:nth-child(2)::after { display: none; }
  }
  @media (max-width: 575.98px) {
    .fashion-v2-trust-grid {
      grid-template-columns: repeat(2, minmax(0, 1fr));
      gap: 14px;
    }
    .fashion-v2-trust-item { padding: 6px 8px; }
    .fashion-v2-trust-item::after { display: none !important; }
  }

  .fashion-v2-newsletter-banner {
    position: relative;
    background: #1d1c1a;
    overflow: hidden;
    min-height: 360px;
    padding: 58px 0;
    display: flex;
    align-items: center;
  }
  .fashion-v2-newsletter-bg {
    position: absolute;
    inset: 0;
    width: 100% !important;
    height: 100% !important;
    object-fit: cover;
    object-position: left bottom;
    z-index: 0;
  }
  .fashion-v2-newsletter-content {
    position: relative;
    z-index: 2;
    max-width: 520px;
  }
  .fashion-v2-newsletter-kicker {
    display: block;
    color: #dfb261;
    font-size: 13px;
    font-weight: 700;
    letter-spacing: 0.1em;
    text-transform: uppercase;
    margin-bottom: 10px;
  }
  .fashion-v2-newsletter-title {
    color: #ffffff;
    font-family: var(--font-family-body, 'Mulish', sans-serif);
    font-size: clamp(1.75rem, 3vw, 2.5rem);
    font-weight: 800;
    line-height: 1.18;
    margin: 0 0 10px;
  }
  .fashion-v2-newsletter-sub {
    color: rgba(255, 255, 255, 0.84);
    font-size: 15px;
    line-height: 1.5;
    margin: 0 0 24px;
  }
  .fashion-v2-newsletter-pill {
    display: flex;
    align-items: center;
    background: #ffffff;
    border-radius: 50px;
    padding: 4px;
    max-width: 470px;
    box-shadow: 0 10px 24px rgba(0, 0, 0, 0.22);
  }
  .fashion-v2-newsletter-pill input {
    flex: 1 1 auto;
    min-width: 0;
    border: 0 !important;
    background: transparent !important;
    box-shadow: none !important;
    padding: 10px 18px !important;
    font-size: 14px;
    color: #161411;
    outline: none;
  }
  .fashion-v2-newsletter-pill button {
    flex-shrink: 0;
    border: 0;
    border-radius: 50px;
    background: #dfb261;
    color: #161411;
    font-size: 14px;
    font-weight: 700;
    padding: 11px 24px;
    display: inline-flex;
    align-items: center;
    gap: 8px;
    cursor: pointer;
    transition: filter 0.2s ease, transform 0.2s ease;
  }
  .fashion-v2-newsletter-pill button:hover {
    filter: brightness(1.06);
  }
  @media (max-width: 991.98px) {
    .fashion-v2-newsletter-banner { min-height: 290px; padding: 44px 0; }
    .fashion-v2-newsletter-bg { width: 100% !important; object-position: right bottom; }
  }
  @media (max-width: 575.98px) {
    .fashion-v2-newsletter-banner { min-height: 250px; padding: 34px 0; }
    .fashion-v2-newsletter-bg { opacity: 0.45; }
    .fashion-v2-newsletter-pill button { padding: 10px 16px; font-size: 13px; }
  }

  /* Task 2: Center Popular/Featured Collection Tabs on Fashion Theme Only */
  body.theme-fashion .popular-product .tabs-navigation {
    justify-content: center !important;
    width: 100% !important;
  }
  body.theme-fashion .popular-product .tabs-navigation .nav-tabs {
    justify-content: center !important;
    margin-left: auto !important;
    margin-right: auto !important;
  }

  /* Task 3: Below Category Wide Banner (Travel in Style reference style) */
  .fashion-v2-promo-banner-sec {
    padding: 12px 0 48px;
    background: #ffffff;
  }
  .fashion-v2-promo-banner-card {
    position: relative;
    border-radius: 18px;
    overflow: hidden;
    min-height: 360px;
    display: flex;
    align-items: center;
    background: #f5efe6;
    box-shadow: 0 12px 32px rgba(17, 17, 17, 0.08);
  }
  .fashion-v2-promo-banner-img {
    position: absolute !important;
    inset: 0;
    width: 100% !important;
    height: 100% !important;
    object-fit: cover !important;
    object-position: center right !important;
    z-index: 0;
  }
  .fashion-v2-promo-banner-fade {
    position: absolute;
    inset: 0;
    background: linear-gradient(90deg, rgba(248, 244, 238, 0.88) 0%, rgba(248, 244, 238, 0.55) 36%, rgba(248, 244, 238, 0) 64%);
    z-index: 1;
    pointer-events: none;
  }
  .fashion-v2-promo-banner-body {
    position: relative;
    z-index: 2;
    padding: 46px 52px;
    max-width: 520px;
  }
  .fashion-v2-promo-banner-title {
    margin: 0 0 10px;
    font-family: var(--font-family-body, 'Mulish', sans-serif);
    font-size: clamp(1.7rem, 2.7vw, 2.45rem);
    font-weight: 800;
    line-height: 1.15;
    color: #161411;
  }
  .fashion-v2-promo-banner-sub {
    margin: 0 0 22px;
    font-size: 16px;
    line-height: 1.5;
    color: #3f3a34;
  }
  .fashion-v2-promo-banner-btn {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 12px 26px;
    border-radius: 50px;
    background: #dfb261;
    color: #161411;
    font-size: 14px;
    font-weight: 700;
    text-decoration: none;
    box-shadow: 0 6px 16px rgba(0, 0, 0, 0.12);
    transition: transform 0.2s ease, filter 0.2s ease;
  }
  .fashion-v2-promo-banner-btn:hover {
    color: #161411;
    transform: translateY(-2px);
    filter: brightness(1.05);
  }
  @media (max-width: 767.98px) {
    .fashion-v2-promo-banner-sec { padding: 8px 0 36px; }
    .fashion-v2-promo-banner-card { min-height: 270px; align-items: flex-end; }
    .fashion-v2-promo-banner-img { object-position: center center !important; }
    .fashion-v2-promo-banner-body { padding: 24px 20px; }
    .fashion-v2-promo-banner-fade {
      display: none !important;
      opacity: 0 !important;
    }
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
              if (in_array(strtolower((string)$slideBtnBg), ['#ffffff', '#fff']) && (empty($slideBtnFont) || in_array(strtolower((string)$slideBtnFont), ['#ffffff', '#fff']))) {
                  $slideBtnBg = '';
                  $slideBtnFont = '';
              }
              $slideBtnHref = !empty($heroSlide->btn_url) ? $heroSlide->btn_url : route('front.user.shop', getParam());
              $slideBtnLabel = !empty($heroSlide->btn_name) ? $heroSlide->btn_name : (!empty($heroSlide->btn_url) ? ($keywords['Shop Now'] ?? __('Shop Now')) : '');
            @endphp
            <div class="fashion-v2-hero-slide">
              <img class="fashion-v2-hero-bg" src="{{ $slideImgUrl }}" alt="{{ $heroSlide->title ?? ($userBs->website_title ?? 'Hero Banner') }}">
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
                    @if (!empty($slideBtnLabel))
                      <a href="{{ $slideBtnHref }}" class="fashion-v2-hero-btn"
                        style="{{ $slideBtnBg ? 'background:' . $slideBtnBg . ';' : '' }}{{ $slideBtnFont ? 'color:' . $slideBtnFont . ';' : '' }}">
                        <span>{{ $slideBtnLabel }}</span>
                        <i class="fal fa-arrow-right"></i>
                      </a>
                    @endif
                  </div>
                </div>
              </div>
              <div class="fashion-v2-hero-mobile-img d-block d-md-none">
                <img src="{{ $slideImgUrl }}" alt="{{ $heroSlide->title ?? ($userBs->website_title ?? 'Hero Banner') }}">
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
          <div class="fashion-v2-hero-mobile-img d-block d-md-none">
            <img src="{{ $fallbackHeroBg }}" alt="{{ $userBs->website_title ?? 'Hero Banner' }}">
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

  @if ($ubs->category_section == 1)
    <!-- Shop by Category Start (Displayed First Below Hero) -->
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
          @php
            $uniqueCategories = collect($item_categories)->unique('slug')->values();
          @endphp
          <div class="fashion-v2-cat-wrap">
            <button type="button" class="fashion-v2-cat-arrow prev" id="fashion-v2-cat-prev" aria-label="Previous Category" disabled>
              <i class="fas fa-chevron-left"></i>
            </button>
            <div class="fashion-v2-cat-track" id="fashion-v2-cat-slider">
              @foreach ($uniqueCategories as $cat)
                @php
                  $catBgStyle = !empty($cat->category_background_image)
                      ? "background-image: url('" . asset('assets/front/img/user/items/category_background/' . $cat->category_background_image) . "'); background-size: cover; background-position: center;"
                      : '';
                @endphp
                <div class="fashion-v2-cat-slide">
                  <a href="{{ route('front.user.shop', [getParam(), 'category=' . $cat->slug]) }}" class="fashion-v2-cat-card"
                    @if ($catBgStyle) style="{{ $catBgStyle }}" @endif>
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
              <div class="fashion-v2-cat-spacer" id="fashion-v2-cat-spacer" aria-hidden="true"></div>
            </div>
            <button type="button" class="fashion-v2-cat-arrow next" id="fashion-v2-cat-next" aria-label="Next Category">
              <i class="fas fa-chevron-right"></i>
            </button>
          </div>
        @endif
      </div>
    </section>
    <!-- Shop by Category End -->
  @endif

  @if ($ubs->middle_banner_section == 1 && (count($banners) > 0 || count($item_categories) > 0))
    <!-- Scrollable Banner Tiles Start (Displayed Below Categories; Excludes below_category Wide Banners) -->
    @php
      $collectionTiles = collect();
      foreach ($banners as $bItem) {
          if (!empty($bItem->position) && $bItem->position !== 'middle') {
              continue;
          }
          $rawColor = !empty($bItem->title_color) ? format_color($bItem->title_color) : '';
          $normalizedColor = strtolower(str_replace(' ', '', $rawColor));
          if (in_array($normalizedColor, ['#fff', '#ffffff', 'white', 'rgb(255,255,255)'], true)) {
              $rawColor = '';
          }
          $collectionTiles->push((object)[
              'title' => $bItem->title ?: ($bItem->subtitle ?: ''),
              'color' => $rawColor,
              'url'   => !empty($bItem->banner_url) ? $bItem->banner_url : route('front.user.shop', getParam()),
              'img'   => asset('assets/front/img/user/banners/' . $bItem->banner_img),
          ]);
      }
      if ($collectionTiles->count() < 6 && count($item_categories) > 0) {
          foreach ($item_categories as $catTile) {
              if ($collectionTiles->count() >= 6) break;
              $alreadyListed = $collectionTiles->contains(function ($tile) use ($catTile) {
                  return strtolower(trim($tile->title)) === strtolower(trim($catTile->name));
              });
              if (!$alreadyListed) {
                  $collectionTiles->push((object)[
                      'title' => $catTile->name,
                      'color' => '',
                      'url'   => route('front.user.shop', [getParam(), 'category=' . $catTile->slug]),
                      'img'   => !empty($catTile->image) ? asset('assets/front/img/user/items/categories/' . $catTile->image) : asset('assets/front/images/placeholder.png'),
                  ]);
              }
          }
      }
    @endphp
    @if ($collectionTiles->count() > 0)
      <section class="fashion-v2-collections">
        <div class="container">
          <div class="fashion-v2-coll-wrap">
            <button type="button" class="fashion-v2-coll-arrow prev" id="fashion-v2-coll-prev" aria-label="Previous Banner" style="display: none;" disabled>
              <i class="fas fa-chevron-left"></i>
            </button>
            <div class="fashion-v2-coll-grid" id="fashion-v2-coll-track">
              @foreach ($collectionTiles as $tile)
                <a href="{{ $tile->url }}" class="fashion-v2-coll-card">
                  <div class="fashion-v2-coll-img">
                    <img class="lazyload blur-up" src="{{ asset('assets/front/images/placeholder.png') }}"
                      data-src="{{ $tile->img }}"
                      alt="{{ $tile->title ?: 'Collection Banner' }}">
                  </div>
                  @if (!empty($tile->title))
                    <h3 class="fashion-v2-coll-title" @if($tile->color) style="color: {{ $tile->color }};" @endif>{{ $tile->title }}</h3>
                  @endif
                </a>
              @endforeach
            </div>
            <button type="button" class="fashion-v2-coll-arrow next" id="fashion-v2-coll-next" aria-label="Next Banner" style="display: none;">
              <i class="fas fa-chevron-right"></i>
            </button>
          </div>
        </div>
      </section>
    @endif
    <!-- Scrollable Banner Tiles End -->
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

  @php
    $widePromoBanners = isset($below_category_banners) && count($below_category_banners) > 0
        ? $below_category_banners
        : collect();
  @endphp
  @if ($widePromoBanners->count() > 0)
    <!-- Below Category Wide Promo Banner Start (Dynamic Dashboard Banners: Position Below Category) -->
    <section class="fashion-v2-promo-banner-sec">
      <div class="container">
        @foreach ($widePromoBanners as $wBanner)
          @php
            $wTitleColor = !empty($wBanner->title_color) ? format_color($wBanner->title_color) : '';
            $wSubColor   = !empty($wBanner->subtitle_color) ? format_color($wBanner->subtitle_color) : '';
            $wBtnBg      = !empty($wBanner->btn_bg_color) ? format_color($wBanner->btn_bg_color) : '';
            $wBtnFont    = !empty($wBanner->btn_font_color) ? format_color($wBanner->btn_font_color) : '';
            if (in_array(strtolower((string)$wBtnBg), ['#ffffff', '#fff']) && (empty($wBtnFont) || in_array(strtolower((string)$wBtnFont), ['#ffffff', '#fff']))) {
                $wBtnBg = '';
                $wBtnFont = '';
            }
          @endphp
          <div class="fashion-v2-promo-banner-card {{ !$loop->last ? 'mb-4' : '' }}">
            <img class="fashion-v2-promo-banner-img lazyload" src="{{ asset('assets/front/images/placeholder.png') }}"
              data-src="{{ asset('assets/front/img/user/banners/' . $wBanner->banner_img) }}"
              alt="{{ $wBanner->title ?? 'Promo Banner' }}">
            <div class="fashion-v2-promo-banner-fade"></div>
            <div class="fashion-v2-promo-banner-body">
              @if (!empty($wBanner->title))
                <h2 class="fashion-v2-promo-banner-title" @if($wTitleColor) style="color: {{ $wTitleColor }};" @endif>{{ $wBanner->title }}</h2>
              @endif
              @if (!empty($wBanner->subtitle))
                <p class="fashion-v2-promo-banner-sub" @if($wSubColor) style="color: {{ $wSubColor }};" @endif>{{ $wBanner->subtitle }}</p>
              @endif
              @if (!empty($wBanner->button_text) || !empty($wBanner->banner_url))
                <a href="{{ !empty($wBanner->banner_url) ? $wBanner->banner_url : route('front.user.shop', getParam()) }}" class="fashion-v2-promo-banner-btn"
                  style="{{ $wBtnBg ? 'background:' . $wBtnBg . ';' : '' }}{{ $wBtnFont ? 'color:' . $wBtnFont . ';' : '' }}">
                  <span>{{ !empty($wBanner->button_text) ? $wBanner->button_text : ($keywords['Explore Collection'] ?? __('Explore Collection')) }}</span>
                  <i class="fal fa-arrow-right"></i>
                </a>
              @endif
            </div>
          </div>
        @endforeach
      </div>
    </section>
    <!-- Below Category Wide Promo Banner End -->
  @elseif ($ubs->call_to_action_section == 1 && !empty($callToAction) && (!empty($callToAction->background_image) || !empty($callToAction->title)))
    <!-- Fallback Dynamic Wide Banner from Call to Action if no Below Category Banner uploaded yet -->
    <section class="fashion-v2-promo-banner-sec">
      <div class="container">
        <div class="fashion-v2-promo-banner-card">
          @if (!empty($callToAction->background_image))
            <img class="fashion-v2-promo-banner-img lazyload" src="{{ asset('assets/front/images/placeholder.png') }}"
              data-src="{{ asset('assets/front/img/cta/' . $callToAction->background_image) }}"
              alt="{{ $callToAction->title ?? 'Promo Banner' }}">
          @endif
          <div class="fashion-v2-promo-banner-fade"></div>
          <div class="fashion-v2-promo-banner-body">
            @if (!empty($callToAction->title))
              <h2 class="fashion-v2-promo-banner-title">{{ $callToAction->title }}</h2>
            @endif
            @if (!empty($callToAction->text))
              <p class="fashion-v2-promo-banner-sub">{{ $callToAction->text }}</p>
            @endif
            @if (!empty($callToAction->button_text) || !empty($callToAction->button_url))
              <a href="{{ !empty($callToAction->button_url) ? $callToAction->button_url : route('front.user.shop', getParam()) }}" class="fashion-v2-promo-banner-btn">
                <span>{{ !empty($callToAction->button_text) ? $callToAction->button_text : ($keywords['Explore Collection'] ?? __('Explore Collection')) }}</span>
                <i class="fal fa-arrow-right"></i>
              </a>
            @endif
          </div>
        </div>
      </div>
    </section>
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

  @if ($ubs->featuers_section == 1 && isset($how_work_steps) && count($how_work_steps) > 0)
    <!-- Features / Trust Bar Start (Reference Image 5 Top Strip) -->
    <section class="fashion-v2-trust-bar">
      <div class="container">
        <div class="fashion-v2-trust-grid">
          @foreach ($how_work_steps->take(4) as $how_work_step)
            <div class="fashion-v2-trust-item">
              <div class="fashion-v2-trust-icon">
                <i class="{{ $how_work_step->icon }}"></i>
              </div>
              <h5>{{ $how_work_step->title }}</h5>
              <p>{{ $how_work_step->text }}</p>
            </div>
          @endforeach
        </div>
      </div>
    </section>
    <!-- Features / Trust Bar End -->
  @endif

  @if ($ubs->video_banner_section == 1)
    <!-- Dark Newsletter Promo Banner Start (Reference Image 5 Middle Banner) -->
    @php
      $newsletterBannerBg = !empty($userSec->video_background_image)
          ? asset('assets/front/img/hero_slider/' . $userSec->video_background_image)
          : (!empty($footer->background_image)
              ? asset('assets/front/img/footer/' . $footer->background_image)
              : asset('assets/user-front/images/fashion/banner/video-banner.jpg'));
    @endphp
    <section class="fashion-v2-newsletter-banner">
      <img class="fashion-v2-newsletter-bg lazyload" src="{{ asset('assets/front/images/placeholder.png') }}"
        data-src="{{ $newsletterBannerBg }}" alt="Newsletter Banner">
      <div class="container position-relative" style="z-index: 2;">
        <div class="fashion-v2-newsletter-content">
          <span class="fashion-v2-newsletter-kicker">{{ @$footer->subscriber_title ?? ($keywords['Join Our Newsletter'] ?? __('JOIN OUR NEWSLETTER')) }}</span>
          <h2 class="fashion-v2-newsletter-title">{{ $userSec->video_section_title ?? ($keywords['Get 10% OFF Today!'] ?? __('Get 10% OFF Today!')) }}</h2>
          @if (!empty(@$footer->subscriber_text))
            <p class="fashion-v2-newsletter-sub">{{ $footer->subscriber_text }}</p>
          @endif
          <form class="newsletter-form" action="{{ route('front.user.subscribe', getParam()) }}" method="POST">
            @csrf
            <div class="fashion-v2-newsletter-pill">
              <input type="email" name="email" placeholder="{{ $keywords['Enter_Email_Address'] ?? __('Enter your email address') }}" autocomplete="off" required>
              <button type="submit">
                <span>{{ $keywords['Subscribe'] ?? __('Subscribe') }}</span>
                <i class="fal fa-arrow-right"></i>
              </button>
            </div>
          </form>
        </div>
      </div>
    </section>
    <!-- Dark Newsletter Promo Banner End -->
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
      var mobileNav = document.querySelector('.mobile-navbar');
      if (hero) {
        var headerH = header ? Math.round(header.getBoundingClientRect().height) : 0;
        var mobileH = mobileNav ? Math.round(mobileNav.getBoundingClientRect().height) : 0;
        var h = Math.max(headerH, mobileH);
        if (h > 0) {
          hero.style.setProperty('margin-top', h + 'px', 'important');
        }
      }
    }
    adjustFashionHeroOffset();
    $(window).on('load resize', adjustFashionHeroOffset);

    // Task 1: Hero Slider (smooth horizontal slide on mobile & desktop)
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
        speed: 550,
        fade: false,
        cssEase: 'cubic-bezier(0.25, 1, 0.5, 1)',
        swipe: true,
        touchMove: true,
        draggable: true,
        touchThreshold: 12,
        waitForAnimate: false,
        rtl: isRtl,
        prevArrow: '<button type="button" class="slick-prev" aria-label="Previous"><i class="fas fa-chevron-left"></i></button>',
        nextArrow: '<button type="button" class="slick-next" aria-label="Next"><i class="fas fa-chevron-right"></i></button>'
      });
    }

    // Scrollable Banner Tiles Strip (displays >6 banners smoothly)
    var collTrack = document.getElementById('fashion-v2-coll-track');
    var collPrevBtn = document.getElementById('fashion-v2-coll-prev');
    var collNextBtn = document.getElementById('fashion-v2-coll-next');
    if (collTrack && collPrevBtn && collNextBtn) {
      var syncCollArrows = function() {
        var maxScroll = collTrack.scrollWidth - collTrack.clientWidth;
        var hasOverflow = maxScroll > 6 && window.innerWidth >= 768;
        collPrevBtn.style.display = hasOverflow ? 'inline-flex' : 'none';
        collNextBtn.style.display = hasOverflow ? 'inline-flex' : 'none';
        if (hasOverflow) {
          var pos = Math.abs(collTrack.scrollLeft);
          collPrevBtn.disabled = pos <= 6;
          collNextBtn.disabled = pos >= (maxScroll - 6);
        }
      };
      var scrollCollTrack = function(dir) {
        var step = collTrack.clientWidth || 400;
        collTrack.scrollBy({ left: (isRtl ? -dir : dir) * step, behavior: 'smooth' });
      };
      collPrevBtn.addEventListener('click', function() { scrollCollTrack(-1); });
      collNextBtn.addEventListener('click', function() { scrollCollTrack(1); });
      collTrack.addEventListener('scroll', syncCollArrows, { passive: true });
      window.addEventListener('load', syncCollArrows);
      window.addEventListener('resize', syncCollArrows);
      syncCollArrows();
    }

    // Shop by Category Track (page-based smooth scroll + snap so categories never repeat mid-scroll)
    var catTrack = document.getElementById('fashion-v2-cat-slider');
    var catPrevBtn = document.getElementById('fashion-v2-cat-prev');
    var catNextBtn = document.getElementById('fashion-v2-cat-next');
    var catSpacer = document.getElementById('fashion-v2-cat-spacer');
    if (catTrack && catPrevBtn && catNextBtn) {
      var catSlides = catTrack.querySelectorAll('.fashion-v2-cat-slide');
      var getCatCols = function() {
        var w = window.innerWidth;
        return w >= 1200 ? 4 : (w >= 768 ? 3 : 2);
      };
      var syncCatLayout = function() {
        var cols = getCatCols();
        var total = catSlides.length;
        for (var i = 0; i < total; i++) {
          catSlides[i].style.scrollSnapAlign = (i % cols === 0) ? 'start' : 'none';
        }
        var remainder = total % cols;
        if (catSpacer && total > cols && remainder > 0) {
          var firstW = catSlides[0] ? catSlides[0].getBoundingClientRect().width : 0;
          var style = window.getComputedStyle(catTrack);
          var gapVal = parseFloat(style.columnGap || style.gap) || 12;
          var missing = cols - remainder;
          var spacerW = Math.max(0, (firstW * missing) + (gapVal * (missing - 1)));
          catSpacer.style.width = spacerW + 'px';
          catSpacer.style.minWidth = spacerW + 'px';
          catSpacer.style.display = 'block';
        } else if (catSpacer) {
          catSpacer.style.display = 'none';
        }
        var showArrows = total > cols;
        catPrevBtn.style.display = showArrows ? 'inline-flex' : 'none';
        catNextBtn.style.display = showArrows ? 'inline-flex' : 'none';
        updateCatArrowState();
      };
      var updateCatArrowState = function() {
        var maxScroll = catTrack.scrollWidth - catTrack.clientWidth;
        var pos = Math.abs(catTrack.scrollLeft);
        catPrevBtn.disabled = pos <= 6;
        catNextBtn.disabled = pos >= (maxScroll - 6);
      };
      var scrollCatPage = function(direction) {
        var cols = getCatCols();
        var firstW = catSlides[0] ? catSlides[0].getBoundingClientRect().width : 0;
        var style = window.getComputedStyle(catTrack);
        var gapVal = parseFloat(style.columnGap || style.gap) || 12;
        var step = (firstW + gapVal) * cols;
        if (step <= 0) step = catTrack.clientWidth;
        catTrack.scrollBy({ left: (isRtl ? -direction : direction) * step, behavior: 'smooth' });
      };
      catPrevBtn.addEventListener('click', function() { scrollCatPage(-1); });
      catNextBtn.addEventListener('click', function() { scrollCatPage(1); });
      catTrack.addEventListener('scroll', updateCatArrowState, { passive: true });
      window.addEventListener('resize', syncCatLayout);
      syncCatLayout();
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
        prevArrow: '<button type="button" class="slick-prev" aria-label="Previous"><i class="fas fa-chevron-left"></i></button>',
        nextArrow: '<button type="button" class="slick-next" aria-label="Next"><i class="fas fa-chevron-right"></i></button>',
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
