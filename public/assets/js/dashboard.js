(function () {
    var api = window.dashboardApi;
    var form = document.getElementById('plan-form');
    var results = document.getElementById('plan-results');
    if (!api || !form || !results) {
        return;
    }

    form.addEventListener('submit', function (event) {
        event.preventDefault();
        var button = form.querySelector('[type="submit"]');
        var budgetField = form.querySelector('[name="budget"]');
        var budget = budgetField ? budgetField.value.trim() : '';
        if (button) {
            button.disabled = true;
        }
        results.textContent = '';
        var note = document.createElement('p');
        note.className = 'card__text';
        note.textContent = 'Planning…';
        results.appendChild(note);

        fetch(api.url, {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-Token': api.csrf
            },
            body: JSON.stringify({
                _csrf: api.csrf,
                date: api.date,
                budget: budget
            })
        }).then(function (response) {
            return response.text().then(function (text) {
                try {
                    return JSON.parse(text);
                } catch (error) {
                    return { ok: false, message: 'The planner could not answer. Refresh the page and try again.' };
                }
            });
        }).then(function (data) {
            if (button) {
                button.disabled = false;
            }
            render(data || {});
        }).catch(function () {
            if (button) {
                button.disabled = false;
            }
            render({ ok: false, message: 'The planner could not answer. Refresh the page and try again.' });
        });
    });

    function render(data) {
        results.textContent = '';
        var plates = Array.isArray(data.results) ? data.results : [];
        if (!data.ok && data.error) {
            results.appendChild(message(data.error));
            return;
        }
        if (plates.length === 0) {
            results.appendChild(message(data.message || 'No plate fits what you have left.'));
            return;
        }
        plates.forEach(function (plate) {
            results.appendChild(card(plate));
        });
    }

    function card(plate) {
        var article = document.createElement('article');
        article.className = 'plan-card';
        var reason = document.createElement('p');
        reason.className = 'plan-card__reason';
        reason.textContent = plate.reason || '';
        article.appendChild(reason);

        var list = document.createElement('ul');
        list.className = 'plan-card__items';
        (plate.items || []).forEach(function (item) {
            var line = document.createElement('li');
            line.textContent = (item.name || 'Dish') + ' · ' + trimNum(item.calories) + ' kcal · ' + money(item.price);
            list.appendChild(line);
        });
        article.appendChild(list);

        var totals = plate.totals || {};
        var summary = document.createElement('p');
        summary.className = 'plan-card__totals';
        summary.textContent = trimNum(totals.calories) + ' kcal · '
            + trimNum(totals.protein_g) + ' g protein · '
            + trimNum(totals.carbs_g) + ' g carbs · '
            + trimNum(totals.fat_g) + ' g fat · '
            + money(totals.price);
        article.appendChild(summary);
        return article;
    }

    function message(text) {
        var paragraph = document.createElement('p');
        paragraph.className = 'card__text';
        paragraph.textContent = text;
        return paragraph;
    }

    function trimNum(value) {
        var formatted = Number(value || 0).toFixed(1);
        return formatted.replace(/0+$/, '').replace(/\.$/, '');
    }

    function money(value) {
        var formatted = Number(value || 0).toFixed(2);
        return formatted.replace(/0+$/, '').replace(/\.$/, '') + ' som';
    }
}());
