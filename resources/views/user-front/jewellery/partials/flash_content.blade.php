<!-- Product Area Start -->
<section class="products-section-v8 pb-80 overflow-hidden lazy">
  <div class="container">
    <div class="row justify-content-center">
      <div class="col-lg-8">
        <div class="jewellery-section-header text-center mb-40" data-aos="fade-up" data-aos-delay="100">
          <div class="section-title-wrapper d-inline-flex align-items-center justify-content-center gap-3">
            <span class="gold-accent-line"></span>
            <h2 class="section-main-title mb-0">
              {!! !empty($userSec->flash_section_title) ? trim(preg_replace('/\s+/', ' ', strip_tags(html_entity_decode(html_entity_decode($userSec->flash_section_title))))) : ($keywords['New Arrivals'] ?? __('New Arrivals')) !!}
            </h2>
            <span class="gold-accent-line"></span>
          </div>
          <p class="section-subtitle mt-2 mb-0">
            {{ $keywords['Be the first to own these stunning pieces'] ?? __('Be the first to own these stunning pieces') }}
          </p>
        </div>
      </div>
    </div>
    <div class="row gx-xl-4 gx-3 justify-content-center">
      @for ($skeleton = 1; $skeleton <= 4; $skeleton++)
        <div class="col-xl-3 col-lg-4 col-md-6 col-6 mb-30" data-aos="fade-up" data-aos-delay="100">
          <div class="jewellery-product-card skeleton-card">
            <div class="product-img-box skeleton skeleton-big-img"></div>
            <div class="product-card-body mt-3">
              <div class="skeleton skeleton-title mb-2" style="height: 18px; width: 75%;"></div>
              <div class="d-flex gap-2 align-items-center mb-2">
                <div class="skeleton skeleton-price" style="height: 16px; width: 40%;"></div>
                <div class="skeleton skeleton-price" style="height: 14px; width: 30%;"></div>
              </div>
              <div class="skeleton skeleton-ratings" style="height: 14px; width: 50%;"></div>
            </div>
          </div>
        </div>
      @endfor
    </div>
  </div>
</section>

<section class="products-section-v8 flash-sale-section pb-80 overflow-hidden actual-content">
  <div class="container">
    <div class="row justify-content-center">
      <div class="col-lg-8">
        <div class="jewellery-section-header text-center mb-40" data-aos="fade-up" data-aos-delay="100">
          <div class="section-title-wrapper d-inline-flex align-items-center justify-content-center gap-3">
            <span class="gold-accent-line"></span>
            <h2 class="section-main-title mb-0">
              {!! !empty($userSec->flash_section_title) ? trim(preg_replace('/\s+/', ' ', strip_tags(html_entity_decode(html_entity_decode($userSec->flash_section_title))))) : ($keywords['New Arrivals'] ?? __('New Arrivals')) !!}
            </h2>
            <span class="gold-accent-line"></span>
          </div>
          <p class="section-subtitle mt-2 mb-0">
            {{ $keywords['Be the first to own these stunning pieces'] ?? __('Be the first to own these stunning pieces') }}
          </p>
        </div>
      </div>
    </div>

    @if (count($flash_items) == 0)
      <h5 class="title text-center mb-20 text-muted">
        {{ $keywords['NO PRODUCTS FOUND'] ?? __('NO PRODUCTS FOUND') }}
      </h5>
    @else
      <div class="row gx-xl-4 gx-3 justify-content-center">
        @foreach ($flash_items as $item)
          @php
            $customer_id = Auth::guard('customer')->check() ? Auth::guard('customer')->user()->id : null;
            $checkWishList = $customer_id ? checkWishList($item->item_id, $customer_id) : false;

            $isFlash = !empty($item->flash) && $item->flash == 1;
            $currentPrice = $isFlash && !empty($item->flash_amount)
                ? ($item->current_price - $item->current_price * ($item->flash_amount / 100))
                : ($item->current_price ?? 0);
            $oldPrice = $isFlash
                ? ($item->current_price ?? 0)
                : ($item->previous_price ?? 0);

            $discountPercent = 0;
            if ($isFlash && !empty($item->flash_amount) && $item->flash_amount > 0) {
                $discountPercent = round($item->flash_amount);
            } elseif (!empty($oldPrice) && $oldPrice > $currentPrice) {
                $discountPercent = round((($oldPrice - $currentPrice) / $oldPrice) * 100);
            }

            $ratingVal = !empty($item->rating) && $item->rating > 0 ? (float)$item->rating : 4.8;
            $reviewsCount = reviewCount($item->item_id ?? 0);
          @endphp

          <div class="col-xl-3 col-lg-4 col-md-6 col-6 mb-30" data-aos="fade-up" data-aos-delay="{{ ($loop->index % 4) * 100 + 100 }}">
            <div class="jewellery-product-card position-relative">
              
              {{-- Image Container --}}
              <div class="product-img-box position-relative">
                <a href="{{ route('front.user.productDetails', [getParam(), 'slug' => $item->slug]) }}" class="d-block w-100 h-100">
                  <img class="lazyload product-main-image"
                    data-src="{{ asset('assets/front/img/user/items/thumbnail/' . $item->thumbnail) }}"
                    alt="{{ $item->title }}">
                </a>

                {{-- Floating Wishlist Heart --}}
                <a href="javascript:void(0)"
                  class="jewellery-wishlist-btn {{ $checkWishList ? 'remove-wish active' : 'add-to-wish' }}"
                  data-bs-toggle="tooltip" data-bs-placement="top"
                  data-url="{{ route('front.user.add.wishlist', ['id' => $item->item_id, getParam()]) }}"
                  data-removeurl="{{ route('front.user.remove.wishlist', ['id' => $item->item_id, getParam()]) }}"
                  title="{{ $checkWishList ? ($keywords['Remove from Wishlist'] ?? __('Remove from Wishlist')) : ($keywords['Add to wishlist'] ?? __('Add to wishlist')) }}">
                  <i class="{{ $checkWishList ? 'fas fa-heart text-danger' : 'fal fa-heart' }}"></i>
                </a>

                {{-- Flash Countdown Badge (If Flash Active) --}}
                @if ($isFlash)
                  @php
                    $calcEndDate = !empty($item->end_date) ? $item->end_date : date('Y-m-d', strtotime('+30 days'));
                    $calcEndTime = !empty($item->end_time) ? $item->end_time : '23:59';
                  @endphp
                  <div class="jewellery-flash-badge product-countdown"
                    data-start_date="{{ $item->start_date ?? date('Y-m-d') }}"
                    data-end_time="{{ $calcEndTime }}"
                    data-end_date="{{ $calcEndDate }}"
                    data-is_demo="{{ (!empty($user->preview_template) && $user->preview_template == 1) || (@$user->email == 'sathikaqiq121@gmail.com') ? 1 : 0 }}"
                    data-item_id="{{ $item->item_id }}">
                    <i class="fal fa-clock me-1 text-gold"></i>
                    <span class="days"><span class="count-value_{{ $item->item_id }}">00</span>d</span>
                    <span class="colon-sep">:</span>
                    <span class="hours"><span class="count-value_{{ $item->item_id }}">00</span>h</span>
                    <span class="colon-sep">:</span>
                    <span class="minutes"><span class="count-value_{{ $item->item_id }}">00</span>m</span>
                    <span class="colon-sep">:</span>
                    <span class="seconds"><span class="count-value_{{ $item->item_id }}">00</span>s</span>
                  </div>
                @endif

                {{-- Quick Actions Hover Bar --}}
                <div class="jewellery-hover-actions">
                  <button type="button" class="btn btn-action-circle quick-view-link"
                    data-item_id="{{ $item->item_id }}"
                    data-url="{{ route('front.user.productDetails.quickview', ['slug' => $item->slug, getParam()]) }}"
                    data-bs-toggle="tooltip" title="{{ $keywords['Quick View'] ?? __('Quick View') }}">
                    <i class="fal fa-eye"></i>
                  </button>

                  <a href="javascript:void(0)"
                    onclick="addToCompare('{{ route('front.user.add.compare', ['id' => $item->item_id, getParam()]) }}')"
                    class="btn btn-action-circle" data-bs-toggle="tooltip"
                    title="{{ $keywords['Compare'] ?? __('Compare') }}">
                    <i class="fal fa-random"></i>
                  </a>

                  @if (!empty($item->type) && $item->type == 'digital')
                    <a href="{{ route('front.user.productDetails', [getParam(), 'slug' => $item->slug]) }}"
                      class="btn btn-action-circle" data-bs-toggle="tooltip" title="{{ $keywords['View'] ?? __('View') }}">
                      <i class="fal fa-shopping-bag"></i>
                    </a>
                  @else
                    <a href="javascript:void(0)"
                      data-totalVari="{{ check_variation($item->item_id ?? 0) }}"
                      data-variations="{{ check_variation($item->item_id ?? 0) > 0 ? 'yes' : null }}"
                      data-href="{{ route('front.user.add.cart', ['id' => $item->item_id ?? 0, getParam()]) }}"
                      class="btn btn-action-circle cart-link" data-bs-toggle="tooltip" title="{{ $keywords['Add to Cart'] ?? __('Add to Cart') }}">
                      <i class="fal fa-shopping-bag"></i>
                    </a>
                  @endif
                </div>
              </div>

              {{-- Card Details --}}
              <div class="product-card-body text-start mt-3">
                {{-- Product Title --}}
                <h3 class="product-title lc-1 mb-2">
                  <a href="{{ route('front.user.productDetails', [getParam(), 'slug' => $item->slug]) }}"
                    title="{{ $item->title }}" class="jewellery-title-link">
                    {{ $item->title }}
                  </a>
                </h3>

                {{-- Price Row --}}
                <div class="product-pricing-row d-flex align-items-center flex-wrap gap-2 mb-2">
                  <span class="jewellery-new-price">
                    {{ symbolPrice($userCurrentCurr->symbol_position, $userCurrentCurr->symbol, currency_converter($currentPrice)) }}
                  </span>

                  @if (!empty($oldPrice) && $oldPrice > $currentPrice)
                    <span class="jewellery-old-price">
                      {{ symbolPrice($userCurrentCurr->symbol_position, $userCurrentCurr->symbol, currency_converter($oldPrice)) }}
                    </span>
                  @endif

                  @if ($discountPercent > 0)
                    <span class="jewellery-discount-badge">{{ $discountPercent }}% OFF</span>
                  @endif
                </div>

                {{-- Rating Row --}}
                <div class="product-rating-row d-flex align-items-center">
                  <div class="jewellery-stars me-1">
                    @php
                      $fullStars = floor($ratingVal);
                      $hasHalf = ($ratingVal - $fullStars) >= 0.5;
                    @endphp
                    @for ($s = 1; $s <= 5; $s++)
                      @if ($s <= $fullStars)
                        <i class="fas fa-star star-filled"></i>
                      @elseif ($s == $fullStars + 1 && $hasHalf)
                        <i class="fas fa-star-half-alt star-filled"></i>
                      @else
                        <i class="fas fa-star star-empty"></i>
                      @endif
                    @endfor
                  </div>
                  <span class="jewellery-rating-score">({{ number_format($ratingVal, 1) }})</span>
                </div>
              </div>

            </div>
          </div>
        @endforeach
      </div>
    @endif
  </div>
</section>
<!-- Product Area End -->
