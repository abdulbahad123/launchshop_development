<section class="section pb-100 lazy">
  <div class="container">
    <div class="row justify-content-center ">
      <div class="col-lg-6">
        <h2 class="title text-center mb-10">
          {{ $userSec->featured_section_title ?? ($keywords['Featured Products'] ?? __('Featured Products')) }}
        </h2>
      </div>
      <div class="col-lg-12">
        <!-- tabs-navigation -->
        <div class="tabs-navigation tabs-navigation-scroll d-flex mb-30">
          <ul class="nav nav-tabs" data-hover="fancyHover">
            <!-- data-hover="fancyHover" -->
            @foreach ($item_categories as $key => $category)
              <li class="nav-item">
                <button class="nav-link hover-effect radius-sm {{ $key == 0 ? 'active' : '' }}" data-bs-toggle="tab"
                  data-bs-target="#tab_category_{{ $category->id }}" type="button">{{ $category->name }}</button>
              </li>
            @endforeach
          </ul>
        </div>
      </div>
    </div>
    <div class="row">
      @for ($skeleton = 1; $skeleton <= 4; $skeleton++)
        <div class="col-xl-3 col-lg-4 col-md-6 col-6">
          <div class="product-default radius-md mb-30">
            <figure class="product-img mb-20 skeleton skeleton-img"></figure>
            <div class="product-details">
              <div class="btn-icon-group btn-inline text-center">
                <div class="product-countdown justify-content-center hover-hide">
                  <span class="count-period skeleton skeleton-btn-icon"></span>
                  <span class="count-period skeleton skeleton-btn-icon"></span>
                  <span class="count-period skeleton skeleton-btn-icon"></span>
                  <span class="count-period skeleton skeleton-btn-icon"></span>
                </div>
              </div>

              <div class="skeleton skeleton-category"></div>
              <h4 class="skeleton skeleton-title"></h4>
              <div class="skeleton skeleton-ratings"></div>

              <div class="product-price mb-0">
                <span class="new-price skeleton skeleton-price"></span>
                <span class="old-price text-decoration-line-through skeleton skeleton-price"></span>
              </div>
            </div>
            <span class="skeleton skeleton-price"></span>
          </div>
        </div>
      @endfor
    </div>
  </div>
</section>


<!-- Product Section Tab Start -->
<section class="section pb-100 actual-content">
  <div class="container">
    <div class="row justify-content-center ">
      <div class="col-lg-6">
        <h2 class="title text-center mb-10">
          {{ $userSec->featured_section_title ?? ($keywords['Featured Products'] ?? __('Featured Products')) }}
        </h2>
      </div>
      <div class="col-lg-12">
        <!-- tabs-navigation -->
        <div class="tabs-navigation tabs-navigation-scroll d-flex mb-30">
          <ul class="nav nav-tabs" data-hover="fancyHover">
            <!-- data-hover="fancyHover" -->
            @foreach ($item_categories->take(8) as $key => $category)
              <li class="nav-item">
                <button class="nav-link hover-effect radius-sm {{ $key == 0 ? 'active' : '' }}" data-bs-toggle="tab"
                  data-bs-target="#tab_category_{{ $category->id }}" type="button">{{ $category->name }}</button>
              </li>
            @endforeach
          </ul>
        </div>
      </div>
    </div>

    <div class="row">
      <div class="col-12">
        @if (count($item_categories) == 0)
          <h5 class="title text-center mb-20">
            {{ $keywords['NO PRODUCTS FOUND'] ?? __('NO PRODUCTS FOUND') }}
          </h5>
        @else
          <!-- tab-content -->
          <div class="tab-content">
            @foreach ($item_categories->take(8) as $key => $cat)
              <!-- tab-content item -->
              <div class="tab-pane fade {{ $key == 0 ? 'show active' : '' }}" id="tab_category_{{ $cat->id }}">
                <div class="row">
                  @php
                    $cat_item_ids = $cat->items->pluck('item_id')->toArray();
                    $valid_cat_items = [];
                    if (!empty($cat_item_ids)) {
                        $valid_cat_items = \App\Models\User\UserItem::whereIn('id', $cat_item_ids)->where('status', 1)->pluck('id')->toArray();
                    }
                    if (empty($valid_cat_items)) {
                        $valid_cat_items = \App\Models\User\UserItem::where('user_id', $user->id)->where('status', 1)->orderBy('id', 'DESC')->take(8)->pluck('id')->toArray();
                    }
                  @endphp
                  @foreach ($valid_cat_items as $prod_id)
                    @php
                      $product_details = \App\Models\User\UserItem::where('id', $prod_id)
                          ->with([
                              'itemContents' => function ($q) use ($uLang) {
                                  $q->where('language_id', '=', $uLang);
                              },
                              'sliders',
                          ])
                          ->first();
                      if (!$product_details) continue;
                      $itemContent = $product_details->itemContents->first() ?: \App\Models\User\UserItemContent::where('item_id', $product_details->id)->first();
                      if (!$itemContent || empty($itemContent->slug)) continue;
                    @endphp
                    @if (!empty($itemContent->slug))
                      <div class="col-xl-3 col-lg-4 col-md-6 col-6">
                        <div class="product-default product-default-2 radius-md mb-20">
                          <figure class="product-img">
                            <a href="{{ route('front.user.productDetails', [getParam(), 'slug' => $itemContent->slug]) }}"
                              class="lazy-container ratio ratio-1-1" tabindex="0">
                              <img class="default-img ls-is-cached lazyload"
                                src="{{ asset('assets/front/images/placeholder.png') }}"
                                data-src="{{ asset('assets/front/img/user/items/thumbnail/' . $product_details->thumbnail) }}"
                                alt="Product">
                              <img class="hover-img ls-is-cached lazyload"
                                src="{{ asset('assets/front/images/placeholder.png') }}"
                                data-src="{{ asset('assets/front/img/user/items/thumbnail/' . $product_details->thumbnail) }}"
                                alt="Product">
                            </a>
                          </figure>
                          @php
                            $flash_info = flashAmountStatus($product_details->id, $product_details->current_price);
                            $product_current_price = $flash_info['amount'];
                            $flash_status = $flash_info['status'];
                          @endphp

                          <div class="product-details mt-3">
                            <div class="btn-icon-group btn-inline text-start mb-10">

                              @if ($shop_settings->catalog_mode != 1)
                                <a href="#" class="btn btn-icon rounded-pill cart-link"
                                  data-title="{{ $itemContent->title }}"
                                  data-current_price="{{ currency_converter($product_current_price) }}"
                                  data-item_id="{{ $product_details->id }}" data-language_id="{{ $uLang }}"
                                  data-totalVari="{{ check_variation($product_details->id) }}"
                                  data-variations="{{ check_variation($product_details->id) > 0 ? 'yes' : null }}"
                                  data-href="{{ route('front.user.add.cart', ['id' => $product_details->id, getParam()]) }}"
                                  data-bs-toggle="tooltip" data-bs-placement="top" title="" tabindex="0"
                                  data-bs-original-title="{{ $keywords['Add to Cart'] ?? __('Add to Cart') }}"><i
                                    class="fal fa-shopping-bag"></i>
                                </a>
                              @endif


                              <button type="button" class="btn btn-icon rounded-pill quick-view-link"
                                data-slug="{{ $itemContent->slug }}"
                                data-url="{{ route('front.user.productDetails.quickview', ['slug' => $itemContent->slug, getParam()]) }}"
                                data-bs-toggle="tooltip" data-bs-placement="top" title="" tabindex="0"
                                data-bs-original-title="{{ $keywords['Quick View'] ?? __('Quick View') }}">
                                <i class="fal fa-eye"></i>
                              </button>

                              @php
                                $customer_id = Auth::guard('customer')->check()
                                    ? Auth::guard('customer')->user()->id
                                    : null;
                                $checkWishList = $customer_id
                                    ? checkWishList($product_details->id, $customer_id)
                                    : false;
                              @endphp
                              <a href="#"
                                class="btn btn-icon rounded-pill {{ $checkWishList ? 'remove-wish active' : 'add-to-wish' }}"
                                data-item_id="{{ $product_details->id }}"
                                data-href="{{ route('front.user.add.wishlist', ['id' => $product_details->id, getParam()]) }}"
                                data-removeurl="{{ route('front.user.remove.wishlist', ['id' => $product_details->id, getParam()]) }}"
                                data-bs-toggle="tooltip" data-bs-placement="top" title="" tabindex="0"
                                data-bs-original-title="{{ $keywords['Add to Wishlist'] ?? __('Add to Wishlist') }}"><i
                                  class="fal fa-heart"></i>
                              </a>
                            </div>
                            <a href="{{ route('front.user.shop', ['category' => $product_details->itemContents[0]->category->slug, getParam()]) }}"
                              class="product-category text-sm">{{ $product_details->itemContents[0]->category->name }}</a>
                            <h4 class="product-title lc-2">
                              <a href="{{ route('front.user.productDetails', [getParam(), 'slug' => $itemContent->slug]) }}"
                                tabindex="0">{{ $itemContent->title }}</a>
                            </h4>
                            @if ($shop_settings->item_rating_system == 1)
                              <div class="d-flex align-items-center">
                                <div class="product-ratings rate text-xsm">
                                  <div class="rating" style="width:{{ $product_details->rating * 20 }}%">
                                  </div>
                                </div>
                                <span class="ratings-total">({{ reviewCount($product_details->id) }})</span>
                              </div>
                            @endif
                            @if ($flash_status == true)
                              <div class="product-price mb-0">
                                <span
                                  class="new-price">{{ symbolPrice($userCurrentCurr->symbol_position, $userCurrentCurr->symbol, currency_converter($product_current_price)) }}</span>
                                <span
                                  class="old-price text-decoration-line-through">{{ symbolPrice($userCurrentCurr->symbol_position, $userCurrentCurr->symbol, currency_converter($product_details->current_price)) }}</span>
                              </div>
                            @else
                              <div class="product-price mb-0">
                                <span
                                  class="new-price">{{ symbolPrice($userCurrentCurr->symbol_position, $userCurrentCurr->symbol, currency_converter($product_details->current_price)) }}</span>
                                <span
                                  class="old-price text-decoration-line-through">{{ symbolPrice($userCurrentCurr->symbol_position, $userCurrentCurr->symbol, currency_converter($product_details->previous_price)) }}</span>
                              </div>
                            @endif
                          </div>
                          @php
                            $item_label = DB::table('labels')
                                ->where('id', @$itemContent->label_id)
                                ->first();
                            $label = $item_label->name ?? null;
                            $color = $item_label->color ?? null;
                          @endphp
                          @if ($item_label)
                            <span class="label label-2 label-pink"
                              style="background-color: #{{ $color }}">{{ $label }}</span>
                          @endif

                          @if ($flash_status == true)
                            <span class="label-discount-percentage">
                              <x-flash-icon></x-flash-icon>{{ $product_details->flash_amount }}%
                            </span>
                          @endif

                        </div><!-- product-default -->
                      </div>
                    @endif
                  @endforeach
                </div>
              </div>
            @endforeach
          </div>
        @endif
      </div>
    </div>
  </div>
</section>
<!-- Product Section Tab End -->
