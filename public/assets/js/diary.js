(function () {
    var dialog = document.getElementById('add-food');
    if (!dialog || typeof dialog.showModal !== 'function') {
        return;
    }

    document.querySelectorAll('[data-add-meal]').forEach(function (button) {
        button.addEventListener('click', function () {
            var meal = button.getAttribute('data-add-meal') || 'breakfast';
            var label = button.getAttribute('data-meal-label') || 'meal';
            var field = dialog.querySelector('[name="meal_type"]');
            var title = document.getElementById('add-food-title');
            if (field) {
                field.value = meal;
            }
            if (title) {
                title.textContent = 'Add to ' + label;
            }
            dialog.showModal();
        });
    });

    dialog.querySelectorAll('[data-close-dialog]').forEach(function (button) {
        button.addEventListener('click', function () {
            dialog.close();
        });
    });
}());
