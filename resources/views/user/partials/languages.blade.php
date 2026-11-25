@if (!empty($u_langs))
  <select name="language" class="form-control lang-select-locked" tabindex="-1" aria-readonly="true"
    onchange="window.location='{{ url()->current() . '?language=' }}'+this.value">
    @foreach ($u_langs as $lang)
      <option value="{{ $lang->code }}" {{ ($lang->code == request()->input('language') || (empty(request()->input('language')) && $loop->first)) ? 'selected' : '' }}>
        {{ $lang->name }}
      </option>
    @endforeach
  </select>
@endif
