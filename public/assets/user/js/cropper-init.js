"use strict";
$(document).ready(function () {
  window.__cropperThumbnailFile = null;
  window.__cropperThumbnailDataUrl = '';
  window.__cropperThumbnailCropData = null;

  function isCanvasReadbackClean() {
    try {
      const probe = function () {
        const c = document.createElement('canvas');
        c.width = 8;
        c.height = 8;
        const ctx = c.getContext('2d');
        if (!ctx) return null;
        ctx.fillStyle = '#1a73e8';
        ctx.fillRect(0, 0, 8, 8);
        const px = ctx.getImageData(0, 0, 8, 8).data;
        for (let i = 0; i < px.length; i += 4) {
          if (px[i] !== 26 || px[i + 1] !== 115 || px[i + 2] !== 232 || px[i + 3] !== 255) {
            return null;
          }
        }
        return c.toDataURL('image/png');
      };
      const first = probe();
      const second = probe();
      return !!first && first === second;
    } catch (e) {
      return false;
    }
  }

  let cropper; // Declare cropper variable globally to access it

  $('.thumbnail-input').change(function (event) {
    let file = event.target.files[0];
    if (!file) return;

    let errEl = document.getElementById('errthumbnail');
    if (errEl) errEl.innerHTML = '';

    window.__cropperThumbnailFile = file;
    window.__cropperThumbnailCropData = null;
    $('#blob_image').text('');

    runCropper(file);
  });

  function runCropper(file) {
    let reader = new FileReader();

    reader.onload = function (e) {
      window.__cropperThumbnailDataUrl = e.target.result || '';
      // Ensure .uploaded-img-2 element exists and set its src attribute
      $('.uploaded-thumbnail-img').attr('src', e.target.result);

      // Initialize Cropper.js only after image is fully loaded
      $('.uploaded-thumbnail-img').one('load', function () {
        // Destroy old Cropper instance if exists
        if (cropper) {
          cropper.destroy();
          cropper = null; // Clear cropper variable
        }

        const canvasClean = isCanvasReadbackClean();

        // Initialize Cropper.js
        cropper = new Cropper(this, {
          aspectRatio: 1 / 1,
          background: false,
          cropBoxResizable: false,
          minCropBoxWidth: 255,
          minCropBoxHeight: 255,
          responsive: true,
          dragMode: 'move',
          cropBoxMovable: false,
          crop(event) {
            window.__cropperThumbnailCropData = cropper.getData(true);
            if (canvasClean) {
              const canvas = cropper.getCroppedCanvas({
                width: 600,
                height: 600,
              });
              if (canvas) {
                $('#blob_image').text(canvas.toDataURL());
              }
            } else {
              $('#blob_image').text('');
            }
          }
        });

        // Prevent zoom on mouse scroll
        $(document).on('wheel', function (e) {
          if ($(e.target).closest('.cropper-container').length) {
            e.preventDefault();
          }
        });
        $('.destroy-cropper').removeClass('d-none');
      });
    };

    reader.readAsDataURL(file);
  }

  $('#thumbnail-image-modal').on('hidden.bs.modal', function () {
    // Check if cropper instance exists
    if (cropper) {
      window.__cropperThumbnailCropData = cropper.getData(true);

      if (isCanvasReadbackClean()) {
        const canvas = cropper.getCroppedCanvas({
          width: 600,
          height: 600,
        });
        if (canvas) {
          const cleanUrl = canvas.toDataURL();
          $('#blob_image').text(cleanUrl);
          $('.cropped-thumbnail-image').attr('src', cleanUrl);
        }
      } else if (window.__cropperThumbnailDataUrl) {
        // Privacy/anti-fingerprinting shields randomize canvas readback; keep original preview clean
        $('#blob_image').text('');
        $('.cropped-thumbnail-image')
          .css('object-fit', 'cover')
          .attr('src', window.__cropperThumbnailDataUrl);
      }

      $('.uploaded-thumbnail-img').attr('src', $('.uploaded-thumbnail-img').attr('data-no_image'));

      // Destroy cropper instance
      cropper.destroy();
      cropper = null; // Clear cropper variable

      // Unbind load event to prevent re-initialization
      $('.cropped-thumbnail-image').off('load');
      $('.destroy-cropper').addClass('d-none');
    }
  });
});
