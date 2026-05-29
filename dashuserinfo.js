function toggleSelectAll() {
    var checkboxes = document.querySelectorAll('.userCheckbox');
    var selectAll = document.getElementById('selectAll').checked;

    checkboxes.forEach(function(checkbox) {
        checkbox.checked = selectAll;
    });

    updateSelectAll(); // Update button state after toggling
}

// Function to update the 'Select All' checkbox state based on user checkboxes
function updateSelectAll() {
    var checkboxes = document.querySelectorAll('.userCheckbox');
    var selectAll = document.getElementById('selectAll');
    var checkedCount = 0;

    checkboxes.forEach(function(checkbox) {
        if (checkbox.checked) {
            checkedCount++;
        }
    });

    // Enable or disable the action buttons based on the number of selected checkboxes
    toggleActionButtons(checkedCount);

    // Update 'Select All' checkbox state
    if (checkedCount === checkboxes.length) {
        selectAll.checked = true;
    } else {
        selectAll.checked = false;
    }
}

// Function to toggle action buttons (Delete, Block, Unblock) based on selected checkboxes
function toggleActionButtons(checkedCount) {
    var deleteBtn = document.getElementById('deleteSelectedBtn');
    var blockBtn = document.getElementById('blockSelectedBtn');
    var unblockBtn = document.getElementById('unblockSelectedBtn');

    if (checkedCount > 0) {
        deleteBtn.disabled = false;
        blockBtn.disabled = false;
        unblockBtn.disabled = false;
    } else {
        deleteBtn.disabled = true;
        blockBtn.disabled = true;
        unblockBtn.disabled = true;
    }
}

// Function to collect the selected user IDs and update the hidden input field
function collectUserIds() {
    var userIds = [];
    var checkboxes = document.querySelectorAll('.userCheckbox:checked');

    checkboxes.forEach(function(checkbox) {
        userIds.push(checkbox.value);
    });

    document.getElementById('user_ids').value = userIds.join(',');

    return true; // Allow the form to be submitted
}

// Function to show the success popup message
function showSuccessMessage(message) {
    var alertBox = document.createElement('div');
    alertBox.textContent = message;
    alertBox.className = 'alert-success';
    document.body.appendChild(alertBox);

    setTimeout(function() {
        alertBox.style.opacity = 0;
        setTimeout(function() {
            alertBox.remove();
        }, 500);
    }, 2000);
}

// Update button states based on page load (if there are any pre-selected checkboxes)
document.addEventListener('DOMContentLoaded', function() {
    updateSelectAll(); // Initial update of select all button and action buttons
});