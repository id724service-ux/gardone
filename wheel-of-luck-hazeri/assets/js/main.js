/**
 * Main JavaScript file for Wheel of Luck plugin
 */

jQuery(document).ready(function($) {
    let theWheel = null;
    let userData = null;
    
    // Initialize the plugin
    init();
    
    function init() {
        // Handle registration form submission
        $('#wol-register-form').on('submit', handleRegistration);
        
        // Handle spin button click
        $('#wol-spin-btn').on('click', handleSpin);
        
        // Handle reset button click
        $('#wol-reset-btn').on('click', handleReset);
        
        // Mobile number input formatting
        $('#wol-mobile').on('input', formatMobileInput);
    }
    
    function handleRegistration(e) {
        e.preventDefault();
        
        const $form = $(this);
        const $submitBtn = $form.find('button[type="submit"]');
        const $btnText = $submitBtn.find('.wol-btn-text');
        const $btnLoading = $submitBtn.find('.wol-btn-loading');
        const $message = $('#wol-form-message');
        
        // Get form data
        const name = $('#wol-name').val().trim();
        const mobile = $('#wol-mobile').val().trim();
        
        // Client-side validation
        if (!name) {
            showMessage($message, wol_ajax.messages.name_required, 'error');
            return;
        }
        
        if (!mobile) {
            showMessage($message, wol_ajax.messages.mobile_required, 'error');
            return;
        }
        
        if (!validateMobile(mobile)) {
            showMessage($message, wol_ajax.messages.mobile_invalid, 'error');
            return;
        }
        
        // Show loading state
        $btnText.hide();
        $btnLoading.show();
        $submitBtn.prop('disabled', true);
        
        // Send AJAX request
        $.ajax({
            url: wol_ajax.ajax_url,
            type: 'POST',
            data: {
                action: 'wol_register',
                name: name,
                mobile: mobile,
                nonce: wol_ajax.nonce
            },
            success: function(response) {
                if (response.success) {
                    userData = {
                        name: name,
                        mobile: mobile
                    };
                    
                    // Hide form and show wheel
                    $('#wol-registration-form').fadeOut(300, function() {
                        $('#wol-welcome-message').text('خوش آمدید ' + response.data.name + '! روی دکمه چرخش کلیک کنید');
                        $('#wol-wheel-container').fadeIn(300, function() {
                            initializeWheel();
                        });
                    });
                } else {
                    showMessage($message, response.data, 'error');
                }
            },
            error: function() {
                showMessage($message, wol_ajax.messages.error_occurred, 'error');
            },
            complete: function() {
                // Reset button state
                $btnText.show();
                $btnLoading.hide();
                $submitBtn.prop('disabled', false);
            }
        });
    }
    
    function handleSpin(e) {
        e.preventDefault();
        
        if (!theWheel || theWheel.isSpinning) {
            return;
        }
        
        const $spinBtn = $(this);
        const $btnText = $spinBtn.find('.wol-btn-text');
        const $btnLoading = $spinBtn.find('.wol-btn-loading');
        
        // Show loading state
        $btnText.hide();
        $btnLoading.show();
        $spinBtn.prop('disabled', true);
        
        // Send spin request
        $.ajax({
            url: wol_ajax.ajax_url,
            type: 'POST',
            data: {
                action: 'wol_spin',
                nonce: wol_ajax.nonce
            },
            success: function(response) {
                if (response.success) {
                    // Stop wheel at the winning segment
                    theWheel.stopAt(response.data.prize_number);
                    
                    // Show result after animation completes
                    setTimeout(function() {
                        showResult(response.data.prize_text);
                    }, 4000); // Wait for animation to complete
                } else {
                    alert(response.data);
                    // Reset button state
                    $btnText.show();
                    $btnLoading.hide();
                    $spinBtn.prop('disabled', false);
                }
            },
            error: function() {
                alert(wol_ajax.messages.error_occurred);
                // Reset button state
                $btnText.show();
                $btnLoading.hide();
                $spinBtn.prop('disabled', false);
            }
        });
    }
    
    function handleReset(e) {
        e.preventDefault();
        
        // Reset the interface
        $('#wol-result-container').fadeOut(300);
        $('#wol-wheel-container').fadeOut(300, function() {
            $('#wol-registration-form').fadeIn(300);
        });
        
        // Reset form
        $('#wol-register-form')[0].reset();
        $('#wol-form-message').hide();
        
        // Reset wheel
        if (theWheel) {
            theWheel.reset();
            theWheel = null;
        }
        
        userData = null;
    }
    
    function initializeWheel() {
        // Get prizes from server
        $.ajax({
            url: wol_ajax.ajax_url,
            type: 'POST',
            data: {
                action: 'wol_get_prizes',
                nonce: wol_ajax.nonce
            },
            success: function(response) {
                if (response.success) {
                    createWheel(response.data);
                }
            },
            error: function() {
                console.error('Failed to load prizes');
            }
        });
    }
    
    function createWheel(segments) {
        theWheel = new Winwheel({
            canvasId: 'wol-canvas',
            numSegments: 12,
            centerX: 200,
            centerY: 200,
            outerRadius: 180,
            textFontSize: 12,
            textFontFamily: 'Arial, sans-serif',
            segments: segments,
            responsive: true,
            animation: {
                type: 'spinToStop',
                duration: 4,
                spins: 8,
                callbackFinished: function(indicatedSegment) {
                    // Animation finished callback
                    console.log('Wheel stopped at:', indicatedSegment.text);
                }
            }
        });
    }
    
    function showResult(prizeText) {
        $('#wol-prize-display').html('<h4>' + prizeText + '</h4>');
        $('#wol-result-container').fadeIn(300);
        
        // Hide spin button
        $('#wol-spin-btn').hide();
    }
    
    function validateMobile(mobile) {
        const mobileRegex = /^09\d{9}$/;
        return mobileRegex.test(mobile);
    }
    
    function formatMobileInput(e) {
        let value = $(this).val().replace(/\D/g, ''); // Remove non-digits
        
        if (value.length > 11) {
            value = value.substring(0, 11);
        }
        
        if (value.length > 0 && !value.startsWith('09')) {
            if (value.startsWith('9')) {
                value = '0' + value;
            } else if (!value.startsWith('0')) {
                value = '09' + value;
            }
        }
        
        $(this).val(value);
    }
    
    function showMessage($element, message, type) {
        $element.removeClass('wol-message-success wol-message-error')
                .addClass('wol-message-' + type)
                .text(message)
                .fadeIn(300);
        
        // Auto hide after 5 seconds
        setTimeout(function() {
            $element.fadeOut(300);
        }, 5000);
    }
});