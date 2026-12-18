/**
 * SDC Dental Care System
 * Frontend Interactions & Transparent Calculation Audits
 */

// Open Transparent Calculation Modal (Daily Net Income, etc.)
function openCalculationModal(type = 'daily_net', date = '', branchId = '') {
    const modal = document.getElementById('calculationAuditModal');
    if (!modal) return;

    modal.classList.remove('hidden');

    const formulaEl = document.getElementById('calcModalFormula');
    const grossEl = document.getElementById('calcGrossIncome');
    const expEl = document.getElementById('calcTotalExpenses');
    const netEl = document.getElementById('calcComputedNet');
    const incomeListEl = document.getElementById('calcIncomeItems');
    const expListEl = document.getElementById('calcExpenseItems');

    formulaEl.innerText = 'Loading calculation audit...';
    incomeListEl.innerHTML = '<div class="text-slate-400">Loading payments...</div>';
    expListEl.innerHTML = '<div class="text-slate-400">Loading expenses...</div>';

    fetch(`index.php?page=api_calc_audit&type=${type}&date=${date}&branch_id=${branchId}`)
        .then(res => res.json())
        .then(data => {
            formulaEl.innerText = data.formula || 'No formula details';
            grossEl.innerText = '₱' + Number(data.total_income || 0).toLocaleString(undefined, {minimumFractionDigits: 2});
            expEl.innerText = '₱' + Number(data.total_expense || 0).toLocaleString(undefined, {minimumFractionDigits: 2});
            netEl.innerText = '₱' + Number(data.net_income || 0).toLocaleString(undefined, {minimumFractionDigits: 2});

            // Populate Income items
            if (data.income_items && data.income_items.length > 0) {
                incomeListEl.innerHTML = data.income_items.map(item => `
                    <div class="flex justify-between items-center p-2 bg-slate-50 rounded border border-slate-100">
                        <div>
                            <span class="font-medium text-slate-800">${item.receipt_number}</span> - 
                            <span class="text-slate-600">${item.first_name} ${item.last_name}</span> 
                            <span class="text-[10px] px-1.5 py-0.5 bg-teal-100 text-teal-800 rounded font-semibold ml-1">${item.payment_method}</span>
                        </div>
                        <span class="font-bold text-slate-800">+₱${Number(item.amount_paid).toLocaleString(undefined, {minimumFractionDigits: 2})}</span>
                    </div>
                `).join('');
            } else {
                incomeListEl.innerHTML = '<div class="text-slate-400 italic">No payments collected for this date.</div>';
            }

            // Populate Expense items
            if (data.expense_items && data.expense_items.length > 0) {
                expListEl.innerHTML = data.expense_items.map(item => `
                    <div class="flex justify-between items-center p-2 bg-slate-50 rounded border border-slate-100">
                        <div>
                            <span class="font-medium text-slate-800">${item.title}</span> 
                            <span class="text-[10px] px-1.5 py-0.5 bg-rose-100 text-rose-800 rounded font-semibold ml-1">${item.category}</span>
                            <span class="text-[10px] text-slate-500">(${item.payment_method})</span>
                        </div>
                        <span class="font-bold text-rose-600">-₱${Number(item.amount).toLocaleString(undefined, {minimumFractionDigits: 2})}</span>
                    </div>
                `).join('');
            } else {
                expListEl.innerHTML = '<div class="text-slate-400 italic">No expenses recorded for this date.</div>';
            }
        })
        .catch(err => {
            formulaEl.innerText = 'Error loading calculation: ' + err;
        });
}

function closeCalculationModal() {
    const modal = document.getElementById('calculationAuditModal');
    if (modal) modal.classList.add('hidden');
}

// Open Treatment Formula Inspector Modal
function openTreatmentFormulaModal(treatmentName, dentistName, actualPrice, commissionRate, dentistShare, clinicShare, labFee = 0) {
    const modal = document.getElementById('treatmentFormulaModal');
    if (!modal) return;

    const fee = Number(actualPrice) || 0;
    const lab = Number(labFee) || 0;
    const net = Math.max(0, fee - lab);

    document.getElementById('tModTreatmentName').innerText = treatmentName;
    document.getElementById('tModDentistName').innerText = 'Attending Dentist: ' + dentistName;
    document.getElementById('tModActualPrice').innerText = '₱' + fee.toLocaleString(undefined, {minimumFractionDigits: 2});

    const labRow = document.getElementById('tModLabFeeRow');
    const labEl = document.getElementById('tModLabFee');
    if (labRow && labEl) {
        if (lab > 0) {
            labRow.classList.remove('hidden');
            labEl.innerText = '-₱' + lab.toLocaleString(undefined, {minimumFractionDigits: 2});
        } else {
            labRow.classList.add('hidden');
        }
    }

    const commEl = document.getElementById('tModCommissionable');
    if (commEl) commEl.innerText = '₱' + net.toLocaleString(undefined, {minimumFractionDigits: 2});

    document.getElementById('tModCommissionRate').innerText = Number(commissionRate) + '%';
    document.getElementById('tModDentistShare').innerText = '₱' + Number(dentistShare).toLocaleString(undefined, {minimumFractionDigits: 2});
    document.getElementById('tModClinicShare').innerText = '₱' + Number(clinicShare).toLocaleString(undefined, {minimumFractionDigits: 2});

    modal.classList.remove('hidden');
}

function closeTreatmentFormulaModal() {
    const modal = document.getElementById('treatmentFormulaModal');
    if (modal) modal.classList.add('hidden');
}

// Close modals when clicking backdrop
window.addEventListener('click', function(e) {
    const calcModal = document.getElementById('calculationAuditModal');
    const treatModal = document.getElementById('treatmentFormulaModal');
    if (e.target === calcModal) closeCalculationModal();
    if (e.target === treatModal) closeTreatmentFormulaModal();

    // Close notification dropdown when clicking outside
    const notifContainer = document.getElementById('notifContainer');
    const notifDropdown = document.getElementById('notifDropdown');
    if (notifContainer && notifDropdown && !notifContainer.contains(e.target)) {
        notifDropdown.classList.add('hidden');
    }
});

/**
 * In-App Notification System Handlers
 */
function getApiUrl(pageParam) {
    const base = (typeof window.BASE_URL !== 'undefined') ? window.BASE_URL : '';
    return base + '/index.php?page=' + pageParam;
}

function toggleNotificationDropdown(e) {
    if (e) {
        e.preventDefault();
        e.stopPropagation();
    }
    const dropdown = document.getElementById('notifDropdown');
    if (!dropdown) return;

    const isHidden = dropdown.classList.contains('hidden');
    if (isHidden) {
        dropdown.classList.remove('hidden');
        loadNotifications();
    } else {
        dropdown.classList.add('hidden');
    }
}

function loadNotifications() {
    const badge = document.getElementById('notifBadge');
    const headerCount = document.getElementById('notifHeaderCount');
    const notifList = document.getElementById('notifList');

    fetch(getApiUrl('api_notifications_fetch'))
        .then(res => res.json())
        .then(data => {
            if (!data.success) return;

            const unread = parseInt(data.unread_count || 0);

            // Update badge display and text
            if (badge) {
                if (unread > 0) {
                    badge.innerText = unread > 99 ? '99+' : unread;
                    badge.style.display = 'flex';
                    badge.classList.remove('hidden');
                } else {
                    badge.style.display = 'none';
                    badge.classList.add('hidden');
                }
            }
            if (headerCount) {
                headerCount.innerText = unread;
            }

            // Render list if available
            if (!notifList) return;

            if (!data.items || data.items.length === 0) {
                notifList.innerHTML = `
                    <div class="py-10 px-4 text-center text-slate-400 text-xs flex flex-col items-center justify-center space-y-2">
                        <i data-lucide="bell-off" class="w-8 h-8 text-slate-300 stroke-[1.5]"></i>
                        <span class="font-medium">You're all caught up!</span>
                        <span class="text-[11px] text-slate-400">No recent notifications to display.</span>
                    </div>
                `;
            } else {
                notifList.innerHTML = data.items.map(item => {
                    const isUnread = parseInt(item.is_read) === 0;
                    let iconName = 'bell';
                    let iconColor = 'text-blue-600 bg-blue-50';

                    if (item.type === 'appointment') {
                        iconName = 'calendar';
                        iconColor = 'text-teal-600 bg-teal-50';
                    } else if (item.type === 'billing') {
                        iconName = 'receipt';
                        iconColor = 'text-emerald-600 bg-emerald-50';
                    } else if (item.type === 'commission') {
                        iconName = 'badge-percent';
                        iconColor = 'text-purple-600 bg-purple-50';
                    } else if (item.type === 'inventory') {
                        iconName = 'alert-triangle';
                        iconColor = 'text-amber-600 bg-amber-50';
                    }

                    const link = item.link_url ? item.link_url : '';

                    return `
                        <div onclick="handleNotificationClick(${item.id}, '${link.replace(/'/g, "\\'")}', event)" 
                             class="p-3.5 hover:bg-slate-50 transition cursor-pointer flex items-start space-x-3 ${isUnread ? 'bg-sky-50/40' : ''}">
                            <div class="p-2 rounded-xl ${iconColor} shrink-0 mt-0.5">
                                <i data-lucide="${iconName}" class="w-4 h-4"></i>
                            </div>
                            <div class="flex-1 min-w-0">
                                <div class="flex items-center justify-between">
                                    <h4 class="text-xs font-bold text-slate-800 truncate ${isUnread ? 'text-slate-900' : 'text-slate-700'}">${escapeHtml(item.title)}</h4>
                                    <span class="text-[10px] text-slate-400 ml-2 whitespace-nowrap">${escapeHtml(item.time_ago || '')}</span>
                                </div>
                                <p class="text-xs text-slate-600 mt-0.5 line-clamp-2 leading-relaxed">${escapeHtml(item.message)}</p>
                            </div>
                            ${isUnread ? '<span class="w-2 h-2 rounded-full bg-teal-500 shrink-0 mt-2"></span>' : ''}
                        </div>
                    `;
                }).join('');
            }

            if (window.lucide && typeof lucide.createIcons === 'function') {
                lucide.createIcons();
            }
        })
        .catch(err => {
            console.error('Failed to load notifications:', err);
        });
}

function handleNotificationClick(id, linkUrl, e) {
    if (e) {
        e.preventDefault();
        e.stopPropagation();
    }

    // Mark as read in background
    fetch(getApiUrl('api_notifications_read'), {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: 'id=' + encodeURIComponent(id)
    }).finally(() => {
        if (linkUrl && linkUrl !== '#' && linkUrl !== '') {
            window.location.href = linkUrl;
        } else {
            loadNotifications();
        }
    });
}

function markAllNotificationsRead(e) {
    if (e) {
        e.preventDefault();
        e.stopPropagation();
    }

    fetch(getApiUrl('api_notifications_read_all'), {
        method: 'POST'
    })
    .then(res => res.json())
    .then(() => {
        loadNotifications();
    })
    .catch(err => console.error('Failed to mark all as read:', err));
}

function escapeHtml(text) {
    if (!text) return '';
    return String(text)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;');
}

// Expose handlers globally
window.toggleNotificationDropdown = toggleNotificationDropdown;
window.loadNotifications = loadNotifications;
window.handleNotificationClick = handleNotificationClick;
window.markAllNotificationsRead = markAllNotificationsRead;

/**
 * Reusable Client-Side Table Pagination (Default 10 rows/page)
 * Attach data-paginate="10" (and optional id) to any <tbody>.
 */
const _tablePaginationRegistry = new Map();

function buildPageList(current, total) {
    if (total <= 7) {
        return Array.from({ length: total }, (_, i) => i + 1);
    }
    const pages = [1];
    if (current > 3) pages.push('...');
    const start = Math.max(2, current - 1);
    const end = Math.min(total - 1, current + 1);
    for (let i = start; i <= end; i++) pages.push(i);
    if (current < total - 2) pages.push('...');
    pages.push(total);
    return pages;
}

function setupTablePagination(tbody) {
    if (!tbody || _tablePaginationRegistry.has(tbody)) return;

    const defaultSize = parseInt(tbody.dataset.paginate || '10', 10) || 10;
    const state = {
        tbody: tbody,
        pageSize: defaultSize,
        currentPage: 1,
        controlsEl: null
    };

    const table = tbody.closest('table');
    const scrollWrapper = table ? table.parentElement : null;
    const mountParent = scrollWrapper ? scrollWrapper.parentElement : null;

    if (mountParent) {
        const bar = document.createElement('div');
        bar.className = 'table-pagination-bar px-4 py-3 border-t border-slate-200 bg-slate-50/70 flex flex-col sm:flex-row sm:items-center justify-between gap-2.5 text-xs text-slate-600 select-none';
        mountParent.insertBefore(bar, scrollWrapper.nextSibling);
        state.controlsEl = bar;
    }

    _tablePaginationRegistry.set(tbody, state);
    renderTablePagination(tbody, false);
}

function renderTablePagination(tbodyOrId, resetToFirst = false) {
    const tbody = typeof tbodyOrId === 'string' ? document.getElementById(tbodyOrId) : tbodyOrId;
    if (!tbody) return;
    if (!_tablePaginationRegistry.has(tbody)) {
        setupTablePagination(tbody);
    }

    const state = _tablePaginationRegistry.get(tbody);
    if (!state) return;
    if (resetToFirst) state.currentPage = 1;

    const allRows = Array.from(tbody.querySelectorAll('tr'));
    const dataRows = allRows.filter(r => r.dataset.emptyRow !== '1');
    const emptyRows = allRows.filter(r => r.dataset.emptyRow === '1');
    const matchedRows = dataRows.filter(r => r.dataset.filteredOut !== '1');

    const totalMatched = matchedRows.length;
    const showAll = state.pageSize <= 0;
    const totalPages = showAll ? 1 : Math.max(1, Math.ceil(totalMatched / state.pageSize));
    if (state.currentPage > totalPages) state.currentPage = totalPages;
    if (state.currentPage < 1) state.currentPage = 1;

    const startIdx = showAll ? 0 : (state.currentPage - 1) * state.pageSize;
    const endIdx = showAll ? totalMatched : Math.min(totalMatched, startIdx + state.pageSize);

    dataRows.forEach(r => { r.style.display = 'none'; });
    matchedRows.slice(startIdx, endIdx).forEach(r => { r.style.display = ''; });

    // Dynamic empty state row when search/filter matches nothing
    let filterEmptyRow = tbody.querySelector('tr[data-filter-empty="1"]');
    if (dataRows.length > 0 && totalMatched === 0) {
        if (!filterEmptyRow) {
            filterEmptyRow = document.createElement('tr');
            filterEmptyRow.dataset.filterEmpty = '1';
            const colSpan = (tbody.closest('table')?.querySelectorAll('thead th').length) || 8;
            filterEmptyRow.innerHTML = `<td colspan="${colSpan}" class="text-center py-6 text-slate-400 italic">No matching records found.</td>`;
            tbody.appendChild(filterEmptyRow);
        }
        filterEmptyRow.style.display = '';
    } else if (filterEmptyRow) {
        filterEmptyRow.style.display = 'none';
    }
    emptyRows.forEach(r => {
        r.style.display = dataRows.length === 0 ? '' : 'none';
    });

    if (!state.controlsEl) return;
    if (dataRows.length === 0) {
        state.controlsEl.classList.add('hidden');
        return;
    }
    state.controlsEl.classList.remove('hidden');

    const bar = state.controlsEl;
    bar.innerHTML = '';

    // Left: summary & page-size switcher
    const left = document.createElement('div');
    left.className = 'flex flex-wrap items-center gap-3';
    const fromNum = totalMatched === 0 ? 0 : startIdx + 1;
    const toNum = totalMatched === 0 ? 0 : endIdx;

    const infoSpan = document.createElement('span');
    infoSpan.className = 'text-[11px] text-slate-500';
    infoSpan.innerHTML = `Showing <strong class="text-slate-900">${fromNum}&ndash;${toNum}</strong> of <strong class="text-slate-900">${totalMatched}</strong>`;
    left.appendChild(infoSpan);

    const sizeWrap = document.createElement('label');
    sizeWrap.className = 'inline-flex items-center gap-1.5 text-[11px] text-slate-500';
    sizeWrap.innerHTML = '<span>Rows:</span>';
    const sizeSel = document.createElement('select');
    sizeSel.className = 'px-2 py-1 bg-white border border-slate-200 rounded-lg text-[11px] font-semibold text-slate-700 focus:outline-none focus:ring-1 focus:ring-teal-500 cursor-pointer';
    [
        { val: 10, label: '10' },
        { val: 25, label: '25' },
        { val: 50, label: '50' },
        { val: 0, label: 'All' }
    ].forEach(opt => {
        const o = document.createElement('option');
        o.value = String(opt.val);
        o.textContent = opt.label;
        if (state.pageSize === opt.val) o.selected = true;
        sizeSel.appendChild(o);
    });
    sizeSel.addEventListener('change', () => {
        state.pageSize = parseInt(sizeSel.value, 10) || 0;
        renderTablePagination(tbody, true);
    });
    sizeWrap.appendChild(sizeSel);
    left.appendChild(sizeWrap);
    bar.appendChild(left);

    // Right: page buttons
    if (totalPages > 1) {
        const right = document.createElement('div');
        right.className = 'flex flex-wrap items-center gap-1';

        const makeBtn = (label, targetPage, disabled, isActive) => {
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.textContent = label;
            btn.disabled = disabled;
            btn.className = isActive
                ? 'px-2.5 py-1 rounded-lg bg-slate-900 text-white font-bold text-[11px]'
                : (disabled
                    ? 'px-2.5 py-1 rounded-lg bg-slate-100 text-slate-300 font-semibold text-[11px] cursor-not-allowed'
                    : 'px-2.5 py-1 rounded-lg bg-white border border-slate-200 text-slate-700 hover:bg-slate-100 font-semibold text-[11px] cursor-pointer transition');
            if (!disabled && !isActive) {
                btn.addEventListener('click', () => {
                    state.currentPage = targetPage;
                    renderTablePagination(tbody, false);
                });
            }
            return btn;
        };

        right.appendChild(makeBtn('Prev', state.currentPage - 1, state.currentPage <= 1, false));
        buildPageList(state.currentPage, totalPages).forEach(p => {
            if (p === '...') {
                const dots = document.createElement('span');
                dots.className = 'px-1.5 text-slate-400 text-[11px]';
                dots.textContent = '…';
                right.appendChild(dots);
            } else {
                right.appendChild(makeBtn(String(p), p, false, p === state.currentPage));
            }
        });
        right.appendChild(makeBtn('Next', state.currentPage + 1, state.currentPage >= totalPages, false));
        bar.appendChild(right);
    }
}

function initAllTablePaginations() {
    document.querySelectorAll('tbody[data-paginate]').forEach(setupTablePagination);
}

window.refreshTablePagination = renderTablePagination;

// =====================================================================
// Universal Searchable Select Dropdowns (for long selects >= 6 options)
// =====================================================================
let sdcSsCounter = 0;

function initSearchableSelect(select) {
    if (!select || select.tagName !== 'SELECT' || select.multiple) return;
    if (select.dataset.noSearch === 'true') return;
    if (select.closest('header')) return; // keep compact topbar branch switcher native

    const optCount = select.options ? select.options.length : 0;
    if (optCount < 6 && select.dataset.searchable !== 'true') return;

    // Detect if this select was cloned from an already-initialized row
    const existingId = select.dataset.sdcSsId;
    if (existingId) {
        const matches = document.querySelectorAll(`select[data-sdc-ss-id="${existingId}"]`);
        if (matches.length > 1 && matches[0] !== select) {
            // Cloned select: remove cloned wrapper right next to it and re-init cleanly
            const nextEl = select.nextElementSibling;
            if (nextEl && nextEl.classList.contains('sdc-ss-wrapper')) {
                nextEl.remove();
            }
            delete select.dataset.sdcSsId;
        } else {
            return; // Already initialized and unique
        }
    }

    const ssId = 'sdc-ss-' + (++sdcSsCounter);
    select.dataset.sdcSsId = ssId;

    // Hide native select accessibly (keeps HTML5 `required` validation working)
    select.style.position = 'absolute';
    select.style.width = '1px';
    select.style.height = '1px';
    select.style.opacity = '0';
    select.style.pointerEvents = 'none';
    select.style.margin = '0';
    select.style.padding = '0';
    select.tabIndex = -1;

    const wrapper = document.createElement('div');
    wrapper.className = 'sdc-ss-wrapper relative w-full';
    wrapper.dataset.sdcSsFor = ssId;
    if (select.classList.contains('flex-1')) {
        wrapper.classList.add('flex-1');
    }

    const trigger = document.createElement('button');
    trigger.type = 'button';
    trigger.className = 'sdc-ss-trigger w-full flex items-center justify-between gap-2 px-3 py-2 bg-white border border-slate-200 rounded-xl text-xs font-medium text-slate-800 hover:border-slate-300 focus:outline-none focus:ring-2 focus:ring-teal-500 transition text-left cursor-pointer';

    const labelSpan = document.createElement('span');
    labelSpan.className = 'truncate block';

    const chevron = document.createElement('span');
    chevron.className = 'text-slate-400 shrink-0';
    chevron.innerHTML = '<svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m6 9 6 6 6-6"/></svg>';

    trigger.appendChild(labelSpan);
    trigger.appendChild(chevron);

    const panel = document.createElement('div');
    panel.className = 'sdc-ss-panel hidden absolute left-0 right-0 mt-1 z-50 bg-white border border-slate-200 rounded-xl shadow-xl overflow-hidden min-w-[220px]';

    const searchWrap = document.createElement('div');
    searchWrap.className = 'p-2 border-b border-slate-100 bg-slate-50 flex items-center gap-1.5';
    searchWrap.innerHTML = '<svg class="text-slate-400 shrink-0" xmlns="http://www.w3.org/2000/svg" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>';

    const searchInput = document.createElement('input');
    searchInput.type = 'text';
    searchInput.placeholder = 'Search options...';
    searchInput.className = 'w-full bg-white border border-slate-200 rounded-lg px-2 py-1 text-xs text-slate-800 focus:outline-none focus:ring-1 focus:ring-teal-500';
    searchWrap.appendChild(searchInput);

    const listEl = document.createElement('div');
    listEl.className = 'max-h-60 overflow-y-auto py-1 text-xs';

    panel.appendChild(searchWrap);
    panel.appendChild(listEl);
    wrapper.appendChild(trigger);
    wrapper.appendChild(panel);
    select.insertAdjacentElement('afterend', wrapper);

    function syncLabel() {
        const selOpt = select.options[select.selectedIndex];
        labelSpan.textContent = selOpt ? selOpt.textContent.trim() : '-- Select --';
        if (!select.value) {
            labelSpan.classList.add('text-slate-400');
        } else {
            labelSpan.classList.remove('text-slate-400');
        }
    }

    function renderOptions(query = '') {
        const q = query.trim().toLowerCase();
        listEl.innerHTML = '';
        let matchCount = 0;
        let lastGroup = null;

        Array.from(select.options).forEach(opt => {
            const text = opt.textContent.trim();
            const group = opt.parentElement && opt.parentElement.tagName === 'OPTGROUP' ? opt.parentElement.label : '';
            if (q && !text.toLowerCase().includes(q) && !group.toLowerCase().includes(q)) {
                return;
            }

            if (group && group !== lastGroup) {
                const grpHeader = document.createElement('div');
                grpHeader.className = 'px-3 py-1 text-[10px] font-bold uppercase tracking-wider text-slate-400 bg-slate-50/80 sticky top-0';
                grpHeader.textContent = group;
                listEl.appendChild(grpHeader);
                lastGroup = group;
            }

            const btn = document.createElement('button');
            btn.type = 'button';
            btn.dataset.val = opt.value;
            const isSelected = (opt.value === select.value && select.selectedIndex >= 0 && select.options[select.selectedIndex] === opt);
            btn.className = 'w-full text-left px-3 py-2 transition flex items-center justify-between gap-2 cursor-pointer ' +
                (isSelected ? 'bg-teal-50 text-teal-800 font-semibold' : 'text-slate-700 hover:bg-slate-100') +
                (opt.disabled ? ' opacity-50 pointer-events-none' : '');
            btn.innerHTML = `<span class="truncate"></span>${isSelected ? '<span class="text-teal-600 text-[10px] font-bold shrink-0">✓</span>' : ''}`;
            btn.querySelector('span').textContent = text;

            btn.addEventListener('click', function() {
                select.value = opt.value;
                syncLabel();
                closePanel();
                select.dispatchEvent(new Event('change', { bubbles: true }));
            });

            listEl.appendChild(btn);
            matchCount++;
        });

        if (matchCount === 0) {
            const empty = document.createElement('div');
            empty.className = 'px-3 py-4 text-center text-slate-400 italic';
            empty.textContent = 'No matching options found.';
            listEl.appendChild(empty);
        }
    }

    function openPanel() {
        // Close any other open searchable select panels
        document.querySelectorAll('.sdc-ss-panel:not(.hidden)').forEach(p => {
            if (p !== panel) p.classList.add('hidden');
        });
        panel.classList.remove('hidden');
        searchInput.value = '';
        renderOptions('');
        setTimeout(() => searchInput.focus(), 10);
    }

    function closePanel() {
        panel.classList.add('hidden');
    }

    trigger.addEventListener('click', function(e) {
        e.stopPropagation();
        if (panel.classList.contains('hidden')) {
            openPanel();
        } else {
            closePanel();
        }
    });

    searchInput.addEventListener('input', function() {
        renderOptions(this.value);
    });

    searchInput.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            closePanel();
            trigger.focus();
        } else if (e.key === 'Enter') {
            e.preventDefault();
            const firstBtn = listEl.querySelector('button[data-val]');
            if (firstBtn) firstBtn.click();
        }
    });

    panel.addEventListener('click', e => e.stopPropagation());
    select.addEventListener('change', syncLabel);

    syncLabel();
}

function initAllSearchableSelects() {
    document.querySelectorAll('select').forEach(initSearchableSelect);
}

document.addEventListener('click', function() {
    document.querySelectorAll('.sdc-ss-panel:not(.hidden)').forEach(p => p.classList.add('hidden'));
});

const sdcSelectObserver = new MutationObserver(function(mutations) {
    let hasAddedNodes = false;
    for (const m of mutations) {
        if (m.addedNodes && m.addedNodes.length > 0) {
            hasAddedNodes = true;
            break;
        }
    }
    if (hasAddedNodes) {
        initAllSearchableSelects();
    }
});

// Initial fetch and auto-polling
if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', function() {
        initAllTablePaginations();
        initAllSearchableSelects();
        sdcSelectObserver.observe(document.body, { childList: true, subtree: true });
        loadNotifications();
        setInterval(loadNotifications, 30000);
    });
} else {
    initAllTablePaginations();
    initAllSearchableSelects();
    sdcSelectObserver.observe(document.body, { childList: true, subtree: true });
    loadNotifications();
    setInterval(loadNotifications, 30000);
}


