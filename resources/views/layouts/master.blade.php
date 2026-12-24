<!DOCTYPE html>
<html lang="en">

<head>
    <title>WT</title>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="csrf-token" content="{{ csrf_token() }}" />
    <script>
        BASE_URL = "<?php echo url(''); ?>";
    </script>

    @php
        // Absolute filesystem paths for Dompdf to embed fonts (REGULAR ONLY)
        $nepR = str_replace('\\', '/', public_path('fonts/Hind-Regular.ttf')); // Nepali
        $engR = str_replace('\\', '/', public_path('fonts/NotoSans_Condensed-Regular.ttf')); // English
    @endphp


    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="shortcut icon" href="{{ asset('assets/images/favicon_white.png') }}" type="image/x-icon">
    <link href="{{ asset('assets/css/app.css') }}" rel="stylesheet">
    <link href="{{ asset('assets/css/modern-sidebar.css') }}" rel="stylesheet">
    <link href="{{ asset('assets/css/modern-stock.css') }}" rel="stylesheet">
    @yield('page-css')

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.3.0/css/all.min.css"
        integrity="sha512-SzlrxWUlpfuzQ+pcUCosxcglQRNAq/DZjVsC0lE40xsADsfeQoEypE+enwcOiGjk/bSuGGKHEyjSoQ1zVisanQ=="
        crossorigin="anonymous" referrerpolicy="no-referrer" />
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/css/bootstrap.min.css" rel="stylesheet"
        integrity="sha384-rbsA2VBKQhggwzxH7pPCaAqO46MgnOM80zW1RWuH61DGLwZJEdK2Kadq2F9CUG65" crossorigin="anonymous">
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/js/bootstrap.bundle.min.js"
        integrity="sha384-kenU1KFdBIe4zVF0s0G1M5b4hcpxyD9F7jL+jjXkk+Q2h455rYXK/7HAuoJl+0I4" crossorigin="anonymous">
    </script>
    <script src="https://cdn.jsdelivr.net/npm/number-to-words"></script>
    <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.6.3/jquery.min.js"></script>


    {{-- //forhtmltabletoexport --}}
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/1.5.3/jspdf.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf-autotable/3.5.6/jspdf.plugin.autotable.min.js"></script>


    {{-- forselectsearch --}}
    {{-- <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-beta.1/dist/css/select2.min.css" rel="stylesheet" /> --}}
    <!-- jQuery -->

    <!-- Select2 JS -->
    {{-- <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-beta.1/dist/js/select2.min.js"></script> --}}
    <script src="{{ asset('assets/js/common.js') }}"></script>
    <script src="{{ asset('assets/js/nepali-date-converter.umd.js') }}"></script>

    {{-- //nepalifontfor pdf pages --}}
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Noto+Sans+Devanagari:wght@100..900&display=swap"
        rel="stylesheet">

    <link rel="canonical" href="https://getbootstrap.com/docs/5.2/examples/sidebars/">
    <style>
        @font-face {
            font-family: 'HindDevanagari';
            src: url('file://{{ $nepR }}') format('truetype');
            font-weight: normal;
            font-style: normal;
        }

        @font-face {
            font-family: 'NotoSansEnglish';
            src: url('file://{{ $engR }}') format('truetype');
            font-weight: normal;
            font-style: normal;
        }

        html body {
            font-family: 'NotoSansEnglish', 'HindDevanagari', sans-serif;
            font-size: 18px;
            line-height: 1.12;
        }

        .nep,
        .label-nep {
            font-family: 'HindDevanagari', sans-serif;
            line-height: 1.14;
        }

        .label-nep {
            padding-left: 3px;
        }

        /* avoids matra clipping */

        .main-content .card {
            border: 0;
            border-radius: 8px;
            box-shadow: 0 10px 28px rgba(15, 23, 42, .08);
            overflow: hidden;
        }

        .main-content .card-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 14px;
            flex-wrap: wrap;
            padding: 16px 18px;
            background: #ffffff;
            border-bottom: 1px solid #e2e8f0;
            color: #172033;
            font-weight: 800;
        }

        .main-content .card-header .form-control,
        .main-content .card-header .form-select {
            height: 46px;
            border: 1px solid #cbd5e1 !important;
            border-radius: 8px;
            box-shadow: none;
            font-size: 16px;
        }

        .main-content .card-header .form-control:focus,
        .main-content .card-header .form-select:focus {
            border-color: #2563eb !important;
            box-shadow: 0 0 0 3px rgba(37, 99, 235, .14);
        }

        .main-content .card-body {
            overflow-x: auto;
            padding: 18px;
            background: #ffffff;
        }

        .main-content table {
            width: 100%;
            min-width: 900px;
            margin-bottom: 0;
            border-collapse: separate;
            border-spacing: 0;
            color: #111827;
            background: #ffffff;
            table-layout: auto;
        }

        .main-content table thead th,
        .main-content table.table thead th {
            position: sticky;
            top: 0;
            z-index: 2;
            padding: 14px 13px;
            border: 1px solid #2637a3;
            background: #3348d4;
            color: #ffffff;
            font-size: 14px;
            font-weight: 900;
            letter-spacing: 0;
            line-height: 1.15;
            text-align: left;
            text-transform: uppercase;
            vertical-align: middle;
            white-space: nowrap;
        }

        .main-content table tbody td,
        .main-content table.table tbody td {
            padding: 13px;
            border-right: 1px solid #d5deea;
            border-bottom: 1px solid #d5deea;
            color: #0f172a;
            font-size: 16px;
            font-weight: 700;
            line-height: 1.2;
            vertical-align: top;
            overflow-wrap: anywhere;
        }

        .main-content table tbody td:first-child,
        .main-content table.table tbody td:first-child {
            border-left: 1px solid #d5deea;
        }

        .main-content table tbody tr:nth-child(even) td,
        .main-content table.table tbody tr:nth-child(even) td {
            background: #f8fafc;
        }

        .main-content table tbody tr:hover td,
        .main-content table.table tbody tr:hover td {
            background: #eef6ff;
        }

        .main-content table tbody tr[style*="background:red"] td {
            background: #dc2626 !important;
            color: #ffffff !important;
        }

        .main-content table .btn,
        .main-content table.table .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-height: 34px;
            margin: 2px;
            padding: 7px 12px;
            border-radius: 8px;
            font-size: 13px;
            font-weight: 900;
            line-height: 1;
            text-transform: uppercase;
            white-space: nowrap;
        }

        .main-content .card-footer {
            padding: 12px 18px;
            background: #ffffff;
            border-top: 1px solid #e2e8f0;
            color: #64748b;
            font-weight: 800;
        }

        @media (max-width: 768px) {
            .main-content .card-header {
                align-items: stretch;
                flex-direction: column;
            }

            .main-content .card-header .form-control,
            .main-content .card-header .form-select {
                width: 100% !important;
                max-width: none !important;
            }

            .main-content table {
                min-width: 760px;
            }
        }

        /* Shared VAT workspace theme */
        body.vat-system-shell { background: #eef4fb; color: #172554; }
        .vat-system-shell .main-content { min-height: calc(100vh - 70px); background: #eef4fb; }
        .vat-system-shell h1, .vat-system-shell h2, .vat-system-shell h3, .vat-system-shell h4 { color: #102f63; letter-spacing: -.02em; }
        .vat-system-shell label, .vat-system-shell .form-label { color: #173b72; font-size: 13px; font-weight: 800; margin-bottom: 6px; }
        .vat-system-shell .form-control, .vat-system-shell .form-select { min-height: 42px; border: 1px solid #c8d6e8; border-radius: 9px; color: #173b72; background: #fff; transition: border-color .18s, box-shadow .18s; }
        .vat-system-shell .form-control:focus, .vat-system-shell .form-select:focus { border-color: #2563eb; box-shadow: 0 0 0 4px rgba(37,99,235,.13); }
        .vat-system-shell .btn { border-radius: 9px; font-weight: 800; transition: transform .15s, box-shadow .15s; }
        .vat-system-shell .btn:hover { transform: translateY(-1px); box-shadow: 0 5px 12px rgba(23,59,114,.14); }
        .vat-system-shell .alert { border-radius: 10px; border-width: 1px; font-weight: 600; }
        .vat-system-shell .table-responsive { border-radius: 0 0 14px 14px; }
        .vat-system-shell .pagination { margin: 0; gap: 4px; flex-wrap: wrap; }
        .vat-system-shell .pagination .page-link { border: 0; border-radius: 8px; color: #173b72; font-weight: 700; }
        .vat-system-shell .pagination .active .page-link { background: #2563eb; color: #fff; }
        .vat-system-shell .page-title { display: flex; align-items: flex-start; justify-content: space-between; gap: 18px; flex-wrap: wrap; margin-bottom: 24px; }
        .vat-system-shell .page-title p { color: #64748b; margin: 4px 0 0; }
        .vat-top-nav { align-items: center; background: #fff; border-bottom: 1px solid #dbe5f2; box-shadow: 0 5px 18px rgba(23,59,114,.08); display: flex; gap: 18px; left: 300px; min-height: 68px; padding: 10px 24px; position: fixed; right: 0; top: 0; z-index: 900; }
        .vat-system-shell .main-content { padding-top: 68px !important; }
        .vat-top-nav-brand { align-items: center; color: #173b72; display: flex; flex: 0 0 auto; font-size: 17px; font-weight: 900; gap: 9px; white-space: nowrap; }
        .vat-top-nav-brand i { align-items: center; background: #dbeafe; border-radius: 10px; color: #2563eb; display: inline-flex; height: 36px; justify-content: center; width: 36px; }
        .vat-top-nav-links { align-items: center; display: flex; flex: 1 1 auto; gap: 5px; min-width: 0; }
        .vat-top-nav-links a, .vat-top-nav-firm { align-items: center; border-radius: 9px; color: #526783; display: inline-flex; font-size: 13px; font-weight: 800; gap: 7px; padding: 11px 12px; text-decoration: none; white-space: nowrap; }
        .vat-top-nav-links a:hover, .vat-top-nav-links a.active { background: #eaf2ff; color: #155bd7; }
        .vat-top-nav-links a.active { box-shadow: inset 0 -2px #2563eb; }
        .vat-top-nav-firm { background: #f8fafc; border: 1px solid #cbd9ea; color: #173b72; flex: 0 0 auto; }
        .vat-top-nav-firm:hover { background: #eff6ff; color: #155bd7; }
        body.sidebar-collapsed .vat-top-nav { left: 80px; }
        @media (max-width: 1100px) { .vat-top-nav { align-items: stretch; flex-wrap: wrap; gap: 7px; padding: 9px 14px; } .vat-top-nav-brand { width: 100%; } .vat-top-nav-links { overflow-x: auto; order: 2; } .vat-top-nav-firm { order: 1; position: absolute; right: 14px; top: 9px; } }
        @media (max-width: 600px) { .vat-top-nav { left: 0; padding-left: 12px; } body.sidebar-collapsed .vat-top-nav { left: 0; } .vat-top-nav-links a { font-size: 12px; padding: 9px 10px; } .vat-top-nav-links a span { display: none; } .vat-top-nav-firm span { display: none; } }
        @media (max-width: 768px) { .vat-system-shell .container, .vat-system-shell .container-fluid { padding-left: 14px !important; padding-right: 14px !important; } .vat-system-shell .page-title > div:last-child { width: 100%; } .vat-system-shell .page-title .btn { width: 100%; margin: 3px 0 !important; } }
    </style>

</head>

<body class="{{ request()->is('vat-system*') ? 'vat-system-shell' : '' }}">
    @php
        $navVisibility = [];
        if (Auth::check()) {
            $decodedNavVisibility = json_decode((string) (Auth::user()->nav_visibility ?? ''), true);
            $navVisibility = is_array($decodedNavVisibility) ? $decodedNavVisibility : [];
        }
        $navEnabled = static fn (string $key): bool => (bool) ($navVisibility[$key] ?? true);
    @endphp
    <button type="button" class="sidebar-collapse-btn" id="sidebarCollapseBtn" aria-label="Toggle navigation">
        <i class="fa-solid fa-bars"></i>
    </button>

    <!-- Modern Sidebar -->
    <aside class="side-nav">
        <h1 class="visually-hidden">Sidebar Navigation</h1>

        <!-- User Header Section -->
        <div class="sidebar-header">
            <div class="user-info">
                <div class="user-avatar">
                    <i class="fa-solid fa-user"></i>
                </div>
                <div class="user-details">
                    <div class="user-email">{{ session('user_email') }}</div>
                    <div class="user-role">
                        {{ Auth::check() && Auth::user()->email == 'dineshtkp14@gmail.com' ? 'Administrator' : 'User' }}
                    </div>
                </div>
            </div>
            <a href="{{ route('signout') }}" class="btn-logout">
                <i class="fa-solid fa-right-from-bracket"></i>
                <span>Log Out</span>
            </a>
        </div>

        @auth
            <!-- Admin Navigation -->
            @if (Auth::check() && Auth::user()->email == 'dineshtkp14@gmail.com')
                <ul class="nav-menu">
                    <!-- Dashboard -->
                    <li class="nav-item dashboard">
                        <a href="{{ route('userdash') }}" class="nav-link-single">
                            <button class="nav-toggle" data-bs-toggle="collapse" data-bs-target="#user-dashboard"
                                aria-expanded="false">
                                <i class="fa-solid fa-gauge"></i>
                                <span>Dashboard</span>
                                <i class="fa-solid fa-chevron-down"></i>
                            </button>
                        </a>
                    </li>

                    <!-- Modern Dashboard -->
                    @if($navEnabled('modern_dashboard'))
                    <li class="nav-item dashboard">
                        <a href="{{ route('modern.dashboard') }}" class="nav-link-single">
                            <button class="nav-toggle" data-bs-toggle="collapse" data-bs-target="#modern-dash-collapse"
                                aria-expanded="false">
                                <i class="fa-solid fa-chart-line"></i>
                                <span>Modern Dashboard</span>
                                <i class="fa-solid fa-chevron-down"></i>
                            </button>
                        </a>
                    </li>
                    @endif

                    @if($navEnabled('smart_tools'))
                    <li class="nav-item dashboard">
                        <a href="{{ url('/smart-tools') }}" class="nav-link-single">
                            <button class="nav-toggle" data-bs-toggle="collapse" data-bs-target="#smart-tools-collapse"
                                aria-expanded="false">
                                <i class="fa-solid fa-wand-magic-sparkles"></i>
                                <span>Smart Tools</span>
                                <i class="fa-solid fa-chevron-down"></i>
                            </button>
                        </a>
                    </li>
                    @endif

                    <!-- Check Today -->
                    <li class="nav-item dashboard">
                        <a href="{{ route('checktoday.index') }}" class="nav-link-single">
                            <button class="nav-toggle" data-bs-toggle="collapse" data-bs-target="#checktoday-collapse"
                                aria-expanded="false">
                                <i class="fa-solid fa-calendar-day"></i>
                                <span>Check Today</span>
                                <i class="fa-solid fa-chevron-down"></i>
                            </button>
                        </a>
                    </li>

                    <!-- Invoice -->
                    <li class="nav-item invoice">
                        <button class="nav-toggle" data-bs-toggle="collapse" data-bs-target="#Invoice-collapse"
                            aria-expanded="false">
                            <i class="fas fa-file-invoice"></i>
                            <span>Invoice</span>
                            <i class="fa-solid fa-chevron-down"></i>
                        </button>
                        <div class="collapse" id="Invoice-collapse">
                            <ul class="submenu">
                                <li><a href="{{ route('itemsales.create') }}"><i class="fa-solid fa-plus"></i>Add New
                                        Invoice</a></li>
                                <li><a href="{{ route('customer.billno') }}"><i
                                            class="fa-solid fa-magnifying-glass"></i>Search Invoice</a></li>
                                <li><a href="{{ route('itemsales.index') }}"><i class="fa-solid fa-eye"></i>View Sales
                                        Items</a></li>
                                <li><a href="{{ route('invoice.index') }}"><i class="fa-solid fa-list"></i>View
                                        Invoices</a></li>
                                <li><a href="{{ route('invoice.index') }}"><i class="fa-solid fa-pen-to-square"></i>Edit
                                        Invoice</a></li>
                                <li><a href="{{ route('deletedcustomer.deletebillno') }}"><i
                                            class="fa-solid fa-trash-can"></i>Search Deleted Invoice</a></li>
                                <li><a href="{{ route('deleted.invoice') }}"><i class="fa-solid fa-eye"></i>View Deleted
                                        Invoices</a></li>
                            </ul>
                        </div>
                    </li>

                    <!-- Credit Notes -->
                    <li class="nav-item credit">
                        <button class="nav-toggle" data-bs-toggle="collapse" data-bs-target="#cnorders-collapse"
                            aria-expanded="false">
                            <i class="fas fa-rotate-left"></i>
                            <span>Credit Notes / Sales Return</span>
                            <i class="fa-solid fa-chevron-down"></i>
                        </button>
                        <div class="collapse" id="cnorders-collapse">
                            <ul class="submenu">
                                <li><a href="{{ route('creditnotes.create') }}"><i class="fa-solid fa-plus"></i>Add New
                                        Credit Note</a></li>
                                <li><a href="{{ route('creditnotescustomer.billno') }}"><i
                                            class="fa-solid fa-magnifying-glass"></i>Search Credit Note</a></li>
                                <li><a href="{{ route('creditnotes.index') }}"><i class="fa-solid fa-eye"></i>View Credit
                                        Note Sales</a></li>
                                <li><a href="{{ route('deletedcncustomer.deletebillno') }}"><i
                                            class="fa-solid fa-trash-can"></i>Search Deleted CN</a></li>
                                <li><a href="{{ route('deletedcn.invoice') }}"><i class="fa-solid fa-eye"></i>View
                                        Deleted CN</a></li>
                            </ul>
                        </div>
                    </li>

                    <!-- Track -->
                    <li class="nav-item track">
                        <button class="nav-toggle" data-bs-toggle="collapse" data-bs-target="#trackorders-collapse"
                            aria-expanded="false">
                            <i class="fas fa-route"></i>
                            <span>Track</span>
                            <i class="fa-solid fa-chevron-down"></i>
                        </button>
                        <div class="collapse" id="trackorders-collapse">
                            <ul class="submenu">
                                <li><a href="{{ route('trackinvoice.index') }}"><i
                                            class="fa-solid fa-file-invoice"></i>Track Invoice</a></li>
                                <li><a href="{{ route('trackcreditnotes.index') }}"><i
                                            class="fa-solid fa-rotate-left"></i>Track Credit Notes</a></li>
                                <li><a href="{{ route('trackitemstable.index') }}"><i class="fa-solid fa-box"></i>Track
                                        Items</a></li>
                                <li><a href="{{ route('trackcustomerledger.index') }}"><i
                                            class="fa-solid fa-users"></i>Track Customer Ledger</a></li>
                                <li><a href="{{ route('Trackcompanyledger.index') }}"><i
                                            class="fa-solid fa-building"></i>Track Company Ledger</a></li>
                            </ul>
                        </div>
                    </li>

                    <!-- Banks -->
                    <li class="nav-item bank">
                        <button class="nav-toggle" data-bs-toggle="collapse" data-bs-target="#orders-collapse"
                            aria-expanded="false">
                            <i class="fas fa-building-columns"></i>
                            <span>Banks</span>
                            <i class="fa-solid fa-chevron-down"></i>
                        </button>
                        <div class="collapse" id="orders-collapse">
                            <ul class="submenu">
                                <li><a href="{{ route('banks.create') }}"><i class="fa-solid fa-plus"></i>Deposit
                                        Amount</a></li>
                                <li><a href="{{ route('banks.index') }}"><i class="fa-solid fa-eye"></i>View Deposits</a>
                                </li>
                                <li><a href="{{ route('bank-reconciliation.index') }}"><i class="fa-solid fa-arrows-rotate"></i>Bank Reconciliation</a></li>
                            </ul>
                        </div>
                    </li>

                    <!-- Items -->
                    <li class="nav-item item">
                        <button class="nav-toggle" data-bs-toggle="collapse" data-bs-target="#items-collapse"
                            aria-expanded="false">
                            <i class="fas fa-box"></i>
                            <span>Items</span>
                            <i class="fa-solid fa-chevron-down"></i>
                        </button>
                        <div class="collapse" id="items-collapse">
                            <ul class="submenu">
                                <li><a href="{{ route('items.create') }}"><i class="fa-solid fa-plus"></i>Add Item</a>
                                </li>
                                <li><a href="{{ route('items.index') }}"><i class="fa-solid fa-eye"></i>View Items</a>
                                </li>
                            </ul>
                        </div>
                    </li>

                    <!-- Daybook -->
                    <li class="nav-item">
                        <button class="nav-toggle" data-bs-toggle="collapse" data-bs-target="#daybook-collapse"
                            aria-expanded="false">
                            <i class="fas fa-book-open"></i>
                            <span>Daybook</span>
                            <i class="fa-solid fa-chevron-down"></i>
                        </button>
                        <div class="collapse" id="daybook-collapse">
                            <ul class="submenu">
                                <li><a href="{{ route('daybooks.create') }}"><i class="fa-solid fa-plus"></i>Add
                                        Amount</a></li>
                                <li><a href="{{ route('daybooks.index') }}"><i class="fa-solid fa-eye"></i>View
                                        Daybook</a></li>
                            </ul>
                        </div>
                    </li>

                    <!-- Supplier/Company -->
                    <li class="nav-item company">
                        <button class="nav-toggle" data-bs-toggle="collapse" data-bs-target="#company-collapse"
                            aria-expanded="false">
                            <i class="fas fa-building"></i>
                            <span>Supplier / Company</span>
                            <i class="fa-solid fa-chevron-down"></i>
                        </button>
                        <div class="collapse" id="company-collapse">
                            <ul class="submenu">
                                <li><a href="{{ route('companys.create') }}"><i class="fa-solid fa-plus"></i>Add
                                        Company</a></li>
                                <li><a href="{{ route('companys.index') }}"><i class="fa-solid fa-eye"></i>View
                                        Companies</a></li>
                            </ul>
                        </div>
                    </li>

                    <!-- Purchase Order -->
                    <li class="nav-item">
                        <button class="nav-toggle" data-bs-toggle="collapse" data-bs-target="#PUROR-collapse"
                            aria-expanded="false">
                            <i class="fas fa-cart-shopping"></i>
                            <span>Purchase Order</span>
                            <i class="fa-solid fa-chevron-down"></i>
                        </button>
                        <div class="collapse" id="PUROR-collapse">
                            <ul class="submenu">
                                <li><a href="{{ route('purorder.create') }}"><i class="fa-solid fa-plus"></i>Add Purchase
                                        Order</a></li>
                                <li><a href="{{ route('purorder.index') }}"><i class="fa-solid fa-eye"></i>View
                                        Orders</a></li>
                            </ul>
                        </div>
                    </li>

                    <!-- Company Ledger -->
                    <li class="nav-item company">
                        <button class="nav-toggle" data-bs-toggle="collapse" data-bs-target="#companyledger"
                            aria-expanded="false">
                            <i class="fas fa-book"></i>
                            <span>Company Ledger</span>
                            <i class="fa-solid fa-chevron-down"></i>
                        </button>
                        <div class="collapse" id="companyledger">
                            <ul class="submenu">
                                <li><a href="{{ route('companybillentry.create') }}"><i class="fa-solid fa-plus"></i>Bill
                                        Entry</a></li>
                                <li><a href="{{ route('companybillentry.index') }}"><i class="fa-solid fa-eye"></i>View
                                        Bill Entries</a></li>
                                <li><a href="{{ route('companyledgerdetails.returnchoosendatehistroy') }}"><i
                                            class="fa-solid fa-eye"></i>View Company Ledger</a></li>
                                <li><a href="{{ route('companyLedgerspay.create') }}"><i
                                            class="fa-solid fa-money-bill-wave"></i>Company Payment</a></li>
                            </ul>
                        </div>
                    </li>

                    <!-- Customer -->
                    <li class="nav-item customer">
                        <button class="nav-toggle" data-bs-toggle="collapse" data-bs-target="#customer-collapse"
                            aria-expanded="false">
                            <i class="fas fa-users"></i>
                            <span>Customer</span>
                            <i class="fa-solid fa-chevron-down"></i>
                        </button>
                        <div class="collapse" id="customer-collapse">
                            <ul class="submenu">
                                <li><a href="{{ route('customerinfos.create') }}"><i class="fa-solid fa-plus"></i>Add
                                        Customer</a></li>
                                <li><a href="{{ route('customerinfos.index') }}"><i class="fa-solid fa-eye"></i>View
                                        Customers</a></li>
                                <li><a href="{{ route('clhs.returnchoosendatehistroy') }}"><i
                                            class="fa-solid fa-book"></i>Customer Ledger</a></li>
                                <li><a href="{{ route('cashreceipt.search') }}"><i class="fa-solid fa-receipt"></i>Cash
                                        Receipt</a></li>
                                <li><a href="{{ route('allsalesdetails.showallcuscreditdetails') }}"><i
                                            class="fa-solid fa-list-check"></i>Due List</a></li>
                                @if($navEnabled('credit_list'))<li><a href="{{ route('customer.creditlist.all') }}"><i
                                            class="fa-solid fa-address-book"></i>Credit List All Customers</a></li>
                                @endif
                                <li><a href="{{ route('cpayments.create') }}"><i
                                            class="fa-solid fa-money-bill-wave"></i>Payment Entry</a></li>
                                <li><a href="{{ route('openingbalances.create') }}"><i
                                            class="fa-solid fa-scale-balanced"></i>Opening Balance</a></li>
                                <li><a href="{{ route('returnchoosendatehistroycashandcredit') }}"><i
                                            class="fa-solid fa-file-invoice-dollar"></i>Cash/Credit Ledger</a></li>
                            </ul>
                        </div>
                    </li>

                    <!-- Employee -->
                    <li class="nav-item">
                        <a href="{{ route('employees.index') }}" class="nav-link-single">
                            <button class="nav-toggle" data-bs-toggle="collapse" data-bs-target="#emp"
                                aria-expanded="false">
                                <i class="fas fa-user-tie"></i>
                                <span>View Employee</span>
                                <i class="fa-solid fa-chevron-down"></i>
                            </button>
                        </a>
                    </li>

                    <!-- Price List -->
                    @if($navEnabled('price_list'))<li class="nav-item">
                        <button class="nav-toggle" data-bs-toggle="collapse" data-bs-target="#price-collapse"
                            aria-expanded="false">
                            <i class="fas fa-tags"></i>
                            <span>Price List</span>
                            <i class="fa-solid fa-chevron-down"></i>
                        </button>
                        <div class="collapse" id="price-collapse">
                            <ul class="submenu">
                                <li><a href="{{ route('pricelists.create') }}"><i class="fa-solid fa-plus"></i>Add
                                        Price</a></li>
                                <li><a href="{{ route('pricelists.index') }}"><i class="fa-solid fa-eye"></i>View
                                        Prices</a></li>
                            </ul>
                        </div>
                    </li>
                    @endif

                    <!-- Stock -->
                    <li class="nav-item stock">
                        <button class="nav-toggle" data-bs-toggle="collapse" data-bs-target="#stocks"
                            aria-expanded="false">
                            <i class="fas fa-cubes"></i>
                            <span>Stock</span>
                            <i class="fa-solid fa-chevron-down"></i>
                        </button>
                        <div class="collapse" id="stocks">
                            <ul class="submenu">
                                <li><a href="{{ route('stocks.index') }}"><i class="fa-solid fa-eye"></i>View Stock</a>
                                </li>
                                <li><a href="{{ route('adminstocks.index') }}"><i class="fa-solid fa-eye"></i>View Admin
                                        Stock</a></li>
                            </ul>
                        </div>
                    </li>

                    <!-- Expenses -->
                    <li class="nav-item expense">
                        <button class="nav-toggle" data-bs-toggle="collapse" data-bs-target="#expenses"
                            aria-expanded="false">
                            <i class="fas fa-wallet"></i>
                            <span>Expenses</span>
                            <i class="fa-solid fa-chevron-down"></i>
                        </button>
                        <div class="collapse" id="expenses">
                            <ul class="submenu">
                                <li><a href="{{ route('expenses.create') }}"><i class="fa-solid fa-plus"></i>Add
                                        Expense</a></li>
                                <li><a href="{{ route('expenses.index') }}"><i class="fa-solid fa-eye"></i>View
                                        Expenses</a></li>
                            </ul>
                        </div>
                    </li>

                    <!-- User VAT Stock Permissions -->
                    <li class="nav-item stock-permission-toggle">
                        <form method="POST" action="{{ route('admin.vat-stock-edit-delete') }}" class="nav-toggle-form">
                            @csrf
                            <input type="hidden" name="enabled" value="{{ \App\Support\VatStockPermission::usersCanEditDelete() ? '0' : '1' }}">
                            <button type="submit" class="nav-toggle" title="Toggle user VAT stock edit and delete permissions">
                                <i class="fas fa-user-shield"></i>
                                <span>User Stock Edit &amp; Delete: {{ \App\Support\VatStockPermission::usersCanEditDelete() ? 'ON' : 'OFF' }}</span>
                                <i class="fa-solid fa-toggle-{{ \App\Support\VatStockPermission::usersCanEditDelete() ? 'on' : 'off' }}"></i>
                            </button>
                        </form>
                    </li>

                    <!-- Divider -->
                    <li class="nav-divider"></li>

                    <!-- Extra -->
                    <li class="nav-item">
                        <button class="nav-toggle" data-bs-toggle="collapse" data-bs-target="#account-collapse"
                            aria-expanded="false">
                            <i class="fa-solid fa-screwdriver-wrench"></i>
                            <span>Extra</span>
                            <i class="fa-solid fa-chevron-down"></i>
                        </button>
                        <div class="collapse" id="account-collapse">
                            <ul class="submenu">
                                <li><a href="{{ route('profit') }}"><i class="fa-solid fa-chart-line"></i>Calculate
                                        Profit</a></li>
                                <li><a href="{{ route('totalsales.index') }}"><i class="fa-solid fa-chart-bar"></i>Total
                                        Sales</a></li>
                                <li><a href="{{ route('allsalesdetails.showdetails') }}"><i
                                            class="fa-solid fa-money-bill-wave"></i>Show Sales</a></li>
                                <li><a href="{{ route('temporaryinvoice.create') }}"><i
                                            class="fa-solid fa-file-lines"></i>Temporary Invoice</a></li>
                                @if($navEnabled('sales_details_per_day'))<li><a href="{{ url('/sales-details-per-day') }}"><i
                                            class="fa-solid fa-table-list"></i>Sales Details Per Day</a></li>
                                @endif
                                <li><a href="{{ route('CheckBankDeposit.index') }}"><i
                                            class="fa-solid fa-building-columns"></i>Check Bank Deposit</a></li>
                                <li><a href="{{ route('CheckCounterDeposit.index') }}"><i
                                            class="fa-solid fa-cash-register"></i>Check Counter Deposit</a></li>
                            </ul>
                        </div>
                    </li>
                </ul>

                <!-- User Navigation (Non-Admin) -->
            @else
                <ul class="nav-menu">
                    <li class="nav-item dashboard">
                        <a href="{{ route('userdash') }}" class="nav-link-single">
                            <button class="nav-toggle" data-bs-toggle="collapse" data-bs-target="#user-dashboard"
                                aria-expanded="false">
                                <i class="fas fa-gauge-high"></i>
                                <span>Dashboard</span>
                                <i class="fa-solid fa-chevron-down"></i>
                            </button>
                        </a>
                    </li>

                    @if($navEnabled('modern_dashboard'))
                    <li class="nav-item dashboard">
                        <a href="{{ route('modern.dashboard') }}" class="nav-link-single">
                            <button class="nav-toggle" data-bs-toggle="collapse" data-bs-target="#user-modern-dash"
                                aria-expanded="false">
                                <i class="fa-solid fa-chart-line"></i>
                                <span>Modern Dashboard</span>
                                <i class="fa-solid fa-chevron-down"></i>
                            </button>
                        </a>
                    </li>
                    @endif

                    @if($navEnabled('smart_tools'))
                    <li class="nav-item dashboard">
                        <a href="{{ url('/smart-tools') }}" class="nav-link-single">
                            <button class="nav-toggle" data-bs-toggle="collapse" data-bs-target="#user-smart-tools"
                                aria-expanded="false">
                                <i class="fa-solid fa-wand-magic-sparkles"></i>
                                <span>Smart Tools</span>
                                <i class="fa-solid fa-chevron-down"></i>
                            </button>
                        </a>
                    </li>
                    @endif

                    <!-- Check Today -->
                    <li class="nav-item dashboard">
                        <a href="{{ route('checktoday.index') }}" class="nav-link-single">
                            <button class="nav-toggle" data-bs-toggle="collapse" data-bs-target="#user-checktoday"
                                aria-expanded="false">
                                <i class="fa-solid fa-calendar-day"></i>
                                <span>Check Today</span>
                                <i class="fa-solid fa-chevron-down"></i>
                            </button>
                        </a>
                    </li>

                    <li class="nav-item invoice">
                        <a href="{{ route('itemsales.create') }}" class="nav-link-single">
                            <button class="nav-toggle" data-bs-toggle="collapse" data-bs-target="#user-invoice"
                                aria-expanded="false">
                                <i class="fas fa-file-invoice"></i>
                                <span>Invoice</span>
                                <i class="fa-solid fa-chevron-down"></i>
                            </button>
                        </a>
                    </li>

                    <li class="nav-item customer">
                        <a href="{{ route('clhs.returnchoosendatehistroy') }}" class="nav-link-single">
                            <button class="nav-toggle" data-bs-toggle="collapse" data-bs-target="#user-ledger"
                                aria-expanded="false">
                                <i class="fas fa-book"></i>
                                <span>Customer Ledger</span>
                                <i class="fa-solid fa-chevron-down"></i>
                            </button>
                        </a>
                    </li>

                    @if($navEnabled('credit_list'))<li class="nav-item customer">
                        <a href="{{ route('customer.creditlist.all') }}" class="nav-link-single">
                            <button class="nav-toggle" data-bs-toggle="collapse" data-bs-target="#user-credit-list"
                                aria-expanded="false">
                                <i class="fa-solid fa-address-book"></i>
                                <span>Credit List All Customers</span>
                                <i class="fa-solid fa-chevron-down"></i>
                            </button>
                        </a>
                    </li>
                    @endif

                    @if($navEnabled('old_price'))<li class="nav-item">
                        <a href="{{ route('oldpricecheck') }}" class="nav-link-single">
                            <button class="nav-toggle" data-bs-toggle="collapse" data-bs-target="#user-price"
                                aria-expanded="false">
                                <i class="fas fa-tags"></i>
                                <span>Check Old Price</span>
                                <i class="fa-solid fa-chevron-down"></i>
                            </button>
                        </a>
                    </li>
                    @endif

                    @if($navEnabled('price_list'))<li class="nav-item">
                        <a href="{{ route('pricelists.index') }}" class="nav-link-single">
                            <button class="nav-toggle" data-bs-toggle="collapse" data-bs-target="#user-price-list"
                                aria-expanded="false">
                                <i class="fa-solid fa-tags"></i>
                                <span>Price List</span>
                                <i class="fa-solid fa-chevron-down"></i>
                            </button>
                        </a>
                    </li>
                    @endif

                    @if($navEnabled('check_stock'))<li class="nav-item stock">
                        <a href="{{ route('stocks.index') }}" class="nav-link-single">
                            <button class="nav-toggle" data-bs-toggle="collapse" data-bs-target="#user-stock"
                                aria-expanded="false">
                                <i class="fas fa-cubes"></i>
                                <span>Check Stock</span>
                                <i class="fa-solid fa-chevron-down"></i>
                            </button>
                        </a>
                    </li>
                    @endif

                    <li class="nav-item company">
                        <a href="{{ route('companyledgerdetails.returnchoosendatehistroy') }}" class="nav-link-single">
                            <button class="nav-toggle" data-bs-toggle="collapse" data-bs-target="#user-company"
                                aria-expanded="false">
                                <i class="fas fa-building"></i>
                                <span>Company Ledger</span>
                                <i class="fa-solid fa-chevron-down"></i>
                            </button>
                        </a>
                    </li>

                    <li class="nav-item invoice">
                        <a href="{{ route('temporaryinvoice.create') }}" class="nav-link-single">
                            <button class="nav-toggle" data-bs-toggle="collapse" data-bs-target="#user-temporary-invoice"
                                aria-expanded="false">
                                <i class="fa-solid fa-file-lines"></i>
                                <span>Temporary Invoice</span>
                                <i class="fa-solid fa-chevron-down"></i>
                            </button>
                        </a>
                    </li>

                    @if($navEnabled('sales_details_per_day'))<li class="nav-item">
                        <a href="{{ url('/sales-details-per-day') }}" class="nav-link-single">
                            <button class="nav-toggle" data-bs-toggle="collapse" data-bs-target="#user-sales-details-perday"
                                aria-expanded="false">
                                <i class="fa-solid fa-table-list"></i>
                                <span>Sales Details Per Day</span>
                                <i class="fa-solid fa-chevron-down"></i>
                            </button>
                        </a>
                    </li>
                    @endif

                    <li class="nav-item credit">
                        <a href="{{ route('creditnotes.create') }}" class="nav-link-single">
                            <button class="nav-toggle" data-bs-toggle="collapse" data-bs-target="#user-cn"
                                aria-expanded="false">
                                <i class="fas fa-rotate-left"></i>
                                <span>Sales Return / Credit Notes</span>
                                <i class="fa-solid fa-chevron-down"></i>
                            </button>
                        </a>
                    </li>
                </ul>
            @endif
        @else
            <script>
                window.location = "{{ route('login') }}";
            </script>
        @endauth
    </aside>

    @if (request()->is('vat-system*'))
        @include('vat-system._top-nav')
    @endif

    @yield('content')

    <script>
        $(document).ready(function() {
            $("#filterInput").on("keyup", function() {
                var value = $(this).val().toLowerCase();
                $("table tbody tr").filter(function() {
                    $(this).toggle($(this).text().toLowerCase().indexOf(value) > -1)
                });
            });
        });
        $(document).ready(function() {
            $(".alert").fadeTo(2000, 500).slideUp(500, function() {
                $(".alert").slideUp(500);
            });
        });

        function delfunctionusers(id) {
            if (confirm("Are You Sure You want to delete ?????")) {
                document.getElementById('eea' + id).submit();
            }
        }

        (function() {
            const body = document.body;
            const button = document.getElementById('sidebarCollapseBtn');
            const sidebar = document.querySelector('.side-nav');
            const storageKey = 'wt-sidebar-collapsed';

            if (!button || !sidebar) return;

            if (localStorage.getItem(storageKey) === '1' && window.innerWidth > 768) {
                body.classList.add('sidebar-collapsed');
            }

            button.addEventListener('click', function() {
                if (window.innerWidth <= 768) {
                    sidebar.classList.toggle('open');
                    body.classList.toggle('sidebar-open', sidebar.classList.contains('open'));
                    return;
                }

                body.classList.toggle('sidebar-collapsed');
                localStorage.setItem(storageKey, body.classList.contains('sidebar-collapsed') ? '1' : '0');
            });

            document.addEventListener('click', function(event) {
                if (window.innerWidth > 768 || !body.classList.contains('sidebar-open')) return;
                if (sidebar.contains(event.target) || button.contains(event.target)) return;

                sidebar.classList.remove('open');
                body.classList.remove('sidebar-open');
            });

            window.addEventListener('resize', function() {
                if (window.innerWidth > 768) {
                    sidebar.classList.remove('open');
                    body.classList.remove('sidebar-open');
                }
            });

            const tooltip = document.createElement('div');
            tooltip.className = 'sidebar-hover-label';
            document.body.appendChild(tooltip);

            function getSidebarTooltipText(target) {
                const label = target.querySelector('span');
                if (label && label.textContent.trim()) {
                    return label.textContent.trim();
                }

                if (target.classList.contains('user-avatar')) {
                    return 'User';
                }

                return target.getAttribute('aria-label') || target.getAttribute('title') || '';
            }

            function showSidebarTooltip(target) {
                if (!body.classList.contains('sidebar-collapsed') || window.innerWidth <= 768) return;

                const text = getSidebarTooltipText(target);
                if (!text) return;

                const rect = target.getBoundingClientRect();
                tooltip.textContent = text;
                tooltip.style.top = `${rect.top + rect.height / 2}px`;
                tooltip.style.left = `${rect.right + 12}px`;
                tooltip.style.display = 'block';
            }

            function hideSidebarTooltip() {
                tooltip.style.display = 'none';
            }

            sidebar.querySelectorAll('.nav-toggle, .btn-logout, .user-avatar').forEach(function(item) {
                const tooltipText = getSidebarTooltipText(item);
                if (tooltipText) {
                    item.setAttribute('title', tooltipText);
                }

                item.addEventListener('mouseenter', function() {
                    showSidebarTooltip(item);
                });
                item.addEventListener('mouseleave', hideSidebarTooltip);
                item.addEventListener('focus', function() {
                    showSidebarTooltip(item);
                });
                item.addEventListener('blur', hideSidebarTooltip);
            });
        })();
    </script>

    @php
        $items_data = null;
        if (Request::route()->getName() == 'itemsales.create') {
            $items_data = $data;
        }
    @endphp

    <script>
        var ITEMS_DATA = @json($items_data);
    </script>

    <script src="{{ asset('assets/js/script.js') }}?v={{ filemtime(public_path('assets/js/script.js')) }}"></script>
    {{-- <script src="{{ asset('assets/js/game.js') }}"></script> --}}

</body>

</html>
