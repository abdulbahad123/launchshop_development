<div class="cart-header d-flex justify-content-between align-items-center mb-3">
  <h3 class="m-0" style="font-family: 'Jost', sans-serif; font-size: 18px; font-weight: 700; text-transform: uppercase;">{{ $keywords['Shopping Cart'] ?? __('Shopping Cart') }}</h3>
  <a href="javascript:void(0)" class="close-cart-sidebar" style="font-size: 20px; color: #111;"><i class="fal fa-times"></i></a>
</div>

@if (!empty(Session::get('cart_' . $user->username)))
  <ul class="cart-dropdown-list">
    @php
      $cart = Session::get('cart_' . $user->username);
      $user_id = getUser()->id;
      if (!is_null($cart) && is_array($cart)) {
          $cart = array_filter($cart, function ($item) use ($user_id) {
              return $item['user_id'] == $user_id;
          });
      }
    @endphp
    @foreach ($cart as $key => $item)
      @php
        $id = $item['id'];
        $product = App\Models\User\UserItem::where('id', $item['id'])->first();
        if ($product) {
            $content = $product
                ->itemContents()
                ->where('language_id', $userCurrentLang->id)
                ->select('title', 'slug')
                ->first();
        }
      @endphp
      @if ($product)
        <li class="cart-dropdown-list-item">
          <div class="cart-img radius-md">
            <a target="_blank"
              href="{{ route('front.user.productDetails', [getParam(), 'slug' => $content->slug]) }}"><img
                class="lazyload" alt="Nest" src="{{ asset('assets/front/images/placeholder.png') }}"
                data-src="{{ asset('assets/front/img/user/items/thumbnail/' . $product->thumbnail) }}"></a>
          </div>
          <div class="cart-title">
            <h5 class="lc-1 product-title mb-1"><a target="_blank"
                href="{{ route('front.user.productDetails', [getParam(), 'slug' => $content->slug]) }}">{{ convertUtf8($content->title) }}</a>
            </h5>
            @php
              $displayItemPrice = $item['product_price'];
              if (!empty($item['variations'])) {
                  $varTotal = collect($item['variations'])->sum('price');
                  if ($varTotal > 0) {
                      $displayItemPrice = $varTotal;
                  }
              }
            @endphp
            <span class="mb-1 d-inline-block">
              <span class="fw-medium me-1">{{ $keywords['Price'] ?? __('Price') }}:</span>
              <span class="m-0 fw-bold">
                {{ symbolPrice($userCurrentCurr->symbol_position, $userCurrentCurr->symbol, $displayItemPrice) }}
              </span>
            </span>
            <br>
            <span class="mb-1 d-inline-block">
              <span class="fw-medium me-1">{{ $keywords['Quantity'] ?? __('Quantity') }}:</span>
              <span class="m-0">
                {{ $item['qty'] }}
              </span>
            </span>

            @if (!empty($item['variations']))
              @php
                $variationParts = [];
                foreach ($item['variations'] as $k => $itm) {
                    $pvModel = !empty($itm['variation_id']) ? App\Models\User\ProductVariation::find($itm['variation_id']) : null;
                    $variation_name = $pvModel ? resolveProductVariationLabel($pvModel, $userCurrentLang->id ?? null) : (is_string($k) ? $k : '');

                    $pvoModel = !empty($itm['option_id']) ? App\Models\User\ProductVariantOption::find($itm['option_id']) : null;
                    $optData = $pvoModel ? resolveProductVariantOptionData($pvoModel, $userCurrentLang->id ?? null, $pvModel->user_id ?? null) : null;
                    $vOptionName = $optData ? $optData['label'] : ($itm['name'] ?? '');

                    if ($variation_name && $vOptionName) {
                        $variationParts[] = '<span class="text-secondary fw-semibold">' . e($variation_name) . ':</span> <span class="text-dark fw-bold">' . e($vOptionName) . '</span>';
                    } elseif ($vOptionName) {
                        $variationParts[] = '<span class="text-dark fw-bold">' . e($vOptionName) . '</span>';
                    }
                }
              @endphp
              @if (!empty($variationParts))
                <div class="variation-summary mb-1 text-muted" style="font-size: 12px; line-height: 1.3;">
                  {!! implode(' <span class="mx-1 text-muted">|</span> ', $variationParts) !!}
                </div>
              @endif
            @endif


          </div>
          <div class="cart-delete">
            <span class="fas fa-times cursor-pointer item-remove btn-remove btn-icon" rel="{{ $id }}"
              data-href="{{ route('front.cart.item.remove', ['uid' => $key, getParam()]) }}"></span>
          </div>
        </li>
      @endif
    @endforeach
  </ul>
  <div class="cart-footer">
    <div class="cart-total">
      <h4>{{ $keywords['Total'] ?? __('Total') }}</h4>
      <h4><span class="color-primary">
          {{ symbolPrice($userCurrentCurr->symbol_position, $userCurrentCurr->symbol, cartTotal()) }}
        </span></h4>
    </div>
    <div class="cart-button">
      <a href="{{ route('front.user.cart', getParam()) }}" class="btn btn-md btn-primary radius-sm"
        title="{{ $keywords['View_cart'] ?? __('View cart') }}">{{ $keywords['View_cart'] ?? __('View cart') }}</a>

      <a href="{{ route('front.user.checkout', getParam()) }}" class="btn btn-md btn-outline radius-sm"
        title="{{ $keywords['Checkout'] ?? __('Checkout') }}">{{ $keywords['Checkout'] ?? __('Checkout') }}</a>
    </div>
  </div>
@else
  <h4 class="text-center">{{ $keywords['Your Cart is Empty'] ?? __('Your Cart is Empty') }}</h4>
@endif
