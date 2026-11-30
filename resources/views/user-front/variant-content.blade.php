@php
  $resolved_variations = getProductVariantGroups($item_id, $language_id ?? null);
@endphp
@foreach ($resolved_variations as $group)
  @php
    $product_variation = $group['variation'];
    $variantName = $group['label'];
    $isColor = $group['is_color'];
    $displayHeading = ucfirst($variantName);
    if (!str_starts_with(strtolower($displayHeading), 'select')) {
        $displayHeading = __('Select') . ' ' . $displayHeading;
    }
  @endphp
  <div class="col-12 mb-3 variation-group-col">
    <h4 class="mb-2 color-primary" style="font-weight: 700; font-size: 15px; color: #1e293b;">{{ $displayHeading }}:</h4>
    <div class="d-flex flex-wrap align-items-center gap-2 py-1">
      @foreach ($group['options'] as $optItem)
        @php
          $variant_content_option = $optItem['option'];
          $opt_name = $optItem['label'];
          $colorHex = $optItem['color_hex'];
          $sup_option_content = make_input_name($opt_name);
          $id_name = make_input_name($opt_name);
          $main_id = $sup_option_content . '_' . $id_name . '_' . $variant_content_option->id;
        @endphp
        <div class="variant-item-wrap">
          <input class="voptions custom-variant-radio" data-option_id="{{ $variant_content_option->id }}"
            data-variation_id="{{ $product_variation->id }}" data-option="{{ $variantName }}"
            data-name="{{ $opt_name }}"
            data-price="{{ currency_converter($variant_content_option->price) }}"
            data-stock="{{ $variant_content_option->stock }}" type="radio"
            name="{{ make_input_name($variantName) }}[]" value=""
            id="voptions_{{ $main_id }}">
          @if ($isColor && $colorHex)
            <label class="variant-color-swatch" for="voptions_{{ $main_id }}" title="{{ $opt_name }}" data-bs-toggle="tooltip">
              <span class="color-circle" style="background-color: {{ $colorHex }};"></span>
            </label>
          @else
            <label class="variant-pill-btn" for="voptions_{{ $main_id }}">
              <span class="variant-text">{{ $opt_name }}</span>
            </label>
          @endif
        </div>
      @endforeach
    </div>
  </div>
@endforeach
@if (empty($resolved_variations))
  <h4 class="text-center">{{ $keywords['No Variation Found'] ?? __('No Variation Found') }}</h4>
@endif
