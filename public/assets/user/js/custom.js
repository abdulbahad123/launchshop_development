"use strict";

WebFont.load({
    google: { "families": ["Lato:300,400,700,900"] },
    custom: { "families": ["Flaticon", "Font Awesome 5 Solid", "Font Awesome 5 Regular", "Font Awesome 5 Brands", "simple-line-icons"], urls: [mainurl + '/assets/admin/css/fonts.min.css'] },
    active: function () {
        sessionStorage.fonts = true;
    }
});

function cloneInput(fromId, toId, event) {
    let $target = $(event.target);
    if ($target.is(':checked')) {
        $('#' + fromId + ' .form-control').each(function (i) {
            let index = i;
            let val = $(this).val();
            let $toInput = $('#' + toId + ' .form-control').eq(index);

            if ($toInput.hasClass('summernote') && typeof tinyMCE !== 'undefined') {
                let srcEditor = $(this).attr('id') ? tinyMCE.get($(this).attr('id')) : null;
                let tmcId = $toInput.attr('id');
                let dstEditor = tmcId ? tinyMCE.get(tmcId) : null;
                if (srcEditor && dstEditor) {
                    dstEditor.setContent(srcEditor.getContent());
                }
            } else if ($(this).data('role') == 'tagsinput') {
                if (val.length > 0) {
                    let tags = val.split(',');
                    tags.forEach(tag => {
                        $toInput.tagsinput('add', tag);
                    });
                } else {
                    $toInput.tagsinput('removeAll');
                }
            } else if ($(this).data('role') == 'checkbox') {
                if ($(this).is(':checked')) {
                    $toInput.prop('checked', true);
                }
            } else {
                $toInput.val(val);
            }
        });
    } else {
        $('#' + toId + ' .form-control').each(function (i) {
            let $toInput = $('#' + toId + ' .form-control').eq(i);

            if ($(this).hasClass('summernote')) {
                $toInput.summernote('code', '');
            } else if ($(this).data('role') == 'tagsinput') {
                $toInput.tagsinput('removeAll');
            } else {
                $toInput.val('');
            }
        });
    }
}


/*****************************************************
 ==========Bootstrap Notify start==========
 ******************************************************/
function bootnotify(message, title, type) {
    var content = {};

    content.message = message;
    content.title = title;
    content.icon = 'fa fa-bell';

    $.notify(content, {
        type: type,
        placement: {
            from: 'top',
            align: 'right'
        },
        showProgressbar: true,
        time: 1000,
        allow_dismiss: true,
        delay: 4000
    });
}
/*****************************************************
 ==========Bootstrap Notify end==========
 ******************************************************/

/*****************************************************
==========Demo code ==========
******************************************************/
if (demo_mode == 'active') {
    $.ajaxSetup({
        beforeSend: function (jqXHR, settings, event) {
            if (settings.type == 'POST') {
                if ($(".request-loader").length > 0) {
                    $(".request-loader").removeClass('show');
                }
                if ($(".modal").length > 0) {
                    $(".modal").modal('hide');
                }
                if ($("button[disabled='disabled']").length > 0) {
                    $("button[disabled='disabled']").removeAttr('disabled');
                }
                bootnotify('This is demo version. You cannot change anything here!', 'Demo Version', 'warning')
                jqXHR.abort(event);
            }
        },
        complete: function () {
            // hide progress spinner
        }
    });
}
/*****************************************************
==========Demo code end==========
******************************************************/

$(function ($) {

    $.ajaxSetup({
        headers: {
            'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
        }
    });

    /* ***************************************************************
    ==========disabling default behave of form submits start==========
    *****************************************************************/
    $("#ajaxEditForm").attr('onsubmit', 'return false');
    $("#ajaxForm").attr('onsubmit', 'return false');
    $("#ajaxForm2").attr('onsubmit', 'return false');

    $(document).on('submit', '#ajaxForm', function (e) {
        if (e && e.preventDefault) e.preventDefault();
        $('#submitBtn').trigger('click');
        return false;
    });
    $(document).on('submit', '#ajaxForm2', function (e) {
        if (e && e.preventDefault) e.preventDefault();
        $('#submitBtn2').trigger('click');
        return false;
    });
    $(document).on('submit', '#ajaxEditForm', function (e) {
        if (e && e.preventDefault) e.preventDefault();
        $('#updateBtn').trigger('click');
        return false;
    });
    /* *************************************************************
    ==========disabling default behave of form submits end==========
    ***************************************************************/

    // make any post as a featured post or not.
    $(document).on('change', '.featured-portfoliCat', function () {
        $('.request-loader').addClass('show');
        let catInfo = $(this).data();
        $("#featuredPortfoliCat" + catInfo.data).submit();
    });


    // get sub category for item insert
    $(document).on('change', '.getSubCategory', function () {
        let url = $("#subcatGetterForItem").attr('value');
        let id = $(this).val();
        let code = $(this).data('code');

        var formData = new FormData();
        formData.append('url', url);
        formData.append('category_id', id);
        formData.append('code', code);
        $.ajax({
            url: url,
            method: "POST",
            data: formData,
            processData: false,
            contentType: false,
            success: function (response) {
                $("#" + code + '_subcategory').empty();
                $("#" + code + '_subcategory').append('<option value="">-Select Subcategory-</option>');
                jQuery.each(response.subcategories, function (key, value) {
                    $("#" + code + '_subcategory').append('<option value="' + value.id + '">' + value.name + '</option>')
                });
            },
            error: function (data) {
            }
        });
    });



    // Sidebar Search

    $(".sidebar-search").on('input', function () {
        let term = $(this).val().toLowerCase().trim();

        if (term.length > 0) {
            $(".sidebar ul li.nav-item").each(function (i) {
                let $mainMenu = $(this);
                let menuName = $mainMenu.find("> a p, > a span").text().toLowerCase();

                // if any main menu text is matched
                if (menuName.indexOf(term) > -1) {
                    $mainMenu.removeClass('d-none').addClass('d-block');
                } else {
                    let matched = 0;
                    // search sub-items of the current main menu
                    $mainMenu.find('span.sub-item').each(function () {
                        if ($(this).text().toLowerCase().indexOf(term) > -1) {
                            matched = 1;
                            $(this).closest('li').removeClass('d-none').addClass('d-block');
                        } else {
                            $(this).closest('li').removeClass('d-block').addClass('d-none');
                        }
                    });

                    // if any sub-item is matched
                    if (matched == 1) {
                        $mainMenu.removeClass('d-none').addClass('d-block');
                        // Auto-expand the dropdown so user sees the matched items
                        $mainMenu.find('.collapse').addClass('show');
                        $mainMenu.find('[data-toggle="collapse"]').attr('aria-expanded', 'true');
                    } else {
                        $mainMenu.removeClass('d-block').addClass('d-none');
                    }
                }
            });
        } else {
            $(".sidebar ul li.nav-item").removeClass('d-none').addClass('d-block');
            $(".sidebar ul li.nav-item .collapse li").removeClass('d-none').addClass('d-block');
        }
    });

    $(".sidebar-search").on('keydown', function (e) {
        if (e.key === 'Enter' || e.keyCode === 13) {
            e.preventDefault();
            e.stopPropagation();

            let $firstLink = $(".sidebar ul li.nav-item:not(.d-none) .collapse li:not(.d-none) a[href]").first();
            if ($firstLink.length === 0) {
                $firstLink = $(".sidebar ul li.nav-item:not(.d-none) > a[href]:not([data-toggle='collapse'])").first();
            }
            if ($firstLink.length === 0) {
                $firstLink = $(".sidebar ul li.nav-item:not(.d-none) .collapse a[href]").first();
            }

            if ($firstLink.length > 0) {
                let href = $firstLink.attr('href');
                if (href && href !== '#' && href !== 'javascript:void(0);') {
                    window.location.href = href;
                }
            }
            return false;
        }
    });

    $("#sidebarSearchForm").on('submit', function (e) {
        e.preventDefault();
        return false;
    });

    // =========================================================================
    // User Dashboard Sidebar Scroll Persistence & Active Item Centering
    // =========================================================================
    $(function () {
        const $sidebarWrapper = $('.sidebar-wrapper');

        function restoreSidebarScroll($targetEl) {
            if (!$sidebarWrapper.length) return;
            const $scrollElem = $sidebarWrapper.find('.scroll-content').length ? $sidebarWrapper.find('.scroll-content') : $sidebarWrapper;
            const $activeItem = ($targetEl && $targetEl.length)
                ? $targetEl
                : $('.sidebar .nav-item.active, .sidebar li.active, .sidebar .subnav li.active, .sidebar .nav-collapse li.active').filter(':visible').last();

            if ($activeItem.length > 0) {
                const wrapperOffset = $sidebarWrapper.offset().top;
                const wrapperHeight = $sidebarWrapper.height();
                const itemOffset = $activeItem.offset().top;
                const currentScroll = $scrollElem.scrollTop() || $sidebarWrapper.scrollTop();

                const targetScroll = currentScroll + (itemOffset - wrapperOffset) - (wrapperHeight / 2) + ($activeItem.outerHeight() / 2);
                $scrollElem.stop(true, false).animate({
                    scrollTop: Math.max(0, targetScroll)
                }, 200);
                $sidebarWrapper.stop(true, false).animate({
                    scrollTop: Math.max(0, targetScroll)
                }, 200);
            } else {
                const savedScroll = sessionStorage.getItem('userSidebarScroll');
                if (savedScroll !== null) {
                    $scrollElem.scrollTop(parseInt(savedScroll, 10));
                    $sidebarWrapper.scrollTop(parseInt(savedScroll, 10));
                }
            }
        }

        let isInitialScroll = true;
        setTimeout(function() { isInitialScroll = false; }, 1000);

        $(document).on('click', '.sidebar a', function () {
            const $scrollElem = $sidebarWrapper.find('.scroll-content').length ? $sidebarWrapper.find('.scroll-content') : $sidebarWrapper;
            sessionStorage.setItem('userSidebarScroll', $scrollElem.scrollTop() || $sidebarWrapper.scrollTop());
        });

        $(document).on('scroll', '.sidebar-wrapper, .sidebar-wrapper .scroll-content', function () {
            if (!isInitialScroll) {
                sessionStorage.setItem('userSidebarScroll', $(this).scrollTop());
            }
        });

        setTimeout(restoreSidebarScroll, 100);
        setTimeout(restoreSidebarScroll, 350);
        setTimeout(restoreSidebarScroll, 700);
    });

    /* ***************************************************
    ==========fontawesome icon picker start==========
    ******************************************************/
    $('.icp-dd').iconpicker();

    $('.icp').on('iconpickerSelected', function (event) {
        $("#inputIcon").val($(".iconpicker-component").find('i').attr('class'));
    });


    /* ***************************************************
    ==========fontawesome icon picker upload end==========
    ******************************************************/


    /* ***************************************************
    ========== tinyMCE Init start==========
    ******************************************************/
    $(".summernote").each(function (i) {
        tinymce.init({
            selector: '.summernote',
            plugins: 'autolink charmap emoticons image link lists media searchreplace table visualblocks wordcount directionality',
            toolbar: 'undo redo | blocks fontfamily fontsize | bold italic underline strikethrough | link image media table mergetags | addcomment showcomments | spellcheckdialog a11ycheck typography | align lineheight | checklist numlist bullist indent outdent | emoticons charmap | removeformat | ltr rtl',
            tinycomments_mode: 'embedded',
            tinycomments_author: 'Author name',
            promotion: false,
            mergetags_list: [
                { value: 'First.Name', title: 'First Name' },
                { value: 'Email', title: 'Email' },
            ]
        });
    });


    /* ***************************************************
    ==========tinyMCE initialization end==========
    ******************************************************/
    var tooltipTriggerList = [].slice.call($('[data-bs-toggle="tooltip"]'))
    tooltipTriggerList.map(function (tooltipTriggerEl) {
        return new bootstrap.Tooltip(tooltipTriggerEl)
    })



    $('.icp-dd').iconpicker();
    $('.icp').on('iconpickerSelected', function (event) {
        $("#inputIcon").val($(".iconpicker-component").find('i').attr('class'));
    });


    /* ***************************************************
    ==========Summernote initialization end==========
    ******************************************************/



    /* ***************************************************
    ==========Bootstrap Notify start==========
    ******************************************************/
    function bootnotify(message, title, type) {
        var content = {};

        content.message = message;
        content.title = title;
        content.icon = 'fa fa-bell';

        $.notify(content, {
            type: type,
            placement: {
                from: 'top',
                align: 'right'
            },
            showProgressbar: true,
            time: 1000,
            allow_dismiss: true,
            delay: 4000,
        });
    }
    /* ***************************************************
    ==========Bootstrap Notify end==========
    ******************************************************/



    /* ***************************************************
    ==========Form Submit with AJAX Request Start==========
    ******************************************************/

    $(document).on('click', '#submitBtn', function (e) {
        if (e && e.preventDefault) e.preventDefault();
        var $btn = $(this);
        $btn.attr('disabled', true);

        $(".request-loader").addClass("show");

        let ajaxForm = document.getElementById('ajaxForm');
        let fd = new FormData(ajaxForm);
        let url = $("#ajaxForm").attr('action');
        let method = $("#ajaxForm").attr('method');

        if ($("#ajaxForm .summernote").length > 0 && typeof tinyMCE !== 'undefined') {
            $("#ajaxForm .summernote").each(function () {
                let tmcId = $(this).attr('id');
                let editor = tmcId ? tinyMCE.get(tmcId) : null;
                if (editor) {
                    fd.delete($(this).attr('name'));
                    fd.append($(this).attr('name'), editor.getContent());
                }
            });
        }

        appendCroppedThumbnail(fd);

        $.ajax({
            url: url,
            method: method,
            data: fd,
            contentType: false,
            processData: false,
            success: function (data) {
                $btn.attr('disabled', false);
                $(".request-loader").removeClass("show");

                $(".em").each(function () {
                    $(this).html('');
                })

                if (data && (data.status == 'fail' || data.status == 'warning')) {
                    $('.modal').modal('hide');
                    bootnotify(data.message, 'Warning', 'warning');
                    return;
                }

                if (data == "success" || (data && data.status == "success")) {
                    $('.modal').modal('hide');
                    if (data && data.redirect) {
                        window.location.href = data.redirect;
                    } else if (data && data.url) {
                        window.location.href = data.url;
                    } else {
                        location.reload();
                    }
                }

                if (data == "downgrade") {
                    $('.modal').modal('hide');
                    "use strict";
                    var content = {};
                    content.message = downgradText;
                    content.title = WarningText;
                    content.icon = 'fa fa-bell';
                    $.notify(content, {
                        type: 'warning',
                        placement: {
                            from: 'top',
                            align: 'right'
                        },
                        showProgressbar: true,
                        time: 1000,
                        delay: 4000,
                    });
                    $("#limitModal").modal('show');
                }

                // if error occurs
                else if (data && typeof data.error != 'undefined') {
                    for (let x in data) {
                        if (x == 'error') {
                            continue;
                        }
                        let errEl = document.getElementById('err' + x);
                        if (errEl) errEl.innerHTML = data[x][0];
                    }
                }
            },
            error: function (error) {
                $(".request-loader").removeClass("show");
                $btn.attr('disabled', false);
                $(".em").each(function () {
                    $(this).html('');
                });
                if (error && error.responseJSON && error.responseJSON.errors) {
                    for (let x in error.responseJSON.errors) {
                        let errEl = document.getElementById('err' + x);
                        if (errEl) errEl.innerHTML = error.responseJSON.errors[x][0];
                    }
                } else if (error && error.responseJSON && error.responseJSON.message) {
                    bootnotify(error.responseJSON.message, 'Error', 'danger');
                }
            }
        });
    });

    $(document).on('click', '#submitBtn2', function (e) {
        if (e && e.preventDefault) e.preventDefault();
        var $btn = $(this);
        $btn.attr('disabled', true);

        $(".request-loader").addClass("show");

        let ajaxForm2 = document.getElementById('ajaxForm2');
        let fd = new FormData(ajaxForm2);
        let url = $("#ajaxForm2").attr('action');
        let method = $("#ajaxForm2").attr('method');

        if ($("#ajaxForm2 .summernote").length > 0 && typeof tinyMCE !== 'undefined') {
            $("#ajaxForm2 .summernote").each(function () {
                let tmcId = $(this).attr('id');
                let editor = tmcId ? tinyMCE.get(tmcId) : null;
                if (editor) {
                    fd.delete($(this).attr('name'));
                    fd.append($(this).attr('name'), editor.getContent());
                }
            });
        }

        $.ajax({
            url: url,
            method: method,
            data: fd,
            contentType: false,
            processData: false,
            success: function (data) {
                $btn.attr('disabled', false);
                $(".request-loader").removeClass("show");

                $(".em").each(function () {
                    $(this).html('');
                })

                if (data && (data.status == 'fail' || data.status == 'warning')) {
                    $('.modal').modal('hide');
                    bootnotify(data.message, 'Warning', 'warning');
                    return;
                }

                if (data == "success" || (data && data.status == "success")) {
                    $('.modal').modal('hide');
                    if (data && data.redirect) {
                        window.location.href = data.redirect;
                    } else if (data && data.url) {
                        window.location.href = data.url;
                    } else {
                        location.reload();
                    }
                }

                // if error occurs
                else if (data && typeof data.error != 'undefined') {
                    for (let x in data) {
                        if (x == 'error') {
                            continue;
                        }
                        let errEl = document.getElementById('err' + x);
                        if (errEl) errEl.innerHTML = data[x][0];
                    }
                }
            },
            error: function (error) {
                $(".request-loader").removeClass("show");
                $btn.attr('disabled', false);
                $(".em").each(function () {
                    $(this).html('');
                });
                if (error && error.responseJSON && error.responseJSON.errors) {
                    for (let x in error.responseJSON.errors) {
                        let errEl = document.getElementById('err' + x);
                        if (errEl) errEl.innerHTML = error.responseJSON.errors[x][0];
                    }
                } else if (error && error.responseJSON && error.responseJSON.message) {
                    bootnotify(error.responseJSON.message, 'Error', 'danger');
                }
            }
        });
    });


    $(document).on('submit', '.modal-form', function (e) {
        e.preventDefault();

        var $form = $(this);
        var url = $form.attr('action');
        var method = $form.attr('method');
        var fd = new FormData(this);
        $(".request-loader").addClass("show");

        $.ajax({
            url: url,
            method: method,
            data: fd,
            contentType: false,
            processData: false,
            success: function (data) {
                $(".request-loader").removeClass("show");
                $(".em").each(function () {
                    $(this).html('');
                });

                if (data === "success" || (data && data.status === "success")) {
                    $('.modal').modal('hide');
                    if (data && data.redirect) {
                        window.location.href = data.redirect;
                    } else if (data && data.url) {
                        window.location.href = data.url;
                    } else {
                        location.reload();
                    }
                } else if (typeof data === 'object' && data.error) {
                    // Handle the case where `data` contains error information
                    for (var key in data.error) {
                        if (data.error.hasOwnProperty(key)) {
                            $('#err' + key).html(data.error[key][0]);
                        }
                    }
                }
            },
            error: function (xhr) {
                $(".request-loader").removeClass("show");
                $form.find('button, input[type="submit"]').attr('disabled', false);

                $(".em").each(function () {
                    $(this).html('');
                });
                if (xhr.responseJSON && xhr.responseJSON.errors) {
                    for (var key in xhr.responseJSON.errors) {
                        if (xhr.responseJSON.errors.hasOwnProperty(key)) {
                            $form.find('.err' + key).html(xhr.responseJSON.errors[key][0]);
                        }
                    }
                }
            }
        });
    });


    function appendCroppedThumbnail(fd) {
        if ($('#blob_image').length === 0) {
            return;
        }
        // Always prefer the raw File + CropperJS coordinates so privacy shields
        // that randomize browser <canvas> readback cannot corrupt saved thumbnails.
        if (window.__cropperThumbnailFile instanceof File) {
            fd.delete('thumbnail');
            fd.append(
                'thumbnail',
                window.__cropperThumbnailFile,
                window.__cropperThumbnailFile.name || 'thumbnail.jpg'
            );
            if (window.__cropperThumbnailCropData) {
                fd.set('thumbnail_crop_data', JSON.stringify(window.__cropperThumbnailCropData));
            }
            return;
        }
        let blob_image_url = $('#blob_image').text().trim();
        if (blob_image_url.length === 0) {
            return;
        }
        var match = blob_image_url.match(/^data:image\/(png|jpe?g|webp);base64,/i);
        var subType = match ? match[1].toLowerCase() : 'png';
        var ext = subType === 'jpeg' ? 'jpg' : subType;
        var mime = 'image/' + (ext === 'jpg' ? 'jpeg' : ext);
        var base64ImageContent = blob_image_url.replace(/^data:image\/[a-zA-Z0-9.+-]+;base64,/, "");
        var blob = base64ToBlob(base64ImageContent, mime);
        fd.append('thumbnail', blob, 'thumbnail.' + ext);
    }

    function base64ToBlob(base64, mime) {
        mime = mime || '';
        var sliceSize = 1024;
        var byteChars = window.atob(base64);
        var byteArrays = [];

        for (var offset = 0, len = byteChars.length; offset < len; offset += sliceSize) {
            var slice = byteChars.slice(offset, offset + sliceSize);

            var byteNumbers = new Array(slice.length);
            for (var i = 0; i < slice.length; i++) {
                byteNumbers[i] = slice.charCodeAt(i);
            }

            var byteArray = new Uint8Array(byteNumbers);

            byteArrays.push(byteArray);
        }

        return new Blob(byteArrays, { type: mime });
    }


    // insertitem
    $(document).on('submit', '#itemForm', function (e) {
        $('.request-loader').addClass('show');
        e.preventDefault();

        let action = $('#itemForm').attr('action');
        if ($("#itemForm .summernote").length > 0 && typeof tinyMCE !== 'undefined') {
            $("#itemForm .summernote").each(function () {
                let tmcId = $(this).attr('id');
                let editor = tmcId ? tinyMCE.get(tmcId) : null;
                if (editor) {
                    $(this).val(editor.getContent());
                }
            });
        }
        let fd = new FormData(document.querySelector('#itemForm'));

        appendCroppedThumbnail(fd);

        $.ajax({
            url: action,
            method: 'POST',
            data: fd,
            contentType: false,
            processData: false,
            success: function (data) {
                $('.request-loader').removeClass('show');

                if (data == 'success') {
                    location.reload();
                }
                if (data == "downgrade") {
                    $('.modal').modal('hide');
                    "use strict";
                    var content = {};
                    content.message = downgradText;
                    content.title = WarningText;
                    content.icon = 'fa fa-bell';
                    $.notify(content, {
                        type: 'warning',
                        placement: {
                            from: 'top',
                            align: 'right'
                        },
                        showProgressbar: true,
                        time: 1000,
                        delay: 4000,
                    });
                    $("#limitModal").modal('show');
                }
            },
            error: function (error) {
                $('#postErrors').removeClass('d-none');
                let errors = ``;
                const escHtml = (str) => $('<div>').text(String(str)).html();

                if (error.status === 401 || error.status === 419) {
                    errors += `<li>
              <p class="text-danger mb-0">${escHtml('Your session has expired or you are logged out. Please refresh the page and log in again.')}</p>
            </li>`;
                } else if (error.responseJSON && error.responseJSON.errors) {
                    for (let x in error.responseJSON.errors) {
                        let errArr = error.responseJSON.errors[x];
                        let msg = Array.isArray(errArr) ? errArr[0] : errArr;
                        errors += `<li>
              <p class="text-danger mb-0">${escHtml(msg)}</p>
            </li>`;
                    }
                } else if (error.responseJSON && error.responseJSON.message) {
                    const msg = error.responseJSON.message === 'Unauthenticated.'
                        ? 'Your session has expired or you are logged out. Please refresh the page and log in again.'
                        : error.responseJSON.message;
                    errors += `<li>
              <p class="text-danger mb-0">${escHtml(msg)}</p>
            </li>`;
                } else {
                    errors += `<li>
              <p class="text-danger mb-0">An unexpected error occurred while saving item. Please try again.</p>
            </li>`;
                }

                $('#postErrors ul').html(errors);

                $('.request-loader').removeClass('show');

                $('html, body').animate({
                    scrollTop: $('#postErrors').offset().top - 100
                }, 1000);
            }
        });
    });



    $("#permissionBtn").on('click', function () {
        $("#permissionsForm").trigger("submit");
    });

    $("#langBtn").on('click', function () {
        $("#langForm").trigger("submit");
    });
    /* ***************************************************
    ==========Form Submit with AJAX Request End==========
    ******************************************************/

    /* ***************************************************
    ==========datatables start==========
    ******************************************************/
    $('#basic-datatables').DataTable({
        responsive: true,
        ordering: false,
        "language": {
            "search": Search + ':',
            "lengthMenu": `${showText} _MENU_ ${entriesText}`,
            "info": `${Showing} _START_ ${to} _END_ ${ofText} _TOTAL_ ${entriesText}`,
            "paginate": {
                "next": nextText,
                "previous": previousText
            }
        }
    });
    /* ***************************************************
    ==========datatables end==========
    ******************************************************/


    /* ***************************************************
    ==========Form Prepopulate After Clicking Edit Button Start==========
    ******************************************************/
    $(document).on('click', '.editbtn', function () {
        let datas = $(this).data();
        delete datas['toggle'];

        for (let x in datas) {
            if ($("#in" + x).hasClass('summernote')) {
                if (typeof tinyMCE !== 'undefined' && tinyMCE.activeEditor) {
                    tinyMCE.activeEditor.setContent(datas[x]);
                }
            } else if ($("#in" + x).hasClass('image')) {
                $("#in" + x).attr('src', datas[x]);
            } else if ($("#in" + x).hasClass('jscolor')) {
                $("#in" + x).val(datas[x]);
                // Explicitly reinitialize jscolor
                const colorInput = document.getElementById("in" + x);
                if (colorInput && colorInput.jscolor) {
                    colorInput.jscolor.fromString(datas[x]); // Update color picker value
                } else if (colorInput && typeof jscolor !== 'undefined') {
                    colorInput.jscolor = new jscolor(colorInput); // Initialize jscolor
                }
            } else if ($("#in" + x).data('role') == 'tagsinput') {
                if (datas[x] && datas[x].length > 0) {
                    let arr = datas[x].split(" ");
                    for (let i = 0; i < arr.length; i++) {
                        $("#in" + x).tagsinput('add', arr[i]);
                    }
                } else {
                    $("#in" + x).tagsinput('removeAll');
                }
            }
            else if ($("input[name='" + x + "']").attr('type') == 'radio') {
                $("input[name='" + x + "']").each(function (i) {
                    if ($(this).val() == datas[x]) {
                        $(this).prop('checked', true);
                    }
                });
            }
            else {
                $("#in" + x).val(datas[x]);
                if ($('#inicon').length > 0) {
                    $('#inicon').attr('class', datas['icon']);
                }
            }
        }

    });

    /* ***************************************************
    ==========Form Prepopulate After Clicking Edit Button End==========
    ******************************************************/




    /* ***************************************************
    ==========Form Update with AJAX Request Start==========
    ******************************************************/
    $(document).on('click', '#updateBtn', function (e) {
        if (e && e.preventDefault) e.preventDefault();

        $(".request-loader").addClass("show");

        if ($("#ajaxEditForm .iconpicker-component").length > 0) {
            $("#editInputIcon").val($("#ajaxEditForm .iconpicker-component").find('i').attr('class'));
        }


        let ajaxEditForm = document.getElementById('ajaxEditForm');
        let fd = new FormData(ajaxEditForm);
        let url = $("#ajaxEditForm").attr('action');
        let method = $("#ajaxEditForm").attr('method');

        if (typeof tinyMCE !== 'undefined') {
            $('#ajaxEditForm .summernote').each(function () {
                let tmcId = $(this).attr('id');
                let editor = tmcId ? tinyMCE.get(tmcId) : null;
                if (editor) {
                    fd.delete($(this).attr('name'));
                    fd.append($(this).attr('name'), editor.getContent());
                }
            });
        }

        $.ajax({
            url: url,
            method: method,
            data: fd,
            contentType: false,
            processData: false,
            success: function (data) {

                $(".request-loader").removeClass("show");

                $(".em").each(function () {
                    $(this).html('');
                })

                if (data && (data.status == 'fail' || data.status == 'warning')) {
                    $('.modal').modal('hide');
                    bootnotify(data.message, 'Warning', 'warning');
                    return;
                }

                if (data == "success" || (data && data.status == "success")) {
                    $('.modal').modal('hide');
                    if (data && data.redirect) {
                        window.location.href = data.redirect;
                    } else if (data && data.url) {
                        window.location.href = data.url;
                    } else {
                        location.reload();
                    }
                }

                // if error occurs
                else if (data && typeof data.error != 'undefined') {
                    for (let x in data) {
                        if (x == 'error') {
                            continue;
                        }
                        let errEl = document.getElementById('eerr' + x);
                        if (errEl) errEl.innerHTML = data[x][0];
                    }
                }
            },
            error: function (error) {
                $(".request-loader").removeClass("show");
                $(".em").each(function () {
                    $(this).html('');
                });
                if (error && error.responseJSON && error.responseJSON.errors) {
                    for (let x in error.responseJSON.errors) {
                        let errEl = document.getElementById('eerr' + x);
                        if (errEl) errEl.innerHTML = error.responseJSON.errors[x][0];
                    }
                } else if (error && error.responseJSON && error.responseJSON.message) {
                    bootnotify(error.responseJSON.message, 'Error', 'danger');
                }
            }
        });
    });

    $(document).on('click', '.update-btn', function (e) {
        let $this = $(this);

        $(".request-loader").addClass("show");

        let formId = $(this).data('form_id');
        let ajaxEditForm = document.getElementById(formId);
        let fd = new FormData(ajaxEditForm);
        let url = $("#" + formId).attr('action');
        let method = $("#" + formId).attr('method');

        if (typeof tinyMCE !== 'undefined') {
            $("#" + formId + " .summernote").each(function () {
                let tmcId = $(this).attr('id');
                let editor = tmcId ? tinyMCE.get(tmcId) : null;
                if (editor) {
                    fd.delete($(this).attr('name'));
                    fd.append($(this).attr('name'), editor.getContent());
                }
            });
        }

        $.ajax({
            url: url,
            method: method,
            data: fd,
            contentType: false,
            processData: false,
            success: function (data) {
                let parentCount = $this.parents('.modal').length;
                let parentId;
                // if the form is in modal
                if (parentCount > 0) {
                    parentId = $this.parents('.modal').attr('id');
                }
                // if the form is not in modal
                else {
                    parentId = formId;
                }
                $(".request-loader").removeClass("show");

                $("#" + parentId).children(".em").each(function () {
                    $(this).html('');
                })

                if (data == "success" || (data && data.status == "success")) {
                    location.reload();
                }

                // if error occurs
                else if (data && typeof data.error != 'undefined') {
                    for (let x in data) {
                        if (x == 'error') {
                            continue;
                        }
                        $("#" + parentId + " .eerr" + x).html(data[x][0]);
                    }
                }
            },
            error: function (error) {
                $(".request-loader").removeClass("show");
                if (error && error.responseJSON && error.responseJSON.errors) {
                    let parentId = $this.parents('.modal').length > 0 ? $this.parents('.modal').attr('id') : formId;
                    for (let x in error.responseJSON.errors) {
                        $("#" + parentId + " .eerr" + x).html(error.responseJSON.errors[x][0]);
                    }
                }
            }
        });
    });
    /* ***************************************************
    ==========Form Update with AJAX Request End==========
    ******************************************************/



    /* ***************************************************
    ==========Delete Using AJAX Request Start==========
    ******************************************************/
    $(document).on('click', '.deletebtn', function (e) {
        e.preventDefault();

        $(".request-loader").addClass("show");

        swal({
            title: are_you_sure,
            text: wont_revert_text,
            type: 'warning',
            buttons: {
                confirm: {
                    text: yes_delete_it,
                    className: 'btn btn-success'
                },
                cancel: {
                    text: cancel,
                    visible: true,
                    className: 'btn btn-danger'
                }
            }
        }).then((Delete) => {
            if (Delete) {
                $(this).parent(".deleteform").trigger('submit');
            } else {
                swal.close();
                $(".request-loader").removeClass("show");
            }
        });
    });
    /* ***************************************************
    ==========Delete Using AJAX Request End==========
    ******************************************************/

    /* ***************************************************
    ========== Set Currency Default Alert ==========
    ******************************************************/
    $(document).on('click', '.DefaultBtn', function (e) {
        e.preventDefault();

        $(".request-loader").addClass("show");

        swal({
            title: are_you_sure,
            text: default_currency_msg,
            type: 'warning',
            buttons: {
                confirm: {
                    text: yes,
                    className: 'btn btn-success'
                },
                cancel: {
                    text: cancel,
                    visible: true,
                    className: 'btn btn-danger'
                }
            }
        }).then((Delete) => {
            if (Delete) {
                $(this).parent(".DefaultForm").trigger('submit');
            } else {
                swal.close();
                $(".request-loader").removeClass("show");
            }
        });
    });
    /* ***************************************************
    ========== Set Currency Default Alert End ==========
    ******************************************************/


    /* ***************************************************
    ==========Close Ticket Using AJAX Request Start==========
    ******************************************************/
    $('.close-ticket').on('click', function (e) {
        e.preventDefault();

        $(".request-loader").addClass("show");

        swal({
            title: 'Are you sure?',
            text: "You want to close this ticket!",
            type: 'warning',
            buttons: {
                confirm: {
                    text: 'Yes, close it!',
                    className: 'btn btn-success'
                },
                cancel: {
                    visible: true,
                    className: 'btn btn-danger'
                }
            }
        }).then((Delete) => {
            if (Delete) {
                swal.close();
                $(".request-loader").removeClass("show");
            } else {
                swal.close();
                $(".request-loader").removeClass("show");
            }
        });
    });
    /* ***************************************************
    ==========Delete Using AJAX Request End==========
    ******************************************************/


    /* ***************************************************
    ==========Delete Using AJAX Request Start==========
    ******************************************************/
    $(document).on('change', '.bulk-check', function () {
        let val = $(this).data('val');
        let checked = $(this).prop('checked');

        // if selected checkbox is 'all' then check all the checkboxes
        if (val == 'all') {
            if (checked) {
                $(".bulk-check").each(function () {
                    $(this).prop('checked', true);
                });
            } else {
                $(".bulk-check").each(function () {
                    $(this).prop('checked', false);
                });
            }
        }


        // if any checkbox is checked then flag = 1, otherwise flag = 0
        let flag = 0;
        $(".bulk-check").each(function () {
            let status = $(this).prop('checked');

            if (status) {
                flag = 1;
            }
        });

        // if any checkbox is checked then show the delete and processing buttons
        if (flag == 1) {
            $(".bulk-delete").addClass('d-inline-block');
            $(".bulk-delete").removeClass('d-none');
            $(".bulk-processing").addClass('d-inline-block');
            $(".bulk-processing").removeClass('d-none');
        }
        // if no checkbox is checked then hide them
        else {
            $(".bulk-delete").removeClass('d-inline-block');
            $(".bulk-delete").addClass('d-none');
            $(".bulk-processing").removeClass('d-inline-block');
            $(".bulk-processing").addClass('d-none');
        }
    });

    $('.bulk-delete').on('click', function () {

        swal({
            title: are_you_sure,
            text: wont_revert_text,
            type: 'warning',
            buttons: {
                confirm: {
                    text: yes_delete_it,
                    className: 'btn btn-success'
                },
                cancel: {
                    text: cancel,
                    visible: true,
                    className: 'btn btn-danger'
                }
            }
        }).then((Delete) => {
            if (Delete) {
                $(".request-loader").addClass('show');
                let href = $(this).data('href');
                let ids = [];

                // take ids of checked one's
                $(".bulk-check:checked").each(function () {
                    if ($(this).data('val') != 'all') {
                        ids.push($(this).data('val'));
                    }
                });

                let fd = new FormData();
                for (let i = 0; i < ids.length; i++) {
                    fd.append('ids[]', ids[i]);
                }

                $.ajax({
                    url: href,
                    method: 'POST',
                    data: fd,
                    contentType: false,
                    processData: false,
                    success: function (data) {

                        $(".request-loader").removeClass('show');
                        if (data == "success") {
                            location.reload();
                        }
                    }
                });
            } else {
                swal.close();
            }
        });

    });

    $('.bulk-processing').on('click', function () {

        swal({
            title: are_you_sure,
            text: "You want to process all selected orders and send them to Shiprocket?",
            type: 'warning',
            buttons: {
                confirm: {
                    text: "Yes, process!",
                    className: 'btn btn-success'
                },
                cancel: {
                    text: cancel,
                    visible: true,
                    className: 'btn btn-danger'
                }
            }
        }).then((Process) => {
            if (Process) {
                $(".request-loader").addClass('show');
                let href = $(this).data('href');
                let ids = [];

                // take ids of checked one's
                $(".bulk-check:checked").each(function () {
                    if ($(this).data('val') != 'all') {
                        ids.push($(this).data('val'));
                    }
                });

                let fd = new FormData();
                for (let i = 0; i < ids.length; i++) {
                    fd.append('ids[]', ids[i]);
                }

                $.ajax({
                    url: href,
                    method: 'POST',
                    data: fd,
                    contentType: false,
                    processData: false,
                    success: function (data) {
                        $(".request-loader").removeClass('show');
                        location.reload();
                    },
                    error: function() {
                        $(".request-loader").removeClass('show');
                        location.reload();
                    }
                });
            } else {
                swal.close();
            }
        });

    });
    /* ***************************************************
    ==========Delete / Bulk Processing Using AJAX Request End==========
    ******************************************************/


    //  image (id) preview js/
    $(document).on('change', '#image', function (event) {
        var file = event.target.files[0];
        var reader = new FileReader();
        reader.onload = function (e) {
            $('.showImage img').attr('src', e.target.result);
        };

        reader.readAsDataURL(file);
    })

    $(document).on('change', '#image2', function (event) {
        var file = event.target.files[0];
        var reader = new FileReader();
        reader.onload = function (e) {
            $('.showImage2 img').attr('src', e.target.result);
        };

        reader.readAsDataURL(file);
    })
    $(document).on('change', '#image3', function (event) {
        var file = event.target.files[0];
        var reader = new FileReader();
        reader.onload = function (e) {
            $('.showImage3 img').attr('src', e.target.result);
        };
        reader.readAsDataURL(file);
    })
    $(document).on('change', '#image4', function (event) {
        var file = event.target.files[0];
        var reader = new FileReader();
        reader.onload = function (e) {
            $('.showImage4 img').attr('src', e.target.result);
        };
        reader.readAsDataURL(file);
    })
    $(document).on('change', '#image5', function (event) {
        var file = event.target.files[0];
        var reader = new FileReader();
        reader.onload = function (e) {
            $('.showImage5 img').attr('src', e.target.result);
        };
        reader.readAsDataURL(file);
    })
    $(document).on('change', '#image6', function (event) {
        var file = event.target.files[0];
        var reader = new FileReader();
        reader.onload = function (e) {
            $('.showImage6 img').attr('src', e.target.result);
        };
        reader.readAsDataURL(file);
    })

    //  image (class) preview js/


    //date & time picker here
    $(".flatpickr").flatpickr({
        enableTime: true,
        noCalendar: true,
        allowInput: true,
        dateFormat: shopSetting == 12 ? 'h:i K' : 'H:i',
        time_24hr: shopSetting == 12 ? false : true,
        minuteIncrement: 1,
        static: true
    });
    $(".datepicker").flatpickr({
        enableTime: false,
        noCalendar: false,
        allowInput: true,
        static: true
    });


    // select2
    if ($('.select2').length > 0) {
        $('.select2').select2();
    }

    // Auto-select English (first system language) and lock language dropdowns across dashboard
    function enforceEnglishLanguageSelects(root) {
        var $scope = root ? $(root) : $(document);
        $scope.find('select[name="user_language_id"], select[name="language"], select[name="userLanguage"]').each(function () {
            var $select = $(this);
            // Skip language manager/editor switcher forms if any non-switcher custom cases exist, though English is sole language
            $select.find('option[value=""]').remove();

            var $options = $select.find('option');
            if ($options.length === 0) {
                return;
            }

            var $target = $options.filter(function () {
                var code = ($(this).data('code') || '').toString().toLowerCase();
                var text = ($(this).text() || '').trim().toLowerCase();
                var val = ($(this).attr('value') || '').toLowerCase();
                return code === 'en' || val === 'en' || text.indexOf('english') !== -1;
            }).first();

            if ($target.length === 0) {
                $target = $options.first();
            }

            if ($target.length > 0) {
                $options.prop('selected', false);
                $target.prop('selected', true);
                $select.val($target.val());
            }

            $select.addClass('lang-select-locked')
                .attr('tabindex', '-1')
                .attr('aria-readonly', 'true');

            if (!$select.data('langLockBound')) {
                $select.data('langLockBound', true);
                $select.on('mousedown keydown', function (e) {
                    e.preventDefault();
                    return false;
                });
            }
        });
    }

    enforceEnglishLanguageSelects(document);
    $(document).on('shown.bs.modal', '.modal', function () {
        enforceEnglishLanguageSelects(this);
    });
});

// Delete Using AJAX Request Start
$(document).on('click', '.deleteBtn', function (e) {
    e.preventDefault();
    $(".request-loader").addClass("show");

    swal({
        title: are_you_sure,
        text: wont_revert_text,
        type: 'warning',
        buttons: {
            confirm: {
                text: yes_delete_it,
                className: 'btn btn-success'
            },
            cancel: {
                visible: true,
                className: 'btn btn-danger'
            }
        }
    }).then((Delete) => {
        if (Delete) {
            $(this).parent(".deleteForm").submit();
        } else {
            swal.close();
            $(".request-loader").removeClass("show");
        }
    });
});
// Delete Using AJAX Request End


// In your Javascript (external .js resource or <script> tag)
$(document).ready(function () {
    $('.select2').select2();

    $(".category-template-select").on('change', function () {

        var categoryId = $(this).data('category_id');
        let val = $(this).val();

        if (val == 1) {
            $("#categorytemplateModal" + categoryId).modal('show');
        }

        $(`#categorytemplateModal${categoryId} input[name='template']`).val(val);
        if (val == 0) {
            $(`#categorytemplateForm${categoryId}`).trigger('submit');
        }
    });

    $(document).on('focusin', function (e) {
        if ($(e.target).closest(".tox-tinymce, .tox-tinymce-aux, .tam-assetmanager-root").length) {
            e.stopImmediatePropagation();
        }
    });

    // Convert SVG QR code downloads to PNG on the fly
    $(document).on('click', 'a.qr-download, #downloadBtn', function (e) {
        let href = $(this).attr('href');
        if (href && href.indexOf('.svg') !== -1) {
            e.preventDefault();
            let filename = $(this).attr('download') || 'qr-code.png';
            if (filename.indexOf('.svg') !== -1) {
                filename = filename.replace(/\.svg/g, '.png');
            }
            
            let image = new Image();
            image.crossOrigin = 'anonymous';
            image.onload = function() {
                let canvas = document.createElement('canvas');
                canvas.width = image.naturalWidth || image.width || 300;
                canvas.height = image.naturalHeight || image.height || 300;
                let ctx = canvas.getContext('2d');
                ctx.fillStyle = '#ffffff';
                ctx.fillRect(0, 0, canvas.width, canvas.height);
                ctx.drawImage(image, 0, 0);
                
                let a = document.createElement('a');
                a.download = filename;
                a.href = canvas.toDataURL('image/png');
                document.body.appendChild(a);
                a.click();
                document.body.removeChild(a);
            };
            image.src = href;
        }
    });
});
