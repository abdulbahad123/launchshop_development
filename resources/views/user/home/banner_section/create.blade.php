<div class="modal fade" id="createModal" tabindex="-1" role="dialog" aria-labelledby="exampleModalCenterTitle"
  aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-lg" role="document">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="exampleModalLongTitle">{{ __('Add Banner') }}</h5>
        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
          <span aria-hidden="true">&times;</span>
        </button>
      </div>

      <div class="modal-body">
        <form id="ajaxForm" class="modal-form" action="{{ route('user.home_page.banner_section.store_banner') }}"
          method="POST" enctype="multipart/form-data">
          @csrf
          <div class="row">
            <div class="col-md-6">
              <div class="form-group">
                <label for="">{{ __('Language') }} <span class="text-danger">**</span></label>
                <select id="language" name="user_language_id" class="form-control lang-select-locked" tabindex="-1" aria-readonly="true">
                  @foreach ($userLanguages as $lang)
                    <option value="{{ $lang->id }}" data-code="{{ $lang->code }}" {{ ($lang->is_default == 1 || $lang->code == 'en' || $loop->first) ? 'selected' : '' }}>{{ $lang->name }}</option>
                  @endforeach
                </select>
                <p id="erruser_language_id" class="mb-0 text-danger em"></p>
              </div>
            </div>

            <div class="col-md-6">
              <div class="form-group">
                <label for="">{{ __("Banner's Position") }} <span class="text-danger">**</span></label>
                <select class="form-control banner_position" name="position">
                  @php
                    $allow_right = ['kids', 'pet', 'skinflow', 'jewellery', 'manti', 'grocery2'];
                  @endphp
                  @if (in_array($userBs->theme, $allow_right))
                    <option value='right'>{{ $userBs->theme == 'grocery2' ? __('Top Right (Side Promo)') : __('Right') }} </option>
                  @endif
                  @if ($userBs->theme === 'vegetables')
                    <option value='right'>{{ __('Top Right') }} </option>
                  @endif
                  @if ($userBs->theme == 'electronics')
                    <option value='top_right'>{{ __('Top Right') }} </option>
                  @endif
                  @if ($userBs->theme == 'furniture')
                    <option value='top_middle'>{{ __('Top Middle') }} </option>
                  @endif
                  @if ($userBs->theme === 'kids')
                    <option value='middle_right'>{{ __('Middle Right') }} </option>
                  @endif
                  @php
                    $allow_left = ['kids', 'electronics', 'pet', 'skinflow', 'jewellery', 'grocery2'];
                  @endphp
                  @if (in_array($userBs->theme, $allow_left))
                    <option value='left'>{{ $userBs->theme == 'grocery2' ? __('Left / Vertical Promo') : __('Left') }} </option>
                  @endif
                  <option value='middle'>{{ $userBs->theme == 'grocery2' ? __('Middle (4 Column Cards)') : ($userBs->theme == 'fashion' ? __('Middle (6 Collection Tiles)') : __('Middle')) }}
                  </option>
                  @if ($userBs->theme === 'fashion')
                    <option value='below_category'>{{ __('Below Category Banner (Wide)') }}</option>
                  @endif
                  @if ($userBs->theme === 'electronics' || $userBs->theme === 'vegetables' || $userBs->theme === 'vegetables')
                    <option value='bottom_left'>{{ __('Bottom Left') }}</option>
                  @endif
                  @if ($userBs->theme === 'furniture')
                    <option value='bottom_middle'>{{ __('Bottom Middle') }} </option>
                  @endif
                </select>
                @if ($userBs->theme === 'fashion')
                  <small class="form-text text-info mt-1">{{ __('Choose "Middle (6 Collection Tiles)" for the 6 top tiles strip, or "Below Category Banner (Wide)" for the full-width banner below Categories.') }}</small>
                @endif
                <p id="errbanner_position" class="mt-2 mb-0 text-danger em"></p>
              </div>
            </div>

            <div class="col-md-12">
              <div class="form-group">
                <div class="col-12 mb-2 pl-0">
                  <label for="image">{{ __('Image') }} <span class="text-danger">**</span></label>
                </div>
                <p class="recommended-size-highlight note-text {{ !in_array($userBs->theme, ['kids', 'electronics', 'fashion', 'furniture', 'vegetables', 'manti']) ? 'd-none' : '' }}">
                  <i class="fas fa-info-circle"></i>
                  @if ($userBs->theme === 'kids')
                    {{ __('Recommended Image size : 860X1150') }}
                  @elseif ($userBs->theme === 'electronics')
                    {{ __('Recommended Image size : 445X195') }}
                  @elseif($userBs->theme === 'fashion')
                    {{ __('Recommended Image size : 400X400') }}
                  @elseif($userBs->theme === 'furniture')
                    {{ __('Recommended Image size : 700X280') }}
                  @elseif($userBs->theme === 'vegetables')
                    {{ __('Recommended Image size : 500X265') }}
                  @elseif($userBs->theme === 'manti')
                    {{ __('Recommended Image size : 625X570') }}
                  @endif
                </p>
                <div class="col-md-12 showImage mb-3 pl-0  pr-0">
                  <img src="{{ asset('assets/admin/img/noimage.jpg') }}" alt="..." class="img-thumbnail"
                    id="banner_img_preview">
                </div><br>
                <input type="hidden" name="ai_generated_banner_img" id="ai_generated_banner_img">
                <div class="d-flex align-items-center flex-wrap" style="gap:10px;">
                  <div role="button" class="btn btn-primary btn-sm upload-btn" id="image">
                    {{ __('Choose Image') }}
                    <input type="file" class="img-input" name="banner_img">
                  </div>
                  <button type="button" class="btn btn-info btn-sm" data-ai-image-open
                    data-endpoint="{{ route('user.ai.generate.category.image') }}" data-target="#banner_img_preview"
                    data-hidden="#ai_generated_banner_img" data-confirm-text="{{ __('Generate Image') }}">
                    <i class="fas fa-magic mr-1"></i> {{ __('Generate Image') }}
                  </button>
                </div>
                <p id="errbanner_img" class="mb-0 text-danger em"></p>
              </div>
            </div>

            <div class="col-md-6">
              <div class="form-group">
                <label class="d-flex align-items-center justify-content-between">
                  <span>{{ __("Banner's Title") }}</span>
                  <button type="button" class="btn btn-sm btn-primary ai-field-btn" data-field="title"
                    data-lang="" data-title="{{ __("Banner's Title") }}">
                    <i class="fas fa-magic"></i> {{ __('Generate') }}
                  </button>
                </label>
                <input type="text" class="form-control" name="title" placeholder="{{ __('Enter Banner Title') }}">
                <p id="errbanner_title" class="mt-2 mb-0 text-danger em"></p>
              </div>
            </div>


            <div class="col-md-6 subtitle">
              <div class="form-group">
                <label class="d-flex align-items-center justify-content-between">
                  <span>{{ __("Banner's Subtitle") }}</span>
                  <button type="button" class="btn btn-sm btn-primary ai-field-btn" data-field="subtitle"
                    data-lang="" data-title="{{ __("Banner's Subtitle") }}">
                    <i class="fas fa-magic"></i> {{ __('Generate') }}
                  </button>
                </label>
                <input type="text" class="form-control" name="subtitle"
                  placeholder="{{ __('Enter Banner Subtitle') }}">
                <p id="errbanner_subtitle" class="mt-2 mb-0 text-danger em"></p>
              </div>
            </div>


            @if ($userBs->theme == 'manti')
              <div class="col-md-6">
                <div class="form-group">
                  <label class="d-flex align-items-center justify-content-between">
                    <span>{{ __("Banner's Text") }}</span>
                    <button type="button" class="btn btn-sm btn-primary ai-field-btn" data-field="text"
                      data-lang="" data-title="{{ __("Banner's Text") }}">
                      <i class="fas fa-magic"></i> {{ __('Generate') }}
                    </button>
                  </label>
                  <input type="text" class="form-control" name="text"
                    placeholder="{{ __('Enter Banner Text') }}">
                  <p id="errbanner_text" class="mt-2 mb-0 text-danger em"></p>
                </div>
              </div>
            @endif

            <div class="col-md-6">
              <div class="form-group">
                <label for="">{{ __("Banner's Button Text") }}</label>
                <input type="text" class="form-control" name="btn_text"
                  placeholder="{{ __('Enter Button Text') }}">
                <p id="errbtn_text" class="mt-2 mb-0 text-danger em"></p>
              </div>
            </div>

            <div class="col-md-6">
              <div class="form-group">
                <label for="">{{ __("Title Font Color") }}</label>
                <input type="text" class="form-control jscolor" name="title_color" value="" placeholder="{{ __('e.g. #1a1a1a') }}">
              </div>
            </div>

            <div class="col-md-6">
              <div class="form-group">
                <label for="">{{ __("Subtitle Font Color") }}</label>
                <input type="text" class="form-control jscolor" name="subtitle_color" value="" placeholder="{{ __('e.g. #6b7280') }}">
              </div>
            </div>

            <div class="col-md-6">
              <div class="form-group">
                <label for="">{{ __("Button Background Color") }}</label>
                <input type="text" class="form-control jscolor" name="btn_bg_color" value="" placeholder="{{ __('e.g. #c5a880') }}">
              </div>
            </div>

            <div class="col-md-6">
              <div class="form-group">
                <label for="">{{ __("Button Font Color") }}</label>
                <input type="text" class="form-control jscolor" name="btn_font_color" value="" placeholder="{{ __('e.g. #ffffff') }}">
              </div>
            </div>
            <div class="col-md-6">
              <div class="form-group">
                <label for="">{{ __("Banner's URL") }} <span class="text-danger">**</span></label>
                <input type="url" class="form-control" name="banner_url"
                  placeholder="{{ __('Enter Banner URL') }}">
                <input type="hidden" class="form-control" name="language"
                  value="{{ request()->input('language') }}">
                <p id="errbanner_url" class="mt-2 mb-0 text-danger em"></p>
              </div>
            </div>
            <div class="col-md-6">
              <div class="form-group">
                <label for="">{{ __('Serial Number') }} <span class="text-danger">**</span></label>
                <input type="number" class="form-control" name="serial_number"
                  placeholder="{{ __('Enter Serial Number') }}">
                <p id="errserial_number" class="mt-2 mb-0 text-danger em"></p>
                <p class="text-warning mt-2">
                  <small>{{ __('The higher the serial number is, the later the Banner will be shown.') }}</small>
                </p>
              </div>
            </div>
          </div>
        </form>
      </div>

      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-dismiss="modal">
          {{ __('Close') }}
        </button>
        <button id="submitBtn" type="button" class="btn btn-primary">
          {{ __('Save') }}
        </button>
      </div>
    </div>
  </div>
</div>
