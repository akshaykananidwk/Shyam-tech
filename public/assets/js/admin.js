/* S.M. admin JS — sidebar toggle, dashboard chart, system-update runner */
(function () {
    'use strict';
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
    const base = window.location.origin;

    document.getElementById('sidebarToggle')?.addEventListener('click', function () {
        document.getElementById('adminSidebar')?.classList.toggle('open');
    });

    function post(url, data) {
        const opts = { method: 'POST', headers: { 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-Token': csrf } };
        if (data instanceof FormData) { opts.body = data; }
        return fetch(url, opts).then(r => r.json());
    }

    /* ---- Dashboard sales chart ---- */
    const chartEl = document.getElementById('salesChart');
    if (chartEl && window.Chart) {
        fetch(base + '/admin/dashboard/chart').then(r => r.json()).then(d => {
            new Chart(chartEl, {
                type: 'line',
                data: {
                    labels: d.labels,
                    datasets: [
                        { label: 'Revenue', data: d.revenue, borderColor: '#4361ee', backgroundColor: 'rgba(67,97,238,.12)', fill: true, tension: .35, yAxisID: 'y' },
                        { label: 'Orders', data: d.orders, borderColor: '#e63946', backgroundColor: 'rgba(230,57,70,.1)', tension: .35, yAxisID: 'y1' }
                    ]
                },
                options: {
                    responsive: true, maintainAspectRatio: false,
                    scales: { y: { beginAtZero: true, position: 'left' }, y1: { beginAtZero: true, position: 'right', grid: { drawOnChartArea: false } } }
                }
            });
        });
    }

    /* ---- System Update: check ---- */
    const checkBtn = document.getElementById('btnCheckUpdate');
    if (checkBtn) {
        checkBtn.addEventListener('click', function () {
            const box = document.getElementById('updateResult');
            checkBtn.disabled = true;
            box.innerHTML = '<div class="text-muted">Checking GitHub…</div>';
            post(base + '/admin/system-update/check', new FormData()).then(res => {
                if (!res.ok) { box.innerHTML = '<div class="alert alert-danger">' + res.message + '</div>'; return; }
                if (res.up_to_date) {
                    box.innerHTML = '<div class="alert alert-success"><i class="bi bi-check-circle"></i> ' + res.message + ' (v' + res.current_version + ')</div>';
                    return;
                }
                let files = (res.changed_files || []).map(f => '<li><code>' + f.status[0].toUpperCase() + '</code> ' + escapeHtml(f.file) + '</li>').join('');
                let log = (res.changelog || []).map(c => '<li><b>' + c.sha + '</b> ' + escapeHtml(c.message.split('\n')[0]) + ' <span class="text-muted small">— ' + escapeHtml(c.author) + '</span></li>').join('');
                box.innerHTML =
                    '<div class="alert alert-warning"><b>Update available!</b></div>' +
                    '<table class="table table-sm"><tr><th>Current</th><td>v' + res.current_version + ' (' + res.installed_commit + ')</td></tr>' +
                    '<tr><th>New commit</th><td>' + res.new_commit + '</td></tr>' +
                    '<tr><th>Message</th><td>' + escapeHtml(res.commit_message.split('\n')[0]) + '</td></tr>' +
                    '<tr><th>Author</th><td>' + escapeHtml(res.author) + '</td></tr>' +
                    '<tr><th>Date</th><td>' + escapeHtml(res.date) + '</td></tr></table>' +
                    (log ? '<h6>Changelog</h6><ul class="small">' + log + '</ul>' : '') +
                    (files ? '<h6>Changed files (' + res.changed_files.length + ')</h6><ul class="small">' + files + '</ul>' : '') +
                    '<button class="btn btn-primary" id="btnRunUpdate"><i class="bi bi-cloud-arrow-down"></i> Update Now</button>';
                document.getElementById('btnRunUpdate')?.addEventListener('click', runUpdate);
            }).finally(() => { checkBtn.disabled = false; });
        });
    }

    function runUpdate() {
        if (!confirm('This will back up the site, download the update, and apply it. The store goes into maintenance mode briefly. Continue?')) return;
        const btn = document.getElementById('btnRunUpdate');
        if (btn) { btn.disabled = true; }
        const bar = document.getElementById('updateProgressBar');
        const barWrap = document.getElementById('updateProgressWrap');
        const logBox = document.getElementById('updateProgressLog');
        if (barWrap) { barWrap.hidden = false; }
        if (logBox) { logBox.innerHTML = ''; }

        // Poll progress while the update runs.
        const poll = setInterval(() => {
            fetch(base + '/admin/system-update/progress').then(r => r.json()).then(p => {
                if (bar) { bar.style.width = p.percent + '%'; bar.textContent = p.percent + '%'; }
                if (logBox && p.status) {
                    const line = document.createElement('div');
                    line.className = p.ok ? '' : 'err';
                    line.textContent = '[' + p.percent + '%] ' + p.status;
                    logBox.appendChild(line);
                    logBox.scrollTop = logBox.scrollHeight;
                }
                if (p.done) { clearInterval(poll); }
            });
        }, 900);

        post(base + '/admin/system-update/run', new FormData()).then(res => {
            clearInterval(poll);
            if (bar) { bar.style.width = '100%'; bar.textContent = '100%'; bar.classList.toggle('bg-danger', !res.ok); }
            (res.log || []).forEach(l => {
                if (logBox) {
                    const line = document.createElement('div');
                    line.className = l.ok ? '' : 'err';
                    line.textContent = '[' + l.percent + '%] ' + l.status;
                    logBox.appendChild(line);
                }
            });
            alert(res.message);
            if (res.ok) { setTimeout(() => location.reload(), 1500); }
        }).catch(() => { clearInterval(poll); alert('Update request failed. Check server logs.'); })
          .finally(() => { if (btn) { btn.disabled = false; } });
    }

    function escapeHtml(s) {
        return String(s == null ? '' : s).replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    }
})();
