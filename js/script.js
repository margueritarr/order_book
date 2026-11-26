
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
// order options dynamic 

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