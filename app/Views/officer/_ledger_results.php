<div id="ledgerResults">
<!-- Table Content -->
<div class="card-body p-0">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 officer-violations-table" id="officerViolationTable">
            <colgroup>
                <col class="col-violator">
                <col class="col-vehicle">
                <col class="col-status">
                <col class="col-actions">
            </colgroup>
            <thead class="table-light">
                <tr>
                    <!-- Headings sit on the same edge as the data below them:
                         names, plate/vehicle and status all start at their
                         cell's left padding, so the labels line up with the
                         records instead of floating in the middle. -->
                    <th scope="col" class="text-start">Violator</th>
                    <th scope="col" class="text-start">Plate &amp; Vehicle</th>
                    <th scope="col" class="text-start">Status</th>
                    <th scope="col" class="text-end col-actions">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($violations)): ?>
                    <tr id="noTableDataRow">
                        <td colspan="4">
                            <div class="empty-state py-5 text-center">
                                <div class="empty-state-icon-wrap mb-3 mx-auto">
                                    <i class="bi bi-people fs-1 text-primary"></i>
                                </div>
                                <?php if (! empty($searchTerm) || ! empty($statusFilter)): ?>
                                    <h6 class="fw-bold text-dark">No Matching Violators</h6>
                                    <p class="text-muted small mb-3">
                                        <?= ! empty($searchTerm)
                                            ? 'No records match "' . esc($searchTerm) . '". Try resetting your search or filters.'
                                            : 'No violators match the selected status. Try resetting your filters.' ?>
                                    </p>
                                <?php else: ?>
                                    <h6 class="fw-bold text-dark">No Recorded Violators</h6>
                                    <p class="text-muted small mb-3">You have not recorded a violator yet. Every citation you issue stays on this ledger, including the ones already paid.</p>
                                    <button type="button" class="btn btn-primary btn-sm rounded-pill px-3 shadow-sm" data-bs-toggle="modal" data-bs-target="#recordViolationModal">
                                        <i class="bi bi-plus-circle me-1"></i> Record First Violation
                                    </button>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($violations as $v): ?>
                    <?php
                        // Ledger names show the middle name as one
                        // initial; the full name stays on the record.
                        $vName = \App\Libraries\ViolatorIdentity::shortName(
                            $v['first_name'] ?? '',
                            $v['middle_name'] ?? '',
                            $v['last_name'] ?? '',
                            $v['driver_name'] ?? ''
                        );
                        if ($vName === '') {
                            $vName = 'Unknown Violator';
                        }
                        $vHistoryUrl = base_url('officer/violator-profile/' . (int) ($v['violator_id'] ?? 0));
                        // "+" records another citation for this same person: the TCT
                        // record form opens already filled with their details.
                        $vAddUrl     = base_url('officer/violations?violator_id=' . (int) ($v['violator_id'] ?? 0));

                        // A row can carry both: an older ticket that was paid and
                        // a fresh one still unpaid. The badges state exactly that
                        // instead of hiding the settled part of the record.
                        $vPendingAmount = (float) ($v['pending_amount'] ?? 0);
                        $vPaidAmount    = (float) ($v['paid_amount'] ?? 0);
                        $vHasPending    = (int) ($v['pending_citation_count'] ?? 0) > 0;
                        $vHasPaid       = (int) ($v['paid_citation_count'] ?? 0) > 0;
                        $vStatuses      = trim(($vHasPending ? 'pending ' : '') . ($vHasPaid ? 'paid' : ''));
                        $vRowClass      = $vHasPending ? 'row-pending' : 'row-paid';

                        // Sanctions: one per apprehension on the person's whole
                        // record, settled ones included (the row's ticket line
                        // stays scoped to this ledger and to the active tab).
                        // The license count must not shrink just because a
                        // section or this officer's own citations are on show,
                        // so the query carries the record-wide count. The third
                        // sanction is the three-strike mark: the row wears the
                        // warning sign and its action buttons turn red, visible
                        // at rest, with the sign answering the pointer on hover.
                        $vSanctions      = (int) ($v['sanction_ticket_count'] ?? $v['citation_count'] ?? 0);
                        $vThirdSanction  = $vSanctions >= 3;

                        $vLicense    = trim((string) ($v['license_number'] ?? ''));
                        $vPlateNo    = trim((string) ($v['license_plate'] ?? ''));
                        $vVehicle    = trim((string) ($v['vehicle_type'] ?? ''));
                        $vMtop       = trim((string) ($v['mtop_number'] ?? ''));
                        $vBlankValue = static fn (string $value): bool => in_array(strtolower($value), ['', '-', 'n/a', 'none', 'no'], true);
                        $vHasLicense = ! $vBlankValue($vLicense);
                        $vHasPlate   = ! $vBlankValue($vPlateNo);
                        $vHasVehicle = ! $vBlankValue($vVehicle);
                        $vHasMtop    = ! $vBlankValue($vMtop);

                    ?>
                    <tr class="officer-violation-row <?= esc($vRowClass) ?><?= $vThirdSanction ? ' row-third-sanction' : '' ?>" data-status="<?= esc($vStatuses !== '' ? $vStatuses : 'pending') ?>">
                        <td class="ps-4" data-label="Violator">
                            <div class="ledger-identity-text">
                                <div class="driver-name-text">
                                    <span><?= esc($vName) ?></span>
                                    <?php if ($vThirdSanction): ?>
                                        <span class="ledger-sanction-warn" tabindex="0"
                                              title="<?= esc(sanction_label($vSanctions), 'attr') ?> on this ledger — one sanction per apprehension; the three-strike rule can revoke the driver's license.">
                                            <span class="ledger-sanction-icon" aria-hidden="true">!</span><?= esc(sanction_label($vSanctions)) ?>
                                        </span>
                                    <?php endif; ?>
                                </div>
                                <?php if ($vHasLicense): ?>
                                    <div class="ledger-license">License <?= esc($vLicense) ?></div>
                                <?php endif; ?>
                            </div>
                        </td>

                        <td data-label="Plate &amp; Vehicle">
                            <div class="ledger-vehicle">
                                <span class="ledger-plate<?= $vHasPlate ? '' : ' ledger-plate--none' ?>" <?= $vHasPlate ? '' : 'title="No license plate recorded for this violator"' ?>>
                                    <?= tricycle_icon() ?><?= esc($vHasPlate ? strtoupper($vPlateNo) : 'No plate') ?>
                                </span>
                                <?php if ($vHasVehicle || $vHasMtop): ?>
                                    <div class="ledger-vehicle-meta">
                                        <?php if ($vHasVehicle): ?>
                                            <span class="ledger-vehicle-name"><span class="ledger-field-label">Vehicle: </span><?= esc($vVehicle) ?></span>
                                        <?php endif; ?>
                                        <?php if ($vHasMtop): ?>
                                            <span class="ledger-mtop">MTOP <?= esc($vMtop) ?></span>
                                        <?php endif; ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </td>

                        <td data-label="Status &amp; Offense">
                            <div class="ledger-state">
                                <div class="ledger-state-chips" role="group" aria-label="Ticket status: <?= (int) ($v['pending_citation_count'] ?? 0) ?> pending, <?= (int) ($v['paid_citation_count'] ?? 0) ?> paid">
                                    <?php if ($vHasPending): ?>
                                        <span class="ledger-status-chip ledger-status-chip--pending" title="Still owed on this violator's citations">
                                            <i class="bi bi-hourglass-split" aria-hidden="true"></i>Pending <span class="ledger-status-count"><?= (int) ($v['pending_citation_count'] ?? 0) ?></span>
                                        </span>
                                    <?php endif; ?>
                                    <?php if ($vHasPaid): ?>
                                        <span class="ledger-status-chip ledger-status-chip--paid" title="Already settled at the cashier">
                                            <i class="bi bi-check-circle-fill" aria-hidden="true"></i>Paid <span class="ledger-status-count"><?= (int) ($v['paid_citation_count'] ?? 0) ?></span>
                                        </span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </td>

                        <!-- View this violator's records, or add another violation to them -->
                        <td class="text-end pe-4 col-actions" data-label="Actions">
                            <div class="d-inline-flex align-items-center gap-2 justify-content-end">
                                <a href="<?= esc($vHistoryUrl) ?>"
                                   class="btn btn-sm btn-white border shadow-sm <?= $vThirdSanction ? 'btn-ledger-view--danger' : '' ?>"
                                   title="<?= $vThirdSanction
                                       ? 'View the records of ' . esc($vName, 'attr') . ' — ' . esc(sanction_label($vSanctions), 'attr') . ' on this ledger'
                                       : 'View the records of ' . esc($vName, 'attr') ?>" aria-label="View the records of <?= esc($vName, 'attr') ?>">
                                    <i class="bi bi-eye text-primary me-1"></i> View
                                    <?php if ($vThirdSanction): ?>
                                        <i class="bi bi-exclamation-triangle-fill btn-ledger-warn-sign" aria-hidden="true"></i>
                                    <?php endif; ?>
                                </a>
                                <a href="<?= esc($vAddUrl) ?>"
                                   class="btn btn-sm btn-primary btn-ledger-add rounded-circle shadow-sm <?= $vThirdSanction ? 'btn-ledger-add--danger' : '' ?>"
                                   style="width: 32px; height: 32px;"
                                   title="<?= $vThirdSanction
                                       ? esc($vName, 'attr') . ' carries ' . esc(sanction_label($vSanctions), 'attr') . ' — record the next apprehension carefully'
                                       : 'Record another violation for ' . esc($vName, 'attr') ?>" aria-label="Record another violation for <?= esc($vName, 'attr') ?>">
                                    <i class="bi bi-plus-lg fw-bold"></i>
                                    <?php if ($vThirdSanction): ?>
                                        <span class="ledger-add-warn" aria-hidden="true"><i class="bi bi-exclamation-triangle-fill"></i></span>
                                    <?php endif; ?>
                                </a>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php if (isset($pager) && $pager->getPageCount('violations') > 1): ?>
    <!-- Same pager placement as the Violators directory: the page
         count sits at the left edge and the buttons at the right,
         instead of both huddling in the middle of the footer. The bar
         only appears when there is another page to move to. -->
    <div class="ledger-pager">
        <?= $pager->links('violations', 'bootstrap_pagination') ?>
    </div>
<?php endif; ?>
</div><!-- /#ledgerResults -->
