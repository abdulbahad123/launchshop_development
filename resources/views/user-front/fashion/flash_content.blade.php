 <!-- Flash Sale Skeleton Start -->
 <section class="fashion-v2-flash lazy">
   <div class="container">
     <div class="fashion-v2-section-head">
       <div class="fashion-v2-section-title-row">
         <h2>{{ $userSec->flash_section_title ?? ($keywords['Flash Section'] ?? __('Flash Section')) }}</h2>
       </div>
       @if (!empty($userSec->flash_section_subtitle))
         <p class="fashion-v2-section-sub">{{ $userSec->flash_section_subtitle }}</p>
       @endif
     </div>
     <div class="row g-3">
       @for ($skeleton = 1; $skeleton <= 4; $skeleton++)
         <div class="col-xl-3 col-lg-4 col-md-6 col-6">
           <div class="fashion-v2-prod-card">
             <figure class="fashion-v2-prod-img-box skeleton skeleton-img mb-3"></figure>
             <div class="product-details">
               <div class="fashion-v2-countdown mb-2">
                 <span class="count-period skeleton skeleton-btn-icon"></span>
                 <span class="count-period skeleton skeleton-btn-icon"></span>
                 <span class="count-period skeleton skeleton-btn-icon"></span>
                 <span class="count-period skeleton skeleton-btn-icon"></span>
               </div>
               <span class="count-period skeleton skeleton-title d-block mb-2"></span>
               <div class="product-price mt-0 mb-10 lh-1">
                 <span class="new-price skeleton skeleton-price"></span>
                 <span class="old-price text-decoration-line-through skeleton skeleton-price"></span>
               </div>
               <div class="skeleton skeleton-ratings"></div>
             </div>
           </div>
         </div>
       @endfor
     </div>
   </div>
 </section>
 <!-- Flash Sale Skeleton End -->

 <!-- Flash Sale Start (Reference Image 6 UI/UX + Existing Logic & Timer) -->
 <section class="fashion-v2-flash actual-content">
   <div class="container">
     <div class="fashion-v2-section-head">
       <div class="fashion-v2-section-title-row">
         <h2>{{ $userSec->flash_section_title ?? ($keywords['Flash Section'] ?? __('Flash Section')) }}</h2>
       </div>
       @if (!empty($userSec->flash_section_subtitle))
         <p class="fashion-v2-section-sub">{{ $userSec->flash_section_subtitle }}</p>
       @endif
     </div>

     <div class="fashion-v2-flash-wrap">
       @if (count($flash_items) == 0)
         <h5 class="title text-center mb-20">
           {{ $keywords['NO PRODUCTS FOUND'] ?? __('NO PRODUCTS FOUND') }}
         </h5>
       @else
         <div class="fashion-v2-flash-slider" id="fashion-v2-flash-slider">
           @foreach ($flash_items as $item)
             @php
               $customer_id = Auth::guard('customer')->check() ? Auth::guard('customer')->user()->id : null;
               $checkWishList = $customer_id ? checkWishList($item->item_id, $customer_id) : false;
               $current_price =
                   $item->flash == 1
                       ? $item->current_price - $item->current_price * ($item->flash_amount / 100)
                       : $item->current_price;
             @endphp
             <div class="fashion-v2-flash-slide">
               <div class="fashion-v2-prod-card">
                 <div class="fashion-v2-prod-img-box">
                   @if ($item->flash == 1)
                     <span class="fashion-v2-discount-badge">-{{ $item->flash_amount }}%</span>
                   @endif

                   <a class="fashion-v2-wish-btn {{ $checkWishList ? 'remove-wish active' : 'add-to-wish' }}"
                     data-item_id="{{ $item->item_id }}"
                     data-href="{{ route('front.user.add.wishlist', ['id' => $item->item_id, getParam()]) }}"
                     data-removeurl="{{ route('front.user.remove.wishlist', ['id' => $item->item_id, getParam()]) }}"
                     data-bs-toggle="tooltip" data-bs-placement="top"
                     title="{{ $keywords['Add to wishlist'] ?? __('Add to wishlist') }}" href="javascript:void(0)">
                     <i class="fal fa-heart"></i>
                   </a>

                   <a href="{{ route('front.user.productDetails', [getParam(), 'slug' => $item->slug]) }}" class="prod-link">
                     <img class="lazyload blur-up default-img" src="{{ asset('assets/front/images/placeholder.png') }}"
                       data-src="{{ asset('assets/front/img/user/items/thumbnail/' . $item->thumbnail) }}"
                       alt="{{ $item->title }}">
                   </a>

                   <div class="fashion-v2-quick-actions">
                     <a class="quick-view-link" data-bs-toggle="tooltip" data-bs-placement="top"
                       data-slug="{{ $item->slug }}"
                       data-url="{{ route('front.user.productDetails.quickview', ['slug' => $item->slug, getParam()]) }}"
                       title="{{ $keywords['Quick View'] ?? __('Quick View') }}" href="javascript:void(0)">
                       <i class="fal fa-eye"></i>
                     </a>
                     <a onclick="addToCompare('{{ route('front.user.add.compare', ['id' => $item->item_id, getParam()]) }}')"
                       data-bs-toggle="tooltip" data-bs-placement="top"
                       title="{{ $keywords['Compare'] ?? __('Compare') }}" href="javascript:void(0)">
                       <i class="fal fa-random"></i>
                     </a>
                   </div>
                 </div>

                 <div class="product-countdown fashion-v2-countdown" data-start_date="{{ $item->start_date }}"
                   data-end_time="{{ $item->end_time }}" data-end_date="{{ $item->end_date }}"
                   data-is_demo="{{ (!empty($user->preview_template) && $user->preview_template == 1) || (@$user->email == 'sathikaqiq121@gmail.com') ? 1 : 0 }}"
                   data-item_id="{{ $item->item_id }}">
                   <div class="count days">
                     <span class="count-value_{{ $item->item_id }}"></span>
                     <span class="count-period">{{ $keywords['Days'] ?? __('Days') }}</span>
                   </div>
                   <div class="count hours">
                     <span class="count-value_{{ $item->item_id }}"></span>
                     <span class="count-period">{{ $keywords['Hours'] ?? __('Hours') }}</span>
                   </div>
                   <div class="count minutes">
                     <span class="count-value_{{ $item->item_id }}"></span>
                     <span class="count-period">{{ $keywords['Mins'] ?? __('Mins') }}</span>
                   </div>
                   <div class="count seconds">
                     <span class="count-value_{{ $item->item_id }}"></span>
                     <span class="count-period">{{ $keywords['Sec'] ?? __('Sec') }}</span>
                   </div>
                 </div>

                 <h3 class="fashion-v2-prod-title">
                   <a href="{{ route('front.user.productDetails', [getParam(), 'slug' => $item->slug]) }}">{{ $item->title }}</a>
                 </h3>

                 <div class="fashion-v2-prod-price">
                   @if ($item->flash == 1)
                     <span class="new-price">
                       {{ symbolPrice($userCurrentCurr->symbol_position, $userCurrentCurr->symbol, currency_converter($current_price)) }}
                     </span>
                     <span class="old-price">
                       {{ symbolPrice($userCurrentCurr->symbol_position, $userCurrentCurr->symbol, currency_converter($item->current_price)) }}
                     </span>
                   @else
                     <span class="new-price">
                       {{ symbolPrice($userCurrentCurr->symbol_position, $userCurrentCurr->symbol, currency_converter($item->current_price)) }}
                     </span>
                     @if ($item->previous_price > 0)
                       <span class="old-price">
                         {{ symbolPrice($userCurrentCurr->symbol_position, $userCurrentCurr->symbol, currency_converter($item->previous_price)) }}
                       </span>
                     @endif
                   @endif
                 </div>

                 @if ($shop_settings->item_rating_system == 1)
                   <div class="fashion-v2-prod-rating">
                     <div class="product-ratings rate text-xsm">
                       <div class="rating" style="width:{{ $item->rating * 20 }}%"></div>
                     </div>
                     <span class="ratings-total">({{ reviewCount($item->item_id) }})</span>
                   </div>
                 @endif

                 @if ($shop_settings->catalog_mode != 1)
                   <a class="fashion-v2-cart-btn cart-link"
                     data-title="{{ $item->title }}" data-current_price="{{ $current_price }}"
                     data-item_id="{{ $item->item_id }}" data-language_id="{{ $uLang }}"
                     data-totalVari="{{ check_variation($item->item_id) }}"
                     data-variations="{{ check_variation($item->item_id) > 0 ? 'yes' : null }}"
                     data-href="{{ route('front.user.add.cart', ['id' => $item->item_id, getParam()]) }}"
                     href="javascript:void(0)">
                     <i class="far fa-shopping-cart"></i>
                     <span>{{ $keywords['Add_to_Cart'] ?? __('Add to Cart') }}</span>
                   </a>
                 @endif
               </div>
             </div>
           @endforeach
         </div>
       @endif
     </div>
   </div>
 </section>
 <!-- Flash Sale End -->
