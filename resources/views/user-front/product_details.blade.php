@extends('user-front.layout')
@php
  $user = $user ?? (app('user') ?? getUser());
  $username = $user ? $user->username : '';
@endphp
@section('page-title', $product->title ?? ($keywords['Product_Details'] ?? __('Product Details')))
@section('breadcrumb_title', $product->title ?? ($keywords['Product_Details'] ?? __('Product Details')))
@section('breadcrumb_second_title', $keywords['Product_Details'] ?? __('Product Details'))
@section('og-meta')
  <!--- For Social Media Share Thumbnail --->
  <meta property="og:title" content="{{ $product->title . ' | ' . $username }}">
  <meta property="og:description" content="{{ $product->summary }}">
  <meta property="og:image" content="{{ user_item_image_url($product->item->thumbnail ?? '', 'thumbnail') }}">
  <meta property="og:url" content="{{ url()->current() }}">
  <meta property="og:image:type" content="image/png">
  <meta property="og:image:width" content="1024">
  <meta property="og:image:height" content="1024">
  <meta name="twitter:card" content="summary_large_image">
@endsection

@section('styles')
<style>
/* ============================================================
   GLOBAL PRODUCT DETAILS: BUY NOW CARD, TICKET COUPONS, STICKY GALLERY & ACTION ROW
   ============================================================ */

/* 1. STICKY LEFT GALLERY */
.product-single,
.product-single-default {
  overflow: visible !important;
}

.product-single-default > .row {
  align-items: flex-start !important;
}

.product-gallery-sticky-col {
  padding-top: 0 !important;
  margin-top: 0 !important;
}

.product-single-default .product-single-gallery,
.product-single-default .product-single-details {
  padding-top: 15px !important;
  margin-top: 0 !important;
}

@media (min-width: 992px) {
  .product-gallery-sticky-col {
    position: -webkit-sticky !important;
    position: sticky !important;
    top: 95px !important;
    align-self: flex-start !important;
    z-index: 10 !important;
  }
}

/* 2. SINGLE ROW ACTION BUTTONS (Never hide heart icon on mobile) */
.product-action-single-row {
  display: flex !important;
  align-items: center !important;
  flex-wrap: nowrap !important;
  gap: 8px !important;
  width: 100% !important;
  max-width: 100% !important;
}

.product-action-single-row .quantity-input {
  flex: 0 0 95px !important;
  width: 95px !important;
  min-width: 95px !important;
  height: 42px !important;
  display: flex !important;
  align-items: center !important;
  justify-content: space-between !important;
}

.product-action-single-row .quantity-input .quantity_field {
  width: 35px !important;
  text-align: center !important;
  font-weight: 700 !important;
  font-size: 14px !important;
  border: none !important;
  background: transparent !important;
  padding: 0 !important;
}

.product-action-single-row .quantity-input .quantity-btn {
  width: 30px !important;
  height: 100% !important;
  display: flex !important;
  align-items: center !important;
  justify-content: center !important;
  cursor: pointer !important;
}

.product-action-single-row .btn-add-to-cart-single {
  flex: 1 1 auto !important;
  max-width: 160px !important;
  height: 42px !important;
  font-weight: 700 !important;
  font-size: 13px !important;
  border-radius: 8px !important;
  padding: 0 10px !important;
  white-space: nowrap !important;
  overflow: hidden !important;
  text-overflow: ellipsis !important;
  display: inline-flex !important;
  align-items: center !important;
  justify-content: center !important;
}

.product-action-single-row .action-extra-btns {
  flex: 0 0 auto !important;
  display: inline-flex !important;
  align-items: center !important;
  gap: 6px !important;
}

.product-action-single-row .action-extra-btns .btn-icon {
  width: 38px !important;
  min-width: 38px !important;
  height: 42px !important;
  flex-shrink: 0 !important;
  display: inline-flex !important;
  align-items: center !important;
  justify-content: center !important;
  padding: 0 !important;
}

@media (min-width: 768px) {
  .product-action-single-row {
    gap: 12px !important;
  }
  .product-action-single-row .btn-add-to-cart-single {
    flex: 0 0 auto !important;
    max-width: 220px !important;
    padding: 0 20px !important;
    font-size: 14px !important;
  }
}

@media (max-width: 420px) {
  .product-action-single-row {
    gap: 5px !important;
  }
  .product-action-single-row .quantity-input {
    flex: 0 0 86px !important;
    width: 86px !important;
    min-width: 86px !important;
  }
  .product-action-single-row .btn-add-to-cart-single {
    max-width: 135px !important;
    font-size: 12px !important;
    padding: 0 6px !important;
  }
  .product-action-single-row .action-extra-btns {
    gap: 4px !important;
  }
  .product-action-single-row .action-extra-btns .btn-icon {
    width: 34px !important;
    min-width: 34px !important;
  }
}

/* 3. BUY NOW BANNER CARD */
.product-buy-now-wrapper {
  width: 100%;
}

@media (min-width: 768px) {
  .product-buy-now-wrapper {
    max-width: 500px !important;
  }
}

.product-buy-now-card {
  background: #144e2b !important;
  background-image: linear-gradient(135deg, #15552f 0%, #0e3d21 100%) !important;
  border-radius: 14px !important;
  padding: 8px 16px 10px 16px !important;
  box-shadow: 0 4px 16px rgba(14, 61, 33, 0.25) !important;
  position: relative;
  color: #ffffff !important;
  cursor: pointer !important;
  user-select: none;
  transition: transform 0.2s ease, filter 0.2s ease, box-shadow 0.2s ease;
}

.product-buy-now-card:hover {
  transform: translateY(-1.5px);
  filter: brightness(1.05);
  box-shadow: 0 6px 20px rgba(14, 61, 33, 0.35) !important;
}

.product-buy-now-card:active {
  transform: translateY(0);
  filter: brightness(0.98);
}

.product-buy-now-card .buy-now-shipping-tag {
  display: block;
  text-align: center;
  font-size: 11px;
  font-weight: 800;
  letter-spacing: 0.5px;
  color: #ffffff;
  text-transform: uppercase;
  padding-bottom: 6px;
  margin-bottom: 8px;
  border-bottom: 1px solid rgba(255, 255, 255, 0.16);
  background: transparent !important;
  border-radius: 0 !important;
}

.product-buy-now-card .pulse-dot {
  width: 8px;
  height: 8px;
  background-color: #22c55e;
  border-radius: 50%;
  display: inline-block;
  vertical-align: middle;
  margin-right: 6px;
  box-shadow: 0 0 0 3px rgba(34, 197, 94, 0.4);
  animation: pulseGreen 1.8s infinite;
}

@keyframes pulseGreen {
  0% { box-shadow: 0 0 0 0 rgba(34, 197, 94, 0.7); }
  70% { box-shadow: 0 0 0 6px rgba(34, 197, 94, 0); }
  100% { box-shadow: 0 0 0 0 rgba(34, 197, 94, 0); }
}

.product-buy-now-card .buy-now-main-row {
  display: flex;
  align-items: center;
  justify-content: space-between;
  flex-wrap: nowrap;
}

.product-buy-now-card .buy-now-left-col {
  display: flex;
  align-items: center;
}

.product-buy-now-card .buy-now-heading-text {
  font-size: 18px;
  font-weight: 900;
  color: #ffffff !important;
  text-transform: uppercase;
  letter-spacing: 0.5px;
  white-space: nowrap;
}

.product-buy-now-card .buy-now-arrow-btn {
  width: 26px;
  height: 26px;
  border-radius: 50%;
  background: rgba(255, 255, 255, 0.22);
  color: #ffffff;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  font-size: 11px;
  margin-left: 8px;
  flex-shrink: 0;
  transition: transform 0.2s ease, background 0.2s ease;
}

.product-buy-now-card:hover .buy-now-arrow-btn {
  transform: translateX(2px);
  background: rgba(255, 255, 255, 0.32);
}

.product-buy-now-card .buy-now-payment-capsule {
  background: rgba(0, 0, 0, 0.35);
  border: 1px solid rgba(255, 255, 255, 0.14);
  border-radius: 30px;
  padding: 3px 10px;
  display: inline-flex;
  align-items: center;
  gap: 5px;
  flex-shrink: 0;
}

.product-buy-now-card .pay-logo-badge {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  font-weight: 700;
}

.product-buy-now-card .pay-logo-badge.gpay {
  width: 22px;
  height: 22px;
  background: #ffffff;
  border-radius: 50%;
  display: inline-flex;
  align-items: center;
  justify-content: center;
}

.product-buy-now-card .pay-logo-badge.phonepe {
  background: #5f259f;
  color: #ffffff;
  width: 22px;
  height: 22px;
  border-radius: 50%;
  font-size: 12px;
}

.product-buy-now-card .pay-logo-badge.paytm {
  background: #00b9f5;
  color: #ffffff;
  border-radius: 4px;
  padding: 1px 6px;
  font-size: 10px;
  font-weight: 800;
  letter-spacing: -0.2px;
}

.product-buy-now-card .buy-now-price-col {
  display: flex;
  align-items: center;
}

.product-buy-now-card .buy-now-v-divider {
  width: 1px;
  height: 34px;
  background-color: rgba(255, 255, 255, 0.2);
  margin-right: 12px;
  flex-shrink: 0;
}

.product-buy-now-card .buy-now-old-price {
  font-size: 13px;
  font-weight: 600;
  color: rgba(255, 255, 255, 0.7);
  text-decoration: line-through;
  margin-right: 6px;
  white-space: nowrap;
}

.product-buy-now-card .buy-now-current-price {
  font-size: 24px;
  font-weight: 900;
  color: #26e36d !important;
  line-height: 1;
  letter-spacing: -0.5px;
  white-space: nowrap;
}

.product-buy-now-card .buy-now-save-tag {
  background: rgba(0, 0, 0, 0.42);
  color: #ffffff;
  font-size: 10px;
  font-weight: 700;
  padding: 2px 8px;
  border-radius: 5px;
  display: inline-block;
  margin-top: 3px;
  white-space: nowrap;
}

.buy-now-trust-footer {
  font-size: 12px;
  color: #166534;
  font-weight: 600;
  margin-top: 8px;
}

@media (max-width: 575px) {
  .product-buy-now-card {
    padding: 7px 10px 8px 10px !important;
    border-radius: 12px !important;
  }
  .product-buy-now-card .buy-now-shipping-tag {
    font-size: 9.5px;
    letter-spacing: 0.2px;
    padding-bottom: 4px;
    margin-bottom: 6px;
  }
  .product-buy-now-card .buy-now-heading-text {
    font-size: 14px;
  }
  .product-buy-now-card .buy-now-arrow-btn {
    width: 20px;
    height: 20px;
    font-size: 9px;
    margin-left: 4px;
  }
  .product-buy-now-card .buy-now-payment-capsule {
    padding: 2px 6px;
    gap: 3px;
    margin-left: 4px !important;
  }
  .product-buy-now-card .pay-logo-badge.gpay,
  .product-buy-now-card .pay-logo-badge.phonepe {
    width: 17px;
    height: 17px;
  }
  .product-buy-now-card .pay-logo-badge.gpay svg {
    width: 13px;
    height: 13px;
  }
  .product-buy-now-card .pay-logo-badge.phonepe {
    font-size: 9px;
  }
  .product-buy-now-card .pay-logo-badge.paytm {
    font-size: 8px;
    padding: 1px 4px;
  }
  .product-buy-now-card .buy-now-v-divider {
    height: 26px;
    margin-right: 6px;
  }
  .product-buy-now-card .buy-now-old-price {
    font-size: 10.5px;
  }
  .product-buy-now-card .buy-now-current-price {
    font-size: 17px;
  }
  .product-buy-now-card .buy-now-save-tag {
    font-size: 8.5px;
    padding: 1px 5px;
    margin-top: 1px;
  }
  .buy-now-trust-footer {
    font-size: 11px;
  }
}

/* 4. TICKET COUPONS HORIZONTAL SCROLL TRACK */
.product-coupons-wrapper {
  width: 100%;
  margin-top: 18px;
}

.coupons-scroll-track {
  display: flex;
  gap: 14px;
  overflow-x: auto;
  padding: 4px 2px 14px;
  -webkit-overflow-scrolling: touch;
  scrollbar-width: thin;
  scrollbar-color: #cbd5e1 transparent;
}

.coupons-scroll-track::-webkit-scrollbar {
  height: 6px;
}

.coupons-scroll-track::-webkit-scrollbar-thumb {
  background-color: #cbd5e1;
  border-radius: 10px;
}

.coupon-ticket-item {
  flex: 0 0 auto;
  min-width: 290px;
  max-width: 320px;
  background: #ffffff;
  border: 1px solid #ede8e1;
  border-radius: 18px;
  box-shadow: 0 4px 14px rgba(0, 0, 0, 0.05);
  display: flex;
  align-items: center;
  position: relative;
  overflow: hidden;
  padding: 12px 10px;
  transition: transform 0.2s ease, box-shadow 0.2s ease;
}

.coupon-ticket-item:hover {
  transform: translateY(-2px);
  box-shadow: 0 8px 22px rgba(0, 0, 0, 0.09);
}

.coupon-ticket-item .ticket-info-box {
  flex: 1 1 auto;
  padding-right: 6px;
}

.coupon-ticket-item .ticket-badge-pill {
  display: inline-flex;
  align-items: center;
  background: #f1f5f9;
  border-radius: 20px;
  padding: 2px 8px 2px 4px;
  font-size: 10px;
  font-weight: 700;
  color: #0f172a;
  gap: 4px;
  margin-bottom: 6px;
}

.coupon-ticket-item .ticket-badge-pill span {
  background: linear-gradient(135deg, #f97316 0%, #ea580c 100%);
  color: #ffffff;
  padding: 1px 8px;
  border-radius: 12px;
  font-size: 10px;
  font-weight: 700;
}

.coupon-ticket-item .ticket-title-text {
  font-size: 16px;
  font-weight: 800;
  color: #111827;
  margin: 0 0 3px;
  line-height: 1.25;
}

.coupon-ticket-item .ticket-desc-text {
  font-size: 11px;
  color: #64748b;
  margin: 0;
  line-height: 1.35;
}

.coupon-ticket-item .ticket-perforation {
  width: 1px;
  height: 100%;
  position: relative;
  display: flex;
  flex-direction: column;
  align-items: center;
  margin: 0 10px;
  min-height: 70px;
}

.coupon-ticket-item .ticket-perforation .dashed-stitch {
  width: 1px;
  height: 100%;
  border-left: 1.5px dashed #cbd5e1;
}

.coupon-ticket-item .ticket-perforation .notch {
  width: 14px;
  height: 14px;
  background-color: #faf7f2;
  border-radius: 50%;
  position: absolute;
  left: -7px;
  z-index: 2;
  border: 1px solid #ede8e1;
}

.coupon-ticket-item .ticket-perforation .top-cut {
  top: -18px;
}

.coupon-ticket-item .ticket-perforation .bottom-cut {
  bottom: -18px;
}

.coupon-ticket-item .ticket-action-box {
  flex: 0 0 auto;
  text-align: center;
  padding-left: 4px;
  cursor: pointer;
}

.coupon-ticket-item .tap-copy-hint {
  display: block;
  font-size: 9px;
  font-weight: 700;
  color: #64748b;
  letter-spacing: 0.6px;
  text-transform: uppercase;
  margin-bottom: 4px;
}

.coupon-ticket-item .coupon-code-pill {
  border: 1.5px dashed #f97316;
  background: #fff7ed;
  border-radius: 8px;
  padding: 5px 10px;
  font-size: 13px;
  font-weight: 800;
  color: #ea580c;
  display: inline-flex;
  align-items: center;
  transition: all 0.2s ease;
}

.coupon-ticket-item .coupon-code-pill:hover {
  background: #ffedd5;
  border-style: solid;
}

.coupon-ticket-item .copy-ico {
  font-size: 11px;
}
</style>
@endsection
@section('content')

  <!-- Shop Start -->
  <div class="product-single pt-100 pb-70">
    <div class="container">
      <div class="product-single-default">
        <div class="row align-items-start">
          <div class="col-lg-6 product-gallery-sticky-col">
            <input type="hidden" id="details_item_id" value="{{ $product->item->id }}">
            @php
              $placeholderImg = asset('assets/front/images/placeholder.png');
              $mainSliderSrc = user_item_image_url($product->item->thumbnail ?? '', 'slider');
              $thumbnailSrc = user_item_image_url($product->item->thumbnail ?? '', 'thumbnail');

              $slidesList = [];
              $itemId = $product->item_id ?? ($product->item->id ?? null);
              $itemSliders = $product->item->sliders ?? collect();

              if (($itemSliders->isEmpty()) && !empty($itemId)) {
                  $itemSliders = \App\Models\User\UserItemImage::where('item_id', $itemId)->get();
              }

              if ($itemSliders->count() > 1) {
                  foreach ($itemSliders as $s) {
                      $imgName = $s->image ?? '';
                      if (!empty($imgName) && $imgName !== 'noimage.jpg') {
                          $sSrc = user_item_image_url($imgName, 'slider');
                          if (!empty($sSrc) && !in_array($sSrc, $slidesList)) {
                              $slidesList[] = $sSrc;
                          }
                      }
                  }
              }

              // Auto-resolve multi-image gallery from master SQL / thumbnail matching if DB only has <= 1 image
              if (count($slidesList) <= 1 && class_exists(\App\Http\Helpers\ItemImageSqlHelper::class)) {
                  try {
                      $resolvedImgs = \App\Http\Helpers\ItemImageSqlHelper::resolveSliderImagesForItem($product->item ?? null);
                      if (!empty($resolvedImgs) && count($resolvedImgs) > 1) {
                          $slidesList = [];
                          foreach ($resolvedImgs as $imgName) {
                              $sSrc = user_item_image_url($imgName, 'slider');
                              if (!empty($sSrc) && !in_array($sSrc, $slidesList) && $sSrc !== $placeholderImg) {
                                  $slidesList[] = $sSrc;
                              }
                          }
                      }
                  } catch (\Throwable $e) {}
              }

              if (empty($slidesList)) {
                  if (!empty($mainSliderSrc) && $mainSliderSrc !== $placeholderImg) {
                      $slidesList[] = $mainSliderSrc;
                  } else {
                      $slidesList[] = $placeholderImg;
                  }
              }
            @endphp
            <div class="product-single-gallery">
              @if (count($slidesList) > 1)
                <div class="slider-thumbnails2">
                  @foreach ($slidesList as $slideSrc)
                    <div class="thumbnail-img radius-md lazy-container ratio ratio-1-1">
                      <img class="lazyloaded" src="{{ $slideSrc }}"
                        onerror="this.onerror=null;this.src='{{ $thumbnailSrc }}';"
                        alt="{{ $product->title }}" />
                    </div>
                  @endforeach
                </div>
              @endif
              <div class="product-single-slider2" @if(count($slidesList) <= 1) style="width: 100%; max-width: 100%; margin-left: 0; padding-left: 0;" @endif>
                @foreach ($slidesList as $slideSrc)
                  <div class="product-single-single-item">
                    <figure class="radius-lg lazy-container ratio ratio-1-1 product-zoom-figure">
                      <img class="lazyloaded product-zoom-img" src="{{ $slideSrc }}" data-zoom-image="{{ $slideSrc }}"
                        onerror="this.onerror=null;this.src='{{ $thumbnailSrc }}';"
                        alt="{{ $product->title }}" />
                    </figure>
                  </div>
                @endforeach
              </div>
            </div>
          </div>
          <div class="col-lg-6">
            <div class="product-single-details">
              @php
                $item_label = DB::table('labels')->where('id', $product->label_id)->first();
                $label = $item_label->name ?? null;
                $color = $item_label->color ?? null;
              @endphp

              <h2 class="product-title">{{ $product->title }} <span class="label label-2"
                  style="background-color: #{{ $color }}">{{ $label }}</span> </h2>
              <ul>
                @php
                  $avgreview = \App\Models\User\UserItemReview::where('item_id', $product->item->id)->avg('review');
                @endphp

                <div class="d-flex align-items-center gap-10 mb-2">
                  @if ($shop_settings->item_rating_system == 1)
                    <div class="rating-wrapper d-flex gap-2 align-items-center">
                      <div class="rate-icon mt-n3">
                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="23" viewBox="0 0 24 23"
                          fill="none">
                          <path
                            d="M12 0.5L14.6942 8.7918H23.4127L16.3593 13.9164L19.0534 22.2082L12 17.0836L4.94658 22.2082L7.64074 13.9164L0.587322 8.7918H9.30583L12 0.5Z"
                            fill="#EEAE0B"></path>
                        </svg>
                      </div>

                      <span>
                        {{ number_format($avgreview, 1) }}
                        ({{ reviewCount($product->item->id) }}
                        {{ reviewCount($product->item->id) == 1 ? $keywords['Review'] ?? __('Review') : $keywords['Reviews'] ?? __('Reviews') }})
                      </span>

                    </div>
                  @endif
                  <div class="stock-status">
                    @if ($product->item->type == 'physical')
                      @php
                        $varitaion_stock = VariationStock($product->item->id);
                      @endphp
                      @if ($varitaion_stock['has_variation'] == 'yes')
                        @if ($varitaion_stock['stock'] == 'yes')
                          <span class="badge bg-success"><i class="fa fa-check"></i>
                            {{ $keywords['In Stock'] ?? __('In Stock') }}</span>
                        @else
                          <span class="badge bg-danger"><i class="fa fa-times"></i>
                            {{ $keywords['Out of Stock'] ?? __('Out of Stock') }}</span>
                        @endif
                      @else
                        @if ($product->item->stock > 0)
                          <span class="badge bg-success"><i class="fa fa-check"></i>
                            {{ $keywords['In Stock'] ?? __('In Stock') }}</span>
                        @else
                          <span class="badge bg-danger"><i class="fa fa-times"></i>
                            {{ $keywords['Out of Stock'] ?? __('Out of Stock') }}</span>
                        @endif
                      @endif
                    @endif
                  </div>
                </div>
              </ul>
              @php
                $flash_info = flashAmountStatus($product->item_id, $product->item->current_price);
                $product_current_price = $flash_info['amount'];
                $flash_status = $flash_info['status'];
              @endphp

              <div class="product-price">
                @if ($flash_status == true)
                  <div class="new-price-area d-flex color-primary">
                    <span
                      class="new-price-currency">{{ $userCurrentCurr->symbol_position == 'left' ? $userCurrentCurr->symbol : '' }}</span>
                    <span class="new-price" id="details_new-price"
                      data-base_price="{{ currency_converter($product_current_price) }}">{{ currency_converter($product_current_price) }}</span>
                    {{ $userCurrentCurr->symbol_position == 'right' ? $userCurrentCurr->symbol : '' }}
                  </div>

                  <div class="old-price-area d-flex">
                    {{ $userCurrentCurr->symbol_position == 'left' ? $userCurrentCurr->symbol : '' }}
                    <span class="old-price" id="details_old-price"
                      data-old_price="{{ currency_converter($product->item->current_price) }}">
                      {{ currency_converter($product->item->current_price) }}</span>
                    {{ $userCurrentCurr->symbol_position == 'right' ? $userCurrentCurr->symbol : '' }}
                  </div>

                  <span class="discountoff">{{ $product->item->flash_amount }}%
                    {{ $keywords['OFF'] ?? __('OFF') }}</span>
                @else
                  <div class="new-price-area d-flex color-primary ">
                    {{ $userCurrentCurr->symbol_position == 'left' ? $userCurrentCurr->symbol : '' }}
                    <span class="new-price" id="details_new-price"
                      data-base_price="{{ currency_converter($product->item->current_price) }}">{{ currency_converter($product->item->current_price) }}</span>
                    {{ $userCurrentCurr->symbol_position == 'right' ? $userCurrentCurr->symbol : '' }}
                  </div>

                  <div class="old-price-area d-flex">
                    @if ($product->item->previous_price > 0)
                      {{ $userCurrentCurr->symbol_position == 'left' ? $userCurrentCurr->symbol : '' }}
                      <span class="old-price" id="details_old-price"
                        data-old_price="{{ currency_converter($product->item->previous_price) }}">
                        {{ currency_converter($product->item->previous_price) }}</span>
                      {{ $userCurrentCurr->symbol_position == 'right' ? $userCurrentCurr->symbol : '' }}
                    @endif
                  </div>
                @endif
              </div>
              <p class="product-text mb-3 lc-3">
                {{ $product->summary }}
              </p>
              @if ($product->item->sku)
                <div class="sku-code mb-10">
                  <span class="text-dark fw-semibold">{{ $keywords['SKU'] ?? __('SKU') }} :</span>
                  <span class="text-dark">{{ $product->item->sku }}</span>
                </div>
              @endif


              @if ($flash_status == true)
                <div class="product-countdown mt-3" data-end_time="{{ $product->item->end_time }}"
                  data-end_date="{{ $product->item->end_date }}"
                  data-is_demo="{{ (!empty($user->preview_template) && $user->preview_template == 1) || (@$user->email == 'sathikaqiq121@gmail.com') ? 1 : 0 }}"
                  data-item_id="{{ $product->id }}">
                  <div id="" class="count radius-sm days">
                    <span class="count-value_{{ $product->id }}"></span>
                    <span class="count-period">{{ $keywords['Days'] ?? __('Days') }} </span>
                  </div>
                  <div id="" class="count radius-sm hours">
                    <span class="count-value_{{ $product->id }}"></span>
                    <span class="count-period">{{ $keywords['Hours'] ?? __('Hours') }}</span>
                  </div>
                  <div id="" class="count radius-sm minutes">
                    <span class="count-value_{{ $product->id }}"></span>
                    <span class="count-period">{{ $keywords['Mins'] ?? __('Mins') }}</span>
                  </div>
                  <div id="" class="count radius-sm seconds">
                    <span class="count-value_{{ $product->id }}"></span>
                    <span class="count-period">{{ $keywords['Sec'] ?? __('Sec') }}</span>
                  </div>
                  <div data-bs-toggle="tooltip" data-bs-placement="top"
                    title="{{ $keywords['Flash_sale'] ?? __('Flash sale') }}">
                    <div class="details-label-discount-percentage">
                      <div class="percentage-text">
                        <x-flash-icon></x-flash-icon> <span>{{ $product->item->flash_amount }}%</span>
                      </div>
                    </div>
                  </div>
                </div>
              @endif
              <div class="product-action">
                @if (count($product_variations) > 0)
                  @php
                    $seen_detail_variations = [];
                  @endphp
                  <div class="product-list-group mb-20 variant-groups-container" id="variantListULDetails" style="display: flex !important; flex-direction: column !important; gap: 18px !important; width: 100% !important;">
                    @foreach ($product_variations as $product_variation)
                      @php
                        $product_variation_content = App\Models\User\ProductVariationContent::where([
                            ['product_variation_id', $product_variation->id],
                            ['language_id', $uLang],
                        ])->first();

                        if (!$product_variation_content) {
                            $product_variation_content = App\Models\User\ProductVariationContent::where('product_variation_id', $product_variation->id)->first();
                        }

                        $variant_content = null;
                        if ($product_variation_content) {
                            $variant_content = App\Models\VariantContent::where('id', $product_variation_content->variation_name)->first();
                        }

                        $variantLabel = $variant_content ? trim((string) $variant_content->name) : '';
                        if ($variantLabel === '' && $product_variation_content && !empty($product_variation_content->variation_name) && !is_numeric($product_variation_content->variation_name)) {
                            $variantLabel = trim((string) $product_variation_content->variation_name);
                        }

                        $vName = $variantLabel !== '' ? $variantLabel : ('Option ' . $product_variation->id);
                        if (isset($seen_detail_variations[$vName])) {
                            continue;
                        }
                        $seen_detail_variations[$vName] = true;

                        $variant_content_options = App\Models\User\ProductVariantOption::where([
                            ['product_variation_id', $product_variation->id],
                        ])->get();
                      @endphp

                      @if ($product_variation_content && count($variant_content_options) > 0)
                        @php
                          $isColor = in_array(strtolower(trim($variantLabel)), ['color', 'colors', 'colour', 'colours']) 
                                  || str_contains(strtolower($variantLabel), 'color') 
                                  || str_contains(strtolower($variantLabel), 'colour');
                          $displayHeading = ucfirst($variantLabel);
                          if (!str_starts_with(strtolower($displayHeading), 'select')) {
                              $displayHeading = __('Select') . ' ' . $displayHeading;
                          }
                        @endphp
                        <div class="list-item variant-group-row" data-variant_name="{{ $variantLabel }}" style="display: block !important; width: 100% !important;">
                          @if ($variantLabel !== '')
                            <h4 class="list-item-title color-primary mb-2" style="font-weight: 700; font-size: 15px; color: #1e293b;">
                              {{ $displayHeading }}:
                            </h4>
                          @endif
                          <ul class="variantUL d-flex flex-wrap align-items-center gap-2 mb-2" id="variantUL" style="padding-left:0 !important; list-style:none !important; margin:0 !important;">
                            @foreach ($variant_content_options as $variant_content_option)
                              @php
                                $variant_option_contents = App\Models\User\ProductVariantOptionContent::where([
                                    ['product_variant_option_id', $variant_content_option->id],
                                    ['language_id', $uLang],
                                ])->first();

                                if (!$variant_option_contents) {
                                    $variant_option_contents = App\Models\User\ProductVariantOptionContent::where('product_variant_option_id', $variant_content_option->id)->first();
                                }

                                $opt_name = '';
                                $colorHex = null;
                                if ($variant_option_contents) {
                                    if ($variant_option_contents->option_content) {
                                        $opt_name = $variant_option_contents->option_content->option_name;
                                        if (!empty($variant_option_contents->option_content->color_code)) {
                                            $colorHex = $variant_option_contents->option_content->color_code;
                                        }
                                    } elseif (!empty($variant_option_contents->option_name)) {
                                        $vContent = App\Models\VariantOptionContent::find($variant_option_contents->option_name);
                                        if ($vContent) {
                                            $opt_name = $vContent->option_name;
                                            if (!empty($vContent->color_code)) {
                                                $colorHex = $vContent->color_code;
                                            }
                                        } else {
                                            $opt_name = $variant_option_contents->option_name;
                                        }
                                    }
                                }

                                $sup_option_content = make_input_name($opt_name);
                                $id_name = make_input_name($opt_name);
                                $main_id = 'detail_' . $sup_option_content . '_' . $id_name . '_' . $variant_content_option->id;
                                if (empty($colorHex)) {
                                    $colorHex = ($isColor || !empty(getColorHex($opt_name))) ? getColorHex($opt_name) : null;
                                }
                              @endphp
                              <li class="variant-item-wrap">
                                <input id="radio_{{ $main_id }}" type="radio"
                                  name="{{ make_input_name($variantLabel !== '' ? $variantLabel : ('option_' . $product_variation->id)) }}[]"
                                  class="{{ $main_id }} product-variant input-radio custom-variant-radio"
                                  value="{{ $opt_name }}:{{ currency_converter($variant_content_option->price) }}:{{ $variant_content_option->stock }}:{{ $variant_content_option->id }}:{{ $product_variation->id }}">
                                @if ($isColor && $colorHex)
                                  <label class="variant-color-swatch" for="radio_{{ $main_id }}" title="{{ $opt_name }}" data-bs-toggle="tooltip">
                                    <span class="color-circle" style="background-color: {{ $colorHex }};"></span>
                                  </label>
                                @else
                                  <label class="variant-pill-btn" for="radio_{{ $main_id }}">
                                    <span class="variant-text">{{ $opt_name }}</span>
                                  </label>
                                @endif
                              </li>
                            @endforeach
                          </ul>
                        </div>
                      @endif
                    @endforeach
                  </div>
                @endif
                @if ($shop_settings->catalog_mode != 1)
                  @php
                    $customer_id = Auth::guard('customer')->check() ? Auth::guard('customer')->user()->id : null;
                    $checkWishList = $customer_id ? checkWishList($product->item_id, $customer_id) : false;
                  @endphp

                  {{-- SINGLE ROW ACTION BAR: [- 1 +] + Add to Cart + Compare + Wishlist (Task 3) --}}
                  <div class="product-action-single-row d-flex align-items-center flex-nowrap gap-2 mb-3">
                    <div class="quantity-input d-flex item_quantity_details">
                      <div class="quantity-down quantity-btn minus" data-item_id="{{ $product->id }}">
                        <i class="fal fa-minus"></i>
                      </div>
                      <input class="quantity_field" type="number" name="cart-amount" value="1" min="1">
                      <div class="quantity-up quantity-btn plus" data-item_id="{{ $product->id }}">
                        <i class="fal fa-plus"></i>
                      </div>
                    </div>

                    <button class="btn btn-primary radius-md px-3 py-2 btn-add-to-cart-single" type="button" aria-label="Add to cart"
                      data-bs-toggle="tooltip" data-placement="top"
                      title="{{ $keywords['Add_to_Cart'] ?? __('Add to Cart') }}" onclick="addToCartDetails2()">
                      <i class="fas fa-cart-plus me-1"></i><span>{{ $keywords['Add_to_Cart'] ?? __('Add to Cart') }}</span>
                    </button>

                    <div class="action-extra-btns d-flex align-items-center gap-2">
                      <a class="btn btn-icon radius-sm border"
                        onclick="addToCompare('{{ route('front.user.add.compare', ['id' => $product->item_id, getParam()]) }}')"
                        data-bs-toggle="tooltip" data-bs-placement="top"
                        title="{{ $keywords['Compare'] ?? __('Compare') }}"><i class="fal fa-random"></i>
                      </a>

                      <a href="javascript:void(0)"
                        class="btn btn-icon radius-sm border {{ $checkWishList ? 'remove-wish active' : 'add-to-wish' }}"
                        data-bs-toggle="tooltip" data-bs-placement="top"
                        data-url="{{ route('front.user.add.wishlist', ['id' => $product->item_id, getParam()]) }}"
                        data-removeUrl="{{ route('front.user.remove.wishlist', ['id' => $product->item_id, getParam()]) }}"
                        title="{{ $keywords['Add to wishlist'] ?? __('Add to wishlist') }}"><i
                          class="fal fa-heart"></i>
                      </a>
                    </div>
                  </div>

                  <input type="hidden" name="final-price" id="details_final-price" class="form-control final-price">

                  {{-- HIGH-CONVERSION BUY NOW BANNER (Exact UI/UX of Reference Image 1 & Task 1) --}}
                  @php
                    $buyNowCurrentPrice = ($flash_status == true) ? $product_current_price : ($product->item->current_price ?? 0);
                    $buyNowOldPrice = ($flash_status == true) ? ($product->item->current_price ?? 0) : ($product->item->previous_price ?? 0);
                    $buyNowSavings = ($buyNowOldPrice > $buyNowCurrentPrice) ? ($buyNowOldPrice - $buyNowCurrentPrice) : 0;
                  @endphp
                  <div class="product-buy-now-wrapper mt-3 mb-4">
                    <div class="product-buy-now-card" onclick="buyNowProductDetails()" role="button" tabindex="0" title="{{ __('Click to Buy Now') }}">
                      {{-- Extra Fast Shipping Header (Image 1) --}}
                      <div class="buy-now-shipping-tag text-center">
                        <span class="pulse-dot"></span>
                        <i class="fas fa-bolt text-warning me-1"></i>
                        <span>EXTRA FAST SHIPPING ON PREPAID ORDERS</span>
                      </div>

                      {{-- Main Action Row (Image 1) --}}
                      <div class="buy-now-main-row d-flex align-items-center justify-content-between flex-nowrap">
                        <div class="buy-now-left-col d-flex align-items-center">
                          <span class="buy-now-heading-text">BUY NOW</span>
                          <span class="buy-now-arrow-btn"><i class="fal fa-arrow-right"></i></span>
                          
                          {{-- Payment Provider Capsule --}}
                          <div class="buy-now-payment-capsule d-inline-flex align-items-center ms-2">
                            <span class="pay-logo-badge gpay" title="Google Pay">
                              <svg width="18" height="18" viewBox="0 0 24 24"><path fill="#4285F4" d="M23.745 12.27c0-.7-.06-1.4-.19-2.07H12v4.51h6.6c-.29 1.52-1.14 2.8-2.4 3.65v3h3.88c2.27-2.09 3.66-5.17 3.66-9.09z"/><path fill="#34A853" d="M12 24c3.24 0 5.95-1.08 7.93-2.91l-3.88-3c-1.08.72-2.45 1.16-4.05 1.16-3.12 0-5.77-2.1-6.72-4.93H1.25v3.1C3.27 21.43 7.35 24 12 24z"/><path fill="#FBBC05" d="M5.28 14.32c-.25-.72-.38-1.49-.38-2.32s.13-1.6.38-2.32V6.58H1.25C.45 8.18 0 9.99 0 12s.45 3.82 1.25 5.42l4.03-3.1z"/><path fill="#EA4335" d="M12 4.75c1.77 0 3.35.61 4.6 1.8l3.42-3.42C17.95 1.19 15.24 0 12 0 7.35 0 3.27 2.57 1.25 6.58l4.03 3.1c.95-2.83 3.6-4.93 6.72-4.93z"/></svg>
                            </span>
                            <span class="pay-logo-badge phonepe" title="PhonePe">पे</span>
                            <span class="pay-logo-badge paytm" title="Paytm">Paytm</span>
                          </div>
                        </div>

                        {{-- Price & Savings with vertical divider --}}
                        <div class="buy-now-price-col d-flex align-items-center"
                          data-curr-symbol="{{ $userCurrentCurr->symbol }}"
                          data-curr-pos="{{ $userCurrentCurr->symbol_position }}">
                          <div class="buy-now-v-divider"></div>
                          <div class="text-end">
                            <div class="d-flex align-items-baseline justify-content-end gap-1">
                              <span id="buy_now_old_price" class="buy-now-old-price text-decoration-line-through {{ $buyNowOldPrice > $buyNowCurrentPrice ? '' : 'd-none' }}">
                                {{ symbolPrice($userCurrentCurr->symbol_position, $userCurrentCurr->symbol, currency_converter($buyNowOldPrice)) }}
                              </span>
                              <span id="buy_now_current_price" class="buy-now-current-price">
                                {{ symbolPrice($userCurrentCurr->symbol_position, $userCurrentCurr->symbol, currency_converter($buyNowCurrentPrice)) }}
                              </span>
                            </div>
                            <div id="buy_now_save_tag" class="buy-now-save-tag {{ $buyNowSavings > 0 ? '' : 'd-none' }}">
                              Save {{ symbolPrice($userCurrentCurr->symbol_position, $userCurrentCurr->symbol, currency_converter($buyNowSavings)) }}
                            </div>
                          </div>
                        </div>
                      </div>
                    </div>

                    {{-- Trust Guarantee Line (Outside card, matching Image 1 & 3) --}}
                    <div class="buy-now-trust-footer d-flex align-items-center justify-content-center text-center mt-2">
                      <i class="fas fa-check-circle text-success me-2"></i>
                      <span>86% of customers choose Pay Online for faster, hassle-free delivery</span>
                    </div>
                  </div>

                  {{-- TICKET COUPON HORIZONTAL SCROLL (Reference Image 2 & 3) --}}
                  @php
                    $activeCoupons = collect();
                    try {
                        $activeCoupons = \App\Models\User\UserCoupon::where('user_id', $user->id)
                            ->where(function ($q) {
                                $today = date('Y-m-d');
                                $q->whereNull('end_date')->orWhere('end_date', '>=', $today);
                            })
                            ->where(function ($q) {
                                $today = date('Y-m-d');
                                $q->whereNull('start_date')->orWhere('start_date', '<=', $today);
                            })
                            ->orderBy('id', 'DESC')
                            ->get();
                    } catch (\Exception $e) {}

                    if ($activeCoupons->isEmpty()) {
                        $activeCoupons = collect([
                            (object)[
                                'code' => 'NEW100',
                                'name' => 'Flat ₹100 OFF',
                                'badge' => 'WELCOME Offer 🎁',
                                'description' => 'For New Customers Only',
                                'type' => 'fixed',
                                'value' => 100,
                                'first_order_only' => 1
                            ],
                            (object)[
                                'code' => 'DIWALI200',
                                'name' => 'Flat 200Rs OFF',
                                'badge' => 'DIWALI Offer 💥',
                                'description' => 'For All Prepaid Orders',
                                'type' => 'fixed',
                                'value' => 200,
                                'first_order_only' => 0
                            ]
                        ]);
                    }
                  @endphp

                  @if ($activeCoupons->isNotEmpty())
                    <div class="product-coupons-wrapper mb-4">
                      <div class="coupons-scroll-track">
                        @foreach ($activeCoupons as $coupon)
                          @php
                            $cBadge = !empty($coupon->badge) ? $coupon->badge : (!empty($coupon->first_order_only) ? 'WELCOME Offer 🎁' : 'SPECIAL Offer 🎁');
                            $cTitle = !empty($coupon->name) ? $coupon->name : ($coupon->type == 'percentage' ? ($coupon->value . '% OFF') : ('Flat ' . $coupon->value . ' OFF'));
                            $cDesc = !empty($coupon->description) ? $coupon->description : (!empty($coupon->first_order_only) ? 'For New Customers Only' : (!empty($coupon->minimum_spend) ? 'On Orders Above ' . $coupon->minimum_spend : 'For All Prepaid Orders'));
                          @endphp
                          <div class="coupon-ticket-item">
                            {{-- Left side info --}}
                            <div class="ticket-info-box">
                              <div class="ticket-badge-pill">
                                <span>{{ $cBadge }}</span>
                              </div>
                              <h4 class="ticket-title-text">{{ $cTitle }}</h4>
                              <p class="ticket-desc-text">{{ $cDesc }}</p>
                            </div>

                            {{-- Middle dashed perforation with circular notches --}}
                            <div class="ticket-perforation">
                              <span class="notch top-cut"></span>
                              <span class="dashed-stitch"></span>
                              <span class="notch bottom-cut"></span>
                            </div>

                            {{-- Right side tap to copy --}}
                            <div class="ticket-action-box" onclick="copyCouponCode('{{ $coupon->code }}', this)" title="Click to copy coupon code">
                              <span class="tap-copy-hint">TAP TO COPY</span>
                              <div class="coupon-code-pill">
                                <span class="coupon-code-val">{{ $coupon->code }}</span>
                                <i class="fal fa-copy copy-ico ms-1"></i>
                              </div>
                            </div>
                          </div>
                        @endforeach
                      </div>
                    </div>
                  @endif

                  <script>
                    function copyCouponCode(code, elem) {
                      if (navigator.clipboard && window.isSecureContext) {
                        navigator.clipboard.writeText(code);
                      } else {
                        let ta = document.createElement("textarea");
                        ta.value = code;
                        ta.style.position = "fixed";
                        ta.style.left = "-9999px";
                        document.body.appendChild(ta);
                        ta.focus();
                        ta.select();
                        try { document.execCommand('copy'); } catch(e){}
                        document.body.removeChild(ta);
                      }
                      let codePill = elem.querySelector('.coupon-code-pill');
                      if (codePill) {
                        let prev = codePill.innerHTML;
                        codePill.innerHTML = '<span class="text-success fw-bold">COPIED! ✓</span>';
                        if (typeof toastr !== 'undefined') {
                          toastr["success"]("Coupon " + code + " copied to clipboard!");
                        }
                        setTimeout(function() {
                          codePill.innerHTML = prev;
                        }, 2200);
                      }
                    }

                    function buyNowProductDetails() {
                      // Check variant selection before proceeding
                      var $variantRows = $('#variantListULDetails .variant-group-row, #variantListULDetails .list-item');
                      if ($variantRows.length > 0) {
                        var unselected = false;
                        $variantRows.each(function() {
                          if ($(this).find('.variantUL li input:checked').length === 0) {
                            unselected = true;
                            return false;
                          }
                        });
                        if (unselected) {
                          var msg = (typeof select_a_variant !== 'undefined' && select_a_variant) ? select_a_variant : "{{ __('Select the variant to buy the product') }}";
                          if (typeof toastr !== 'undefined') {
                            toastr["error"](msg);
                          } else {
                            alert(msg);
                          }
                          var $target = $('#variantListULDetails');
                          if ($target.length) {
                            $('html, body').animate({
                              scrollTop: $target.offset().top - 120
                            }, 400);
                          }
                          return;
                        }
                      }

                      if (typeof addToCartDetails2 === 'function') {
                        $(".request-loader").addClass("show");
                        let $input = $(".item_quantity_details input");
                        let qty = parseInt($input.val()) || 1;
                        let item_id = $('#details_item_id').val();
                        let cleanBase = (typeof mainurl !== 'undefined' ? mainurl : '').split('?')[0].replace(/\/+$/, '');
                        let url = cleanBase + "/add-to-cart/" + item_id;
                        let final_price = typeof totalPriceDetails2 === 'function' ? totalPriceDetails2(qty) : 0;

                        if (typeof stErr !== 'undefined' && stErr > 0) {
                          if (typeof stErrMsg !== 'undefined') {
                            stErrMsg.forEach(function(msg) { toastr["error"](msg); });
                          }
                          $(".request-loader").removeClass("show");
                          return;
                        }

                        let variantData = typeof variant !== 'undefined' ? JSON.stringify(variant) : '{}';
                        $.get(url + ',,,' + qty + ',,,' + final_price + ',,,' + variantData, function (res) {
                          $(".request-loader").removeClass("show");
                          if (res.error) {
                            toastr["error"](res.error);
                            return;
                          }
                          window.location.href = "{{ route('front.user.checkout', getParam()) }}";
                        }).fail(function() {
                          $(".request-loader").removeClass("show");
                          toastr["error"]("Failed to proceed to checkout. Please try again.");
                        });
                      } else {
                        window.location.href = "{{ route('front.user.checkout', getParam()) }}";
                      }
                    }
                  </script>

                  <div class="d-flex align-items-center flex-wrap gap-10 mt-20">
                    <span class="text-dark fw-semibold">{{ $keywords['Share Now'] ?? __('Share Now') }} :</span>
                    <div class="social-link ">
                      <a href="https://www.instagram.com/stories/create/?text={{ urlencode('Check out this product: ' . url()->current()) }}"
                        target="_blank" title="Share on Instagram">
                        <i class="fab fa-instagram"></i>
                      </a>
                      <a href="//x.com/intent/tweet?text={{ urlencode('Check this out! ' . url()->current()) }}"
                        target="_blank" title="Share on Twitter">
                        <i class="fab fa-twitter"></i>
                      </a>
                      <a href="//www.facebook.com/sharer/sharer.php?u={{ url()->current() }}&src=sdkpreparse"
                        target="_blank" title="Share on Facebook">
                        <i class="fab fa-facebook-f"></i>
                      </a>
                      <a href="https://wa.me/?text={{ urlencode('Check this out: ' . url()->current()) }}"
                        target="_blank" title="Share on WhatsApp">
                        <i class="fab fa-whatsapp"></i>
                      </a>
                    </div>
                  </div>
                @endif

              </div>
            </div>
          </div>
        </div>
      </div>

      <div class="product-single-tab pt-70">
        <ul class="nav nav-tabs">
          <li class="nav-item">
            <button class="nav-link active" data-bs-toggle="tab" data-bs-target="#desc"
              type="button">{{ $keywords['Description'] ?? __('Description') }} </button>
          </li>

          @if ($shop_settings->item_rating_system == 1)
            <li class="nav-item">
              <button class="nav-link" data-bs-toggle="tab" data-bs-target="#reviews"
                type="button">{{ $keywords['Reviews'] ?? __('Reviews') }} </button>
            </li>
          @endif
          @if ($shop_settings->disqus_comment_system == 1)
            <li class="nav-item">
              <button class="nav-link" data-bs-toggle="tab" data-bs-target="#Disqus"
                type="button">{{ $keywords['Comments'] ?? __('Comments') }} </button>
            </li>
          @endif
        </ul>
        <div class="tab-content radius-lg">
          <div class="tab-pane fade active show" id="desc">
            <div class="tab-description">
              <div class="row align-items-center">
                <div class="col-md-12">
                  <div class="content mb-30 tinymce-content">
                    {!! replaceBaseUrl($product->description ?? null) !!}
                  </div>
                </div>
              </div>

            </div>
          </div>
          @if ($shop_settings->item_rating_system == 1)
            <div class="tab-pane fade" id="reviews">
              <div class="tav-review mb-30">
                <h4 class="mb-15">{{ $keywords['Customer Reviews'] ?? __('Customer Reviews') }}</h4>
                <ul class="comment-list">
                  @foreach ($reviews as $review)
                    <ul class="comment-list">
                      <li class="comment mb-20">
                        <div class="comment-body">
                          <div class="author">
                            <img class="radius-sm lazyload" src="{{ asset('assets/front/images/placeholder.png') }}"
                              data-src="{{ is_null(@$review->customer->image) ? asset('assets/user-front/images/avatar-1.jpg') : asset('assets/user-front/images/users/' . @$review->customer->image) }}"
                              alt="">
                          </div>
                          <div class="content">
                            <h6>
                              {{ !empty(convertUtf8(@$review->customer)) ? convertUtf8(@$review->customer->username) : '' }}
                              <span>( {{ @$review->created_at->format('F j, Y') }} )</span>
                            </h6>
                            <div class="rate text-xsm">
                              <div class="rating" style="width:{{ @$review->review * 20 }}%"></div>
                            </div>
                            <p>{{ nl2br(convertUtf8(@$review->comment)) }}
                            </p>
                          </div>
                        </div>
                      </li>


                    </ul>
                  @endforeach
                </ul>

                @if (Auth::guard('customer')->user())
                  @if (App\Models\User\UserOrderItem::where('customer_id', Auth::guard('customer')->user()->id)->where('item_id', $product->item->id)->exists())
                    <div class="comment-form">
                      @error('error')
                        <p class="text-danger my-2">{{ Session::get('error') }}</p>
                      @enderror
                      <h4 class="mb-10">{{ $keywords['Add Your review'] ?? __('Add Your review') }}</h4>
                      <form action="{{ route('item.review.submit', getParam()) }}" method="POST">
                        @csrf
                        <input type="hidden" value="" id="reviewValue" name="review">
                        <input type="hidden" value="{{ $product->item->id }}" name="item_id">

                        <div class="input-box mb-3">
                          <div class="review-content mt-3">
                            <ul class="review-value review-1">
                              <li><a class="cursor-pointer" data-href="1"><i class="far fa-star"></i></a></li>
                            </ul>
                            <ul class="review-value review-2">
                              <li><a class="cursor-pointer" data-href="2"><i class="far fa-star"></i></a></li>
                              <li><a class="cursor-pointer" data-href="2"><i class="far fa-star"></i></a></li>
                            </ul>
                            <ul class="review-value review-3">
                              <li><a class="cursor-pointer" data-href="3"><i class="far fa-star"></i></a></li>
                              <li><a class="cursor-pointer" data-href="3"><i class="far fa-star"></i></a></li>
                              <li><a class="cursor-pointer" data-href="3"><i class="far fa-star"></i></a></li>
                            </ul>
                            <ul class="review-value review-4">
                              <li><a class="cursor-pointer" data-href="4"><i class="far fa-star"></i></a></li>
                              <li><a class="cursor-pointer" data-href="4"><i class="far fa-star"></i></a></li>
                              <li><a class="cursor-pointer" data-href="4"><i class="far fa-star"></i></a></li>
                              <li><a class="cursor-pointer" data-href="4"><i class="far fa-star"></i></a></li>
                            </ul>
                            <ul class="review-value review-5">
                              <li><a class="cursor-pointer" data-href="5"><i class="far fa-star"></i></a></li>
                              <li><a class="cursor-pointer" data-href="5"><i class="far fa-star"></i></a></li>
                              <li><a class="cursor-pointer" data-href="5"><i class="far fa-star"></i></a></li>
                              <li><a class="cursor-pointer" data-href="5"><i class="far fa-star"></i></a></li>
                              <li><a class="cursor-pointer" data-href="5"><i class="far fa-star"></i></a></li>
                            </ul>
                          </div>
                        </div>

                        <div class="row">
                          <div class="col-12">
                            <div class="form-group mb-30">
                              <textarea class="form-control" name="comment" id="comment" cols="30" rows="9"
                                placeholder="{{ $keywords['Comment'] ?? __('Comment') }} *"></textarea>
                            </div>
                          </div>
                        </div>
                        <div class="form-group">
                          <button type="submit"
                            class="btn btn-lg btn-primary radius-md">{{ $keywords['Submit'] ?? __('Submit') }}</button>
                        </div>
                      </form>
                    </div>
                  @endif
                @else
                  <div class="review-login">
                    <a class="boxed-btn d-inline-block mr-2"
                      href="{{ route('customer.login', getParam()) }}">{{ $keywords['Login'] ?? __('Login') }}</a>
                    {{ $keywords['to leave a rating'] ?? __('to leave a rating') }}
                  </div>
                @endif
              </div>
            </div>
          @endif
          @if ($shop_settings->disqus_comment_system == 1)
            <div class="tab-pane fade" id="Disqus">
              <div id="disqus_thread"></div>
            </div>
          @endif
        </div>
      </div>
      <!-- Flash Sale Start -->
      <div class="product-details-related-products">
        <div class="row">
          <div class="col-12">
            <div class="section-title title-inline mb-10">
              <h2 class="title fs-1 mb-20">{{ $keywords['Related Products'] ?? __('Related Products') }} </h2>
              @if (count($related_product) > 0)
                <a href="{{ route('front.user.shop', [getParam(), 'category' => $category_slug]) }}"
                  class="btn btn-md btn-primary radius-sm mb-20">{{ $keywords['More_Items'] ?? __('More Items') }} </a>
              @endif
            </div>
          </div>
          <div class="col-12">
            @if (count($related_product) > 0)
              @php
                $slidesToShowMobile = (!empty($userBs) && isset($userBs->theme) && $userBs->theme == 'clothing') ? 2 : 1;
              @endphp
              <div class="product-slider mb-30 pb-10" id="product-details-slider"
                data-slick='{"dots": true, "slidesToShow": 4, "slidesToScroll": 1, "responsive": [{"breakpoint": 1200, "settings": {"slidesToShow": 3, "slidesToScroll": 1}}, {"breakpoint": 992, "settings": {"slidesToShow": 2, "slidesToScroll": 1}}, {"breakpoint": 575, "settings": {"slidesToShow": {{ $slidesToShowMobile }}, "slidesToScroll": 1}}]}'>
                @foreach ($related_product as $item)
                  @if (!empty($userBs) && isset($userBs->theme) && $userBs->theme == 'clothing')
                    @php
                      $itemContent = $item;
                      $product = $item->item;
                      $fi = flashAmountStatus($product->id, $product->current_price);
                      if($fi['status']) {
                        $p_new = symbolPrice($userCurrentCurr->symbol_position, $userCurrentCurr->symbol, currency_converter($fi['amount']));
                        $p_old = symbolPrice($userCurrentCurr->symbol_position, $userCurrentCurr->symbol, currency_converter($product->current_price));
                      } else {
                        $p_new = symbolPrice($userCurrentCurr->symbol_position, $userCurrentCurr->symbol, currency_converter($product->current_price));
                        $p_old = symbolPrice($userCurrentCurr->symbol_position, $userCurrentCurr->symbol, currency_converter($product->previous_price));
                      }
                    @endphp
                    <div class="product-default-10">
                      <figure class="product-img">
                        <a href="{{ route('front.user.productDetails', [getParam(), 'slug' => $itemContent->slug]) }}">
                          <img class="lazyload blur-up default-img"
                            src="{{ asset('assets/front/images/placeholder.png') }}"
                            data-src="{{ user_item_image_url($product->thumbnail ?? '', 'thumbnail') }}"
                            alt="{{ $itemContent->title }}">
                        </a>
                        <div class="product-badge">
                          @if($product->previous_price > $product->current_price)
                            <span class="badge-sale">SALE</span>
                          @endif
                        </div>
                      </figure>
                      <div class="product-details">
                        <h3 class="product-title">
                          <a href="{{ route('front.user.productDetails', [getParam(), 'slug' => $itemContent->slug]) }}">{{ $itemContent->title }}</a>
                        </h3>
                        <div class="product-price">
                          <span class="new-price">{{ $p_new }}</span>
                          @if($product->previous_price > $product->current_price)
                            <span class="old-price">{{ $p_old }}</span>
                          @endif
                        </div>
                      </div>
                      <div class="btn-icon-group btn-inline">
                        @if ($shop_settings->catalog_mode != 1)
                          <a href="javascript:void(0)"
                            class="btn-icon cart-link"
                            data-href="{{ route('front.user.add.cart', ['id' => $product->id, getParam()]) }}"
                            data-title="{{ $itemContent->title }}"
                            data-item_id="{{ $product->id }}"
                            data-current_price="{{ currency_converter($fi['status'] ? $fi['amount'] : $product->current_price) }}"
                            data-variations="{{ check_variation($product->id) > 0 ? 'yes' : 'no' }}"
                            data-totalvari="{{ check_variation($product->id) }}"
                            data-language_id="{{ $uLang }}"
                            title="Add to Cart"><i class="far fa-shopping-cart"></i></a>
                        @endif
                        <a href="javascript:void(0)" class="btn-icon quick-view-link" data-url="{{ route('front.user.productDetails.quickview', ['slug' => $itemContent->slug, getParam()]) }}" data-slug="{{ $itemContent->slug }}" title="Quick View"><i class="fal fa-eye"></i></a>
                        <a href="javascript:void(0)" data-url="{{ route('front.user.add.wishlist', ['id' => $product->id, getParam()]) }}" class="btn-icon btn-wishlist" title="Wishlist"><i class="fal fa-heart"></i></a>
                        <a href="javascript:void(0)" onclick="addToCompare('{{ route('front.user.add.compare', ['id' => $product->id, getParam()]) }}')" class="btn-icon" title="Compare"><i class="fal fa-random"></i></a>
                      </div>
                    </div>
                  @else
                    <div class="product-default product-center radius-xl">
                      <figure class="product-img">
                        <a href="{{ route('front.user.productDetails', [getParam(), 'slug' => $item->slug]) }}"
                          class="lazy-container ratio ratio-1-1">
                          <img class="lazyload default-img" src="{{ asset('assets/front/images/placeholder.png') }}"
                            data-src="{{ user_item_image_url($item->item->thumbnail ?? '', 'thumbnail') }}"
                            alt="Product">
                          <img class="lazyload hover-img" src="{{ asset('assets/front/images/placeholder.png') }}"
                            data-src="{{ user_item_image_url($item->item->thumbnail ?? '', 'thumbnail') }}"
                            alt="Product">
                        </a>
                      </figure>
                      <div class="product-details">
                        <a href="{{ route('front.user.shop', ['category' => $item->category->slug, getParam()]) }}">
                          <span class="product-category text-sm">{{ $item->category->name }}</span>
                        </a>
                        <h3 class="product-title">
                          <a
                            href="{{ route('front.user.productDetails', [getParam(), 'slug' => $item->slug]) }}">{{ truncateString($item->title, 30) }}</a>
                        </h3>

                        @if ($shop_settings->item_rating_system == 1)
                          <div class="d-flex justify-content-center align-items-center">
                            <div class="product-ratings rate text-xsm">
                              <div class="rating" style="width:{{ $item->item->rating * 20 }}%"></div>
                            </div>
                            <span class="ratings-total">({{ reviewCount($item->item_id) }})</span>
                          </div>
                        @endif

                        @php
                          $flash_info = flashAmountStatus($item->item->id, $item->item->current_price);
                          $product_current_price = $flash_info['amount'];
                          $flash_status = $flash_info['status'];
                        @endphp

                        <div class="product-price">
                          @if ($flash_status == true)
                            <span class="new-price">
                              {{ symbolPrice($userCurrentCurr->symbol_position, $userCurrentCurr->symbol, currency_converter($product_current_price)) }}
                            </span>

                            <span class="old-price ms-1 line_through">
                              {{ symbolPrice($userCurrentCurr->symbol_position, $userCurrentCurr->symbol, currency_converter($item->item->current_price)) }}
                            </span>

                            <span class="old-price">{{ $item->item->flash_amount }}%
                              {{ $keywords['OFF'] ?? __('OFF') }}</span>
                          @else
                            <span class="new-price">
                              {{ symbolPrice($userCurrentCurr->symbol_position, $userCurrentCurr->symbol, currency_converter($item->item->current_price)) }}
                            </span>
                            <span class="old-price line_through">
                              {{ symbolPrice($userCurrentCurr->symbol_position, $userCurrentCurr->symbol, currency_converter($item->item->previous_price)) }}
                            </span>
                          @endif
                        </div>
                      </div>

                      <div class="btn-icon-group btn-inline">

                        @if ($shop_settings->catalog_mode != 1)
                          <a class=" btn btn-icon radius-sm cart-link cursor-pointer" data-title="{{ $item->title }}"
                            data-current_price="{{ currency_converter($product_current_price) }}"
                            data-item_id="{{ $item->item_id }}" data-language_id="{{ $uLang }}"
                            data-totalVari="{{ check_variation($item->item_id) }}"
                            data-variations="{{ check_variation($item->item_id) > 0 ? 'yes' : null }}"
                            data-href="{{ route('front.user.add.cart', ['id' => $item->item_id, getParam()]) }}"
                            data-bs-toggle="tooltip" data-bs-placement="top"
                            title="{{ $keywords['Add_to_Cart'] ?? __('Add to Cart') }}"><i
                              class="far fa-shopping-cart "></i></a>
                        @endif

                        @php
                          $customer_id = Auth::guard('customer')->check() ? Auth::guard('customer')->user()->id : null;
                          $checkWishList = $customer_id ? checkWishList($item->item_id, $customer_id) : false;
                        @endphp
                        <a href="#"
                          class="btn btn-icon radius-sm {{ $checkWishList ? 'remove-wish active' : 'add-to-wish' }}"
                          data-bs-toggle="tooltip" data-bs-placement="top" data-item_id="{{ $item->item_id }}"
                          data-href="{{ route('front.user.add.wishlist', ['id' => $item->item_id, getParam()]) }}"
                          data-removeUrl="{{ route('front.user.remove.wishlist', ['id' => $item->item_id, getParam()]) }}"
                          title="{{ $keywords['Add to Wishlist'] ?? __('Add to Wishlist') }}"><i
                            class="fal fa-heart"></i>
                        </a>

                        <a class="btn btn-icon radius-sm quick-view-link" data-bs-toggle="tooltip"
                          data-bs-placement="top" data-item_id="{{ $item->item_id }}"
                          data-url="{{ route('front.user.productDetails.quickview', ['slug' => $item->slug, getParam()]) }}"
                          title="{{ $keywords['Quick View'] ?? __('Quick View') }}"><i class="fal fa-eye"></i>
                        </a>

                        <a onclick="addToCompare('{{ route('front.user.add.compare', ['id' => $item->item_id, getParam()]) }}')"
                          class="btn btn-icon radius-sm" data-bs-toggle="tooltip" data-bs-placement="top"
                          title="{{ $keywords['Compare'] ?? __('Compare') }}"><i class="fal fa-random"></i>
                        </a>
                      </div>
                    </div>
                  @endif
                @endforeach
              </div>
            @else
              <h3 class="text-center">{{ $keywords['No related product found'] ?? __('No related product found') }}
              </h3>
            @endif
          </div>
        </div>
      </div>
      <!-- Flash Sale End -->
    </div>
  </div>
  <!-- Shop End -->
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

  @if ($shop_settings->catalog_mode != 1)
    @php
      $is_xl_breakpoint = in_array($userBs->theme ?? 'grocery', ['pet', 'skinflow', 'jewellery', 'clothing']);
      $breakpoint_class = $is_xl_breakpoint ? 'd-xl-none' : 'd-lg-none';
    @endphp
    <!-- Sticky Bottom Cart Bar on Mobile -->
    <div class="sticky-bottom-cart-bar {{ $breakpoint_class }}">
      <div class="container">
        <div class="sticky-cart-wrapper">
          <!-- Product Details / Name -->
          <div class="sticky-product-info text-center">
            <span class="sticky-product-title">{{ $product->title }}</span>
            <span class="sticky-product-variant-sep d-none"> — </span>
            <span class="sticky-product-selected-variant"></span>
          </div>
          
          <!-- Controls Row -->
          <div class="sticky-cart-controls">
            <!-- Quantity selector -->
            <div class="sticky-quantity">
              <div class="quantity-btn minus">
                <i class="fal fa-minus"></i>
              </div>
              <input class="quantity_field sticky_quantity_field" type="number" name="sticky-cart-amount" value="1" min="1" readonly>
              <div class="quantity-btn plus">
                <i class="fal fa-plus"></i>
              </div>
            </div>
            
            <!-- Actions -->
            <div class="sticky-actions">
              <button class="sticky-add-to-cart" type="button" onclick="addToCartDetails2()">
                {{ $keywords['Add_to_Cart'] ?? __('Add to Cart') }}
              </button>
              <button class="sticky-buy-now" type="button" onclick="buyNowDetails()">
                {{ $keywords['Buy Now'] ?? __('Buy Now') }}
              </button>
            </div>
          </div>
        </div>
      </div>
    </div>
  @endif
@endsection

@section('styles')
  @if ($shop_settings->catalog_mode != 1)
    <style>
      .sticky-bottom-cart-bar {
        position: fixed;
        bottom: -180px;
        left: 0;
        width: 100%;
        background: #ffffff;
        box-shadow: 0 -4px 15px rgba(0, 0, 0, 0.12);
        z-index: 998;
        padding: 8px 12px;
        transition: bottom 0.3s cubic-bezier(0.25, 0.8, 0.25, 1);
        border-top: 1px solid #eaeaea;
      }
      .sticky-bottom-cart-bar.show {
        bottom: 56px;
      }
      .sticky-cart-wrapper {
        max-width: 540px;
        margin: 0 auto;
        overflow: hidden;
      }
      .sticky-product-info {
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
        max-width: 100%;
        margin-bottom: 4px;
        line-height: 1.2;
        text-align: center;
      }
      .sticky-product-title {
        font-size: 13px;
        font-weight: 600;
        color: #333333;
        display: inline;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
      }
      .sticky-product-variant-sep {
        color: #999;
        margin: 0 4px;
      }
      .sticky-product-selected-variant {
        font-size: 12px;
        font-weight: 500;
        color: #666666;
      }
      .sticky-cart-controls {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        margin-top: 2px;
      }
      .sticky-quantity {
        display: flex;
        align-items: center;
        border: 1px solid #e1e1e1;
        border-radius: 4px;
        height: 36px;
        background: #ffffff;
        flex-shrink: 0;
      }
      .sticky-quantity .quantity-btn {
        width: 28px;
        height: 100%;
        display: flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        font-size: 11px;
        color: #333333;
        user-select: none;
      }
      .sticky-quantity .quantity_field {
        width: 30px;
        height: 100%;
        border: none;
        text-align: center;
        font-size: 12px;
        font-weight: 600;
        color: #333333;
        padding: 0;
        background: transparent;
        outline: none;
      }
      .sticky-actions {
        flex: 1;
        display: flex;
        gap: 6px;
        min-width: 0;
      }
      .sticky-actions button {
        flex: 1;
        height: 36px;
        border: none;
        font-size: 11px;
        font-weight: 700;
        letter-spacing: 0.2px;
        text-transform: uppercase;
        padding: 0 6px;
        border-radius: 4px;
        transition: all 0.2s ease-in-out;
        outline: none;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
      }
      .sticky-add-to-cart {
        background-color: #1e1e1e;
        color: #ffffff;
      }
      .sticky-add-to-cart:hover {
        background-color: #333333;
      }
      .sticky-buy-now {
        background-color: #0d6efd;
        color: #ffffff;
      }
      .sticky-buy-now:hover {
        background-color: #0b5ed7;
      }

      @media (max-width: 380px) {
        .sticky-bottom-cart-bar {
          padding: 6px 8px;
        }
        .sticky-product-title {
          font-size: 11px;
        }
        .sticky-quantity {
          height: 32px;
        }
        .sticky-quantity .quantity-btn {
          width: 24px;
        }
        .sticky-quantity .quantity_field {
          width: 26px;
          font-size: 11px;
        }
        .sticky-actions button {
          height: 32px;
          font-size: 10px;
          padding: 0 4px;
          letter-spacing: 0;
        }
      }
    </style>
  @endif

  @if (!empty($userBs) && isset($userBs->theme) && $userBs->theme == 'manti')
    <style>
      /* Manti-only mobile horizontal scroll fix for Related Products */
      @media only screen and (max-width: 767.98px) {
        .theme-manti .product-details-related-products #product-details-slider {
          display: flex !important;
          flex-direction: row !important;
          flex-wrap: nowrap !important;
          align-items: stretch !important;
          overflow-x: auto !important;
          overflow-y: hidden !important;
          -webkit-overflow-scrolling: touch !important;
          scroll-snap-type: x proximity;
          gap: 12px !important;
          width: 100% !important;
          margin: 0 0 24px 0 !important;
          padding: 4px 2px 12px 2px !important;
          touch-action: pan-x pan-y !important;
          cursor: grab;
          scrollbar-width: none !important;
          -ms-overflow-style: none !important;
        }

        .theme-manti .product-details-related-products #product-details-slider::-webkit-scrollbar {
          display: none !important;
          width: 0 !important;
          height: 0 !important;
        }

        .theme-manti .product-details-related-products #product-details-slider.is-dragging {
          cursor: grabbing;
          scroll-snap-type: none;
          user-select: none;
        }

        .theme-manti .product-details-related-products #product-details-slider > .product-default {
          flex: 0 0 56% !important;
          width: 56% !important;
          min-width: 168px !important;
          max-width: 210px !important;
          margin: 0 !important;
          position: relative !important;
          scroll-snap-align: start;
          box-sizing: border-box !important;
        }
      }
    </style>
  @endif
@endsection

@section('scripts')
  @if ($userBs->is_disqus == 1 && in_array('Disqus', $packagePermissions) && $shop_settings->disqus_comment_system == 1)
    <script>
      "use strict";
      (function() {
        var d = document,
          s = d.createElement('script');
        s.src = 'https://{{ $userBs->disqus_shortname }}.disqus.com/embed.js';
        s.setAttribute('data-timestamp', +new Date());
        (d.head || d.body).appendChild(s);
      })();
    </script>
  @endif

  @if ($shop_settings->catalog_mode != 1)
    <script>
      $(document).ready(function() {
        // Sync main quantity to sticky quantity
        $(document).on('click', '.item_quantity_details .plus, .item_quantity_details .minus', function() {
          setTimeout(function() {
            var mainQty = $(".item_quantity_details input[name='cart-amount']").val();
            $(".sticky_quantity_field").val(mainQty);
          }, 50);
        });

        // Sync sticky quantity to main quantity and run update price
        $(document).on('click', '.sticky-quantity .plus', function() {
          var $input = $(".sticky_quantity_field");
          var currval = parseInt($input.val());
          var newval = currval + 1;
          $input.val(newval);
          $(".item_quantity_details input[name='cart-amount']").val(newval);
          totalPriceDetails2(newval);
        });

        $(document).on('click', '.sticky-quantity .minus', function() {
          var $input = $(".sticky_quantity_field");
          var currval = parseInt($input.val());
          if (currval > 1) {
            var newval = currval - 1;
            $input.val(newval);
            $(".item_quantity_details input[name='cart-amount']").val(newval);
            totalPriceDetails2(newval);
          }
        });

        $(document).on('input', '.sticky_quantity_field', function() {
          var val = $(this).val();
          $(".item_quantity_details input[name='cart-amount']").val(val);
          totalPriceDetails2(val);
        });

        // Function to update selected variant names in sticky bottom bar
        function updateStickySelectedVariant() {
          var selected = [];
          $('#variantListULDetails .variantUL li input:checked').each(function() {
            var val = $(this).val();
            var parts = val.split(":");
            selected.push(parts[0]);
          });
          if (selected.length > 0) {
            $('.sticky-product-variant-sep').removeClass('d-none');
            $('.sticky-product-selected-variant').text(selected.join(', '));
          } else {
            $('.sticky-product-variant-sep').addClass('d-none');
            $('.sticky-product-selected-variant').text('');
          }
        }

        // Initialize and listen to change
        updateStickySelectedVariant();
        $(document).on('change', '.product-variant', function() {
          updateStickySelectedVariant();
        });

        // Scroll listener to show/hide sticky bar
        $(window).scroll(function() {
          var mainBtn = $('.item_quantity_details');
          if (mainBtn.length) {
            var btnTop = mainBtn.offset().top + mainBtn.outerHeight();
            if ($(window).scrollTop() > btnTop) {
              $('.sticky-bottom-cart-bar').addClass('show');
            } else {
              $('.sticky-bottom-cart-bar').removeClass('show');
            }
          }
        });
      });

      // Buy Now functionality
      function buyNowDetails() {
        var $variantRows = $('#variantListULDetails .variant-group-row, #variantListULDetails .list-item');
        if ($variantRows.length > 0) {
          var unselected = false;
          $variantRows.each(function() {
            if ($(this).find('.variantUL li input:checked').length === 0) {
              unselected = true;
              return false;
            }
          });
          if (unselected) {
            var msg = (typeof select_a_variant !== 'undefined' && select_a_variant) ? select_a_variant : "{{ __('Select the variant to buy the product') }}";
            if (typeof toastr !== 'undefined') {
              toastr["error"](msg);
            } else {
              alert(msg);
            }
            var $target = $('#variantListULDetails');
            if ($target.length) {
              $('html, body').animate({
                scrollTop: $target.offset().top - 120
              }, 400);
            }
            return;
          }
        }

        $(".request-loader").addClass("show");
        let $input = $(".item_quantity_details input");
        let qty = parseInt($input.val()) || 1;
        let item_id = $('#details_item_id').val();
        let cleanBase = (typeof mainurl !== 'undefined' ? mainurl : '').split('?')[0].replace(/\/+$/, '');
        let url = cleanBase + "/add-to-cart/" + item_id;
        let final_price = typeof totalPriceDetails2 === 'function' ? totalPriceDetails2(qty) : 0;

        if (stErr > 0) {
          stErrMsg.forEach(msg => {
            toastr["error"](msg);
          });
          $(".request-loader").removeClass("show");
        } else {
          let cartUrl = url;

          $.get(cartUrl + ',,,' + qty + ',,,' + final_price + ',,,' + JSON.stringify(variant), function (res) {
            $(".request-loader").removeClass("show");
            if (res.message) {
              window.location.href = "{{ route('front.user.checkout', getParam()) }}";
            } else {
              toastr["error"](res.error || "{{ __('Select the variant to buy the product') }}");
            }
          }).fail(function() {
            $(".request-loader").removeClass("show");
            toastr["error"]("Failed to proceed to checkout. Please try again.");
          });
        }
      }
    </script>
  @endif

  @if (!empty($userBs) && isset($userBs->theme) && $userBs->theme == 'manti')
    <script>
      (function() {
        var isDragging = false;
        var startX = 0;
        var scrollStart = 0;
        var didDrag = false;

        function syncMantiRelatedSlider() {
          var $slider = $('#product-details-slider');
          if (!$slider.length) return;

          if (window.innerWidth <= 767.98) {
            if ($slider.hasClass('slick-initialized')) {
              try {
                $slider.slick('unslick');
              } catch (e) {}
            }
            $slider.find('.lazyload').each(function() {
              var src = $(this).attr('data-src');
              if (src && !$(this).hasClass('lazyloaded')) {
                $(this).attr('src', src).addClass('lazyloaded');
              }
            });
          } else if (!$slider.hasClass('slick-initialized') && typeof $.fn.slick === 'function') {
            $slider.slick({
              speed: 600,
              arrows: true,
              dots: true,
              autoplay: false,
              slidesToShow: 4,
              slidesToScroll: 1,
              infinite: false,
              rtl: $('html').attr('dir') === 'rtl',
              responsive: [
                { breakpoint: 1200, settings: { slidesToShow: 3, slidesToScroll: 1 } },
                { breakpoint: 992, settings: { slidesToShow: 2, slidesToScroll: 1 } }
              ],
              prevArrow: '<button type="button" class="btn-icon slider-btn slider-prev"><i class="fal fa-angle-left"></i></button>',
              nextArrow: '<button type="button" class="btn-icon slider-btn slider-next"><i class="fal fa-angle-right"></i></button>'
            });
          }
        }

        $(document).ready(function() {
          syncMantiRelatedSlider();
          setTimeout(syncMantiRelatedSlider, 100);
          $(window).on('load resize', syncMantiRelatedSlider);

          var el = document.getElementById('product-details-slider');
          if (el) {
            el.addEventListener('mousedown', function(e) {
              if (window.innerWidth > 767.98 || e.button !== 0) return;
              isDragging = true;
              didDrag = false;
              startX = e.pageX;
              scrollStart = el.scrollLeft;
              el.classList.add('is-dragging');
            });

            window.addEventListener('mousemove', function(e) {
              if (!isDragging) return;
              var dx = e.pageX - startX;
              if (Math.abs(dx) > 6) {
                didDrag = true;
                el.scrollLeft = scrollStart - dx;
              }
            });

            window.addEventListener('mouseup', function() {
              if (!isDragging) return;
              isDragging = false;
              el.classList.remove('is-dragging');
              setTimeout(function() { didDrag = false; }, 50);
            });

            el.addEventListener('click', function(e) {
              if (didDrag) {
                e.preventDefault();
                e.stopPropagation();
              }
            }, true);
          }
        });
      })();
    </script>
  @endif
@endsection
