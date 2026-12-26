<?php
$pageTitle = 'Invoice: ' . htmlspecialchars($invoice['invoice_number']);
require_once __DIR__ . '/../layouts/header.php';
$balance = (float)$invoice['balance_amount'];
$isAdmin = (Session::role() === 'admin');
$discStatus = $invoice['discount_status'] ?? 'none';
?>

<!-- Header -->
<div class="mb-6 flex flex-col md:flex-row md:items-center md:justify-between gap-4">
    <div>
        <div class="flex items-center space-x-3">
            <h2 class="text-2xl font-bold text-slate-900 tracking-tight"><?= htmlspecialchars($invoice['invoice_number']) ?></h2>
            <?php $viewInvDot = $invoice['payment_status'] === 'paid' ? 'bg-emerald-500' : ((float)$invoice['paid_amount'] > 0 ? 'bg-amber-500' : 'bg-rose-500'); ?>
            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md bg-white border border-slate-200 text-xs font-semibold text-slate-700 capitalize shadow-2xs">
                <span class="w-1.5 h-1.5 rounded-full <?= $viewInvDot ?>"></span>
                <span><?= str_replace('_', ' ', $invoice['payment_status']) ?></span>
            </span>
        </div>
        <?php
        $patientDisplay = $invoice['display_patient_name'] ?? trim(($invoice['first_name'] ?? '') . ' ' . ($invoice['last_name'] ?? ''));
        $codeDisplay = !empty($invoice['patient_code']) ? ' (' . htmlspecialchars($invoice['patient_code']) . ')' : ' (Online Guest)';
        ?>
        <p class="text-xs text-slate-500 mt-1">
            Patient: <strong class="text-slate-800"><?= htmlspecialchars($patientDisplay) ?></strong> 
            <?= $codeDisplay ?> • <?= htmlspecialchars($invoice['branch_name']) ?>
        </p>
    </div>

    <div class="flex flex-wrap items-center gap-2">
        <?php if (!empty($invoice['appointment_id'])): ?>
            <a href="<?= BASE_URL ?>/index.php?page=appointment_view&id=<?= (int)$invoice['appointment_id'] ?>" class="px-3.5 py-2 bg-white border border-slate-200 hover:bg-slate-50 text-slate-700 text-xs font-semibold rounded-xl transition">
                View Appointment (<?= htmlspecialchars($invoice['appointment_code'] ?? 'APT') ?>)
            </a>
        <?php endif; ?>
        <?php if (!empty($invoice['patient_id'])): ?>
            <a href="<?= BASE_URL ?>/index.php?page=patient_view&id=<?= (int)$invoice['patient_id'] ?>&tab=invoices" class="px-3.5 py-2 bg-white border border-slate-200 hover:bg-slate-50 text-slate-700 text-xs font-semibold rounded-xl transition">
                Patient Record &amp; Plans
            </a>
        <?php endif; ?>
        <a href="<?= BASE_URL ?>/index.php?page=billing" class="px-4 py-2 bg-slate-200 hover:bg-slate-300 text-slate-700 text-xs font-semibold rounded-xl transition">
            &larr; Back to Invoices
        </a>
    </div>
</div>

<?php if (!empty($prevBalances['total_previous_balance']) && $prevBalances['total_previous_balance'] > 0): ?>
    <div class="mb-6 bg-white rounded-xl border border-slate-200 border-l-4 border-l-rose-500 p-4 shadow-xs text-xs">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 mb-2">
            <div>
                <h3 class="font-bold text-slate-900 uppercase tracking-wider text-[11px]">Carried-Over Balance from Previous Appointments</h3>
                <p class="text-slate-500 mt-0.5">Unpaid balances from prior visits continue into subsequent appointments until settled.</p>
            </div>
            <span class="font-mono text-sm font-extrabold text-rose-600">
                Prior Balance: <?= APP_CURRENCY ?><?= number_format($prevBalances['total_previous_balance'], 2) ?>
            </span>
        </div>
        <div class="flex flex-wrap gap-2 pt-2 border-t border-slate-100">
            <?php foreach ($prevBalances['invoices'] as $prevInv): ?>
                <a href="<?= BASE_URL ?>/index.php?page=invoice_view&id=<?= (int)$prevInv['id'] ?>"
                   class="inline-flex items-center gap-1.5 px-2.5 py-1 bg-slate-50 hover:bg-slate-100 border border-slate-200 rounded-lg font-mono text-[11px] text-slate-700">
                    <span><?= htmlspecialchars($prevInv['invoice_number']) ?> (<?= date('M d', strtotime($prevInv['appointment_date'])) ?>)</span>
                    <strong class="text-rose-600"><?= APP_CURRENCY ?><?= number_format($prevInv['balance_amount'], 2) ?></strong>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
<?php endif; ?>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-8">
    <!-- Left Column: Record Payment Form -->
    <div class="space-y-6">
        <div class="bg-white rounded-2xl border border-slate-200 shadow-xs p-5">
            <h3 class="text-xs font-bold uppercase tracking-wider text-slate-400 mb-4 flex items-center space-x-2">
                <i data-lucide="wallet" class="w-4 h-4 text-teal-600"></i>
                <span>Record Patient Payment</span>
            </h3>

            <?php if ($balance <= 0): ?>
                <div class="p-4 bg-emerald-50 border border-emerald-200 rounded-xl text-xs text-emerald-800 text-center font-medium">
                    <i data-lucide="check-circle" class="w-6 h-6 mx-auto mb-1 text-emerald-600"></i>
                    This invoice is fully settled. No remaining balance due.
                </div>
            <?php else: ?>
                <form id="recordPaymentForm" action="<?= BASE_URL ?>/index.php?page=record_payment" method="POST" class="space-y-4">
                    <input type="hidden" name="invoice_id" value="<?= $invoice['id'] ?>">

                    <?php
                    $origPayBal = (float)($feeBreakdown['original_balance'] ?? $balance);
                    $addPayBal  = (float)($feeBreakdown['additional_balance'] ?? 0.00);
                    ?>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 uppercase mb-1">Amount to Pay (Original / Plan <?= APP_CURRENCY ?>)</label>
                        <input type="number" step="0.01" min="0" max="<?= $balance ?>" name="amount_paid" id="inpAmountPaid" value="<?= number_format($origPayBal, 2, '.', '') ?>" oninput="updateCombinedPaymentTotal()"
                               class="w-full p-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm font-bold text-slate-900 focus:bg-white focus:ring-1 focus:ring-teal-500">
                        <span class="text-[11px] text-slate-400 mt-1 block">Original / Plan balance due: <?= APP_CURRENCY ?><?= number_format($origPayBal, 2) ?></span>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 uppercase mb-1">Additional Fees (<?= APP_CURRENCY ?>)</label>
                        <input type="number" step="0.01" min="0" max="<?= $balance ?>" name="additional_fee_paid" id="inpAdditionalPaid" value="<?= number_format($addPayBal, 2, '.', '') ?>" oninput="updateCombinedPaymentTotal()"
                               class="w-full p-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm font-bold text-amber-800 focus:bg-white focus:ring-1 focus:ring-teal-500">
                        <div class="flex items-center justify-between text-[11px] mt-1">
                            <span class="text-slate-400">Additional fee balance: <?= APP_CURRENCY ?><?= number_format($addPayBal, 2) ?></span>
                            <span class="font-bold text-slate-700">Total to Collect: <span id="lblTotalCollect" class="font-mono text-teal-700"><?= APP_CURRENCY ?><?= number_format($origPayBal + $addPayBal, 2) ?></span></span>
                        </div>
                    </div>

                    <!-- Payment Method (Cash, Online, Card) - Explicit Interview Requirement -->
                    <div>
                        <label class="block text-xs font-bold text-slate-700 uppercase mb-1">Payment Method</label>
                        <select name="payment_method" id="selPaymentMethod" onchange="toggleRefField(this.value)" required 
                                class="w-full p-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs font-semibold focus:bg-white focus:ring-1 focus:ring-teal-500">
                            <option value="Cash">Cash</option>
                            <option value="Online">Online (GCash / Maya / Bank Transfer)</option>
                            <option value="Card">Card (Debit / Credit Card Terminal)</option>
                        </select>
                    </div>

                    <div id="refNumberContainer" class="hidden">
                        <label class="block text-xs font-bold text-slate-700 uppercase mb-1">Reference / Approval No.</label>
                        <input type="text" name="reference_number" id="inpRefNumber" placeholder="e.g. GCash Ref / POS Slip Approval #"
                               class="w-full p-2 bg-slate-50 border border-slate-200 rounded-lg text-xs font-mono">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 uppercase mb-1">Payment Notes</label>
                        <input type="text" name="notes" placeholder="e.g. Initial deposit for braces installment..."
                               class="w-full p-2 bg-slate-50 border border-slate-200 rounded-lg text-xs">
                    </div>
                </form>
            <?php endif; ?>
        </div>

        <!-- Optional Discount & Admin Approval Card -->
        <?php if (Session::hasRole(['admin', 'front_desk'])): ?>
            <div class="bg-white rounded-2xl border border-slate-200 shadow-xs p-5 text-xs space-y-3">
                <div class="flex items-center justify-between">
                    <h3 class="text-xs font-bold uppercase tracking-wider text-slate-400">Optional Discount</h3>
                    <span class="px-2 py-0.5 rounded bg-slate-100 text-slate-700 text-[10px] font-semibold uppercase"><?= htmlspecialchars($discStatus) ?></span>
                </div>

                <?php if ($discStatus === 'pending'): ?>
                    <div class="p-3 rounded-xl bg-slate-50 border border-slate-200 text-slate-800 space-y-2">
                        <p class="font-semibold">
                            Requested Discount:
                            <?= ($invoice['discount_type'] ?? 'fixed') === 'percent' ? number_format((float)$invoice['discount_value'], 2) . '%' : (APP_CURRENCY . number_format((float)$invoice['discount_value'], 2)) ?>
                        </p>
                        <?php if (!empty($invoice['discount_reason'])): ?>
                            <p class="text-[11px]">Reason: <?= htmlspecialchars($invoice['discount_reason']) ?></p>
                        <?php endif; ?>
                        <?php if ($isAdmin): ?>
                            <div class="flex gap-2 pt-1">
                                <form action="<?= BASE_URL ?>/index.php?page=billing_decide_discount" method="POST" class="flex-1">
                                    <input type="hidden" name="invoice_id" value="<?= $invoice['id'] ?>">
                                    <input type="hidden" name="decision" value="approved">
                                    <button type="submit" class="w-full py-1.5 bg-emerald-600 hover:bg-emerald-700 text-white font-semibold rounded-lg">Approve</button>
                                </form>
                                <form action="<?= BASE_URL ?>/index.php?page=billing_decide_discount" method="POST" class="flex-1">
                                    <input type="hidden" name="invoice_id" value="<?= $invoice['id'] ?>">
                                    <input type="hidden" name="decision" value="rejected">
                                    <button type="submit" class="w-full py-1.5 bg-rose-600 hover:bg-rose-700 text-white font-semibold rounded-lg">Reject</button>
                                </form>
                            </div>
                        <?php else: ?>
                            <p class="text-[11px] text-amber-700 italic">Waiting for Admin approval before reducing balance.</p>
                        <?php endif; ?>
                    </div>
                <?php elseif ($balance > 0): ?>
                    <form action="<?= BASE_URL ?>/index.php?page=billing_request_discount" method="POST" class="space-y-2.5">
                        <input type="hidden" name="invoice_id" value="<?= $invoice['id'] ?>">
                        <div class="grid grid-cols-2 gap-2">
                            <select name="discount_type" class="p-2 bg-slate-50 border border-slate-200 rounded-lg">
                                <option value="fixed">Fixed (<?= APP_CURRENCY ?>)</option>
                                <option value="percent">Percent (%)</option>
                            </select>
                            <input type="number" step="0.01" min="0.01" name="discount_value" required placeholder="Amount / %" class="p-2 bg-slate-50 border border-slate-200 rounded-lg font-mono font-bold">
                        </div>
                        <input type="text" name="discount_reason" placeholder="Reason (e.g. Senior / PWD / Promo)" class="w-full p-2 bg-slate-50 border border-slate-200 rounded-lg">
                        <button type="submit" class="w-full py-2 bg-slate-900 hover:bg-slate-800 text-white font-semibold rounded-lg transition">
                            <?= $isAdmin ? 'Apply Approved Discount' : 'Submit Discount for Admin Approval' ?>
                        </button>
                    </form>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <!-- Balance Card (Account Summary) -->
        <div class="bg-slate-900 rounded-2xl p-5 text-white shadow-xs">
            <span class="text-xs uppercase font-bold text-slate-400">Account Summary</span>
            <div class="mt-3 space-y-2 text-xs">
                <div class="flex justify-between text-slate-300">
                    <span>Original / Plan Fee:</span>
                    <span class="font-mono"><?= APP_CURRENCY ?><?= number_format($feeBreakdown['original_billed'] ?? $invoice['subtotal'], 2) ?></span>
                </div>
                <?php if (($feeBreakdown['additional_billed'] ?? 0) > 0): ?>
                    <div class="flex justify-between text-amber-300">
                        <span>Additional Fees (Add-ons):</span>
                        <span class="font-mono"><?= APP_CURRENCY ?><?= number_format($feeBreakdown['additional_billed'], 2) ?></span>
                    </div>
                <?php endif; ?>
                <div class="flex justify-between text-slate-300 pt-1 border-t border-slate-700/70">
                    <span>Subtotal:</span>
                    <span class="font-mono"><?= APP_CURRENCY ?><?= number_format($invoice['subtotal'], 2) ?></span>
                </div>
                <div class="flex justify-between text-slate-300">
                    <span>
                        Discount
                        <?php if ($discStatus === 'pending'): ?>
                            <span class="ml-1 px-1.5 py-0.5 rounded bg-amber-500/20 text-amber-300 text-[10px]">Pending Admin</span>
                        <?php elseif ($discStatus === 'rejected'): ?>
                            <span class="ml-1 px-1.5 py-0.5 rounded bg-rose-500/20 text-rose-300 text-[10px]">Rejected</span>
                        <?php endif; ?>:
                    </span>
                    <span class="font-mono text-amber-400">-<?= APP_CURRENCY ?><?= number_format($invoice['discount_amount'], 2) ?></span>
                </div>
                <div class="flex justify-between font-bold text-white border-t border-slate-700 pt-1">
                    <span>Net Invoice Total:</span>
                    <span class="font-mono text-sm"><?= APP_CURRENCY ?><?= number_format($invoice['total_amount'], 2) ?></span>
                </div>
                <div class="flex justify-between text-emerald-400 pt-1">
                    <span>Total Paid to Date:</span>
                    <span class="font-mono font-bold"><?= APP_CURRENCY ?><?= number_format($invoice['paid_amount'], 2) ?></span>
                </div>
                <div class="flex justify-between font-extrabold text-base border-t border-slate-700 pt-2 <?= $balance > 0 ? 'text-rose-400' : 'text-emerald-400' ?>">
                    <span>Remaining Balance:</span>
                    <span class="font-mono"><?= APP_CURRENCY ?><?= number_format($balance, 2) ?></span>
                </div>
                <?php if (!empty($prevBalances['total_previous_balance']) && $prevBalances['total_previous_balance'] > 0): ?>
                    <div class="flex justify-between text-xs text-rose-300 border-t border-slate-700 pt-2">
                        <span>Combined w/ Prior Balance:</span>
                        <span class="font-mono font-bold"><?= APP_CURRENCY ?><?= number_format($balance + (float)$prevBalances['total_previous_balance'], 2) ?></span>
                    </div>
                <?php endif; ?>
                <?php if (!empty($linkedPlan) && !empty($linkedPlanSchedule)): ?>
                    <div class="border-t border-slate-700 pt-2 space-y-1 text-[11px] text-teal-300">
                        <div class="flex justify-between">
                            <span>Linked Plan Balance:</span>
                            <span class="font-mono font-bold"><?= APP_CURRENCY ?><?= number_format((float)$linkedPlanSchedule['remaining_balance'], 2) ?></span>
                        </div>
                        <?php if ((float)$linkedPlanSchedule['advance_credit'] > 0): ?>
                            <div class="flex justify-between text-emerald-300">
                                <span>Advance Credit:</span>
                                <span class="font-mono font-bold"><?= APP_CURRENCY ?><?= number_format((float)$linkedPlanSchedule['advance_credit'], 2) ?></span>
                            </div>
                        <?php endif; ?>
                        <?php if (!empty($linkedPlanSchedule['next_due_date'])): ?>
                            <div class="flex justify-between text-slate-300">
                                <span>Next Due (<?= date('M d, Y', strtotime($linkedPlanSchedule['next_due_date'])) ?>):</span>
                                <span class="font-mono font-bold"><?= APP_CURRENCY ?><?= number_format((float)$linkedPlanSchedule['next_due_amount'], 2) ?></span>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <?php if ($balance > 0): ?>
            <button type="submit" form="recordPaymentForm" class="w-full py-3 bg-teal-600 hover:bg-teal-700 text-white font-bold rounded-xl text-xs shadow-sm transition flex items-center justify-center space-x-1.5">
                <i data-lucide="receipt" class="w-4 h-4"></i>
                <span>Accept Payment & Print Receipt</span>
            </button>
        <?php endif; ?>
    </div>

    <!-- Right 2 Columns: Itemized Treatments & Payment Transactions -->
    <div class="lg:col-span-2 space-y-6">
        <!-- Itemized Treatments -->
        <div class="bg-white rounded-2xl border border-slate-200 shadow-xs p-6">
            <h3 class="text-base font-bold text-slate-900 mb-4">Itemized Treatments & Procedures Billed</h3>
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-xs">
                    <thead>
                        <tr class="bg-slate-50 text-slate-500 uppercase font-bold border-b border-slate-200">
                            <th class="py-2.5 px-3">Procedure Description</th>
                            <th class="py-2.5 px-3">Attending Dentist</th>
                            <th class="py-2.5 px-3 text-right">Fee</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <?php foreach ($treatments as $t): ?>
                            <tr>
                                <td class="py-2.5 px-3 font-semibold text-slate-800">
                                    <?= htmlspecialchars($t['treatment_name']) ?>
                                    <?php if (($t['fee_category'] ?? 'original') === 'additional'): ?>
                                        <span class="ml-1.5 px-1.5 py-0.5 rounded bg-amber-50 text-amber-700 border border-amber-200 text-[10px] font-semibold">Additional Fee</span>
                                    <?php else: ?>
                                        <span class="ml-1.5 px-1.5 py-0.5 rounded bg-slate-100 text-slate-600 text-[10px] font-medium">Original / Plan</span>
                                    <?php endif; ?>
                                    <?php if (!empty($t['notes'])): ?>
                                        <span class="text-[10px] text-slate-400 block"><?= htmlspecialchars($t['notes']) ?></span>
                                    <?php endif; ?>
                                </td>
                                <td class="py-2.5 px-3 text-slate-600"><?= htmlspecialchars((stripos(trim($t['dentist_name']), 'Dr.') === 0 ? '' : 'Dr. ') . $t['dentist_name']) ?></td>
                                <td class="py-2.5 px-3 text-right font-mono font-bold text-slate-900"><?= APP_CURRENCY ?><?= number_format($t['actual_price'], 2) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Payment History Transactions & Printable Receipts -->
        <div class="bg-white rounded-2xl border border-slate-200 shadow-xs p-6">
            <h3 class="text-base font-bold text-slate-900 mb-4">Payment Receipts Issued</h3>
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-xs">
                    <thead>
                        <tr class="bg-slate-50 text-slate-500 uppercase font-bold border-b border-slate-200">
                            <th class="py-2.5 px-3">Receipt #</th>
                            <th class="py-2.5 px-3">Date</th>
                            <th class="py-2.5 px-3">Method</th>
                            <th class="py-2.5 px-3">Reference #</th>
                            <th class="py-2.5 px-3 text-right">Amount</th>
                            <th class="py-2.5 px-3 text-center">Print</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <?php if (empty($payments)): ?>
                            <tr>
                                <td colspan="6" class="text-center py-6 text-slate-400 italic">No payments recorded yet for this invoice.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($payments as $pay): ?>
                                <tr class="hover:bg-slate-50 transition">
                                    <td class="py-2.5 px-3 font-mono font-bold text-teal-700"><?= htmlspecialchars($pay['receipt_number']) ?></td>
                                    <td class="py-2.5 px-3 text-slate-600"><?= date('M d, Y h:i A', strtotime($pay['payment_date'])) ?></td>
                                    <td class="py-2.5 px-3">
                                        <span class="px-2 py-0.5 rounded font-semibold text-[10px] bg-slate-100 text-slate-700">
                                            <?= htmlspecialchars($pay['payment_method']) ?>
                                        </span>
                                        <span class="ml-1 px-1.5 py-0.5 rounded text-[10px] font-medium <?= ($pay['payment_category'] ?? 'combined') === 'additional' ? 'bg-amber-50 text-amber-700' : 'bg-slate-50 text-slate-500' ?>">
                                            <?= ucfirst($pay['payment_category'] ?? 'combined') ?>
                                        </span>
                                    </td>
                                    <td class="py-2.5 px-3 font-mono text-slate-500"><?= htmlspecialchars($pay['reference_number'] ?: '-') ?></td>
                                    <td class="py-2.5 px-3 text-right font-mono font-bold text-emerald-600"><?= APP_CURRENCY ?><?= number_format($pay['amount_paid'], 2) ?></td>
                                    <td class="py-2.5 px-3 text-center">
                                        <a href="<?= BASE_URL ?>/index.php?page=receipt&id=<?= $pay['id'] ?>" target="_blank" 
                                           class="px-2.5 py-1 bg-slate-100 hover:bg-teal-50 hover:text-teal-700 text-slate-700 font-semibold rounded border border-slate-200 transition inline-flex items-center space-x-1">
                                            <i data-lucide="printer" class="w-3.5 h-3.5"></i>
                                            <span>Print</span>
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script>
function toggleRefField(method) {
    const container = document.getElementById('refNumberContainer');
    if (method === 'Online' || method === 'Card') {
        container.classList.remove('hidden');
    } else {
        container.classList.add('hidden');
    }
}

function updateCombinedPaymentTotal() {
    var orig = parseFloat(document.getElementById('inpAmountPaid')?.value || '0') || 0;
    var add = parseFloat(document.getElementById('inpAdditionalPaid')?.value || '0') || 0;
    var lbl = document.getElementById('lblTotalCollect');
    if (lbl) {
        lbl.textContent = '<?= APP_CURRENCY ?>' + (orig + add).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }
}
</script>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>

