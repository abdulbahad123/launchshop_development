
"use strict";
// myDropzone is the configuration for the element that has an id attribute
// with the value my-dropzone (or myDropzone)
function extractDropzoneErrorMessage(file, response) {
    var status = file && file.xhr ? file.xhr.status : 0;
    if (status === 401 || status === 419) {
        return 'Your session has expired or you are logged out. Please refresh the page and log in again.';
    }

    if (response && typeof response === 'object') {
        if (response.errors && typeof response.errors === 'object') {
            if (Array.isArray(response.errors.file) && response.errors.file.length > 0) {
                return response.errors.file[0];
            }
            var firstKey = Object.keys(response.errors)[0];
            if (firstKey) {
                var firstErr = response.errors[firstKey];
                return Array.isArray(firstErr) ? firstErr[0] : String(firstErr);
            }
        }
        if (response.message) {
            if (response.message === 'Unauthenticated.' || response.message === 'CSRF token mismatch.') {
                return 'Your session has expired or you are logged out. Please refresh the page and log in again.';
            }
            return String(response.message);
        }
    }

    if (typeof response === 'string' && response.trim().length > 0) {
        try {
            var parsed = JSON.parse(response);
            return extractDropzoneErrorMessage(file, parsed);
        } catch (e) {
            return response;
        }
    }

    return 'Upload failed';
}

Dropzone.options.myDropzone = {
    acceptedFiles: '.png, .jpg, .jpeg, .webp',
    url: uploadSliderImage,
    withCredentials: true,
    headers: {
        'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') || ''
    },
    init: function () {
        this.on('addedfile', function () {
            var errEl = document.getElementById('err_slider_images');
            if (errEl) {
                errEl.textContent = '';
            }
        });
    },
    error: function (file, response) {
        var msg = extractDropzoneErrorMessage(file, response);
        if (file && file.previewElement) {
            file.previewElement.classList.add('dz-error');
            var nodes = file.previewElement.querySelectorAll('[data-dz-errormessage]');
            for (var i = 0; i < nodes.length; i++) {
                nodes[i].textContent = msg;
            }
        }
        var errEl = document.getElementById('err_slider_images');
        if (errEl) {
            errEl.textContent = msg;
        }
    },
    success: function (file, response) {
        $("#sliders").append(`<input type="hidden" name="image[]" id="slider${response.file_id}" value="${response.file_id}">`);
        // Create the remove button
        var removeButton = Dropzone.createElement("<button class='btn btn-xs rmv-btn'><i class='fa fa-times'></i></button>");
        // Capture the Dropzone instance as closure.
        var _this = this;
        // Listen to the click event
        removeButton.addEventListener("click", function (e) {
            // Make sure the button click doesn't submit the form:
            e.preventDefault();
            e.stopPropagation();
            _this.removeFile(file);
            rmvImg(response.file_id);
        });
        // Add the button to the file preview element.
        file.previewElement.appendChild(removeButton);
        if (typeof response.error != 'undefined') {
            if (typeof response.file != 'undefined') {
                document.getElementById('errpreimg').innerHTML = response.file[0];
            }
        }
    }
};

function rmvImg(file_Id) {
    const csrf = document.querySelector('meta[name="csrf-token"]').content;
    $.ajax({
        url: rmvSliderImage,
        type: 'POST',
        headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') },
        data: { 'value': file_Id, '_token': csrf },
        success: function (data) {
            const ele = document.getElementById("slider" + file_Id);
            ele.remove();
        },
        error: function (e) {
        }
    });
}

function rmvdbimg(key, id) {
    $(".request-loader").addClass("show");
    $.ajax({
        url: rmvDbSliderImage,
        type: 'POST',
        headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') },
        data: {
            key: key,
            id: id
        },
        success: function (data) {
            $(".request-loader").removeClass("show");
            var content = {};
            if (data == 'success') {
                $("#trdb" + key).remove();
                content.message = 'Slider image deleted successfully!';
                content.title = 'Success';
                var type = 'success';
            } else {
                content.message = "You can't delete all images";
                content.title = 'Success';
                var type = 'warning';
            }
            content.icon = 'fa fa-bell';

            $.notify(content, {
                type: type,
                placement: {
                    from: 'top',
                    align: 'right'
                },
                showProgressbar: true,
                time: 1000,
                delay: 4000,
            });
        }
    });
}
