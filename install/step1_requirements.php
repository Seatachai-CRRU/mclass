<?php
$checks  = inst_check_requirements();
$allPass = inst_all_required_pass($checks);
$summary = inst_summary($checks);

if ($allPass) inst_mark_completed('1');

$critical = array_filter($checks, fn($c) => $c['category'] === 'critical');
$optional = array_filter($checks, fn($c) => $c['category'] === 'optional');
?>
<div class="installer-card-header">
    <h5 class="mb-0 fw-bold"><i class="bi bi-1-circle-fill text-primary me-1"></i> ขั้นที่ 1: ตรวจสอบระบบ</h5>
</div>
<div class="installer-card-body">
    <p class="text-muted mb-4">ระบบจะตรวจสอบว่าเซิร์ฟเวอร์ของคุณพร้อมสำหรับการติดตั้งหรือไม่</p>

    <!-- Summary -->
    <div class="row g-3 mb-4">
        <div class="col-md-6">
            <div class="card border-<?= $summary['critical_pass'] === $summary['critical_total'] ? 'success' : 'danger' ?>">
                <div class="card-body py-2">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <div class="text-muted small">รายการบังคับ</div>
                            <div class="fw-bold">
                                <span class="<?= $summary['critical_pass'] === $summary['critical_total'] ? 'text-success' : 'text-danger' ?>">
                                    <?= $summary['critical_pass'] ?> / <?= $summary['critical_total'] ?>
                                </span> ผ่าน
                            </div>
                        </div>
                        <i class="bi <?= $summary['critical_pass'] === $summary['critical_total'] ? 'bi-check-circle-fill text-success' : 'bi-x-circle-fill text-danger' ?> fs-1"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="card border-info">
                <div class="card-body py-2">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <div class="text-muted small">รายการเสริม (มี fallback)</div>
                            <div class="fw-bold">
                                <span class="text-info"><?= $summary['optional_pass'] ?> / <?= $summary['optional_total'] ?></span> ผ่าน
                            </div>
                        </div>
                        <i class="bi bi-info-circle-fill text-info fs-1"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Critical Section -->
    <h6 class="fw-bold text-danger mb-2"><i class="bi bi-shield-exclamation"></i> รายการบังคับ (ต้องผ่านทั้งหมด)</h6>
    <div class="table-responsive mb-4">
        <table class="table table-sm align-middle mb-0">
            <tbody>
                <?php foreach ($critical as $c): ?>
                    <tr>
                        <td style="width: 60%">
                            <div class="fw-semibold"><?= inst_h($c['label']) ?></div>
                            <small class="text-muted"><?= inst_h($c['detail']) ?></small>
                        </td>
                        <td>
                            <?php if ($c['pass']): ?>
                                <span class="badge bg-success"><i class="bi bi-check-circle"></i> พร้อม</span>
                            <?php else: ?>
                                <span class="badge bg-danger"><i class="bi bi-x-circle"></i> ไม่ผ่าน</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <!-- Optional Section -->
    <h6 class="fw-bold text-info mb-2"><i class="bi bi-info-circle"></i> รายการเสริม (แนะนำ แต่ไม่บังคับ)</h6>
    <div class="alert alert-info small mb-2">
        <i class="bi bi-lightbulb"></i> รายการเหล่านี้หากไม่มี ระบบยังใช้งานได้ — แต่บางฟีเจอร์จะใช้วิธีอื่นแทน
    </div>
    <div class="table-responsive mb-4">
        <table class="table table-sm align-middle mb-0">
            <tbody>
                <?php foreach ($optional as $c): ?>
                    <tr>
                        <td style="width: 60%">
                            <div class="fw-semibold"><?= inst_h($c['label']) ?></div>
                            <small class="text-muted"><?= inst_h($c['detail']) ?></small>
                        </td>
                        <td>
                            <?php if ($c['pass']): ?>
                                <span class="badge bg-success"><i class="bi bi-check-circle"></i> พร้อม</span>
                            <?php else: ?>
                                <span class="badge bg-warning text-dark"><i class="bi bi-exclamation-triangle"></i> ไม่มี</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <!-- Footer -->
    <div class="d-flex justify-content-between align-items-center mt-4">
        <div class="small">
            <?php if ($allPass): ?>
                <i class="bi bi-check-circle-fill text-success"></i> <span class="text-success fw-semibold">ระบบพร้อมติดตั้ง</span>
            <?php else: ?>
                <i class="bi bi-x-circle-fill text-danger"></i> <span class="text-danger fw-semibold">กรุณาแก้ไขรายการบังคับที่ไม่ผ่าน</span>
            <?php endif; ?>
        </div>
        <div>
            <?php if ($allPass): ?>
                <a href="?step=2" class="btn btn-primary">ถัดไป <i class="bi bi-arrow-right"></i></a>
            <?php else: ?>
                <button class="btn btn-secondary" disabled>ไม่สามารถไปต่อได้</button>
            <?php endif; ?>
        </div>
    </div>
</div>