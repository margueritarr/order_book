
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



// create_order.php
// order options dynamic show new 

document.addEventListener("DOMContentLoaded", () => {
    const optionInput = document.getElementById("optionInput");
    const addOptionBtn = document.getElementById("addOptionBtn");
    const optionsContainer = document.getElementById("optionsContainer");
    const hiddenOptionsInput = document.getElementById("newOptions");

    if (optionInput && addOptionBtn && optionsContainer && hiddenOptionsInput) {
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

        addOptionBtn.addEventListener("click", addOption);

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
const selectedOptionInput = document.getElementById("selected_option_id");

if (optionButtons.length > 0 && selectedOptionInput) {
    optionButtons.forEach((btn) => {
        btn.addEventListener("click", () => {
            optionButtons.forEach((b) => b.classList.remove("active"));
            btn.classList.add("active");
            selectedOptionInput.value = btn.dataset.optionId;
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