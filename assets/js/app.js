(function () {
    'use strict';

    // ---------------- TAB SWITCHING ----------------
    const tabButtons = Array.from(document.querySelectorAll('.ledger-tab'));
    const tabPanels = Array.from(document.querySelectorAll('.tab-panel'));

    function activateTab(tabId, updateHash) {
        tabButtons.forEach(function (btn) {
            const isMatch = btn.dataset.tab === tabId;
            btn.classList.toggle('active', isMatch);
            btn.setAttribute('aria-selected', isMatch ? 'true' : 'false');
        });
        tabPanels.forEach(function (panel) {
            panel.classList.toggle('active', panel.id === 'tab-' + tabId);
        });
        if (updateHash) {
            history.replaceState(null, '', '#' + tabId);
        }
    }

    tabButtons.forEach(function (btn) {
        btn.addEventListener('click', function () {
            activateTab(btn.dataset.tab, true);
        });
    });

    // Restore tab from URL hash
    function restoreTabFromHash() {
        const hash = (window.location.hash || '').replace('#', '');
        if (hash === 'q1' || hash === 'q2' || hash === 'q3') {
            activateTab(hash, false);
        }
    }
    restoreTabFromHash();
    window.addEventListener('hashchange', restoreTabFromHash);

    // ---------------- HELPERS ----------------
    function escapeHtml(str) {
        return String(str === null || str === undefined ? '' : str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function setOptions(selectEl, items, placeholder, valueKey, labelBuilder) {
        selectEl.innerHTML = '';
        const ph = document.createElement('option');
        ph.value = '';
        ph.textContent = placeholder;
        selectEl.appendChild(ph);

        items.forEach(function (item) {
            const opt = document.createElement('option');
            opt.value = item[valueKey];
            opt.textContent = labelBuilder(item);
            selectEl.appendChild(opt);
        });
    }

    // ---------------- CHAINED DROPDOWNS ----------------
    function wireChainedDropdowns(lgaSel, wardSel, puSel) {
        lgaSel.addEventListener('change', function () {
            const lgaId = lgaSel.value;
            wardSel.disabled = true;
            puSel.disabled = true;
            setOptions(wardSel, [], '— Select LGA first —', '', function () { return ''; });
            setOptions(puSel, [], '— Select Ward first —', '', function () { return ''; });

            if (!lgaId) return;

            fetch('api/get_wards.php?lga_id=' + encodeURIComponent(lgaId))
                .then(function (r) { return r.json(); })
                .then(function (json) {
                    if (json && json.success && Array.isArray(json.data) && json.data.length > 0) {
                        setOptions(wardSel, json.data, '— Select Ward —', 'ward_id', function (w) {
                            return 'Ward ' + w.ward_id + (w.uniquewardid ? ' (UID ' + w.uniquewardid + ')' : '');
                        });
                        wardSel.disabled = false;
                    } else {
                        setOptions(wardSel, [], '— No wards found —', '', function () { return ''; });
                        wardSel.disabled = true;
                    }
                })
                .catch(function () {
                    setOptions(wardSel, [], '— Load error —', '', function () { return ''; });
                });
        });

        wardSel.addEventListener('change', function () {
            const lgaId = lgaSel.value;
            const wardId = wardSel.value;
            puSel.disabled = true;
            setOptions(puSel, [], '— Select Ward first —', '', function () { return ''; });

            if (!lgaId || !wardId) return;

            fetch('api/get_pus.php?lga_id=' + encodeURIComponent(lgaId) + '&ward_id=' + encodeURIComponent(wardId))
                .then(function (r) { return r.json(); })
                .then(function (json) {
                    if (json && json.success && Array.isArray(json.data) && json.data.length > 0) {
                        setOptions(puSel, json.data, '— Select Polling Unit —', 'uniqueid', function (pu) {
                            const name = pu.polling_unit_name || 'Unnamed Unit';
                            const num = pu.polling_unit_number ? ' [' + pu.polling_unit_number + ']' : '';
                            return name + num + ' (#' + pu.uniqueid + ')';
                        });
                        puSel.disabled = false;
                    } else {
                        setOptions(puSel, [], '— No polling units found —', '', function () { return ''; });
                        puSel.disabled = true;
                    }
                })
                .catch(function () {
                    setOptions(puSel, [], '— Load error —', '', function () { return ''; });
                });
        });
    }

    const q1Lga = document.getElementById('q1-lga');
    const q1Ward = document.getElementById('q1-ward');
    const q1Pu = document.getElementById('q1-pu');
    if (q1Lga && q1Ward && q1Pu) {
        wireChainedDropdowns(q1Lga, q1Ward, q1Pu);
    }

    const q3Lga = document.getElementById('q3-lga');
    const q3Ward = document.getElementById('q3-ward');
    const q3Pu = document.getElementById('q3-pu');
    if (q3Lga && q3Ward && q3Pu) {
        wireChainedDropdowns(q3Lga, q3Ward, q3Pu);
    }

    // ---------------- Q1: LOAD POLLING UNIT DETAILS ----------------
    const q1Area = document.getElementById('q1-result-area');

    function renderQ1(puId) {
        if (!q1Area) return;
        q1Area.innerHTML = '<div class="ledger-card neutral"><p class="empty-state">Loading polling unit result sheet…</p></div>';

        fetch('api/get_pu_details.php?uniqueid=' + encodeURIComponent(puId))
            .then(function (r) { return r.json(); })
            .then(function (json) {
                if (!json || !json.success) {
                    q1Area.innerHTML = '<div class="ledger-card"><div class="alert alert-error">' +
                        escapeHtml(json && json.message ? json.message : 'Could not load polling unit.') +
                        '</div></div>';
                    return;
                }

                const meta = json.meta || {};
                const results = Array.isArray(json.results) ? json.results : [];

                let html = '';
                html += '<div class="ledger-card neutral">';
                html += '<p class="section-label">Polling Unit Metadata</p>';
                html += '<div class="pu-summary-grid">';
                html += '<div class="summary-cell"><span class="k">Polling Unit</span><span class="v">' +
                        escapeHtml(meta.polling_unit_name || 'Unnamed') + '</span></div>';
                html += '<div class="summary-cell"><span class="k">Unit Number</span><span class="v">' +
                        escapeHtml(meta.polling_unit_number || '—') + '</span></div>';
                html += '<div class="summary-cell"><span class="k">Ward ID</span><span class="v">' +
                        escapeHtml(meta.ward_id || '—') + '</span></div>';
                html += '<div class="summary-cell"><span class="k">LGA</span><span class="v">' +
                        escapeHtml(meta.lga_name || ('LGA #' + (meta.lga_id || '—'))) + '</span></div>';
                html += '</div>';
                html += '</div>';

                html += '<div class="ledger-card">';
                html += '<h2>Recorded Party Scores</h2>';
                html += '<p class="lede">All entries submitted for polling unit #' + escapeHtml(meta.uniqueid) + '.</p>';

                if (results.length === 0) {
                    html += '<div class="empty-state">No results have been announced for this polling unit.</div>';
                } else {
                    // Group by entered_by_user + date_entered batch
                    const batches = {};
                    results.forEach(function (row) {
                        const key = (row.entered_by_user || 'Unknown') + '||' + (row.date_entered || '');
                        if (!batches[key]) {
                            batches[key] = [];
                        }
                        batches[key].push(row);
                    });

                    const batchKeys = Object.keys(batches);
                    let grandTotal = 0;

                    html += '<div class="ledger-table-wrap"><table class="ledger-table">';
                    html += '<thead><tr><th>Party</th><th class="num">Score</th><th>Entered By</th><th>Date Entered</th></tr></thead>';
                    html += '<tbody>';

                    batchKeys.forEach(function (key) {
                        const rows = batches[key];
                        const first = rows[0];
                        const label = (first.entered_by_user && first.entered_by_user.trim() !== '')
                            ? first.entered_by_user.trim()
                            : 'Unspecified Officer';
                        const dt = first.date_entered || '—';

                        html += '<tr class="batch-row"><td colspan="4">Batch · ' +
                                escapeHtml(label) + ' · ' + escapeHtml(dt) +
                                ' · <span class="badge badge-terracotta">' + rows.length + ' entries</span></td></tr>';

                        rows.forEach(function (r) {
                            const score = parseInt(r.party_score, 10) || 0;
                            grandTotal += score;
                            html += '<tr>';
                            html += '<td><span class="badge">' + escapeHtml(r.party_abbreviation) + '</span></td>';
                            html += '<td class="num">' + score.toLocaleString() + '</td>';
                            html += '<td>' + escapeHtml(r.entered_by_user || '—') + '</td>';
                            html += '<td>' + escapeHtml(r.date_entered || '—') + '</td>';
                            html += '</tr>';
                        });
                    });

                    html += '</tbody>';
                    html += '<tfoot><tr><td colspan="1">Total Recorded Votes</td><td class="num">' +
                            grandTotal.toLocaleString() + '</td><td colspan="2"></td></tr></tfoot>';
                    html += '</table></div>';
                }
                html += '</div>';

                q1Area.innerHTML = html;
            })
            .catch(function () {
                q1Area.innerHTML = '<div class="ledger-card"><div class="alert alert-error">Network error while loading polling unit results.</div></div>';
            });
    }

    if (q1Pu) {
        q1Pu.addEventListener('change', function () {
            if (q1Pu.value) {
                renderQ1(q1Pu.value);
            } else if (q1Area) {
                q1Area.innerHTML = '';
            }
        });
    }

    // ---------------- Q2: LGA COLLATION ----------------
    const q2Lga = document.getElementById('q2-lga');
    const q2LoadBtn = document.getElementById('q2-load-btn');
    const q2Area = document.getElementById('q2-result-area');

    function renderQ2() {
        if (!q2Area) return;
        const lgaId = q2Lga ? q2Lga.value : '';
        if (!lgaId) {
            q2Area.innerHTML = '<div class="ledger-card"><div class="alert alert-warn">Please select an LGA first.</div></div>';
            return;
        }

        q2Area.innerHTML = '<div class="ledger-card neutral"><p class="empty-state">Collating polling unit results…</p></div>';

        fetch('api/get_lga_collation.php?lga_id=' + encodeURIComponent(lgaId))
            .then(function (r) { return r.json(); })
            .then(function (json) {
                if (!json || !json.success) {
                    q2Area.innerHTML = '<div class="ledger-card"><div class="alert alert-error">' +
                        escapeHtml(json && json.message ? json.message : 'Could not collate results.') +
                        '</div></div>';
                    return;
                }

                const primary = Array.isArray(json.primary) ? json.primary : [];
                const audit = Array.isArray(json.audit) ? json.audit : [];
                const lgaName = json.lga_name || ('LGA #' + lgaId);

                let html = '';
                html += '<div class="ledger-card">';
                html += '<h2>Collated PU Results · ' + escapeHtml(lgaName) + '</h2>';
                html += '<p class="lede">Sum of all polling unit party scores under this LGA (derived from <code>announced_pu_results</code>).</p>';

                if (primary.length === 0) {
                    html += '<div class="empty-state">No polling unit results found for this LGA.</div>';
                } else {
                    let total = 0;
                    html += '<div class="ledger-table-wrap"><table class="ledger-table">';
                    html += '<thead><tr><th>Party</th><th class="num">Sum of PU Scores</th><th class="num">Polling Units Reporting</th></tr></thead>';
                    html += '<tbody>';
                    primary.forEach(function (row) {
                        const sum = parseInt(row.total_score, 10) || 0;
                        total += sum;
                        html += '<tr>';
                        html += '<td><span class="badge badge-terracotta">' + escapeHtml(row.party_abbreviation) + '</span></td>';
                        html += '<td class="num">' + sum.toLocaleString() + '</td>';
                        html += '<td class="num">' + (parseInt(row.pu_count, 10) || 0) + '</td>';
                        html += '</tr>';
                    });
                    html += '</tbody>';
                    html += '<tfoot><tr><td>Grand Total</td><td class="num">' +
                            total.toLocaleString() + '</td><td class="num"></td></tr></tfoot>';
                    html += '</table></div>';
                }
                html += '</div>';

                // Audit comparison section
                html += '<div class="ledger-card neutral">';
                html += '<h2>Audit Reference · Announced LGA Figures</h2>';
                html += '<p class="lede">Pulled from <code>announced_lga_results</code> strictly for comparison against the PU collation above.</p>';

                if (audit.length === 0) {
                    html += '<div class="empty-state">No announced LGA reference figures available for this LGA.</div>';
                } else {
                    html += '<div class="ledger-table-wrap"><table class="ledger-table">';
                    html += '<thead><tr><th>Party</th><th class="num">Announced LGA Score</th></tr></thead>';
                    html += '<tbody>';
                    audit.forEach(function (row) {
                        const score = parseInt(row.party_score, 10) || 0;
                        html += '<tr>';
                        html += '<td><span class="badge badge-ochre">' + escapeHtml(row.party_abbreviation) + '</span></td>';
                        html += '<td class="num">' + score.toLocaleString() + '</td>';
                        html += '</tr>';
                    });
                    html += '</tbody></table></div>';
                }
                html += '</div>';

                q2Area.innerHTML = html;
            })
            .catch(function () {
                q2Area.innerHTML = '<div class="ledger-card"><div class="alert alert-error">Network error while collating LGA results.</div></div>';
            });
    }

    if (q2LoadBtn) {
        q2LoadBtn.addEventListener('click', renderQ2);
    }

    // ---------------- Q3: FORM VALIDATION ----------------
    const q3Form = document.getElementById('q3-form');
    if (q3Form) {
        q3Form.addEventListener('submit', function (e) {
            const puSel = document.getElementById('q3-pu');
            const enteredBy = document.getElementById('q3-entered-by');
            if (!puSel || !puSel.value) {
                e.preventDefault();
                alert('Please select a polling unit.');
                return;
            }
            if (!enteredBy || enteredBy.value.trim() === '') {
                e.preventDefault();
                alert('Please enter the officer name.');
                return;
            }

            const inputs = q3Form.querySelectorAll('input[type="number"]');
            let hasNonZero = false;
            inputs.forEach(function (inp) {
                const val = parseInt(inp.value, 10);
                if (!isNaN(val) && val > 0) {
                    hasNonZero = true;
                }
            });
            if (!hasNonZero) {
                e.preventDefault();
                alert('At least one party must have a score greater than 0.');
            }
        });
    }

    // ---------------- DEEP LINK: ?view_pu=123 ----------------
    const urlParams = new URLSearchParams(window.location.search);
    const viewPu = urlParams.get('view_pu');
    if (viewPu) {
        activateTab('q1', true);
        // Load PU details directly without needing LGA/Ward selection
        if (q1Area) {
            renderQ1(viewPu);
        }
    }

        // ---------------- Q3: LIVE TOTAL ----------------
    const q3TotalEl = document.getElementById('q3-live-total');
    if (q3Form && q3TotalEl) {
        function updateQ3Total() {
            let sum = 0;
            q3Form.querySelectorAll('.party-input-card input[type="number"]').forEach(function (inp) {
                const v = parseInt(inp.value, 10);
                if (!isNaN(v) && v > 0) sum += v;
            });
            q3TotalEl.textContent = sum.toLocaleString();
        }
        q3Form.addEventListener('input', updateQ3Total);
        q3Form.addEventListener('reset', function () {
            setTimeout(updateQ3Total, 0);
        });
        updateQ3Total();
    }
})();