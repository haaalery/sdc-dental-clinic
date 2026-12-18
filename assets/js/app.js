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

// Initial fetch and auto-polling
if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', function() {
        loadNotifications();
        setInterval(loadNotifications, 30000);
    });
} else {
    loadNotifications();
    setInterval(loadNotifications, 30000);
}


