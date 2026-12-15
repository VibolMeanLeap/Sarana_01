@extends('layout.admin')

@section('page_title', 'Orders')
@section('topbar_title', 'Order management')

@push('styles')
    <style>
        .orders-page {
            display: flex;
            flex-direction: column;
            gap: 20px;
        }

        .orders-summary {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 14px;
        }

        .orders-stat {
            background: #fff;
            border: 1px solid #e8eee9;
            border-radius: 15px;
            padding: 17px 19px;
            box-shadow: 0 5px 17px rgba(23, 65, 42, .035);
        }

        .orders-stat-label {
            color: #87938b;
            font-size: 11px;
            font-weight: 700;
        }

        .orders-stat-value {
            color: #24332b;
            font: 800 25px 'Manrope', sans-serif;
            margin-top: 7px;
        }

        .orders-stat.pending .orders-stat-value {
            color: #a8792f;
        }

        .orders-stat.completed .orders-stat-value {
            color: #238052;
        }

        .orders-stat.revenue .orders-stat-value {
            color: #5869ad;
        }

        .orders-panel {
            background: #fff;
            border: 1px solid #e8eee9;
            border-radius: 16px;
            box-shadow: 0 5px 17px rgba(23, 65, 42, .035);
            overflow: hidden;
        }

        .orders-panel-head {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 12px;
            padding: 18px 20px;
            border-bottom: 1px solid #edf1ee;
        }

        .orders-panel-title {
            font: 800 16px 'Manrope', sans-serif;
            margin: 0;
            color: #24332b;
        }

        .orders-filter-stack {
            display: flex;
            flex-direction: column;
            gap: 0;
            padding: 16px 20px 18px;
            border-bottom: 1px solid #edf1ee;
        }


        .orders-filter-panel {
            padding: 16px 18px;
            border: 1px solid #d5e8da;
            border-radius: 15px;
            background: linear-gradient(135deg, #f1f8f3 0%, #fbfefc 100%);
            box-shadow: inset 0 1px 0 rgba(255, 255, 255, .85);
        }

        .orders-filter-heading {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 9px;
            margin-bottom: 12px;
        }

        .orders-filter-title {
            display: flex;
            align-items: center;
            gap: 9px;
            color: #1b5037;
            font-size: 12px;
            font-weight: 850;
            margin: 0;
        }

        .orders-filter-icon {
            width: 29px;
            height: 29px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border-radius: 9px;
            color: #176b4b;
            background: #e0f0e5;
            font-size: 13px;
        }

        .orders-filter-field label {
            display: block;
            margin-bottom: 5px;
            color: #607267;
            font-size: 10px;
            font-weight: 800;
        }

        .orders-filter-panel .form-control,
        .orders-filter-panel .form-select {
            min-width: 0;
            height: 40px;
            border-color: #dfe9e2;
            border-radius: 9px;
            font-size: 12px;
        }

        .orders-filter {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 10px;
        }

        .orders-filter .form-control,
        .orders-filter .form-select {
            min-width: 0;
            height: 40px;
            font-size: 12px;
        }

        .orders-filter .btn {
            height: 40px;
            white-space: nowrap;
            font-size: 12px;
            font-weight: 700;
        }

        .orders-table-wrap {
            overflow-x: auto;
        }

        .order-summary-row {
            cursor: pointer;
        }

        .order-summary-row:focus {
            outline: 2px solid #8cb99d;
            outline-offset: -2px;
        }

        .order-expand-hint {
            display: block;
            margin-top: 3px;
            color: #8a978e;
            font-size: 10px;
            font-weight: 600;
        }

        .order-expand-hint i {
            transition: transform .18s ease;
        }

        .order-summary-row[aria-expanded="true"] .order-expand-hint i {
            transform: rotate(180deg);
        }

        .order-items-detail>td {
            padding: 0 !important;
            background: #f7faf8 !important;
        }

        .order-items-panel {
            margin: 10px 14px 14px;
            padding: 14px 16px;
            border: 1px solid #e1ebe4;
            border-radius: 12px;
            background: #fff;
        }

        .order-line-table thead th {
            color: #829087;
            font-size: 10px;
            letter-spacing: .5px;
            text-transform: uppercase;
            border-bottom: 1px solid #edf1ee;
        }

        .order-line-table tbody td {
            font-size: 11px;
            padding: 9px 8px;
        }

        .orders-table {
            width: 100%;
            min-width: 1080px;
            border-collapse: collapse;
        }

        .orders-table thead th {
            padding: 12px 13px;
            text-align: left;
            color: #89948d;
            font-size: 10px;
            letter-spacing: .7px;
            text-transform: uppercase;
            white-space: nowrap;
            border-bottom: 1px solid #edf1ee;
        }

        .orders-table tbody td {
            padding: 13px;
            color: #4f5c54;
            font-size: 12px;
            vertical-align: middle;
            border-bottom: 1px solid #f0f3f0;
        }

        .orders-table tbody tr:hover {
            background: #fbfcfb;
        }

        .order-id {
            font-weight: 800;
            color: #0b0;
        }

        .status-pill {
            display: inline-flex;
            align-items: center;
            border-radius: 30px;
            padding: 5px 9px;
            font-size: 10px;
            font-weight: 800;
            white-space: nowrap;
            text-transform: capitalize;
        }

        .status-pill.pending {
            background: #fff5e5;
            color: #9b6a1b;
        }

        .status-pill.confirmed,
        .status-pill.preparing {
            background: #edf1ff;
            color: #5869ad;
        }

        .status-pill.ready {
            background: #e8f5ed;
            color: #28774e;
        }

        .status-pill.out_for_delivery {
            background: #eaf3ff;
            color: #285f9b;
        }

        .delivery-admin-panel {
            --delivery-ink: #183629;
            --delivery-muted: #78877d;
            margin-top: 18px;
            padding: 20px;
            border: 1px solid #dce9df;
            border-radius: 18px;
            background: linear-gradient(145deg, #f8fcf9 0%, #ffffff 68%);
            box-shadow: 0 10px 28px rgba(26, 69, 43, .055);
        }

        .delivery-panel-heading {
            padding-bottom: 17px;
            border-bottom: 1px solid #0b0;
        }

        .delivery-panel-icon {
            width: 44px;
            height: 44px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex: 0 0 44px;
            border-radius: 14px;
            color: #18764d;
            background: #e8f5ed;
            font-size: 20px;
        }

        .delivery-eyebrow {
            color: #7a8b80;
            font-size: 9px;
            letter-spacing: .13em;
            font-weight: 850;
        }

        .delivery-panel-title {
            color: var(--delivery-ink);
            font-size: 17px;
            font-weight: 850;
            letter-spacing: -.025em;
            margin-top: 2px;
        }

        .delivery-panel-subtitle {
            color: var(--delivery-muted);
            font-size: 11px;
            margin-top: 3px;
            line-height: 1.5;
        }

        .delivery-progress-summary {
            padding: 17px 0 12px;
        }

        .delivery-progress-label {
            color: #77887c;
            font-size: 9px;
            letter-spacing: .12em;
            font-weight: 850;
        }

        .delivery-progress-caption {
            color: #7c8a80;
            font-size: 11px;
            margin-top: 3px;
        }

        .delivery-progress-percent {
            color: #17764c;
            font-size: 20px;
            letter-spacing: -.04em;
        }

        .delivery-progress-track {
            height: 7px;
            background: #e8efe9;
            border-radius: 30px;
            overflow: hidden;
        }

        .delivery-progress-track span {
            display: block;
            height: 100%;
            border-radius: inherit;
            background: linear-gradient(90deg, #27875a, #72b98a);
            transition: width .25s ease;
        }

        .delivery-visual-stepper {
            display: grid;
            grid-template-columns: repeat(6, minmax(0, 1fr));
            gap: 8px;
            padding: 13px 0 19px;
        }

        .delivery-visual-step {
            min-width: 0;
            display: flex;
            flex-direction: column;
            align-items: flex-start;
            gap: 4px;
            color: #9aa79e;
        }

        .delivery-visual-step-icon {
            width: 30px;
            height: 30px;
            border: 1px solid #dce5de;
            border-radius: 50%;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            background: #f1f4f2;
            color: #8a988e;
            font-size: 13px;
        }

        .delivery-visual-step-label {
            color: #68796e;
            font-size: 10px;
            font-weight: 800;
        }

        .delivery-visual-step-description {
            color: #9aa69d;
            font-size: 9px;
            line-height: 1.35;
        }

        .delivery-visual-step.is-done .delivery-visual-step-icon {
            color: #fff;
            border-color: #218354;
            background: #218354;
        }

        .delivery-visual-step.is-done .delivery-visual-step-label {
            color: #23764d;
        }

        .delivery-visual-step.is-current .delivery-visual-step-icon {
            color: #1c744c;
            border: 2px solid #268659;
            background: #e9f5ed;
            box-shadow: 0 0 0 4px rgba(38, 134, 89, .09);
        }

        .delivery-visual-step.is-current .delivery-visual-step-label {
            color: #174f36;
        }

        .delivery-info-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 9px;
        }

        .delivery-info-card {
            min-width: 0;
            display: flex;
            align-items: flex-start;
            gap: 9px;
            padding: 11px;
            border: 1px solid #e8efe9;
            border-radius: 12px;
            background: rgba(255, 255, 255, .86);
        }

        .delivery-info-wide {
            grid-column: span 1;
        }

        .delivery-info-icon {
            width: 29px;
            height: 29px;
            flex: 0 0 29px;
            display: inline-flex;
            justify-content: center;
            align-items: center;
            border-radius: 9px;
            color: #27784f;
            background: #eef6f0;
            font-size: 13px;
        }

        .delivery-info-card>div {
            min-width: 0;
            display: flex;
            flex-direction: column;
            gap: 2px;
        }

        .delivery-info-label {
            color: #87958b;
            font-size: 8px;
            font-weight: 850;
            letter-spacing: .1em;
        }

        .delivery-info-card strong {
            color: #294233;
            font-size: 11px;
            font-weight: 800;
            overflow-wrap: anywhere;
        }

        .delivery-info-link,
        .delivery-info-muted {
            color: #86948a;
            font-size: 10px;
            text-decoration: none;
            overflow-wrap: anywhere;
        }

        .delivery-info-link:hover {
            color: #176c47;
            text-decoration: underline;
        }

        .delivery-payment-state {
            font-size: 9px;
            font-weight: 800;
        }

        .delivery-cod-due {
            margin-top: 12px;
            padding: 11px 13px;
            border: 1px solid #f0dfb9;
            border-radius: 11px;
            background: #fff9ed;
            color: #83611d;
            font-size: 11px;
        }

        .delivery-cod-receipt {
            margin-top: 12px;
            display: flex;
            align-items: flex-start;
            gap: 10px;
            padding: 12px;
            border: 1px solid #d5eadc;
            border-radius: 12px;
            background: #eff8f1;
            color: #266a46;
        }

        .delivery-cod-receipt-icon {
            font-size: 19px;
        }

        .delivery-cod-receipt strong {
            display: block;
            font-size: 11px;
        }

        .delivery-cod-receipt .small {
            color: #557a63;
            font-size: 10px;
        }

        .delivery-next-action {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 14px;
            margin-top: 15px;
            padding: 14px;
            border: 1px solid #e0ebe3;
            border-radius: 13px;
            background: #fff;
        }

        .delivery-next-copy {
            display: flex;
            flex-direction: column;
            gap: 3px;
        }

        .delivery-next-copy strong {
            color: #264433;
            font-size: 12px;
        }

        .delivery-next-copy span {
            color: #849187;
            font-size: 10px;
        }

        .delivery-next-button {
            border-radius: 999px;
            padding: 9px 16px;
            font-size: 11px;
            font-weight: 800;
            box-shadow: 0 5px 13px rgba(25, 117, 72, .13);
        }

        .delivery-next-button:disabled {
            opacity: .65;
            cursor: wait;
        }

        .delivery-feedback {
            flex-basis: 100%;
            padding: 8px 10px;
            border-radius: 9px;
            font-size: 10px;
        }

        .delivery-feedback.is-success {
            color: #216a43;
            background: #eaf6ee;
        }

        .delivery-feedback.is-error {
            color: #98423d;
            background: #fff0ef;
        }

        .delivery-activity {
            margin-top: 16px;
            padding-top: 15px;
            border-top: 1px solid #0b0;
        }

        .delivery-activity-heading {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 11px;
        }

        .delivery-activity-heading strong {
            display: block;
            color: #294233;
            font-size: 12px;
            margin-top: 2px;
        }

        .delivery-activity-count {
            padding: 4px 8px;
            border-radius: 20px;
            color: #65766b;
            background: #f0f4f1;
            font-size: 9px;
            font-weight: 800;
        }

        .delivery-activity-list {
            list-style: none;
            margin: 0;
            padding: 0;
            display: grid;
            gap: 10px;
        }

        .delivery-activity-item {
            display: flex;
            align-items: flex-start;
            gap: 9px;
        }

        .delivery-activity-dot {
            flex: 0 0 25px;
            width: 25px;
            height: 25px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
            color: #27784f;
            background: #edf6ef;
            font-size: 11px;
        }

        .delivery-activity-item>div {
            display: flex;
            flex-direction: column;
            gap: 2px;
        }

        .delivery-activity-item strong {
            color: #344c3c;
            font-size: 10px;
        }

        .delivery-activity-item span:not(.delivery-activity-dot) {
            color: #839087;
            font-size: 9px;
        }

        .delivery-activity-item small {
            color: #849087;
            font-size: 9px;
            line-height: 1.4;
        }

        .delivery-activity-empty {
            color: #89958c;
            font-size: 10px;
            margin: 0;
        }

        /* Premium COD cash-collection dialog */
        .cod-settlement-dialog {
            width: min(540px, calc(100% - 28px));
            max-width: none;
            max-height: min(92vh, 780px);
            margin: auto;
            padding: 0;
            overflow: auto;
            border: 0;
            border-radius: 22px;
            background: transparent;
            color: #24392d;
            box-shadow: 0 28px 90px rgba(10, 31, 19, .30);
        }

        .cod-settlement-dialog::backdrop {
            background: rgba(9, 25, 16, .62);
            backdrop-filter: blur(5px);
        }

        .cod-settlement-dialog[open] {
            animation: codSettlementEnter .22s ease-out both;
        }

        @keyframes codSettlementEnter {
            from {
                opacity: 0;
                transform: translateY(12px) scale(.985);
            }

            to {
                opacity: 1;
                transform: translateY(0) scale(1);
            }
        }

        .cod-settlement-shell {
            overflow: hidden;
            border: 1px solid rgba(255, 255, 255, .72);
            border-radius: 22px;
            background: #fff;
        }

        .cod-settlement-header {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 16px;
            padding: 23px 24px 20px;
            background: linear-gradient(135deg, #f2f8f3 0%, #fbfcf8 58%, #fff8e9 100%);
            border-bottom: 1px solid #eaf0ea;
        }

        .cod-settlement-brand {
            display: flex;
            align-items: flex-start;
            gap: 13px;
            min-width: 0;
        }

        .cod-settlement-icon {
            display: inline-flex;
            flex: 0 0 48px;
            width: 48px;
            height: 48px;
            align-items: center;
            justify-content: center;
            border-radius: 15px;
            color: #8d6826;
            background: #fff0cc;
            box-shadow: inset 0 0 0 1px #f0dfb8;
            font-size: 21px;
        }

        .cod-settlement-eyebrow {
            display: block;
            margin: 1px 0 5px;
            color: #779080;
            font-size: 9px;
            font-weight: 900;
            letter-spacing: .13em;
        }

        .cod-settlement-header h3 {
            margin: 0 0 5px;
            color: #203a2b;
            font-size: 20px;
            line-height: 1.2;
            font-weight: 850;
            letter-spacing: -.035em;
        }

        .cod-settlement-header p {
            margin: 0;
            max-width: 360px;
            color: #76857a;
            font-size: 12px;
            line-height: 1.5;
        }

        .cod-settlement-close {
            flex: 0 0 34px;
            width: 34px;
            height: 34px;
            border: 1px solid #e3ebe4;
            border-radius: 11px;
            color: #718176;
            background: rgba(255, 255, 255, .82);
            transition: background .15s ease, color .15s ease, transform .15s ease;
        }

        .cod-settlement-close:hover {
            color: #263d30;
            background: #fff;
            transform: rotate(4deg);
        }

        .cod-settlement-content {
            padding: 21px 24px 18px;
        }

        .cod-settlement-total {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 14px;
            padding: 17px 19px;
            border: 1px solid #245c40;
            border-radius: 16px;
            color: #fff;
            background: linear-gradient(120deg, #174b32 0%, #236644 72%, #2d7650 100%);
            box-shadow: 0 8px 20px rgba(25, 91, 57, .14);
        }

        .cod-settlement-total-copy {
            display: flex;
            flex-direction: column;
            gap: 3px;
        }

        .cod-settlement-total-copy>span {
            color: #c2ddca;
            font-size: 9px;
            font-weight: 900;
            letter-spacing: .14em;
        }

        .cod-settlement-total-copy strong {
            color: #fff;
            font-size: 34px;
            line-height: 1.1;
            font-weight: 900;
            letter-spacing: -.055em;
            font-variant-numeric: tabular-nums;
        }

        .cod-settlement-total-copy small {
            color: #d5e8da;
            font-size: 10px;
        }

        .cod-settlement-cash-icon {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 48px;
            height: 48px;
            border: 1px solid rgba(255, 255, 255, .19);
            border-radius: 15px;
            color: #f7dfaa;
            background: rgba(255, 255, 255, .10);
            font-size: 23px;
        }

        .cod-settlement-hint {
            display: flex;
            align-items: flex-start;
            gap: 9px;
            margin: 14px 0 18px;
            padding: 10px 12px;
            border: 1px solid #f0e5c9;
            border-radius: 11px;
            color: #806a3d;
            background: #fffbf1;
            font-size: 10px;
            line-height: 1.55;
        }

        .cod-settlement-hint i {
            flex: 0 0 auto;
            margin-top: 1px;
            color: #b28a3f;
        }

        .cod-settlement-fields {
            display: grid;
            grid-template-columns: minmax(0, 1fr);
            gap: 14px;
        }

        .cod-settlement-field {
            display: grid;
            gap: 6px;
        }

        .cod-settlement-field>label {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            margin: 0;
            color: #405548;
            font-size: 11px;
            font-weight: 850;
        }

        .cod-settlement-field>label span {
            color: #98a39b;
            font-size: 9px;
            font-weight: 800;
            letter-spacing: .08em;
        }

        .cod-settlement-field>small {
            color: #929d95;
            font-size: 10px;
        }

        .cod-settlement-input-wrap {
            display: flex;
            align-items: center;
            min-height: 48px;
            border: 1px solid #dce8df;
            border-radius: 12px;
            background: #fff;
            transition: border-color .15s ease, box-shadow .15s ease;
        }

        .cod-settlement-input-wrap:focus-within {
            border-color: #36855c;
            box-shadow: 0 0 0 3px rgba(54, 133, 92, .10);
        }

        .cod-settlement-input-wrap>span {
            padding-left: 14px;
            color: #789080;
            font-size: 16px;
            font-weight: 800;
        }

        .cod-settlement-input-wrap input {
            width: 100%;
            min-width: 0;
            height: 46px;
            padding: 0 13px 0 7px;
            border: 0;
            outline: 0;
            color: #244331;
            background: transparent;
            font-size: 17px;
            font-weight: 850;
            font-variant-numeric: tabular-nums;
        }

        .cod-settlement-field>input[type="text"] {
            width: 100%;
            min-height: 45px;
            padding: 10px 13px;
            border: 1px solid #dce8df;
            border-radius: 11px;
            outline: 0;
            color: #294334;
            background: #fff;
            font-size: 12px;
            transition: border-color .15s ease, box-shadow .15s ease;
        }

        .cod-settlement-field>input[type="text"]:focus {
            border-color: #36855c;
            box-shadow: 0 0 0 3px rgba(54, 133, 92, .10);
        }

        .cod-settlement-field input::placeholder {
            color: #aab4ad;
        }

        .cod-settlement-confirm {
            display: flex;
            align-items: flex-start;
            gap: 11px;
            margin-top: 18px;
            padding: 13px 14px;
            border: 1px solid #dcebe0;
            border-radius: 13px;
            background: #f5faf6;
            cursor: pointer;
        }

        .cod-settlement-confirm>input {
            position: absolute;
            width: 1px;
            height: 1px;
            opacity: 0;
        }

        .cod-settlement-confirm-mark {
            display: inline-flex;
            flex: 0 0 22px;
            width: 22px;
            height: 22px;
            align-items: center;
            justify-content: center;
            margin-top: 1px;
            border: 1.5px solid #b8cabe;
            border-radius: 7px;
            color: transparent;
            background: #fff;
            transition: all .15s ease;
        }

        .cod-settlement-confirm>input:checked+.cod-settlement-confirm-mark {
            border-color: #21804d;
            color: #fff;
            background: #21804d;
        }

        .cod-settlement-confirm>input:focus-visible+.cod-settlement-confirm-mark {
            outline: 3px solid rgba(33, 128, 77, .2);
            outline-offset: 2px;
        }

        .cod-settlement-confirm-copy {
            display: flex;
            flex-direction: column;
            gap: 3px;
        }

        .cod-settlement-confirm-copy strong {
            color: #31513d;
            font-size: 11px;
            font-weight: 850;
        }

        .cod-settlement-confirm-copy small {
            color: #829087;
            font-size: 10px;
            line-height: 1.5;
        }

        .cod-settlement-feedback {
            margin-top: 12px;
            padding: 10px 12px;
            border: 1px solid #f1d4d1;
            border-radius: 10px;
            color: #963e38;
            background: #fff5f4;
            font-size: 11px;
            line-height: 1.5;
        }

        .cod-settlement-footer {
            display: flex;
            flex-direction: column;
            gap: 13px;
            padding: 14px 24px 20px;
            border-top: 1px solid #edf2ee;
            background: #fcfdfc;
        }

        .cod-settlement-secure {
            display: flex;
            align-items: center;
            gap: 7px;
            color: #839187;
            font-size: 9px;
        }

        .cod-settlement-secure i {
            color: #3b8960;
            font-size: 12px;
        }

        .cod-settlement-actions {
            display: flex;
            justify-content: flex-end;
            gap: 9px;
        }

        .cod-settlement-cancel,
        .cod-settlement-submit {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            min-height: 42px;
            padding: 10px 16px;
            border-radius: 999px;
            font-size: 11px;
            font-weight: 850;
            transition: transform .15s ease, box-shadow .15s ease, background .15s ease;
        }

        .cod-settlement-cancel {
            border: 1px solid #dfe8e1;
            color: #617267;
            background: #fff;
        }

        .cod-settlement-cancel:hover {
            color: #314b3b;
            background: #f5f8f5;
        }

        .cod-settlement-submit {
            border: 1px solid #1d6b42;
            color: #fff;
            background: linear-gradient(135deg, #23814f, #17653e);
            box-shadow: 0 6px 14px rgba(24, 108, 65, .16);
        }

        .cod-settlement-submit:hover {
            color: #fff;
            background: linear-gradient(135deg, #1d7548, #145b37);
            box-shadow: 0 8px 18px rgba(24, 108, 65, .22);
            transform: translateY(-1px);
        }

        .cod-settlement-submit:disabled {
            opacity: .65;
            cursor: wait;
            transform: none;
        }

        @media (max-width: 575px) {
            .cod-settlement-dialog {
                width: calc(100% - 18px);
                max-height: 94vh;
                border-radius: 17px;
            }

            .cod-settlement-shell {
                border-radius: 17px;
            }

            .cod-settlement-header {
                padding: 18px 17px 16px;
                gap: 9px;
            }

            .cod-settlement-icon {
                flex-basis: 42px;
                width: 42px;
                height: 42px;
                border-radius: 13px;
            }

            .cod-settlement-header h3 {
                font-size: 17px;
            }

            .cod-settlement-header p {
                font-size: 11px;
            }

            .cod-settlement-content {
                padding: 16px 17px;
            }

            .cod-settlement-total {
                padding: 14px 15px;
            }

            .cod-settlement-total-copy strong {
                font-size: 30px;
            }

            .cod-settlement-footer {
                padding: 13px 17px 16px;
            }

            .cod-settlement-actions {
                display: grid;
                grid-template-columns: 1fr 1.5fr;
            }

            .cod-settlement-cancel,
            .cod-settlement-submit {
                padding: 10px 11px;
                font-size: 10px;
            }
        }

        @media (prefers-reduced-motion: reduce) {
            .cod-settlement-dialog[open] {
                animation: none;
            }

            .cod-settlement-close,
            .cod-settlement-confirm-mark,
            .cod-settlement-cancel,
            .cod-settlement-submit {
                transition: none;
            }
        }

        .delivery-admin-panel[aria-busy="true"] {
            opacity: .78;
            pointer-events: none;
        }

        @media (max-width: 900px) {
            .delivery-visual-stepper {
                grid-template-columns: repeat(3, minmax(0, 1fr));
                row-gap: 13px;
            }

            .delivery-info-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }

        @media (max-width: 575px) {
            .delivery-admin-panel {
                padding: 14px;
            }

            .delivery-visual-stepper {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }

            .delivery-info-grid {
                grid-template-columns: 1fr;
            }

            .delivery-info-wide {
                grid-column: auto;
            }

            .delivery-next-action {
                align-items: stretch;
            }

            .delivery-next-button {
                width: 100%;
            }
        }

        .status-pill.completed,
        .status-pill.paid {
            background: #e8f5ed;
            color: #20744d;
        }

        .status-pill.cancelled,
        .status-pill.failed,
        .status-pill.declined,
        .status-pill.expired {
            background: #fff0ef;
            color: #a74c45;
        }

        .status-pill.unpaid {
            background: #fff5e5;
            color: #9b6a1b;
        }

        .status-pill.review_required {
            background: #f3eafa;
            color: #8055a3;
        }

        .items-link {
            color: #176b4b;
            font-weight: 800;
            text-decoration: none;
        }

        .items-link:hover {
            color: #104d38;
            text-decoration: underline;
        }

        .order-sub-link {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            margin-top: 3px;
            color: #7b887f;
            font-size: 10px;
            font-weight: 700;
            text-decoration: none;
        }

        .order-sub-link:hover {
            color: #176b4b;
        }

        .status-pill.compact {
            min-width: 42px;
            justify-content: center;
            padding: 4px 7px;
            font-size: 9px;
            letter-spacing: .25px;
        }

        .orders-table tfoot td {
            padding: 14px 13px;
            background: #f5f8f5;
            border-top: 2px solid #dce8df;
            color: #0b0;
            font-size: 12px;
            font-weight: 800;
        }

        .orders-table tfoot .grand-total {
            color: #176b4b;
            font-size: 15px;
            white-space: nowrap;
        }

        .orders-pagination {
            padding: 13px 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 10px;
        }

        .orders-pagination .pagination {
            margin: 0;
        }

        .orders-pagination-info {
            color: #7c8980;
            font-size: 11px;
        }

        .orders-filter .wide-search {
            grid-column: span 2;
        }

        .orders-filter .per-page-select {
            min-width: 90px;
        }

        @media(max-width:1100px) {
            .orders-filter {
                grid-template-columns: repeat(3, minmax(0, 1fr));
            }
        }

        @media(max-width:700px) {
            .orders-summary {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }

            .orders-filter {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }

            .orders-filter-stack {
                padding: 13px;
            }

            .orders-filter-panel {
                padding: 13px;
            }

            .orders-filter .wide-search {
                grid-column: 1/-1;
            }

        }

        /* -----------------------------------------------------------------
           Order cards: compact, responsive, and theme-aware.
           The shared date filter and all existing order actions stay intact.
        ------------------------------------------------------------------ */
        .orders-page {
            --orders-surface: #ffffff;
            --orders-surface-soft: #f7faf8;
            --orders-ink: #24372c;
            --orders-muted: #78877e;
            --orders-line: #e5ece7;
            --orders-accent: #176b4b;
        }

        .orders-card-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 15px;
            padding: 0 18px 18px;
        }

        .order-card {
            min-width: 0;
            overflow: hidden;
            border: 1px solid var(--orders-line);
            border-radius: 18px;
            background: var(--orders-surface);
            color: var(--orders-ink);
            box-shadow: 0 8px 24px rgba(25, 65, 42, .055);
            transition: border-color .18s ease, box-shadow .18s ease, transform .18s ease;
        }

        .order-card:hover {
            border-color: color-mix(in srgb, var(--orders-accent) 32%, var(--orders-line));
            box-shadow: 0 13px 30px rgba(25, 65, 42, .09);
            transform: translateY(-2px);
        }

        .order-card-summary {
            padding: 16px 17px 14px;
            cursor: pointer;
            outline: none;
        }

        .order-card-summary:focus-visible {
            box-shadow: inset 0 0 0 2px #64a77f;
        }

        .order-card-head,
        .order-card-state,
        .order-card-customer-row,
        .order-card-context,
        .order-card-actions,
        .order-card-action-buttons {
            display: flex;
            align-items: center;
        }

        .order-card-head {
            justify-content: space-between;
            align-items: flex-start;
            gap: 12px;
        }

        .order-card-reference {
            display: grid;
            gap: 3px;
            min-width: 0;
        }

        .order-card-reference-label {
            color: var(--orders-muted);
            font-size: 9px;
            font-weight: 900;
            letter-spacing: .12em;
        }

        .order-card-reference strong {
            color: var(--orders-accent);
            font: 900 21px/1.1 'Manrope', sans-serif;
            letter-spacing: -.045em;
        }

        .order-card-date {
            color: var(--orders-muted);
            font-size: 10px;
            font-weight: 650;
        }

        .orders-page .order-card-queue-badge {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            width: max-content;
            max-width: 100%;
            margin-top: 2px;
            padding: 5px 9px;
            border: 1px solid #cfe7d7;
            border-radius: 999px;
            background: #edf8f0;
            color: #176b43;
            font-size: 10px;
            font-weight: 900;
            letter-spacing: .045em;
            line-height: 1.2;
        }

        .orders-page .order-details-queue-label {
            display: inline-block;
            margin-left: 5px;
            color: #21804e;
            font-size: .62em;
            font-weight: 800;
            letter-spacing: 0;
            vertical-align: middle;
        }

        .order-card-state {
            justify-content: flex-end;
            flex-wrap: wrap;
            gap: 6px;
        }

        .order-card-customer-row {
            gap: 10px;
            min-width: 0;
            margin-top: 16px;
            padding: 12px 0;
            border-top: 1px solid var(--orders-line);
            border-bottom: 1px solid var(--orders-line);
        }

        .order-card-avatar {
            width: 36px;
            height: 36px;
            flex: 0 0 36px;
            display: grid;
            place-items: center;
            border: 1px solid color-mix(in srgb, var(--orders-accent) 15%, var(--orders-line));
            border-radius: 12px;
            background: color-mix(in srgb, var(--orders-accent) 9%, var(--orders-surface));
            color: var(--orders-accent);
            font-size: 16px;
        }

        .order-card-customer-copy {
            display: grid;
            gap: 2px;
            flex: 1;
            min-width: 0;
        }

        .order-card-customer-copy strong {
            overflow: hidden;
            color: var(--orders-ink);
            font-size: 12px;
            font-weight: 850;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .order-card-customer-copy span {
            overflow: hidden;
            color: var(--orders-muted);
            font-size: 10px;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .order-card-expand-label {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            flex: 0 0 auto;
            color: var(--orders-muted);
            font-size: 10px;
            font-weight: 800;
        }

        .order-card-expand-label i {
            transition: transform .18s ease;
        }

        .order-card-summary[aria-expanded="true"] .order-card-expand-label i {
            transform: rotate(180deg);
        }

        .order-card-metrics {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 8px;
            margin-top: 12px;
        }

        .order-card-metric {
            min-width: 0;
            padding: 10px 11px;
            border: 1px solid var(--orders-line);
            border-radius: 12px;
            background: var(--orders-surface-soft);
        }

        .order-card-metric span {
            display: block;
            color: var(--orders-muted);
            font-size: 9px;
            font-weight: 850;
            letter-spacing: .04em;
            text-transform: uppercase;
        }

        .order-card-metric strong {
            display: block;
            overflow: hidden;
            margin-top: 5px;
            color: var(--orders-ink);
            font: 850 16px/1.1 'Manrope', sans-serif;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .order-card-metric.discount strong { color: #c25a51; }
        .order-card-metric.final {
            border-color: color-mix(in srgb, var(--orders-accent) 24%, var(--orders-line));
            background: color-mix(in srgb, var(--orders-accent) 7%, var(--orders-surface));
        }
        .order-card-metric.final strong { color: var(--orders-accent); }

        .order-card-context {
            flex-wrap: wrap;
            gap: 7px 12px;
            margin-top: 12px;
            color: var(--orders-muted);
            font-size: 10px;
            font-weight: 650;
        }

        .order-card-context > span { min-width: 0; }

        .order-source-chip {
            display: inline-flex;
            align-items: center;
            padding: 4px 8px;
            border: 1px solid var(--orders-line);
            border-radius: 999px;
            font-size: 9px;
            font-weight: 850;
        }

        .order-source-chip.website {
            border-color: #c7dafa;
            background: #edf4ff;
            color: #315f9d;
        }

        .order-source-chip.pos {
            border-color: #c9e5d2;
            background: #edf8f0;
            color: #27734a;
        }

        .order-card-actions {
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 10px;
            padding: 11px 16px;
            border-top: 1px solid var(--orders-line);
            background: var(--orders-surface-soft);
        }

        .order-card-review-state { min-width: 0; }
        .order-no-review {
            border: 1px solid var(--orders-line);
            background: var(--orders-surface) !important;
            color: var(--orders-muted) !important;
        }
        .order-correction-count {
            color: var(--orders-accent);
            font-size: 10px;
            font-weight: 850;
        }

        .order-card-action-buttons {
            justify-content: flex-end;
            flex-wrap: wrap;
            gap: 6px;
        }

        .order-card-action-buttons .btn {
            min-height: 32px;
            border-radius: 9px;
            font-size: 10px;
            font-weight: 800;
        }

        .order-details-button {
            background: var(--orders-surface);
        }

        .order-card-details {
            padding: 0 12px 12px;
            border-top: 1px solid var(--orders-line);
            background: var(--orders-surface-soft);
        }

        .order-card-details .order-items-panel {
            margin: 12px 0 0;
            padding: 14px;
            border-color: var(--orders-line);
            background: var(--orders-surface);
        }

        .order-details-heading {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            flex-wrap: wrap;
            gap: 12px;
            margin-bottom: 12px;
        }

        .order-details-heading > div:first-child { display: grid; gap: 3px; }
        .order-details-heading strong { color: var(--orders-ink); font-size: 12px; font-weight: 900; }
        .order-details-heading span { color: var(--orders-muted); font-size: 10px; }
        .order-details-totals { display: flex; flex-wrap: wrap; gap: 7px 14px; }
        .order-details-totals span { color: var(--orders-muted); font-size: 10px; }
        .order-details-totals strong { color: var(--orders-ink); margin-left: 3px; }

        .order-card-details .order-line-table { color: var(--orders-ink); }
        .order-card-details .order-line-table thead th {
            background: var(--orders-surface-soft);
            color: var(--orders-muted);
            border-color: var(--orders-line);
            font-size: 9px;
            white-space: nowrap;
        }
        .order-card-details .order-line-table tbody td {
            border-color: var(--orders-line);
            color: var(--orders-ink);
            font-size: 10px;
        }

        .order-review-history {
            padding: 12px;
            border: 1px solid var(--orders-line);
            border-radius: 12px;
            background: var(--orders-surface-soft);
            color: var(--orders-ink);
        }
        .order-review-event {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 10px;
            padding: 9px 0;
        }
        .order-review-event.has-divider { border-bottom: 1px solid var(--orders-line); }

        .orders-filter-summary {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 10px;
            padding: 12px 18px 0;
        }
        .orders-filter-summary-label { color: var(--orders-muted); font-size: 10px; font-weight: 800; }
        .orders-filter-summary-values { display: flex; align-items: center; flex-wrap: wrap; gap: 7px; }
        .orders-filter-summary-values span {
            padding: 6px 9px;
            border: 1px solid var(--orders-line);
            border-radius: 9px;
            background: var(--orders-surface-soft);
            color: var(--orders-muted);
            font-size: 10px;
        }
        .orders-filter-summary-values strong { color: var(--orders-ink); margin-left: 3px; }

        .orders-empty-state {
            grid-column: 1 / -1;
            display: grid;
            justify-items: center;
            gap: 7px;
            padding: 54px 18px;
            border: 1px dashed var(--orders-line);
            border-radius: 16px;
            background: var(--orders-surface-soft);
            color: var(--orders-muted);
            text-align: center;
        }
        .orders-empty-state > span { color: var(--orders-accent); font-size: 30px; }
        .orders-empty-state strong { color: var(--orders-ink); font-size: 13px; }
        .orders-empty-state p { margin: 0; font-size: 11px; }

        html[data-cc-theme="dark"] .orders-page {
            --orders-surface: var(--cc-theme-surface, #171e1a);
            --orders-surface-soft: var(--cc-theme-surface-muted, #202923);
            --orders-ink: var(--cc-theme-text, #e7eee9);
            --orders-muted: var(--cc-theme-muted, #a4b1a8);
            --orders-line: var(--cc-theme-border, #34443a);
            --orders-accent: #75c99a;
        }

        html[data-cc-theme="dark"] .orders-page .orders-panel,
        html[data-cc-theme="dark"] .orders-page .order-card,
        html[data-cc-theme="dark"] .orders-page .order-card-details .order-items-panel {
            background: var(--orders-surface) !important;
            border-color: var(--orders-line) !important;
            color: var(--orders-ink) !important;
        }

        html[data-cc-theme="dark"] .orders-page .orders-panel-title,
        html[data-cc-theme="dark"] .orders-page .orders-stat-label,
        html[data-cc-theme="dark"] .orders-page .orders-stat-value,
        html[data-cc-theme="dark"] .orders-page .order-card-customer-copy strong,
        html[data-cc-theme="dark"] .orders-page .order-card-metric.final strong,
        html[data-cc-theme="dark"] .orders-page .order-details-totals strong {
            color: var(--orders-ink) !important;
        }

        html[data-cc-theme="dark"] .orders-page .orders-stat.pending .orders-stat-value { color: #e6bd75 !important; }
        html[data-cc-theme="dark"] .orders-page .orders-stat.completed .orders-stat-value { color: #80d5a2 !important; }
        html[data-cc-theme="dark"] .orders-page .orders-stat.revenue .orders-stat-value { color: #a7b8ff !important; }
        html[data-cc-theme="dark"] .orders-page .orders-live-indicator { color: var(--orders-muted) !important; }

        html[data-cc-theme="dark"] .orders-page .order-card-actions,
        html[data-cc-theme="dark"] .orders-page .order-card-details,
        html[data-cc-theme="dark"] .orders-page .order-card-metric,
        html[data-cc-theme="dark"] .orders-page .orders-filter-summary-values span,
        html[data-cc-theme="dark"] .orders-page .orders-empty-state,
        html[data-cc-theme="dark"] .orders-page .order-review-history {
            background: var(--orders-surface-soft) !important;
            border-color: var(--orders-line) !important;
            color: var(--orders-ink) !important;
        }

        html[data-cc-theme="dark"] .orders-page .order-card-reference strong,
        html[data-cc-theme="dark"] .orders-page .order-card-customer-copy strong,
        html[data-cc-theme="dark"] .orders-page .order-card-metric strong,
        html[data-cc-theme="dark"] .orders-page .order-details-heading strong,
        html[data-cc-theme="dark"] .orders-page .orders-filter-summary-values strong,
        html[data-cc-theme="dark"] .orders-page .orders-empty-state strong {
            color: var(--orders-ink) !important;
        }

        html[data-cc-theme="dark"] .orders-page .admin-date-filter-panel,
        html[data-cc-theme="dark"] .orders-page .orders-filter-panel {
            border-color: var(--orders-line) !important;
            background: var(--orders-surface-soft) !important;
            color: var(--orders-ink) !important;
        }

        html[data-cc-theme="dark"] .orders-page .admin-date-filter-title,
        html[data-cc-theme="dark"] .orders-page .orders-filter-title,
        html[data-cc-theme="dark"] .orders-page .orders-filter-field label {
            color: var(--orders-ink) !important;
        }

        html[data-cc-theme="dark"] .orders-page .admin-date-filter-hint,
        html[data-cc-theme="dark"] .orders-page .orders-filter-heading .text-muted {
            color: var(--orders-muted) !important;
        }

        html[data-cc-theme="dark"] .orders-page .admin-date-preset,
        html[data-cc-theme="dark"] .orders-page .admin-date-field input,
        html[data-cc-theme="dark"] .orders-page .orders-filter-panel .form-control,
        html[data-cc-theme="dark"] .orders-page .orders-filter-panel .form-select {
            border-color: var(--orders-line) !important;
            background: var(--orders-surface) !important;
            color: var(--orders-ink) !important;
        }

        html[data-cc-theme="dark"] .orders-page .admin-date-preset.is-active {
            background: #176b4b !important;
            border-color: #176b4b !important;
            color: #fff !important;
        }

        html[data-cc-theme="dark"] .orders-page .order-card-details .order-line-table thead th,
        html[data-cc-theme="dark"] .orders-page .order-card-details .order-line-table tbody td {
            background: var(--orders-surface-soft) !important;
            border-color: var(--orders-line) !important;
            color: var(--orders-ink) !important;
        }

        @media(max-width:1100px) {
            .orders-card-grid { grid-template-columns: 1fr; }
        }

        @media(max-width:700px) {
            .orders-card-grid { padding: 0 12px 12px; gap: 12px; }
            .order-card-summary { padding: 14px; }
            .order-card-actions { padding: 10px 12px; }
            .order-card-action-buttons { width: 100%; justify-content: flex-start; }
            .order-card-metric { padding: 9px 8px; }
            .order-card-metric strong { font-size: 14px; }
            .orders-filter-summary { padding: 10px 12px 0; }
            .orders-filter-summary-values { width: 100%; }
        }

        @media(prefers-reduced-motion: reduce) {
            .order-card, .order-card-expand-label i { transition: none !important; }
        }

        /* Aura Order Cards — richer surfaces, stronger hierarchy, quieter borders. */
        .orders-page .order-card {
            --order-status-accent: #4d9b70;
            position: relative;
            isolation: isolate;
            border: 1px solid color-mix(in srgb, var(--orders-accent) 18%, var(--orders-line));
            border-radius: 23px;
            background:
                radial-gradient(circle at 100% 0%, color-mix(in srgb, var(--order-status-accent) 10%, transparent) 0, transparent 42%),
                linear-gradient(145deg, var(--orders-surface) 0%, color-mix(in srgb, var(--orders-surface) 95%, var(--orders-accent)) 100%);
            box-shadow: 0 14px 34px rgba(22, 55, 37, .075), 0 2px 7px rgba(22, 55, 37, .035);
            transition: transform .2s ease, box-shadow .2s ease, border-color .2s ease;
        }
        .orders-page .order-card::before {
            content: "";
            position: absolute;
            z-index: 0;
            inset: 17px auto 17px 0;
            width: 4px;
            border-radius: 0 6px 6px 0;
            background: linear-gradient(180deg, color-mix(in srgb, var(--order-status-accent) 65%, white), var(--order-status-accent));
            box-shadow: 0 0 18px color-mix(in srgb, var(--order-status-accent) 28%, transparent);
            pointer-events: none;
        }
        .orders-page .order-card[data-order-status="pending"] { --order-status-accent: #d49a3b; }
        .orders-page .order-card[data-order-status="confirmed"] { --order-status-accent: #4c91c7; }
        .orders-page .order-card[data-order-status="preparing"] { --order-status-accent: #b27acb; }
        .orders-page .order-card[data-order-status="ready"] { --order-status-accent: #279eaa; }
        .orders-page .order-card[data-order-status="out_for_delivery"] { --order-status-accent: #568bd4; }
        .orders-page .order-card[data-order-status="completed"] { --order-status-accent: #4caa76; }
        .orders-page .order-card[data-order-status="cancelled"] { --order-status-accent: #ce6863; }
        .orders-page .order-card:hover {
            border-color: color-mix(in srgb, var(--order-status-accent) 48%, var(--orders-line));
            box-shadow: 0 20px 42px rgba(22, 55, 37, .12), 0 4px 12px rgba(22, 55, 37, .045);
            transform: translateY(-3px);
        }
        .orders-page .order-card-summary,
        .orders-page .order-card-actions {
            position: relative;
            z-index: 1;
        }
        .orders-page .order-card-summary { padding: 19px 19px 16px 21px; }
        .orders-page .order-card-reference-label {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            color: var(--orders-muted);
            font-size: 9px;
            letter-spacing: .15em;
        }
        .orders-page .order-card-reference strong {
            color: var(--orders-ink);
            font-size: 25px;
            letter-spacing: -.055em;
        }
        .orders-page .order-card-state { gap: 7px; }
        .orders-page .order-card-state .status-pill {
            min-height: 25px;
            padding: 5px 9px;
            border: 1px solid transparent;
            border-radius: 999px;
            font-size: 9px;
            font-weight: 900;
            letter-spacing: .045em;
            box-shadow: inset 0 1px 0 rgba(255,255,255,.24);
        }
        .orders-page .order-card-state .status-pill.pending { background: #fff4de; border-color: #f0dfb8; color: #956617; }
        .orders-page .order-card-state .status-pill.confirmed { background: #eaf3ff; border-color: #d5e5f8; color: #356caa; }
        .orders-page .order-card-state .status-pill.preparing { background: #f5edfa; border-color: #e8d9f1; color: #8955a2; }
        .orders-page .order-card-state .status-pill.ready { background: #e6f7f7; border-color: #cceaea; color: #147b83; }
        .orders-page .order-card-state .status-pill.out_for_delivery { background: #eaf1ff; border-color: #d5e1fa; color: #456fb2; }
        .orders-page .order-card-state .status-pill.completed,
        .orders-page .order-card-state .status-pill.paid { background: #e7f6ec; border-color: #ccebd6; color: #267a4a; }
        .orders-page .order-card-state .status-pill.cancelled { background: #fff0ef; border-color: #f1d5d2; color: #a84943; }
        .orders-page .order-card-state .status-pill.unpaid { background: #fff4de; border-color: #f0dfb8; color: #956617; }
        .orders-page .order-card-customer-row {
            margin-top: 17px;
            padding: 11px 12px;
            border: 1px solid color-mix(in srgb, var(--order-status-accent) 16%, var(--orders-line));
            border-radius: 15px;
            background: color-mix(in srgb, var(--orders-surface-soft) 78%, transparent);
        }
        .orders-page .order-card-avatar {
            width: 40px;
            height: 40px;
            flex-basis: 40px;
            border: 1px solid color-mix(in srgb, var(--order-status-accent) 25%, var(--orders-line));
            border-radius: 14px;
            background: linear-gradient(145deg, color-mix(in srgb, var(--order-status-accent) 18%, var(--orders-surface)), color-mix(in srgb, var(--order-status-accent) 7%, var(--orders-surface-soft)));
            color: var(--order-status-accent);
            font-size: 18px;
        }
        .orders-page .order-card-customer-copy strong { font-size: 13px; font-weight: 900; }
        .orders-page .order-card-customer-copy span { font-size: 10px; }
        .orders-page .order-card-expand-label {
            padding: 6px 9px;
            border: 1px solid var(--orders-line);
            border-radius: 999px;
            background: var(--orders-surface);
            color: var(--orders-accent);
            font-size: 9px;
            font-weight: 900;
            white-space: nowrap;
        }
        .orders-page .order-card-expand-label i { font-size: 11px; }
        .orders-page .order-card-summary[aria-expanded="true"] .order-card-expand-label i { transform: rotate(180deg); }
        .orders-page .order-card-metrics { gap: 9px; margin-top: 13px; }
        .orders-page .order-card-metric {
            padding: 11px 12px;
            border: 1px solid var(--orders-line);
            border-radius: 14px;
            background: linear-gradient(145deg, var(--orders-surface-soft), color-mix(in srgb, var(--orders-surface-soft) 78%, var(--orders-accent)));
        }
        .orders-page .order-card-metric span { font-size: 8px; letter-spacing: .09em; }
        .orders-page .order-card-metric strong { margin-top: 6px; font-size: 17px; }
        .orders-page .order-card-metric.discount { background: linear-gradient(145deg, #fff7f5, #fffdfc); border-color: #f3e3df; }
        .orders-page .order-card-metric.discount strong { color: #bd5d53; }
        .orders-page .order-card-metric.final {
            border-color: color-mix(in srgb, var(--order-status-accent) 35%, var(--orders-line));
            background: linear-gradient(145deg, color-mix(in srgb, var(--order-status-accent) 12%, var(--orders-surface)), color-mix(in srgb, var(--order-status-accent) 5%, var(--orders-surface-soft)));
        }
        .orders-page .order-card-metric.final strong { color: var(--order-status-accent); font-size: 19px; }
        .orders-page .order-card-context { gap: 8px; margin-top: 13px; }
        .orders-page .order-card-context > span:not(.order-source-chip) {
            display: inline-flex;
            align-items: center;
            padding: 5px 8px;
            border: 1px solid var(--orders-line);
            border-radius: 8px;
            background: color-mix(in srgb, var(--orders-surface-soft) 78%, transparent);
            font-size: 9px;
        }
        .orders-page .order-source-chip { padding: 5px 9px; }
        .orders-page .order-card-actions {
            gap: 9px;
            padding: 12px 16px 13px 21px;
            border-top: 1px solid color-mix(in srgb, var(--orders-line) 70%, transparent);
            background: linear-gradient(100deg, var(--orders-surface-soft), color-mix(in srgb, var(--order-status-accent) 5%, var(--orders-surface-soft)));
        }
        .orders-page .order-card-action-buttons .btn {
            min-height: 34px;
            padding: 7px 11px;
            border-radius: 10px;
            font-size: 10px;
            font-weight: 850;
            box-shadow: 0 2px 5px rgba(12, 35, 22, .045);
        }
        .orders-page .order-details-button {
            border: 1px solid color-mix(in srgb, var(--orders-accent) 30%, var(--orders-line));
            background: var(--orders-surface);
            color: var(--orders-accent);
        }
        .orders-page .order-details-button:hover { background: var(--orders-accent); color: #fff; }

        /* Order details open in a focused native modal instead of expanding the card. */
        .orders-page dialog.order-details-dialog {
            position: fixed;
            inset: 0;
            width: min(1080px, calc(100vw - 38px));
            max-width: none;
            max-height: calc(100dvh - 38px);
            margin: auto;
            padding: 0;
            overflow: visible;
            border: 0;
            border-radius: 24px;
            background: transparent;
            color: var(--orders-ink);
        }
        .orders-page dialog.order-details-dialog::backdrop {
            background: rgba(8, 16, 11, .68);
            -webkit-backdrop-filter: blur(7px);
            backdrop-filter: blur(7px);
        }
        .order-details-modal-shell {
            display: flex;
            flex-direction: column;
            max-height: calc(100dvh - 38px);
            overflow: hidden;
            border: 1px solid var(--orders-line);
            border-radius: 24px;
            background: var(--orders-surface);
            color: var(--orders-ink);
            box-shadow: 0 32px 100px rgba(0, 0, 0, .30);
            animation: orderDetailsEnter .2s ease-out both;
        }
        @keyframes orderDetailsEnter {
            from { opacity: 0; transform: translateY(12px) scale(.99); }
            to { opacity: 1; transform: translateY(0) scale(1); }
        }
        .order-details-modal-top {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 18px;
            padding: 19px 22px 16px;
            border-bottom: 1px solid var(--orders-line);
            background: linear-gradient(115deg, color-mix(in srgb, var(--orders-accent) 11%, var(--orders-surface)), var(--orders-surface));
        }
        .order-details-modal-heading { display: grid; gap: 4px; min-width: 0; }
        .order-details-eyebrow { color: var(--orders-accent); font-size: 9px; font-weight: 950; letter-spacing: .16em; }
        .order-details-modal-heading h2 { margin: 0; color: var(--orders-ink); font: 900 23px/1.1 'Manrope', sans-serif; letter-spacing: -.045em; }
        .order-details-modal-heading p { margin: 2px 0 0; color: var(--orders-muted); font-size: 10px; font-weight: 650; }
        .order-details-modal-heading p span { padding: 0 4px; }
        .order-details-close {
            display: grid;
            width: 38px;
            height: 38px;
            flex: 0 0 38px;
            place-items: center;
            border: 1px solid var(--orders-line);
            border-radius: 12px;
            background: var(--orders-surface);
            color: var(--orders-muted);
            font-size: 14px;
            transition: background .16s ease, color .16s ease, border-color .16s ease;
        }
        .order-details-close:hover { border-color: var(--orders-accent); background: var(--orders-accent); color: #fff; }
        .order-details-modal-summary {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 10px;
            padding: 13px 20px;
            border-bottom: 1px solid var(--orders-line);
            background: var(--orders-surface-soft);
        }
        .order-details-total-tile { display: grid; gap: 4px; min-width: 0; padding: 10px 12px; border: 1px solid var(--orders-line); border-radius: 13px; background: var(--orders-surface); }
        .order-details-total-tile span { color: var(--orders-muted); font-size: 9px; font-weight: 850; letter-spacing: .06em; text-transform: uppercase; }
        .order-details-total-tile strong { color: var(--orders-ink); font: 900 17px/1.1 'Manrope', sans-serif; }
        .order-details-total-tile.discount strong { color: #c25a51; }
        .order-details-total-tile.final { border-color: color-mix(in srgb, var(--orders-accent) 34%, var(--orders-line)); background: color-mix(in srgb, var(--orders-accent) 7%, var(--orders-surface)); }
        .order-details-total-tile.final strong { color: var(--orders-accent); }
        .order-details-modal-body { min-height: 0; overflow: auto; overscroll-behavior: contain; padding: 17px 20px 22px; }
        .order-details-modal-body .order-items-panel { margin: 0; padding: 0; border: 0; border-radius: 0; background: transparent; box-shadow: none; }
        .order-details-modal-body .order-line-table { color: var(--orders-ink); }
        .order-details-modal-body .order-line-table thead th { padding: 11px 10px; background: var(--orders-surface-soft); color: var(--orders-muted); border-color: var(--orders-line); font-size: 9px; font-weight: 900; white-space: nowrap; }
        .order-details-modal-body .order-line-table tbody td { padding: 10px; border-color: var(--orders-line); color: var(--orders-ink); font-size: 10px; }
        .order-details-modal-body .table-responsive { overflow: auto; border: 1px solid var(--orders-line); border-radius: 14px; }
        .order-details-dialog .order-review-history { margin-top: 15px; }
        .order-details-dialog .order-review-history > .d-flex { color: var(--orders-ink); }
        .order-details-dialog .order-review-event .small { overflow-wrap: anywhere; }
        html[data-cc-theme="dark"] .orders-page .order-card {
            background:
                radial-gradient(circle at 100% 0%, color-mix(in srgb, var(--order-status-accent) 13%, transparent) 0, transparent 44%),
                linear-gradient(145deg, #19231d 0%, #1d2a22 100%) !important;
            box-shadow: 0 16px 38px rgba(0, 0, 0, .23), 0 2px 8px rgba(0, 0, 0, .16);
        }
        html[data-cc-theme="dark"] .orders-page .order-card:hover { box-shadow: 0 22px 46px rgba(0, 0, 0, .32); }
        html[data-cc-theme="dark"] .orders-page .order-card-customer-row,
        html[data-cc-theme="dark"] .orders-page .order-card-metric,
        html[data-cc-theme="dark"] .orders-page .order-card-context > span:not(.order-source-chip),
        html[data-cc-theme="dark"] .orders-page .order-card-expand-label,
        html[data-cc-theme="dark"] .orders-page .order-details-close,
        html[data-cc-theme="dark"] .order-details-total-tile {
            border-color: var(--orders-line) !important;
            background: #202d25 !important;
            color: var(--orders-ink) !important;
        }
        html[data-cc-theme="dark"] .orders-page .order-card-metric.discount { background: #302321 !important; border-color: #4a302e !important; }
        html[data-cc-theme="dark"] .orders-page .order-card-metric.discount strong { color: #ee9b90 !important; }
        html[data-cc-theme="dark"] .orders-page .order-card-metric.final,
        html[data-cc-theme="dark"] .order-details-total-tile.final { background: #20382b !important; border-color: #355b43 !important; }
        html[data-cc-theme="dark"] .orders-page .order-card-actions,
        html[data-cc-theme="dark"] .order-details-modal-summary { border-color: var(--orders-line); background: linear-gradient(100deg, #1d2922, #202e25); }
        html[data-cc-theme="dark"] .orders-page .order-card-state .status-pill.pending { background: #3c3020; border-color: #5a4729; color: #f0c477; }
        html[data-cc-theme="dark"] .orders-page .order-card-state .status-pill.confirmed,
        html[data-cc-theme="dark"] .orders-page .order-card-state .status-pill.out_for_delivery { background: #20364c; border-color: #2e4f6d; color: #9cc9f3; }
        html[data-cc-theme="dark"] .orders-page .order-card-state .status-pill.preparing { background: #392b43; border-color: #554064; color: #d2a9e8; }
        html[data-cc-theme="dark"] .orders-page .order-card-state .status-pill.ready { background: #1d3b3d; border-color: #2b5b5e; color: #8bd6d9; }
        html[data-cc-theme="dark"] .orders-page .order-card-state .status-pill.completed,
        html[data-cc-theme="dark"] .orders-page .order-card-state .status-pill.paid { background: #203d2c; border-color: #315f42; color: #91d8aa; }
        html[data-cc-theme="dark"] .orders-page .order-card-state .status-pill.cancelled { background: #432727; border-color: #653636; color: #efa09a; }
        html[data-cc-theme="dark"] .orders-page .order-card-state .status-pill.unpaid { background: #3c3020; border-color: #5a4729; color: #f0c477; }
        html[data-cc-theme="dark"] .orders-page .order-details-button { background: #202d25; color: #9cdbb3; border-color: #3c6049; }
        html[data-cc-theme="dark"] .orders-page .order-details-button:hover { background: #176b4b; color: #fff; }
        html[data-cc-theme="dark"] .orders-page dialog.order-details-dialog { background: transparent !important; border-color: transparent !important; color: var(--orders-ink) !important; }
        html[data-cc-theme="dark"] .orders-page dialog.order-details-dialog .order-details-modal-shell { background: var(--orders-surface); border-color: var(--orders-line); }
        html[data-cc-theme="dark"] .orders-page .order-details-modal-top { background: linear-gradient(115deg, #20372a, #19231d); border-color: var(--orders-line); }
        html[data-cc-theme="dark"] .orders-page .order-details-modal-body .order-line-table thead th,
        html[data-cc-theme="dark"] .orders-page .order-details-modal-body .order-line-table tbody td { background: #1c2821; border-color: var(--orders-line); color: var(--orders-ink); }

        @media(min-width:1550px) {
            .orders-card-grid { grid-template-columns: repeat(3, minmax(0, 1fr)); }
        }
        @media(max-width:700px) {
            .orders-page dialog.order-details-dialog { width: calc(100vw - 14px); max-height: calc(100dvh - 14px); border-radius: 17px; }
            .order-details-modal-shell { max-height: calc(100dvh - 14px); border-radius: 17px; }
            .order-details-modal-top { padding: 14px 14px 12px; }
            .order-details-modal-heading h2 { font-size: 19px; }
            .order-details-modal-summary { gap: 6px; padding: 9px; }
            .order-details-total-tile { padding: 8px; border-radius: 10px; }
            .order-details-total-tile span { font-size: 8px; }
            .order-details-total-tile strong { font-size: 13px; }
            .order-details-modal-body { padding: 12px 10px 16px; }
            .orders-page .order-card-summary { padding: 15px 13px 13px 16px; }
            .orders-page .order-card-actions { padding: 10px 11px 11px 16px; }
            .orders-page .order-card-metric { padding: 9px 8px; }
            .orders-page .order-card-metric strong { font-size: 14px; }
            .orders-page .order-card-metric.final strong { font-size: 16px; }
        }

        html[data-cc-theme="dark"] .orders-page .order-card-queue-badge {
            border-color: #365d45;
            background: #203c2a;
            color: #a9e1bb;
        }
        html[data-cc-theme="dark"] .orders-page .order-details-queue-label {
            color: #a9e1bb;
        }
    </style>
@endpush

@section('content')
    @php
        $orderStatuses = ['pending', 'confirmed', 'preparing', 'ready', 'out_for_delivery', 'completed', 'cancelled'];
    @endphp
    <div class="orders-page">
        @if (session('success'))
            <div class="alert alert-success alert-dismissible fade show mb-0" role="alert">
                {{ session('success') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif
        @if (session('error'))
            <div class="alert alert-danger alert-dismissible fade show mb-0" role="alert">
                {{ session('error') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif
        @if ($errors->any())
            <div class="alert alert-danger mb-0">{{ $errors->first() }}</div>
        @endif

        <section class="orders-summary">
            <div class="orders-stat">
                <div class="orders-stat-label">Total orders</div>
                <div class="orders-stat-value" data-summary-value="total">{{ number_format($summary['total'] ?? 0) }}</div>
            </div>
            <div class="orders-stat pending">
                <div class="orders-stat-label">Awaiting payment</div>
                <div class="orders-stat-value" data-summary-value="pending">{{ number_format($summary['pending'] ?? 0) }}
                </div>
            </div>
            <div class="orders-stat completed">
                <div class="orders-stat-label">Completed orders</div>
                <div class="orders-stat-value" data-summary-value="completed">
                    {{ number_format($summary['completed'] ?? 0) }}</div>
            </div>
            <div class="orders-stat revenue">
                <div class="orders-stat-label">Verified revenue today</div>
                <div class="orders-stat-value" data-summary-value="revenue_today">
                    ${{ number_format($summary['revenue_today'] ?? 0, 2) }}</div>
            </div>
        </section>

        <section class="orders-panel" data-live-orders data-live-url="{{ route('admin.orders.index', request()->query()) }}"
            data-current-page="{{ $orders->currentPage() }}">
            <div class="orders-panel-head">
                <div>
                    <h1 class="orders-panel-title">Order list</h1>
                    <div class="small text-muted mt-1">Review POS and website orders as individual cards. Open any order to inspect items, review markers, and fulfilment controls.
                    </div>
                    <div class="orders-live-indicator mt-2" aria-live="polite"><span class="orders-live-dot"></span><span
                            id="ordersLiveStatus">Live updates active · checking automatically</span></div>
                </div>
                <!-- <div class="d-flex align-items-center gap-3"><span class="small text-muted">{{ $orders->total() }} result(s)</span><a href="{{ route('admin.orders.create') }}" class="btn btn-success btn-sm fw-bold"><i class="bi bi-plus-lg me-1"></i> New order</a></div> -->
            </div>

            <form action="{{ route('admin.orders.index') }}" method="GET" id="ordersFilterForm">
                <div class="orders-filter-stack">
                    @include('admin.partials.date-filter-panel', [
                        'dateFilter' => $dateFilter,
                        'dateFromField' => 'start_date',
                        'dateToField' => 'end_date',
                        'dateFilterTitle' => 'Order date range',
                        'dateFilterHint' =>
                            'Filter orders by today, this week, this month, all time, or a custom date range.',
                    ])

                    <section class="orders-filter-panel" aria-labelledby="ordersOptionFilterTitle">
                        <div class="orders-filter-heading">
                            <h2 class="orders-filter-title" id="ordersOptionFilterTitle"><span class="orders-filter-icon"><i
                                        class="bi bi-sliders"></i></span>Order filters</h2>
                            <span class="small text-muted">Refine by staff member, customer, payment and status</span>
                        </div>
                        <div class="orders-filter">
                            <div class="orders-filter-field wide-search"><label for="ordersSearch">Search
                                    orders</label><input id="ordersSearch" class="form-control search-control"
                                    type="text" name="search"
                                    placeholder="Order ID, customer, phone, cashier, transaction..."
                                    value="{{ request('search') }}"></div>
                            <div class="orders-filter-field"><label for="ordersPaymentStatus">Payment status</label><select
                                    id="ordersPaymentStatus" class="form-select" name="payment_status">
                                    <option value="">All payments</option>
                                    <option value="paid" @selected(request('payment_status', request('status')) === 'paid')>Paid</option>
                                    <option value="unpaid" @selected(request('payment_status', request('status')) === 'unpaid')>Unpaid</option>
                                </select></div>
                            <div class="orders-filter-field"><label for="ordersOrderStatus">Order status</label><select
                                    id="ordersOrderStatus" class="form-select" name="order_status">
                                    <option value="">All order statuses</option>
                                    @foreach ($orderStatuses as $status)
                                        <option value="{{ $status }}" @selected(request('order_status') === $status)>
                                            {{ ucfirst(str_replace('_', ' ', $status)) }}</option>
                                    @endforeach
                                </select></div>
                            <div class="orders-filter-field"><label for="ordersSource">Order source</label><select
                                    id="ordersSource" class="form-select" name="source">
                                    <option value="">All sources</option>
                                    <option value="pos" @selected(request('source') === 'pos')>POS</option>
                                    <option value="website" @selected(request('source') === 'website')>Website</option>
                                </select></div>
                            <div class="orders-filter-field"><label for="ordersStaffRole">Staff role</label><select
                                    id="ordersStaffRole" class="form-select" name="staff_role">
                                    <option value="">All staff roles</option>
                                    <option value="admin" @selected(request('staff_role') === 'admin')>Administrator</option>
                                    <option value="cashier" @selected(request('staff_role') === 'cashier')>Cashier</option>
                                </select></div>
                            <div class="orders-filter-field"><label for="ordersStaffId">Staff member</label><select
                                    id="ordersStaffId" class="form-select" name="staff_id">
                                    <option value="">All staff members</option>
                                    @foreach ($staffMembers as $staff)
                                        <option value="{{ $staff->user_id }}" @selected((string) request('staff_id') === (string) $staff->user_id)>
                                            {{ $staff->name }} · {{ ucfirst($staff->role?->role_name ?? 'Staff') }}
                                        </option>
                                    @endforeach
                                </select></div>
                            <div class="orders-filter-field"><label for="ordersReviewStatus">Review marker</label><select
                                    id="ordersReviewStatus" class="form-select" name="review_status">
                                    <option value="">All orders</option>
                                    <option value="open" @selected(request('review_status') === 'open')>Needs attention</option>
                                    <option value="clear" @selected(request('review_status') === 'clear')>No open markers</option>
                                </select></div>
                            <div class="orders-filter-field"><label for="ordersSortBy">Sort by</label><select
                                    id="ordersSortBy" class="form-select" name="sort_by">
                                    <option value="order_date" @selected(request('sort_by', 'order_date') === 'order_date')>Order date</option>
                                    <option value="order_id" @selected(request('sort_by') === 'order_id')>Order number</option>
                                    <option value="final_price" @selected(request('sort_by') === 'final_price')>Final total</option>
                                </select></div>
                            <div class="orders-filter-field"><label for="ordersSortDirection">Sort
                                    direction</label><select id="ordersSortDirection" class="form-select"
                                    name="sort_dir">
                                    <option value="desc" @selected(request('sort_dir', 'desc') === 'desc')>Descending</option>
                                    <option value="asc" @selected(request('sort_dir') === 'asc')>Ascending</option>
                                </select></div>
                            <div class="orders-filter-field"><label for="ordersPerPage">Cards per page</label><select
                                    id="ordersPerPage" class="form-select per-page-select" name="per_page">
                                    <option value="10" @selected(($perPage ?? 10) === 10)>10 / page</option>
                                    <option value="25" @selected(($perPage ?? 10) === 25)>25 / page</option>
                                    <option value="50" @selected(($perPage ?? 10) === 50)>50 / page</option>
                                    <option value="100" @selected(($perPage ?? 10) === 100)>100 / page</option>
                                </select></div>
                            <div class="orders-filter-field d-flex align-items-end gap-2"><button type="submit"
                                    class="btn btn-success flex-grow-1"><i class="bi bi-funnel me-1"></i>Apply
                                    filters</button><a href="{{ route('admin.orders.index') }}"
                                    class="btn btn-outline-secondary">Reset</a></div>
                        </div>
                    </section>
                </div>
            </form>

            <div class="px-3 px-md-4 py-3 d-flex justify-content-end">
                @include('admin.partials.export-actions', ['exportType' => 'orders'])
            </div>
            <div class="orders-filter-summary">
                <span class="orders-filter-summary-label"><i class="bi bi-list-check me-1"></i><span data-filtered-order-count>{{ number_format($filteredOrderCount ?? 0) }}</span> matching orders · all pages</span>
                <div class="orders-filter-summary-values">
                    <span>Subtotal <strong data-filtered-order-subtotal>${{ number_format((float) ($filteredSubtotalTotal ?? 0), 2) }}</strong></span>
                    <span>Discount <strong data-filtered-order-discount>${{ number_format((float) ($filteredDiscountTotal ?? 0), 2) }}</strong></span>
                    <span>Final total <strong data-filtered-order-total>${{ number_format((float) ($filteredFinalTotal ?? 0), 2) }}</strong></span>
                </div>
            </div>
            <div class="orders-card-grid" id="ordersCardsContainer">
                @include('admin.partials.orders-cards', [
                    'orders' => $orders,
                    'orderStatuses' => $orderStatuses,
                ])
            </div>
            <div id="ordersPagination">
                @include('admin.partials.orders-pagination', ['orders' => $orders])
            </div>
        </section>
    </div>

@section('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const statusLabels = {
                pending: 'PEND',
                confirmed: 'CONF',
                preparing: 'PREP',
                ready: 'READY',
                out_for_delivery: 'DISP',
                completed: 'DONE',
                cancelled: 'CXL'
            };

            const showFeedback = (panel, message, isError = false) => {
                const feedback = panel?.querySelector('[data-delivery-feedback]');
                if (!feedback) return;
                feedback.hidden = false;
                feedback.className = 'delivery-feedback ' + (isError ? 'is-error' : 'is-success');
                feedback.textContent = message;
            };

            const updateSummaryBadges = (orderId, payload) => {
                const summaryRow = document.querySelector(`[data-order-row="${orderId}"]`);
                if (!summaryRow) return;

                summaryRow.dataset.currentOrderStatus = payload.order_status;
                summaryRow.closest('[data-order-card]')?.setAttribute('data-order-status', payload.order_status || 'pending');
                const orderBadge = summaryRow.querySelector('[data-order-status-label]');
                if (orderBadge) {
                    orderBadge.className = 'status-pill compact ' + (payload.order_status || 'pending');
                    orderBadge.textContent = statusLabels[payload.order_status] || String(payload
                        .order_status || '').slice(0, 5).toUpperCase();
                    orderBadge.title = 'Order status: ' + String(payload.order_status || '').replaceAll('_',
                        ' ');
                    orderBadge.setAttribute('aria-label', orderBadge.title);
                }

                const paymentBadge = summaryRow.querySelector('[data-payment-status-label]');
                if (paymentBadge) {
                    const paymentState = payload.is_paid ? 'paid' : 'unpaid';
                    paymentBadge.className = 'status-pill compact ' + paymentState;
                    paymentBadge.textContent = payload.is_paid ? 'PAID' : 'UNPD';
                    paymentBadge.title = 'Payment: ' + paymentState;
                    paymentBadge.setAttribute('aria-label', paymentBadge.title);
                }
            };

            const updateSummaryCards = (summary) => {
                if (!summary) return;
                Object.entries(summary).forEach(([key, value]) => {
                    const target = document.querySelector(`[data-summary-value="${key}"]`);
                    if (!target) return;
                    target.textContent = key === 'revenue_today' ?
                        '$' + Number(value || 0).toLocaleString(undefined, {
                            minimumFractionDigits: 2,
                            maximumFractionDigits: 2
                        }) :
                        Number(value || 0).toLocaleString();
                });
            };

            // Keep the card grid mounted while either the order-details modal or its
            // nested COD settlement dialog is open. The live poll refreshes after both close.
            let deferredOrdersRefresh = false;
            const hasOpenOrderDialog = () => Boolean(document.querySelector(
                'dialog.order-details-dialog[open], dialog.cod-settlement-dialog[open]'));
            const flushDeferredOrdersRefresh = () => {
                if (!deferredOrdersRefresh || hasOpenOrderDialog()) return;
                deferredOrdersRefresh = false;
                window.setTimeout(() => {
                    if (typeof refreshOrders === 'function') refreshOrders();
                }, 350);
            };

            const openOrderDetails = (summary) => {
                const orderId = summary?.dataset.orderRow;
                const dialog = orderId ? document.getElementById(`order-items-${orderId}`) : null;
                if (!summary || !dialog || dialog.open) return;

                summary.setAttribute('aria-expanded', 'true');
                if (typeof dialog.showModal === 'function') {
                    dialog.addEventListener('close', () => {
                        summary.setAttribute('aria-expanded', 'false');
                        if (document.contains(summary)) summary.focus({ preventScroll: true });
                        flushDeferredOrdersRefresh();
                    }, { once: true });
                    dialog.showModal();
                } else {
                    dialog.setAttribute('open', 'open');
                }
            };

            const closeOrderDetails = (dialog) => {
                if (!dialog) return;
                if (typeof dialog.close === 'function' && dialog.open) {
                    dialog.close();
                    return;
                }
                dialog.removeAttribute('open');
                const orderId = dialog.id.replace('order-items-', '');
                document.querySelector(`[data-order-row="${orderId}"]`)?.setAttribute('aria-expanded', 'false');
                flushDeferredOrdersRefresh();
            };

            // Delegated events continue working after cards are refreshed by AJAX.
            document.addEventListener('click', (event) => {
                const closeButton = event.target.closest('[data-close-order-details]');
                if (closeButton) {
                    closeOrderDetails(closeButton.closest('dialog.order-details-dialog'));
                    return;
                }

                const detailBackdrop = event.target.closest('dialog.order-details-dialog');
                if (detailBackdrop && event.target === detailBackdrop) {
                    closeOrderDetails(detailBackdrop);
                    return;
                }

                const detailsButton = event.target.closest('[data-toggle-order-details]');
                if (detailsButton) {
                    const orderId = detailsButton.dataset.toggleOrderDetails;
                    const summary = document.querySelector(`[data-order-row="${orderId}"]`);
                    if (summary) openOrderDetails(summary);
                    return;
                }
                const row = event.target.closest('[data-order-row]');
                if (!row || event.target.closest('a,button,form,input,select,textarea,label,dialog')) return;
                openOrderDetails(row);
            });

            document.addEventListener('keydown', (event) => {
                const row = event.target.closest('[data-order-row]');
                if (!row || (event.key !== 'Enter' && event.key !== ' ')) return;
                if (event.target !== row && event.target.closest(
                        'a,button,form,input,select,textarea,label,dialog')) return;
                event.preventDefault();
                openOrderDetails(row);
            });

            // Accessible COD confirmation dialog (also handles panels inserted by AJAX).
            document.addEventListener('click', function(event) {
                const openButton = event.target.closest('[data-open-cod-dialog]');
                if (openButton) {
                    const dialog = document.getElementById(openButton.dataset.openCodDialog);
                    if (dialog && typeof dialog.showModal === 'function') {
                        if (!dialog.open) dialog.showModal();
                        window.setTimeout(() => dialog.querySelector('[data-cod-amount]')?.focus({
                            preventScroll: true
                        }), 30);
                    } else if (dialog) {
                        dialog.setAttribute('open', 'open');
                    }
                    return;
                }

                const closeButton = event.target.closest('[data-close-cod-dialog]');
                if (closeButton) {
                    const dialog = closeButton.closest('dialog');
                    if (dialog?.close) dialog.close();
                    else dialog?.removeAttribute('open');
                    flushDeferredOrdersRefresh();
                    return;
                }

                // Clicking the shaded backdrop closes the dialog; clicking its content does not.
                const backdropDialog = event.target.closest('dialog.cod-settlement-dialog');
                if (backdropDialog && event.target === backdropDialog) {
                    backdropDialog.close?.();
                    if (!backdropDialog.close) backdropDialog.removeAttribute('open');
                    flushDeferredOrdersRefresh();
                }
            });

            // Also catch the native Escape-key close path. The close event does not
            // bubble, so use capture to flush any table refresh deferred by the poll.
            document.addEventListener('close', function(event) {
                if (event.target?.matches?.('dialog.cod-settlement-dialog')) {
                    flushDeferredOrdersRefresh();
                }
            }, true);

            document.addEventListener('input', function(event) {
                if (!event.target.matches('[data-cod-amount], [name="cod_collection_note"]')) return;
                const dialog = event.target.closest('dialog');
                const feedback = dialog?.querySelector('[data-cod-dialog-feedback]');
                if (feedback) {
                    feedback.hidden = true;
                    feedback.textContent = '';
                }
            });

            // Save delivery status without reloading the page.
            document.addEventListener('submit', async function(event) {
                const form = event.target.closest('form[data-ajax-status-form]');
                if (!form) return;

                event.preventDefault();
                if (!form.reportValidity()) return;

                const panel = form.closest('[data-delivery-panel]');
                const orderId = form.dataset.orderId;
                const submitter = event.submitter || form.querySelector('[data-status-submit]');
                const originalButtonHtml = submitter?.innerHTML;

                if (submitter) {
                    submitter.disabled = true;
                    submitter.innerHTML =
                        '<span class="spinner-border spinner-border-sm me-2" aria-hidden="true"></span>Saving…';
                }
                if (panel) panel.setAttribute('aria-busy', 'true');

                try {
                    const response = await fetch(form.action, {
                        method: 'POST',
                        credentials: 'same-origin',
                        headers: {
                            'Accept': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest'
                        },
                        body: new FormData(form)
                    });

                    const payload = await response.json().catch(() => ({}));
                    if (!response.ok) {
                        const messages = payload.errors ?
                            Object.values(payload.errors).flat().join(' ') :
                            (payload.message || `Unable to update order (HTTP ${response.status}).`);
                        const activeDialog = submitter?.closest('dialog');
                        const dialogFeedback = activeDialog?.querySelector(
                            '[data-cod-dialog-feedback]');
                        if (dialogFeedback) {
                            dialogFeedback.textContent = messages;
                            dialogFeedback.hidden = false;
                        } else {
                            showFeedback(panel, messages, true);
                        }
                        return;
                    }

                    if (!payload.success || !payload.delivery_panel_html || !panel) {
                        showFeedback(panel, payload.message ||
                            'The order was saved, but the updated panel could not be rendered.',
                            true);
                        return;
                    }

                    const parsed = new DOMParser().parseFromString(payload.delivery_panel_html,
                        'text/html');
                    const updatedPanel = parsed.querySelector('[data-delivery-panel]');
                    if (!updatedPanel) {
                        showFeedback(panel,
                            'The server returned an incomplete delivery panel. Please try again.',
                            true);
                        return;
                    }

                    panel.replaceWith(updatedPanel);
                    // A successful COD handoff removes the now-completed dialog with its
                    // old panel. If a background order poll was deferred, refresh the table
                    // only after that successful replacement.
                    flushDeferredOrdersRefresh();
                    updateSummaryBadges(orderId, payload);
                    updateSummaryCards(payload.summary);
                    if (window.CoffeeCornerAdminApplyCounts && payload.action_counts) {
                        window.CoffeeCornerAdminApplyCounts(payload.action_counts);
                    }
                    showFeedback(updatedPanel, payload.message ||
                        'Delivery status updated successfully.');
                } catch (error) {
                    const activeDialog = submitter?.closest('dialog');
                    const dialogFeedback = activeDialog?.querySelector('[data-cod-dialog-feedback]');
                    if (dialogFeedback) {
                        dialogFeedback.textContent =
                            'Connection problem. The server did not confirm the update. Please try again.';
                        dialogFeedback.hidden = false;
                    } else {
                        showFeedback(panel,
                            'Connection problem. The server did not confirm the update. Please try again.',
                            true);
                    }
                } finally {
                    if (panel?.isConnected) panel.removeAttribute('aria-busy');
                    if (submitter && submitter.isConnected) {
                        submitter.disabled = false;
                        if (originalButtonHtml) submitter.innerHTML = originalButtonHtml;
                    }
                }
            });

            // Poll the current order query every 12 seconds. Order cards are refreshed
            // without a page reload; filters, expanded cards and pagination are respected.
            const liveRoot = document.querySelector('[data-live-orders]');
            let listPollBusy = false;
            const refreshOrders = async () => {
                if (!liveRoot || listPollBusy || document.visibilityState !== 'visible') return;
                listPollBusy = true;
                const liveStatus = document.getElementById('ordersLiveStatus');
                try {
                    const url = new URL(liveRoot.dataset.liveUrl || window.location.href, window.location
                        .origin);
                    url.searchParams.set('_live_poll', String(Date.now()));
                    const response = await fetch(url.toString(), {
                        credentials: 'same-origin',
                        cache: 'no-store',
                        headers: {
                            'Accept': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest'
                        }
                    });
                    if (!response.ok) throw new Error(`HTTP ${response.status}`);
                    const payload = await response.json();
                    updateSummaryCards(payload.summary);

                    const countNode = document.querySelector('[data-filtered-order-count]');
                    if (countNode && payload.filtered_order_count !== undefined) {
                        countNode.textContent = Number(payload.filtered_order_count).toLocaleString();
                    }
                    const updateMoneyTotal = (selector, value) => {
                        const node = document.querySelector(selector);
                        if (node && value !== undefined) {
                            node.textContent = '$' + Number(value || 0).toLocaleString(undefined, {
                                minimumFractionDigits: 2,
                                maximumFractionDigits: 2
                            });
                        }
                    };
                    updateMoneyTotal('[data-filtered-order-subtotal]', payload.filtered_subtotal_total);
                    updateMoneyTotal('[data-filtered-order-discount]', payload.filtered_discount_total);
                    updateMoneyTotal('[data-filtered-order-total]', payload.filtered_final_total);

                    if (payload.replace_table && payload.rows_html !== undefined) {
                        const openOrderDialog = document.querySelector('dialog.order-details-dialog[open]');
                        const openCodDialog = document.querySelector('dialog.cod-settlement-dialog[open]');
                        if (openOrderDialog || openCodDialog) {
                            // Replacing the card grid would detach the active dialog and its forms.
                            deferredOrdersRefresh = true;
                        } else {
                            const cardsContainer = document.getElementById('ordersCardsContainer');
                            if (cardsContainer) cardsContainer.innerHTML = payload.rows_html;
                            const pagination = document.getElementById('ordersPagination');
                            if (pagination && payload.pagination_html !== undefined) {
                                pagination.innerHTML = payload.pagination_html;
                            }
                        }
                    }

                    if (window.CoffeeCornerAdminApplyCounts && payload.action_counts) {
                        window.CoffeeCornerAdminApplyCounts(payload.action_counts);
                    }
                    if (liveStatus) {
                        const checked = payload.checked_at ? new Date(payload.checked_at) : new Date();
                        liveStatus.textContent = 'Live · updated ' + checked.toLocaleTimeString([], {
                            hour: '2-digit',
                            minute: '2-digit'
                        });
                    }
                } catch (error) {
                    if (liveStatus) liveStatus.textContent = 'Live updates reconnecting…';
                } finally {
                    listPollBusy = false;
                }
            };

            if (liveRoot) {
                window.setTimeout(refreshOrders, 2500);
                window.setInterval(refreshOrders, 12000);
            }
        });
    </script>
@endsection

@endsection
