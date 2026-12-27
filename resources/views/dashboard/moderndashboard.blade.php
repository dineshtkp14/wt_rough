@extends('layouts.master')

@section('page-css')
    <style>
        /* Warm Color Scheme - Orange/Teal/Gray instead of Blue */
        :root {
            --primary: #f97316;
            --primary-dark: #ea580c;
            --secondary: #14b8a6;
            --success: #22c55e;
            --warning: #f59e0b;
            --danger: #ef4444;
            --info: #06b6d4;
            --dark: #1f2937;
            --gray: #6b7280;
            --gray-light: #9ca3af;
            --bg: #f8fafc;
            --card-bg: #ffffff;
            --border: #e5e7eb;
        }

        .modern-dash {
            background: var(--bg);
            min-height: 100vh;
            padding-left: 300px;
            padding-top: 20px;
            padding-bottom: 20px;
            padding-right: 20px
        }

        .dash-hd {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
        }

        .dash-hd h2 {
            font-weight: 700;
            color: var(--dark);
            margin: 0;
            font-size: 1.5rem;
        }

        .dt-badge {
            background: var(--card-bg);
            border: 1px solid var(--border);
            border-radius: 9999px;
            padding: 0.4rem 1rem;
            font-size: 0.85rem;
            color: var(--gray);
            display: inline-flex;
            align-items: center;
            gap: 0.4rem;
        }

        .business-pulse {
            display: grid;
            grid-template-columns: 1.2fr 1.8fr;
            gap: 1rem;
            margin-bottom: 1.5rem;
        }

        .pulse-card, .quick-actions-card {
            background: var(--card-bg);
            border: 1px solid var(--border);
            border-radius: .9rem;
            padding: 1.1rem 1.25rem;
            box-shadow: 0 1px 3px rgba(0, 0, 0, .05);
        }

        .pulse-title, .quick-actions-title {
            color: var(--dark);
            font-size: .92rem;
            font-weight: 800;
            margin-bottom: .9rem;
        }

        .pulse-values { display: grid; grid-template-columns: repeat(2, 1fr); gap: .75rem; }
        .pulse-value small { display: block; color: var(--gray); font-size: .76rem; }
        .pulse-value strong { color: var(--dark); font-size: 1.08rem; }
        .pulse-value.positive strong { color: #15803d; }
        .pulse-value.negative strong { color: #dc2626; }
        .action-buttons { display: grid; grid-template-columns: repeat(4, 1fr); gap: .65rem; }
        .action-button {
            text-decoration: none; color: var(--dark); background: #f8fafc; border: 1px solid var(--border);
            border-radius: .65rem; padding: .75rem .5rem; text-align: center; font-size: .78rem; font-weight: 700;
            transition: .2s;
        }
        .action-button i { display: block; color: var(--primary); font-size: 1.1rem; margin-bottom: .35rem; }
        .action-button:hover { color: var(--primary-dark); border-color: var(--primary); transform: translateY(-2px); }
        .pulse-alerts { display: flex; flex-wrap: wrap; gap: .45rem; margin-top: .9rem; }
        .pulse-alert { border-radius: 999px; padding: .25rem .55rem; font-size: .72rem; font-weight: 700; background: #fff7ed; color: #c2410c; }
        .pulse-alert.danger { background: #fef2f2; color: #b91c1c; }

        /* Stats Grid */
        .stat-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(220px, 1fr));
            gap: 1rem;
            margin-bottom: 1.5rem;
        }

        .stock-valuation {
            background: var(--card-bg);
            border: 1px solid var(--border);
            border-radius: 0.75rem;
            margin-bottom: 1.5rem;
            padding: 1rem;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.05);
        }

        .stock-valuation-title {
            color: var(--dark);
            font-size: 1rem;
            font-weight: 800;
            margin: 0 0 0.75rem;
        }

        .stock-valuation-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(280px, 1fr));
            gap: 0.75rem;
        }

        .stock-valuation-firm {
            border: 1px solid var(--border);
            border-radius: 0.6rem;
            padding: 0.75rem;
        }

        .stock-valuation-firm h4 {
            color: var(--dark);
            font-size: 0.88rem;
            font-weight: 800;
            margin: 0 0 0.55rem;
        }

        .stock-valuation-values {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 0.5rem;
        }

        .stock-valuation-value {
            background: #f8fafc;
            border-radius: 0.45rem;
            padding: 0.55rem;
        }

        .stock-valuation-value small {
            color: var(--gray);
            display: block;
            font-size: 0.7rem;
            font-weight: 700;
            line-height: 1.25;
            min-height: 2.1em;
        }

        .stock-valuation-value strong {
            color: var(--dark);
            display: block;
            font-size: 0.95rem;
            margin-top: 0.2rem;
        }

        .stat-card {
            background: var(--card-bg);
            border: 1px solid var(--border);
            border-radius: 0.75rem;
            padding: 1.25rem;
            display: flex;
            align-items: center;
            gap: 1rem;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.05);
            transition: transform 0.2s, box-shadow 0.2s;
        }

        .stat-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
        }

        .stat-icon {
            width: 48px;
            height: 48px;
            border-radius: 0.75rem;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.25rem;
            color: #fff;
            flex-shrink: 0;
        }

        /* Warm color palette for icons */
        .stat-icon.orange {
            background: linear-gradient(135deg, #f97316, #ea580c);
        }

        .stat-icon.teal {
            background: linear-gradient(135deg, #14b8a6, #0d9488);
        }

        .stat-icon.green {
            background: linear-gradient(135deg, #22c55e, #16a34a);
        }

        .stat-icon.amber {
            background: linear-gradient(135deg, #f59e0b, #d97706);
        }

        .stat-icon.rose {
            background: linear-gradient(135deg, #f43f5e, #e11d48);
        }

        .stat-icon.cyan {
            background: linear-gradient(135deg, #06b6d4, #0891b2);
        }

        .stat-icon.violet {
            background: linear-gradient(135deg, #8b5cf6, #7c3aed);
        }

        .stat-icon.pink {
            background: linear-gradient(135deg, #ec4899, #db2777);
        }

        .stat-val {
            font-size: 1.5rem;
            font-weight: 700;
            color: var(--dark);
            line-height: 1;
        }

        .stat-label {
            font-size: 0.875rem;
            color: var(--gray);
            margin-top: 0.25rem;
        }

        .stat-delta {
            font-size: 0.75rem;
            margin-top: 0.25rem;
            font-weight: 500;
        }

        .stat-delta.up {
            color: var(--success);
        }

        .stat-delta.down {
            color: var(--danger);
        }

        /* Cards */
        .card {
            background: var(--card-bg);
            border: 1px solid var(--border);
            border-radius: 0.75rem;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.05);
            overflow: hidden;
        }

        .card-hd {
            padding: 1rem 1.25rem;
            border-bottom: 1px solid var(--border);
            display: flex;
            justify-content: space-between;
            align-items: center;
            background: #fafafa;
        }

        .card-hd h5 {
            font-size: 1rem;
            font-weight: 600;
            color: var(--dark);
            margin: 0;
        }

        .card-bd {
            padding: 1rem 1.25rem;
        }

        /* Layout Grids */
        .charts-row {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 1rem;
            margin-bottom: 1.5rem;
        }

        .tables-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1rem;
            margin-bottom: 1.5rem;
        }

        .alerts-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1rem;
        }

        .feature-launcher {
            margin-bottom: 1.5rem;
        }

        .feature-launcher-hd {
            align-items: center;
            background: linear-gradient(135deg, #fff7ed, #ecfeff);
            border-bottom: 1px solid var(--border);
            display: flex;
            justify-content: space-between;
            padding: 1rem 1.25rem;
        }

        .feature-launcher-hd h5 {
            color: var(--dark);
            font-size: 1.1rem;
            font-weight: 800;
            margin: 0;
        }

        .feature-launcher-hd span {
            color: var(--gray);
            font-size: .85rem;
        }

        .feature-groups {
            display: grid;
            gap: 1rem;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            padding: 1.25rem;
        }

        .feature-group {
            background: #f8fafc;
            border: 1px solid var(--border);
            border-radius: .7rem;
            padding: .9rem;
        }

        .feature-group h6 {
            align-items: center;
            color: var(--dark);
            display: flex;
            font-size: .95rem;
            font-weight: 800;
            gap: .5rem;
            margin: 0 0 .65rem;
        }

        .feature-group h6 i {
            color: var(--primary);
            width: 18px;
        }

        .feature-links {
            display: grid;
            gap: .45rem;
        }

        .feature-link {
            align-items: center;
            background: #fff;
            border: 1px solid transparent;
            border-radius: .45rem;
            color: #374151;
            display: flex;
            font-size: .86rem;
            gap: .55rem;
            padding: .55rem .65rem;
            text-decoration: none;
            transition: all .18s ease;
        }

        .feature-link:hover {
            background: #fff7ed;
            border-color: #fdba74;
            color: var(--primary-dark);
            transform: translateX(2px);
        }

        .feature-link i {
            color: var(--secondary);
            font-size: .8rem;
            width: 16px;
        }

        .activity-by {
            color: #9ca3af;
            display: inline-block;
            font-size: 10px;
            line-height: 1.2;
            margin-top: 3px;
            max-width: 150px;
            overflow: hidden;
            text-overflow: ellipsis;
            vertical-align: middle;
            white-space: nowrap;
        }

        @media (max-width: 600px) {
            .feature-launcher-hd {
                align-items: flex-start;
                flex-direction: column;
                gap: .35rem;
            }
        }

        /* Tables - FIXED HEADER COLORS */
        .table-modern {
            width: 100%;
            border-collapse: collapse;
            font-size: 0.875rem;
        }

        .table-modern th {
            text-align: left;
            padding: 0.85rem 0.75rem;
            color: #ffffff;
            font-weight: 800;
            font-size: 0.75rem;
            text-transform: uppercase;
            letter-spacing: 0.08em;
            background: #111827;
            border-bottom: 3px solid var(--primary);
        }

        .table-modern th:first-child {
            border-top-left-radius: 6px;
        }

        .table-modern th:last-child {
            border-top-right-radius: 6px;
        }

        .table-modern td {
            padding: 0.75rem;
            border-bottom: 1px solid var(--border);
            color: #4b5563;
        }

        .table-modern tr:hover td {
            background: #f9fafb;
        }

        .table-modern tr.today-row td {
            background: #dc2626;
            color: #ffffff;
            font-weight: 700;
        }

        .table-modern tr.today-row:hover td {
            background: #b91c1c;
        }

        .table-modern tr.today-row a,
        .table-modern tr.today-row small {
            color: #ffffff !important;
        }

        .table-modern tr.today-row .btn-delete-invoice {
            background: #ffffff;
            color: #b91c1c;
        }

        .table-modern tr.today-row .btn-delete-invoice:hover {
            background: #fee2e2;
            color: #991b1b;
        }

        .table-modern tr.today-row .badge,
        .table-modern tr.today-row .badge-mode {
            background: #7f1d1d;
            border: 1px solid rgba(255, 255, 255, 0.55);
            color: #ffffff;
            box-shadow: none;
        }

        .table-modern tr.today-row .badge-primary {
            background: #ffffff;
            border-color: #ffffff;
            color: #b91c1c;
        }

        .table-modern tr.today-row .badge-danger {
            background: #991b1b;
            border-color: rgba(255, 255, 255, 0.65);
            color: #ffffff;
        }

        .table-modern tr.today-row .status-dot.paid,
        .table-modern tr.today-row .status-dot.pending {
            background: #ffffff;
        }

        .delete-invoice-form {
            margin: 0;
        }

        .btn-delete-invoice {
            border: 0;
            border-radius: 6px;
            background: #fee2e2;
            color: #b91c1c;
            display: inline-flex;
            align-items: center;
            gap: 0.35rem;
            font-size: 0.78rem;
            font-weight: 700;
            padding: 0.45rem 0.65rem;
            white-space: nowrap;
            transition: background 0.2s, color 0.2s, transform 0.2s;
        }

        .btn-delete-invoice:hover {
            background: #ef4444;
            color: #ffffff;
            transform: translateY(-1px);
        }

        .btn-edit-invoice {
            border: 0;
            border-radius: 6px;
            background: #2563eb;
            color: #ffffff !important;
            display: inline-flex;
            align-items: center;
            gap: 0.35rem;
            font-size: 0.78rem;
            font-weight: 700;
            padding: 0.45rem 0.65rem;
            white-space: nowrap;
            text-decoration: none;
            transition: background 0.2s, color 0.2s, transform 0.2s;
        }

        .btn-edit-invoice:hover {
            background: #1d4ed8;
            color: #ffffff !important;
            transform: translateY(-1px);
        }

        .table-modern tr.today-row .btn-edit-invoice {
            background: #1d4ed8;
            color: #ffffff !important;
        }

        .table-modern tr.today-row .btn-edit-invoice:hover {
            background: #1e40af;
            color: #ffffff !important;
        }

        /* Badges - IMPROVED CONTRAST */
        .badge {
            font-size: 0.75rem;
            padding: 0.35rem 0.75rem;
            border-radius: 9999px;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 0.25rem;
        }

        .badge-success {
            background: #dcfce7;
            color: #166534;
        }

        .badge-warning {
            background: #fecc01;
            color: #92400e;
        }

        .badge-danger {
            background: #b91c1c !important;
            border: 1px solid #991b1b;
            color: #ffffff !important;
        }

        .badge-info {
            background: #cffafe;
            color: #0e7490;
        }

        .badge-primary {
            background: #f97316 !important;
            border: 1px solid #ea580c;
            color: #ffffff !important;
        }

        .status-dot {
            width: 8px;
            height: 8px;
            border-radius: 50%;
            display: inline-block;
        }

        .status-dot.paid {
            background: var(--success);
        }

        .status-dot.pending {
            background: var(--warning);
        }

        /* Payment Mode Badges - Stronger Contrast */
        .badge-mode {
            font-size: 0.75rem;
            padding: 0.35rem 0.75rem;
            border-radius: 9999px;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 0.25rem;
            text-transform: capitalize;
        }

        .badge-cash {
            background: #dcfce7;
            color: #166534;
            border: 1px solid #bbf7d0;
        }

        .badge-bank {
            background: #dbeafe;
            color: #1e40af;
            border: 1px solid #bfdbfe;
        }

        .badge-fonepay {
            background: #e0e7ff;
            color: #4338ca;
            border: 1px solid #c7d2fe;
        }

        .badge-counter {
            background: #fef3c7;
            color: #92400e;
            border: 1px solid #fde68a;
        }

        .badge-default {
            background: #f3f4f6;
            color: #374151;
            border: 1px solid #e5e7eb;
        }

        /* Links */
        .view-all {
            font-size: 0.8rem;
            color: var(--primary);
            text-decoration: none;
            font-weight: 500;
        }

        .view-all:hover {
            color: var(--primary-dark);
            text-decoration: underline;
        }

        /* Clickable Invoice / Receipt Links */
        .invoice-link,
        .receipt-link {
            color: var(--primary);
            text-decoration: none;
            font-weight: 600;
            transition: color 0.15s;
        }

        .invoice-link:hover,
        .receipt-link:hover {
            color: var(--primary-dark);
            text-decoration: underline;
        }

        /* Chart Containers */
        .chart-container {
            position: relative;
            height: 100%;
            min-height: 250px;
        }

        .top-selling-scroll {
            max-height: 520px;
            overflow: auto;
        }

        .top-selling-scroll .table-modern th {
            position: sticky;
            top: 0;
            z-index: 1;
        }

        .recent-table-scroll {
            max-height: 620px;
            overflow: auto;
            border: 1px solid var(--border);
            border-radius: 0.5rem;
        }

        .recent-table-scroll .table-modern th {
            position: sticky;
            top: 0;
            z-index: 2;
        }

        .recent-table-scroll .table-modern {
            min-width: 620px;
        }

        .rank-badge {
            width: 32px;
            height: 32px;
            border-radius: 50%;
            background: #fff7ed;
            color: var(--primary-dark);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-weight: 800;
        }

        /* Responsive */
        @media (max-width: 1024px) {

            .charts-row,
            .tables-row,
            .alerts-row {
                grid-template-columns: 1fr;
            }

            .stock-valuation-grid {
                grid-template-columns: 1fr;
            }

            .business-pulse { grid-template-columns: 1fr; }
        }

        @media (max-width: 640px) {
            .stat-grid {
                grid-template-columns: 1fr;
            }

            .stock-valuation-values {
                grid-template-columns: 1fr;
            }

            .modern-dash {
                padding: 1rem;
            }

            .action-buttons { grid-template-columns: repeat(2, 1fr); }
        }
    </style>
</div>

<!-- Invoice Modal -->
<div id="invoiceModal" class="invoice-modal">
    <div class="invoice-modal-content">
        <div class="invoice-modal-header">
            <h3>Invoice Details</h3>
            <button class="invoice-modal-close" onclick="closeInvoiceModal()">&times;</button>
        </div>
        <div class="invoice-modal-body" id="invoiceModalBody">
            <!-- Invoice content loaded via AJAX -->
        </div>
        <div class="invoice-modal-footer">
            <a id="invoicePrintLink" href="#" target="_blank" class="btn-print">
                <i class="fa-solid fa-print"></i> Print PDF
            </a>
            <button class="btn-close-modal" onclick="closeInvoiceModal()">Close</button>
        </div>
    </div>
</div>

<!-- Payment Modal -->
<div id="paymentModal" class="payment-modal">
    <div class="payment-modal-content">
        <div class="payment-modal-header">
            <h3>Payment Details</h3>
            <button class="payment-modal-close" onclick="closePaymentModal()">&times;</button>
        </div>
        <div class="payment-modal-body" id="paymentModalBody">
            <!-- Payment content loaded via AJAX -->
        </div>
        <div class="payment-modal-footer">
            <a id="paymentPrintLink" href="#" target="_blank" class="btn-print">
                <i class="fa-solid fa-print"></i> Print Receipt
            </a>
            <button class="btn-close-modal" onclick="closePaymentModal()">Close</button>
        </div>
    </div>
</div>

<style>
    /* Invoice Modal Styles */
    .invoice-modal {
        display: none;
        position: fixed;
        z-index: 9999;
        left: 0;
        top: 0;
        width: 100%;
        height: 100%;
        background-color: rgba(0, 0, 0, 0.6);
        overflow: auto;
    }

    .invoice-modal-content {
        background-color: #fff;
        margin: 20px auto;
        width: 90%;
        max-width: 900px;
        border-radius: 8px;
        box-shadow: 0 4px 20px rgba(0, 0, 0, 0.3);
    }

    .invoice-modal-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 15px 20px;
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        color: white;
        border-radius: 8px 8px 0 0;
    }

    .invoice-modal-header h3 {
        margin: 0;
        font-size: 1.25rem;
    }

    .invoice-modal-close {
        background: none;
        border: none;
        color: white;
        font-size: 28px;
        cursor: pointer;
        line-height: 1;
    }

    .invoice-modal-close:hover {
        color: #ffdddd;
    }

    .invoice-modal-body {
        padding: 20px;
        max-height: 70vh;
        overflow-y: auto;
    }

    .invoice-modal-footer {
        display: flex;
        justify-content: flex-end;
        gap: 10px;
        padding: 15px 20px;
        border-top: 1px solid #e5e7eb;
        background: #f9fafb;
        border-radius: 0 0 8px 8px;
    }

    .btn-print, .btn-close-modal {
        padding: 8px 16px;
        border-radius: 6px;
        font-size: 0.875rem;
        font-weight: 500;
        cursor: pointer;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        gap: 6px;
    }

    .btn-print {
        background: #4f46e5;
        color: white;
        border: none;
    }

    .btn-print:hover {
        background: #4338ca;
    }

    .btn-close-modal {
        background: #e5e7eb;
        color: #374151;
        border: 1px solid #d1d5db;
    }

    .btn-close-modal:hover {
        background: #d1d5db;
    }

    .btn-print-all {
        background: #f97316;
        color: white;
        padding: 6px 12px;
        border-radius: 6px;
        font-size: 0.75rem;
        font-weight: 500;
        cursor: pointer;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        gap: 5px;
        transition: background 0.2s;
    }

    .btn-print-all:hover {
        background: #ea580c;
    }

    /* Invoice display styles inside modal */
    .invoice-display {
        font-family: 'Noto Sans', Arial, sans-serif;
        color: #1f2937;
    }

    .invoice-display .inv-header {
        text-align: center;
        border-bottom: 2px solid #1f2937;
        padding-bottom: 15px;
        margin-bottom: 20px;
    }

    .invoice-display .inv-header h2 {
        font-size: 1.5rem;
        margin: 0 0 10px 0;
        text-transform: uppercase;
        letter-spacing: 1px;
    }

    .invoice-display .inv-meta {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 15px;
        margin-bottom: 20px;
        font-size: 0.875rem;
    }

    .invoice-display .inv-meta-left,
    .invoice-display .inv-meta-right {
        line-height: 1.6;
    }

    .invoice-display .inv-meta-right {
        text-align: right;
    }

    .invoice-display .inv-badge {
        display: inline-block;
        background: #1f2937;
        color: white;
        padding: 4px 12px;
        font-size: 0.75rem;
        text-transform: uppercase;
    }

    .invoice-display table {
        width: 100%;
        border-collapse: collapse;
        margin-top: 15px;
        font-size: 0.875rem;
    }

    .invoice-display th,
    .invoice-display td {
        border: 1px solid #1f2937;
        padding: 8px 10px;
        text-align: left;
    }

    .invoice-display th {
        background: #f97316;
        color: white;
        font-weight: 600;
    }

    .invoice-display .profit-column {
        background: #0b2a4a;
        color: #fff;
    }

    .invoice-display .text-right {
        text-align: right;
    }

    .invoice-display .total-row {
        font-weight: 700;
        background: #f9fafb;
    }

    .invoice-display .notes {
        font-style: italic;
        color: #6b7280;
    }

    .invoice-display .footer-info {
        margin-top: 20px;
        padding-top: 15px;
        border-top: 1px solid #e5e7eb;
        font-size: 0.75rem;
        color: #6b7280;
    }

    @media print {
        .invoice-modal-header,
        .invoice-modal-footer {
            display: none;
        }
        .invoice-modal-content {
            box-shadow: none;
            margin: 0;
        }
    }

    /* Payment Modal Styles */
    .payment-modal {
        display: none;
        position: fixed;
        z-index: 9999;
        left: 0;
        top: 0;
        width: 100%;
        height: 100%;
        background-color: rgba(0, 0, 0, 0.6);
        overflow: auto;
    }

    .payment-modal-content {
        background-color: #fff;
        margin: 20px auto;
        width: 90%;
        max-width: 700px;
        border-radius: 8px;
        box-shadow: 0 4px 20px rgba(0, 0, 0, 0.3);
    }

    .payment-modal-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 15px 20px;
        background: linear-gradient(135deg, #10b981 0%, #059669 100%);
        color: white;
        border-radius: 8px 8px 0 0;
    }

    .payment-modal-header h3 {
        margin: 0;
        font-size: 1.25rem;
    }

    .payment-modal-close {
        background: none;
        border: none;
        color: white;
        font-size: 28px;
        cursor: pointer;
        line-height: 1;
    }

    .payment-modal-close:hover {
        color: #d1fae5;
    }

    .payment-modal-body {
        padding: 20px;
        max-height: 70vh;
        overflow-y: auto;
    }

    .payment-modal-footer {
        display: flex;
        justify-content: flex-end;
        gap: 10px;
        padding: 15px 20px;
        border-top: 1px solid #e5e7eb;
        background: #f9fafb;
        border-radius: 0 0 8px 8px;
    }

    .payment-display {
        font-family: 'Noto Sans', Arial, sans-serif;
        color: #1f2937;
    }

    .payment-display .receipt-header {
        text-align: center;
        border-bottom: 2px solid #10b981;
        padding-bottom: 15px;
        margin-bottom: 20px;
    }

    .payment-display .receipt-header h2 {
        font-size: 1.5rem;
        margin: 0;
        text-transform: uppercase;
        letter-spacing: 1px;
        color: #10b981;
    }

    .payment-display .receipt-meta {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 15px;
        margin-bottom: 20px;
        font-size: 0.875rem;
    }

    .payment-display .receipt-meta-left,
    .payment-display .receipt-meta-right {
        line-height: 1.6;
    }

    .payment-display .receipt-meta-right {
        text-align: right;
    }

    .payment-display .receipt-badge {
        display: inline-block;
        background: #10b981;
        color: white;
        padding: 4px 12px;
        font-size: 0.75rem;
        text-transform: uppercase;
        border-radius: 4px;
    }

    .payment-display .amount-box {
        background: linear-gradient(135deg, #10b981 0%, #059669 100%);
        color: white;
        padding: 20px;
        border-radius: 8px;
        text-align: center;
        margin: 20px 0;
    }

    .payment-display .amount-box .amount-label {
        font-size: 0.875rem;
        text-transform: uppercase;
        letter-spacing: 1px;
        margin-bottom: 5px;
    }

    .payment-display .amount-box .amount-value {
        font-size: 2rem;
        font-weight: 700;
    }

    .payment-display .payment-details {
        background: #f9fafb;
        padding: 15px;
        border-radius: 8px;
        margin-top: 20px;
    }

    .payment-display .payment-details-row {
        display: flex;
        justify-content: space-between;
        padding: 10px 0;
        border-bottom: 1px solid #e5e7eb;
    }

    .payment-display .payment-details-row:last-child {
        border-bottom: none;
    }

    .payment-display .payment-details-label {
        font-weight: 600;
        color: #4b5563;
    }

    .payment-display .payment-details-value {
        color: #1f2937;
    }

    .payment-display .footer-info {
        margin-top: 20px;
        padding-top: 15px;
        border-top: 1px solid #e5e7eb;
        font-size: 0.75rem;
        color: #6b7280;
        text-align: center;
    }

    @media print {
        .payment-modal-header,
        .payment-modal-footer {
            display: none;
        }
        .payment-modal-content {
            box-shadow: none;
            margin: 0;
        }
    }
</style>

<script>
    function openInvoiceModal(invoiceId) {
        const modal = document.getElementById('invoiceModal');
        const body = document.getElementById('invoiceModalBody');
        const printLink = document.getElementById('invoicePrintLink');
        document.querySelector('#invoiceModal .invoice-modal-header h3').textContent = 'Invoice Details';

        // Set print link
        printLink.href = '{{ url("billno/pdf/convert") }}?invoiceid=' + invoiceId;
        printLink.style.display = 'inline-flex';

        // Show modal with loading state
        body.innerHTML = '<div style="text-align:center;padding:40px;"><i class="fas fa-spinner fa-spin fa-2x"></i><p>Loading invoice...</p></div>';
        modal.style.display = 'block';

        // Fetch invoice data via JSON API
        fetch('{{ route("api.invoice.data") }}?invoiceid=' + invoiceId, {
            headers: {
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            }
        })
            .then(response => {
                if (!response.ok) {
                    throw new Error('HTTP ' + response.status);
                }
                const contentType = response.headers.get('content-type');
                if (!contentType || !contentType.includes('application/json')) {
                    return response.text().then(text => {
                        console.error('Non-JSON response:', text.substring(0, 200));
                        throw new Error('Expected JSON but received HTML');
                    });
                }
                return response.json();
            })
            .then(data => {
                if (data.error) {
                    throw new Error(data.error);
                }

                // Build invoice display with real data
                let invoiceHtml = '<div class="invoice-display">';

                // Invoice meta section with customer data
                invoiceHtml += '<div class="inv-meta">';
                invoiceHtml += '<div class="inv-meta-left">';
                invoiceHtml += '<strong>INVOICE NO: ' + (data.invoice_no || data.invoice_id) + '</strong><br>';
                if (data.customer.pan_no) invoiceHtml += 'PAN No. ' + data.customer.pan_no + '<br>';
                invoiceHtml += '<br>';
                invoiceHtml += '<strong>Name:</strong> ' + (data.customer.name || 'N/A') + '<br>';
                invoiceHtml += '<strong>Address:</strong> ' + (data.customer.address || 'N/A') + '<br>';
                if (data.customer.phoneno) invoiceHtml += '<strong>Contact:</strong> ' + data.customer.phoneno + '<br>';
                if (data.customer.email) invoiceHtml += '<strong>Email:</strong> ' + data.customer.email + '<br>';
                invoiceHtml += '<strong>Customer Id:</strong> ' + (data.customer.id || 'N/A') + '<br>';
                invoiceHtml += '</div>';
                invoiceHtml += '<div class="inv-meta-right">';
                invoiceHtml += '<span class="inv-badge">Invoice Type: ' + (data.type || 'credit') + '</span><br><br>';
                invoiceHtml += '<strong>Date:</strong> ' + data.date + '<br>';
                invoiceHtml += '<strong>Miti:</strong> ' + (data.nepali_date || '') + '<br>';
                invoiceHtml += '</div>';
                invoiceHtml += '</div>';

                // Items table
                invoiceHtml += '<table>';
                invoiceHtml += '<thead><tr>';
                invoiceHtml += '<th>#</th>';
                invoiceHtml += '<th>ITEM ID</th>';
                invoiceHtml += '<th>ITEM Name</th>';
                invoiceHtml += '<th>Quantity</th>';
                invoiceHtml += '<th>MRP</th>';
                invoiceHtml += '<th>Discount %</th>';
                invoiceHtml += '<th class="profit-column">Sold Price</th>';
                invoiceHtml += '<th>Amount</th>';
                invoiceHtml += '<th class="profit-column">Cost Price</th>';
                invoiceHtml += '<th class="profit-column">Net Profit</th>';
                invoiceHtml += '<th class="profit-column">Profit %</th>';
                invoiceHtml += '</tr></thead>';
                invoiceHtml += '<tbody>';

                // Process items
                let sn = 1;
                let totalQuantity = 0;
                data.items.forEach(item => {
                    totalQuantity += parseFloat(item.quantity || 0);
                    invoiceHtml += '<tr>';
                    invoiceHtml += '<td>' + sn + '</td>';
                    invoiceHtml += '<td>' + (item.item_id || '') + '</td>';
                    invoiceHtml += '<td>' + (item.item_name || '') + '</td>';
                    invoiceHtml += '<td>' + (item.quantity || '') + (item.unit ? ' ' + String(item.unit).toLowerCase() : '') + '</td>';
                    invoiceHtml += '<td>' + (item.mrp === null || item.mrp === undefined ? 'N/A' : formatNpr(item.mrp)) + '</td>';
                    invoiceHtml += '<td>' + (item.discount_percent === null || item.discount_percent === undefined ? 'N/A' : Number(item.discount_percent).toFixed(2) + '%') + '</td>';
                    invoiceHtml += '<td class="profit-column">' + formatNpr(item.price) + '</td>';
                    invoiceHtml += '<td>' + formatNpr(item.subtotal) + '</td>';
                    invoiceHtml += '<td class="profit-column">' + (item.cost_price === null || item.cost_price === undefined ? 'N/A' : formatNpr(item.cost_price)) + '</td>';
                    invoiceHtml += '<td class="profit-column">' + (item.net_profit === null || item.net_profit === undefined ? 'N/A' : formatNpr(item.net_profit)) + '</td>';
                    invoiceHtml += '<td class="profit-column">' + (item.profit_percent === null || item.profit_percent === undefined ? 'N/A' : Number(item.profit_percent).toFixed(2) + '%') + '</td>';
                    invoiceHtml += '</tr>';
                    sn++;
                });

                // Summary rows
                invoiceHtml += '<tr class="total-row">';
                invoiceHtml += '<td colspan="3" class="text-right"><strong>Total Quantity:</strong></td>';
                invoiceHtml += '<td><strong>' + (Number.isInteger(totalQuantity) ? totalQuantity : totalQuantity.toFixed(2)) + '</strong></td>';
                invoiceHtml += '<td colspan="7"></td>';
                invoiceHtml += '</tr>';

                invoiceHtml += '<tr class="total-row">';
                invoiceHtml += '<td colspan="9"></td>';
                invoiceHtml += '<td class="text-right"><strong>Sub-Total:</strong></td>';
                invoiceHtml += '<td><strong>' + parseFloat(data.subtotal || 0).toFixed(2) + '</strong></td>';
                invoiceHtml += '</tr>';

                invoiceHtml += '<tr class="total-row">';
                invoiceHtml += '<td colspan="9"></td>';
                invoiceHtml += '<td class="text-right"><strong>E-Discount:</strong></td>';
                invoiceHtml += '<td><strong>' + parseFloat(data.discount || 0).toFixed(2) + '</strong></td>';
                invoiceHtml += '</tr>';

                invoiceHtml += '<tr class="total-row">';
                invoiceHtml += '<td colspan="9" class="notes"><strong>Notes:</strong> ' + (data.notes || '') + '</td>';
                invoiceHtml += '<td class="text-right"><strong>Total Amount:</strong></td>';
                invoiceHtml += '<td><strong>' + parseFloat(data.total || 0).toFixed(2) + '</strong></td>';
                invoiceHtml += '</tr>';

                invoiceHtml += '</tbody></table>';

                const matchedLines = data.profit ? data.profit.matched_line_count : 0;
                const totalLines = data.profit ? data.profit.total_line_count : 0;
                invoiceHtml += '<div style="margin-top:16px;padding:14px 16px;background:#fff7ed;border:1px solid #fdba74;border-left:5px solid #f97316;border-radius:8px;display:flex;gap:28px;flex-wrap:wrap;">';
                invoiceHtml += '<div><strong>Total Net Profit:</strong> ' + (data.profit && data.profit.total_net_profit !== null ? formatNpr(data.profit.total_net_profit) : 'N/A') + '</div>';
                invoiceHtml += '<div><strong>Overall Profit %:</strong> ' + (data.profit && data.profit.overall_percent_on_cost !== null ? Number(data.profit.overall_percent_on_cost).toFixed(2) + '%' : 'N/A') + '</div>';
                invoiceHtml += '<div><strong>Included lines:</strong> ' + matchedLines + ' of ' + totalLines + '</div>';
                invoiceHtml += '</div>';

                // Footer
                invoiceHtml += '<div class="footer-info">';
                invoiceHtml += '<p># Goods once sold won\'t be returned</p>';
                invoiceHtml += '<p>Bill Created by: ' + (data.added_by || 'System') + '</p>';
                invoiceHtml += '<p>Printed Time: ' + new Date().toLocaleString() + '</p>';
                invoiceHtml += '</div>';

                invoiceHtml += '</div>';
                body.innerHTML = invoiceHtml;
            })
            .catch(error => {
                body.innerHTML = '<div style="text-align:center;padding:40px;color:#dc2626;">';
                body.innerHTML += '<i class="fas fa-exclamation-circle fa-2x"></i>';
                body.innerHTML += '<p>Error loading invoice: ' + error.message + '</p>';
                body.innerHTML += '</div>';
            });
    }

    function formatNpr(value) {
        return 'NPR ' + Number(value || 0).toFixed(2);
    }

    function closeInvoiceModal() {
        document.getElementById('invoiceModal').style.display = 'none';
    }

    function renderDocumentModal(data, options = {}) {
        const title = options.title || 'Invoice Details';
        const badge = options.badge || (data.type || 'invoice').toUpperCase();
        const emptyText = options.emptyText || 'No items found.';
        const deletedLine = data.deleted_at ? '<div><strong>Deleted At:</strong> ' + data.deleted_at + '</div>' : '';

        let html = '<div class="invoice-display">';
        html += '<div class="inv-meta">';
        html += '<div class="inv-meta-left">';
        html += '<div style="margin-bottom: 8px;"><strong>' + title.toUpperCase() + ': ' + (data.invoice_no || data.invoice_id || '-') + '</strong></div>';
        html += '<div><strong>Name:</strong> ' + (data.customer.name || 'N/A') + '</div>';
        html += '<div><strong>Address:</strong> ' + (data.customer.address || 'N/A') + '</div>';
        if (data.customer.phoneno) html += '<div><strong>Contact:</strong> ' + data.customer.phoneno + '</div>';
        html += '<div><strong>Customer Id:</strong> ' + (data.customer.id || 'N/A') + '</div>';
        html += '</div>';
        html += '<div class="inv-meta-right">';
        html += '<span class="inv-badge">' + badge + '</span>';
        html += '<div style="margin-top: 15px;">';
        html += '<div><strong>Date:</strong> ' + (data.date || '') + '</div>';
        html += '<div><strong>Miti:</strong> ' + (data.nepali_date || '') + '</div>';
        html += deletedLine;
        html += '</div></div></div>';
        html += '<table><thead><tr><th>#</th><th>Item</th><th>Qty</th><th>Unit</th><th>Price</th><th>Amount</th></tr></thead><tbody>';

        if (data.items && data.items.length) {
            data.items.forEach((item, i) => {
                html += '<tr><td>' + (i + 1) + '</td><td>' + (item.item_name || '') + '</td><td>' + (item.quantity || '') + '</td><td>' + (item.unit || '') + '</td><td>' + (item.price || '') + '</td><td>' + (item.subtotal || '') + '</td></tr>';
            });
        } else {
            html += '<tr><td colspan="6" style="text-align:center;">' + emptyText + '</td></tr>';
        }

        html += '<tr class="total-row"><td colspan="5" class="text-right"><strong>Sub-Total:</strong></td><td><strong>Rs ' + parseFloat(data.subtotal || 0).toFixed(2) + '</strong></td></tr>';
        html += '<tr class="total-row"><td colspan="5" class="text-right"><strong>Discount:</strong></td><td><strong>Rs ' + parseFloat(data.discount || 0).toFixed(2) + '</strong></td></tr>';
        html += '<tr class="total-row"><td colspan="5" class="text-right"><strong>Total:</strong></td><td><strong>Rs ' + parseFloat(data.total || 0).toFixed(2) + '</strong></td></tr>';
        if (data.notes) html += '<tr><td colspan="6"><strong>Notes:</strong> ' + data.notes + '</td></tr>';
        html += '</tbody></table>';
        html += '<div class="footer-info"><p>Created by: ' + (data.added_by || 'System') + '</p></div>';
        html += '</div>';

        return html;
    }

    function openCreditNoteModal(invoiceId) {
        const modal = document.getElementById('invoiceModal');
        const body = document.getElementById('invoiceModalBody');
        const printLink = document.getElementById('invoicePrintLink');
        document.querySelector('#invoiceModal .invoice-modal-header h3').textContent = 'Credit Note Details';
        printLink.href = '{{ route("creditnotesbillno.convert") }}?invoiceid=' + invoiceId;
        printLink.style.display = 'inline-flex';
        body.innerHTML = '<div style="text-align:center;padding:40px;"><i class="fas fa-spinner fa-spin fa-2x"></i><p>Loading credit note...</p></div>';
        modal.style.display = 'block';

        fetch('{{ route("api.creditnote.data") }}?invoiceid=' + invoiceId, {
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
        })
            .then(response => { if (!response.ok) throw new Error('HTTP ' + response.status); return response.json(); })
            .then(data => {
                if (data.error) throw new Error(data.error);
                body.innerHTML = renderDocumentModal(data, {
                    title: 'Credit Note',
                    badge: 'CREDIT NOTE / SALES RETURN',
                    emptyText: 'No credit note items found.'
                });
            })
            .catch(error => {
                body.innerHTML = '<div style="text-align:center;padding:40px;color:#dc2626;"><i class="fas fa-exclamation-circle fa-2x"></i><p>Error loading credit note: ' + error.message + '</p></div>';
            });
    }

    function openDeletedInvoiceModal(invoiceId) {
        const modal = document.getElementById('invoiceModal');
        const body = document.getElementById('invoiceModalBody');
        const printLink = document.getElementById('invoicePrintLink');
        document.querySelector('#invoiceModal .invoice-modal-header h3').textContent = 'Deleted Invoice Details';
        printLink.href = '{{ route("deletedinvoice.convert") }}?invoiceid=' + invoiceId;
        printLink.style.display = 'inline-flex';
        body.innerHTML = '<div style="text-align:center;padding:40px;"><i class="fas fa-spinner fa-spin fa-2x"></i><p>Loading deleted invoice...</p></div>';
        modal.style.display = 'block';

        fetch('{{ route("api.deletedinvoice.data") }}?invoiceid=' + invoiceId, {
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
        })
            .then(response => { if (!response.ok) throw new Error('HTTP ' + response.status); return response.json(); })
            .then(data => {
                if (data.error) throw new Error(data.error);
                body.innerHTML = renderDocumentModal(data, {
                    title: 'Deleted Invoice',
                    badge: 'DELETED ' + (data.type || 'INVOICE').toUpperCase(),
                    emptyText: 'No deleted invoice items found.'
                });
            })
            .catch(error => {
                body.innerHTML = '<div style="text-align:center;padding:40px;color:#dc2626;"><i class="fas fa-exclamation-circle fa-2x"></i><p>Error loading deleted invoice: ' + error.message + '</p></div>';
            });
    }

    // Close modal when clicking outside
    window.onclick = function(event) {
        const modal = document.getElementById('invoiceModal');
        if (event.target === modal) {
            closeInvoiceModal();
        }
    }

    // Close on Escape key
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            closeInvoiceModal();
            closePaymentModal();
        }
    });

    function openPaymentModal(paymentId) {
        const modal = document.getElementById('paymentModal');
        const body = document.getElementById('paymentModalBody');
        const printLink = document.getElementById('paymentPrintLink');

        // Set print link
        printLink.href = '{{ route("cashreceipt.convert") }}?receiptno=' + paymentId;

        // Show modal with loading state
        body.innerHTML = '<div style="text-align:center;padding:40px;"><i class="fas fa-spinner fa-spin fa-2x"></i><p>Loading payment...</p></div>';
        modal.style.display = 'block';

        // Fetch payment data via JSON API
        fetch('{{ route("api.payment.data") }}?paymentid=' + paymentId, {
            headers: {
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            }
        })
            .then(response => {
                if (!response.ok) {
                    throw new Error('HTTP ' + response.status);
                }
                const contentType = response.headers.get('content-type');
                if (!contentType || !contentType.includes('application/json')) {
                    return response.text().then(text => {
                        console.error('Non-JSON response:', text.substring(0, 200));
                        throw new Error('Expected JSON but received HTML');
                    });
                }
                return response.json();
            })
            .then(data => {
                if (data.error) {
                    throw new Error(data.error);
                }

                // Build payment display
                let paymentHtml = '<div class="payment-display">';

                // Receipt header
                paymentHtml += '<div class="receipt-header">';
                paymentHtml += '<h2>PAYMENT RECEIPT</h2>';
                paymentHtml += '</div>';

                // Receipt meta
                paymentHtml += '<div class="receipt-meta">';
                paymentHtml += '<div class="receipt-meta-left">';
                paymentHtml += '<strong>Receipt No:</strong> ' + data.receipt_no + '<br>';
                paymentHtml += '<strong>Customer:</strong> ' + (data.customer.name || 'N/A') + '<br>';
                paymentHtml += '<strong>Address:</strong> ' + (data.customer.address || 'N/A') + '<br>';
                if (data.customer.phoneno) paymentHtml += '<strong>Contact:</strong> ' + data.customer.phoneno + '<br>';
                paymentHtml += '</div>';
                paymentHtml += '<div class="receipt-meta-right">';
                paymentHtml += '<span class="receipt-badge">' + data.mode + '</span><br><br>';
                paymentHtml += '<strong>Date:</strong> ' + data.date + '<br>';
                paymentHtml += '<strong>Miti:</strong> ' + (data.nepali_date || '') + '<br>';
                paymentHtml += '</div>';
                paymentHtml += '</div>';

                // Amount box
                paymentHtml += '<div class="amount-box">';
                paymentHtml += '<div class="amount-label">Amount Received</div>';
                paymentHtml += '<div class="amount-value">Rs ' + parseFloat(data.amount || 0).toFixed(2) + '</div>';
                paymentHtml += '</div>';

                // Payment details
                paymentHtml += '<div class="payment-details">';

                paymentHtml += '<div class="payment-details-row">';
                paymentHtml += '<span class="payment-details-label">Payment Mode:</span>';
                paymentHtml += '<span class="payment-details-value">' + data.mode + '</span>';
                paymentHtml += '</div>';

                if (data.bank_deposit) {
                    paymentHtml += '<div class="payment-details-row">';
                    paymentHtml += '<span class="payment-details-label">Bank Deposit:</span>';
                    paymentHtml += '<span class="payment-details-value">' + data.bank_deposit + '</span>';
                    paymentHtml += '</div>';
                }

                if (data.counter_deposit) {
                    paymentHtml += '<div class="payment-details-row">';
                    paymentHtml += '<span class="payment-details-label">Counter Deposit:</span>';
                    paymentHtml += '<span class="payment-details-value">' + data.counter_deposit + '</span>';
                    paymentHtml += '</div>';
                }

                if (data.particulars && data.particulars !== data.mode) {
                    paymentHtml += '<div class="payment-details-row">';
                    paymentHtml += '<span class="payment-details-label">Particulars:</span>';
                    paymentHtml += '<span class="payment-details-value">' + data.particulars + '</span>';
                    paymentHtml += '</div>';
                }

                if (data.voucher_type && data.voucher_type !== data.mode) {
                    paymentHtml += '<div class="payment-details-row">';
                    paymentHtml += '<span class="payment-details-label">Voucher Type:</span>';
                    paymentHtml += '<span class="payment-details-value">' + data.voucher_type + '</span>';
                    paymentHtml += '</div>';
                }

                paymentHtml += '<div class="payment-details-row">';
                paymentHtml += '<span class="payment-details-label">Customer ID:</span>';
                paymentHtml += '<span class="payment-details-value">' + (data.customer.id || 'N/A') + '</span>';
                paymentHtml += '</div>';

                paymentHtml += '</div>';

                // Footer
                paymentHtml += '<div class="footer-info">';
                paymentHtml += '<p>Thank you for your payment!</p>';
                paymentHtml += '<p>Printed Time: ' + new Date().toLocaleString() + '</p>';
                paymentHtml += '</div>';

                paymentHtml += '</div>';
                body.innerHTML = paymentHtml;
            })
            .catch(error => {
                body.innerHTML = '<div style="text-align:center;padding:40px;color:#dc2626;">';
                body.innerHTML += '<i class="fas fa-exclamation-circle fa-2x"></i>';
                body.innerHTML += '<p>Error loading payment: ' + error.message + '</p>';
                body.innerHTML += '</div>';
            });
    }

    function closePaymentModal() {
        document.getElementById('paymentModal').style.display = 'none';
    }

    // Close payment modal when clicking outside
    window.addEventListener('click', function(event) {
        const paymentModal = document.getElementById('paymentModal');
        if (event.target === paymentModal) {
            closePaymentModal();
        }
    });
</script>

@section('content')
<div class="modern-dash">
    <!-- Header -->
    <div class="dash-hd">
        <h2>Dashboard Overview</h2>
        <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;justify-content:flex-end;">
            <span class="dt-badge">
                <i class="far fa-calendar"></i> {{ \App\Support\NepaliDate::adToBsString(now()->toDateString(), 'en') }}
            </span>
            @if (Auth::check() && Auth::user()->isAdmin())
                <form method="POST" action="{{ route('admin.fiscal-display-mode') }}" style="margin:0;">
                    @csrf
                    <input type="hidden" name="enabled" value="{{ \App\Support\FiscalNumber::isFiscalDisplayEnabled() ? '0' : '1' }}">
                    <button type="submit" class="btn {{ \App\Support\FiscalNumber::isFiscalDisplayEnabled() ? 'btn-warning' : 'btn-success' }}">
                        Users: {{ \App\Support\FiscalNumber::isFiscalDisplayEnabled() ? 'FISCAL (Turn OFF)' : 'ACTUAL (Turn ON)' }}
                    </button>
                </form>
            @endif
        </div>
    </div>

    <div class="business-pulse">
        <div class="pulse-card">
            <div class="pulse-title"><i class="fas fa-chart-line me-1"></i> Today at a glance</div>
            <div class="pulse-values">
                <div class="pulse-value"><small>Sales</small><strong>Rs {{ number_format($todayPulse['sales'], 2) }}</strong></div>
                <div class="pulse-value positive"><small>Cash collected</small><strong>Rs {{ number_format($todayPulse['collected'], 2) }}</strong></div>
                <div class="pulse-value negative"><small>Expenses</small><strong>Rs {{ number_format($todayPulse['expenses'], 2) }}</strong></div>
                <div class="pulse-value {{ $todayPulse['net_cash'] >= 0 ? 'positive' : 'negative' }}"><small>Net cash</small><strong>Rs {{ number_format($todayPulse['net_cash'], 2) }}</strong></div>
            </div>
            <div class="pulse-alerts">
                @if($stats['low_stock_items'] + $stats['out_of_stock_items'] > 0)<span class="pulse-alert danger">{{ $stats['low_stock_items'] + $stats['out_of_stock_items'] }} stock alert(s)</span>@endif
                @if($todayPulse['outstanding'] > 0)<span class="pulse-alert">Rs {{ number_format($todayPulse['outstanding'], 2) }} outstanding</span>@endif
                @if($todayPulse['bank_unmatched'] > 0)<span class="pulse-alert danger">{{ $todayPulse['bank_unmatched'] }} bank item(s) unmatched</span>@endif
                @if($stats['low_stock_items'] + $stats['out_of_stock_items'] === 0 && $todayPulse['outstanding'] <= 0 && $todayPulse['bank_unmatched'] === 0)<span class="pulse-alert">No urgent alerts</span>@endif
            </div>
        </div>
        <div class="quick-actions-card">
            <div class="quick-actions-title"><i class="fas fa-bolt me-1"></i> Quick actions</div>
            <div class="action-buttons">
                <a class="action-button" href="{{ route('itemsales.create') }}"><i class="fas fa-file-circle-plus"></i>New bill</a>
                <a class="action-button" href="{{ route('cpayments.create') }}"><i class="fas fa-hand-holding-dollar"></i>Receive payment</a>
                <a class="action-button" href="{{ route('expenses.create') }}"><i class="fas fa-receipt"></i>Add expense</a>
                <a class="action-button" href="{{ route('bank-reconciliation.index') }}"><i class="fas fa-building-columns"></i>Reconcile bank</a>
            </div>
        </div>
    </div>
    @if($chequesDueToday->isNotEmpty())
        <div class="alert alert-warning border-0 shadow-sm mt-3 d-flex align-items-start gap-3">
            <i class="fas fa-money-check-dollar fa-2x mt-1"></i>
            <div><strong>Cheque exchange reminder</strong><div>Today please go to the bank and exchange these customer cheque(s):</div><ul class="mb-0 mt-1">@foreach($chequesDueToday as $cheque)<li><strong>{{ $cheque->customer?->name ?? 'Unknown customer' }}</strong> — Rs {{ number_format((float)$cheque->credit, 2) }} — {{ $cheque->cheque_bank }} — Cheque No. {{ $cheque->cheque_no }}</li>@endforeach</ul></div>
        </div>
    @endif

    <!-- Stats Cards -->
    <div class="stat-grid">
        @php
            $cards = [
                [
                    'i' => 'fas fa-box',
                    'c' => 'orange',
                    'v' => number_format($stats['total_items']),
                    'l' => 'Total Items',
                    'd' => 'Inventory count',
                    'u' => true,
                ],
                [
                    'i' => 'fas fa-users',
                    'c' => 'teal',
                    'v' => number_format($stats['total_customers']),
                    'l' => 'Customers',
                    'd' => 'Active accounts',
                    'u' => true,
                ],
                [
                    'i' => 'fas fa-circle-dot',
                    'c' => 'green',
                    'v' => number_format($stats['online_users']),
                    'l' => 'Online Users',
                    'd' => 'Active in the last 5 minutes',
                    'u' => true,
                    'id' => 'onlineUsersCard',
                ],
                [
                    'i' => 'fas fa-building',
                    'c' => 'green',
                    'v' => number_format($stats['total_companies']),
                    'l' => 'Suppliers',
                    'd' => 'Partners',
                    'u' => true,
                ],
                [
                    'i' => 'fas fa-file-invoice',
                    'c' => 'amber',
                    'v' => number_format($stats['today_invoices']),
                    'l' => 'Invoices Today',
                    'd' => number_format($stats['month_invoices']) . ' this month',
                    'u' => true,
                ],
                [
                    'i' => 'fas fa-rotate-left',
                    'c' => 'rose',
                    'v' => number_format($stats['today_credit_notes']),
                    'l' => 'Credit Notes',
                    'd' => number_format($stats['month_credit_notes']) . ' this month',
                    'u' => false,
                ],
                [
                    'i' => 'fas fa-building-columns',
                    'c' => 'cyan',
                    'v' => 'Rs ' . number_format($stats['bank_balance'], 2),
                    'l' => 'Bank Balance',
                    'd' => 'Available funds',
                    'u' => true,
                ],
                [
                    'i' => 'fas fa-receipt',
                    'c' => 'violet',
                    'v' => 'Rs ' . number_format($stats['month_expenses'], 2),
                    'l' => 'Expenses',
                    'd' => 'This month',
                    'u' => false,
                ],
                [
                    'i' => 'fas fa-triangle-exclamation',
                    'c' => 'pink',
                    'v' => $stats['low_stock_items'] + $stats['out_of_stock_items'],
                    'l' => 'Stock Alerts',
                    'd' => $stats['out_of_stock_items'] . ' out of stock',
                    'u' => false,
                ],
            ];
        @endphp
        @foreach ($cards as $card)
            <div class="stat-card {{ ($card['id'] ?? '') === 'onlineUsersCard' ? 'online-users-card' : '' }}" @if(($card['id'] ?? '') === 'onlineUsersCard') id="onlineUsersCard" role="button" tabindex="0" @endif>
                <div class="stat-icon {{ $card['c'] }}">
                    <i class="{{ $card['i'] }}"></i>
                </div>
                <div>
                    <div class="stat-val">{{ $card['v'] }}</div>
                    <div class="stat-label">{{ $card['l'] }}</div>
                    <div class="stat-delta {{ $card['u'] ? 'up' : 'down' }}">{{ $card['d'] }}</div>
                </div>
            </div>
        @endforeach
    </div>

    <section class="stock-valuation" aria-labelledby="stockValuationTitle">
        <h3 id="stockValuationTitle" class="stock-valuation-title">Stock Valuation</h3>
        <div class="stock-valuation-grid">
            @foreach ([
                'durga_dinesh' => 'Durga & Dinesh Traders',
                'malika_nawadurga' => 'Malika & Nawadurga Traders',
            ] as $firmKey => $firmLabel)
                <div class="stock-valuation-firm">
                    <h4>{{ $firmLabel }}</h4>
                    <div class="stock-valuation-values">
                        <div class="stock-valuation-value">
                            <small>Actual Cost Inventory Value</small>
                            <strong>Rs {{ number_format($inventoryValueSummary[$firmKey]['actual'], 2) }}</strong>
                        </div>
                        <div class="stock-valuation-value">
                            <small>Combined Inventory Value</small>
                            <strong>Rs {{ number_format($inventoryValueSummary[$firmKey]['combined'], 2) }}</strong>
                        </div>
                        <div class="stock-valuation-value">
                            <small>Rate-Based Inventory Value</small>
                            <strong>Rs {{ number_format($inventoryValueSummary[$firmKey]['rate_based'], 2) }}</strong>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </section>

    <div id="onlineUsersPanel" class="online-users-panel" hidden>
        <div class="online-users-panel-head"><div><strong>Online Users</strong><small>Active within the last 5 minutes</small></div><button type="button" id="closeOnlineUsers">&times;</button></div>
        @forelse($onlineUsers as $onlineUser)
            <div class="online-user-row"><span class="online-dot"></span><div><strong>{{ $onlineUser->name ?: 'User' }}</strong><small>{{ $onlineUser->email }}</small><small>Last login: {{ $onlineUser->last_login_at?->format('Y-m-d h:i A') ?: 'Before tracking started' }} | Last activity: {{ $onlineUser->last_activity_at?->format('Y-m-d h:i A') ?: 'Before tracking started' }}<br>Last logout: {{ $onlineUser->last_logout_at?->format('Y-m-d h:i A') ?: 'No logout since last login' }}</small></div></div>
        @empty
            <div class="online-user-empty">No other users are currently active.</div>
        @endforelse
    </div>
    <style>.online-users-card{cursor:pointer}.online-users-card:hover{transform:translateY(-3px)}.online-users-panel{position:fixed;z-index:1050;top:110px;right:28px;width:360px;max-width:calc(100vw - 40px);background:#fff;border:1px solid #dbe5f2;border-radius:16px;box-shadow:0 18px 45px #173b7230;padding:18px}.online-users-panel-head{display:flex;justify-content:space-between;align-items:flex-start;border-bottom:1px solid #e7edf5;padding-bottom:12px;margin-bottom:6px}.online-users-panel-head small,.online-user-row small{display:block;color:#6a7d97;margin-top:3px}.online-users-panel-head button{border:0;background:#eef3f9;border-radius:8px;font-size:22px;line-height:1;width:30px;height:30px;color:#405675}.online-user-row{display:flex;gap:10px;align-items:center;padding:11px 2px;border-bottom:1px solid #eef2f7}.online-dot{width:10px;height:10px;border-radius:50%;background:#16a34a;box-shadow:0 0 0 4px #dcfce7}.online-user-empty{color:#6a7d97;padding:18px 0}</style>
    <script>document.addEventListener('DOMContentLoaded',function(){const card=document.getElementById('onlineUsersCard'),panel=document.getElementById('onlineUsersPanel'),close=document.getElementById('closeOnlineUsers');if(!card||!panel)return;const open=()=>panel.hidden=false;card.addEventListener('click',open);card.addEventListener('keydown',e=>{if(e.key==='Enter'||e.key===' ')open()});if(close)close.addEventListener('click',()=>panel.hidden=true);document.addEventListener('click',e=>{if(!panel.hidden&&!panel.contains(e.target)&&!card.contains(e.target))panel.hidden=true})});</script>

    <!-- All Admin Features -->
    <div class="card feature-launcher">
        <div class="feature-launcher-hd">
            <h5><i class="fas fa-th-large"></i> All Features</h5>
            <span>Quick access to every admin tool</span>
        </div>
        <div class="feature-groups">
            <div class="feature-group">
                <h6><i class="fas fa-file-invoice"></i> Sales</h6>
                <div class="feature-links">
                    <a class="feature-link" href="{{ route('itemsales.create') }}"><i class="fas fa-plus"></i>Add New Bill</a>
                    <a class="feature-link" href="{{ route('itemsales.index') }}"><i class="fas fa-list"></i>View Sales</a>
                    <a class="feature-link" href="{{ route('invoice.index') }}"><i class="fas fa-file-invoice"></i>View Invoices</a>
                    <a class="feature-link" href="{{ route('customer.billno') }}"><i class="fas fa-search"></i>Search Invoice</a>
                    <a class="feature-link" href="{{ route('deletedcustomer.deletebillno') }}"><i class="fas fa-trash"></i>Deleted Bills</a>
                </div>
            </div>

            <div class="feature-group">
                <h6><i class="fas fa-rotate-left"></i> Credit Notes</h6>
                <div class="feature-links">
                    <a class="feature-link" href="{{ route('creditnotes.create') }}"><i class="fas fa-plus"></i>Add Credit Note</a>
                    <a class="feature-link" href="{{ route('creditnotes.index') }}"><i class="fas fa-list"></i>View Credit Notes</a>
                    <a class="feature-link" href="{{ route('creditnotescustomer.billno') }}"><i class="fas fa-search"></i>Search Credit Note</a>
                    <a class="feature-link" href="{{ route('deletedcncustomer.deletebillno') }}"><i class="fas fa-trash"></i>Deleted Credit Notes</a>
                </div>
            </div>

            <div class="feature-group">
                <h6><i class="fas fa-route"></i> Track</h6>
                <div class="feature-links">
                    <a class="feature-link" href="{{ route('trackinvoice.index') }}"><i class="fas fa-file-invoice"></i>Track Invoice</a>
                    <a class="feature-link" href="{{ route('trackcreditnotes.index') }}"><i class="fas fa-rotate-left"></i>Track Credit Notes</a>
                    <a class="feature-link" href="{{ route('trackitemstable.index') }}"><i class="fas fa-box"></i>Track Items</a>
                    <a class="feature-link" href="{{ route('trackcustomerledger.index') }}"><i class="fas fa-users"></i>Track Customer Ledger</a>
                    <a class="feature-link" href="{{ route('Trackcompanyledger.index') }}"><i class="fas fa-building"></i>Track Company Ledger</a>
                </div>
            </div>

            <div class="feature-group">
                <h6><i class="fas fa-boxes-stacked"></i> Inventory</h6>
                <div class="feature-links">
                    <a class="feature-link" href="{{ route('items.create') }}"><i class="fas fa-plus"></i>Add Item</a>
                    <a class="feature-link" href="{{ route('items.index') }}"><i class="fas fa-list"></i>View Items</a>
                    <a class="feature-link" href="{{ route('stocks.index') }}"><i class="fas fa-boxes-stacked"></i>View Stock</a>
                    <a class="feature-link" href="{{ route('adminstocks.index') }}"><i class="fas fa-shield-halved"></i>Admin Stock</a>
                    <a class="feature-link" href="{{ route('pricelists.index') }}"><i class="fas fa-tags"></i>Price Lists</a>
                </div>
            </div>

            <div class="feature-group">
                <h6><i class="fas fa-users"></i> Customers & Payments</h6>
                <div class="feature-links">
                    <a class="feature-link" href="{{ route('customerinfos.create') }}"><i class="fas fa-plus"></i>Add Customer</a>
                    <a class="feature-link" href="{{ route('customerinfos.index') }}"><i class="fas fa-list"></i>View Customers</a>
                    <a class="feature-link" href="{{ route('cpayments.create') }}"><i class="fas fa-money-bill"></i>Add Payment</a>
                    <a class="feature-link" href="{{ route('cpayments.index') }}"><i class="fas fa-receipt"></i>Payment History</a>
                    <a class="feature-link" href="{{ route('clhs.returnchoosendatehistroy') }}"><i class="fas fa-book"></i>Customer Ledger</a>
                    <a class="feature-link" href="{{ route('cashreceipt.search') }}"><i class="fas fa-receipt"></i>Cash Receipts</a>
                </div>
            </div>

            <div class="feature-group">
                <h6><i class="fas fa-building"></i> Companies & Purchases</h6>
                <div class="feature-links">
                    <a class="feature-link" href="{{ route('companys.create') }}"><i class="fas fa-plus"></i>Add Company</a>
                    <a class="feature-link" href="{{ route('companys.index') }}"><i class="fas fa-list"></i>View Companies</a>
                    <a class="feature-link" href="{{ route('purorder.create') }}"><i class="fas fa-plus"></i>Add Purchase Order</a>
                    <a class="feature-link" href="{{ route('purorder.index') }}"><i class="fas fa-list"></i>View Purchase Orders</a>
                    <a class="feature-link" href="{{ route('companybillentry.create') }}"><i class="fas fa-file-invoice"></i>Add Company Bill</a>
                    <a class="feature-link" href="{{ route('companybillentry.index') }}"><i class="fas fa-list"></i>Company Bills</a>
                </div>
            </div>

            <div class="feature-group">
                <h6><i class="fas fa-chart-line"></i> Finance & Reports</h6>
                <div class="feature-links">
                    <a class="feature-link" href="{{ route('daybooks.create') }}"><i class="fas fa-plus"></i>Add Daybook Entry</a>
                    <a class="feature-link" href="{{ route('daybooks.index') }}"><i class="fas fa-book"></i>View Daybook</a>
                    <a class="feature-link" href="{{ route('banks.index') }}"><i class="fas fa-building-columns"></i>Bank Deposits</a>
                    <a class="feature-link" href="{{ route('expenses.index') }}"><i class="fas fa-receipt"></i>Expenses</a>
                    <a class="feature-link" href="{{ route('profit') }}"><i class="fas fa-chart-line"></i>Calculate Profit</a>
                    <a class="feature-link" href="{{ route('totalsales.index') }}"><i class="fas fa-chart-bar"></i>Total Sales</a>
                </div>
            </div>

            <div class="feature-group">
                <h6><i class="fas fa-user-shield"></i> Administration</h6>
                <div class="feature-links">
                    <a class="feature-link" href="{{ route('employees.index') }}"><i class="fas fa-users"></i>Employees</a>
                    <a class="feature-link" href="{{ route('smarttools.index') }}"><i class="fas fa-wand-magic-sparkles"></i>Smart Tools</a>
                    <a class="feature-link" href="{{ route('change-password') }}"><i class="fas fa-key"></i>Change Password</a>
                </div>
            </div>
        </div>
    </div>

    <!-- Charts Row -->
    <div class="charts-row">
        <div class="card">
            <div class="card-hd">
                <h5>Sales Trend (30 Days)</h5>
                <span class="badge badge-primary">Rs {{ number_format(array_sum($dailySales['data']), 2) }} total</span>
            </div>
            <div class="card-bd">
                <div class="chart-container">
                    <canvas id="salesChart"></canvas>
                </div>
            </div>
        </div>
        <div class="card">
            <div class="card-hd">
                <h5>Sales by Payment Mode</h5>
            </div>
            <div class="card-bd">
                <div class="chart-container">
                    <canvas id="paymentChart"></canvas>
                </div>
            </div>
        </div>
    </div>

    <!-- Tables Row -->
    @php
        $canDeleteRecentInvoices = Auth::check() && Auth::user()->email === 'dineshtkp14@gmail.com';
    @endphp
    <div class="tables-row">
        <div class="card">
            <div class="card-hd" style="flex-wrap: wrap; gap: 10px;">
                <h5>Recent Invoices</h5>
                <div style="display: flex; gap: 10px;">
                    <a href="{{ route('itemsales.index') }}" class="view-all">View all</a>
                    <a href="{{ route('invoice.print.all.today') }}" target="_blank" class="btn-print-all">
                        <i class="fas fa-print"></i> Print Today
                    </a>
                </div>
            </div>
            <div class="card-bd">
                <div class="recent-table-scroll">
                <table class="table-modern">
                    <thead>
                        <tr>
                            <th>Invoice</th>
                            <th>Customer</th>
                            <th>Amount</th>
                            <th>Status</th>
                            @if ($canDeleteRecentInvoices)
                                <th>Action</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($recentInvoices as $inv)
                            <tr class="{{ !empty($inv['is_today']) ? 'today-row' : '' }}">
                                <td>
                                    <a href="#" class="invoice-link" onclick="openInvoiceModal({{ $inv['invoice_id'] }}); return false;">
                                        <strong>{{ $inv['id'] }}</strong>
                                    </a><br>
                                    <small style="color:#9ca3af">{{ $inv['date'] }}</small>
                                    <small class="activity-by">Created by: {{ $inv['created_by'] }}</small>
                                </td>
                                <td>{{ $inv['customer'] }}</td>
                                <td>Rs {{ number_format($inv['amount'], 2) }}</td>
                                <td>
                                    <span
                                        class="badge {{ $inv['status'] == 'paid' ? 'badge-success' : 'badge-warning' }}">
                                        <span class="status-dot {{ $inv['status'] }}"></span>
                                        {{ ucfirst($inv['status']) }}
                                    </span>
                                </td>
                                @if ($canDeleteRecentInvoices)
                                    <td>
                                        <a href="{{ route('invoice.edit', ['invoice' => $inv['invoice_id'], 'redirect_to' => 'modern.dashboard']) }}" class="btn-edit-invoice">
                                            <i class="fas fa-pen"></i>
                                            Edit
                                        </a>
                                        <form action="{{ route('customer.deletebillno') }}" method="POST" class="delete-invoice-form" data-delete-record="invoice {{ $inv['id'] }}">
                                            @csrf
                                            @method('DELETE')
                                            <input type="hidden" name="invoiceid" value="{{ $inv['invoice_id'] }}">
                                            <input type="hidden" name="redirect_to" value="modern.dashboard">
                                            <button type="submit" class="btn-delete-invoice">
                                                <i class="fas fa-trash-alt"></i>
                                                Delete
                                            </button>
                                        </form>
                                    </td>
                                @endif
                            </tr>
                        @endforeach
                    </tbody>
                </table>
                </div>
            </div>
        </div>
        <div class="card">
            <div class="card-hd" style="flex-wrap: wrap; gap: 10px;">
                <h5>Recent Payments</h5>
                <div style="display: flex; gap: 10px;">
                    <a href="{{ route('cpayments.index') }}" class="view-all">View all</a>
                    <a href="{{ route('payment.print.all.today') }}" target="_blank" class="btn-print-all">
                        <i class="fas fa-print"></i> Print Today
                    </a>
                </div>
            </div>
            <div class="card-bd">
                <div class="recent-table-scroll">
                <table class="table-modern">
                    <thead>
                        <tr>
                            <th>Receipt</th>
                            <th>Customer</th>
                            <th>Mode</th>
                            <th>Amount</th>
                            @if ($canDeleteRecentInvoices)
                                <th>Action</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($recentPayments as $pay)
                            <tr class="{{ !empty($pay['is_today']) ? 'today-row' : '' }}">
                                <td>
                                    <a href="#" class="receipt-link" onclick="openPaymentModal({{ $pay['payment_id'] }}); return false;">
                                        <strong>{{ $pay['receipt'] }}</strong>
                                    </a><br>
                                    <small style="color:#9ca3af">{{ $pay['date'] }}</small>
                                    <small class="activity-by">Created by: {{ $pay['created_by'] }}</small>
                                </td>
                                <td>{{ $pay['customer'] }}</td>
                                <td>
                                    @php
                                        $modeKey = strtolower($pay['mode']);
                                        $modeClass = match(true) {
                                            str_contains($modeKey, 'cash') => 'badge-cash',
                                            str_contains($modeKey, 'bank') => 'badge-bank',
                                            str_contains($modeKey, 'fonepay') => 'badge-fonepay',
                                            str_contains($modeKey, 'counter') => 'badge-counter',
                                            default => 'badge-default',
                                        };
                                    @endphp
                                    <span class="badge-mode {{ $modeClass }}">{{ $pay['mode'] }}</span>
                                </td>
                                <td>Rs {{ number_format($pay['amount'], 2) }}</td>
                                @if ($canDeleteRecentInvoices)
                                    <td>
                                        <a href="{{ route('cpayments.edit', ['cpayments' => $pay['payment_id'], 'redirect_to' => 'modern.dashboard']) }}" class="btn-edit-invoice">
                                            <i class="fas fa-pen"></i>
                                            Edit
                                        </a>
                                        <form action="{{ route('cpayments.destroy', $pay['payment_id']) }}" method="POST" class="delete-invoice-form" data-delete-record="payment {{ $pay['receipt'] }}">
                                            @csrf
                                            @method('DELETE')
                                            <input type="hidden" name="redirect_to" value="modern.dashboard">
                                            <button type="submit" class="btn-delete-invoice">
                                                <i class="fas fa-trash-alt"></i>
                                                Delete
                                            </button>
                                        </form>
                                    </td>
                                @endif
                            </tr>
                        @endforeach
                    </tbody>
                </table>
                </div>
            </div>
        </div>
    </div>

    <div class="tables-row">
        <div class="card">
            <div class="card-hd" style="flex-wrap: wrap; gap: 10px;">
                <h5>Recent Credit Notes</h5>
                <a href="{{ route('creditnotescustomeronlyview.billno') }}" class="view-all">Search credit note</a>
            </div>
            <div class="card-bd">
                <div class="recent-table-scroll">
                <table class="table-modern">
                    <thead>
                        <tr>
                            <th>Credit Note</th>
                            <th>Customer</th>
                            <th>Amount</th>
                            <th>Type</th>
                            @if ($canDeleteRecentInvoices)
                                <th>Action</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($recentCreditNotes as $note)
                            <tr class="{{ !empty($note['is_today']) ? 'today-row' : '' }}">
                                <td>
                                    <a href="#" class="invoice-link" onclick="openCreditNoteModal({{ $note['credit_note_id'] }}); return false;">
                                        <strong>{{ $note['id'] }}</strong>
                                    </a><br>
                                    <small style="color:#9ca3af">{{ $note['date'] }}</small>
                                    <small class="activity-by">Created by: {{ $note['created_by'] }}</small>
                                </td>
                                <td>{{ $note['customer'] }}</td>
                                <td>Rs {{ number_format($note['amount'], 2) }}</td>
                                <td><span class="badge badge-primary">Credit Note</span></td>
                                @if ($canDeleteRecentInvoices)
                                    <td>
                                        <a href="{{ route('cninvoice.edit', ['cninvoice' => $note['credit_note_id'], 'redirect_to' => 'modern.dashboard']) }}" class="btn-edit-invoice">
                                            <i class="fas fa-pen"></i>
                                            Edit
                                        </a>
                                        <form action="{{ route('creditnotescustomers.deletebillno') }}" method="POST" class="delete-invoice-form" data-delete-record="credit note {{ $note['id'] }}">
                                            @csrf
                                            @method('DELETE')
                                            <input type="hidden" name="invoiceid" value="{{ $note['credit_note_id'] }}">
                                            <input type="hidden" name="redirect_to" value="modern.dashboard">
                                            <button type="submit" class="btn-delete-invoice">
                                                <i class="fas fa-trash-alt"></i>
                                                Delete
                                            </button>
                                        </form>
                                    </td>
                                @endif
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ $canDeleteRecentInvoices ? 5 : 4 }}" style="text-align:center;color:#9ca3af;">No credit notes found</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-hd" style="flex-wrap: wrap; gap: 10px;">
                <h5>Recent Deleted Invoices</h5>
                <a href="{{ route('deleted.invoice') }}" class="view-all">View all</a>
            </div>
            <div class="card-bd">
                <div class="recent-table-scroll">
                <table class="table-modern">
                    <thead>
                        <tr>
                            <th>Invoice</th>
                            <th>Customer</th>
                            <th>Amount</th>
                            <th>Deleted</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($recentDeletedInvoices as $deleted)
                            <tr class="{{ !empty($deleted['is_today']) ? 'today-row' : '' }}">
                                <td>
                                    <a href="#" class="invoice-link" onclick="openDeletedInvoiceModal({{ $deleted['invoice_id'] }}); return false;">
                                        <strong>{{ $deleted['id'] }}</strong>
                                    </a><br>
                                    <small style="color:#9ca3af">{{ $deleted['date'] }} | {{ $deleted['type'] }}</small>
                                    <small class="activity-by">Deleted by: {{ $deleted['deleted_by'] }}</small>
                                </td>
                                <td>{{ $deleted['customer'] }}</td>
                                <td>Rs {{ number_format($deleted['amount'], 2) }}</td>
                                <td><span class="badge badge-danger">{{ $deleted['deleted_at'] }}</span></td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" style="text-align:center;color:#9ca3af;">No deleted invoices found</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Alerts & Top Items Row -->
    <div class="alerts-row">
        <div class="card">
            <div class="card-hd">
                <h5>Low Stock Alerts</h5>
                <span class="badge badge-danger">Action needed</span>
            </div>
            <div class="card-bd">
                <table class="table-modern">
                    <thead>
                        <tr>
                            <th>Item</th>
                            <th>Company</th>
                            <th>Stock</th>
                            <th>Threshold</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($lowStockAlerts as $alert)
                            <tr>
                                <td>{{ $alert['item'] }}</td>
                                <td>{{ $alert['company'] }}</td>
                                <td><strong style="color:#ef4444">{{ $alert['current'] }}</strong></td>
                                <td>{{ $alert['threshold'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
        <div class="card">
            <div class="card-hd">
                <h5>Top Selling Items</h5>
            </div>
            <div class="card-bd">
                <div class="chart-container">
                    <canvas id="topItemsChart"></canvas>
                </div>
            </div>
        </div>
    </div>

    <div class="card" style="margin-top:1.5rem">
        <div class="card-hd" style="flex-wrap: wrap; gap: 10px;">
            <h5>Top 100 Most Sold Items</h5>
            <a href="{{ route('itemsales.index') }}" class="view-all">View sales items</a>
        </div>
        <div class="card-bd">
            <div class="top-selling-scroll">
                <table class="table-modern">
                    <thead>
                        <tr>
                            <th>Rank</th>
                            <th>Item</th>
                            <th>Total Qty</th>
                            <th>Total Sales</th>
                            <th>Invoices</th>
                            <th>Last Sale</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($topSellingItems as $saleItem)
                            <tr>
                                <td><span class="rank-badge">{{ $loop->iteration }}</span></td>
                                <td>
                                    <strong>{{ $saleItem['item_name'] }}</strong>
                                    @if (!empty($saleItem['item_id']))
                                        <br><small style="color:#9ca3af">Item #{{ $saleItem['item_id'] }}</small>
                                    @endif
                                </td>
                                <td>{{ number_format($saleItem['total_qty'], 2) }}</td>
                                <td>Rs {{ number_format($saleItem['total_amount'], 2) }}</td>
                                <td>{{ number_format($saleItem['invoice_count']) }}</td>
                                <td>{{ $saleItem['last_sale_date'] }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" style="text-align:center;color:#9ca3af;">No sales items found</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Stock Status -->
    <div class="card" style="margin-top:1rem">
        <div class="card-hd">
            <h5>Stock Status Distribution</h5>
        </div>
        <div class="card-bd">
            <div class="chart-container">
                <canvas id="stockChart"></canvas>
            </div>
        </div>
    </div>
</div>

<!-- Chart.js -->
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
    // Warm color palette
    const colors = {
        primary: '#f97316',
        primaryLight: 'rgba(249, 115, 22, 0.1)',
        secondary: '#14b8a6',
        success: '#22c55e',
        warning: '#f59e0b',
        danger: '#ef4444',
        gray: '#9ca3af'
    };

    // Sales Trend Chart
    const salesCtx = document.getElementById('salesChart').getContext('2d');
    new Chart(salesCtx, {
        type: 'line',
        data: {
            labels: {!! json_encode($dailySales['labels']) !!},
            datasets: [{
                label: 'Daily Sales',
                data: {!! json_encode($dailySales['data']) !!},
                borderColor: colors.primary,
                backgroundColor: colors.primaryLight,
                borderWidth: 2,
                fill: true,
                tension: 0.4,
                pointRadius: 3,
                pointBackgroundColor: colors.primary,
                pointBorderColor: '#fff',
                pointBorderWidth: 2
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    display: false
                },
                tooltip: {
                    callbacks: {
                        label: function(context) {
                            return 'Rs ' + context.parsed.y.toLocaleString();
                        }
                    }
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        callback: function(value) {
                            return 'Rs ' + (value >= 1000 ? (value / 1000).toFixed(0) + 'k' : value);
                        },
                        color: '#6b7280'
                    },
                    grid: {
                        color: '#f3f4f6'
                    }
                },
                x: {
                    ticks: {
                        color: '#6b7280',
                        font: {
                            size: 11
                        }
                    },
                    grid: {
                        display: false
                    }
                }
            }
        }
    });

    // Payment Mode Chart
    const payCtx = document.getElementById('paymentChart').getContext('2d');
    new Chart(payCtx, {
        type: 'doughnut',
        data: {
            labels: {!! json_encode($paymentModes['labels']) !!},
            datasets: [{
                data: {!! json_encode($paymentModes['data']) !!},
                backgroundColor: [colors.success, colors.warning, colors.secondary],
                borderWidth: 0,
                hoverOffset: 4
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            cutout: '65%',
            plugins: {
                legend: {
                    position: 'bottom',
                    labels: {
                        usePointStyle: true,
                        padding: 15,
                        color: '#4b5563'
                    }
                }
            }
        }
    });

    // Top Items Chart
    const topCtx = document.getElementById('topItemsChart').getContext('2d');
    new Chart(topCtx, {
        type: 'bar',
        data: {
            labels: {!! json_encode($topItems['labels']) !!},
            datasets: [{
                label: 'Units Sold',
                data: {!! json_encode($topItems['data']) !!},
                backgroundColor: colors.secondary,
                borderRadius: 4,
                borderSkipped: false
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            indexAxis: 'y',
            plugins: {
                legend: {
                    display: false
                },
                tooltip: {
                    callbacks: {
                        label: function(context) {
                            return context.parsed.x + ' units';
                        }
                    }
                }
            },
            scales: {
                x: {
                    beginAtZero: true,
                    ticks: {
                        color: '#6b7280'
                    },
                    grid: {
                        color: '#f3f4f6'
                    }
                },
                y: {
                    ticks: {
                        color: '#4b5563'
                    },
                    grid: {
                        display: false
                    }
                }
            }
        }
    });

    // Stock Status Chart
    const stockCtx = document.getElementById('stockChart').getContext('2d');
    new Chart(stockCtx, {
        type: 'bar',
        data: {
            labels: {!! json_encode($stockStatus['labels']) !!},
            datasets: [{
                label: 'Items',
                data: {!! json_encode($stockStatus['data']) !!},
                backgroundColor: [colors.success, colors.warning, colors.danger],
                borderRadius: 4,
                borderSkipped: false
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    display: false
                },
                tooltip: {
                    callbacks: {
                        label: function(context) {
                            return context.parsed.y + ' items';
                        }
                    }
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        color: '#6b7280'
                    },
                    grid: {
                        color: '#f3f4f6'
                    }
                },
                x: {
                    ticks: {
                        color: '#4b5563'
                    },
                    grid: {
                        display: false
                    }
                }
            }
        }
    });
</script>

<style>
    .financial-delete-modal{align-items:center;background:rgba(15,23,42,.62);display:flex;inset:0;justify-content:center;padding:20px;position:fixed;z-index:100000}
    .financial-delete-modal[hidden]{display:none}
    .financial-delete-dialog{background:#fff;border-radius:14px;box-shadow:0 20px 55px rgba(15,23,42,.3);max-width:460px;padding:26px;width:100%}
    .financial-delete-dialog h3{color:#172554;font-size:21px;margin:0 0 10px}
    .financial-delete-dialog p{color:#475569;font-size:15px;line-height:1.45;margin:0 0 22px}
    .financial-delete-actions{display:flex;gap:10px;justify-content:flex-end}
    .financial-delete-actions button{border:0;border-radius:8px;font-weight:800;min-width:88px;padding:10px 16px}
    .financial-delete-cancel{background:#e2e8f0;color:#334155}
    .financial-delete-confirm{background:#dc2626;color:#fff}
</style>
<div class="financial-delete-modal" id="financialDeleteModal" hidden role="dialog" aria-modal="true" aria-labelledby="financialDeleteTitle">
    <div class="financial-delete-dialog">
        <h3 id="financialDeleteTitle">Confirm deletion</h3>
        <p id="financialDeleteMessage"></p>
        <div class="financial-delete-actions">
            <button type="button" class="financial-delete-cancel" id="financialDeleteCancel">Cancel</button>
            <button type="button" class="financial-delete-confirm" id="financialDeleteConfirm">OK</button>
        </div>
    </div>
</div>
<script>
(function () {
    const modal = document.getElementById('financialDeleteModal');
    const message = document.getElementById('financialDeleteMessage');
    const cancel = document.getElementById('financialDeleteCancel');
    const confirmButton = document.getElementById('financialDeleteConfirm');
    if (!modal || !message || !cancel || !confirmButton) return;

    let pendingForm = null;
    let finalStep = false;

    function closeDeleteDialog() {
        pendingForm = null;
        finalStep = false;
        modal.hidden = true;
    }

    function openDeleteDialog(form) {
        pendingForm = form;
        finalStep = false;
        message.textContent = 'Are you sure you want to delete this record?';
        confirmButton.textContent = 'OK';
        modal.hidden = false;
        window.setTimeout(() => cancel.focus(), 0);
    }

    document.addEventListener('submit', function (event) {
        const form = event.target.closest('.delete-invoice-form');
        if (!form || form.dataset.confirmed === '1') return;
        event.preventDefault();
        openDeleteDialog(form);
    });

    cancel.addEventListener('click', closeDeleteDialog);
    modal.addEventListener('click', function (event) {
        if (event.target === modal) closeDeleteDialog();
    });
    confirmButton.addEventListener('click', function () {
        if (!pendingForm) return closeDeleteDialog();
        if (!finalStep) {
            finalStep = true;
            message.textContent = 'Final confirmation: Are you sure you want to permanently delete this record?';
            confirmButton.textContent = 'OK';
            window.setTimeout(() => cancel.focus(), 0);
            return;
        }
        const form = pendingForm;
        form.dataset.confirmed = '1';
        closeDeleteDialog();
        form.submit();
    });

    document.addEventListener('keydown', function (event) {
        if (!modal.hidden && event.key === 'Escape') {
            event.preventDefault();
            closeDeleteDialog();
        }
    });
})();
</script>

@endsection
