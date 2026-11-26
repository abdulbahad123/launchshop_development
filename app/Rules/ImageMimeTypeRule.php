<?php

namespace App\Rules;

use App\Http\Helpers\Uploader;
use Illuminate\Contracts\Validation\Rule;

class ImageMimeTypeRule implements Rule
{
  /**
   * Create a new rule instance.
   *
   * @return void
   */
  public function __construct()
  {
    //
  }

  /**
   * Determine if the validation rule passes.
   *
   * @param  string  $attribute
   * @param  mixed  $value
   * @return bool
   */
  public function passes($attribute, $value): bool
  {
    return Uploader::isValidUploadedFile($value, ['jpg', 'jpeg', 'png', 'svg', 'gif', 'webp']);
  }

  /**
   * Get the validation error message.
   *
   * @return string
   */
  public function message(): string
  {
    return 'Only .jpg, .jpeg, .png, .webp, .svg and .gif file is allowed.';
  }
}
