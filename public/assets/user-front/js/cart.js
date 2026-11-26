'use strict';

var pprice = 0.00;
toastr.options.closeButton = true;
let variants = ``;
let variations = {};
var ffffff = 0;
var $voptions = '';

function totalPrice(qty) {
    qty = (qty && !isNaN(parseInt(qty))) ? parseInt(qty) : 1;

    $voptions = $("input.voptions:checked");
    let vprice = 0;
    if ($voptions.length > 0) {
        $voptions.each(function () {
            let p = parseFloat($(this).data('price'));
            if (!isNaN(p)) {
                vprice += p;
            }
        });
    }

    let baseP = (typeof pprice !== 'undefined' && !isNaN(parseFloat(pprice))) ? parseFloat(pprice) : 0;
    let total = (vprice > 0 ? vprice : baseP) * qty;
    if (isNaN(total) || total < 0) {
        total = 0;
    }

    if ($("#productPrice").length > 0) {
        $("#productPrice").html(total.toFixed(2));
    }

    return total.toFixed(2);
}

function addToCart(url, variant, qty) {
    $('.request-loader').addClass('show');
    let cartUrl = url;
    // button disabled & loader activate (only for modal add to cart button)
    $(".modal-cart-link").addClass('disabled');
    $(".modal-cart-link span").removeClass('d-block');
    $(".modal-cart-link span").addClass('d-none');
    $(".modal-cart-link i").removeClass('d-none');
    $(".modal-cart-link i").addClass('d-inline-block');

    qty = (qty && !isNaN(parseInt(qty)) && parseInt(qty) > 0) ? parseInt(qty) : 1;
    let price = totalPrice(qty);
    if (isNaN(parseFloat(price))) {
        price = "0.00";
    }

    // Safety watchdog: remove loader after 6s in case network hangs
    var loaderTimeout = setTimeout(function () {
        $(".request-loader").removeClass("show");
        $(".modal-cart-link").removeClass('disabled');
    }, 6000);

    let variantParam = (variant && typeof variant === 'object') ? JSON.stringify(variant) : 'null';

    $.get(cartUrl + ',,,' + qty + ',,,' + price + ',,,' + variantParam, function (res) {
        clearTimeout(loaderTimeout);
        $(".request-loader").removeClass("show");

        // button enabled & loader deactivate (only for modal add to cart button)
        $(".modal-cart-link").removeClass('disabled');
        $(".modal-cart-link span").removeClass('d-none');
        $(".modal-cart-link span").addClass('d-block');
        $(".modal-cart-link i").removeClass('d-inline-block');
        $(".modal-cart-link i").addClass('d-none');

        if (res && res.message) {
            toastr["success"](res.message);
            $("#cartQuantity").load(location.href + " #cartQuantity");
            $("#variationModal").modal('hide');
            $("#cartIconWrapper").load(location.href + " #cartIconWrapper>*", "");
            cartDropdown(true);
        } else {
            toastr["error"](res && res.error ? res.error : "Failed to add item to cart. Please try again.");
        }
        $('.request-loader').removeClass('show');
    }).fail(function () {
        clearTimeout(loaderTimeout);
        $(".request-loader").removeClass("show");
        $(".modal-cart-link").removeClass('disabled');
        $(".modal-cart-link span").removeClass('d-none');
        $(".modal-cart-link span").addClass('d-block');
        $(".modal-cart-link i").removeClass('d-inline-block');
        $(".modal-cart-link i").addClass('d-none');
        toastr["error"]("Failed to add item to cart. Please try again.");
    });
}

// wish list
function addTowishList(url, __this) {
    $('.request-loader').addClass('show');
    // button disabled & loader activate (only for modal add to cart button)
    $(".modal-cart-link").addClass('disabled');
    $(".modal-cart-link span").removeClass('d-block');
    $(".modal-cart-link span").addClass('d-none');
    $(".modal-cart-link i").removeClass('d-none');
    $(".modal-cart-link i").addClass('d-inline-block');

    $.get(url, function (res) {
        $(".request-loader").removeClass("show");
        // button enabled & loader deactivate (only for modal add to cart button)
        $(".modal-cart-link").removeClass('disabled');
        $(".modal-cart-link span").removeClass('d-none');
        $(".modal-cart-link span").addClass('d-block');
        $(".modal-cart-link i").removeClass('d-inline-block');
        $(".modal-cart-link i").addClass('d-none');

        if (res.message) {
            __this.addClass('remove-wish active').removeClass('add-to-wish');
            toastr["success"](res.message);
            $("#cartQuantity").load(location.href + " #cartQuantity");
            $("#variationModal").modal('hide');
            $("#cartIconWrapper").load(location.href + " #cartIconWrapper>*", "");
            wishlistCount();
        } else {
            toastr["error"](res.error);
        }
        $('.request-loader').removeClass('show');
    });
}

$('body').on('click', '.btn-wishlist', function (e) {
    e.preventDefault();
    let $this = $(this);
    let url = $this.attr('data-url');
    addTowishList(url, $this);
});

(function ($) {
    "use strict";
    // ============== add to cart js start =======================//
    $("body").on('click', '.cart-link', function (e) {
        e.preventDefault();
        $('.request-loader').addClass('show');

        variations = $(this).data('variations');
        // set product current price
        pprice = $(this).data('current_price');
        $("#productPrice").html(pprice);

        let title = $(this).data('title');
        let item_id = $(this).data('item_id');
        let language_id = $(this).data('language_id');
        ffffff = $(this).data('item_id');
        // clear all previously loaded variations  input radio & checkboxes
        $(".variation-label").addClass("d-none");
        $("#variants").html("");
        // load variants  in modal if variations  available for this item
        if ((variations == 'yes')) {
            $('.request-loader').addClass('show');
            // load variations radio button input fields
            var data = {
                item_id: item_id,
                language_id: language_id,
            };
            var varTimeout = setTimeout(function () {
                $(".request-loader").removeClass("show");
            }, 6000);

            $.get(variation_url, data, function (result) {
                clearTimeout(varTimeout);
                $("#variationModal").modal('show');
                // set modal title & quantity
                $("#variationModal .modal-title > span").html(title);
                $("input[name='cart-amount']").val(1);

                $(".variation-label").removeClass("d-none");
                $("#variants").html(result);
                $(".request-loader").removeClass("show");
            }).fail(function () {
                clearTimeout(varTimeout);
                $(".request-loader").removeClass("show");
                toastr["error"]("Unable to load variations. Please try again.");
            });
            $(".modal-cart-link").attr('data-item_id', item_id);
            $(".modal-cart-link").attr('data-total_variations', $(this).data('totalvari'));
            $('[data-bs-toggle="tooltip"]').tooltip('dispose').tooltip();
        } else {
            $(".request-loader").addClass("show");
            let $this = $(this);
            let url = $this.attr('data-href');
            let qty = 1;
            let $card = $this.closest('.g2-product-card');
            if ($card.length > 0 && $card.find('.g2-qty-input').length > 0) {
                qty = parseInt($card.find('.g2-qty-input').val()) || 1;
            } else if ($("#detailsQuantity").length > 0) {
                qty = $("#detailsQuantity").val();
            }

            addToCart(url, null, qty, "");
        }
    });
    // ============== add to cart js end =======================//

    //================= cart update js end ==========================//
    $("body").on('click', '.add-to-wish', function (e) {
        e.preventDefault();
        // clear all previously loaded variations  input radio & checkboxes
        $(".variation-label").addClass("d-none");
        $("#variants").html("");
        // load variants  in modal if variations  available for this item
        $(".request-loader").addClass("show");
        let $this = $(this);
        let url = $this.attr('data-href');

        if (typeof url === 'undefined') {
            url = $this.attr('data-url');
        }

        addTowishList(url, $this);
    });

    $('body').on('click', '.remove-wish', function (e) {
        e.preventDefault();
        $(this).addClass('add-to-wish').removeClass('remove-wish active');
        // clear all previously loaded variations  input radio & checkboxes
        $(".variation-label").addClass("d-none");
        $("#variants").html("");
        // load variants  in modal if variations  available for this item
        $(".request-loader").addClass("show");

        let removeItemUrl = $(this).data('removeurl');
        $.get(removeItemUrl, function (res) {
            if (res.status == 'remove_from_wishlist') {
                toastr["error"](res.message);
                wishlistCount();
            }
            $(".request-loader").removeClass("show");
        });
    });

    // ============== variation modal add to cart start =======================//
    $(document).on('click', '.modal-cart-link', function () {
        let totalVariations = parseInt($(this).attr('data-total_variations')) || parseInt($(this).data('total_variations')) || parseInt($(this).data('totalvari'));
        if (isNaN(totalVariations) || totalVariations <= 0) {
            totalVariations = $("#variants .variation-group-col, #variants .col-lg-6").length || 1;
        }
        let $voptions = $("input.voptions:checked");
        let variant = {};
        let v_name = ''
        let v_op_name = ''
        let st = 0;
        let stErr = 0;
        let stErrMsg = [];
        if ($voptions.length >= totalVariations || $voptions.length > 0) {
            $voptions.each(function (index) {
                st = parseFloat($(this).data('stock'));
                v_op_name = $(this).data('name');
                v_name = $(this).data('option') || ('Option ' + (index + 1));
                let $input = $(".modal-quantity input");
                let currval = parseInt($input.val())
                let stock = parseFloat(st);
                if (stock < currval) {
                    stErrMsg.push(v_name + ' : ' + v_op_name + " ; " + stock_unavailable);
                    stErr = 1;
                } else {
                    $input.val(currval);
                    let optKey = $(this).data('option') || ('Option_' + ($(this).data('variation_id') || (index + 1)));
                    variant[optKey] = {
                        'variation_id': $(this).data('variation_id'),
                        'option_id': $(this).data('option_id'),
                        'name': $(this).data('name'),
                        'price': $(this).data('price'),
                        'stock': $(this).data('stock')
                    };
                }
            });
        } else {
            toastr["error"](select_a_variant);
            return;
        }

        if (stErr == 0) {
            let qty = $("input[name='cart-amount']").val();
            let pid = $(this).attr('data-item_id');
            let cleanBase = (typeof mainurl !== 'undefined' ? mainurl : '').split('?')[0].replace(/\/+$/, '');
            let url = cleanBase + "/add-to-cart/" + pid;
            variant = variant;

            addToCart(url, variant, qty);
        } else {
            stErrMsg.forEach(msg => {
                toastr["error"](msg);
            });
        }
    });
    // ============== variation modal add to cart end =======================//
    // ============== modal quantity add / substruct =======================//
    $(document).on("click", ".modal-quantity .plus", function () {
        $voptions = $("input.voptions:checked");
        let $input = $(".modal-quantity input");
        let currval = parseInt($input.val());
        let newval = currval + 1;
        $input.val(newval);
        totalPrice(newval);

    });
    $(document).on("click", ".modal-quantity .minus", function () {
        let $input = $(".modal-quantity input");
        let currval = parseInt($input.val());
        if (currval > 1) {
            let newval = currval - 1;
            $input.val(newval);
            totalPrice(newval);
        }
    });

    $(document).on("click", ".qty-plus, .g2-qty-btn.qty-plus", function (e) {
        e.preventDefault();
        var $selector = $(this).closest(".g2-qty-selector");
        var $input = $selector.find(".g2-qty-input");
        if ($input.length === 0) {
            $input = $(this).siblings("input");
        }
        var currval = parseInt($input.val()) || 1;
        var newval = currval + 1;
        $input.val(newval);
    });

    $(document).on("click", ".qty-minus, .g2-qty-btn.qty-minus", function (e) {
        e.preventDefault();
        var $selector = $(this).closest(".g2-qty-selector");
        var $input = $selector.find(".g2-qty-input");
        if ($input.length === 0) {
            $input = $(this).siblings("input");
        }
        var currval = parseInt($input.val()) || 1;
        if (currval > 1) {
            var newval = currval - 1;
            $input.val(newval);
        }
    });

    // ============== modal quantity add / substruct =======================//
    // ============== variant change js start =======================//
    $(document).on('change', '#variants input', function () {
        totalPrice($("input[name='cart-amount']").val());
    });
    // ============== variant change js end =======================//

    $(document).on('input', "input[name='cart-amount']", function () {
        totalPrice($("input[name='cart-amount']").val());
    });
    //============== addon change js end =======================//

    // ================ cart item remove js start =======================//
    $(document).on('click', '.item-remove', function () {
        $(".request-loader").addClass("show");
        let removeItemUrl = $(this).attr('data-href');
        $.get(removeItemUrl, function (res) {
            if (res.message == 'remove_from_wishlist') {
                location.reload();
            } else {
                if (res.message) {
                    $("#refreshDiv").load(location.href + " #refreshDiv");
                    $("#refreshButton").load(location.href + " #refreshButton");
                    $("#cartQuantity").load(location.href + " #cartQuantity");
                    $("#cartIconWrapper").load(location.href + " #cartIconWrapper");
                    cartDropdown();
                    toastr["error"](res.message);
                } else {
                    toastr["error"](res.error);
                }
            }
            $(".request-loader").removeClass("show");
        });
    });
    // ================ cart item remove js start =======================//

    $('body').on('click', '.addclick', function () {
        let orderamount = $('#detailsQuantity').val();
        $('#order_click_with_qty').val(orderamount);
    });
    $('body').on('click', '.subclick', function () {
        let orderamount = $('#detailsQuantity').val();
        $('#order_click_with_qty').val(orderamount);
    });

    $('body').on('click', '.cart-sidebar-toggle', function (e) {
        if (window.innerWidth < 1200) {
            e.preventDefault();
            cartDropdown(true);
        }
    });

    $('body').on('click', '.close-cart-sidebar, .cart-sidebar-overlay', function (e) {
        e.preventDefault();
        $("#cart-dropdown-mobile").removeClass("active");
        $(".cart-sidebar-overlay").removeClass("active");
    });
}(jQuery));

function addToCompare(url) {
    $(".request-loader").addClass("show");
    let compareUrl = url;
    $.get(compareUrl, function (res) {
        if (res.message) {
            toastr["success"](res.message);
            compareCount();
        } else if (res.warning) {
            toastr["warning"](res.warning);
        } else {
            toastr["error"](res.error);
        }
        $(".request-loader").removeClass("show");
    });
}


let item_id = $('#item_id').val();
let new_price = parseFloat($('#new-price').text());
let detail_new_price = parseFloat($('#details_new-price').text());
var detail_old_price = parseFloat($('#details_old-price').data('old_price'));
let variant = {};
let stErr = 0;
let stErrMsg = [];

var optionsSingle = {
    slidesToShow: 1,
    slidesToScroll: 1,
    arrows: false,
    dots: true,
    fade: false,
    cssEase: 'linear',
    rtl: $('html').attr('dir') === 'rtl',
    infinite: false,
    swipe: true,
    draggable: true,
    touchMove: true,
    responsive: [
        {
            breakpoint: 992,
            settings: {
                swipe: true,
                draggable: true,
                touchMove: true
            }
        }
    ]
}

var optionsThumb = {
    vertical: true,
    verticalSwiping: true,
    slidesToShow: 4,
    slidesToScroll: 1,
    dots: false,
    focusOnSelect: false,
    prevArrow: '<button type="button" class="btn-icon slider-btn slider-prev"><i class="fal fa-angle-left"></i></button>',
    nextArrow: '<button type="button" class="btn-icon slider-btn slider-next"><i class="fal fa-angle-left"></i></button>',
    infinite: false,
    responsive: [
        {
            breakpoint: 768,
            settings: {
                vertical: false,
                verticalSwiping: false,
                slidesToShow: 4,
                slidesToScroll: 1,
                arrows: false
            }
        }
    ]
}

$("body").on('click', '.quick-view-link', function (e) {
    $(".zoomContainer, .zoomWindowContainer").remove();
    $('#quickViewModal').css('opacity', '0');
    $('.request-loader').addClass('show');

    let url = $(this).data('url');
    let slug = $(this).data('slug');

    $.ajaxSetup({
        headers: {
            'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
        }
    });
    $.ajax({
        url: url,
        method: 'POST',
        data: { slug: slug },
        cache: false,
        success: function (data) {
            $("#quickViewModalContent").html('');
            $("#quickViewModalContent").append(data);
            new_price = parseFloat($('#new-price').text());
            totalPriceDetails(1);

            if ($(".product-single-slider").length > 0) {
                if ($(".product-single-slider").hasClass('slick-initialized')) {
                    $(".product-single-slider").slick('unslick');
                }
                if ($(".slider-thumbnails").hasClass('slick-initialized')) {
                    $(".slider-thumbnails").slick('unslick');
                }

                var thumbCount = $("#quickViewModalContent .slider-thumbnails .thumbnail-img").length;
                var customOptionsThumb = $.extend({}, optionsThumb, {
                    slidesToShow: thumbCount > 0 ? Math.min(thumbCount, 4) : 4
                });

                $(".product-single-slider").slick(optionsSingle);
                $(".slider-thumbnails").slick(customOptionsThumb);

                $(".product-single-slider").on('setPosition afterChange', function (event, slick, currentSlide) {
                    $(".zoomContainer, .zoomWindowContainer").remove();
                    $.removeData($('#quickViewModal img'), 'elevateZoom');
                    if (typeof currentSlide !== 'undefined') {
                        $('.slider-thumbnails .slick-slide, .slider-thumbnails .thumbnail-img').removeClass('slick-current slick-active active');
                        $('.slider-thumbnails .slick-slide[data-slick-index="' + currentSlide + '"], .slider-thumbnails .thumbnail-img:eq(' + currentSlide + ')').addClass('slick-current slick-active active');
                    }
                });
            }

            $(document).off('click', '.slider-thumbnails .slick-slide, .slider-thumbnails .thumbnail-img');
            $(document).on('click', '.slider-thumbnails .slick-slide, .slider-thumbnails .thumbnail-img', function (e) {
                e.preventDefault();
                var index = $(this).data('slick-index');
                if (typeof index === 'undefined') {
                    index = $(this).closest('.slick-slide').data('slick-index');
                }
                if (typeof index === 'undefined') {
                    index = $(this).index();
                }
                if (typeof index !== 'undefined' && index >= 0) {
                    if ($(".product-single-slider").hasClass('slick-initialized')) {
                        $(".product-single-slider").slick('slickGoTo', index);
                    }
                    $('.slider-thumbnails .slick-slide, .slider-thumbnails .thumbnail-img').removeClass('slick-current slick-active active');
                    $(this).addClass('slick-current slick-active active');
                }
            });

            $('#quickViewModal').off('shown.bs.modal').on('shown.bs.modal', function () {
                if ($(".product-single-slider").hasClass('slick-initialized')) {
                    $(".product-single-slider").slick('setPosition');
                }
                if ($(".slider-thumbnails").hasClass('slick-initialized')) {
                    $(".slider-thumbnails").slick('setPosition');
                }
            });

            $("#quickViewModal").modal('show');
            $('#quickViewModal').animate({ opacity: 1 }, 150);
            $('.request-loader').removeClass('show');

            setTimeout(function () {
                if ($(".product-single-slider").hasClass('slick-initialized')) {
                    $(".product-single-slider").slick('setPosition');
                }
                if ($(".slider-thumbnails").hasClass('slick-initialized')) {
                    $(".slider-thumbnails").slick('setPosition');
                }
            }, 100);

            $('[data-bs-toggle="tooltip"]').tooltip('dispose');

            setTimeout(function () {
                $('[data-bs-toggle="tooltip"]').each(function () {
                    if ($(this).length) {
                        new bootstrap.Tooltip(this);
                    }
                });
            }, 100);
        },
        error: function (error) {
            $('.request-loader').removeClass('show');
        }
    });
});

$('#quickViewModal').on('hidden.bs.modal', function (e) {
    $.removeData($('.product-single-slider .slick-active img'), 'elevateZoom');
    $('.zoomContainer').remove();
    $('[data-bs-toggle="tooltip"]').tooltip('dispose');
});

$('#quickViewModal').on('shown.bs.modal', function () {
    Object.keys(variant).forEach(key => delete variant[key]);
    
    if ($(".product-single-slider").hasClass('slick-initialized')) {
        $(".product-single-slider").slick('setPosition');
    }
    if ($(".slider-thumbnails").hasClass('slick-initialized')) {
        $(".slider-thumbnails").slick('setPosition');
    }
});

$(document).ready(function () {
    totalPriceDetails(1);
    setTimeout(function () {
        cartDropdown();
    }, 1000);
});

$('body').on('click', '.product-variant', function () {
    var base_price = parseFloat($('#new-price').attr('data-base_price')) || (parseFloat($('#details_new-price').text()) || 0);
    var price = base_price;
    if ($('#details_old-price').length > 0) {
        var old_price = $('#details_old-price').attr('data-old_price') || $('#details_old-price').text();
    }
    var quantity = $("input[name='cart-amount']").val() || 1;
    let errorCount = 0;
    let errMessage = [];

    var $ul_parent = $('#variantListULDetails');
    var $li_parent = $ul_parent.find('.list-item');
    var hasVariantPrice = false;
    $li_parent.each(function () {
        var $ul_child = $(this).find('.variantUL');
        var $li_child_input = $ul_child.find('li input:checked');

        $li_child_input.each(function () {
            var value = $(this).val();
            var values = value.split(":");
            if (parseFloat(values[2]) < quantity) {
                return false;
            } else {
                var vPrice = parseFloat(values[1]);
                if (vPrice > 0) {
                    price = vPrice;
                    hasVariantPrice = true;
                    if ($('#details_old-price').length > 0) {
                        old_price = vPrice;
                    }
                }
            }
        });
    });

    if (!hasVariantPrice && base_price > 0) {
        price = base_price;
    }

    var total_price = price * quantity;
    total_price = total_price.toFixed(2);
    $('#final-price').val(total_price);

    //show total price in as price
    if ($('#new-price').length > 0) {
        $('#new-price').text(total_price);
    }
    if ($('#details_new-price').length > 0) {
        $('#details_new-price').text(total_price);
    }

    //show total old price
    if ($('#details_old-price').length > 0) {
        var total_old_price = old_price * quantity;
        $('#details_old-price').text(total_old_price.toFixed(2));
    }
});


function totalPriceDetails(qty) {
    if ($('#old-price').length > 0) {
        var old_price = parseFloat($('#old-price').attr('data-old_price'));
    }

    qty = qty.toString().length > 0 ? qty : 0;
    var variant_price = [];
    var variant_flag = 0;
    stErr = 0;
    stErrMsg = []

    var $ul_parent = $('#variantListUL');
    var $li_parent = $ul_parent.find('.list-item');
    Object.keys(variant).forEach(function (k) { delete variant[k]; });

    $li_parent.each(function (i, li) {
        var variant_name = $(this).data('variant_name');
        if (!variant_name && variant_name !== 0) {
            variant_name = 'Option_' + ($(this).data('variation_id') || (i + 1));
        }
        variant_name = String(variant_name);
        var $ul_child = $(this).find('.variantUL');
        var $li_child_input = $ul_child.find('li input:checked');

        $li_child_input.each(function (j, li) {
            var selected_variant = $(this).val();
            /*user data-variant_name price to avoid split.*/

            var v = selected_variant.split(":");

            variant[variant_name] = {
                'name': v[0],
                'price': parseFloat(v[1]),
                'stock': parseFloat(v[2]),
                'option_id': parseInt(v[3]),
                'variation_id': parseInt(v[4]),
            };

            variant_price.push(parseFloat(v[1]));
            if (parseFloat(v[2]) < qty) {
                stErrMsg.push(variant_name + ' : ' + v[0] + " ; " + stock_unavailable);
                stErr = 1;
                return false;
            }
            return false;
        });
        variant_flag++;
    });

    var varSum = 0;
    for (var i = 0; i < variant_price.length; i++) {
        varSum += variant_price[i];
    }
    var total = varSum > 0 ? varSum : new_price;
    var old_total_base = varSum > 0 ? varSum : (($('#old-price').length > 0) ? old_price : 0);
    if ($('#old-price').length > 0) {
        old_price = old_total_base;
    }
    total = total.toFixed(2) * parseInt(qty);
    total = total.toFixed(2);
    $('#final-price').val(total);

    //show total price in as price
    if ($('#new-price').length > 0) {
        $('#new-price').text(total);
    }

    //show total old price
    if ($('#old-price').length > 0) {
        var total_old_price = old_price * parseInt(qty);
        $('#old-price').text('');
        $('#old-price').text(total_old_price.toFixed(2));
    }

    return total;
}

function addToCartDetails() {
    $(".request-loader").addClass("show");
    let $input = $(".item_quantity input");
    let qty = parseInt($input.val());
    let item_id = $('#item_id').val();
    let url = mainurl + "/add-to-cart/" + item_id;
    let final_price = totalPriceDetails(qty);

    if (stErr > 0) {
        stErrMsg.forEach(msg => {
            toastr["error"](msg);
        });
        $(".request-loader").removeClass("show");
    } else {
        let cartUrl = url;

        $.get(cartUrl + ',,,' + qty + ',,,' + final_price + ',,,' + JSON.stringify(variant), function (res) {
            if (res.message) {
                toastr["success"](res.message);
                $("#cartQuantity").load(location.href + " #cartQuantity");
                $("#quickViewModal").modal('hide');
                $("#variationModal").modal('hide');
                $("#cartIconWrapper").load(location.href + " #cartIconWrapper>*", "");
                cartDropdown(true);
            } else {
                toastr["error"](res.error);
            }
            $(".request-loader").removeClass("show");
        });
    }
}

//for product detail page
function addToCartDetails2() {
    var $variantRows = $('#variantListULDetails .variant-group-row, #variantListULDetails .list-item');
    if ($variantRows.length > 0) {
        var unselected = false;
        $variantRows.each(function() {
            if ($(this).find('.variantUL li input:checked').length === 0) {
                unselected = true;
                return false;
            }
        });
        if (unselected) {
            var msg = (typeof select_a_variant !== 'undefined' && select_a_variant) ? select_a_variant : "Select the variant to buy the product";
            toastr["error"](msg);
            var $target = $('#variantListULDetails');
            if ($target.length) {
                $('html, body').animate({
                    scrollTop: $target.offset().top - 120
                }, 400);
            }
            return;
        }
    }

    $(".request-loader").addClass("show");
    let $input = $(".item_quantity_details input");
    let qty = parseInt($input.val());
    let item_id = $('#details_item_id').val();
    let url = mainurl + "/add-to-cart/" + item_id;
    let final_price = totalPriceDetails2(qty);

    if (stErr > 0) {
        stErrMsg.forEach(msg => {
            toastr["error"](msg);
        });
        $(".request-loader").removeClass("show");
    } else {
        let cartUrl = url;

        $.get(cartUrl + ',,,' + qty + ',,,' + final_price + ',,,' + JSON.stringify(variant), function (res) {
            if (res.message) {
                toastr["success"](res.message);
                $("#cartQuantity").load(location.href + " #cartQuantity");
                $("#quickViewModal").modal('hide');
                $("#variationModal").modal('hide');
                $("#cartIconWrapper").load(location.href + " #cartIconWrapper>*", "");
                cartDropdown(true);
            } else {
                toastr["error"](res.error);
            }
            $(".request-loader").removeClass("show");
        });
    }
}

$(document).on("click", ".item_quantity .plus", function () {
    let $input = $(".item_quantity input");
    let currval = parseInt($input.val());
    let newval = currval + 1;
    $input.val(newval);
    totalPriceDetails(newval);

});
$(document).on("click", ".item_quantity .minus", function () {
    let $input = $(".item_quantity input");
    let currval = parseInt($input.val());
    if (currval > 1) {
        let newval = currval - 1;
        $input.val(newval);
        totalPriceDetails(newval);
    }
});

$(document).on("click change", ".variantUL input[type=radio], input.product-variant", function () {
    let $input = $(".item_quantity input");
    if ($input.length > 0 && typeof totalPriceDetails === 'function') {
        let currval = parseInt($input.val()) || 1;
        totalPriceDetails(currval);
    }
});


/*************************************
 * for product details
 */
$(document).on("click", ".item_quantity_details .plus", function () {
    let $input = $(".item_quantity_details input");
    let currval = parseInt($input.val());
    let newval = currval + 1;
    $input.val(newval);
    totalPriceDetails2(newval);

});


$(document).on("click", ".item_quantity_details .minus", function () {
    let $input = $(".item_quantity_details input");
    let currval = parseInt($input.val());
    if (currval > 1) {
        let newval = currval - 1;
        $input.val(newval);
        totalPriceDetails2(newval);
    }
});

//function for product details page
function totalPriceDetails2(qty) {
    var previous_price = 0;
    qty = qty.toString().length > 0 ? qty : 0;
    var variant_price = [];
    var variant_flag = 0;
    stErr = 0;
    stErrMsg = []

    var $ul_parent = $('#variantListULDetails');
    var $li_parent = $ul_parent.find('.list-item');
    Object.keys(variant).forEach(function (k) { delete variant[k]; });

    $li_parent.each(function (i, li) {
        var variant_name = $(this).data('variant_name');
        if (!variant_name && variant_name !== 0) {
            variant_name = 'Option_' + ($(this).data('variation_id') || (i + 1));
        }
        variant_name = String(variant_name);
        var $ul_child = $(this).find('.variantUL');
        var $li_child_input = $ul_child.find('li input:checked');

        $li_child_input.each(function (j, li) {
            var selected_variant = $(this).val();
            /*user data-variant_name price to avoid split.*/

            var v = selected_variant.split(":");

            variant[variant_name] = {
                'name': v[0],
                'price': parseFloat(v[1]),
                'stock': parseFloat(v[2]),
                'option_id': parseInt(v[3]),
                'variation_id': parseInt(v[4]),
            };

            variant_price.push(parseFloat(v[1]));
            if (parseFloat(v[2]) < qty) {
                stErrMsg.push(variant_name + ' : ' + v[0] + " ; " + stock_unavailable);
                stErr = 1;
                return false;
            }
            return false;
        });
        variant_flag++;
    });

    var varSum = 0;
    for (var i = 0; i < variant_price.length; i++) {
        varSum += variant_price[i];
    }
    var total = varSum > 0 ? varSum : detail_new_price;
    var old_total = varSum > 0 ? varSum : detail_old_price;
    total = total.toFixed(2) * parseInt(qty);
    total = total.toFixed(2);
    $('#details_final-price').val(total);

    var totalNum = parseFloat(total);
    var totalOldPrice = parseFloat((old_total * parseInt(qty)).toFixed(2));

    //show total price in as price
    if ($('#details_new-price').length > 0) {
        $('#details_new-price').text(total);
    }

    //show total old price
    if ($('#details_old-price').length > 0) {
        $('#details_old-price').text(totalOldPrice.toFixed(2));
    }

    // Update Buy Now card prices & savings dynamically
    var $buyNowCol = $('.buy-now-price-col');
    if ($buyNowCol.length > 0) {
        var sym = $buyNowCol.data('curr-symbol') || '';
        var pos = $buyNowCol.data('curr-pos') || 'left';
        var formatBuyPrice = function (val) {
            var formatted = parseFloat(val).toFixed(2);
            return pos === 'right' ? (formatted + sym) : (sym + formatted);
        };
        if ($('#buy_now_current_price').length > 0) {
            $('#buy_now_current_price').text(formatBuyPrice(totalNum));
        }
        if ($('#buy_now_old_price').length > 0) {
            if (totalOldPrice > totalNum) {
                $('#buy_now_old_price').text(formatBuyPrice(totalOldPrice)).removeClass('d-none');
            } else {
                $('#buy_now_old_price').addClass('d-none');
            }
        }
        if ($('#buy_now_save_tag').length > 0) {
            if (totalOldPrice > totalNum) {
                var savings = totalOldPrice - totalNum;
                $('#buy_now_save_tag').text('Save ' + formatBuyPrice(savings)).removeClass('d-none');
            } else {
                $('#buy_now_save_tag').addClass('d-none');
            }
        }
    }

    return total;
}


$(document).on("click change", "#variantListULDetails input[type=radio], input.product-variant", function () {
    let $input = $(".item_quantity_details input");
    let currval = parseInt($input.val()) || 1;
    totalPriceDetails2(currval);
});
$(document).on("input", ".item_quantity_details input", function () {
    let currval = parseInt($(this).val()) || 1;
    totalPriceDetails2(currval);
});
/*************************************
 * for product details end
 *************************************/

function cartDropdown(openDrawer = false) {
    let route = mainurl + '/cart/dropdown';
    $.ajaxSetup({
        headers: {
            'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
        }
    });
    $.ajax({
        url: route,
        method: 'GET',
        success: function (data) {
            cartDropdownCount();
            $("#cart-dropdown-header").html('');
            $("#cart-dropdown-header").append(data);
            $("#cart-dropdown-mobile").html('');
            $("#cart-dropdown-mobile").append(data);
            if (openDrawer) {
                $("#cart-dropdown-mobile").addClass("active");
                $(".cart-sidebar-overlay").addClass("active");
            }
        },
        error: function (error) {
        }
    });


}


function cartDropdownCount() {
    let route = mainurl + '/cart/dropdown/count';
    $.ajaxSetup({
        headers: {
            'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
        }
    });
    $.ajax({
        url: route,
        method: 'POST',
        success: function (data) {
            $(".cart-dropdown-count").text(data);
        },
        error: function (error) {
        }
    });
}


function compareCount() {
    let route = mainurl + '/compare/count';
    $.ajaxSetup({
        headers: {
            'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
        }
    });
    $.ajax({
        url: route,
        method: 'POST',
        success: function (data) {
            $("#compare-count").text(data);
        },
        error: function (error) {
        }
    });
}

function wishlistCount() {
    let route = mainurl + '/wishlist/count';
    $.ajaxSetup({
        headers: {
            'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
        }
    });
    $.ajax({
        url: route,
        method: 'POST',
        success: function (data) {
            $(".wishlist-count").text(data);
        },
        error: function (error) {
        }
    });
}


function currency_changer(value, item_id) {

    var result = 0;
    $.get(mainurl + '/item-variation-converter/' + value + '/' + item_id, function (data) {
        result = parseFloat(data);
    });
    return result;
}

function cccc(value) {
    return value;
}

/* *************************************
 * Cart page start
 * *************************************/
$(document).on('click', '.shopping-area .shopping-table .quantity-down', function () {
    // Find the input field in the same container
    let $input = $(this).siblings('input.cart_qty');
    let currval = parseInt($input.val());

    // Decrease the quantity if it's greater than 1
    if (currval > 1) {
        let newval = currval - 1;
        $input.val(newval);
        var url = $("#cartUpdate").attr('data-href');
        updateQuantity(url);
    }
});

$(document).on('click', '.shopping-area .shopping-table .quantity-up', function () {
    let $input = $(this).siblings('input.cart_qty');
    let currval = parseInt($input.val());
    let newval = currval + 1;
    $input.val(newval);
    var url = $("#cartUpdate").attr('data-href');
    updateQuantity(url);
});

//=============== cart update js start ==========================//
$(document).on('click', '#cartUpdate', function (e) {
    e.preventDefault();
    $('.request-loader').addClass('show');
    let cartqty = [];
    let cartUpdateUrl = $(this).attr('data-href');
    $(".cart_qty").each(function () {
        cartqty.push($(this).val());
    })
    let formData = new FormData();
    let i = 0;
    for (i = 0; i < cartqty.length; i++) {
        formData.append('qty[]', cartqty[i]);
    }

    $.ajaxSetup({
        headers: {
            'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
        }
    });

    $.ajax({
        type: "POST",
        url: cartUpdateUrl,
        data: formData,
        processData: false,
        contentType: false,
        success: function (data) {
            $(".request-loader").removeClass("show");
            if (data.message) {
                $("#refreshDiv").load(location.href + " #refreshDiv");
                $("#cartQuantity").load(location.href + " #cartQuantity");
                $("#cartIconWrapper").load(location.href + " #cartIconWrapper");
                toastr["success"](data.message);
            } else {
                $("#refreshDiv").load(location.href + " #refreshDiv");
                $("#cartQuantity").load(location.href + " #cartQuantity");
                $("#cartIconWrapper").load(location.href + " #cartIconWrapper");
                data.forEach(msg => {
                    toastr["error"](msg);
                });
            }
            $('.request-loader').removeClass('show');
        }
    });
})

$(document).on('blur', '.cart_qty', function () {
    var url = $("#cartUpdate").attr('data-href');
    updateQuantity(url);
})

function updateQuantity(url) {
    let cartqty = [];
    let cartUpdateUrl = url;
    $(".cart_qty").each(function () {
        cartqty.push($(this).val());
    })
    let formData = new FormData();
    let i = 0;
    for (i = 0; i < cartqty.length; i++) {
        formData.append('qty[]', cartqty[i]);
    }

    $.ajaxSetup({
        headers: {
            'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
        }
    });

    $.ajax({
        type: "POST",
        url: cartUpdateUrl,
        data: formData,
        processData: false,
        contentType: false,
        success: function (data) {
            if (data.message) {
                $("#refreshDiv").load(location.href + " #refreshDiv");
                $("#cartQuantity").load(location.href + " #cartQuantity");
                $("#cartIconWrapper").load(location.href + " #cartIconWrapper");
            } else {
                $("#refreshDiv").load(location.href + " #refreshDiv");
                $("#cartQuantity").load(location.href + " #cartQuantity");
                $("#cartIconWrapper").load(location.href + " #cartIconWrapper");
                data.forEach(msg => {
                    toastr["error"](msg);
                });
            }
        }
    });
}

/* *************************************
 * Cart page end
 * *************************************/
