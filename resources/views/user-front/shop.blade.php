@extends('user-front.layout')
@section('meta-description', !empty($seo) ? $seo->shop_meta_description : '')
@section('meta-keywords', !empty($seo) ? $seo->shop_meta_keywords : '')
@section('breadcrumb_title', $pageHeading->shop_page ?? __('Shop'))
@section('page-title', $pageHeading->shop_page ?? __('Shop'))
@section('og-meta')
  <!--- For Social Media Share Thumbnail --->
  <meta property="og:title" content="{{ $pageHeading->shop_page ?? __('Shop') }} | {{ $user->username }}">
  <meta property="og:image" content="{{ !empty($userBs->logo) ? asset('assets/front/img/user/' . $userBs->logo) : '' }}">
  <meta property="og:image:type" content="image/png">
  <meta property="og:image:width" content="1024">
  <meta property="og:image:height" content="1024">
  <!--- For Social Media Share Thumbnail --->
@endsection

@section('breadcrumb_right')
  <!-- Horizontal Scrollable Category Pills -->
  @if(count($categories) > 0)
    <div class="shop-category-pills-outer">
      <button type="button" class="shop-cat-nav-btn shop-cat-prev" aria-label="Previous categories" title="Previous">
        <i class="fal fa-angle-left"></i>
      </button>
      <div class="shop-category-pills">
        <div class="pills-wrapper justify-content-start">
          <a href="#" draggable="false" class="category pill-item {{ Route::current()->getName() == 'front.user.shop' && empty(request()->input('category')) ? 'active' : '' }}" data-category-slug-="all">
            <div class="pill-img-wrap">
              <div class="pill-icon"><i class="fal fa-th-large"></i></div>
            </div>
            <span class="pill-name">{{ $keywords['All'] ?? __('All') }}</span>
          </a>
          @foreach ($categories as $category)
            <a href="#" draggable="false" class="category pill-item {{ request()->input('category') == $category->slug ? 'active' : '' }}" data-slug="{{ $category->slug }}">
              <div class="pill-img-wrap">
                @if(!empty($category->image))
                  <img class="pill-img" draggable="false" src="{{ asset('assets/front/img/user/items/categories/' . $category->image) }}" alt="{{ $category->name }}">
                @else
                  <div class="pill-icon"><i class="fal fa-tags"></i></div>
                @endif
              </div>
              <span class="pill-name">{{ $category->name }}</span>
            </a>
          @endforeach
        </div>
      </div>
      <button type="button" class="shop-cat-nav-btn shop-cat-next" aria-label="Next categories" title="Next">
        <i class="fal fa-angle-right"></i>
      </button>
    </div>
  @endif
@endsection

@section('content')
  <!-- Shop Start -->
  <div class="products pt-40 pb-70">
    <div class="container">
      <div class="row gx-xl-5">

        <div class="col-lg-4 col-xl-3">
          <div class="widget-offcanvas offcanvas-lg offcanvas-start" tabindex="-1" id="widgetOffcanvas"
            aria-labelledby="widgetOffcanvas">
            <div class="offcanvas-header px-20">
              <h4 class="offcanvas-title">{{ $keywords['Filters'] ?? __('Filters') }}</h4>
              <button type="button" class="widget-offcanvas-close" data-bs-dismiss="offcanvas"
                data-bs-target="#widgetOffcanvas" aria-label="Close"><i class="fal fa-times"></i></button>
            </div>

            <div class="offcanvas-body p-lg-0">
              <aside class="sidebar-widget-area radius-md">
                <div class="widget widget-categories mb-40">
                  <h3 class="title">
                    <button class="accordion-button" type="button" data-bs-toggle="collapse" data-bs-target="#categories"
                      aria-expanded="true" aria-controls="categories">
                      {{ $keywords['Categories'] ?? __('Categories') }}
                    </button>
                  </h3>
                  <div id="categories" class="collapse show">
                    <ul class="list-group toggle-list" data-toggle-list="amenitiesToggle" data-toggle-show="7">
                      <li
                        class="list-dropdown {{ Route::current()->getName() == 'front.user.shop' && empty(request()->input('category')) ? 'open' : '' }}">
                        <a class="category d-inline-flex align-items-center gap-2" href="#" data-category-slug-="all">
                          <span>{{ $keywords['All'] ?? __('All') }}</span>
                          <span class="qty">({{ $all_category_product_count }})</span>
                        </a>
                      </li>

                      @foreach ($categories as $category)
                        @php
                          $category_count = \App\Models\User\UserItem::join(
                              'user_item_contents',
                              'user_items.id',
                              '=',
                              'user_item_contents.item_id',
                          )
                              ->join(
                                  'user_item_categories',
                                  'user_item_categories.id',
                                  '=',
                                  'user_item_contents.category_id',
                              )
                              ->leftJoin(
                                  'user_item_sub_categories',
                                  'user_item_sub_categories.id',
                                  '=',
                                  'user_item_contents.subcategory_id',
                              )
                              ->where('user_items.status', '=', 1)
                              ->where('user_items.user_id', $user->id)
                              ->where('user_item_contents.language_id', '=', $category->language_id)
                              ->where('user_item_contents.category_id', '=', $category->id)
                              ->count();
                        @endphp
                        <li class="list-dropdown {{ request()->input('category') == $category->slug ? 'open' : '' }}">
                          <a class="category d-inline-flex align-items-center gap-2" href="#" data-slug="{{ $category->slug }}">
                            @if(!empty($category->image))
                              <img class="shop-sidebar-cat-img" src="{{ asset('assets/front/img/user/items/categories/' . $category->image) }}" alt="{{ $category->name }}" style="width:40px;height:40px;min-width:40px;border-radius:50%;object-fit:cover;flex-shrink:0;">
                            @endif
                            <span>{{ $category->name }}</span>
                            <span class="qty">({{ $category_count }})</span>
                          </a>

                          @php
                            $subcategories = $category->subcategories()->where('status', 1)->get();
                          @endphp
                          @if (count($subcategories) > 0)
                            <ul class="menu-collapse">
                              @foreach ($subcategories as $subcategory)
                                <li>
                                  <a id="{{ 'radio' . $subcategory->id }}" data-slug="{{ $subcategory->slug }}"
                                    class="subcategory">{{ $subcategory->name }} </span></a>
                                </li>
                              @endforeach
                            </ul>
                          @endif
                        </li>
                      @endforeach
                    </ul>
                    <span class="show-more mb-30"
                      data-toggle-btn="toggleListBtn">{{ $keywords['Show More'] ?? __('Show More') }} +</span>
                  </div>
                </div>
                <div id="show-variant" class="mb-40">
                  @include('user-front.variants', ['variants', $variants])
                </div>

                <div class="widget widget-price mb-40">
                  <h3 class="title">
                    <button class="accordion-button" type="button" data-bs-toggle="collapse" data-bs-target="#price"
                      aria-expanded="true" aria-controls="price">

                      {{ $keywords['Price'] ?? __('Price') }}
                    </button>
                  </h3>
                  <div id="price" class="collapse show">
                    <div class="price-item">
                      <div id="priceSlider"></div>
                      <div class="price-value">
                        <span>{{ $keywords['Price'] ?? __('Price') . ':' }} <span id="filter-price-range"></span></span>
                      </div>
                    </div>
                  </div>
                </div>

                <div id="on_sale_div">
                  <div class="widget widget-color mb-40">
                    <h3 class="title">
                      <button class="accordion-button" type="button" data-bs-toggle="collapse"
                        data-bs-target="#on_sale-filter" aria-expanded="true" aria-controls="on_sale-filter">
                        {{ $keywords['Offer_Status'] ?? __('Offer Status') }}
                      </button>
                    </h3>
                    <div id="on_sale-filter" class="collapse show">
                      <ul class="list-group custom-radio">
                        <li>
                          <input class="input-radio product_on_sale" type="radio" name="on_sale" id="all_sale"
                            value="" checked>
                          <label class="form-radio-label" for="all_sale">
                            {{ $keywords['All_off_sale_on_sale'] ?? __('All (Off Sale + On Sale)') }}
                            <span class="qty"></span>
                          </label>
                        </li>
                        <li>
                          <input class="input-radio product_on_sale" type="radio" name="on_sale" id="on_sale"
                            value="on_sale">
                          <label class="form-radio-label" for="on_sale">
                            {{ $keywords['On_Sale'] ?? __('On Sale') }}
                            <span class="qty"></span>
                          </label>
                        </li>
                        <li>
                          <input class="input-radio product_on_sale" type="radio" name="on_sale" id="flash_sale"
                            value="flash_sale" @checked(request()->input('on_sale') == 'flash_sale')>
                          <label class="form-radio-label" for="flash_sale">
                            {{ $keywords['flash_sale'] ?? __('Flash Sale') }}
                            <span class="qty"></span>
                          </label>
                        </li>
                      </ul>
                    </div>
                  </div>
                </div>

                <div id="rating_div">
                  <div class="widget widget-color">
                    <h3 class="title">
                      <button class="accordion-button" type="button" data-bs-toggle="collapse"
                        data-bs-target="#ratings" aria-expanded="true" aria-controls="ratings">
                        {{ $keywords['Ratings'] ?? __('Ratings') }}
                      </button>
                    </h3>
                    <div id="ratings" class="collapse show">
                      <ul class="list-group custom-radio">
                        <li>
                          <input class="input-radio produt_ratings" type="radio" name="ratings" id="all_ratings"
                            value="" checked>
                          <label class="form-radio-label" for="all_ratings">
                            {{ $keywords['All'] ?? __('All') }}
                            <span class="qty"></span>
                          </label>
                        </li>

                        <li>
                          <input class="input-radio produt_ratings" type="radio" name="ratings"
                            id="five_star_ratings" value="5">
                          <label class="form-radio-label" for="five_star_ratings">
                            <span class="ms-1">
                              <i class="fas fa-star"></i>
                              <i class="fas fa-star"></i>
                              <i class="fas fa-star"></i>
                              <i class="fas fa-star"></i>
                              <i class="fas fa-star"></i>
                            </span>
                            <span class="qty"></span>
                          </label>
                        </li>
                        <li>
                          <input class="input-radio produt_ratings" type="radio" name="ratings"
                            id="four_star_ratings" value="4">
                          <label class="form-radio-label" for="four_star_ratings">
                            <span class="ms-1">
                              <i class="fas fa-star"></i>
                              <i class="fas fa-star"></i>
                              <i class="fas fa-star"></i>
                              <i class="fas fa-star"></i>
                            </span>
                            <span class="qty">{{ $keywords['And Up'] ?? __('And Up') }}</span>
                          </label>
                        </li>
                        <li>
                          <input class="input-radio produt_ratings" type="radio" name="ratings"
                            id="three_star_ratings" value="3">
                          <label class="form-radio-label" for="three_star_ratings">
                            <span class="ms-1">
                              <i class="fas fa-star"></i>
                              <i class="fas fa-star"></i>
                              <i class="fas fa-star"></i>
                            </span>
                            <span class="qty">{{ $keywords['And Up'] ?? __('And Up') }}</span>
                          </label>
                        </li>
                        <li>
                          <input class="input-radio produt_ratings" type="radio" name="ratings"
                            id="two_star_ratings" value="2">
                          <label class="form-radio-label" for="two_star_ratings">
                            <span class="ms-1">
                              <i class="fas fa-star"></i>
                              <i class="fas fa-star"></i>
                            </span>
                            <span class="qty">{{ $keywords['And Up'] ?? __('And Up') }}</span>
                          </label>
                        </li>
                        <li>
                          <input class="input-radio produt_ratings" type="radio" name="ratings"
                            id="one_star_ratings" value="1">
                          <label class="form-radio-label" for="one_star_ratings">
                            <span class="ms-1">
                              <i class="fas fa-star"></i>
                            </span>
                            <span class="qty">{{ $keywords['And Up'] ?? __('And Up') }}</span>
                          </label>
                        </li>
                      </ul>
                    </div>
                  </div>
                </div>

              </aside>
            </div>
          </div>
        </div>


        <div class="col-lg-8 col-xl-9">

          <div class="product-sort-area mb-30">

            <ul class="product-sort-list">
              <li class="item">
                <div class="sort-item">
                  <input class="form-control serch-product" type="text" id="search-input"
                    placeholder="{{ $keywords['Search_Product'] ?? __('Search Product') }}"
                    value="{{ !empty(request()->input('keyword')) ? request()->input('keyword') : '' }}">
                </div>
              </li>
              <li class="item">
                <div class="sort-item">
                  <select name="type" id="sort-type">
                    <option selected disabled>{{ $keywords['Sort By'] ?? __('Sort By') }}</option>
                    <option {{ request()->input('sort') == 'new' ? 'selected' : '' }} value="new">
                      {{ $keywords['Newest'] ?? __('Newest') }}
                    </option>
                    <option {{ request()->input('sort') == 'old' ? 'selected' : '' }} value="old">
                      {{ $keywords['Oldest'] ?? __('Oldest') }}
                    </option>
                    <option {{ request()->input('sort') == 'ascending' ? 'selected' : '' }} value="ascending">
                      {{ $keywords['Price'] . ' :' ?? __('Price') . ' :' }}
                      {{ $keywords['Low_to_High'] ?? __('Low to High') }}
                    </option>
                    <option {{ request()->input('sort') == 'descending' ? 'selected' : '' }} value="descending">
                      {{ $keywords['Price'] . ' : ' ?? __('Price') . ':' }}
                      {{ $keywords['High to Low'] ?? __('High to Low') }}
                    </option>
                  </select>
                </div>
              </li>
            </ul>

            <div class="view-and-filter">
              <button class="btn btn-sm btn-outline icon-end radius-sm product_filter_btn" type="button"
                data-bs-toggle="offcanvas" data-bs-target="#widgetOffcanvas" aria-controls="widgetOffcanvas">
                {{ $keywords['Filters'] ?? __('Filters') }} <i class="fal fa-filter"></i></button>
              <div class="view">
                <li class="item"><a href=""
                    class="btn-icon {{ Session::get('view_type') == 'grid' ? 'active' : '' }}{{ !Session::has('view_type') ? 'active' : '' }} view-type"
                    data-view-type="grid"><i class="fas fa-th"></i></a>
                </li>
                <li class="item"><a href="{{ route('front.user.shop.shop_type', ['type' => 'list', getParam()]) }}"
                    class="btn-icon {{ Session::get('view_type') == 'list' ? 'active' : '' }}  view-type"
                    data-view-type="list"><i class="fas fa-list"></i></a>
                </li>
              </div>
            </div>

          </div>
          <div class="row" id="show-products">
            @if (Session::get('view_type') == 'list')
              @include('user-front.shop-list')
            @else
              @include('user-front.shop-grid')
            @endif
          </div>
          @include('user-front.skeleton')
        </div>
      </div>
    </div>
  </div>
  <!-- Shop End -->





  <form id="filtersForm" class="d-none" action="{{ route('front.user.shop.search', getParam()) }}" method="GET">

    <input type="hidden" id="category" name="category"
      value="{{ !empty(request()->input('category')) ? request()->input('category') : '' }}">
    <input type="hidden" id="subcategory" name="subcategory"
      value="{{ !empty(request()->input('subcategory')) ? request()->input('subcategory') : '' }}">

    <input type="hidden" id="min-id" name="min"
      value="{{ !empty(request()->input('min')) ? request()->input('min') : '' }}">

    <input type="hidden" id="max-id" name="max"
      value="{{ !empty(request()->input('max')) ? request()->input('max') : '' }}">

    <input type="hidden" id="keyword-id" name="keyword"
      value="{{ !empty(request()->input('keyword')) ? request()->input('keyword') : '' }}">

    <input type="hidden" id="sort-id" name="sort"
      value="{{ !empty(request()->input('sort')) ? request()->input('sort') : '' }}">

    <input type="hidden" id="on-sale-id" name="on_sale"
      value="{{ !empty(request()->input('on_sale')) ? request()->input('on_sale') : '' }}">

    <input type="hidden" id="view-type" name="view_type" value="{{ Session::get('view-type') }}">
    <input type="hidden" id="selected-variants" name="variants" value="">
    <input type="hidden" id="selected-ratings" name="ratings" value="">


    @if ($selected_category)
      @foreach ($selected_category->variations as $variation)
        @php
          $option_name = json_decode($variation->option_name);
          $option_price = json_decode($variation->option_price);
        @endphp
        @if (!empty(request()->input('variations')))
          @foreach ($option_name as $key => $single_option)
            @if (in_array($single_option, request()->input('variations')))
              <input type="hidden" data-type="variation" data-v_name="{{ $variation->variant_name }}"
                name="variations[]" value="{{ $single_option }}">
            @endif
          @endforeach
        @endif
      @endforeach
    @endif

    @if ($selected_subcategory)
      @foreach ($selected_subcategory->variations as $variation)
        @php
          $option_name = json_decode($variation->option_name);
          $option_price = json_decode($variation->option_price);
        @endphp
        @if (!empty(request()->input('variations')))
          @foreach ($option_name as $key => $single_option)
            @if (in_array($single_option, request()->input('variations')))
              <input type="hidden" data-type="variation" data-v_name="{{ $variation->variant_name }}"
                name="variations[]" value="{{ $single_option }}">
            @endif
          @endforeach
        @endif
      @endforeach
    @endif

    <input type="hidden" name="page" id="page">
    <button type="submit" id="submitBtn"></button>
  </form>

  {{-- Variation Modal Starts --}}
  @includeIf('user-front.partials.variation-modal')

  <!-- Quick View Modal Start -->
  <div class="modal custom-modal quick-view-modal fade" id="quickViewModal"
    tabindex="-1"aria-labelledby="quickViewModal">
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

  <div class="mobile-menu-overlay"></div>
  <!-- Responsive Mobile Menu -->
  <div class="mobile-menu">
    <div class="mobile-menu-wrapper">
      <div class="mobile-menu-top">

        <div class="logo">
          <!-- logo -->
          <a href="{{ route('front.user.detail.view', getParam()) }}" class="logo">
            <img class="lazyload" src="{{ asset('assets/front/images/placeholder.png') }}"
              data-src="{{ !empty(@$userBs->mobile_logo) ? asset('assets/front/img/user/' . @$userBs->mobile_logo) : (!empty(@$userBs->logo) ? asset('assets/front/img/user/' . @$userBs->logo) : asset('assets/front/img/logo.png')) }}" alt="logo">
          </a>
        </div>
        <span class="mobile-menu-close"><i class="fal fa-times"></i></span>

      </div>
    </div>
  </div>
  <!-- Responsive Mobile Menu -->


  <!-- Responsive Bottom Toolbar -->
  <div class="mobile-bottom-toolbar d-block d-lg-none">
    <div class="container">
      <nav class="toolbar" id="nav">
        <ul class="toolbar-nav">
          <li class="tolbar-item">
            <a class="{{ request()->routeIs('front.user.detail.view') ? 'active' : '' }}" href="{{ route('front.user.detail.view', getParam()) }}" target="_self">
              <i class="fal fa-home"></i>
              <span>{{ $keywords['Home'] ?? __('Home') }}</span>
            </a>
          </li>
          <li class="tolbar-item">
            <a class="{{ request()->routeIs('front.user.shop') ? 'active' : '' }}" href="{{ route('front.user.shop', getParam()) }}" target="_self">
              <i class="fal fa-shopping-cart"></i>
              <span>{{ $keywords['Shop'] ?? __('Shop') }}</span>
            </a>
          </li>
          <li class="tolbar-item">
            <a href="{{ route('front.user.cart', getParam()) }}" class="cart-sidebar-toggle" target="_self">
              <i class="fal fa-shopping-bag"></i>
              {{ $keywords['Cart'] ?? __('Cart') }}
              <span class="badge cart-dropdown-count">0</span>
            </a>
          </li>
          <li class="tolbar-item">
            <a href="{{ route('customer.wishlist', getParam()) }}" target="_self">
              <i class="fal fa-heart"></i>
              <span>{{ $keywords['Wishlist'] ?? __('Wishlist') }}</span>
              <span class="badge wishlist-count">0</span>
            </a>
          </li>
          <li class="tolbar-item">
            <a href="{{ route('customer.dashboard', getParam()) }}" target="_self">
              <i class="fal fa-user"></i>
              <span>{{ $keywords['Account'] ?? __('Account') }}</span>
            </a>
          </li>
        </ul>
      </nav>
    </div>
  </div>
@endsection

@section('scripts')
  <script>
    "use strict";
    let variation_search_url = "{{ route('front.user.shop.get_variation', getParam()) }}";
    let symbol = "{{ $symbol }}";
    let min_price = {!! !is_null(currency_converter($minPrice)) ? htmlspecialchars(currency_converter($minPrice)) : 0 !!};
    let max_price = {!! !is_null(currency_converter($maxPrice)) ? htmlspecialchars(currency_converter($maxPrice)) : 0 !!};
    let curr_min = {!! (!empty(request()->input('min'))
            ? htmlspecialchars(request()->input('min'))
            : !is_null(currency_converter($minPrice)))
        ? htmlspecialchars(currency_converter($minPrice))
        : 0 !!};
    let curr_max = {!! (!empty(request()->input('max'))
            ? htmlspecialchars(request()->input('max'))
            : !is_null(currency_converter($maxPrice)))
        ? htmlspecialchars(currency_converter($maxPrice))
        : 0 !!};
  </script>

  <script src="{{ asset('assets/user-front/js/product-search.js') }}"></script>
  <script>
    $(document).ready(function() {
      // Sync active state on horizontal pills click
      $('body').on('click', '.shop-category-pills .pill-item', function() {
        $('.shop-category-pills .pill-item').removeClass('active');
        $(this).addClass('active');
      });
      
      // Sync active state on sidebar categories click
      $('body').on('click', '#categories .category', function() {
        var slug = $(this).data('slug');
        $('.shop-category-pills .pill-item').removeClass('active');
        if (slug) {
          $('.shop-category-pills .pill-item[data-slug="' + slug + '"]').addClass('active');
        } else {
          $('.shop-category-pills .pill-item[data-category-slug-="all"]').addClass('active');
        }
      });

      // Category pills: arrow navigation, mouse drag & mousewheel horizontal scroll
      var pillsContainer = document.querySelector('.shop-category-pills');
      var prevBtn = document.querySelector('.shop-cat-prev');
      var nextBtn = document.querySelector('.shop-cat-next');

      if (pillsContainer) {
        var updateArrowStates = function() {
          if (!prevBtn || !nextBtn) return;
          var maxScroll = Math.max(0, pillsContainer.scrollWidth - pillsContainer.clientWidth);
          prevBtn.classList.toggle('is-disabled', pillsContainer.scrollLeft <= 2);
          nextBtn.classList.toggle('is-disabled', maxScroll <= 2 || pillsContainer.scrollLeft >= maxScroll - 2);
        };

        if (prevBtn) {
          prevBtn.addEventListener('click', function() {
            pillsContainer.scrollBy({ left: -240, behavior: 'smooth' });
          });
        }
        if (nextBtn) {
          nextBtn.addEventListener('click', function() {
            pillsContainer.scrollBy({ left: 240, behavior: 'smooth' });
          });
        }

        pillsContainer.addEventListener('scroll', updateArrowStates, { passive: true });
        window.addEventListener('resize', updateArrowStates);
        setTimeout(updateArrowStates, 100);

        // Strictly start category slider from the Home nav link position above on desktop/1600px+
        var alignShopSliderToNavLink = function() {
          var headingCol = document.querySelector('.shop-breadcrumb-heading-col');
          var sliderCol = document.querySelector('.shop-breadcrumb-slider-col');
          if (!headingCol || !sliderCol) return;

          if (window.innerWidth < 992) {
            headingCol.style.flex = '';
            headingCol.style.maxWidth = '';
            sliderCol.style.flex = '';
            sliderCol.style.maxWidth = '';
            sliderCol.style.minWidth = '';
            updateArrowStates();
            return;
          }

          var row = headingCol.parentElement;
          if (!row) return;
          var rowRect = row.getBoundingClientRect();
          if (rowRect.width <= 0) return;

          var isRtl = document.documentElement.getAttribute('dir') === 'rtl' || document.body.classList.contains('rtl');

          // For Ecom Grocery (grocery2) only: start the category slider directly below the header search input placeholder
          if (document.body.classList.contains('theme-grocery2')) {
            var g2SearchInput = document.querySelector('header .grocery2-search-input-wrapper input[name="keyword"], header .grocery2-search-input-wrapper input, header .grocery2-search-input-wrapper');
            if (g2SearchInput) {
              var inputRect = g2SearchInput.getBoundingClientRect();
              if (inputRect.width > 0 && inputRect.height > 0) {
                var inputStyle = window.getComputedStyle(g2SearchInput);
                var inputPad = isRtl ? (parseFloat(inputStyle.paddingRight) || 0) : (parseFloat(inputStyle.paddingLeft) || 0);
                var targetStart = isRtl ? (inputRect.right - inputPad) : (inputRect.left + inputPad);
                var g2ColStyle = window.getComputedStyle(sliderCol);
                var g2Pad = isRtl ? (parseFloat(g2ColStyle.paddingRight) || 12) : (parseFloat(g2ColStyle.paddingLeft) || 12);
                var g2RawOffset = isRtl ? (rowRect.right - targetStart - g2Pad) : (targetStart - rowRect.left - g2Pad);
                var g2MinWidth = 130;
                var g2MaxWidth = Math.max(g2MinWidth, Math.round(rowRect.width * 0.45));
                var g2HeadingWidth = Math.max(g2MinWidth, Math.min(Math.round(g2RawOffset), g2MaxWidth));

                headingCol.style.flex = '0 0 ' + g2HeadingWidth + 'px';
                headingCol.style.maxWidth = g2HeadingWidth + 'px';
                sliderCol.style.flex = '1 1 0%';
                sliderCol.style.maxWidth = 'none';
                sliderCol.style.minWidth = '0';
                updateArrowStates();
                return;
              }
            }
          }

          var homeUrl = @json(rtrim(route('front.user.detail.view', getParam()), '/'));
          var homeLabel = @json(strtolower(trim($keywords['Home'] ?? 'Home')));
          var targetNav = null;

          var candidateSelectors = [
            'header nav.mobile-nav ul > li > a',
            'header nav.menu ul > li > a',
            'header .grocery2-nav-link'
          ];
          var allNavLinks = document.querySelectorAll(candidateSelectors.join(', '));

          // 1st priority: explicit Home nav link by URL or text
          for (var i = 0; i < allNavLinks.length; i++) {
            var link = allNavLinks[i];
            if (link.closest('.brand-logo, .category-dropdown, .header-top')) continue;
            var r = link.getBoundingClientRect();
            if (r.width <= 0 || r.height <= 0 || r.left < rowRect.left || r.right > rowRect.right) continue;
            var hrefClean = (link.getAttribute('href') || '').split('?')[0].replace(/\/+$/, '');
            var txtClean = (link.textContent || '').trim().toLowerCase();
            if (hrefClean === homeUrl || txtClean === homeLabel || txtClean === 'home') {
              targetNav = link;
              break;
            }
          }

          // Fallback: first visible top-level menu link
          if (!targetNav) {
            var firstLinks = document.querySelectorAll('header nav.mobile-nav ul > li:first-child > a, header .grocery2-nav-item:first-child > a, header nav.menu > ul > li:first-child > a');
            for (var j = 0; j < firstLinks.length; j++) {
              if (firstLinks[j].closest('.brand-logo, .category-dropdown, .header-top')) continue;
              var fr = firstLinks[j].getBoundingClientRect();
              if (fr.width > 0 && fr.height > 0 && fr.left >= rowRect.left && fr.right <= rowRect.right) {
                targetNav = firstLinks[j];
                break;
              }
            }
          }

          if (targetNav) {
            var navRect = targetNav.getBoundingClientRect();
            var colStyle = window.getComputedStyle(sliderCol);
            var pad = isRtl ? (parseFloat(colStyle.paddingRight) || 12) : (parseFloat(colStyle.paddingLeft) || 12);
            var rawOffset = isRtl ? (rowRect.right - navRect.right - pad) : (navRect.left - rowRect.left - pad);
            var minHeadingWidth = 130;
            var maxHeadingWidth = Math.max(minHeadingWidth, Math.round(rowRect.width * 0.45));
            var headingWidth = Math.max(minHeadingWidth, Math.min(Math.round(rawOffset), maxHeadingWidth));

            headingCol.style.flex = '0 0 ' + headingWidth + 'px';
            headingCol.style.maxWidth = headingWidth + 'px';
            sliderCol.style.flex = '1 1 0%';
            sliderCol.style.maxWidth = 'none';
            sliderCol.style.minWidth = '0';
          }
          updateArrowStates();
        };

        alignShopSliderToNavLink();
        window.addEventListener('resize', alignShopSliderToNavLink);
        window.addEventListener('load', alignShopSliderToNavLink);
        setTimeout(alignShopSliderToNavLink, 150);

        // Mousewheel vertical-to-horizontal scroll
        pillsContainer.addEventListener('wheel', function(e) {
          if (e.deltaY !== 0) {
            e.preventDefault();
            pillsContainer.scrollLeft += e.deltaY;
          }
        }, { passive: false });

        // Mouse cursor drag-to-scroll
        var isMouseDown = false;
        var hasDragged = false;
        var dragStartX = 0;
        var scrollStartLeft = 0;

        pillsContainer.addEventListener('mousedown', function(e) {
          if (e.button !== 0) return;
          isMouseDown = true;
          hasDragged = false;
          dragStartX = e.pageX - pillsContainer.offsetLeft;
          scrollStartLeft = pillsContainer.scrollLeft;
          pillsContainer.classList.add('is-dragging');
        });

        window.addEventListener('mousemove', function(e) {
          if (!isMouseDown) return;
          var x = e.pageX - pillsContainer.offsetLeft;
          var walk = x - dragStartX;
          if (Math.abs(walk) > 5) {
            hasDragged = true;
          }
          pillsContainer.scrollLeft = scrollStartLeft - walk;
        });

        var stopDragging = function() {
          if (!isMouseDown) return;
          isMouseDown = false;
          pillsContainer.classList.remove('is-dragging');
          if (hasDragged) {
            setTimeout(function() {
              hasDragged = false;
            }, 50);
          }
        };

        window.addEventListener('mouseup', stopDragging);
        pillsContainer.addEventListener('mouseleave', function(e) {
          if (isMouseDown && (!e.relatedTarget || !pillsContainer.contains(e.relatedTarget))) {
            // Keep dragging smoothly until mouseup on window
          }
        });

        pillsContainer.addEventListener('click', function(e) {
          if (hasDragged) {
            e.preventDefault();
            e.stopPropagation();
          }
        }, true);
      }

      // Auto smooth scroll to products list when redirected from category click
      const urlParams = new URLSearchParams(window.location.search);
      if (urlParams.has('category') || window.location.hash === '#show-products') {
        setTimeout(function() {
          var target = $('#show-products');
          if (target.length) {
            $('html, body').animate({
              scrollTop: target.offset().top - 120
            }, 800);
          }
        }, 300);
      }
    });
  </script>

@endsection
