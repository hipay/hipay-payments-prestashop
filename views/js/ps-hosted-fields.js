/*
 * 2025 HiPay
 *
 * NOTICE OF LICENSE
 *
 * This source file is subject to the Academic Free License 3.0 (AFL-3.0).
 * It is also available through the world-wide-web at this URL: https://opensource.org/licenses/AFL-3.0
 *
 * @author    HiPay partner
 * @copyright 2025
 * @license   http://opensource.org/licenses/afl-3.0.php  Academic Free License (AFL 3.0)
 */

(async function initializeHiPay() {
  if (typeof window.PSHiPayData === 'undefined') {
    console.log('PSHiPayData not found, skipping HiPay initialization');
    return;
  }

  let googlePayReady = false;
  const googlePayTermsSelector = () => (prestashop.selectors && prestashop.selectors.checkout && prestashop.selectors.checkout.termsCheckboxSelector)
    || 'input[name="conditions_to_approve[terms-and-conditions]"]';
  const syncGooglePayBinary = () => {
    const input = document.querySelector('input[name="payment-option"][data-module-name="hipay-payments-apm-googlepay"]');
    const binary = document.querySelector('.js-payment-hipay-payments-apm-googlepay');
    if (binary) {
      binary.style.display = googlePayReady && input && input.checked ? '' : 'none';
      // Grey out the button until T&C are accepted (the Classic theme does it natively, Hummingbird does not).
      const terms = document.querySelectorAll(googlePayTermsSelector());
      const termsAccepted = !terms.length || Array.from(terms).every((checkbox) => checkbox.checked);
      binary.classList.toggle('disabled', !termsAccepted);
      const error = document.getElementById('js-hipay-payments-googlepay-error-message');
      if (termsAccepted && error && PSHiPayData.translations && error.textContent === PSHiPayData.translations.acceptTerms) {
        error.textContent = '';
        error.style.display = 'none';
      }
    }
  };
  document.addEventListener('change', (event) => {
    if (event.target && ('payment-option' === event.target.name || event.target.matches(googlePayTermsSelector()))) {
      // Run after PrestaShop's own payment option / T&C handlers.
      setTimeout(syncGooglePayBinary, 0);
    }
  });
  // The button itself does not receive clicks while disabled (see CSS): explain why instead.
  document.addEventListener('click', (event) => {
    const binary = event.target && event.target.closest && event.target.closest('.js-payment-hipay-payments-apm-googlepay.disabled');
    if (!binary) {
      return;
    }
    const error = document.getElementById('js-hipay-payments-googlepay-error-message');
    if (error && PSHiPayData.translations && PSHiPayData.translations.acceptTerms) {
      error.textContent = PSHiPayData.translations.acceptTerms;
      error.style.display = 'block';
    }
  });

  const setGooglePayOptionVisible = (visible) => {
    googlePayReady = visible;
    const input = document.querySelector('input[name="payment-option"][data-module-name="hipay-payments-apm-googlepay"]');
    if (input) {
      if (!visible && input.checked) {
        input.checked = false;
        input.dispatchEvent(new Event('change', { bubbles: true }));
      }
      const container = document.getElementById(input.id + '-container');
      if (container) {
        container.classList.toggle('hipay-googlepay-ready', visible);
        container.style.display = visible ? '' : 'none';
      }
      if (!visible) {
        [
          document.getElementById(input.id + '-additional-information'),
          document.getElementById('pay-with-' + input.id + '-form'),
        ].forEach((el) => {
          if (el) {
            el.style.display = 'none';
          }
        });
      }
    }
    syncGooglePayBinary();
  };
  setGooglePayOptionVisible(false);

  const resetRestoredCheckout = () => {
    const sel = (prestashop.selectors && prestashop.selectors.checkout && prestashop.selectors.checkout.termsCheckboxSelector) || 'input[name="conditions_to_approve[terms-and-conditions]"]';
    document.querySelectorAll('input[name="payment-option"]:checked, ' + sel + ':checked').forEach((input) => {
      input.checked = false;
      input.dispatchEvent(new Event('change', { bubbles: true }));
    });
  };
  window.addEventListener('pageshow', (event) => {
    const nav = performance.getEntriesByType('navigation')[0];
    if (event.persisted || (nav && nav.type === 'back_forward')) {
      setTimeout(resetRestoredCheckout, 100);
    }
  });

  try {
    // Fetch the integrity hash
    const response = await fetch('https://libs.hipay.com/js/sdkjs.integrity');

    if (!response.ok) {
      throw new Error(`HTTP error! Status: ${response.status}`);
    }

    const integrityHash = await response.text();

    const fingerprintJS = document.createElement('script');
    fingerprintJS.src = 'https://secure-gateway.hipay-tpp.com/gateway/toolbox/fingerprint';
    document.head.appendChild(fingerprintJS);

    // Create and configure the script element
    const script = document.createElement('script');
    script.src = 'https://libs.hipay.com/js/sdkjs.js';
    script.integrity = integrityHash.trim();
    script.crossOrigin = 'anonymous';

    script.onload = () => {
      console.log('HiPay SDK loaded successfully');
      const hipayPayments = HiPay({
        username: PSHiPayData.credentials.username,
        password: PSHiPayData.credentials.password,
        environment: PSHiPayData.credentials.env,
        lang: prestashop.language.iso_code,
      });

      const hipayPaymentsConfig = {};
      const hipayPaymentsInstances = {};
      const phoneRequiredCodes = ['bancomatpay', 'bizum'];
      const phoneFieldValidity = {};

      if (!Array.isArray(PSHiPayData.cardSpecifics) || PSHiPayData.cardSpecifics.length) {
        hipayPaymentsConfig['card'] = {
          selector: 'js-hipay-payments-hosted-fields-form-card',
          template: 'auto',
          brand: PSHiPayData.cardSpecifics.paymentMethodsCodes,
          one_click: {
            enabled: PSHiPayData.cardSpecifics.oneClickEnabled,
          },
          fields: {
            cardHolder: {
              defaultFirstname: prestashop.customer.firstname,
              defaultLastname: prestashop.customer.lastname
            }
          },
          styles: {
            base: {
              color: PSHiPayData.UISettings.color,
              fontSize: PSHiPayData.UISettings.fontSize,
              fontWeight: PSHiPayData.UISettings.fontWeight,
              placeholderColor: PSHiPayData.UISettings.placeholderColor,
              iconColor: PSHiPayData.UISettings.iconColor,
              caretColor: PSHiPayData.UISettings.caretColor
            },
            components: {
              checkbox: {
                mainColor: PSHiPayData.UISettings.oneClickHighlightColor
              },
            },
            invalid: {
              color: '#D50000',
              caretColor: '#D50000'
            }
          }
        };
        if (PSHiPayData.cardSpecifics.tokensDetails) {
          hipayPaymentsConfig['card'].one_click.cards = PSHiPayData.cardSpecifics.tokensDetails;
        }

        hipayPaymentsInstances['card'] = hipayPayments.create('card', hipayPaymentsConfig['card']);
      }

      function hideApplePayButton() {
        const applePayDeviceMessage = document.querySelector('.js-hipay-payments-applepay-device-message');
        if (applePayDeviceMessage) {
          applePayDeviceMessage.style.display = 'block';

          const tcMessage = applePayDeviceMessage.previousElementSibling;
          if (tcMessage && tcMessage.classList.contains('js-hipay-payments-tc-message')) {
            tcMessage.style.display = 'none';
          }
        }
        const applePayForm = document.querySelector('#js-hipay-payments-hosted-fields-form-applepay');
        if (applePayForm) {
          applePayForm.remove();
        }
      }

      // Function to attach Apple Pay event handlers
      function attachApplePayEvents() {
        console.debug('Attach events for ApplePay');

        hipayPaymentsInstances['applepay'].on('ready', () => {
          console.debug('ApplePay button is ready');
        });

        hipayPaymentsInstances['applepay'].on('error', (error) => {
          console.error('ApplePay error:', error);
          hideApplePayButton();
        });

        hipayPaymentsInstances['applepay'].on('notEligible', (info) => {
          console.warn('ApplePay not eligible on this device:', info);
          hideApplePayButton();
        });

        hipayPaymentsInstances['applepay'].on('paymentAuthorized', (applepayData) => {
          console.debug('ApplePay payment authorized');
          document.querySelector('.js-hipay-payments-hosted-fields-overlay-applepay').style.display = 'block';

          fetch(PSHiPayData.paymentControllerUrl, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(applepayData),
          })
            .then(response => {
              if (!response.ok) {
                throw new Error(`HTTP error! status: ${response.status}`);
              }
              return response.json();
            })
            .then(data => {
              if (data.success) {
                hipayPaymentsInstances['applepay'].completePaymentWithSuccess();
                window.top.location.href = data.redirectUrl;
              } else {
                hipayPaymentsInstances['applepay'].completePaymentWithFailure();
                if (PSHiPayData.applePaySpecifics.multiBrowserEnabled) {
                  const errorUrl = PSHiPayData.applePaySpecifics.paymentErrorUrl;
                  if (errorUrl) {
                    window.top.location.href = errorUrl;
                    return;
                  }
                }
                document.querySelector('.js-hipay-payments-hosted-fields-overlay-applepay').style.display = 'none';
                document.getElementById('js-hipay-payments-applepay-error-message').innerHTML = data.message;
                document.getElementById('js-hipay-payments-applepay-error-message').style.display = 'block';
              }
            })
            .catch(error => {
              hipayPaymentsInstances['applepay'].completePaymentWithFailure();
              console.error('Fetch request failed:', error);
              if (PSHiPayData.applePaySpecifics.multiBrowserEnabled) {
                const errorUrl = PSHiPayData.applePaySpecifics.paymentErrorUrl;
                if (errorUrl) {
                  window.top.location.href = errorUrl;
                  return;
                }
              }
              document.querySelector('.js-hipay-payments-hosted-fields-overlay-applepay').style.display = 'none';
              document.getElementById('js-hipay-payments-applepay-error-message').innerHTML = 'Request failed: ' + error.message;
              document.getElementById('js-hipay-payments-applepay-error-message').style.display = 'block';
            });
        });

        hipayPaymentsInstances['applepay'].on('cancel', () => {
          console.debug('ApplePay payment cancelled');
          if (PSHiPayData.applePaySpecifics.multiBrowserEnabled) {
            return;
          }
          hipayPaymentsInstances['applepay'].completePaymentWithFailure();
          hipayPaymentsInstances['applepay'].destroy();
          window.location.reload();
        });

        hipayPaymentsInstances['applepay'].on('paymentUnauthorized', (error) => {
          console.debug('ApplePay payment unauthorized');
          console.debug(error);
          hipayPaymentsInstances['applepay'].completePaymentWithFailure();
        });
      }

      function attachPayPalEvents() {
        hipayPaymentsInstances['paypal'].on('paymentAuthorized', (paypalData) => {
          document.querySelector('.js-hipay-payments-hosted-fields-overlay-paypal').style.display = 'block';
          hipayPaymentsInstances['paypal'].destroy();

          fetch(PSHiPayData.paymentControllerUrl, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(paypalData),
          })
            .then(response => {
              if (!response.ok) {
                throw new Error(`HTTP error! status: ${response.status}`);
              }
              return response.json();
            })
            .then(data => {
              if (data.success) {
                window.top.location.href = data.redirectUrl;
              } else {
                document.querySelector('.js-hipay-payments-hosted-fields-overlay-paypal').style.display = 'none';
                document.getElementById('js-hipay-payments-paypal-error-message').innerHTML = data.message;
                document.getElementById('js-hipay-payments-paypal-error-message').style.display = 'block';
              }
            })
            .catch(error => {
              console.error('Fetch request failed:', error);
              document.querySelector('.js-hipay-payments-hosted-fields-overlay-paypal').style.display = 'none';
              document.getElementById('js-hipay-payments-paypal-error-message').innerHTML = 'Request failed: ' + error.message;
              document.getElementById('js-hipay-payments-paypal-error-message').style.display = 'block';
            });
        });

        hipayPaymentsInstances['paypal'].on('paymentUnauthorized', (error) => {
          hipayPaymentsInstances['paypal'].destroy();
          window.location.reload();
        });

        hipayPaymentsInstances['paypal'].on('cancel', () => {
          hipayPaymentsInstances['paypal'].destroy();
          window.location.reload();
        });
      }

      let googlePayInstance = null;
      let googlePaySubmitInProgress = false;

      function getGooglePayElements() {
        const input = document.querySelector('input[name="payment-option"][data-module-name="hipay-payments-apm-googlepay"]');

        return {
          input: input,
          container: document.getElementById('js-hipay-payments-hosted-fields-form-googlepay'),
          overlay: document.querySelector('.js-hipay-payments-hosted-fields-overlay-googlepay'),
          error: document.getElementById('js-hipay-payments-googlepay-error-message'),
        };
      }

      function showGooglePayError(message) {
        const els = getGooglePayElements();
        if (els.overlay) {
          els.overlay.style.display = 'none';
        }
        if (els.error) {
          els.error.textContent = message;
          els.error.style.display = message ? 'block' : 'none';
        }
      }

      function hideGooglePayOption() {
        setGooglePayOptionVisible(false);
      }

      function isTermsAccepted() {
        const termsSelector = (prestashop.selectors && prestashop.selectors.checkout && prestashop.selectors.checkout.termsCheckboxSelector)
          || 'input[name="conditions_to_approve[terms-and-conditions]"]';
        const terms = document.querySelectorAll(termsSelector);

        return !terms.length || Array.from(terms).every((input) => input.checked);
      }

      function postPaymentData(payload) {
        return fetch(PSHiPayData.paymentControllerUrl, {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify(payload),
        }).then((response) => {
          if (!response.ok) {
            throw new Error(`HTTP error! status: ${response.status}`);
          }
          return response.json();
        });
      }

      function getGooglePayRiskData(data) {
        let deviceFingerprint = data.device_fingerprint || null;
        if (!deviceFingerprint && typeof window.ioGetBlackbox === 'function') {
          try { deviceFingerprint = window.ioGetBlackbox().blackbox; } catch (e) {}
        }
        let browserInfo = data.browser_info || null;
        if (!browserInfo) {
          browserInfo = {
            java_enabled: false,
            javascript_enabled: true,
            language: navigator.language,
            color_depth: window.screen.colorDepth,
            screen_height: window.screen.height,
            screen_width: window.screen.width,
            timezone: String(new Date().getTimezoneOffset()),
            http_user_agent: navigator.userAgent,
          };
        }

        return { device_fingerprint: deviceFingerprint, browser_info: browserInfo };
      }

      function submitGooglePayPayment(data) {
        if (googlePaySubmitInProgress) {
          return;
        }
        if (!isTermsAccepted()) {
          showGooglePayError(PSHiPayData.translations.acceptTerms);

          return;
        }
        googlePaySubmitInProgress = true;
        showGooglePayError('');
        const els = getGooglePayElements();
        if (els.overlay) {
          els.overlay.style.display = 'block';
        }

        const riskData = getGooglePayRiskData(data);
        postPaymentData({
          wallet: 'googlepay',
          token: data.token,
          payment_product: data.payment_product,
          device_fingerprint: riskData.device_fingerprint,
          browser_info: riskData.browser_info,
        })
          .then((result) => {
            if (result.success) {
              window.top.location.href = result.redirectUrl;
            } else {
              googlePaySubmitInProgress = false;
              showGooglePayError(result.message || PSHiPayData.translations.googlePayError);
            }
          })
          .catch((error) => {
            googlePaySubmitInProgress = false;
            console.error('Google Pay payment request failed:', error);
            showGooglePayError(PSHiPayData.translations.googlePayError);
          });
      }

      function destroyGooglePay() {
        if (googlePayInstance && typeof googlePayInstance.destroy === 'function') {
          try { googlePayInstance.destroy(); } catch (e) {}
        }
        googlePayInstance = null;
        const els = getGooglePayElements();
        if (els.container) {
          els.container.innerHTML = '';
        }
      }

      function initGooglePay() {
        const specifics = PSHiPayData.googlePaySpecifics;
        const els = getGooglePayElements();
        if (!els.container || !specifics || Array.isArray(specifics)) {
          return;
        }
        destroyGooglePay();

        const googlePayHiPay = HiPay({
          username: PSHiPayData.credentials.username,
          password: PSHiPayData.credentials.password,
          environment: PSHiPayData.credentials.env,
          lang: prestashop.language.iso_code,
        });

        try {
          Promise.resolve(googlePayHiPay.create('wallet', {
            selector: 'js-hipay-payments-hosted-fields-form-googlepay',
            provider: 'googlepay',
            displayName: specifics.merchantDisplayName,
            existingPaymentMethodRequired: false,
            request: {
              amount: specifics.amount,
              currencyCode: specifics.currencyCode,
              countryCode: specifics.countryCode,
              supportedNetworks: specifics.supportedNetworks,
            },
          }))
            .then((instance) => {
              if (!instance) {
                hideGooglePayOption();
                return;
              }
              googlePayInstance = instance;
              instance.on('ready', () => {
                setGooglePayOptionVisible(true);
              });
              instance.on('unavailable', (event) => {
                console.debug('Google Pay unavailable', event && event.code);
                destroyGooglePay();
                hideGooglePayOption();
              });
              instance.on('paymentAuthorized', (data) => submitGooglePayPayment(data || {}));
              instance.on('paymentCanceled', () => {
                console.debug('Google Pay payment canceled');
              });
              instance.on('paymentFailed', (event) => {
                console.debug('Google Pay payment failed', event && event.code, event && event.details);
                showGooglePayError(PSHiPayData.translations.googlePayError);
              });
              instance.on('warning', (event) => console.warn('Google Pay warning', event));
              instance.on('error', (event) => console.error('Google Pay error', event));
            })
            .catch((err) => {
              console.error('Google Pay init error:', err);
              hideGooglePayOption();
            });
        } catch (err) {
          console.error('Google Pay init exception:', err);
          hideGooglePayOption();
        }
      }

      const promiseErrorHandlerPayPal = (event) => {
        if (event.reason && event.reason.message && event.reason.message.includes('request.customerShippingInformation')) {
          const paypalAddressMessage = document.querySelector('.js-hipay-payments-paypal-address-message');

          if (paypalAddressMessage) {
            const tcMessage = paypalAddressMessage.previousElementSibling;
            const fieldMatch = event.reason.message.match(/\.([^.]+)$/);
            const fieldInError = fieldMatch ? fieldMatch[1] : null;

            paypalAddressMessage.querySelectorAll('span').forEach(span => span.style.display = 'none');
            const specificErrorSpan = fieldInError ? paypalAddressMessage.querySelector(`.error-${fieldInError}`) : null;

            if (specificErrorSpan) {
              paypalAddressMessage.querySelector('[data-error-type="field"]').style.display = 'inline';
              specificErrorSpan.style.display = 'inline';
            } else {
              paypalAddressMessage.querySelector('[data-error-type="generic"]').style.display = 'inline';
            }

            paypalAddressMessage.style.display = 'block';
            if (tcMessage && tcMessage.classList.contains('js-hipay-payments-tc-message')) {
              tcMessage.style.display = 'none';
            }
          }

          event.preventDefault();
        }
      };

      window.addEventListener('unhandledrejection', promiseErrorHandlerPayPal);

      PSHiPayData.apmCodes.forEach((code) => {
        hipayPaymentsConfig[code] = {
          selector: 'js-hipay-payments-hosted-fields-form-'+code,
          template: 'auto',
          request: {
            amount: PSHiPayData.cartDetails.total,
            currency: PSHiPayData.cartDetails.currencyCode,
          },
          fields: {
            cardHolder: {
              defaultFirstname: prestashop.customer.firstname,
              defaultLastname: prestashop.customer.lastname
            }
          },
          styles: {
            base: {
              color: PSHiPayData.UISettings.color,
              fontSize: PSHiPayData.UISettings.fontSize,
              fontWeight: PSHiPayData.UISettings.fontWeight,
              placeholderColor: PSHiPayData.UISettings.placeholderColor,
              iconColor: PSHiPayData.UISettings.iconColor,
              caretColor: PSHiPayData.UISettings.caretColor
            },
            components: {
              checkbox: {
                mainColor: PSHiPayData.UISettings.oneClickHighlightColor
              },
            },
            invalid: {
              color: '#D50000',
              caretColor: '#D50000'
            }
          }
        };
        if ('paypal' === code) {
          hipayPaymentsConfig[code].paypalButtonStyle = {
            shape: 'rect',
            color: 'blue'
          };
          hipayPaymentsConfig[code].request.customerShippingInformation = {
            zipCode: PSHiPayData.cartDetails.shipping.zipcode,
            city: PSHiPayData.cartDetails.shipping.city,
            country: PSHiPayData.cartDetails.shipping.countryCode,
            streetaddress: PSHiPayData.cartDetails.shipping.address1,
            streetaddress2: PSHiPayData.cartDetails.shipping.address2,
            firstname: PSHiPayData.cartDetails.shipping.fistName,
            lastname: PSHiPayData.cartDetails.shipping.lastName
          };

          hipayPaymentsInstances[code] = hipayPayments.create(code, hipayPaymentsConfig[code]);
          if (hipayPaymentsInstances['paypal'] !== undefined && null !== hipayPaymentsInstances['paypal']) {
            attachPayPalEvents();
          }

          return;
        }
        if ('applepay' === code) {
          if (!PSHiPayData.applePaySpecifics.multiBrowserEnabled && !window.ApplePaySession) {
            hideApplePayButton();

            return;
          }

          const applePayTotal = {
            label: PSHiPayData.translations.total,
            amount: `${PSHiPayData.cartDetails.total}`
          };

          const applePayRequest = {
            countryCode: PSHiPayData.cartDetails.countryCode,
            currencyCode: PSHiPayData.cartDetails.currencyCode,
            total: applePayTotal,
            supportedNetworks: ['cartesBancaires', 'visa', 'masterCard', 'maestro']
          };

          const applePayStyle = {
            type: 'plain',
            color: 'black'
          };

          hipayPaymentsConfig[code] = {
            displayName: PSHiPayData.cartDetails.shopName,
            request: applePayRequest,
            applePayStyle: applePayStyle,
            selector: 'js-hipay-payments-hosted-fields-form-'+code
          };

          const hipayPaymentsApplePayInstance = HiPay({
            username: PSHiPayData.applePaySpecifics.credentials.username,
            password: PSHiPayData.applePaySpecifics.credentials.password,
            environment: PSHiPayData.applePaySpecifics.credentials.env,
            lang: prestashop.language.iso_code,
          });

          if (PSHiPayData.applePaySpecifics.multiBrowserEnabled) {
            const applePayOuterContainer = document.getElementById('js-hipay-payments-hosted-fields-form-applepay');
            const applePayBinaryArea = document.querySelector('.hipay-payments-apm-applepay');
            let applePayUnhandledRejectionHandler = null;

            function removeApplePayUnhandledRejection() {
              if (applePayUnhandledRejectionHandler) {
                window.removeEventListener('unhandledrejection', applePayUnhandledRejectionHandler);
                applePayUnhandledRejectionHandler = null;
              }
            }

            function destroyApplePayButton() {
              removeApplePayUnhandledRejection();
              if (hipayPaymentsInstances['applepay']) {
                try { hipayPaymentsInstances['applepay'].destroy(); } catch (e) {}
                hipayPaymentsInstances['applepay'] = null;
              }
              if (applePayOuterContainer) {
                applePayOuterContainer.innerHTML = '';
              }
            }

            function initApplePayButton() {
              if (!applePayOuterContainer) { return; }
              destroyApplePayButton();

              const containerId = 'hipay-applepay-' + Math.random().toString(36).substr(2, 9);
              const innerDiv = document.createElement('div');
              innerDiv.id = containerId;
              applePayOuterContainer.appendChild(innerDiv);

              applePayUnhandledRejectionHandler = (event) => {
                const msg = (event.reason && (event.reason.message || String(event.reason))) || '';
                if (msg === 'HIPAY_PAYMENT_PRODUCT_NOT_AVAILABLE' || msg.indexOf('HIPAY_SELECTOR_NOT_FOUND') === 0) {
                  event.preventDefault();
                  removeApplePayUnhandledRejection();
                }
              };
              window.addEventListener('unhandledrejection', applePayUnhandledRejectionHandler);

              try {
                const hipayApplePay = HiPay({
                  username: PSHiPayData.applePaySpecifics.credentials.username,
                  password: PSHiPayData.applePaySpecifics.credentials.password,
                  environment: PSHiPayData.applePaySpecifics.credentials.env,
                  lang: prestashop.language.iso_code,
                });

                const createOptions = {
                  displayName: PSHiPayData.cartDetails.shopName,
                  request: {
                    countryCode: PSHiPayData.cartDetails.countryCode,
                    currencyCode: PSHiPayData.cartDetails.currencyCode,
                    total: {
                      label: PSHiPayData.translations.total,
                      amount: String(PSHiPayData.cartDetails.total),
                    },
                    supportedNetworks: applePayRequest.supportedNetworks,
                  },
                  applePayStyle: { type: 'plain', color: 'black' },
                  selector: containerId,
                  multiBrowsers: true,
                };
                if (PSHiPayData.applePaySpecifics.multiBrowserDisplayMode) {
                  createOptions.displayMode = PSHiPayData.applePaySpecifics.multiBrowserDisplayMode;
                }

                const created = hipayApplePay.create('paymentRequestButton', createOptions);
                Promise.resolve(created)
                  .then((instance) => {
                    if (!instance) { removeApplePayUnhandledRejection(); return; }
                    hipayPaymentsInstances['applepay'] = instance;
                    attachApplePayEvents();
                  })
                  .catch((err) => {
                    removeApplePayUnhandledRejection();
                    console.error('Apple Pay init error:', err);
                  });
              } catch (err) {
                removeApplePayUnhandledRejection();
                console.error('Apple Pay init exception:', err);
              }
            }

            function isApplePayOptionSelected() {
              const checked = document.querySelector('input[name="payment-option"]:checked');
              if (!checked) { return false; }
              const moduleName = checked.getAttribute('data-module-name');
              return !!moduleName && applePayBinaryArea.classList.contains('js-payment-' + moduleName);
            }

            function isApplePayReady() {
              return applePayBinaryArea &&
                isApplePayOptionSelected() &&
                applePayBinaryArea.offsetParent !== null &&
                !applePayBinaryArea.classList.contains('disabled') &&
                (!termsCheckbox || termsCheckbox.checked);
            }

            function onPaymentContextChange() {
              if (isApplePayReady()) {
                if (!hipayPaymentsInstances['applepay']) {
                  initApplePayButton();
                }
              } else {
                destroyApplePayButton();
              }
            }

            const deferredContextChange = () => setTimeout(onPaymentContextChange, 50);
            document.querySelectorAll('input[name="payment-option"]').forEach((radio) => {
              radio.addEventListener('change', deferredContextChange);
            });

            // T&C checkbox change
            const termsCheckboxSelector = (prestashop.selectors && prestashop.selectors.checkout && prestashop.selectors.checkout.termsCheckboxSelector)
              || 'input[name="conditions_to_approve[terms-and-conditions]"]';
            const termsCheckbox = document.querySelector(termsCheckboxSelector);
            if (termsCheckbox) {
              termsCheckbox.addEventListener('change', deferredContextChange);
            }

            onPaymentContextChange();
          } else {
            if (window.ApplePaySession.canMakePayments()) {
              Promise.resolve(hipayPaymentsApplePayInstance.create('paymentRequestButton', hipayPaymentsConfig[code]))
                .then((instance) => {
                  if (instance) {
                    hipayPaymentsInstances[code] = instance;
                    attachApplePayEvents();
                  }
                })
                .catch((err) => console.error('Apple Pay init error:', err));
            } else {
              hideApplePayButton();
            }
          }

          return;
        }
        if ('googlepay' === code) {
          initGooglePay();

          return;
        }
        if (['3xcb', '3xcb-no-fees', '4xcb', '4xcb-no-fees'].includes(code)) {
          const missingPhone = document.querySelector('.js-hipay-payments-oney-phone-message');

          if (missingPhone) {
            return;
          }
        }

        hipayPaymentsInstances[code] = hipayPayments.create(code, hipayPaymentsConfig[code]);

        if (phoneRequiredCodes.includes(code)) {
          phoneFieldValidity[code] = false;
          document.querySelector('.js-payment-confirmation button').classList.add('disabled');
          document.querySelector('.js-payment-confirmation button').disabled = true;
        }
      });

      setTimeout(() => {
        window.removeEventListener('unhandledrejection', promiseErrorHandlerPayPal);
      }, 3000);

      Object.keys(hipayPaymentsInstances).forEach(( code) => {
        if (null === hipayPaymentsInstances[code]) {
          return;
        }
        hipayPaymentsInstances[code].on('change', (event) => {
          if (phoneRequiredCodes.includes(code)) {
            phoneFieldValidity[code] = event.valid;
          }
          if (!event.valid) {
            document.querySelector('.js-payment-confirmation button').classList.add('disabled');
            document.querySelector('.js-payment-confirmation button').disabled = true;
          } else if (document.querySelector((prestashop.selectors && prestashop.selectors.checkout && prestashop.selectors.checkout.termsCheckboxSelector) || 'input[name="conditions_to_approve[terms-and-conditions]"]').checked) {
            document.querySelector('.js-payment-confirmation button').classList.remove('disabled');
            document.querySelector('.js-payment-confirmation button').disabled = false;
            document.getElementById(`js-hipay-payments-${code}-error-message`).innerHTML = '';
            document.getElementById(`js-hipay-payments-${code}-error-message`).style.display = 'none';
          }
        });
      })

      const phoneRequiredCodesInUse = phoneRequiredCodes.filter((code) => hipayPaymentsInstances[code]);
      if (phoneRequiredCodesInUse.length) {
        const getSelectedPhoneRequiredCode = () => phoneRequiredCodesInUse.find((code) => {
          const container = document.getElementById('js-hipay-payments-hosted-fields-form-' + code);

          return !!container && container.offsetParent !== null;
        });

        const placeOrderButton = document.querySelector('.js-payment-confirmation button');
        if (placeOrderButton) {
          const enforceDisabledState = () => {
            const selectedCode = getSelectedPhoneRequiredCode();
            if (selectedCode && !phoneFieldValidity[selectedCode] && !placeOrderButton.disabled) {
              placeOrderButton.classList.add('disabled');
              placeOrderButton.disabled = true;
            }
          };

          new MutationObserver(enforceDisabledState).observe(placeOrderButton, {
            attributes: true,
            attributeFilter: ['disabled', 'class'],
          });

          document.addEventListener('click', (event) => {
            const isConfirmButtonClick = !!(event.target.closest && event.target.closest('.js-payment-confirmation button'));
            const selectedCode = getSelectedPhoneRequiredCode();
            if (isConfirmButtonClick && selectedCode && !phoneFieldValidity[selectedCode]) {
              event.preventDefault();
              event.stopImmediatePropagation();
              enforceDisabledState();
            }
          }, true);
        }
      }

      Object.keys(hipayPaymentsInstances).forEach(( code) => {
        $('#js-hipay-payments-form-'+code).one('submit', (event) => {
          event.preventDefault();

          hipayPaymentsInstances[code].getPaymentData().then(
            (response) => {
              document.querySelector('.js-hipay-payments-hosted-fields-overlay-'+code).style.display = 'block';

              document.getElementById('ioBB-'+code).value = response.device_fingerprint;

              postPaymentData(response)
                .then(data => {
                  if (data.success) {
                    window.top.location.href = data.redirectUrl;
                  } else {
                    document.querySelector('.js-hipay-payments-hosted-fields-overlay-'+code).style.display = 'none';
                    document.getElementById('js-hipay-payments-'+code+'-error-message').innerHTML = data.message;
                    document.getElementById('js-hipay-payments-'+code+'-error-message').style.display = 'block';
                  }
                })
                .catch(error => {
                  console.error('Fetch request failed:', error);
                  document.querySelector('.js-hipay-payments-hosted-fields-overlay-'+code).style.display = 'none';
                  document.getElementById('js-hipay-payments-'+code+'-error-message').innerHTML = 'Request failed: ' + error.message;
                  document.getElementById('js-hipay-payments-'+code+'-error-message').style.display = 'block';
                });
            },
            (errors) => {
              document.getElementById('js-hipay-payments-'+code+'-error-message').innerHTML = errors[0].error;
              document.getElementById('js-hipay-payments-'+code+'-error-message').style.display = 'block';
            }
          );
        });
      })
    };

    script.onerror = () => {
      console.error('Failed to load HiPay SDK');
    };

    // Append the script to the document head
    document.head.appendChild(script);


  } catch (error) {
    console.error('Error loading HiPay SDK:', error);
  }
})();
