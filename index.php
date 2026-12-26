<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(16));
}

define('BINCOM_APP', true);
require_once __DIR__ . '/config/db.php';

$lgas = get_delta_lgas($conn);
$parties = get_party_abbreviations();

$flash_success = $_SESSION['flash_success'] ?? null;
$flash_error   = $_SESSION['flash_error'] ?? null;
unset($_SESSION['flash_success'], $_SESSION['flash_error']);

require __DIR__ . '/includes/header.php';
?>

<!-- ================= Q1: SINGLE POLLING UNIT RESULT SHEET ================= -->
<section id="tab-q1" class="tab-panel active" role="tabpanel" aria-labelledby="btn-q1">
    <div class="ledger-card">
        <div class="card-head">
            <div>
                <h2>Polling Unit Result Sheet</h2>
                <p class="lede">Filter by Local Government Area and Ward, then select a polling unit to inspect party scores.</p>
            </div>
            <span class="badge badge-terracotta">Question 1</span>
        </div>

        <div class="filter-grid">
            <div class="field">
                <label for="q1-lga">Local Government Area</label>
                <select id="q1-lga">
                    <option value="">— Select LGA —</option>
                    <?php foreach ($lgas as $lga): ?>
                        <option value="<?= h($lga['lga_id']) ?>">
                            <?= h($lga['lga_name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="field">
                <label for="q1-ward">Ward</label>
                <select id="q1-ward" disabled>
                    <option value="">— Select LGA first —</option>
                </select>
            </div>

            <div class="field">
                <label for="q1-pu">Polling Unit</label>
                <select id="q1-pu" disabled>
                    <option value="">— Select Ward first —</option>
                </select>
            </div>
        </div>
    </div>

    <div id="q1-result-area"></div>
</section>

<!-- ================= Q2: LGA COLLATION FROM PU RESULTS ================= -->
<section id="tab-q2" class="tab-panel" role="tabpanel" aria-labelledby="btn-q2">
    <div class="ledger-card">
        <div class="card-head">
            <div>
                <h2>LGA Collation from Polling Unit Results</h2>
                <p class="lede">Sums individual polling unit results (<code>announced_pu_results</code>) across the selected LGA. Announced LGA figures are shown separately for audit comparison only.</p>
            </div>
            <span class="badge badge-terracotta">Question 2</span>
        </div>

        <div class="filter-grid">
            <div class="field">
                <label for="q2-lga">Local Government Area</label>
                <select id="q2-lga">
                    <option value="">— Select LGA —</option>
                    <?php foreach ($lgas as $lga): ?>
                        <option value="<?= h($lga['lga_id']) ?>">
                            <?= h($lga['lga_name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="field">
                <label>&nbsp;</label>
                <button type="button" id="q2-load-btn" class="btn">Collate PU Results</button>
            </div>
        </div>
    </div>

    <div id="q2-result-area"></div>
</section>

<!-- ================= Q3: ENTER NEW POLLING UNIT RESULTS ================= -->
<section id="tab-q3" class="tab-panel" role="tabpanel" aria-labelledby="btn-q3">
    <div class="ledger-card">
        <div class="card-head">
            <div>
                <h2>Enter New Polling Unit Results</h2>
                <p class="lede">Locate the polling unit, record each party's score, and submit under the officer's name.</p>
            </div>
            <span class="badge badge-terracotta">Question 3</span>
        </div>

        <?php if ($flash_success): ?>
            <div class="alert"><?= h($flash_success) ?></div>
        <?php endif; ?>
        <?php if ($flash_error): ?>
            <div class="alert alert-error"><?= h($flash_error) ?></div>
        <?php endif; ?>

        <form id="q3-form" method="post" action="api/add_pu_results.php" novalidate>
            <input type="hidden" name="action" value="add_pu_results">
            <input type="hidden" name="csrf_token" value="<?= h($_SESSION['csrf_token'] ?? '') ?>">

            <p class="section-label">Step 1 · Locate Polling Unit &amp; Officer</p>
            <div class="filter-grid q3-top-grid">
                <div class="field">
                    <label for="q3-lga">Local Government Area</label>
                    <select id="q3-lga" name="lga_id" required>
                        <option value="">— Select LGA —</option>
                        <?php foreach ($lgas as $lga): ?>
                            <option value="<?= h($lga['lga_id']) ?>">
                                <?= h($lga['lga_name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="field">
                    <label for="q3-ward">Ward</label>
                    <select id="q3-ward" name="ward_id" disabled required>
                        <option value="">— Select LGA first —</option>
                    </select>
                </div>

                <div class="field">
                    <label for="q3-pu">Polling Unit</label>
                    <select id="q3-pu" name="polling_unit_uniqueid" disabled required>
                        <option value="">— Select Ward first —</option>
                    </select>
                </div>

                <div class="field">
                    <label for="q3-entered-by">Entered By (Officer Name)</label>
                    <input type="text" id="q3-entered-by" name="entered_by_user"
                           maxlength="50" placeholder="e.g. A. Okafor" required>
                </div>
            </div>

            <p class="section-label" style="margin-top: 24px;">Step 2 · Party Scores</p>
            <div class="party-grid">
                <?php foreach ($parties as $party): ?>
                    <div class="party-input-card">
                        <label for="score-<?= h($party) ?>"><?= h($party) ?></label>
                        <input type="number" id="score-<?= h($party) ?>"
                               name="scores[<?= h($party) ?>]"
                               min="0" step="1" value="0" inputmode="numeric">
                    </div>
                <?php endforeach; ?>
            </div>

            <div class="q3-footer-bar">
                <div class="total-pill">
                    <span class="total-label">Total Recorded Votes</span>
                    <span class="total-value" id="q3-live-total">0</span>
                </div>
                <div class="form-actions">
                    <button type="reset" class="btn btn-secondary">Reset Form</button>
                    <button type="submit" class="btn">Record Result Sheet</button>
                </div>
            </div>
        </form>
    </div>

    <div id="q3-result-area"></div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>