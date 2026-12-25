(function () {
    'use strict';

    const HOVER_CLASS = 'intercept-hover';
    const overlay = document.createElement('div');
    const label = document.createElement('div');
    let current = null;

    overlay.className = 'intercept-overlay';
    label.className = 'intercept-label';
    overlay.appendChild(label);

    // All attributes hold space-separated values in the same order.
    function getValues(element, attribute) {
        return (element.getAttribute(attribute) || '').split(' ');
    }

    function getLabelText(element) {
        const types = getValues(element, 'intercept_type');
        // Present only when the class and template are enabled in the admin; "-" means no value.
        const details = {
            class: getValues(element, 'intercept_class'),
            template: getValues(element, 'intercept_template')
        };

        return getValues(element, 'intercept_name').map((name, index) => {
            const lines = [name + ' (' + types[index] + ')'];

            Object.keys(details).forEach((key) => {
                const value = details[key][index];

                if (value && value !== '-') {
                    lines.push('  ' + key + ': ' + value);
                }
            });

            return lines.join('\n');
        }).join('\n');
    }

    // Shows the label above the element or, without room there, at its visible top.
    function updateLabel(rect) {
        const alignRight = rect.left + label.offsetWidth > document.documentElement.clientWidth;
        const fitsAbove = rect.top >= label.offsetHeight;

        label.style.top = (fitsAbove ? -label.offsetHeight : Math.max(0, -rect.top)) + 'px';
        label.style.left = alignRight ? 'auto' : '0';
        label.style.right = alignRight ? '0' : 'auto';
    }

    // Places the overlay exactly over the highlighted element.
    function updateOverlay() {
        if (!current) {
            overlay.style.display = 'none';
            return;
        }

        const rect = current.getBoundingClientRect();

        if (!overlay.isConnected) {
            document.body.appendChild(overlay);
        }

        overlay.style.top = rect.top + 'px';
        overlay.style.left = rect.left + 'px';
        overlay.style.width = rect.width + 'px';
        overlay.style.height = rect.height + 'px';
        overlay.style.display = 'block';
        label.textContent = getLabelText(current);
        updateLabel(rect);
    }

    function highlight(element) {
        if (element === current) {
            return;
        }

        if (current) {
            current.classList.remove(HOVER_CLASS);
        }

        if (element) {
            element.classList.add(HOVER_CLASS);
        }

        current = element;
        updateOverlay();
    }

    // Listening on document also covers elements added later, such as the minicart.
    document.addEventListener('mouseover', function (event) {
        highlight(event.target.closest('[intercept_name]'));
    });

    // The mouse left the page.
    document.documentElement.addEventListener('mouseleave', function () {
        highlight(null);
    });

    // A fixed overlay does not follow the page. Capture also catches scrolling inside inner elements.
    window.addEventListener('scroll', updateOverlay, {capture: true, passive: true});
    window.addEventListener('resize', updateOverlay);
}());
