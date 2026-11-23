@if (!empty($product))
  @php
    $placeholderImg = asset('assets/front/images/placeholder.png');
    $mainThumbSrc = user_item_image_url($product->item->thumbnail ?? '', 'slider');

    $slides = [];
    if (!empty($product->item) && $product->item->sliders && count($product->item->sliders) > 1) {
        foreach ($product->item->sliders as $s) {
            $imgName = $s->image ?? '';
            if (empty($imgName) || $imgName === 'noimage.jpg') {
                continue;
            }
            $sSrc = user_item_image_url($imgName, 'slider');
            if (!empty($sSrc) && !in_array($sSrc, $slides)) {
                $slides[] = $sSrc;
            }
        }
    }

    // Auto-resolve multi-image gallery from master SQL / thumbnail matching if DB only has <= 1 image
    if (count($slides) <= 1 && class_exists(\App\Http\Helpers\ItemImageSqlHelper::class)) {
        try {
            $resolvedImgs = \App\Http\Helpers\ItemImageSqlHelper::resolveSliderImagesForItem($product->item ?? null);
            if (!empty($resolvedImgs) && count($resolvedImgs) > 1) {
                $slides = [];
                foreach ($resolvedImgs as $imgName) {
                    $sSrc = user_item_image_url($imgName, 'slider');
                    if (!empty($sSrc) && !in_array($sSrc, $slides) && $sSrc !== $placeholderImg) {
                        $slides[] = $sSrc;
                    }
                }
            }
        } catch (\Throwable $e) {}
    }

    if (empty($slides)) {
        if (!empty($mainThumbSrc) && $mainThumbSrc !== $placeholderImg) {
            $slides[] = $mainThumbSrc;
        } else {
            $slides[] = $placeholderImg;
        }
    }
  @endphp

  <div class="col-lg-6 product-single-default">
    <input type="hidden" id="item_id" value="{{ $item_id }}">
    <div class="product-single-gallery d-flex">
      @if (count($slides) > 1)
        <div class="slider-thumbnails">
          @foreach ($slides as $index => $src)
            <div class="thumbnail-img {{ $loop->first ? 'slick-current slick-active active' : '' }}" data-slick-index="{{ $index }}">
              <img src="{{ $src }}" onerror="this.onerror=null;this.src='{{ $placeholderImg }}';" alt="{{ $product->title }}" />
            </div>
          @endforeach
        </div>
      @endif
      <div class="product-single-slider" @if(count($slides) <= 1) style="width: 100%; max-width: 100%; margin-left: 0; padding-left: 0;" @endif>
        @foreach ($slides as $index => $src)
          <div class="product-single-single-item {{ $loop->first ? 'slick-current slick-active active' : '' }}" data-slick-index="{{ $index }}">
            <figure>
              <a href="{{ $src }}">
                <img src="{{ $src }}" class="lazyloaded" data-zoom-image="{{ $src }}" onerror="this.onerror=null;this.src='{{ $placeholderImg }}';" alt="{{ $product->title }}" />
              </a>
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

      <h2 class="product-title lc-2">{{ $product->title }} <span class="label label-2"
          style="background-color: #{{ $color }}">{{ $label }}</span></h2>
      <ul>
        @php
          $avgreview = \App\Models\User\UserItemReview::where('item_id', $item_id)->avg('review');
        @endphp

        <div class="d-flex align-items-center gap-10 mb-2">
          @if ($shop_settings->item_rating_system == 1)
            <div class="rating-wrapper d-flex gap-2 align-items-center">
              <svg xmlns="http://www.w3.org/2000/svg" width="24" height="23" viewBox="0 0 24 23" fill="none">
                <path
                  d="M12 0.5L14.6942 8.7918H23.4127L16.3593 13.9164L19.0534 22.2082L12 17.0836L4.94658 22.2082L7.64074 13.9164L0.587322 8.7918H9.30583L12 0.5Z"
                  fill="#EEAE0B"></path>
              </svg>
              <span>
                {{ number_format($avgreview, 1) }}
                ({{ reviewCount($product->item->id) }}
                @php
                  $review = $keywords['Review'] ?? __('Review');
                  $reviews = $keywords['Reviews'] ?? __('Reviews');
                @endphp
                {{ reviewCount($product->item->id) == 1 ? $review : $reviews }})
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
        $flash_info = flashAmountStatus($item_id, $product->item->current_price);
        $product_current_price = $flash_info['amount'];
        $flash_status = $flash_info['status'];
      @endphp

      <div class="product-price">
        @if ($flash_status == true)
          <div class="new-price-area d-flex color-primary">
            {{ $userCurrentCurr->symbol_position == 'left' ? $userCurrentCurr->symbol : '' }}
            <span class="new-price" id="new-price">
              {{ currency_converter($product_current_price) }}
            </span>
            {{ $userCurrentCurr->symbol_position == 'right' ? $userCurrentCurr->symbol : '' }}
          </div>

          <div class="old-price-area d-flex">
            {{ $userCurrentCurr->symbol_position == 'left' ? $userCurrentCurr->symbol : '' }}
            <span class="old-price" id="old-price"
              data-old_price="{{ currency_converter($product->item->current_price) }}">
              {{ symbolPrice($userCurrentCurr->symbol_position, $userCurrentCurr->symbol, currency_converter($product->item->current_price)) }}
            </span>
            {{ $userCurrentCurr->symbol_position == 'right' ? $userCurrentCurr->symbol : '' }}
          </div>

          <span class="discountoff">{{ $product->item->flash_amount }}% {{ $keywords['OFF'] ?? __('OFF') }}</span>
        @else
          <div class="new-price-area d-flex color-primary ">
            {{ $userCurrentCurr->symbol_position == 'left' ? $userCurrentCurr->symbol : '' }}
            <span class="new-price" id="new-price">{{ currency_converter($product->item->current_price) }}</span>
            {{ $userCurrentCurr->symbol_position == 'right' ? $userCurrentCurr->symbol : '' }}
          </div>

          <div class="old-price-area d-flex">
            @if ($product->item->previous_price > 0)
              {{ $userCurrentCurr->symbol_position == 'left' ? $userCurrentCurr->symbol : '' }}
              <span class="old-price" id="old-price"
                data-old_price="{{ currency_converter($product->item->previous_price) }}">
                {{ symbolPrice($userCurrentCurr->symbol_position, $userCurrentCurr->symbol, currency_converter($product->item->previous_price)) }}
              </span>
              {{ $userCurrentCurr->symbol_position == 'right' ? $userCurrentCurr->symbol : '' }}
            @endif
          </div>

        @endif

      </div>
      <p class="product-text mb-3 lc-3">{{ $product->summary }}
      </p>

      <div class="qv-sku-timer-row{{ $flash_status == true ? ' has-timer' : '' }}">
        <div class="sku-code mb-10">
          <span class="text-dark fw-semibold">{{ $keywords['SKU'] ?? __('SKU') }}:</span>
          <span class="text-dark">{{ $product->item->sku }}</span>
        </div>

        @if ($flash_status == true)
          <div class="product-countdown mt-3" data-start_date="{{ $product->item->start_date }}"
            data-end_time="{{ $product->item->end_time }}" data-end_date="{{ $product->item->end_date }}"
            data-is_demo="{{ (!empty($user->preview_template) && $user->preview_template == 1) || (@$user->email == 'sathikaqiq121@gmail.com') ? 1 : 0 }}"
            data-item_id="{{ $item_id }}">
            <div class="count radius-sm days">
              <span class="count-value_{{ $item_id }}"></span>
              <span class="count-period">{{ $keywords['Days'] ?? __('Days') }} </span>
            </div>
            <div class="count radius-sm hours">
              <span class="count-value_{{ $item_id }}"></span>
              <span class="count-period">{{ $keywords['Hours'] ?? __('Hours') }}</span>
            </div>
            <div class="count radius-sm minutes">
              <span class="count-value_{{ $item_id }}"></span>
              <span class="count-period">{{ $keywords['Mins'] ?? __('Mins') }}</span>
            </div>
            <div class="count radius-sm seconds">
              <span class="count-value_{{ $item_id }}"></span>
              <span class="count-period">{{ $keywords['Sec'] ?? __('Sec') }}</span>
            </div>

            <div data-bs-toggle="tooltip" data-bs-placement="top"
              title="{{ $keywords['flash_sale'] ?? __('Flash sale') }}">
              <div class="details-label-discount-percentage">
                <div class="percentage-text">
                  <x-flash-icon></x-flash-icon> <span>{{ $product->item->flash_amount }}%</span>
                </div>
              </div>
            </div>

          </div>
        @endif
      </div>

      <div class="product-action">
        @if (count($product_variations) > 0)
          @php
            $seen_qv_variations = [];
          @endphp
          <div class="product-list-group mb-20 variant-groups-container" id="variantListUL" style="display: flex !important; flex-direction: column !important; gap: 18px !important; width: 100% !important;">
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
                if (isset($seen_qv_variations[$vName])) {
                    continue;
                }
                $seen_qv_variations[$vName] = true;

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
                        $main_id = $sup_option_content . '_' . $id_name . '_' . $variant_content_option->id;
                        if (empty($colorHex)) {
                            $colorHex = ($isColor || !empty(getColorHex($opt_name))) ? getColorHex($opt_name) : null;
                        }
                      @endphp
                      <li class="variant-item-wrap">
                        <input id="radio_{{ $main_id }}" type="radio"
                          name="{{ make_input_name($variantLabel !== '' ? $variantLabel : ('option_' . $product_variation->id)) }}[]"
                          class="{{ $main_id }} product-variant custom-variant-radio"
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
          <input type="hidden" name="final-price" id="final-price" class="form-control final-price">

          <div class="qv-cart-action-row d-flex flex-wrap align-items-center gap-10 mb-20">
            <div class="quantity-input d-flex item_quantity">
              <div class="quantity-down quantity-btn minus" data-item_id="{{ $product->id }}">
                <i class="fal fa-minus"></i>
              </div>
              <input class="quantity_field" type="number" name="cart-amount" value="1" min="1">
              <div class="quantity-up quantity-btn plus" data-item_id="{{ $product->id }}">
                <i class="fal fa-plus"></i>
              </div>
            </div>

            <div class="btn-icon-group btn-inline">
              <a class="btn btn-icon radius-sm"
                onclick="addToCompare('{{ route('front.user.add.compare', ['id' => $product->item_id, getParam()]) }}')"
                data-bs-toggle="tooltip" data-bs-placement="top"
                title="{{ $keywords['Compare'] ?? __('Compare') }}">
                <i class="fal fa-random"></i>
              </a>
              @php
                $customer_id = Auth::guard('customer')->check() ? Auth::guard('customer')->user()->id : null;
                $checkWishList = $customer_id ? checkWishList($product->item_id, $customer_id) : false;
              @endphp
              <a href="#"
                class="btn btn-icon radius-sm {{ $checkWishList ? 'remove-wish active' : 'add-to-wish' }}"
                data-bs-toggle="tooltip" data-bs-placement="top"
                data-url="{{ route('front.user.add.wishlist', ['id' => $product->item_id, getParam()]) }}"
                data-removeUrl="{{ route('front.user.remove.wishlist', ['id' => $product->item_id, getParam()]) }}"
                title="{{ $keywords['Add to wishlist'] ?? __('Add to wishlist') }}"><i class="fal fa-heart"></i>
              </a>
            </div>

            <div class="qv-add-to-cart-wrap">
              <button class="btn btn-md btn-primary radius-md qv-add-to-cart-btn" type="button" aria-label="Add to cart"
                data-bs-toggle="tooltip" data-bs-placement="top"
                title="{{ $keywords['Add_to_Cart'] ?? __('Add to Cart') }}" onclick="addToCartDetails()"> <i
                  class="fas fa-cart-plus"></i><span>{{ $keywords['Add_to_Cart'] ?? __('Add to Cart') }} </span>
              </button>
            </div>
          </div>

          <div class="d-flex align-items-center flex-wrap gap-10 mt-20">
            <span class="text-dark fw-semibold">{{ $keywords['Share Now'] ?? __('Share Now') }} :</span>
            <div class="social-link">
              <a href="https://www.instagram.com/stories/create/?text={{ urlencode('Check out this product: ' . url(route('front.user.productDetails', ['slug' => $product->slug, getParam()]))) }}"
                target="_blank" title="Share on Instagram Story">
                <i class="fab fa-instagram"></i>
              </a>

              <a href="//x.com/intent/tweet?text={{ urlencode('Check this out! ' . route('front.user.productDetails', ['slug' => $product->slug, getParam()])) }}"
                target="_blank" title="{{ $keywords['Twitter'] ?? __('Twitter') }}">
                <i class="fab fa-twitter"></i>
              </a>
              <a href="//www.facebook.com/sharer/sharer.php?u={{ route('front.user.productDetails', ['slug' => $product->slug, getParam()]) }}&src=sdkpreparse"
                target="_blank" title="{{ $keywords['Facebook'] ?? __('Facebook') }}">
                <i class="fab fa-facebook-f"></i>
              </a>
              <a href="https://wa.me/?text={{ urlencode('Check this out: ' . url(route('front.user.productDetails', ['slug' => $product->slug, getParam()]))) }}"
                target="_blank" title="Share on WhatsApp">
                <i class="fab fa-whatsapp"></i>
              </a>

            </div>
          </div>
        @endif
      </div>
    </div>
  </div>
@endif
