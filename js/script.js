
//settings.php

document.addEventListener("DOMContentLoaded", () => {
    const viewMode = document.getElementById("profileViewMode");
    const editMode = document.getElementById("profileEditMode");
    const editBtn = document.getElementById("editProfileBtn");
    const cancelBtn = document.getElementById("cancelEditBtn");
    const pwdViewMode = document.getElementById("passwordViewMode");
    const pwdChangeMode = document.getElementById("passwordChangeMode");
    const pwdChangeBtn = document.getElementById("changePasswordBtn");
    const pwdCancelBtn = document.getElementById("cancelPasswordBtn");
    

    if (editBtn && cancelBtn && viewMode && editMode) {
        editBtn.addEventListener("click", () => {
            viewMode.style.display = "none";
            editMode.style.display = "block";
        });

        cancelBtn.addEventListener("click", () => {
            editMode.style.display = "none";
            viewMode.style.display = "block";

            if (pwdChangeMode && pwdViewMode) {
                pwdChangeMode.style.display = "none";
                pwdViewMode.style.display = "block";
            }
        });
    }

    if (pwdViewMode && pwdChangeMode && pwdChangeBtn && pwdCancelBtn) {
        pwdChangeBtn.addEventListener("click", () => {
            pwdViewMode.style.display = "none";
            pwdChangeMode.style.display = "block";
        });

        pwdCancelBtn.addEventListener("click", () => {
            pwdChangeMode.style.display = "none";
            pwdViewMode.style.display = "block";
        });
    }
});



// create_order.php - order options appear in container before form submission

document.addEventListener("DOMContentLoaded", () => {
    const optionInput = document.getElementById("optionInput");
    const optionsContainer = document.getElementById("optionsContainer");
    const hiddenOptionsInput = document.getElementById("newOptions");

    if (optionInput && optionsContainer && hiddenOptionsInput) {
        let optionsArray = [];

        // sync array to hidden input to receive options in PHP
        function updateHiddenInput() {
            hiddenOptionsInput.value = optionsArray.join(",");
        }

        // the list in "Order Options:"
        function renderOptions() {
            optionsContainer.innerHTML = "";

            if (optionsArray.length === 0) {
                optionsContainer.innerHTML = "<p>No options added yet.</p>";
                return;
            }

            optionsArray.forEach((opt, index) => {
                const row = document.createElement("div");
                row.className = "orderOptions";

                const span = document.createElement("span");
                span.textContent = opt;

                const removeBtn = document.createElement("button");
                removeBtn.type = "button";
                removeBtn.className = "removeBtn";
                removeBtn.textContent = "Remove";
                removeBtn.addEventListener("click", () => {
                    optionsArray.splice(index, 1);
                    updateHiddenInput();
                    renderOptions();
                });

                row.appendChild(span);
                row.appendChild(removeBtn);
                optionsContainer.appendChild(row);
            });
        }

        function addOption() {
            // Strip commas so explode(",") in PHP doesn't split a single option name
            const value = optionInput.value.replace(/,/g, "").trim();
            if (value === "") return;

            optionsArray.push(value);
            optionInput.value = "";
            optionInput.focus();

            updateHiddenInput();
            renderOptions();
        }

        // add option button
        const addOptionBtn = document.getElementById("addOptionBtn");
        if (addOptionBtn) addOptionBtn.addEventListener("click", addOption);
        

        // press enter to submit new option
        optionInput.addEventListener("keydown", (e) => {
            if (e.key === "Enter") {
                e.preventDefault();
                addOption();
            }
        });

        renderOptions();
    }
});



//edit_my_order.php 
// enable/disable option or custom item to only allow one input per submission

document.addEventListener("DOMContentLoaded", () => {
    // Applies to every form containing option_id and custom_item (both Update and Add forms)
    const optionSelects = document.querySelectorAll('select[name="option_id"]');

    optionSelects.forEach((select) => {
        const form = select.closest("form");
        const customInput = form ? form.querySelector('input[name="custom_item"]') : null;
        if (!customInput) return;

        function syncInputs() {
            if (select.value !== "") {
                // Preset option chosen -> clear & disable custom item
                customInput.value = "";
                customInput.disabled = true;
                customInput.placeholder = "Disabled (preset option selected)";
            } else {
                // No preset option -> enable custom item
                customInput.disabled = false;
                customInput.placeholder = "Enter custom item";
            }

            if (customInput.value.trim() !== "") {
                // Custom item typed -> reset & disable preset dropdown
                select.value = "";
                select.disabled = true;
            } else {
                select.disabled = false;
            }
        }

        // Run immediately on page load (for pre-filled Update forms)
        syncInputs();

        // Run whenever the user changes either field
        select.addEventListener("change", syncInputs);
        customInput.addEventListener("input", syncInputs);
    });
});

// edit_group.php, edit_order.php, create_order.php - phone number input appears in container before form submission

document.addEventListener("DOMContentLoaded", () => {
    const phoneInput = document.getElementById("phoneInput");
    const addPhoneBtn = document.getElementById("addPhoneBtn");
    const pendingContainer = document.getElementById("pendingMembersContainer");
    const hiddenPhonesInput = document.getElementById("newMembersHidden");

    if (phoneInput && addPhoneBtn && pendingContainer && hiddenPhonesInput) {
        let phonesArray = [];

        function validateMalaysianPhone(raw) {
            const cleaned = raw.replace(/[\s\-]/g, "");
            if (/^01[0-9]{8,9}$/.test(cleaned)) {
                return { valid: true, normalized: "6" + cleaned };
            }
            if (/^601[0-9]{8,9}$/.test(cleaned)) {
                return { valid: true, normalized: cleaned };
            }
            return { valid: false, normalized: cleaned };
        }

        function renderPhones() {
            // after validate format, compile into array for PHP
            hiddenPhonesInput.value = phonesArray
                .filter((item) => item.valid)
                .map((item) => item.normalized)
                .join(",");

            pendingContainer.innerHTML = "";

            if (phonesArray.length === 0) {
                pendingContainer.innerHTML = "<p>No new numbers queued.</p>";
                return;
            }
            
            // add to container
            phonesArray.forEach((item, index) => {
                const row = document.createElement("div");
                row.className = "orderOptions";

                const textWrapper = document.createElement("span");
                if (item.valid) {
                    textWrapper.textContent = item.normalized;
                } else {
                    textWrapper.appendChild(document.createTextNode(item.raw + " "));
                    
                    // error message display
                    const warning = document.createElement("small");
                        warning.style.color = "red";
                        warning.style.fontWeight = "bold";
                        warning.textContent = "(Invalid phone number - will not be added)";
                        textWrapper.appendChild(warning);
                }

                const removeBtn = document.createElement("button");
                removeBtn.type = "button";
                removeBtn.className = "removeBtn";
                removeBtn.textContent = "Remove";
                removeBtn.addEventListener("click", () => {
                    phonesArray.splice(index, 1);
                    renderPhones();
                });

                row.appendChild(textWrapper);
                row.appendChild(removeBtn);
                pendingContainer.appendChild(row);
            });
        }

        function addPhone() {
            const rawVal = phoneInput.value.replace(/,/g, "").trim();
            if (rawVal === "") return;

            const result = validateMalaysianPhone(rawVal);

            // prevent duplicate valid format phone numbers
            if (result.valid && phonesArray.some((p) => p.valid && p.normalized === result.normalized)) {
                phoneInput.value = "";
                phoneInput.focus();
                return;
            }

            phonesArray.push({
                raw: rawVal,
                normalized: result.normalized,
                valid: result.valid
            });

            phoneInput.value = "";
            phoneInput.focus();
            renderPhones();
        }

        addPhoneBtn.addEventListener("click", addPhone);

        // allow to press enter for submission to container
        phoneInput.addEventListener("keydown", (e) => {
            if (e.key === "Enter") {
                e.preventDefault();
                addPhone();
            }
        });

        renderPhones();
    }

});


//restaurant_report - export

document.addEventListener("DOMContentLoaded", () => {
    const copyBtn = document.getElementById("copyReportBtn");
    const headerData = document.getElementById("reportHeaderData");
    const feedback = document.getElementById("copyFeedback");

    if (copyBtn && headerData) {
        copyBtn.addEventListener("click", () => {
            const shop = headerData.dataset.shop;
            const title = headerData.dataset.title;
            const date = headerData.dataset.date;
            const owner = headerData.dataset.owner;
            const group = headerData.dataset.group;

            let text = `*${shop} - ${title}*\n`;
            text += `Date: ${date}\n`;
            text += `Owner: ${owner}\n`;
            if (group && group !== "-") {
                text += `Group: ${group}\n`;
            }
            text += `\n*Order Summary:*\n`;

            const rows = document.querySelectorAll("#reportSummaryTable .summaryRow");
            if (rows.length > 0) {
                rows.forEach((row) => {
                    const name = row.querySelector(".itemName").textContent.trim();
                    const qty = row.querySelector(".itemQty").textContent.trim();
                    text += `- ${name} x${qty}\n`;
                });
                const totalEl = document.getElementById("grandTotalQty");
                if (totalEl) {
                    text += `\n*Total Items: ${totalEl.textContent.trim()}*`;
                }
            } else {
                text += `No items ordered yet.`;
            }

            navigator.clipboard.writeText(text).then(() => {
                if (feedback) {
                    feedback.style.display = "block";
                    setTimeout(() => {
                        feedback.style.display = "none";
                    }, 3000);
                }
            });
        });
    }
});


//login page 
document.addEventListener("DOMContentLoaded", () => {
    const loginForm       = document.getElementById("loginForm");
    const loginPhoneNo    = document.getElementById("loginPhoneNo");
    const password        = document.getElementById("regPassword");
    const confirmPassword = document.getElementById("confirmPassword");
    const loginBtn        = document.getElementById("loginBtn");

    if (loginPhoneNo) {
        loginPhoneNo.addEventListener("input", () => {
            // Keep digits only (max 12)
            loginPhoneNo.value = loginPhoneNo.value.replace(/\D/g, "").slice(0, 12);
        });
    }

    // Check matching passwords in real-time during registration
    if (password && confirmPassword) {
        const validatePasswordMatch = () => {
            if (confirmPassword.value && password.value !== confirmPassword.value) {
                confirmPassword.setCustomValidity("Passwords do not match.");
            } else {
                confirmPassword.setCustomValidity("");
            }
        };

        password.addEventListener("input", validatePasswordMatch);
        confirmPassword.addEventListener("input", validatePasswordMatch);
    }

    if (loginForm && loginBtn) {
        loginForm.addEventListener("submit", (e) => {
            // Stop button lock if HTML5 validation fails
            if (!loginForm.checkValidity()) {
                e.preventDefault();
                return;
            }
            loginBtn.disabled = true;
            loginBtn.textContent = "Please wait...";
        });
    }
});
