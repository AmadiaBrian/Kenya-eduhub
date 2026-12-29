<?php
$finance_current_route = $route ?? ($_GET['route'] ?? 'dashboard');
$finance_sidebar_groups = [
    [
        'label' => 'Overview',
        'links' => [
            ['route' => 'dashboard', 'icon' => 'dashboard', 'label' => 'Dashboard'],
            ['route' => 'fees', 'icon' => 'payments', 'label' => 'Fee Management'],
            ['route' => 'invoices', 'icon' => 'receipt_long', 'label' => 'Invoices'],
            ['route' => 'employees', 'icon' => 'badge', 'label' => 'Employees'],
            ['route' => 'payroll', 'icon' => 'account_balance', 'label' => 'Payroll'],
            ['route' => 'messages', 'icon' => 'notifications', 'label' => 'Messages']
        ]
    ],
    [
        'label' => 'Finance',
        'links' => [
            ['route' => 'reports', 'icon' => 'bar_chart', 'label' => 'Reports'],
            ['route' => 'reminders', 'icon' => 'notifications', 'label' => 'Payment Reminders'],
            ['route' => 'account', 'icon' => 'account_balance_wallet', 'label' => 'Account Balance'],
            ['route' => 'support', 'icon' => 'help_outline', 'label' => 'Support']
        ]
    ],
    [
        'label' => 'Account',
        'links' => [
            ['route' => 'profile', 'icon' => 'person', 'label' => 'Profile'],
            ['route' => 'settings', 'icon' => 'settings', 'label' => 'Settings']
        ]
    ]
];
?>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@24,400,0,0" />
<style>
    .finance-sidebar {
        position: fixed; top: var(--finance-header-height, 64px); left: 0; bottom: 0;
        width: var(--finance-sidebar-width, 256px); overflow-y: auto; overflow-x: hidden;
        padding: 8px 0 20px; background: #F0F4F9;
        border-right: 1px solid #e8eaed; transition: transform .25s ease; z-index: 999;
        scrollbar-width: none;
    }
    .finance-sidebar::-webkit-scrollbar { display: none; }
    .finance-sidebar.collapsed { transform: translateX(-100%); }
    .finance-sidebar-group { margin: 0 0 4px; padding-top: 8px; }
    .finance-sidebar-group::before {
        content: ''; display: block; height: 1px; margin: 0 16px 8px; background: #dadce0;
    }
    .finance-sidebar-title {
        min-height: 40px; padding: 8px 18px 8px 24px; display: flex; align-items: center;
        justify-content: space-between; color: #5f6368; cursor: pointer; list-style: none;
        font-size: 12px; font-weight: 600; letter-spacing: .45px; text-transform: uppercase;
    }
    .finance-sidebar-title::-webkit-details-marker { display: none; }
    .finance-sidebar-title:hover { background: #e8eaed; }
    .finance-sidebar-title .material-symbols-outlined { transition: transform .2s ease; }
    .finance-sidebar-group[open] .finance-sidebar-title .material-symbols-outlined { transform: rotate(180deg); }
    .finance-sidebar-links { padding: 2px 0 8px; }
    .finance-sidebar-link {
        display: flex; align-items: center; min-height: 40px; width: calc(100% - 12px);
        margin: 2px 12px 2px 0; padding: 8px 16px 8px 24px; border-radius: 0 24px 24px 0;
        color: #5f6368; text-decoration: none; font-size: 14px; transition: background .16s ease, color .16s ease;
    }
    .finance-sidebar-link:hover { color: #202124; background: #e8eaed; }
    .finance-sidebar-link.active { color: #b3421b; background: #fce9e1; font-weight: 600; }
    .finance-sidebar-link .material-symbols-outlined { width: 24px; margin-right: 18px; color: inherit; font-size: 20px; text-align: center; }
    .finance-sidebar-logout { margin-top: 4px; padding-top: 8px; }
    .finance-sidebar-logout::before { content: ''; display: block; height: 1px; margin: 0 16px 8px; background: #dadce0; }
    .finance-sidebar-logout .material-symbols-outlined { color: #d93025; }
    @media (max-width: 768px) {
        .finance-sidebar { transform: translateX(-100%); box-shadow: 4px 0 20px rgba(32,33,36,.12); }
        .finance-sidebar.show { transform: translateX(0); }
    }
</style>
<aside class="sidebar finance-sidebar" id="sidebar" aria-label="Finance navigation">
    <?php foreach ($finance_sidebar_groups as $group): ?>
        <details class="finance-sidebar-group" open>
            <summary class="finance-sidebar-title"><span><?php echo htmlspecialchars($group['label'], ENT_QUOTES, 'UTF-8'); ?></span><span class="material-symbols-outlined" aria-hidden="true">expand_more</span></summary>
            <nav class="finance-sidebar-links" aria-label="<?php echo htmlspecialchars($group['label'], ENT_QUOTES, 'UTF-8'); ?>">
                <?php foreach ($group['links'] as $link): ?>
                    <a class="finance-sidebar-link<?php echo $finance_current_route === $link['route'] ? ' active' : ''; ?>" href="<?php echo htmlspecialchars($link['route'], ENT_QUOTES, 'UTF-8'); ?>"<?php echo $finance_current_route === $link['route'] ? ' aria-current="page"' : ''; ?>>
                        <span class="material-symbols-outlined" aria-hidden="true"><?php echo htmlspecialchars($link['icon'], ENT_QUOTES, 'UTF-8'); ?></span><?php echo htmlspecialchars($link['label'], ENT_QUOTES, 'UTF-8'); ?>
                    </a>
                <?php endforeach; ?>
            </nav>
        </details>
    <?php endforeach; ?>
    <div class="finance-sidebar-logout">
        <a class="finance-sidebar-link" href="logout"><span class="material-symbols-outlined" aria-hidden="true">logout</span>Log out</a>
    </div>
</aside>
