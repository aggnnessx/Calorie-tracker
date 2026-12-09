(function () {
    var dialog = document.getElementById('add-food');
    var api = window.diaryApi || null;

    if (dialog && typeof dialog.showModal === 'function') {
        document.querySelectorAll('[data-add-meal]').forEach(function (button) {
            button.addEventListener('click', function () {
                var meal = button.getAttribute('data-add-meal') || 'breakfast';
                var label = button.getAttribute('data-meal-label') || 'meal';
                var field = dialog.querySelector('[name="meal_type"]');
                var title = document.getElementById('add-food-title');
                var error = dialog.querySelector('.add-dialog__error');
                if (field) {
                    field.value = meal;
                }
                if (title) {
                    title.textContent = 'Add to ' + label;
                }
                if (error) {
                    error.hidden = true;
                    error.textContent = '';
                }
                renderPicker(meal);
                dialog.showModal();
            });
        });

        dialog.querySelectorAll('[data-close-dialog]').forEach(function (button) {
            button.addEventListener('click', function () {
                dialog.close();
            });
        });
    }

    if (!api) {
        return;
    }

    document.addEventListener('submit', function (event) {
        var form = event.target;
        if (!(form instanceof HTMLFormElement)) {
            return;
        }
        if (dialog && form === dialog.querySelector('form')) {
            event.preventDefault();
            submitAdd(form);
            return;
        }
        if (form.classList.contains('diary-line__edit')) {
            event.preventDefault();
            submitUpdate(form);
            return;
        }
        if (form.classList.contains('diary-line__delete')) {
            event.preventDefault();
            if (!window.confirm('Remove this dish from your diary?')) {
                return;
            }
            submitDelete(form);
        }
    });

    function renderPicker(meal) {
        var box = document.getElementById('dish-picker');
        var empty = document.getElementById('dish-picker-empty');
        var hidden = document.getElementById('food_id');
        if (!box) {
            return;
        }
        box.replaceChildren();
        var matches = (window.diaryCatalog || []).filter(function (item) {
            return Array.isArray(item.meals) && item.meals.indexOf(meal) !== -1;
        });
        if (empty) {
            empty.hidden = matches.length > 0;
        }
        if (hidden) {
            hidden.value = matches.length ? String(matches[0].id) : '';
        }
        matches.forEach(function (item, index) {
            var row = document.createElement('label');
            row.className = 'dish-picker__row';
            var radio = document.createElement('input');
            radio.type = 'radio';
            radio.name = 'dish_choice';
            radio.value = String(item.id);
            radio.checked = index === 0;
            radio.addEventListener('change', function () {
                if (hidden) {
                    hidden.value = radio.value;
                }
            });
            var photo = document.createElement('img');
            photo.src = item.image;
            photo.alt = item.name;
            photo.width = 48;
            photo.height = 48;
            var text = document.createElement('span');
            text.className = 'dish-picker__text';
            text.textContent = item.name + ' · ' + item.calories + ' kcal';
            if (item.warning && item.warning.length) {
                text.textContent += ' · Contains ' + item.warning.join(', ');
            }
            row.appendChild(radio);
            row.appendChild(photo);
            row.appendChild(text);
            box.appendChild(row);
        });
    }

    function submitAdd(form) {
        var button = form.querySelector('[type="submit"]');
        var error = form.querySelector('.add-dialog__error');
        setBusy(button, true);
        post(api.createUrl, {
            date: value(form, 'date') || api.date,
            meal_type: value(form, 'meal_type'),
            food_id: value(form, 'food_id'),
            servings: value(form, 'servings')
        }).then(function (data) {
            setBusy(button, false);
            if (!data.ok) {
                showDialogError(error, data.error || 'That dish could not be added.');
                return;
            }
            if (data.item && data.item.food_name) {
                var section = document.getElementById('meal-' + data.item.meal_type);
                var lines = section ? section.querySelector('.meal-lines') : null;
                if (lines) {
                    lines.appendChild(buildLine(data.item));
                    syncEmpty(section);
                }
            }
            updateTotals(data);
            flash('success', data.message || 'Added to your diary.');
            var portion = form.querySelector('[name="servings"]');
            if (portion) {
                portion.value = '1.00';
            }
            if (dialog && typeof dialog.close === 'function') {
                dialog.close();
            }
        });
    }

    function submitUpdate(form) {
        var button = form.querySelector('[type="submit"]');
        setBusy(button, true);
        post(api.updateUrl, {
            date: value(form, 'date') || api.date,
            item_id: value(form, 'item_id'),
            servings: value(form, 'servings')
        }).then(function (data) {
            setBusy(button, false);
            if (!data.ok) {
                flash('error', data.error || 'That portion could not be saved.');
                return;
            }
            var line = form.closest('.diary-line');
            if (line && data.item) {
                var detail = line.querySelector('.card__text');
                if (detail) {
                    detail.textContent = summary(data.item);
                }
            }
            updateTotals(data);
            flash('success', data.message || 'Portion updated.');
        });
    }

    function submitDelete(form) {
        var button = form.querySelector('[type="submit"]');
        setBusy(button, true);
        post(api.deleteUrl, {
            date: value(form, 'date') || api.date,
            item_id: value(form, 'item_id')
        }).then(function (data) {
            setBusy(button, false);
            if (!data.ok) {
                flash('error', data.error || 'That line could not be removed.');
                return;
            }
            var line = form.closest('.diary-line');
            var section = form.closest('.meal-block');
            if (line) {
                line.remove();
            }
            if (section) {
                syncEmpty(section);
            }
            updateTotals(data);
            flash('success', data.message || 'Removed from your diary.');
        });
    }

    function post(url, body) {
        body._csrf = api.csrf;
        return fetch(url, {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-Token': api.csrf
            },
            body: JSON.stringify(body)
        }).then(function (response) {
            return response.text().then(function (text) {
                try {
                    var data = JSON.parse(text);
                    if (data && typeof data === 'object') {
                        return data;
                    }
                } catch (error) {
                    return { ok: false, error: 'The diary could not be updated.' };
                }
                return { ok: false, error: 'The diary could not be updated.' };
            });
        }).catch(function () {
            return { ok: false, error: 'The diary could not be updated.' };
        });
    }

    function updateTotals(data) {
        var totals = data.totals || {};
        var remaining = data.remaining;
        setText('diary-eaten', trimNum(totals.calories) + ' kcal');
        setText('diary-protein', trimNum(totals.protein_g) + ' g');
        setText('diary-carbs', trimNum(totals.carbs_g) + ' g');
        setText('diary-fat', trimNum(totals.fat_g) + ' g');
        setText('diary-eaten-meta', remaining ? trimNum(remaining.calories) + ' kcal still open' : 'No calorie target yet.');
        setText('diary-protein-meta', remaining ? trimNum(remaining.protein_g) + ' g still open' : '');
        setText('diary-carbs-meta', remaining ? trimNum(remaining.carbs_g) + ' g still open' : '');
        setText('diary-fat-meta', remaining ? trimNum(remaining.fat_g) + ' g still open' : '');
    }

    function buildLine(item) {
        var article = document.createElement('article');
        article.className = 'diary-line';

        var info = document.createElement('div');
        var name = document.createElement('h3');
        name.className = 'diary-line__name';
        name.textContent = item.food_name || '';
        var detail = document.createElement('p');
        detail.className = 'card__text';
        detail.textContent = summary(item);
        info.appendChild(name);
        info.appendChild(detail);

        var actions = document.createElement('div');
        actions.className = 'diary-line__actions';
        actions.appendChild(portionForm(item));
        actions.appendChild(deleteForm(item));
        article.appendChild(info);
        article.appendChild(actions);
        return article;
    }

    function portionForm(item) {
        var form = document.createElement('form');
        form.className = 'diary-line__edit';
        form.action = api.updateUrl;
        form.method = 'post';
        form.appendChild(hidden('_csrf', api.csrf));
        form.appendChild(hidden('date', api.date));
        form.appendChild(hidden('item_id', String(item.id)));

        var label = document.createElement('label');
        label.className = 'form__label';
        label.htmlFor = 'servings-' + item.id;
        label.textContent = 'Portion';
        var select = document.createElement('select');
        select.className = 'form__select';
        select.id = 'servings-' + item.id;
        select.name = 'servings';
        (api.servings || []).forEach(function (option) {
            var choice = document.createElement('option');
            choice.value = option;
            choice.textContent = portionLabel(option);
            if (option === item.servings) {
                choice.selected = true;
            }
            select.appendChild(choice);
        });
        var button = document.createElement('button');
        button.className = 'btn btn--ghost btn--small';
        button.type = 'submit';
        button.textContent = 'Update';
        form.appendChild(label);
        form.appendChild(select);
        form.appendChild(button);
        return form;
    }

    function deleteForm(item) {
        var form = document.createElement('form');
        form.className = 'diary-line__delete';
        form.action = api.deleteUrl;
        form.method = 'post';
        form.appendChild(hidden('_csrf', api.csrf));
        form.appendChild(hidden('date', api.date));
        form.appendChild(hidden('item_id', String(item.id)));
        var button = document.createElement('button');
        button.className = 'btn btn--ghost btn--small';
        button.type = 'submit';
        button.textContent = 'Delete';
        form.appendChild(button);
        return form;
    }

    function summary(item) {
        var count = Number(item.servings);
        var word = count === 1 ? 'portion' : 'portions';
        return portionLabel(item.servings) + ' ' + word + ' · ' + trimNum(item.calories) + ' kcal';
    }

    function hidden(name, content) {
        var input = document.createElement('input');
        input.type = 'hidden';
        input.name = name;
        input.value = content;
        return input;
    }

    function syncEmpty(section) {
        var empty = section.querySelector('.meal-empty');
        if (!empty) {
            return;
        }
        empty.hidden = section.querySelectorAll('.diary-line').length > 0;
    }

    function flash(type, message) {
        var container = document.querySelector('#main .container');
        if (!container) {
            return;
        }
        var existing = container.querySelector('.flash-list');
        if (existing) {
            existing.remove();
        }
        var list = document.createElement('div');
        list.className = 'flash-list';
        list.setAttribute('role', 'status');
        var note = document.createElement('p');
        note.className = 'flash flash--' + (type === 'error' ? 'error' : 'success');
        note.textContent = message;
        list.appendChild(note);
        container.insertBefore(list, container.firstChild);
    }

    function showDialogError(error, message) {
        if (!error) {
            flash('error', message);
            return;
        }
        error.hidden = false;
        error.textContent = message;
    }

    function setText(id, text) {
        var node = document.getElementById(id);
        if (node) {
            node.textContent = text;
        }
    }

    function setBusy(button, busy) {
        if (button) {
            button.disabled = busy;
        }
    }

    function value(form, name) {
        var field = form.querySelector('[name="' + name + '"]');
        return field ? field.value : '';
    }

    function portionLabel(value) {
        return trimFixed(value, 2);
    }

    function trimNum(value) {
        return trimFixed(value, 1);
    }

    function trimFixed(value, places) {
        var formatted = Number(value).toFixed(places);
        return formatted.replace(/0+$/, '').replace(/\.$/, '');
    }

}());
