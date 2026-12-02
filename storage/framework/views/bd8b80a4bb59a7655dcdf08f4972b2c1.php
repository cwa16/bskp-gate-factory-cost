

<?php $__env->startSection('title', 'Tunjangan Masa Kerja'); ?>
<?php $__env->startSection('page-title', 'Tunjangan Masa Kerja'); ?>

<style>
    .filter-box {
        background: #fff;
        padding: 12px 15px;
        border-radius: 6px;
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.08);
        margin-bottom: 15px;
    }

    .table-wrap {
        max-height: 74vh;
        overflow: auto;
        background: #fff;
        border: 1px solid #cbd5e1;
        border-radius: 6px;
    }

    .tmk-table {
        font-size: 12px;
        border-collapse: separate;
        border-spacing: 0;
        width: 100%;
    }

    .tmk-table thead th {
        position: sticky;
        top: 0;
        z-index: 10;
        background-color: #f8fafc;
        color: #0f172a;
        font-size: 11px;
        text-transform: uppercase;
        border-bottom: 2px solid #cbd5e1;
        padding: 8px 10px;
    }

    .tmk-table tbody td {
        vertical-align: middle;
        padding: 6px 10px;
        border-bottom: 1px solid #e2e8f0;
    }

    .tmk-table tfoot td {
        position: sticky;
        bottom: 0;
        z-index: 10;
        background-color: #f1f5f9;
        border-top: 2px solid #94a3b8;
        font-weight: 700;
        padding: 8px 10px;
    }

    .save-flash {
        animation: flashGreen 1.2s ease;
    }

    @keyframes flashGreen {
        0% {
            background-color: #dcfce7;
        }

        100% {
            background-color: transparent;
        }
    }
</style>

<?php $__env->startSection('content'); ?>
    <div class="container-fluid py-3">
        <?php if(session('success')): ?>
            <div class="alert alert-success alert-dismissible fade show py-2 small" role="alert">
                <?php echo e(session('success')); ?>

                <button type="button" class="btn-close py-2" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <form action="<?php echo e(route('tunjangan-masa-kerja.save-all')); ?>" method="POST">
            <?php echo csrf_field(); ?>

            <div class="filter-box d-flex justify-content-between align-items-center flex-wrap gap-2">
                <h5 class="m-0 fw-bold text-secondary">
                    <i class="bi bi-award me-1"></i> Input Tunjangan Masa Kerja
                </h5>

                <div class="d-flex gap-2 align-items-center flex-wrap">
                    <input type="text" id="searchInput" class="form-control form-control-sm border-secondary"
                        placeholder="🔍 Cari Nama / NIK..." style="width: 170px; font-size: 11px;">

                    <select id="filterJabatan" class="form-select form-select-sm border-secondary"
                        style="width: 120px; font-size: 11px;">
                        <option value="">Semua Area</option>
                        <option value="w mill">W Mill</option>
                        <option value="w grad">W Grad</option>
                        <option value="w proc">W Proc</option>
                        <option value="w wwtp">W WWTP</option>
                        <option value="w sh">W SH</option>
                    </select>

                    <select id="filterStatus" class="form-select form-select-sm border-secondary"
                        style="width: 120px; font-size: 11px;">
                        <option value="">Semua Status</option>
                        <option value="regular">Regular</option>
                        <option value="contract fl">Contract FL</option>
                    </select>

                    <button type="submit" class="btn btn-sm btn-primary fw-bold px-3">
                        <i class="bi bi-save me-1"></i> Simpan Semua
                    </button>
                </div>
            </div>

            <div class="table-wrap shadow-sm">
                <table class="table table-hover tmk-table mb-0">
                    <thead>
                        <tr>
                            <th class="text-center" style="width: 45px;">No</th>
                            <th style="width: 110px;">NIK</th>
                            <th>Nama Karyawan</th>
                            <th style="width: 130px;">Jabatan</th>
                            <th style="width: 110px;">Status</th>
                            <th class="text-end" style="width: 190px;">Tunjangan (Rp)</th>
                            <th style="width: 240px;">Keterangan</th>
                            <th class="text-center" style="width: 85px;">Status Save</th>
                        </tr>
                    </thead>
                    <tbody id="tmkBody">
                        <?php $__currentLoopData = $employees; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $i => $emp): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <tr class="emp-row" data-nik="<?php echo e(strtolower($emp->nik)); ?>"
                                data-name="<?php echo e(strtolower($emp->name)); ?>" data-jabatan="<?php echo e(strtolower($emp->jabatan)); ?>"
                                data-status="<?php echo e(strtolower($emp->status)); ?>">
                                <td class="text-center row-no"><?php echo e($i + 1); ?></td>
                                <td class="fw-semibold"><?php echo e($emp->nik); ?></td>
                                <td class="fw-bold text-dark"><?php echo e($emp->name); ?></td>
                                <td><?php echo e($emp->jabatan); ?></td>
                                <td>
                                    <span
                                        class="badge <?php echo e(strtolower($emp->status) === 'regular' ? 'bg-primary' : 'bg-secondary'); ?>">
                                        <?php echo e($emp->status); ?>

                                    </span>
                                </td>
                                <td>
                                    <input type="number" name="nominal[<?php echo e($emp->nik); ?>]"
                                        class="form-control form-control-sm text-end fw-bold nominal-input" min="0"
                                        step="1000" value="<?php echo e((float) $emp->nominal == 0 ? 0 : (float) $emp->nominal); ?>"
                                        data-nik="<?php echo e($emp->nik); ?>">
                                </td>
                                <td>
                                    <input type="text" name="keterangan[<?php echo e($emp->nik); ?>]"
                                        class="form-control form-control-sm ket-input"
                                        placeholder="Opsional (misal: Masa kerja 5 thn)" value="<?php echo e($emp->keterangan); ?>"
                                        data-nik="<?php echo e($emp->nik); ?>">
                                </td>
                                <td class="text-center save-status small text-muted">-</td>
                            </tr>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </tbody>
                    <tfoot>
                        <tr>
                            <td colspan="5" class="text-end text-uppercase">Grand Total Tunjangan</td>
                            <td id="grandTotalTmk" class="text-end text-primary">Rp 0</td>
                            <td colspan="2" id="visibleCountInfo" class="text-muted small"></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </form>
    </div>

    <script>
        const formatRp = (num) => 'Rp ' + new Intl.NumberFormat('id-ID', {
            maximumFractionDigits: 0
        }).format(num);

        function recalculateTable() {
            const search = document.getElementById('searchInput').value.toLowerCase();
            const jabatan = document.getElementById('filterJabatan').value.toLowerCase();
            const status = document.getElementById('filterStatus').value.toLowerCase();

            let no = 1;
            let total = 0;

            document.querySelectorAll('.emp-row').forEach(row => {
                const matchSearch = row.dataset.name.includes(search) || row.dataset.nik.includes(search);
                const matchJabatan = jabatan === '' || row.dataset.jabatan.includes(jabatan);
                const matchStatus = status === '' || row.dataset.status.includes(status);

                if (matchSearch && matchJabatan && matchStatus) {
                    row.style.display = '';
                    row.querySelector('.row-no').innerText = no++;
                    const val = parseFloat(row.querySelector('.nominal-input').value) || 0;
                    total += val;
                } else {
                    row.style.display = 'none';
                }
            });

            document.getElementById('grandTotalTmk').innerText = formatRp(total);
            document.getElementById('visibleCountInfo').innerText = (no - 1) + ' karyawan ditampilkan';
        }

        function saveRowInline(row) {
            const nik = row.querySelector('.nominal-input').dataset.nik;
            const nominal = row.querySelector('.nominal-input').value || 0;
            const keterangan = row.querySelector('.ket-input').value || '';
            const statusCell = row.querySelector('.save-status');

            statusCell.innerHTML = '<span class="text-warning">Menyimpan...</span>';

            fetch("<?php echo e(route('tunjangan-masa-kerja.save-inline')); ?>", {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '<?php echo e(csrf_token()); ?>'
                    },
                    body: JSON.stringify({
                        nik,
                        nominal,
                        keterangan
                    })
                })
                .then(res => res.json())
                .then(data => {
                    if (data.success) {
                        statusCell.innerHTML = '<span class="text-success fw-bold">Tersimpan</span>';
                        row.classList.remove('save-flash');
                        void row.offsetWidth;
                        row.classList.add('save-flash');
                    } else {
                        statusCell.innerHTML = '<span class="text-danger">Gagal</span>';
                    }
                })
                .catch(() => {
                    statusCell.innerHTML = '<span class="text-danger">Error</span>';
                });
        }

        document.addEventListener('DOMContentLoaded', () => {
            ['searchInput', 'filterJabatan', 'filterStatus'].forEach(id => {
                document.getElementById(id).addEventListener('input', recalculateTable);
                document.getElementById(id).addEventListener('change', recalculateTable);
            });

            document.querySelectorAll('.emp-row').forEach(row => {
                const nomInput = row.querySelector('.nominal-input');
                const ketInput = row.querySelector('.ket-input');

                nomInput.addEventListener('input', recalculateTable);
                nomInput.addEventListener('change', () => saveRowInline(row));
                ketInput.addEventListener('change', () => saveRowInline(row));
            });

            recalculateTable();
        });
    </script>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\Anshari\App\bskp-gate-factory-cost\resources\views/tunjangan-masa-kerja/index.blade.php ENDPATH**/ ?>