<!-- MODAL DETAIL PRODUK & BUKTI PEMBAYARAN -->
<div id="twoWayAuditModal" class="fixed inset-0 z-50 bg-slate-900/70 backdrop-blur-sm flex items-center justify-center p-4 hidden">
    <div class="bg-white rounded-3xl max-w-4xl w-full p-5 sm:p-6 shadow-2xl border border-slate-100 relative max-h-[92vh] flex flex-col">

        <!-- Modal Header -->
        <div class="flex items-center justify-between pb-3 border-b border-slate-100 mb-4 shrink-0 gap-3">
            <div class="flex items-center gap-3 min-w-0">
                <div class="w-10 h-10 rounded-xl bg-slate-900 text-white flex items-center justify-center font-bold shadow-sm shrink-0">
                    <i data-lucide="receipt" class="w-5 h-5"></i>
                </div>
                <div class="min-w-0">
                    <h3 class="font-extrabold text-corporate text-base truncate">Detail Pembayaran &amp; Bukti Transfer</h3>
                    <p class="text-xs text-slate-500 mt-0.5 truncate" id="auditModalSubtitle">Pesanan</p>
                </div>
            </div>
            <button type="button" onclick="closeTwoWayAuditModal()" class="text-slate-400 hover:text-slate-600 p-1.5 rounded-xl hover:bg-slate-100 transition-colors shrink-0">
                <i data-lucide="x" class="w-5 h-5"></i>
            </button>
        </div>

        <!-- Body Scrollable: Rincian Produk & Harga + Bukti Pembayaran Compact -->
        <div class="flex-1 overflow-y-auto space-y-4">
            <!-- Alasan Penolakan (muncul jika status ditolak) -->
            <div id="auditModalRejectionAlert" class="hidden p-3.5 bg-rose-50 border border-rose-200 rounded-2xl text-xs text-rose-900">
                <strong class="font-bold text-rose-800 flex items-center gap-1.5 mb-1">
                    <i data-lucide="alert-octagon" class="w-4 h-4 text-rose-600"></i>
                    <span>Pembayaran Ditolak:</span>
                </strong>
                <p id="auditModalRejectionText" class="text-rose-700 leading-relaxed"></p>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-12 gap-4 items-start">
                <!-- Kiri: Keterangan Produk & Harga -->
                <div class="lg:col-span-5 bg-slate-50 border border-slate-200/80 rounded-2xl p-4 space-y-3 text-xs">
                    <div>
                        <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-0.5">Produk / Layanan yang Dibeli</p>
                        <p class="font-extrabold text-corporate text-sm leading-snug" id="sumServiceName">-</p>
                    </div>

                    <div class="pt-2.5 border-t border-slate-200/80 space-y-1.5">
                        <div class="flex justify-between gap-2">
                            <span class="text-slate-500">Perusahaan</span>
                            <span class="font-bold text-slate-800 text-right" id="sumCompany">-</span>
                        </div>
                        <div class="flex justify-between gap-2">
                            <span class="text-slate-500">Nama PIC</span>
                            <span class="font-semibold text-slate-700 text-right" id="sumClientName">-</span>
                        </div>
                        <div class="flex justify-between gap-2">
                            <span class="text-slate-500">No. WhatsApp</span>
                            <span class="font-mono text-slate-700 text-right" id="sumClientPhone">-</span>
                        </div>
                        <div class="flex justify-between gap-2">
                            <span class="text-slate-500">No. Invoice</span>
                            <span class="font-mono text-slate-700 text-right" id="sumInvoiceNumber">-</span>
                        </div>
                        <div class="flex justify-between gap-2">
                            <span class="text-slate-500">Metode Bayar</span>
                            <span class="font-semibold text-slate-700 text-right" id="sumPaymentMethod">-</span>
                        </div>
                    </div>

                    <div class="pt-2.5 border-t border-slate-200/80 space-y-1.5">
                        <div class="flex justify-between gap-2">
                            <span class="text-slate-500">Harga Produk</span>
                            <span class="font-semibold text-slate-800" id="sumBasePrice">Rp 0</span>
                        </div>
                        <div id="sumDiscountRow" class="hidden flex justify-between gap-2 text-emerald-700 font-semibold">
                            <span id="sumDiscountLabel">Potongan Voucher</span>
                            <span id="sumDiscountAmount">- Rp 0</span>
                        </div>
                        <div class="flex justify-between gap-2 pt-2 border-t border-slate-200 text-sm">
                            <span class="font-bold text-corporate">Total Tagihan</span>
                            <span class="font-extrabold text-sky-700" id="sumTotalCost">Rp 0</span>
                        </div>
                        <div class="flex justify-between gap-2 p-2.5 rounded-xl bg-amber-50 border border-amber-200/80 mt-2">
                            <span class="font-bold text-amber-800">Nominal Transfer</span>
                            <span class="font-extrabold text-amber-900" id="sumPaidAmount">Rp 0</span>
                        </div>
                    </div>
                </div>

                <!-- Kanan: Bukti Pembayaran (Ukuran Ringkas & Zoom Proporsional) -->
                <div class="lg:col-span-7 flex flex-col gap-2">
                    <div class="flex items-center justify-between">
                        <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Bukti Pembayaran</span>
                        <div class="flex items-center gap-1">
                            <button type="button" onclick="zoomProof(-0.2)" class="px-2 py-1 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-lg text-xs font-bold transition" title="Perkecil">
                                <i data-lucide="zoom-out" class="w-3.5 h-3.5"></i>
                            </button>
                            <span id="proofZoomLabel" class="text-[11px] font-mono font-bold text-slate-600 px-1.5 min-w-[44px] text-center">100%</span>
                            <button type="button" onclick="zoomProof(0.2)" class="px-2 py-1 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-lg text-xs font-bold transition" title="Perbesar">
                                <i data-lucide="zoom-in" class="w-3.5 h-3.5"></i>
                            </button>
                            <button type="button" onclick="resetProofZoom()" class="px-2 py-1 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-lg text-[11px] font-bold transition" title="Reset Ukuran">
                                Reset
                            </button>
                        </div>
                    </div>

                    <div class="overflow-auto bg-slate-100 rounded-2xl border border-slate-200 p-3 flex items-start justify-center h-[320px]">
                        <img id="proofImagePreview" src="" alt="Bukti Pembayaran"
                             class="rounded-xl shadow-sm object-contain transition-all duration-150"
                             style="max-height: 290px; width: auto; max-width: 100%; height: auto;">
                    </div>
                </div>
            </div>
        </div>

        <!-- Footer Aksi -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pt-4 mt-4 border-t border-slate-100 shrink-0">
            <a id="auditProofLink" href="#" target="_blank" rel="noopener noreferrer" class="text-xs font-bold text-sky-600 hover:underline flex items-center gap-1.5">
                <i data-lucide="external-link" class="w-3.5 h-3.5"></i>
                <span>Buka Bukti di Tab Baru</span>
            </a>
            <div id="auditActionButtons" class="flex items-center gap-2">
                <form id="modalApproveForm" method="POST" class="inline">
                    @csrf
                    <input type="hidden" name="status" value="success">
                    <button type="submit" class="px-4 py-2 bg-emerald-600 hover:bg-emerald-500 text-white rounded-xl text-xs font-bold flex items-center gap-1.5 shadow-sm transition">
                        <i data-lucide="check" class="w-4 h-4"></i>
                        <span>Terima</span>
                    </button>
                </form>
                <button type="button" onclick="triggerRejectFromAudit()" class="px-4 py-2 bg-rose-600 hover:bg-rose-500 text-white rounded-xl text-xs font-bold flex items-center gap-1.5 shadow-sm transition">
                    <i data-lucide="x" class="w-4 h-4"></i>
                    <span>Tolak</span>
                </button>
            </div>
        </div>
    </div>
</div>

<!-- MODAL TOLAK PEMBAYARAN -->
<div id="rejectPaymentModal" class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-sm flex items-center justify-center p-4 hidden">
    <div class="bg-white rounded-3xl max-w-md w-full p-6 shadow-2xl border border-slate-100 relative">
        <div class="flex items-center justify-between pb-4 border-b border-slate-100 mb-5">
            <div>
                <h3 class="font-bold text-corporate text-base">Tolak Bukti Pembayaran</h3>
                <p class="text-xs text-slate-400" id="rejectOrderLabel">Order</p>
            </div>
            <button type="button" onclick="document.getElementById('rejectPaymentModal').classList.add('hidden')" class="text-slate-400 hover:text-slate-600 p-1">
                <i data-lucide="x" class="w-5 h-5"></i>
            </button>
        </div>
        <form id="rejectPaymentForm" method="POST" class="space-y-4">
            @csrf
            <input type="hidden" name="status" value="failed">
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Alasan Penolakan Pembayaran *</label>
                <textarea id="rejectionReasonInput" name="rejection_reason" rows="3" required placeholder="Cth: Nominal transfer tidak sesuai tagihan atau gambar bukti buram." class="w-full text-xs p-3 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:outline-none focus:border-rose-500"></textarea>
                <p class="text-[11px] text-slate-400 mt-1">Alasan penolakan ini otomatis tersimpan ke catatan audit dan disampaikan ke portal pelanggan.</p>
            </div>
            <div class="flex justify-end gap-2 pt-2">
                <button type="button" onclick="document.getElementById('rejectPaymentModal').classList.add('hidden')" class="px-4 py-2 text-xs font-semibold text-slate-500">Batal</button>
                <button type="submit" class="px-5 py-2.5 bg-rose-600 hover:bg-rose-500 text-white font-bold text-xs rounded-xl shadow-md">Kirim Penolakan</button>
            </div>
        </form>
    </div>
</div>

<script>
    window.paymentAudits = window.paymentAudits || {};
    window.paymentSummaries = window.paymentSummaries || {};

    let currentActivePaymentId = null;
    let currentSuggestedRejection = '';
    let currentOrderNumber = '';
    let currentPaymentStatus = 'waiting_confirmation';
    let currentProofZoom = 1;
    const BASE_PROOF_HEIGHT = 290;

    function formatRupiahModal(amount) {
        const num = Number(amount || 0);
        return 'Rp ' + Math.round(num).toLocaleString('id-ID');
    }

    function applyProofZoom() {
        const img = document.getElementById('proofImagePreview');
        const lbl = document.getElementById('proofZoomLabel');
        if (img) {
            if (currentProofZoom <= 1) {
                img.style.maxHeight = Math.round(BASE_PROOF_HEIGHT * currentProofZoom) + 'px';
                img.style.maxWidth = '100%';
                img.style.height = 'auto';
                img.style.width = 'auto';
            } else {
                img.style.maxHeight = 'none';
                img.style.maxWidth = 'none';
                img.style.height = Math.round(BASE_PROOF_HEIGHT * currentProofZoom) + 'px';
                img.style.width = 'auto';
            }
        }
        if (lbl) lbl.innerText = Math.round(currentProofZoom * 100) + '%';
    }

    function zoomProof(delta) {
        currentProofZoom = Math.min(2.6, Math.max(0.6, Math.round((currentProofZoom + delta) * 10) / 10));
        applyProofZoom();
    }

    function resetProofZoom() {
        currentProofZoom = 1;
        applyProofZoom();
    }

    function openTwoWayAuditModal(paymentId, orderNumber, status, rejectionReason) {
        currentActivePaymentId = paymentId;
        currentOrderNumber = orderNumber || '';
        currentPaymentStatus = status || 'waiting_confirmation';
        currentSuggestedRejection = '';
        resetProofZoom();

        const summary = window.paymentSummaries[String(paymentId)] || {};

        document.getElementById('auditModalSubtitle').innerText =
            'ID Pembayaran #' + paymentId + (currentOrderNumber ? ' • ' + currentOrderNumber : '');

        document.getElementById('sumServiceName').innerText = summary.service_name || 'Layanan Perizinan';
        document.getElementById('sumCompany').innerText = summary.company_name || '-';
        document.getElementById('sumClientName').innerText = summary.client_name || '-';
        document.getElementById('sumClientPhone').innerText = summary.client_phone || '-';
        document.getElementById('sumInvoiceNumber').innerText = summary.invoice_number || '-';
        document.getElementById('sumPaymentMethod').innerText = summary.payment_method || '-';
        document.getElementById('sumBasePrice').innerText = formatRupiahModal(summary.base_price ?? summary.total_cost ?? summary.amount);
        document.getElementById('sumTotalCost').innerText = formatRupiahModal(summary.total_cost ?? summary.amount);
        document.getElementById('sumPaidAmount').innerText = formatRupiahModal(summary.amount);

        const discountRow = document.getElementById('sumDiscountRow');
        const discountAmt = Number(summary.discount_amount || 0);
        if (discountRow && discountAmt > 0) {
            discountRow.classList.remove('hidden');
            document.getElementById('sumDiscountLabel').innerText =
                summary.promo_code ? 'Potongan Voucher (' + summary.promo_code + ')' : 'Potongan Voucher';
            document.getElementById('sumDiscountAmount').innerText = '- ' + formatRupiahModal(discountAmt);
        } else if (discountRow) {
            discountRow.classList.add('hidden');
        }

        const proofUrl = '/pembayaran/' + paymentId + '/bukti';
        document.getElementById('auditProofLink').href = proofUrl;
        document.getElementById('proofImagePreview').src = proofUrl;
        document.getElementById('modalApproveForm').action = '/finance/payment/' + paymentId + '/verify';

        const actionBtns = document.getElementById('auditActionButtons');
        if (actionBtns) {
            actionBtns.style.display = currentPaymentStatus === 'waiting_confirmation' ? 'flex' : 'none';
        }

        const rejectBox = document.getElementById('auditModalRejectionAlert');
        const rejectText = document.getElementById('auditModalRejectionText');
        if (rejectBox && rejectText) {
            if (currentPaymentStatus === 'failed' && rejectionReason) {
                rejectText.textContent = rejectionReason;
                rejectBox.classList.remove('hidden');
            } else {
                rejectText.textContent = '';
                rejectBox.classList.add('hidden');
            }
        }

        document.getElementById('twoWayAuditModal').classList.remove('hidden');
        if (window.lucide) {
            lucide.createIcons();
        }
    }

    window.openPaymentDetailModal = openTwoWayAuditModal;

    function closeTwoWayAuditModal() {
        document.getElementById('twoWayAuditModal').classList.add('hidden');
    }

    function triggerRejectFromAudit() {
        closeTwoWayAuditModal();
        openRejectPaymentModal(currentActivePaymentId, currentOrderNumber, currentSuggestedRejection);
    }

    function openRejectPaymentModal(paymentId, orderNumber, defaultReason) {
        currentActivePaymentId = paymentId;
        currentOrderNumber = orderNumber || '';
        document.getElementById('rejectOrderLabel').innerText = 'Nomor Pesanan: ' + (orderNumber || '-');
        document.getElementById('rejectPaymentForm').action = '/finance/payment/' + paymentId + '/verify';

        const reasonInput = document.getElementById('rejectionReasonInput');
        reasonInput.value = (defaultReason && defaultReason.trim() !== '') ? defaultReason : '';

        document.getElementById('rejectPaymentModal').classList.remove('hidden');
    }
</script>
