(function () {
    var api = window.plannerApi;
    var form = document.getElementById('plan-form');
    var results = document.getElementById('plan-results');
    var status = document.getElementById('plan-status');
    var submit = document.getElementById('plan-submit');
    if (!api || !form || !results || !status) {
        return;
    }

    form.addEventListener('submit', function (event) {
        event.preventDefault();
        var calories = value('calories');
        var budget = value('budget');
        setBusy(true, 'Planning…');
        setStatus('Planning…', false);
        results.textContent = '';

        post(api.generateUrl, {
            date: api.date,
            calories: calories,
            budget: budget,
            meal_type: value('meal_type')
        }).then(function (data) {
            setBusy(false, 'Plan a meal');
            if (!data || data.ok === false) {
                setStatus((data && (data.error || data.message)) || 'The planner could not answer. Refresh the page and try again.', true);
                return;
            }
            var plates = Array.isArray(data.results) ? data.results : [];
            if (plates.length === 0) {
                setStatus(data.message || 'No plate fits what you have left.', true);
                return;
            }
            setStatus('', false);
            plates.forEach(function (plate) {
                results.appendChild(card(plate));
            });
        }).catch(function () {
            setBusy(false, 'Plan a meal');
            setStatus('The planner could not answer. Refresh the page and try again.', true);
        });
    });

    function card(plate) {
        var article = document.createElement('article');
        article.className = 'plan-card';
        var title = document.createElement('h3');
        title.className = 'plan-card__title';
        title.textContent = plate.title || 'Plate';
        article.appendChild(title);

        var reason = document.createElement('p');
        reason.className = 'plan-card__reason';
        reason.textContent = plate.reason || '';
        article.appendChild(reason);

        var list = document.createElement('ul');
        list.className = 'plan-card__items';
        var ids = [];
        (plate.items || []).forEach(function (item) {
            ids.push(item.id);
            var line = document.createElement('li');
            line.textContent = (item.name || 'Dish') + ' · ' + trimNum(item.calories) + ' kcal · '
                + trimNum(item.protein_g) + ' g protein · ' + money(item.price);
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

        var button = document.createElement('button');
        button.className = 'btn btn--primary';
        button.type = 'button';
        button.textContent = 'Log this meal';
        button.addEventListener('click', function () {
            logPlate(ids, button);
        });
        article.appendChild(button);
        return article;
    }

    function logPlate(ids, button) {
        setBusy(true, 'Plan a meal');
        setStatus('Saving this meal…', false);
        post(api.logUrl, {
            date: api.date,
            meal_type: value('meal_type'),
            food_ids: ids
        }).then(function (data) {
            setBusy(false, 'Plan a meal');
            if (!data || data.ok === false) {
                setStatus((data && (data.error || data.message)) || 'This meal could not be logged.', true);
                return;
            }
            button.disabled = true;
            button.textContent = 'Logged';
            var link = document.createElement('a');
            link.href = api.diaryUrl;
            link.textContent = 'Open the diary';
            status.hidden = false;
            status.className = 'card__text planner-status';
            status.textContent = 'Logged to your diary. ';
            status.appendChild(link);
        }).catch(function () {
            setBusy(false, 'Plan a meal');
            setStatus('This meal could not be logged. Refresh the page and try again.', true);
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
                    return JSON.parse(text);
                } catch (error) {
                    return { ok: false, error: 'The planner could not answer. Refresh the page and try again.' };
                }
            });
        });
    }

    function value(name) {
        var field = form.querySelector('[name="' + name + '"]');
        return field ? field.value.trim() : '';
    }

    function setBusy(busy, label) {
        if (submit) {
            submit.disabled = busy;
            submit.textContent = label;
        }
        results.querySelectorAll('button').forEach(function (node) {
            node.disabled = busy;
        });
        form.setAttribute('aria-busy', busy ? 'true' : 'false');
    }

    function setStatus(text, isError) {
        status.hidden = text === '';
        status.textContent = text;
        status.className = 'card__text planner-status' + (isError ? ' is-error' : '');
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
