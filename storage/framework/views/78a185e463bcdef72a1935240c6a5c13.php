<style>
    /* ================= ENTERPRISE SIDEBAR ================= */
    .sidebar {
        width: 252px;
        min-width: 252px;
        height: 100vh;
        position: sticky;
        top: 0;
        background: #ffffff;
        border-right: 1px solid #e2e8f0;
        display: flex;
        flex-direction: column;
        font-family: 'Inter', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
        font-size: 13px;
        transition: width 0.2s ease, min-width 0.2s ease;
        z-index: 100;
    }

    .sidebar-header {
        height: 62px;
        padding: 0 16px;
        border-bottom: 1px solid #e2e8f0;
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-shrink: 0;
    }

    .sidebar-brand-wrap {
        display: flex;
        align-items: center;
        gap: 10px;
        overflow: hidden;
        text-decoration: none;
    }

    .sidebar-logo-badge {
        width: 32px;
        height: 32px;
        border-radius: 8px;
        background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%);
        color: #ffffff;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 15px;
        flex-shrink: 0;
        box-shadow: 0 2px 4px rgba(15, 23, 42, 0.15);
    }

    .sidebar-brand-text {
        display: flex;
        flex-direction: column;
        line-height: 1.15;
        white-space: nowrap;
    }

    .sidebar-brand {
        font-weight: 700;
        font-size: 14px;
        letter-spacing: -0.01em;
        color: #0f172a;
    }

    .sidebar-subtitle {
        font-size: 10px;
        font-weight: 500;
        color: #64748b;
        letter-spacing: 0.02em;
    }

    .btn-toggle {
        border: 1px solid transparent;
        background: transparent;
        color: #64748b;
        width: 28px;
        height: 28px;
        padding: 0;
        border-radius: 6px;
        display: flex;
        align-items: center;
        justify-content: center;
        transition: all 0.15s ease;
        flex-shrink: 0;
    }

    .btn-toggle:hover {
        background: #f1f5f9;
        color: #0f172a;
    }

    /* SCROLLABLE MENU */
    .sidebar-scroll {
        flex: 1;
        overflow-y: auto;
        overflow-x: hidden;
        padding: 12px 10px 20px;
    }

    .sidebar-scroll::-webkit-scrollbar {
        width: 4px;
    }

    .sidebar-scroll::-webkit-scrollbar-thumb {
        background: #cbd5e1;
        border-radius: 4px;
    }

    .sidebar-menu {
        gap: 2px;
    }

    /* SECTION DIVIDER */
    .nav-divider {
        margin: 16px 10px 6px;
        font-size: 10px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.08em;
        color: #94a3b8;
        white-space: nowrap;
    }

    /* MENU LINK */
    .sidebar-menu .nav-link {
        display: flex;
        align-items: center;
        gap: 10px;
        color: #475569;
        padding: 8px 10px;
        border-radius: 7px;
        font-weight: 500;
        white-space: nowrap;
        transition: background-color 0.15s ease, color 0.15s ease;
        position: relative;
    }

    .sidebar-menu .nav-link i {
        font-size: 15px;
        width: 20px;
        text-align: center;
        color: #64748b;
        flex-shrink: 0;
        transition: color 0.15s ease;
    }

    .sidebar-menu .nav-link:hover {
        background: #f1f5f9;
        color: #0f172a;
    }

    .sidebar-menu .nav-link:hover i {
        color: #0f172a;
    }

    /* ACTIVE STATE */
    .sidebar-menu .nav-link.active {
        background: #eff6ff;
        color: #1d4ed8;
        font-weight: 600;
    }

    .sidebar-menu .nav-link.active i {
        color: #1d4ed8;
    }

    .sidebar-menu .nav-link.active::before {
        content: "";
        position: absolute;
        left: 0;
        top: 6px;
        bottom: 6px;
        width: 3px;
        border-radius: 0 3px 3px 0;
        background: #2563eb;
    }

    /* COLLAPSED STATE */
    .sidebar.collapsed {
        width: 68px;
        min-width: 68px;
    }

    .sidebar.collapsed .sidebar-header {
        justify-content: center;
        padding: 0 10px;
    }

    .sidebar.collapsed .sidebar-brand-wrap,
    .sidebar.collapsed .nav-link span,
    .sidebar.collapsed .nav-divider {
        display: none;
    }

    .sidebar.collapsed .nav-link {
        justify-content: center;
        padding: 9px;
    }

    .sidebar.collapsed .nav-link.active::before {
        display: none;
    }
</style>

<aside id="sidebar" class="sidebar">

    
    <div class="sidebar-header">
        <a href="<?php echo e(route('dashboard')); ?>" class="sidebar-brand-wrap">
            <div class="sidebar-logo-badge">
                <i class="bi bi-building-gear"></i>
            </div>
            <div class="sidebar-brand-text">
                <span class="sidebar-brand">Factory Cost</span>
                <span class="sidebar-subtitle">Operations & Payroll</span>
            </div>
        </a>
        <button type="button" class="btn-toggle" onclick="toggleSidebar()" title="Toggle Sidebar">
            <i class="bi bi-layout-sidebar-inset"></i>
        </button>
    </div>

    
    <div class="sidebar-scroll">
        <ul class="nav flex-column sidebar-menu">

            <li class="nav-item">
                <a href="<?php echo e(route('dashboard')); ?>"
                    class="nav-link <?php echo e(request()->routeIs('dashboard') ? 'active' : ''); ?>"
                    title="Dashboard">
                    <i class="bi bi-speedometer2"></i>
                    <span>Dashboard</span>
                </a>
            </li>

            <li class="nav-divider">Master Data</li>

            <li class="nav-item">
                <a href="<?php echo e(route('master-costs.index')); ?>"
                    class="nav-link <?php echo e(request()->routeIs('master-costs.*') ? 'active' : ''); ?>"
                    title="Master Cost">
                    <i class="bi bi-sliders2-vertical"></i>
                    <span>Master Cost</span>
                </a>
            </li>

            <li class="nav-divider">Sub Job & Payroll</li>

            <li class="nav-item">
                <a href="<?php echo e(route('subjob.index')); ?>"
                    class="nav-link <?php echo e(request()->routeIs('subjob.index') ? 'active' : ''); ?>"
                    title="OT Management">
                    <i class="bi bi-clock-history"></i>
                    <span>OT Management</span>
                </a>
            </li>

            <li class="nav-item">
                <a href="<?php echo e(route('subjob.summary')); ?>"
                    class="nav-link <?php echo e(request()->routeIs('subjob.summary') ? 'active' : ''); ?>"
                    title="Wages Summary">
                    <i class="bi bi-cash-stack"></i>
                    <span>Wages Summary</span>
                </a>
            </li>

            <li class="nav-item">
                <a href="<?php echo e(route('borongan.index')); ?>"
                    class="nav-link <?php echo e(request()->routeIs('borongan.*') ? 'active' : ''); ?>"
                    title="Input Borongan">
                    <i class="bi bi-boxes"></i>
                    <span>Input Borongan</span>
                </a>
            </li>

            <li class="nav-item">
                <a href="<?php echo e(route('deduction.index')); ?>"
                    class="nav-link <?php echo e(request()->routeIs('deduction.*') ? 'active' : ''); ?>"
                    title="Input Potongan">
                    <i class="bi bi-dash-circle"></i>
                    <span>Input Potongan</span>
                </a>
            </li>

            <li class="nav-item">
                <a href="<?php echo e(route('tunjangan-masa-kerja.index')); ?>"
                    class="nav-link <?php echo e(request()->routeIs('tunjangan-masa-kerja.*') ? 'active' : ''); ?>"
                    title="Tunjangan Masa Kerja">
                    <i class="bi bi-award"></i>
                    <span>Tunjangan Masa Kerja</span>
                </a>
            </li>

            <li class="nav-divider">Budgeting</li>

            <li class="nav-item">
                <a href="<?php echo e(route('subjob.plan.index')); ?>"
                    class="nav-link <?php echo e(request()->routeIs('subjob.plan.*') ? 'active' : ''); ?>"
                    title="Input Plan">
                    <i class="bi bi-calendar2-week"></i>
                    <span>Input Plan</span>
                </a>
            </li>

            <li class="nav-item">
                <a href="<?php echo e(route('subjob-budget.index')); ?>"
                    class="nav-link <?php echo e(request()->routeIs('subjob-budget.index') ? 'active' : ''); ?>"
                    title="Summary Budget">
                    <i class="bi bi-calculator"></i>
                    <span>Summary Budget</span>
                </a>
            </li>

            <li class="nav-item">
                <a href="<?php echo e(route('subjob-budget.compare')); ?>"
                    class="nav-link <?php echo e(request()->routeIs('subjob-budget.compare') ? 'active' : ''); ?>"
                    title="Budget vs Actual">
                    <i class="bi bi-bar-chart-line"></i>
                    <span>Budget vs Actual</span>
                </a>
            </li>

            <li class="nav-divider">Cost Per KG</li>

            <li class="nav-item">
                <a href="<?php echo e(route('cost-per-kg.index')); ?>"
                    class="nav-link <?php echo e(request()->routeIs('cost-per-kg.*') ? 'active' : ''); ?>"
                    title="Cost Per KG Report">
                    <i class="bi bi-graph-up-arrow"></i>
                    <span>Cost Per KG Report</span>
                </a>
            </li>

            <li class="nav-item">
                <a href="<?php echo e(route('budget-cpk.index')); ?>"
                    class="nav-link <?php echo e(request()->routeIs('budget-cpk.*') ? 'active' : ''); ?>"
                    title="Input Budget Cost Per KG">
                    <i class="bi bi-bullseye"></i>
                    <span>Input Budget CPK</span>
                </a>
            </li>

        </ul>
    </div>

</aside>

<script>
    (function() {
        const sidebar = document.getElementById('sidebar');
        if (sidebar && localStorage.getItem('sidebar_collapsed') === '1') {
            sidebar.classList.add('collapsed');
        }
    })();

    function toggleSidebar() {
        const sidebar = document.getElementById('sidebar');
        if (!sidebar) return;
        sidebar.classList.toggle('collapsed');
        localStorage.setItem('sidebar_collapsed', sidebar.classList.contains('collapsed') ? '1' : '0');
    }
</script>
<?php /**PATH D:\Anshari\App\bskp-gate-factory-cost\resources\views/layouts/sidebar.blade.php ENDPATH**/ ?>