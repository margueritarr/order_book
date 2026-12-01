
//settings.php

document.addEventListener("DOMContentLoaded", () => {
    const viewMode = document.getElementById("profileViewMode");
    const editMode = document.getElementById("profileEditMode");
    const editBtn = document.getElementById("editProfileBtn");
    const cancelBtn = document.getElementById("cancelEditBtn");

    if (editBtn && cancelBtn && viewMode && editMode) {
        editBtn.addEventListener("click", () => {
            viewMode.style.display = "none";
            editMode.style.display = "block";
        });

        cancelBtn.addEventListener("click", () => {
            editMode.style.display = "none";
            viewMode.style.display = "block";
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




//order_details_card.php

const optionButtons = document.querySelectorAll(".optionBtn");

if (optionButtons.length > 0 ) {
    optionButtons.forEach((btn) => {
        btn.addEventListener("click", () => {
            optionButtons.forEach((b) => b.classList.remove("active"));
            btn.classList.add("active");
            
        });
    });
}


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

// edit_group.php - phone number input appears in container before form submission
// create_order.php - phone number input appears in container before form submission

document.addEventListener("DOMContentLoaded", () => {
    const phoneInput = document.getElementById("phoneInput");
    const addPhoneBtn = document.getElementById("addPhoneBtn");
    const pendingContainer = document.getElementById("pendingMembersContainer");
    const hiddenPhonesInput = document.getElementById("newMembersHidden");

    if (phoneInput && addPhoneBtn && pendingContainer && hiddenPhonesInput) {
        let phonesArray = [];

        function renderPhones() {
            hiddenPhonesInput.value = phonesArray.join(",");
            pendingContainer.innerHTML = "";

            if (phonesArray.length === 0) {
                pendingContainer.innerHTML = "<p>No new numbers queued.</p>";
                return;
            }

            phonesArray.forEach((phone, index) => {
                const row = document.createElement("div");
                row.className = "orderOptions";

                const span = document.createElement("span");
                span.textContent = phone;

                const removeBtn = document.createElement("button");
                removeBtn.type = "button";
                removeBtn.className = "removeBtn";
                removeBtn.textContent = "Remove";
                removeBtn.addEventListener("click", () => {
                    phonesArray.splice(index, 1);
                    renderPhones();
                });

                row.appendChild(span);
                row.appendChild(removeBtn);
                pendingContainer.appendChild(row);
            });
        }

        addPhoneBtn.addEventListener("click", () => {
            const val = phoneInput.value.replace(/,/g, "").trim();
            if (val !== "" && !phonesArray.includes(val)) {
                phonesArray.push(val);
                phoneInput.value = "";
                phoneInput.focus();
                renderPhones();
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

const loginForm    = document.getElementById("loginForm");
const loginPhoneNo = document.getElementById("loginPhoneNo");
const loginOtp     = document.getElementById("loginOtp");
const loginBtn     = document.getElementById("loginBtn");

if (loginPhoneNo) {
    loginPhoneNo.addEventListener("input", () => {
        // keep digits only
        loginPhoneNo.value = loginPhoneNo.value.replace(/\D/g, "").slice(0, 12);
    });
}

if (loginOtp && loginForm) {
    loginOtp.addEventListener("input", () => {
        // keep max 6 digits only
        loginOtp.value = loginOtp.value.replace(/\D/g, "").slice(0, 6);

        // auto-submit once user input 6 digits 
        if (loginOtp.value.length === 6) {
            if (loginBtn) {
                loginBtn.disabled = true;
                loginBtn.textContent = "Verifying...";
            }
            loginForm.submit();
        }
    });
}

if (loginForm && loginBtn) {
    loginForm.addEventListener("submit", () => {
        loginBtn.disabled = true;
        loginBtn.textContent = "Please wait...";
    });
}
