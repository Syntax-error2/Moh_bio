(() => {
    const box = document.querySelector('#attendance-today');
    if (!box) return;
    let pending = false;
    async function refresh() {
        if (pending || document.hidden || box.contains(document.activeElement)) return;
        pending = true;
        try {
            const response = await fetch('hr_attendance.php?summary=1', {cache:'no-store'});
            if (!response.ok || response.redirected) throw Error();
            const {html, offices} = await response.json();
            box.innerHTML = html;
            document.querySelectorAll('[data-office-attendance]').forEach(host => {
                const id = host.dataset.officeAttendance;
                const row = offices[id];
                if (!row) {host.replaceChildren(); return;}
                let details = host.querySelector('details');
                if (!details) {
                    details = document.createElement('details');
                    host.append(details);
                }
                const summary = document.createElement('summary');
                summary.textContent = row.present+' of '+row.all+' present · '+row.pending+' pending';
                details.replaceChildren(summary);
                const latest = document.createElement('small');
                latest.textContent = 'Latest punch day · '+(row.latest || 'None on file');
                details.append(latest);
                for (const [key,label] of Object.entries({present:'Present',none:'No punch',leave:'Leave',travel:'Travel',issues:'DTR issues',pending:'Requests'})) {
                    const link = document.createElement('a');
                    link.href = 'hr_attendance.php?office='+id+'&show='+key;
                    link.textContent = label+' '+row[key];
                    details.append(link);
                }
            });
        } catch {
            box.innerHTML = '<p>Attendance update unavailable. <a href="hr_attendance.php">Open attendance review</a></p>';
            document.querySelectorAll('[data-office-attendance]').forEach(host=>host.replaceChildren());
        } finally {pending=false;}
    }
    refresh();
    setInterval(refresh,120000);
    document.addEventListener('visibilitychange',refresh);
})();
