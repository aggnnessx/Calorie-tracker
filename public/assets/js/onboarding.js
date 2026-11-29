(function () {
    var form = document.getElementById('onboarding-form');
    if (!form) {
        return;
    }

    var steps = Array.prototype.slice.call(form.querySelectorAll('[data-step]'));
    var back = document.getElementById('onboarding-back');
    var next = document.getElementById('onboarding-next');
    var finish = document.getElementById('onboarding-finish');
    var label = document.getElementById('onboarding-step-label');
    var start = parseInt(form.getAttribute('data-start-step') || '1', 10);
    var index = start >= 1 && start <= steps.length ? start - 1 : 0;

    function show() {
        steps.forEach(function (step, stepIndex) {
            step.hidden = stepIndex !== index;
        });
        back.hidden = index === 0;
        next.hidden = index === steps.length - 1;
        finish.hidden = index !== steps.length - 1;
        if (label) {
            label.textContent = (index + 1) + ' / ' + steps.length;
        }
    }

    function invalidIn(step) {
        var fields = step.querySelectorAll('input, select, textarea');
        for (var i = 0; i < fields.length; i += 1) {
            if (!fields[i].checkValidity()) {
                return fields[i];
            }
        }
        return null;
    }

    back.addEventListener('click', function () {
        if (index > 0) {
            index -= 1;
            show();
        }
    });

    next.addEventListener('click', function () {
        var bad = invalidIn(steps[index]);
        if (bad) {
            bad.reportValidity();
            return;
        }
        if (index < steps.length - 1) {
            index += 1;
            show();
        }
    });

    form.addEventListener('submit', function (event) {
        for (var stepIndex = 0; stepIndex < steps.length; stepIndex += 1) {
            var bad = invalidIn(steps[stepIndex]);
            if (bad) {
                event.preventDefault();
                index = stepIndex;
                show();
                bad.reportValidity();
                return;
            }
        }
    });

    show();
}());
