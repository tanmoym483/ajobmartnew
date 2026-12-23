
/*
 * Ajobmart shared frontend script
 *
 * Required:
 * - jQuery
 * - SweetAlert2
 * - Bootstrap JS
 * - Swiper JS (home banner pages only)
 * - AJOBMART_CONFIG
 *
 * Unified authentication:
 * - checkCustomer
 * - sendLoginOtp
 * - verifyLoginOtp
 * - sendUnifiedRegistrationOtp
 * - verifyUnifiedRegistrationOtp
 * - completeUnifiedRegistration
 *
 * Existing:
 * - login
 * - sendForgotPasswordOtp
 * - verifyForgotPasswordOtp
 * - resetPassword
 * - syncGuestCart
 */

(function ($, window, document) {
    'use strict';

    /* =====================================================
       COMMON HELPERS
    ===================================================== */

    function ajGetConfig() {
        if (!window.AJOBMART_CONFIG) {
            console.error('AJOBMART_CONFIG is missing.');
            return null;
        }

        return window.AJOBMART_CONFIG;
    }

    function ajRequest(url, data) {
        const config = ajGetConfig();

        if (!config || !url) {
            return $.Deferred().reject({
                responseJSON: {
                    message: 'Authentication configuration is missing.'
                }
            }).promise();
        }

        data = data || {};

        if (config.csrfName && config.csrfHash) {
            data[config.csrfName] = config.csrfHash;
        }

        return $.ajax({
            url: url,
            type: 'POST',
            dataType: 'json',
            data: data,
            xhrFields: {
                withCredentials: true
            }
        }).then(function (response) {

            // Update CSRF values if the backend returns refreshed values.
            if (response && response.csrfName && response.csrfHash) {
                config.csrfName = response.csrfName;
                config.csrfHash = response.csrfHash;
            }

            return response;
        });
    }

    function ajGetError(xhr, fallback) {
        return xhr?.responseJSON?.message ||
            xhr?.responseJSON?.messages?.error ||
            fallback ||
            'Something went wrong. Please try again.';
    }

    function ajShowError(message) {
        Swal.showValidationMessage(message);
    }

    function ajIdentifierType(identifier) {
        identifier = String(identifier || '').trim();

        if (/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(identifier)) {
            return 'email';
        }

        if (/^[0-9]{10}$/.test(identifier)) {
            return 'mobile';
        }

        if (/^AJM[A-Z0-9]{1,27}$/i.test(identifier)) {
            return 'user_id';
        }

        return 'invalid';
    }

    function ajNormalizeIdentifier(identifier) {
        identifier = String(identifier || '').trim();

        if (ajIdentifierType(identifier) === 'email') {
            return identifier.toLowerCase();
        }

        return identifier;
    }

    function ajLoginSuccess(response) {
        const config = ajGetConfig();

        if (!response || !response.status) {
            Swal.fire({
                icon: 'error',
                title: 'Login Failed',
                text: response?.message || 'Unable to login.'
            });
            return;
        }

        const buyNowUrl = window.ajLoginReturnUrl ||
            sessionStorage.getItem('ajBuyNowReturnUrl');

        // Normal login.
        if (window.ajLoginReturnToCart !== true && !buyNowUrl) {
            window.location.href =
                response.redirect || config.urls.home;
            return;
        }

        // Guest checkout login: synchronize cart first.
        window.ajSyncGuestCartAfterLogin()
            .then(function () {

                window.ajLoginReturnToCart = false;
                window.ajLoginReturnUrl = null;

                sessionStorage.removeItem('ajBuyNowReturnUrl');

                window.location.href =
                    buyNowUrl || config.urls.checkout;

            })
            .catch(function (error) {

                console.error('Guest cart synchronization:', error);

                Swal.fire({
                    icon: 'error',
                    title: 'Cart Sync Failed',
                    text: error.message ||
                        'Unable to save your cart. Please try again.'
                });
            });
    }

    function ajIsExistingCustomer(response) {
        if (!response) {
            return false;
        }

        if (typeof response.exists === 'boolean') {
            return response.exists;
        }

        if (typeof response.customer_exists === 'boolean') {
            return response.customer_exists;
        }

        if (typeof response.is_registered === 'boolean') {
            return response.is_registered;
        }

        return false;
    }


    /* =====================================================
       HOME BANNER SWIPER
    ===================================================== */

    if (
        typeof Swiper !== 'undefined' &&
        document.querySelector('.aj-home-banner-swiper')
    ) {
        new Swiper('.aj-home-banner-swiper', {

            slidesPerView: 1,
            slidesPerGroup: 1,
            spaceBetween: 10,
            loop: true,

            autoplay: {
                delay: 4000,
                disableOnInteraction: false
            },

            pagination: {
                el: '.aj-home-banner-swiper .swiper-pagination',
                clickable: true
            },

            breakpoints: {
                576: {
                    slidesPerView: 2,
                    slidesPerGroup: 2,
                    spaceBetween: 12
                },

                992: {
                    slidesPerView: 3,
                    slidesPerGroup: 3,
                    spaceBetween: 15
                }
            }
        });
    }


    /* =====================================================
       OPEN LOGIN FROM PROFILE MODAL
    ===================================================== */

    $(document).on('click', '#ajLoginRegisterBtn', function (e) {

        e.preventDefault();

        const profileModalElement =
            document.getElementById('profileModal');

        if (profileModalElement && window.bootstrap) {

            const profileModal =
                bootstrap.Modal.getInstance(profileModalElement);

            if (profileModal) {
                profileModal.hide();
            }
        }

        setTimeout(function () {
            window.showLoginPopup();
        }, 700);
    });


    /* =====================================================
       STEP 1: IDENTIFIER POPUP
       User ID / Email / Mobile
    ===================================================== */

    window.showLoginPopup = function () {

        Swal.fire({

            title: 'Welcome to Ajobmart',

            html: `
                <div class="aj-login-scroll">
                    <div class="aj-login-form">

                        <div class="aj-login-icon">
                            <i class="bi bi-person-circle"></i>
                        </div>

                        <p class="aj-login-subtitle">
                            Enter your User ID, Email or Mobile number
                        </p>

                        <div class="aj-login-input-group">
                            <i class="bi bi-person"></i>

                            <input
                                type="text"
                                id="ajLoginIdentifier"
                                class="aj-login-input"
                                placeholder="User ID / Email / Mobile"
                                autocomplete="username"
                            >
                        </div>

                    </div>
                </div>
            `,

            showCloseButton: true,
            closeButtonHtml: '<i class="bi bi-x-lg"></i>',
            closeButtonAriaLabel: 'Close login',

            confirmButtonText:
                '<i class="bi bi-arrow-right-circle"></i> Continue',

            showCancelButton: false,
            focusConfirm: false,

            allowOutsideClick: () => !Swal.isLoading(),
            allowEscapeKey: true,
            showLoaderOnConfirm: true,

            customClass: {
                popup: 'aj-login-swal',
                closeButton: 'aj-login-close',
                confirmButton: 'aj-login-confirm'
            },

            didOpen: function () {
                setTimeout(function () {
                    $('#ajLoginIdentifier').trigger('focus');
                }, 100);
            },

            preConfirm: function () {

                const identifier = ajNormalizeIdentifier(
                    $('#ajLoginIdentifier').val()
                );

                const type = ajIdentifierType(identifier);

                if (!identifier) {
                    ajShowError(
                        'Please enter your User ID, Email or Mobile number.'
                    );
                    return false;
                }

                if (type === 'invalid') {
                    ajShowError(
                        'Enter a valid email, 10-digit mobile number or Ajobmart User ID.'
                    );
                    return false;
                }

                return ajRequest(
                    ajGetConfig().urls.checkCustomer,
                    {
                        identifier: identifier
                    }
                ).then(function (response) {

                    if (!response.status) {
                        ajShowError(
                            response.message ||
                            'Unable to verify this account.'
                        );
                        return false;
                    }

                    return {
                        identifier: identifier,
                        identifierType: type,
                        response: response
                    };

                }).catch(function (xhr) {

                    ajShowError(
                        ajGetError(xhr, 'Unable to check your account.')
                    );

                    return false;
                });
            }

        }).then(function (result) {

            if (!result.isConfirmed || !result.value) {
                return;
            }

            const data = result.value;

            if (ajIsExistingCustomer(data.response)) {

                ajShowExistingCustomerLogin(
                    data.identifier,
                    data.identifierType
                );

            } else {

                // User ID is only an existing-customer identifier.
                if (data.identifierType === 'user_id') {
                    Swal.fire({
                        icon: 'error',
                        title: 'Account Not Found',
                        text: 'Please check your Ajobmart User ID.'
                    });
                    return;
                }

                ajStartRegistration(data.identifier);
            }
        });
    };


    /* =====================================================
       STEP 2: EXISTING CUSTOMER LOGIN
       Password OR OTP
    ===================================================== */

    function ajShowExistingCustomerLogin(identifier, identifierType) {

        Swal.fire({

            title: 'Login to Ajobmart',

            html: `
                <div class="aj-login-scroll">
                    <div class="aj-login-form">

                        <div class="aj-login-icon">
                            <i class="bi bi-person-check"></i>
                        </div>

                        <p class="aj-login-subtitle">
                            Account found for
                        </p>

                        <p class="fw-bold mb-3">
                            ${$('<div>').text(identifier).html()}
                        </p>

                        <div class="aj-login-input-group">
                            <i class="bi bi-lock"></i>

                            <input
                                type="password"
                                id="ajLoginPassword"
                                class="aj-login-input"
                                placeholder="Enter password"
                                autocomplete="current-password"
                            >

                            <button
                                type="button"
                                class="aj-password-toggle"
                                id="ajTogglePassword"
                                aria-label="Show password"
                            >
                                <i class="bi bi-eye"></i>
                            </button>
                        </div>

                        <div class="aj-login-forgot">
                            <a
                                href="javascript:void(0);"
                                id="ajForgotPassword"
                            >
                                Forgot Password?
                            </a>
                        </div>

                        <div class="mt-3">
                            <button
                                type="button"
                                id="ajLoginWithOtpBtn"
                                class="aj-register-action-btn"
                            >
                                <i class="bi bi-shield-lock"></i>
                                Login with OTP
                            </button>
                        </div>

                        <div class="mt-3">
                            <a
                                href="javascript:void(0);"
                                id="ajChangeLoginIdentifier"
                            >
                                Use another account
                            </a>
                        </div>

                    </div>
                </div>
            `,

            showCloseButton: true,
            closeButtonHtml: '<i class="bi bi-x-lg"></i>',

            confirmButtonText:
                '<i class="bi bi-box-arrow-in-right"></i> Login',

            showCancelButton: false,
            focusConfirm: false,

            allowOutsideClick: () => !Swal.isLoading(),
            showLoaderOnConfirm: true,

            customClass: {
                popup: 'aj-login-swal',
                closeButton: 'aj-login-close',
                confirmButton: 'aj-login-confirm'
            },

            didOpen: function () {

                $('#ajLoginPassword').trigger('focus');

                $('#ajTogglePassword').on('click', function (e) {

                    e.preventDefault();

                    const input = $('#ajLoginPassword');
                    const icon = $(this).find('i');

                    const showing = input.attr('type') === 'text';

                    input.attr(
                        'type',
                        showing ? 'password' : 'text'
                    );

                    icon.toggleClass('bi-eye', showing);
                    icon.toggleClass('bi-eye-slash', !showing);

                    $(this).attr(
                        'aria-label',
                        showing ? 'Show password' : 'Hide password'
                    );
                });

                $('#ajForgotPassword').on('click', function (e) {
                    e.preventDefault();
                    Swal.close();

                    setTimeout(function () {
                        window.showForgotPasswordPopup();
                    }, 250);
                });

                $('#ajLoginWithOtpBtn').on('click', function (e) {
                    e.preventDefault();

                    const button = $(this);

                    button.prop('disabled', true)
                        .html(
                            '<i class="bi bi-hourglass-split"></i> Sending OTP...'
                        );

                    ajRequest(
                        ajGetConfig().urls.sendLoginOtp,
                        {
                            user: identifier
                        }
                    ).done(function (response) {

                        if (!response.status) {
                            button.prop('disabled', false)
                                .html(
                                    '<i class="bi bi-shield-lock"></i> Login with OTP'
                                );

                            ajShowError(
                                response.message || 'Unable to send login OTP.'
                            );
                            return;
                        }

                        Swal.close();

                        setTimeout(function () {
                            ajVerifyLoginOtp(identifier);
                        }, 250);

                    }).fail(function (xhr) {

                        button.prop('disabled', false)
                            .html(
                                '<i class="bi bi-shield-lock"></i> Login with OTP'
                            );

                        ajShowError(
                            ajGetError(xhr, 'Unable to send login OTP.')
                        );
                    });
                });

                $('#ajChangeLoginIdentifier').on('click', function (e) {
                    e.preventDefault();
                    Swal.close();

                    setTimeout(function () {
                        window.showLoginPopup();
                    }, 250);
                });
            },

            preConfirm: function () {

                const password = $('#ajLoginPassword').val();

                if (!password) {
                    ajShowError('Please enter your password.');
                    return false;
                }

                return ajRequest(
                    ajGetConfig().urls.login,
                    {
                        user: identifier,
                        password: password
                    }
                ).then(function (response) {

                    if (!response.status) {
                        ajShowError(
                            response.message || 'Customer login failed.'
                        );
                        return false;
                    }

                    return response;

                }).catch(function (xhr) {

                    ajShowError(
                        ajGetError(xhr, 'Unable to login. Please try again.')
                    );

                    return false;
                });
            }

        }).then(function (result) {

            if (result.isConfirmed && result.value?.status) {
                ajLoginSuccess(result.value);
            }
        });
    }


    /* =====================================================
       EXISTING CUSTOMER: VERIFY LOGIN OTP
    ===================================================== */

    function ajVerifyLoginOtp(identifier) {

        Swal.fire({

            title: 'Verify Login OTP',

            html: `
                <div class="aj-login-form">

                    <div class="aj-login-icon">
                        <i class="bi bi-shield-check"></i>
                    </div>

                    <p class="aj-login-subtitle">
                        Enter the 6-digit OTP sent to your registered contact.
                    </p>

                    <div class="aj-login-input-group">
                        <i class="bi bi-key"></i>

                        <input
                            type="text"
                            id="ajLoginOtp"
                            class="aj-login-input"
                            placeholder="Enter 6-digit OTP"
                            maxlength="6"
                            inputmode="numeric"
                            autocomplete="one-time-code"
                        >
                    </div>

                </div>
            `,

            confirmButtonText: 'Verify & Login',
            showCancelButton: true,
            focusConfirm: false,
            showLoaderOnConfirm: true,

            customClass: {
                popup: 'aj-login-swal',
                confirmButton: 'aj-login-confirm'
            },

            preConfirm: function () {

                const otp = $('#ajLoginOtp').val().trim();

                if (!/^[0-9]{6}$/.test(otp)) {
                    ajShowError('Please enter a valid 6-digit OTP.');
                    return false;
                }

                return ajRequest(
                    ajGetConfig().urls.verifyLoginOtp,
                    {
                        otp: otp
                    }
                ).then(function (response) {

                    if (!response.status) {
                        ajShowError(
                            response.message || 'Invalid OTP.'
                        );
                        return false;
                    }

                    return response;

                }).catch(function (xhr) {

                    ajShowError(
                        ajGetError(xhr, 'OTP verification failed.')
                    );

                    return false;
                });
            }

        }).then(function (result) {

            if (result.isConfirmed && result.value?.status) {
                ajLoginSuccess(result.value);
            }
        });
    }


    /* =====================================================
       STEP 3: NEW CUSTOMER REGISTRATION
    ===================================================== */

    function ajStartRegistration(identifier) {

        const identifierType = ajIdentifierType(identifier);

        let otpVerified = false;

        let resendTimer = null;

        const verifiedEmail =
            identifierType === 'email' ? identifier : '';

        const verifiedMobile =
            identifierType === 'mobile' ? identifier : '';

        const verifiedLabel =
            identifierType === 'email' ? 'email address' : 'mobile number';

        Swal.fire({

            title: 'Create Ajobmart Account',

            html: `
                <div class="aj-register-scroll">

                    <div class="aj-login-icon">
                        <i class="bi bi-person-plus"></i>
                    </div>

                    <p class="aj-login-subtitle">
                        Verify your ${verifiedLabel} to continue.
                    </p>

                    <!-- IDENTIFIER -->
                    <div class="aj-login-input-group">
                        <i class="bi ${
                            identifierType === 'email'
                                ? 'bi-envelope'
                                : 'bi-phone'
                        }"></i>

                        <input
                            type="text"
                            id="ajRegisterIdentifier"
                            class="aj-login-input"
                            value="${$('<div>').text(identifier).html()}"
                            readonly
                        >
                    </div>

                    <!-- SEND OTP -->
                    <button
                        type="button"
                        id="ajSendUnifiedRegisterOtp"
                        class="aj-register-action-btn"
                    >
                        <i class="bi bi-send"></i>
                        Send Verification OTP
                    </button>

                    <!-- OTP -->
                    <div id="ajUnifiedOtpSection" style="display:none;">

                        <div class="aj-login-input-group mt-3">
                            <i class="bi bi-key"></i>

                            <input
                                type="text"
                                id="ajUnifiedRegisterOtp"
                                class="aj-login-input"
                                placeholder="Enter 6-digit OTP"
                                maxlength="6"
                                inputmode="numeric"
                                autocomplete="one-time-code"
                            >
                        </div>

                        <button
                            type="button"
                            id="ajVerifyUnifiedRegisterOtp"
                            class="aj-register-action-btn"
                        >
                            <i class="bi bi-check-circle"></i>
                            Verify OTP
                        </button>

                        <div class="aj-otp-resend mt-2">
                            <span id="ajUnifiedOtpTimer"></span>

                            <a
                                href="javascript:void(0);"
                                id="ajResendUnifiedRegisterOtp"
                                style="display:none;"
                            >
                                Resend OTP
                            </a>
                        </div>

                    </div>

                    <!-- ACCOUNT DETAILS -->
                    <div id="ajUnifiedRegisterDetails" style="display:none;">

                        <hr>

                        <p class="text-success small fw-bold">
                            <i class="bi bi-check-circle-fill"></i>
                            Contact verified successfully.
                        </p>

                        <div class="aj-login-input-group">
                            <i class="bi bi-person"></i>

                            <input
                                type="text"
                                id="ajUnifiedRegisterName"
                                class="aj-login-input"
                                placeholder="Full name"
                                autocomplete="name"
                            >
                        </div>

                        <div class="aj-login-input-group">
                            <i class="bi bi-envelope"></i>

                            <input
                                type="email"
                                id="ajUnifiedRegisterEmail"
                                class="aj-login-input"
                                placeholder="Email address"
                                autocomplete="email"
                                value="${$('<div>').text(verifiedEmail).html()}"
                                ${verifiedEmail ? 'readonly' : ''}
                            >
                        </div>

                        <div class="aj-login-input-group">
                            <i class="bi bi-phone"></i>

                            <input
                                type="tel"
                                id="ajUnifiedRegisterMobile"
                                class="aj-login-input"
                                placeholder="10-digit mobile number"
                                maxlength="10"
                                inputmode="numeric"
                                autocomplete="tel"
                                value="${$('<div>').text(verifiedMobile).html()}"
                                ${verifiedMobile ? 'readonly' : ''}
                            >
                        </div>

                        <div class="aj-login-input-group">
                            <i class="bi bi-lock"></i>

                            <input
                                type="password"
                                id="ajUnifiedRegisterPassword"
                                class="aj-login-input"
                                placeholder="Create password"
                                autocomplete="new-password"
                            >
                        </div>

                        <div class="aj-login-input-group">
                            <i class="bi bi-lock-fill"></i>

                            <input
                                type="password"
                                id="ajUnifiedRegisterConfirmPassword"
                                class="aj-login-input"
                                placeholder="Confirm password"
                                autocomplete="new-password"
                            >
                        </div>

                        <div class="aj-login-input-group">
                            <i class="bi bi-person"></i>

                            <input
                                type="text"
                                id="ajUnifiedRegisterReference"
                                class="aj-login-input"
                                placeholder="Reference No. (Optional)"
                            >
                        </div>

                    </div>

                </div>
            `,

            showCloseButton: true,
            closeButtonHtml: '<i class="bi bi-x-lg"></i>',

            showConfirmButton: false,
            showCancelButton: true,
            cancelButtonText: 'Back to Login',

            allowOutsideClick: false,
            allowEscapeKey: true,

            customClass: {
                popup: 'aj-login-swal aj-register-swal',
                closeButton: 'aj-login-close',
                cancelButton: 'aj-login-register'
            },

            didOpen: function () {

                $('#ajSendUnifiedRegisterOtp').on('click', function () {

                    const button = $(this);

                    button.prop('disabled', true)
                        .html(
                            '<i class="bi bi-hourglass-split"></i> Sending...'
                        );

                    ajRequest(
                        ajGetConfig().urls.sendUnifiedRegistrationOtp,
                        {
                            identifier: identifier
                        }
                    ).done(function (response) {

                        if (!response.status) {
                            ajShowError(
                                response.message || 'Unable to send OTP.'
                            );
                            return;
                        }

                        $('#ajUnifiedOtpSection').slideDown();

                        button.hide();

                        $('#ajUnifiedRegisterOtp').trigger('focus');

                        startUnifiedRegistrationTimer();

                    }).fail(function (xhr) {

                        ajShowError(
                            ajGetError(xhr, 'Unable to send OTP.')
                        );

                    }).always(function () {

                        button.prop('disabled', false)
                            .html(
                                '<i class="bi bi-send"></i> Send Verification OTP'
                            );
                    });
                });


                $('#ajVerifyUnifiedRegisterOtp').on('click', function () {

                    const otp = $('#ajUnifiedRegisterOtp').val().trim();

                    if (!/^[0-9]{6}$/.test(otp)) {
                        ajShowError('Please enter the 6-digit OTP.');
                        return;
                    }

                    const button = $(this);

                    button.prop('disabled', true)
                        .html(
                            '<i class="bi bi-hourglass-split"></i> Verifying...'
                        );

                    ajRequest(
                        ajGetConfig().urls.verifyUnifiedRegistrationOtp,
                        {
                            identifier: identifier,
                            otp: otp
                        }
                    ).done(function (response) {

                        if (!response.status) {
                            ajShowError(
                                response.message || 'Invalid OTP.'
                            );
                            return;
                        }

                        otpVerified = true;

                        clearInterval(resendTimer);

                        $('#ajUnifiedOtpSection').slideUp();

                        $('#ajUnifiedRegisterDetails').slideDown();

                        $('#ajVerifyUnifiedRegisterOtp').hide();

                        $('#ajSendUnifiedRegisterOtp').hide();

                        $('.aj-register-swal .swal2-cancel').hide();

                        const actions = Swal.getActions();

                        if (actions &&
                            !document.getElementById('ajUnifiedCreateAccountBtn')) {

                            const createButton =
                                document.createElement('button');

                            createButton.type = 'button';
                            createButton.id = 'ajUnifiedCreateAccountBtn';
                            createButton.className =
                                'swal2-confirm aj-login-confirm';

                            createButton.innerHTML =
                                '<i class="bi bi-person-plus"></i> Create Account';

                            actions.prepend(createButton);
                        }

                    }).fail(function (xhr) {

                        ajShowError(
                            ajGetError(xhr, 'OTP verification failed.')
                        );

                    }).always(function () {

                        button.prop('disabled', false)
                            .html(
                                '<i class="bi bi-check-circle"></i> Verify OTP'
                            );
                    });
                });


                $('#ajResendUnifiedRegisterOtp').on('click', function () {

                    const button = $(this);

                    button.hide().text('Sending...');

                    ajRequest(
                        ajGetConfig().urls.sendUnifiedRegistrationOtp,
                        {
                            identifier: identifier
                        }
                    ).done(function (response) {

                        if (!response.status) {
                            ajShowError(
                                response.message || 'Unable to resend OTP.'
                            );
                            button.show().text('Resend OTP');
                            return;
                        }

                        Swal.resetValidationMessage();

                        startUnifiedRegistrationTimer();

                    }).fail(function (xhr) {

                        ajShowError(
                            ajGetError(xhr, 'Unable to resend OTP.')
                        );

                        button.show().text('Resend OTP');
                    });
                });


                function startUnifiedRegistrationTimer() {

                    let seconds = 60;

                    clearInterval(resendTimer);

                    $('#ajResendUnifiedRegisterOtp').hide();

                    $('#ajUnifiedOtpTimer')
                        .show()
                        .text('Resend OTP in ' + seconds + ' seconds');

                    resendTimer = setInterval(function () {

                        seconds--;

                        $('#ajUnifiedOtpTimer').text(
                            'Resend OTP in ' + seconds + ' seconds'
                        );

                        if (seconds <= 0) {

                            clearInterval(resendTimer);

                            $('#ajUnifiedOtpTimer').hide();

                            $('#ajResendUnifiedRegisterOtp')
                                .show()
                                .text('Resend OTP');
                        }

                    }, 1000);
                }


                // CREATE ACCOUNT
                $(document).on(
                    'click.ajUnifiedRegistration',
                    '#ajUnifiedCreateAccountBtn',
                    function () {

                        if (!otpVerified) {
                            ajShowError(
                                'Please verify your contact first.'
                            );
                            return;
                        }

                        const name = $('#ajUnifiedRegisterName')
                            .val().trim();

                        const email = $('#ajUnifiedRegisterEmail')
                            .val().trim().toLowerCase();

                        const mobile = $('#ajUnifiedRegisterMobile')
                            .val().trim();

                        const password = $(
                            '#ajUnifiedRegisterPassword'
                        ).val();

                        const confirmPassword = $(
                            '#ajUnifiedRegisterConfirmPassword'
                        ).val();

                        const reference = $(
                            '#ajUnifiedRegisterReference'
                        ).val().trim();

                        if (!name) {
                            ajShowError('Please enter your full name.');
                            return;
                        }

                        if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
                            ajShowError('Please enter a valid email address.');
                            return;
                        }

                        if (!/^[0-9]{10}$/.test(mobile)) {
                            ajShowError(
                                'Please enter a valid 10-digit mobile number.'
                            );
                            return;
                        }

                        if (!password || password.length < 6) {
                            ajShowError(
                                'Password must contain at least 6 characters.'
                            );
                            return;
                        }

                        if (password !== confirmPassword) {
                            ajShowError('Passwords do not match.');
                            return;
                        }

                        const createButton = $(
                            '#ajUnifiedCreateAccountBtn'
                        );

                        createButton.prop('disabled', true)
                            .html(
                                '<i class="bi bi-hourglass-split"></i> Creating Account...'
                            );

                        ajRequest(
                            ajGetConfig().urls.completeUnifiedRegistration,
                            {
                                identifier: identifier,
                                name: name,
                                email: email,
                                mobile: mobile,
                                password: password,
                                reference: reference
                            }
                        ).done(function (response) {

                            if (!response.status) {

                                ajShowError(
                                    response.message ||
                                    'Unable to create your account.'
                                );

                                return;
                            }

                            clearInterval(resendTimer);

                            $(document).off(
                                'click.ajUnifiedRegistration'
                            );

                            Swal.close();

                            Swal.fire({
                                icon: 'success',
                                title: 'Account Created!',
                                text: response.message ||
                                    'Your Ajobmart account has been created successfully.',
                                confirmButtonText: 'Login Now',
                                customClass: {
                                    popup: 'aj-login-swal',
                                    confirmButton: 'aj-login-confirm'
                                }
                            }).then(function () {

                                window.showLoginPopup();

                            });

                        }).fail(function (xhr) {

                            ajShowError(
                                ajGetError(
                                    xhr,
                                    'Unable to create your account.'
                                )
                            );

                        }).always(function () {

                            createButton.prop('disabled', false)
                                .html(
                                    '<i class="bi bi-person-plus"></i> Create Account'
                                );
                        });
                    }
                );
            }

        }).then(function (result) {

            clearInterval(resendTimer);

            $(document).off('click.ajUnifiedRegistration');

            if (result.dismiss === Swal.DismissReason.cancel) {

                setTimeout(function () {
                    window.showLoginPopup();
                }, 250);
            }
        });
    }


    /* =====================================================
       FORGOT PASSWORD
       Existing email OTP workflow preserved
    ===================================================== */

    window.showForgotPasswordPopup = function () {

        // STEP 1: Enter registered email.
        Swal.fire({

            title: 'Forgot Password?',

            html: `
                <p>Enter your registered email address.</p>

                <input
                    type="email"
                    id="ajForgotEmail"
                    class="swal2-input"
                    placeholder="Enter your email"
                    autocomplete="email"
                >
            `,

            confirmButtonText: 'Send OTP',
            showCancelButton: true,
            focusConfirm: false,

            preConfirm: function () {

                const email = $('#ajForgotEmail')
                    .val().trim().toLowerCase();

                if (!email) {
                    ajShowError('Please enter your email.');
                    return false;
                }

                return ajRequest(
                    ajGetConfig().urls.sendForgotPasswordOtp,
                    {
                        email: email
                    }
                ).then(function (response) {

                    if (!response.status) {
                        ajShowError(
                            response.message || 'Unable to send OTP.'
                        );
                        return false;
                    }

                    return {
                        email: email
                    };

                }).catch(function (xhr) {

                    ajShowError(
                        ajGetError(xhr, 'Unable to send OTP.')
                    );

                    return false;
                });
            }

        }).then(function (result) {

            if (!result.isConfirmed || !result.value) {
                return;
            }

            const email = result.value.email;

            // STEP 2: Verify OTP.
            Swal.fire({

                title: 'Verify OTP',

                html: `
                    <p>Enter the 6-digit OTP sent to your email.</p>

                    <input
                        type="text"
                        id="ajForgotOtp"
                        class="swal2-input"
                        placeholder="Enter 6-digit OTP"
                        maxlength="6"
                        inputmode="numeric"
                        autocomplete="one-time-code"
                    >

                    <p class="text-muted small">
                        OTP expires after 10 minutes.
                    </p>
                `,

                confirmButtonText: 'Verify OTP',
                showCancelButton: true,
                focusConfirm: false,

                preConfirm: function () {

                    const otp = $('#ajForgotOtp').val().trim();

                    if (!/^[0-9]{6}$/.test(otp)) {
                        ajShowError('Please enter a valid 6-digit OTP.');
                        return false;
                    }

                    return ajRequest(
                        ajGetConfig().urls.verifyForgotPasswordOtp,
                        {
                            email: email,
                            otp: otp
                        }
                    ).then(function (response) {

                        if (!response.status) {
                            ajShowError(
                                response.message || 'Invalid OTP.'
                            );
                            return false;
                        }

                        return true;

                    }).catch(function (xhr) {

                        ajShowError(
                            ajGetError(xhr, 'OTP verification failed.')
                        );

                        return false;
                    });
                }

            }).then(function (otpResult) {

                if (!otpResult.isConfirmed || !otpResult.value) {
                    return;
                }

                // STEP 3: Set new password.
                Swal.fire({

                    title: 'Create New Password',

                    html: `
                        <input
                            type="password"
                            id="ajNewPassword"
                            class="swal2-input"
                            placeholder="New password"
                            autocomplete="new-password"
                        >

                        <input
                            type="password"
                            id="ajConfirmNewPassword"
                            class="swal2-input"
                            placeholder="Confirm new password"
                            autocomplete="new-password"
                        >

                        <div class="text-start small text-muted mt-2">
                            Password must contain at least 6 characters.
                        </div>
                    `,

                    confirmButtonText: 'Reset Password',
                    showCancelButton: false,
                    allowOutsideClick: false,
                    focusConfirm: false,

                    preConfirm: function () {

                        const password = $('#ajNewPassword').val();

                        const confirmPassword = $(
                            '#ajConfirmNewPassword'
                        ).val();

                        if (!password || password.length < 6) {
                            ajShowError(
                                'Password must contain at least 6 characters.'
                            );
                            return false;
                        }

                        if (password !== confirmPassword) {
                            ajShowError('Passwords do not match.');
                            return false;
                        }

                        return ajRequest(
                            ajGetConfig().urls.resetPassword,
                            {
                                password: password,
                                confirm_password: confirmPassword
                            }
                        ).then(function (response) {

                            if (!response.status) {
                                ajShowError(
                                    response.message ||
                                    'Unable to reset password.'
                                );
                                return false;
                            }

                            return response;

                        }).catch(function (xhr) {

                            ajShowError(
                                ajGetError(xhr, 'Unable to reset password.')
                            );

                            return false;
                        });
                    }

                }).then(function (resetResult) {

                    if (
                        resetResult.isConfirmed &&
                        resetResult.value?.status
                    ) {

                        Swal.fire({
                            icon: 'success',
                            title: 'Password Changed!',
                            text: 'Your password has been reset successfully.',
                            confirmButtonText: 'Login Now'
                        }).then(function () {

                            window.showLoginPopup();

                        });
                    }
                });
            });
        });
    };


    /* =====================================================
       GUEST CART SYNCHRONIZATION
    ===================================================== */

    window.ajSyncGuestCartAfterLogin = function () {

        const guestCartKey = 'ajobmart_guest_cart_v1';

        let guestItems = [];

        try {

            guestItems = JSON.parse(
                localStorage.getItem(guestCartKey) || '[]'
            );

        } catch (error) {

            return Promise.reject(
                new Error('Unable to read your guest cart.')
            );
        }

        if (!Array.isArray(guestItems) || guestItems.length === 0) {
            return Promise.resolve(true);
        }

        const config = ajGetConfig();

        const postData = {
            items: guestItems
        };

        if (config.csrfName && config.csrfHash) {
            postData[config.csrfName] = config.csrfHash;
        }

        return $.ajax({

            url: config.urls.syncGuestCart,
            type: 'POST',
            dataType: 'json',
            contentType: 'application/json',

            // Send CSRF token inside the JSON request body.
            data: JSON.stringify(postData),

            xhrFields: {
                withCredentials: true
            }

        }).then(function (response) {

            if (!response.status) {
                throw new Error(
                    response.message || 'Cart synchronization failed.'
                );
            }

            // Clear guest cart only after server confirms success.
            localStorage.removeItem(guestCartKey);

            return true;
        });
    };


})(jQuery, window, document);
