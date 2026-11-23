
"use strict";
// myDropzone is the configuration for the element that has an id attribute
// with the value my-dropzone (or myDropzone)
Dropzone.options.myDropzone = {
    acceptedFiles: '.png, .jpg, .jpeg, .webp',
    url: uploadSliderImage,
    init: function () {
        var _this = this;
        this.on('thumbnail', function (file) {
            var recW = 500;
            var recH = 500;
            var errEl = document.getElementById('err_slider_images');
            if (file.width && file.height) {
                if (file.width !== recW || file.height !== recH) {
                    var relation = (file.width > recW || file.height > recH) ? 'larger' : 'smaller';
                    var msg = 'Image size is ' + relation + ' than recommended size. Recommended size is ' + recW + 'x' + recH + ' (Uploaded: ' + file.width + 'x' + file.height + ').';
                    if (errEl) {
                        errEl.innerHTML = msg;
                    }
                    _this.removeFile(file);
                    return;
                } else {
                    if (errEl) errEl.innerHTML = '';
                }
            }
        });
        this.on('error', function (file, response) {
            var errEl = document.getElementById('err_slider_images');
            var msg = (typeof response === 'object' && response.errors && response.errors.file) ? response.errors.file[0] : (typeof response === 'string' ? response : 'Upload failed');
            if (errEl) {
                errEl.innerHTML = msg;
            }
        });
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
