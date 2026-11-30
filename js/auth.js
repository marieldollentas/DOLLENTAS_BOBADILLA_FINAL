// js-split:file=auth.js part=1of1
// Split from script.js - whole top-level blocks moved verbatim, no behavior change.
function logoutCustomer() {
    sessionStorage.removeItem("crmCurrentUser");
    sessionStorage.removeItem("crmRole");
    location.href = "login.html";
}

// =============================================================
// Customer Forgot Password Feature
// Recovery PIN verification and password reset are handled by the
// PHP recovery API; the browser never decides whether a PIN is valid.
// =============================================================

async function requestRecoveryPinVerification(identifier, pin) {
    const response = await fetch("api/recovery.php", {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({ action: "verify_pin", identifier, pin })
    });
    const result = await response.json().catch(() => ({}));
    if (!response.ok || !result.success) {
        throw new Error(result.message || "Recovery PIN verification failed.");
    }
    return result;
}

async function cancelRecoveryAuthorization() {
    try {
        await fetch("api/recovery.php", {
            method: "POST",
            headers: { "Content-Type": "application/json" },
            body: JSON.stringify({ action: "cancel_recovery" })
        });
    } catch (e) {}
}

async function resetCustomerPassword(newPassword, confirmPassword) {
    const response = await fetch("api/recovery.php", {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({ action: "reset_password", newPassword, confirmPassword })
    });
    const result = await response.json().catch(() => ({}));
    if (!response.ok || !result.success) {
        throw new Error(result.message || "Password could not be reset.");
    }
    return result;
}

function initForgotPasswordModal() {
    const modal = document.getElementById("forgotPasswordModal");
    if (!modal) return;

    const forgotPasswordLink = document.getElementById("forgotPasswordLink");
    const forgotPasswordCustomerHintLink = document.getElementById("forgotPasswordCustomerHintLink");
    const closeForgotModalBtn = document.getElementById("closeForgotModalBtn");
    const btnCancelForgot = document.getElementById("btnCancelForgot");
    const btnSubmitVerify = document.getElementById("btnSubmitVerify");
    const btnBackToVerify = document.getElementById("btnBackToVerify");
    const btnSubmitReset = document.getElementById("btnSubmitReset");
    const btnForgotGoLogin = document.getElementById("btnForgotGoLogin");

    const forgotStepVerify = document.getElementById("forgotStepVerify");
    const forgotStepReset = document.getElementById("forgotStepReset");
    const forgotStepSuccess = document.getElementById("forgotStepSuccess");

    const forgotIdentifier = document.getElementById("forgotIdentifier");
    const forgotPin = document.getElementById("forgotPin");
    const forgotVerifyError = document.getElementById("forgotVerifyError");

    const forgotNewPassword = document.getElementById("forgotNewPassword");
    const forgotConfirmPassword = document.getElementById("forgotConfirmPassword");
    const forgotResetError = document.getElementById("forgotResetError");

    const forgotVerifiedMemberName = document.getElementById("forgotVerifiedMemberName");
    const forgotVerifiedKeyFob = document.getElementById("forgotVerifiedKeyFob");
    const forgotSuccessFob = document.getElementById("forgotSuccessFob");

    let verifiedCustomer = null;

    const showStep = (step) => {
        if (forgotStepVerify) forgotStepVerify.style.display = step === 1 ? "block" : "none";
        if (forgotStepReset) forgotStepReset.style.display = step === 2 ? "block" : "none";
        if (forgotStepSuccess) forgotStepSuccess.style.display = step === 3 ? "block" : "none";
    };

    const openModal = () => {
        const tabCustomer = document.getElementById("tabCustomer");
        if (tabCustomer && !tabCustomer.classList.contains("active")) {
            tabCustomer.click();
        }

        if (forgotVerifyError) forgotVerifyError.textContent = "";
        if (forgotResetError) forgotResetError.textContent = "";
        if (forgotNewPassword) forgotNewPassword.value = "";
        if (forgotConfirmPassword) forgotConfirmPassword.value = "";
        if (forgotPin) forgotPin.value = "";

        const currentLoginUser = document.getElementById("loginUsername");
        if (currentLoginUser && currentLoginUser.value.trim() && forgotIdentifier) {
            forgotIdentifier.value = currentLoginUser.value.trim();
        }

        cancelRecoveryAuthorization();
        verifiedCustomer = null;
        showStep(1);
        modal.style.display = "flex";

        if (forgotIdentifier && forgotIdentifier.value) {
            if (forgotPin) forgotPin.focus();
        } else if (forgotIdentifier) {
            forgotIdentifier.focus();
        }
    };

    const closeModal = () => {
        modal.style.display = "none";
        showStep(1);
        verifiedCustomer = null;
        cancelRecoveryAuthorization();
    };

    if (forgotPasswordLink) {
        forgotPasswordLink.addEventListener("click", (e) => {
            e.preventDefault();
            openModal();
        });
    }

    if (forgotPasswordCustomerHintLink) {
        forgotPasswordCustomerHintLink.addEventListener("click", (e) => {
            e.preventDefault();
            openModal();
        });
    }

    if (closeForgotModalBtn) closeForgotModalBtn.addEventListener("click", closeModal);
    if (btnCancelForgot) btnCancelForgot.addEventListener("click", closeModal);

    window.addEventListener("click", (e) => {
        if (e.target === modal) closeModal();
    });

    window.addEventListener("keydown", (e) => {
        if (e.key === "Escape" && modal.style.display === "flex") closeModal();
    });

    if (btnBackToVerify) {
        btnBackToVerify.addEventListener("click", () => {
            showStep(1);
            if (forgotVerifyError) forgotVerifyError.textContent = "";
        });
    }

    if (forgotStepVerify) {
        forgotStepVerify.addEventListener("submit", async (e) => {
            e.preventDefault();
            if (forgotVerifyError) forgotVerifyError.textContent = "";

            const idVal = forgotIdentifier ? forgotIdentifier.value.trim() : "";
            const pinVal = forgotPin ? forgotPin.value : "";

            if (!idVal) {
                if (forgotVerifyError) forgotVerifyError.textContent = "Please enter your Key Fob Number or registered email address.";
                if (forgotIdentifier) forgotIdentifier.focus();
                return;
            }
            if (!/^\d{6}$/.test(pinVal)) {
                if (forgotVerifyError) forgotVerifyError.textContent = "Recovery PIN must be exactly 6 numeric digits.";
                if (forgotPin) forgotPin.focus();
                return;
            }

            if (btnSubmitVerify) btnSubmitVerify.disabled = true;
            try {
                const result = await requestRecoveryPinVerification(idVal, pinVal);
                verifiedCustomer = {
                    keyFob: result.keyFob || idVal,
                    name: result.name || "Valued Member"
                };
                if (forgotVerifiedMemberName) {
                    forgotVerifiedMemberName.textContent = `Member: ${verifiedCustomer.name}`;
                }
                if (forgotVerifiedKeyFob) {
                    forgotVerifiedKeyFob.textContent = `Key Fob Number: ${verifiedCustomer.keyFob}`;
                }
                showStep(2);
                if (forgotNewPassword) forgotNewPassword.value = "";
                if (forgotConfirmPassword) forgotConfirmPassword.value = "";
                if (forgotResetError) forgotResetError.textContent = "";
                if (forgotNewPassword) forgotNewPassword.focus();
            } catch (err) {
                if (forgotVerifyError) {
                    forgotVerifyError.textContent = err && err.message
                        ? err.message
                        : "Recovery PIN verification failed. Please try again.";
                }
            } finally {
                if (btnSubmitVerify) btnSubmitVerify.disabled = false;
            }
        });
    }

    if (forgotStepReset) {
        forgotStepReset.addEventListener("submit", async (e) => {
            e.preventDefault();
            if (forgotResetError) forgotResetError.textContent = "";

            if (!verifiedCustomer) {
                showStep(1);
                if (forgotVerifyError) {
                    forgotVerifyError.textContent = "Please verify your Recovery PIN before resetting your password.";
                }
                return;
            }

            const newPass = forgotNewPassword ? forgotNewPassword.value : "";
            const confirmPass = forgotConfirmPassword ? forgotConfirmPassword.value : "";

            const validation = typeof validatePasswordComplexity === "function"
                ? validatePasswordComplexity(newPass)
                : { ok: true };

            if (!validation.ok) {
                if (forgotResetError) forgotResetError.textContent = validation.reason;
                if (forgotNewPassword) forgotNewPassword.focus();
                return;
            }

            if (newPass !== confirmPass) {
                if (forgotResetError) forgotResetError.textContent = "Passwords do not match.";
                if (forgotConfirmPassword) forgotConfirmPassword.focus();
                return;
            }

            if (btnSubmitReset) btnSubmitReset.disabled = true;
            try {
                await resetCustomerPassword(newPass, confirmPass);
                if (forgotSuccessFob) {
                    forgotSuccessFob.textContent = verifiedCustomer.keyFob;
                }
                showStep(3);
            } catch (err) {
                if (forgotResetError) {
                    forgotResetError.textContent = err && err.message
                        ? err.message
                        : "Password could not be reset. Please try again.";
                }
            } finally {
                if (btnSubmitReset) btnSubmitReset.disabled = false;
            }
        });
    }

    if (btnForgotGoLogin) {
        btnForgotGoLogin.addEventListener("click", () => {
            const memberFob = verifiedCustomer ? verifiedCustomer.keyFob : "";
            closeModal();

            const tabCustomer = document.getElementById("tabCustomer");
            if (tabCustomer) tabCustomer.click();

            const loginUser = document.getElementById("loginUsername");
            const loginPass = document.getElementById("loginPassword");
            const loginErr = document.getElementById("loginError");

            if (loginUser && memberFob) loginUser.value = memberFob;
            if (loginPass) {
                loginPass.value = "";
                loginPass.focus();
            }
            if (loginErr) {
                loginErr.textContent = "Password successfully reset! Please sign in with your new password.";
                loginErr.style.color = "var(--success, #16a34a)";
            }
        });
    }

    if (typeof bindPasswordCriteria === "function") {
        bindPasswordCriteria("forgotNewPassword", "forgotPasswordCriteria");
    }
    if (typeof initPasswordToggles === "function") {
        initPasswordToggles(modal);
    }
}

document.addEventListener("DOMContentLoaded", () => {
    initForgotPasswordModal();
});

if (typeof window !== "undefined") {
    window.logoutCustomer = logoutCustomer;
    window.requestRecoveryPinVerification = requestRecoveryPinVerification;
    window.cancelRecoveryAuthorization = cancelRecoveryAuthorization;
    window.resetCustomerPassword = resetCustomerPassword;
    window.initForgotPasswordModal = initForgotPasswordModal;
}
