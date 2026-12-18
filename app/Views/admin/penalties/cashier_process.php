<?= $this->extend('layouts/admin') ?>

<?= $this->section('title') ?>Process Payment - Cashier<?= $this->endSection() ?>

<?= $this->section('content') ?>
<?php
    $mainTicketId    = trim((string) ($violation['ticket_id'] ?? ''));
    $mainTotal       = (float) ($violation['penalty_amount'] ?? 0);
    $otherTickets    = $other_tickets ?? [];
    $selectedTickets = array_map('strval', (array) old('ticket_ids', [], false));

    $personName = trim((string) ($violator['driver_name'] ?? ''));
    if ($personName === '') {
        $personName = trim((string) ($violation['driver_name'] ?? ''));
    }
    if ($personName === '') {
        $personName = 'Unknown violator';
    }

    $plate = trim((string) ($violator['license_plate'] ?? ''));
    if ($plate === '') {
        $plate = trim((string) ($violation['license_plate'] ?? ''));
    }

    $licenseNumber = trim((string) ($violator['license_number'] ?? ''));
    if ($licenseNumber === '') {
        $licenseNumber = trim((string) ($violation['license_number'] ?? ''));
    }

    $collectorName = session_user_full_name();
    if ($collectorName === '') {
        $collectorName = trim((string) (session()->get('username') ?? ''));
    }
    if ($collectorName === '') {
        $collectorName = 'Administrator';
    }

    $collectorSignature    = trim((string) ($collector_signature ?? ''));
    $hasCollectorSignature = $collectorSignature !== '';
?>
<div class="container-fluid py-4 cashier-page">
    <div class="row justify-content-center">
        <div class="col-xl-10">
            <?= $this->include('admin/penalties/_cashier_tabs') ?>

            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                <div>
                    <h4 class="mb-0">Process payment</h4>
                    <p class="text-muted small mb-0">Confirm the tickets and collect the computed amount. The OR opens for printing after saving.</p>
                </div>
                <a href="<?= base_url('cashier?q=' . rawurlencode($mainTicketId)) ?>" class="btn btn-outline-secondary btn-sm">
                    <i class="bi bi-arrow-left me-1" aria-hidden="true"></i> Back to counter
                </a>
            </div>

            <form action="<?= base_url('penalties/store') ?>" method="post" id="cashierPaymentForm">
                <?= csrf_field() ?>
                <input type="hidden" name="violation_id" value="<?= (int) ($violation['id'] ?? 0) ?>">
                <?php if ($mainTicketId !== ''): ?>
                    <input type="hidden" name="ticket_ids[]" value="<?= esc($mainTicketId, 'attr') ?>">
                <?php endif; ?>
                <input type="hidden" name="payment_method" value="Cash">
                <input type="hidden" name="collecting_officer_signature" id="collecting_officer_signature" value="<?= esc($collectorSignature) ?>">

                <div class="row g-3 align-items-start">
                    <div class="col-lg-7">
                        <div class="card border-0 shadow-sm h-100">
                            <div class="card-header bg-white border-0 p-4 pb-1">
                                <h5 class="mb-1">Pending tickets</h5>
                                <p class="text-muted small mb-3">Tick the other tickets to settle them under the same OR.</p>
                                <div class="d-flex flex-wrap justify-content-between align-items-start gap-3">
                                    <div>
                                        <div class="text-uppercase text-muted small fw-bold letter-spacing">Payor</div>
                                        <h5 class="mb-1"><?= esc($personName) ?></h5>
                                        <div class="d-flex flex-wrap gap-2 mt-2">
                                            <?php if ($plate !== ''): ?>
                                                <span class="cashier-chip"><i class="bi bi-car-front" aria-hidden="true"></i><?= esc($plate) ?></span>
                                            <?php endif; ?>
                                            <?php if ($licenseNumber !== ''): ?>
                                                <span class="cashier-chip"><i class="bi bi-card-text" aria-hidden="true"></i>DL <?= esc($licenseNumber) ?></span>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                    <div class="text-end">
                                        <div class="text-uppercase text-muted small fw-bold letter-spacing">Current TCT</div>
                                        <div class="font-monospace fw-bold"><?= esc($mainTicketId !== '' ? $mainTicketId : 'No TCT') ?></div>
                                    </div>
                                </div>
                            </div>
                            <div class="card-body p-4 pt-3">
                                <div class="list-group list-group-flush cashier-ticket-list">
                                    <div class="list-group-item px-0 cashier-ticket is-current">
                                        <div class="d-flex justify-content-between align-items-start gap-3">
                                            <div>
                                                <div class="form-check mb-1">
                                                    <input class="form-check-input" type="checkbox" checked disabled>
                                                    <span class="form-check-label fw-bold font-monospace"><?= esc($mainTicketId !== '' ? $mainTicketId : 'Ticket #' . ($violation['id'] ?? '')) ?></span>
                                                    <span class="badge text-bg-danger ms-1">Pending</span>
                                                </div>
                                                <ul class="list-unstyled small text-muted mb-0 ms-4">
                                                    <?php foreach (($infractions ?? []) as $infraction): ?>
                                                        <li>
                                                            <span class="text-danger" aria-hidden="true">&bull;</span>
                                                            <?= esc((string) ($infraction['violation_type'] ?? '')) ?>
                                                            <span class="font-monospace">&#8369;<?= number_format((float) ($infraction['penalty_amount'] ?? 0), 2) ?></span>
                                                        </li>
                                                    <?php endforeach; ?>
                                                </ul>
                                            </div>
                                            <span class="font-monospace fw-bold text-nowrap">&#8369;<?= number_format($mainTotal, 2) ?></span>
                                        </div>
                                    </div>

                                    <?php foreach ($otherTickets as $ticket): ?>
                                        <?php
                                            $ticketId    = trim((string) ($ticket['ticket_id'] ?? ''));
                                            $ticketTotal = (float) ($ticket['total_amount'] ?? 0);
                                        ?>
                                        <label class="list-group-item px-0 cashier-ticket">
                                            <div class="d-flex justify-content-between align-items-start gap-3">
                                                <div>
                                                    <div class="form-check mb-1">
                                                        <input class="form-check-input cashier-ticket-check"
                                                               type="checkbox"
                                                               name="ticket_ids[]"
                                                               value="<?= esc($ticketId, 'attr') ?>"
                                                               data-ticket="<?= esc($ticketId, 'attr') ?>"
                                                               data-total="<?= number_format($ticketTotal, 2, '.', '') ?>"
                                                               <?= in_array($ticketId, $selectedTickets, true) ? 'checked' : '' ?>>
                                                        <span class="form-check-label fw-bold font-monospace"><?= esc($ticketId) ?></span>
                                                    </div>
                                                    <ul class="list-unstyled small text-muted mb-0 ms-4">
                                                        <?php foreach (($ticket['infractions'] ?? []) as $infraction): ?>
                                                            <li>
                                                                <span class="text-danger" aria-hidden="true">&bull;</span>
                                                                <?= esc((string) ($infraction['violation_type'] ?? '')) ?>
                                                                <span class="font-monospace">&#8369;<?= number_format((float) ($infraction['penalty_amount'] ?? 0), 2) ?></span>
                                                            </li>
                                                        <?php endforeach; ?>
                                                    </ul>
                                                </div>
                                                <span class="font-monospace fw-bold text-nowrap">&#8369;<?= number_format($ticketTotal, 2) ?></span>
                                            </div>
                                        </label>
                                    <?php endforeach; ?>

                                    <?php if ($otherTickets === []): ?>
                                        <div class="text-muted small py-2">No other pending tickets for this violator.</div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-lg-5">
                        <div class="card border-0 shadow-sm">
                            <div class="card-body p-4">
                                <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-2">
                                    <div>
                                        <div class="text-uppercase text-muted small fw-bold letter-spacing">Amount to collect</div>
                                        <div class="cashier-total" id="cashierTotalDisplay">&#8369;<?= number_format($mainTotal, 2) ?></div>
                                    </div>
                                    <div class="text-end cashier-or-block">
                                        <label for="cashierOrInput" class="text-uppercase text-muted small fw-bold letter-spacing d-block">OR number <span class="text-danger">*</span></label>
                                        <input type="text" class="cashier-or-number" id="cashierOrInput" name="receipt_number"
                                               value="<?= esc($next_orcr_number ?? '', 'attr') ?>"
                                               maxlength="18" readonly title="<?= esc($next_orcr_number ?? '', 'attr') ?>"
                                               autocomplete="off" aria-describedby="cashierOrHelp" required>
                                    </div>
                                </div>
                                <div class="form-text mb-3" id="cashierOrHelp">Prefilled with the next OR number from the active series. It is assigned automatically; correct it only within this booklet.</div>

                                <div class="mb-3">
                                    <label for="cashierCashReceived" class="form-label fw-semibold">Cash received</label>
                                    <div class="input-group">
                                        <span class="input-group-text">&#8369;</span>
                                        <input type="number" class="form-control" id="cashierCashReceived" name="cash_received"
                                               value="<?= esc(old('cash_received', ''), 'attr') ?>"
                                               step="0.01" min="0" inputmode="decimal"
                                               placeholder="0.00" autocomplete="off"
                                               aria-describedby="cashierCashHelp">
                                    </div>
                                    <div class="form-text" id="cashierCashHelp">Enter the amount handed by the payor to compute the change.</div>
                                </div>

                                <div class="d-flex justify-content-between align-items-center mb-3">
                                    <span class="text-uppercase text-muted small fw-bold letter-spacing" id="cashierChangeLabel">Change</span>
                                    <span class="cashier-change"><strong id="cashierChangeDisplay" class="text-muted">&mdash;</strong></span>
                                </div>

                                <div class="cashier-signature mb-3">
                                    <div class="mb-1">
                                        <span class="text-uppercase text-muted small fw-bold letter-spacing">Collecting officer signature <span class="fw-normal text-lowercase">(optional)</span></span>
                                    </div>
                                    <div class="cashier-sig-box">
                                        <img id="collectingSigPreview" src="<?= $hasCollectorSignature ? esc($collectorSignature) : '' ?>" alt="Collecting officer e-signature" style="<?= $hasCollectorSignature ? '' : 'display:none;' ?>">
                                        <span id="collectingSigPlaceholder" style="<?= $hasCollectorSignature ? 'display:none;' : '' ?>">No e-signature &mdash; sign the printed OR by hand</span>
                                    </div>
                                    <input type="text"
                                           class="cashier-sig-name"
                                           id="collectingSigName"
                                           name="collecting_officer_name"
                                           value="<?= esc(old('collecting_officer_name', $collectorName), 'attr') ?>"
                                           maxlength="255"
                                           autocomplete="off"
                                           aria-label="Collecting officer name (optional)"
                                           title="Collecting officer name — edit if another collector is on duty">
                                    <div class="d-flex flex-wrap align-items-center gap-2 mt-2">
                                        <button type="button" class="btn btn-outline-primary btn-sm rounded-pill px-3" id="openCollectingSigBtn">
                                            <i class="bi bi-pen-fill me-1" aria-hidden="true"></i><span id="collectingSigBtnLabel"><?= $hasCollectorSignature ? 'Change Signature' : 'Add E-Signature' ?></span>
                                        </button>
                                        <button type="button" class="btn btn-link text-danger btn-sm p-0" id="clearCollectingSigBtn" style="<?= $hasCollectorSignature ? '' : 'display:none;' ?>" title="Remove signature" aria-label="Remove signature">
                                            <i class="bi bi-x-circle-fill fs-6" aria-hidden="true"></i>
                                        </button>
                                    </div>
                                    <div class="form-text mt-1">
                                        <?php if ($hasCollectorSignature): ?>
                                            Registered signature on file &mdash; printed on the OR automatically. You can change it, or clear it to sign the printed OR by hand.
                                        <?php else: ?>
                                            Optional. Add your e-signature to print it on the OR, or leave blank to sign the printed OR by hand. It is saved to your account for next time.
                                        <?php endif; ?>
                                        <span class="d-block mt-1">Edit the collector name above if another collector is on duty; update the signature too if it is not theirs.</span>
                                    </div>
                                </div>

                                <button type="submit" class="btn btn-success w-100" id="cashierSubmitBtn">
                                    <i class="bi bi-receipt me-1" aria-hidden="true"></i> Record payment &amp; print OR
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Collecting Officer E-Signature Modal (draw or upload) -->
<div class="modal fade" id="collectingSignatureModal" tabindex="-1" aria-labelledby="collectingSignatureModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content shadow border-0 rounded-4">
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title fw-bold" id="collectingSignatureModalLabel">
                    <i class="bi bi-pen-fill text-primary me-2"></i>Collecting Officer E-Signature
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                <?php if ($hasCollectorSignature): ?>
                    <div class="d-flex align-items-center justify-content-between gap-3 border rounded-3 p-3 mb-3 bg-light" id="collectingRegisteredSigBox">
                        <div>
                            <div class="text-uppercase text-muted small fw-bold letter-spacing">Registered signature in your account</div>
                            <div class="fw-bold text-uppercase" id="collectingRegisteredSigName"><?= esc($collectorName) ?></div>
                            <div class="small text-muted">Click Apply Signature to use this registered signature, or draw/upload a new one below.</div>
                        </div>
                        <img src="<?= esc($collectorSignature) ?>" alt="Registered signature of <?= esc($collectorName, 'attr') ?>" style="max-height:60px;max-width:160px;object-fit:contain;">
                    </div>
                <?php endif; ?>
                <ul class="nav nav-pills nav-justified mb-3" id="collectingSigTab" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link active fw-bold" id="collectingDrawTab" data-bs-toggle="tab" data-bs-target="#collectingDrawPanel" type="button" role="tab">
                            <i class="bi bi-fingerprint me-1"></i>Draw Signature
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link fw-bold" id="collectingUploadTab" data-bs-toggle="tab" data-bs-target="#collectingUploadPanel" type="button" role="tab">
                            <i class="bi bi-upload me-1"></i>Upload Image
                        </button>
                    </li>
                </ul>
                <div class="tab-content">
                    <div class="tab-pane fade show active" id="collectingDrawPanel" role="tabpanel">
                        <p class="text-muted small mb-2">Use your mouse, touch pen, or finger to draw your signature inside the pad:</p>
                        <div class="border rounded-3 p-2 bg-light text-center">
                            <canvas id="collectingSigCanvas" width="420" height="170" style="touch-action: none; cursor: crosshair; background:#fff; border:1px dashed #cbd5e1; border-radius:8px; width:100%; max-width:420px; height:170px;"></canvas>
                        </div>
                        <div class="d-flex justify-content-between align-items-center mt-2">
                            <button type="button" class="btn btn-outline-secondary btn-sm" id="clearCollectingPadBtn">
                                <i class="bi bi-eraser-fill me-1"></i>Clear Pad
                            </button>
                            <span class="text-muted small"><i class="bi bi-info-circle me-1"></i>Smooth Digital Ink</span>
                        </div>
                    </div>
                    <div class="tab-pane fade" id="collectingUploadPanel" role="tabpanel">
                        <p class="text-muted small mb-2">Select a transparent PNG, JPG, or WebP image of your signature:</p>
                        <input type="file" id="collectingSigFile" class="form-control" accept="image/png, image/jpeg, image/webp">
                        <div class="text-center mt-3 p-3 border rounded-3 bg-light" id="collectingUploadPreviewBox" style="display:none;">
                            <img id="collectingUploadPreview" src="" alt="Signature preview" style="max-height:100px;">
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer border-0 pt-0">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary fw-bold px-4" id="applyCollectingSigBtn">
                    <i class="bi bi-check-circle-fill me-1"></i>Apply Signature
                </button>
            </div>
        </div>
    </div>
</div>

<script>
(() => {
    const hiddenSig   = document.getElementById('collecting_officer_signature');
    const previewImg  = document.getElementById('collectingSigPreview');
    const placeholder = document.getElementById('collectingSigPlaceholder');
    const clearBtn    = document.getElementById('clearCollectingSigBtn');
    const btnLabel    = document.getElementById('collectingSigBtnLabel');
    const modalEl     = document.getElementById('collectingSignatureModal');
    const canvas      = document.getElementById('collectingSigCanvas');
    const fileInput   = document.getElementById('collectingSigFile');
    const uploadBox   = document.getElementById('collectingUploadPreviewBox');
    const uploadImg   = document.getElementById('collectingUploadPreview');
    const registeredSignature = hiddenSig ? hiddenSig.value.trim() : '';
    let ctx = null, isDrawing = false, hasDrawn = false, uploadedData = '', bsModal = null;

    function applySignature(dataUrl) {
        if (!hiddenSig) return;
        hiddenSig.value = dataUrl;
        if (previewImg) {
            previewImg.src = dataUrl;
            previewImg.style.display = 'block';
        }
        if (placeholder) placeholder.style.display = 'none';
        if (clearBtn) clearBtn.style.display = 'inline-block';
        if (btnLabel) btnLabel.textContent = 'Change Signature';
    }

    function clearSignature() {
        if (hiddenSig) hiddenSig.value = '';
        if (previewImg) {
            previewImg.removeAttribute('src');
            previewImg.style.display = 'none';
        }
        if (placeholder) placeholder.style.display = 'inline';
        if (clearBtn) clearBtn.style.display = 'none';
        if (btnLabel) btnLabel.textContent = 'Add E-Signature';
    }

    function getPos(e) {
        const rect = canvas.getBoundingClientRect();
        let clientX = e.clientX, clientY = e.clientY;
        if (e.touches && e.touches.length) {
            clientX = e.touches[0].clientX;
            clientY = e.touches[0].clientY;
        }
        return {
            x: (clientX - rect.left) * (canvas.width / rect.width),
            y: (clientY - rect.top) * (canvas.height / rect.height)
        };
    }

    function initCanvas() {
        if (!canvas || ctx) return;
        ctx = canvas.getContext('2d');

        function start(e) {
            e.preventDefault();
            isDrawing = true;
            hasDrawn = true;
            ctx.lineWidth = 2.5;
            ctx.lineCap = 'round';
            ctx.lineJoin = 'round';
            ctx.strokeStyle = '#0f172a';
            const p = getPos(e);
            ctx.beginPath();
            ctx.moveTo(p.x, p.y);
        }
        function move(e) {
            if (!isDrawing) return;
            e.preventDefault();
            const p = getPos(e);
            ctx.lineTo(p.x, p.y);
            ctx.stroke();
        }
        function stop() { isDrawing = false; }

        canvas.addEventListener('mousedown', start);
        canvas.addEventListener('mousemove', move);
        canvas.addEventListener('mouseup', stop);
        canvas.addEventListener('mouseleave', stop);
        canvas.addEventListener('touchstart', start, { passive: false });
        canvas.addEventListener('touchmove', move, { passive: false });
        canvas.addEventListener('touchend', stop);
    }

    function openSignatureModal() {
        initCanvas();
        if (ctx) ctx.clearRect(0, 0, canvas.width, canvas.height);
        isDrawing = false;
        hasDrawn = false;
        uploadedData = '';
        if (fileInput) fileInput.value = '';
        if (uploadBox) uploadBox.style.display = 'none';
        if (uploadImg) uploadImg.removeAttribute('src');
        if (modalEl && window.bootstrap) {
            bsModal = bootstrap.Modal.getOrCreateInstance(modalEl);
            bsModal.show();
        }
    }

    document.getElementById('openCollectingSigBtn')?.addEventListener('click', openSignatureModal);
    clearBtn?.addEventListener('click', clearSignature);
    document.getElementById('clearCollectingPadBtn')?.addEventListener('click', function () {
        if (ctx) ctx.clearRect(0, 0, canvas.width, canvas.height);
        hasDrawn = false;
    });

    fileInput?.addEventListener('change', function (e) {
        const file = e.target.files[0];
        if (!file) return;
        if (!/^image\/(png|jpeg|webp)$/.test(file.type)) {
            Swal.fire({ icon: 'warning', title: 'Unsupported file', text: 'Choose a PNG, JPG, or WebP image.' });
            fileInput.value = '';
            return;
        }
        if (file.size > 3 * 1024 * 1024) {
            Swal.fire({ icon: 'warning', title: 'Image too large', text: 'Choose a signature image smaller than 3 MB.' });
            fileInput.value = '';
            return;
        }
        const reader = new FileReader();
        reader.onload = function (evt) {
            uploadedData = evt.target.result;
            if (uploadImg) uploadImg.src = uploadedData;
            if (uploadBox) uploadBox.style.display = 'block';
        };
        reader.readAsDataURL(file);
    });

    document.getElementById('applyCollectingSigBtn')?.addEventListener('click', function () {
        const activeTab = document.querySelector('#collectingSigTab .nav-link.active');
        const isUploadTab = !!(activeTab && activeTab.id === 'collectingUploadTab');
        let dataUrl = '';

        if (isUploadTab && uploadedData) {
            dataUrl = uploadedData;
        } else if (!isUploadTab && hasDrawn) {
            dataUrl = canvas.toDataURL('image/png');
        } else if (registeredSignature) {
            // Blank pad/upload with a registered account signature: use it.
            dataUrl = registeredSignature;
        } else if (isUploadTab) {
            Swal.fire({ icon: 'warning', title: 'No file selected', text: 'Please choose a signature image first.' });
            return;
        } else {
            Swal.fire({ icon: 'warning', title: 'Empty signature pad', text: 'Please draw your signature before applying.' });
            return;
        }

        applySignature(dataUrl);
        bsModal?.hide();
    });

    // Apply the signature saved on the signed-in collector's account.
    if (registeredSignature) {
        applySignature(registeredSignature);
    }
})();
</script>

<script>
(() => {
    const mainTicketId = <?= json_encode($mainTicketId, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
    const mainTotal = <?= json_encode($mainTotal) ?>;
    const checks = Array.from(document.querySelectorAll('.cashier-ticket-check'));
    const totalEl = document.getElementById('cashierTotalDisplay');
    const form = document.getElementById('cashierPaymentForm');
    const orInput = document.getElementById('cashierOrInput');
    const cashInput = document.getElementById('cashierCashReceived');
    const changeLabel = document.getElementById('cashierChangeLabel');
    const changeDisplay = document.getElementById('cashierChangeDisplay');
    let currentTotal = mainTotal;

    const peso = value => '\u20b1' + Number(value).toLocaleString('en-PH', { minimumFractionDigits: 2, maximumFractionDigits: 2 });

    function syncTotal() {
        let total = mainTotal;
        checks.forEach(check => {
            if (check.checked) {
                total += parseFloat(check.dataset.total || '0') || 0;
            }
        });

        currentTotal = total;
        if (totalEl) totalEl.textContent = peso(total);

        syncCash();
    }

    function syncCash() {
        if (cashInput) {
            cashInput.required = true;
            cashInput.min = currentTotal.toFixed(2);
        }
        if (!changeDisplay) return;

        const raw = cashInput?.value.trim() || '';
        if (raw === '') {
            changeDisplay.textContent = '\u2014';
            changeDisplay.className = 'text-muted';
            if (changeLabel) changeLabel.textContent = 'Change';
            return;
        }

        const cash = parseFloat(raw);
        if (!Number.isFinite(cash)) {
            changeDisplay.textContent = '\u2014';
            changeDisplay.className = 'text-muted';
            return;
        }

        const difference = cash - currentTotal;
        changeDisplay.textContent = (difference < 0 ? '-' : '') + peso(Math.abs(difference));
        changeDisplay.className = difference < 0 ? 'text-danger' : 'text-success';
        if (changeLabel) changeLabel.textContent = difference < 0 ? 'Short' : 'Change';
    }

    checks.forEach(check => check.addEventListener('change', syncTotal));
    cashInput?.addEventListener('input', syncCash);
    syncTotal();

    let confirmed = false;
    form?.addEventListener('submit', event => {
        if (confirmed) {
            const btn = document.getElementById('cashierSubmitBtn');
            if (btn) {
                btn.disabled = true;
                btn.innerHTML = '<i class="bi bi-hourglass-split me-1"></i> Processing...';
            }
            return;
        }

        event.preventDefault();

        const total = totalEl?.textContent || '';
        const tickets = checks.filter(check => check.checked).map(check => check.value);
        if (mainTicketId) tickets.unshift(mainTicketId);
        const orNumber = orInput?.value.trim() || '\u2014';
        const cash = parseFloat(cashInput?.value || '0') || 0;
        const change = Math.max(0, cash - currentTotal);
        const cashLines = '<div class="mb-1"><strong>Cash received:</strong> ' + escapeHtml(peso(cash)) + '</div>'
            + '<div class="mb-2"><strong>Change:</strong> ' + escapeHtml(peso(change)) + '</div>';

        if (!window.Swal) {
            if (window.confirm('Record ' + total + ' for ' + tickets.join(', ') + '? The OR number cannot be reused.')) {
                confirmed = true;
                form.requestSubmit();
            }
            return;
        }

        Swal.fire({
            icon: 'warning',
            title: 'Record ' + total + '?',
            html: '<div class="text-start small">'
                + '<div class="mb-1"><strong>Tickets:</strong> ' + escapeHtml(tickets.join(', ')) + '</div>'
                + '<div class="mb-1"><strong>OR No.:</strong> ' + escapeHtml(orNumber) + '</div>'
                + cashLines
                + '<div class="text-danger fw-semibold">The OR number cannot be reused once the payment is saved.</div>'
                + '</div>',
            showCancelButton: true,
            confirmButtonText: 'Record & print OR',
            cancelButtonText: 'Review',
            confirmButtonColor: '#15803d'
        }).then(result => {
            if (!result.isConfirmed) return;
            confirmed = true;
            form.requestSubmit();
        });
    });

    // A blocked submit must ask for confirmation again next time.
    form?.addEventListener('invalid', () => { confirmed = false; }, true);

    function escapeHtml(value) {
        return String(value).replace(/[&<>"']/g, ch => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[ch]));
    }
})();
</script>

<style>
.cashier-total {
    font-size: 1.6rem;
    font-weight: 800;
    color: #b45309;
}
.cashier-or-block {
    flex: 0 1 auto;
    min-width: 0;
}
.cashier-or-number {
    display: block;
    width: 11ch;
    max-width: 100%;
    margin-left: auto;
    padding: 0 2px;
    color: #dc2626;
    background: transparent;
    border: 0;
    border-bottom: 1px dashed #dc2626;
    border-radius: 0;
    font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
    font-size: 1.6rem;
    font-weight: 700;
    line-height: 1.2;
    letter-spacing: 2px;
    text-align: right;
}
.cashier-or-number:focus {
    outline: 0;
    box-shadow: none;
    border-bottom-style: solid;
    background: #fef2f2;
}
.cashier-change {
    font-size: 1.6rem;
    font-weight: 800;
    line-height: 1;
}
.cashier-chip {
    display: inline-flex;
    align-items: center;
    gap: 0.35rem;
    padding: 0.2rem 0.6rem;
    border: 1px solid #cbd5e1;
    border-radius: 999px;
    background: #f8fafc;
    font-size: 0.78rem;
    font-weight: 600;
}
.cashier-ticket {
    border-left: 3px solid transparent;
    padding-left: 0.75rem;
}
.cashier-ticket.is-current {
    border-left-color: #b91c1c;
    background: #fef2f2;
    padding: 0.75rem;
    border-radius: 0.5rem;
}
.cashier-ticket-list label.cashier-ticket:hover {
    background: #f8fafc;
}
.cashier-sig-box {
    display: flex;
    align-items: flex-end;
    justify-content: center;
    min-height: 54px;
    padding: 0.25rem 0.5rem 0.35rem;
    border-bottom: 1px solid #94a3b8;
}
.cashier-sig-box img {
    max-height: 50px;
    max-width: 100%;
    object-fit: contain;
}
.cashier-sig-box span {
    font-size: 0.78rem;
    color: #64748b;
    font-style: italic;
}
:root[data-bs-theme="dark"] .cashier-sig-box span {
    color: #94a3b8;
}
.cashier-sig-name {
    display: block;
    width: 100%;
    margin-top: 0.4rem;
    padding: 0.15rem 0.25rem;
    text-align: center;
    font-size: 1rem;
    font-weight: 700;
    line-height: 1.25;
    letter-spacing: 0.03em;
    text-transform: uppercase;
    overflow-wrap: anywhere;
    background: transparent;
    border: 0;
    border-bottom: 1px dashed transparent;
    border-radius: 0;
}
.cashier-sig-name:hover,
.cashier-sig-name:focus {
    outline: 0;
    border-bottom-color: #94a3b8;
    background: rgba(148, 163, 184, 0.08);
}
:root[data-bs-theme="dark"] .cashier-sig-name {
    color: #e2e8f0;
}
.letter-spacing { letter-spacing: 0.06em; }
</style>
<?= $this->endSection() ?>
