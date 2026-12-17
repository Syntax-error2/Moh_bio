(() => {
    const form = document.querySelector('.report-builder');
    if (!form) return;
    const attendanceLink = document.querySelector('.report-links a[href="printReports.php"]');
    const customLink = document.querySelector('.report-links a[href="printReports.php#custom-report-card"]');
    if (attendanceLink && customLink && !new URLSearchParams(location.search).has('scope')) {
        const markSection = () => {
            const custom = location.hash === '#custom-report-card';
            (custom ? attendanceLink : customLink).removeAttribute('aria-current');
            (custom ? customLink : attendanceLink).setAttribute('aria-current', 'location');
        };
        window.addEventListener('hashchange', markSection);
        markSection();
    }
    const controls = form.elements;
    const boxes = Array.from(form.querySelectorAll('input[type=checkbox]'));
    function refresh() {
        const selected = boxes.filter(box => box.checked).length;
        form.querySelector('.report-count').textContent = selected + ' of ' + boxes.length + ' selected';
        controls.date_to.min = controls.date_from.value;
        controls.date_from.max = controls.date_to.value;
        const field = controls.date_field;
        const dateLabel = field.value === 'auto'
            ? (controls.status_filter.value === 'separated' ? 'Separation date' : 'Date hired')
            : field.selectedOptions[0].text;
        document.getElementById('report-period-label').textContent = dateLabel + ' · Leave dates blank for all years.';
    }
    form.addEventListener('change', event => {
        if (event.target === controls.date_field && controls.date_field.value === 'separation_date' && controls.status_filter.value === 'active') {
            controls.status_filter.value = 'separated';
            boxes.find(box => box.value === 'separation_date').checked = true;
        }
        refresh();
    });
    form.querySelectorAll('[data-year]').forEach(button => button.addEventListener('click', () => {
        const year = button.dataset.year;
        controls.date_from.value = year ? year + '-01-01' : '';
        controls.date_to.value = year ? year + '-12-31' : '';
        refresh();
    }));
    form.querySelectorAll('[data-preset]').forEach(button => button.addEventListener('click', () => {
        const keys = button.dataset.preset.split(' ');
        boxes.forEach(box => {
            if (!box.disabled) box.checked = keys.includes('all') || keys.includes(box.value);
        });
        refresh();
    }));
    refresh();
    const leave = document.querySelector('.report-leave');
    if (leave) leave.addEventListener('submit', event => {
        const month = document.querySelector('.report-attendance [name=dateFrom]');
        if (!month.reportValidity()) {
            event.preventDefault();
            return;
        }
        const [year, number] = month.value.split('-').map(Number);
        leave.elements.date_from.value = month.value + '-01';
        leave.elements.date_to.value = month.value + '-' + new Date(year, number, 0).getDate();
    });
})();
