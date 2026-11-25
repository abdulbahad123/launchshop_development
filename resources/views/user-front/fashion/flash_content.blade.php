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
               $isFlash = !empty($item->flash) && $item->flash == 1;
               $current_price = ($isFlash && !empty($item->flash_amount))
                   ? ($item->current_price - $item->current_price * ($item->flash_amount / 100))
                   : ($item->current_price ?? 0);
               $old_price = $isFlash ? ($item->current_price ?? 0) : ($item->previous_price ?? 0);
               $discountPercent = 0;
               if ($isFlash && !empty($item->flash_amount) && $item->flash_amount > 0) {
                   $discountPercent = round($item->flash_amount);
               } elseif (!empty($old_price) && $old_price > $current_price) {
                   $discountPercent = round((($old_price - $current_price) / $old_price) * 100);
               }
               $calcEndDate = !empty($item->end_date) ? $item->end_date : date('Y-m-d', strtotime('+30 days'));
               $calcEndTime = !empty($item->end_time) ? $item->end_time : '23:59';
             @endphp
             <div class="fashion-v2-flash-slide">
               <div class="fashion-v2-prod-card">
                 <div class="fashion-v2-prod-img-box">
                   <a class="fashion-v2-wish-btn {{ $checkWishList ? 'remove-wish active' : 'add-to-wish' }}"
                     data-item_id="{{ $item->item_id }}"
                     data-href="{{ route('front.user.add.wishlist', ['id' => $item->item_id, getParam()]) }}"
                     data-removeurl="{{ route('front.user.remove.wishlist', ['id' => $item->item_id, getParam()]) }}"
                     data-bs-toggle="tooltip" data-bs-placement="top"
                     title="{{ $keywords['Add to wishlist'] ?? __('Add to wishlist') }}" href="javascript:void(0)">
                     <i class="{{ $checkWishList ? 'fas fa-heart text-danger' : 'fal fa-heart' }}"></i>
                   </a>

                   <a href="{{ route('front.user.productDetails', [getParam(), 'slug' => $item->slug]) }}" class="prod-link">
                     <img class="lazyload blur-up default-img" src="{{ asset('assets/front/images/placeholder.png') }}"
                       data-src="{{ asset('assets/front/img/user/items/thumbnail/' . $item->thumbnail) }}"
                       alt="{{ $item->title }}">
                   </a>

                   @if ($isFlash)
                     <div class="product-countdown fashion-v2-flash-badge" data-start_date="{{ $item->start_date ?? date('Y-m-d') }}"
                       data-end_time="{{ $calcEndTime }}" data-end_date="{{ $calcEndDate }}"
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

                   <div class="fashion-v2-hover-actions">
                     <a class="btn-action-circle quick-view-link" data-bs-toggle="tooltip" data-bs-placement="top"
                       data-item_id="{{ $item->item_id }}" data-slug="{{ $item->slug }}"
                       data-url="{{ route('front.user.productDetails.quickview', ['slug' => $item->slug, getParam()]) }}"
                       title="{{ $keywords['Quick View'] ?? __('Quick View') }}" href="javascript:void(0)">
                       <i class="fal fa-eye"></i>
                     </a>
                     <a class="btn-action-circle"
                       onclick="addToCompare('{{ route('front.user.add.compare', ['id' => $item->item_id, getParam()]) }}')"
                       data-bs-toggle="tooltip" data-bs-placement="top"
                       title="{{ $keywords['Compare'] ?? __('Compare') }}" href="javascript:void(0)">
                       <i class="fal fa-random"></i>
                     </a>
                     @if ($shop_settings->catalog_mode != 1)
                       @if (!empty($item->type) && $item->type == 'digital')
                         <a class="btn-action-circle"
                           href="{{ route('front.user.productDetails', [getParam(), 'slug' => $item->slug]) }}"
                           data-bs-toggle="tooltip" data-bs-placement="top"
                           title="{{ $keywords['View'] ?? __('View') }}">
                           <i class="fal fa-shopping-bag"></i>
                         </a>
                       @else
                         <a class="btn-action-circle cart-link"
                           data-title="{{ $item->title }}" data-current_price="{{ $current_price }}"
                           data-item_id="{{ $item->item_id }}" data-language_id="{{ $uLang }}"
                           data-totalVari="{{ check_variation($item->item_id) }}"
                           data-variations="{{ check_variation($item->item_id) > 0 ? 'yes' : null }}"
                           data-href="{{ route('front.user.add.cart', ['id' => $item->item_id, getParam()]) }}"
                           data-bs-toggle="tooltip" data-bs-placement="top"
                           title="{{ $keywords['Add_to_Cart'] ?? __('Add to Cart') }}" href="javascript:void(0)">
                           <i class="fal fa-shopping-bag"></i>
                         </a>
                       @endif
                     @endif
                   </div>
                 </div>

                 <h3 class="fashion-v2-prod-title">
                   <a href="{{ route('front.user.productDetails', [getParam(), 'slug' => $item->slug]) }}">{{ $item->title }}</a>
                 </h3>

                 <div class="fashion-v2-prod-price">
                   <span class="new-price">
                     {{ symbolPrice($userCurrentCurr->symbol_position, $userCurrentCurr->symbol, currency_converter($current_price)) }}
                   </span>
                   @if (!empty($old_price) && $old_price > $current_price)
                     <span class="old-price">
                       {{ symbolPrice($userCurrentCurr->symbol_position, $userCurrentCurr->symbol, currency_converter($old_price)) }}
                     </span>
                   @endif
                   @if ($discountPercent > 0)
                     <span class="fashion-v2-inline-discount">{{ $discountPercent }}% {{ $keywords['OFF'] ?? __('OFF') }}</span>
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
               </div>
             </div>
           @endforeach
         </div>
       @endif
     </div>
   </div>
 </section>
 <!-- Flash Sale End -->
