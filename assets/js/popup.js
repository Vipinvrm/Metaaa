/**
 * OTP Lead Capture Pro - Main JavaScript
 * Firebase Phone Auth + Lead Submission
 */

(function() {
    'use strict';

    let firebaseApp = null;
    let firebaseAuth = null;
    let recaptchaVerifier = null;
    let confirmationResult = null;
    let countdownTimer = null;

    const OTPLeadPopup = {
        config: window.otpLeadConfig || {},
        userName: '',
        userPhone: '',
        isSubmitting: false,

        init() {
            this.loadFirebase();
            this.setupOTPBoxes();
            this.bindTriggers();
        },

        // Any element with class "otp-lead-open" will open the popup
        // Works with Elementor and other nested structures via event delegation
        bindTriggers() {
            document.addEventListener('click', (e) => {
                if (e.target.closest('.otp-lead-open')) {
                    e.preventDefault();
                    this.open();
                }
            });
        },

        loadFirebase() {
            if (!this.config.firebaseApiKey) {
                console.warn('OTP Lead Plugin: Firebase not configured.');
                return;
            }

            const scripts = [
                'https://www.gstatic.com/firebasejs/10.7.1/firebase-app-compat.js',
                'https://www.gstatic.com/firebasejs/10.7.1/firebase-auth-compat.js'
            ];

            let loaded = 0;
            scripts.forEach(src => {
                const script = document.createElement('script');
                script.src = src;
                script.onload = () => {
                    loaded++;
                    if (loaded === scripts.length) {
                        this.initFirebase();
                    }
                };
                document.head.appendChild(script);
            });
        },

        initFirebase() {
            const firebaseConfig = {
                apiKey:     this.config.firebaseApiKey,
                authDomain: this.config.firebaseAuthDomain,
                projectId:  this.config.firebaseProjectId,
                appId:      this.config.firebaseAppId,
            };

            try {
                if (!firebase.apps.length) {
                    firebaseApp = firebase.initializeApp(firebaseConfig);
                } else {
                    firebaseApp = firebase.app();
                }
                firebaseAuth = firebase.auth();
                console.log('OTP Lead: Firebase initialized');
            } catch (e) {
                console.error('OTP Lead: Firebase init error:', e);
            }
        },

        open() {
            const overlay = document.getElementById('otp-lead-overlay');
            if (overlay) {
                overlay.classList.add('otp-active');
                document.body.style.overflow = 'hidden';
                this.resetForm();
                this.showStep(1);
                setTimeout(() => {
                    const nameInput = document.getElementById('otp-name-input');
                    if (nameInput) nameInput.focus();
                }, 400);
            }
        },

        close() {
            const overlay = document.getElementById('otp-lead-overlay');
            if (overlay) {
                overlay.classList.remove('otp-active');
                document.body.style.overflow = '';
            }
            this.cleanupRecaptcha();
        },

        closeOnOverlay(event) {
            if (event.target === document.getElementById('otp-lead-overlay')) {
                this.close();
            }
        },

        showStep(num) {
            document.querySelectorAll('.otp-step').forEach(el => {
                el.classList.remove('otp-step-active');
            });
            const step = document.getElementById('otp-step-' + num);
            if (step) step.classList.add('otp-step-active');
        },

        goBack() {
            this.showStep(1);
            this.clearError('verify');
        },

        resetForm() {
            ['otp-name-input', 'otp-phone-input'].forEach(id => {
                const el = document.getElementById(id);
                if (el) el.value = '';
            });
            document.querySelectorAll('.otp-box').forEach(box => {
                box.value = '';
                box.classList.remove('otp-box-filled');
            });
            this.clearError('form');
            this.clearError('verify');
            if (countdownTimer) clearInterval(countdownTimer);
        },

        setupOTPBoxes() {
            // Use MutationObserver to wait for modal to be in DOM
            const attachBoxEvents = () => {
                const boxes = document.querySelectorAll('.otp-box');
                if (!boxes.length) return;

                boxes.forEach((box, index) => {
                    box.addEventListener('input', (e) => {
                        const val = e.target.value.replace(/\D/g, '');
                        e.target.value = val;
                        if (val) {
                            e.target.classList.add('otp-box-filled');
                            if (index < boxes.length - 1) {
                                boxes[index + 1].focus();
                            }
                        } else {
                            e.target.classList.remove('otp-box-filled');
                        }
                    });

                    box.addEventListener('keydown', (e) => {
                        if (e.key === 'Backspace' && !e.target.value && index > 0) {
                            boxes[index - 1].focus();
                            boxes[index - 1].value = '';
                            boxes[index - 1].classList.remove('otp-box-filled');
                        }
                    });

                    box.addEventListener('paste', (e) => {
                        e.preventDefault();
                        const paste = (e.clipboardData || window.clipboardData).getData('text').replace(/\D/g, '');
                        boxes.forEach((b, i) => {
                            if (paste[i]) {
                                b.value = paste[i];
                                b.classList.add('otp-box-filled');
                            }
                        });
                    });
                });
            };

            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', attachBoxEvents);
            } else {
                attachBoxEvents();
            }
        },

        getOTPValue() {
            let otp = '';
            document.querySelectorAll('.otp-box').forEach(box => { otp += box.value; });
            return otp;
        },

        validateStep1() {
            const name = document.getElementById('otp-name-input').value.trim();
            const phone = document.getElementById('otp-phone-input').value.trim();

            if (!name) {
                this.showError('form', 'Please enter your full name.');
                document.getElementById('otp-name-input').focus();
                return false;
            }

            if (!phone || !/^[6-9]\d{9}$/.test(phone)) {
                this.showError('form', 'Please enter a valid 10-digit mobile number.');
                document.getElementById('otp-phone-input').focus();
                return false;
            }

            return true;
        },

        async sendOTP() {
            if (this.isSubmitting) return;
            if (!this.validateStep1()) return;

            if (!firebaseAuth) {
                this.showError('form', 'Firebase is not configured. Please add API keys in plugin settings.');
                return;
            }

            this.userName  = document.getElementById('otp-name-input').value.trim();
            this.userPhone = document.getElementById('otp-phone-input').value.trim();
            const fullPhone = '+91' + this.userPhone;

            this.setLoading('otp-send-btn', true);
            this.clearError('form');

            try {
                this.cleanupRecaptcha();
                recaptchaVerifier = new firebase.auth.RecaptchaVerifier('recaptcha-container', {
                    size: 'invisible',
                    callback: () => {},
                    'expired-callback': () => { this.cleanupRecaptcha(); }
                });

                confirmationResult = await firebaseAuth.signInWithPhoneNumber(fullPhone, recaptchaVerifier);

                document.getElementById('otp-sent-number').textContent = '+91 ' + this.userPhone;
                this.showStep(2);
                this.startCountdown(30);

                setTimeout(() => {
                    const firstBox = document.querySelector('.otp-box');
                    if (firstBox) firstBox.focus();
                }, 300);

            } catch (error) {
                console.error('OTP Send Error:', error);
                let errorMsg = 'Failed to send OTP. Please try again.';
                if (error.code === 'auth/invalid-phone-number')  errorMsg = 'Invalid mobile number.';
                else if (error.code === 'auth/too-many-requests') errorMsg = 'Too many attempts. Please try again later.';
                else if (error.code === 'auth/captcha-check-failed') errorMsg = 'reCAPTCHA failed. Please add your domain in Firebase settings.';
                this.showError('form', errorMsg);
                this.cleanupRecaptcha();
            } finally {
                this.setLoading('otp-send-btn', false);
            }
        },

        async verifyOTP() {
            if (this.isSubmitting) return;

            const otp = this.getOTPValue();
            if (otp.length !== 6) {
                this.showError('verify', 'Please enter the 6-digit OTP.');
                return;
            }

            if (!confirmationResult) {
                this.showError('verify', 'Session expired. Go back and send OTP again.');
                return;
            }

            this.isSubmitting = true;
            this.setLoading('otp-verify-btn', true);
            this.clearError('verify');

            try {
                await confirmationResult.confirm(otp);
                await this.submitLead();
            } catch (error) {
                console.error('OTP Verify Error:', error);
                let errorMsg = 'Incorrect OTP. Please enter the correct OTP.';
                if (error.code === 'auth/code-expired') errorMsg = 'OTP has expired. Please request a new one.';
                this.showError('verify', errorMsg);
                this.isSubmitting = false;
            } finally {
                this.setLoading('otp-verify-btn', false);
            }
        },

        async submitLead() {
            try {
                const formData = new FormData();
                formData.append('action', 'otp_submit_lead');
                formData.append('nonce', this.config.nonce);
                formData.append('name', this.userName);
                formData.append('phone', '+91' + this.userPhone);
                formData.append('page_url', window.location.href);

                const response = await fetch(this.config.ajaxUrl, {
                    method: 'POST',
                    body: formData,
                    credentials: 'same-origin'
                });

                const data = await response.json();

                if (data.success) {
                    document.getElementById('otp-success-message').textContent =
                        this.config.successMessage || 'Your form has been submitted successfully!';
                    document.getElementById('otp-success-name').textContent = this.userName;
                    document.getElementById('otp-success-phone').textContent = '+91 ' + this.userPhone;
                    this.showStep(3);
                    if (countdownTimer) clearInterval(countdownTimer);
                } else {
                    this.showError('verify', 'Failed to submit lead. Please try again.');
                }
            } catch (error) {
                console.error('Lead Submit Error:', error);
                this.showError('verify', 'Network error. Please check your internet connection.');
            } finally {
                this.isSubmitting = false;
            }
        },

        startCountdown(seconds) {
            const timerText   = document.getElementById('otp-timer-text');
            const countdownEl = document.getElementById('otp-countdown');
            let remaining = seconds;

            if (timerText) {
                timerText.textContent = 'Resend OTP ';
                timerText.classList.remove('otp-resend-active');
                timerText.onclick = null;
            }
            if (countdownEl) countdownEl.textContent = '(' + remaining + 's)';
            if (countdownTimer) clearInterval(countdownTimer);

            countdownTimer = setInterval(() => {
                remaining--;
                if (countdownEl) countdownEl.textContent = '(' + remaining + 's)';

                if (remaining <= 0) {
                    clearInterval(countdownTimer);
                    if (countdownEl) countdownEl.textContent = '';
                    if (timerText) {
                        timerText.textContent = 'Resend OTP';
                        timerText.classList.add('otp-resend-active');
                        timerText.onclick = () => this.resendOTP();
                    }
                }
            }, 1000);
        },

        async resendOTP() {
            if (!firebaseAuth) return;
            const timerText = document.getElementById('otp-timer-text');
            if (timerText) {
                timerText.textContent = 'Sending...';
                timerText.classList.remove('otp-resend-active');
                timerText.onclick = null;
            }

            const fullPhone = '+91' + this.userPhone;
            this.clearError('verify');

            try {
                this.cleanupRecaptcha();
                recaptchaVerifier = new firebase.auth.RecaptchaVerifier('recaptcha-container', {
                    size: 'invisible',
                    callback: () => {}
                });
                confirmationResult = await firebaseAuth.signInWithPhoneNumber(fullPhone, recaptchaVerifier);
                this.startCountdown(30);

                document.querySelectorAll('.otp-box').forEach(box => {
                    box.value = '';
                    box.classList.remove('otp-box-filled');
                });
                const firstBox = document.querySelector('.otp-box');
                if (firstBox) firstBox.focus();

            } catch (error) {
                console.error('Resend OTP error:', error);
                this.showError('verify', 'Failed to resend OTP. Please try again.');
                if (timerText) {
                    timerText.textContent = 'Resend OTP';
                    timerText.classList.add('otp-resend-active');
                    timerText.onclick = () => this.resendOTP();
                }
            }
        },

        setLoading(btnId, isLoading) {
            const btn = document.getElementById(btnId);
            if (!btn) return;
            const textEl   = btn.querySelector('.btn-text');
            const loaderEl = btn.querySelector('.btn-loader');
            btn.disabled = isLoading;
            if (textEl)   textEl.style.display  = isLoading ? 'none' : '';
            if (loaderEl) loaderEl.style.display = isLoading ? 'flex' : 'none';
        },

        showError(type, message) {
            const id = type === 'form' ? 'otp-form-error' : 'otp-verify-error';
            const el = document.getElementById(id);
            if (el) { el.textContent = message; el.style.display = 'flex'; }
        },

        clearError(type) {
            const id = type === 'form' ? 'otp-form-error' : 'otp-verify-error';
            const el = document.getElementById(id);
            if (el) { el.textContent = ''; el.style.display = 'none'; }
        },

        cleanupRecaptcha() {
            if (recaptchaVerifier) {
                try { recaptchaVerifier.clear(); } catch(e) {}
                recaptchaVerifier = null;
            }
            const container = document.getElementById('recaptcha-container');
            if (container) container.innerHTML = '';
        },
    };

    window.OTPLeadPopup = OTPLeadPopup;

    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') OTPLeadPopup.close();
    });

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', () => OTPLeadPopup.init());
    } else {
        OTPLeadPopup.init();
    }

})();
