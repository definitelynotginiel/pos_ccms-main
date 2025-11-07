<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Czaeyra's Audit Trail Report</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 0;
            padding: 20px;
            color: #333;
        }
        .header {
            text-align: center;
            border-bottom: 2px solid #213448;
            padding-bottom: 20px;
            margin-bottom: 30px;
        }
        .header h1 {
            color: #213448;
            margin: 0;
            font-size: 24px;
        }
        .header p {
            color: #666;
            margin: 5px 0;
        }
        .filters {
            background-color: #f8f9fa;
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 30px;
        }
        .filters h3 {
            margin-top: 0;
            color: #213448;
        }
        .filters-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 10px;
        }
        .filter-item {
            display: flex;
            justify-content: space-between;
        }
        .filter-item strong {
            color: #213448;
        }
        @page {
            margin: 15mm;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
            page-break-inside: auto;
        }
        th {
            background-color: #f97316;
            color: white;
            padding: 12px 8px;
            text-align: left;
            font-weight: bold;
            font-size: 11px;
        }
        td {
            padding: 10px 8px;
            border-bottom: 1px solid #ddd;
            font-size: 10px;
            vertical-align: top;
        }
        tr {
            page-break-inside: avoid;
            page-break-after: auto;
        }
        thead {
            display: table-header-group;
        }
        tr:nth-child(even) {
            background-color: #f8f9fa;
        }
        .transaction-type {
            display: inline-block;
            padding: 4px 8px;
            border-radius: 12px;
            font-size: 9px;
            font-weight: bold;
            white-space: nowrap;
        }
        .action-created { color: #16a34a; font-weight: bold; }
        .action-updated { color: #2563eb; font-weight: bold; }
        .action-deleted { color: #dc2626; font-weight: bold; }
        .type-product { background-color: #dbeafe; color: #1e40af; }
        .type-inventory { background-color: #dcfce7; color: #166534; }
        .type-stock { background-color: #fef3c7; color: #92400e; }
        .type-selling { background-color: #f3e8ff; color: #7c2d12; }
        .type-menu { background-color: #e0e7ff; color: #3730a3; }
        .type-order { background-color: #fee2e2; color: #991b1b; }
        .type-void { background-color: #fecaca; color: #7f1d1d; }
        .type-user { background-color: #f3f4f6; color: #374151; }
        .type-ccms { background-color: #fce7f3; color: #be185d; }
        .type-target { background-color: #fed7aa; color: #9a3412; }
        .type-rating { background-color: #ccfbf1; color: #134e4a; }
        .footer {
            margin-top: 30px;
            padding-top: 20px;
            border-top: 1px solid #ddd;
            text-align: center;
            color: #666;
            font-size: 10px;
        }
        .summary {
            background-color: #f8f9fa;
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
        }
        .summary h3 {
            margin-top: 0;
            color: #213448;
        }
        .summary-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 15px;
            margin-top: 10px;
        }
        .summary-item {
            text-align: center;
            padding: 10px;
            background-color: white;
            border-radius: 5px;
            border-left: 4px solid #f97316;
        }
        .summary-number {
            font-size: 18px;
            font-weight: bold;
            color: #213448;
        }
        .summary-label {
            font-size: 10px;
            color: #666;
            margin-top: 5px;
        }
    </style>
</head>
<body>
    <div class="header">
        <h1>Czaeyra's Audit Trail Report</h1>
        <p>Complete log of all system transactions and user assessments</p>
        <p>Generated on: {{ $generated_at }}</p>
    </div>

    <div class="filters">
        <h3>Applied Filters</h3>
        <div class="filters-grid">
            <div class="filter-item">
                <strong>Date Range:</strong>
                <span>{{ $filters['start_date'] ?? 'All time' }} - {{ $filters['end_date'] ?? 'Present' }}</span>
            </div>
            <div class="filter-item">
                <strong>Transaction Type:</strong>
                <span>{{ $filters['transaction_type'] ? ucfirst(str_replace('_', ' ', $filters['transaction_type'])) : 'All Types' }}</span>
            </div>
            <div class="filter-item">
                <strong>User Filter:</strong>
                <span>{{ $filters['user_id'] ? 'Specific User' : 'All Users' }}</span>
            </div>
            <div class="filter-item">
                <strong>Total Records:</strong>
                <span>{{ count($auditData) }}</span>
            </div>
        </div>
    </div>

    <div class="summary">
        <h3>Summary Statistics</h3>
        <div class="summary-grid">
            <div class="summary-item">
                <div class="summary-number">{{ count($auditData) }}</div>
                <div class="summary-label">Total Transactions</div>
            </div>
            <div class="summary-item">
                <div class="summary-number">{{ $auditData->pluck('user_name')->unique()->count() }}</div>
                <div class="summary-label">Unique Users</div>
            </div>
            <div class="summary-item">
                <div class="summary-number">{{ $auditData->where('transaction_type', 'Customer Assessment')->count() }}</div>
                <div class="summary-label">Customer Assessments</div>
            </div>
        </div>
    </div>

    <table>
        <thead>
            <tr>
                <th style="width: 5%;">Action</th>
                <th style="width: 15%;">Transaction Code</th>
                <th style="width: 18%;">Type</th>
                <th style="width: 35%;">Description</th>
                <th style="width: 12%;">User</th>
                <th style="width: 20%;">Date & Time</th>
            </tr>
        </thead>
        <tbody>
            @foreach($auditData as $record)
            <tr>
                 <td>
                    @php
                        $actionClass = match($record['action']) {
                            'Created' => 'action-created',
                            'Updated' => 'action-updated',
                            'Deleted' => 'action-deleted',
                            default => ''
                        };
                    @endphp
                    <span class="{{ $actionClass }}">
                        {{ $record['action'] }}
                    </span>
                </td>
                <td>{{ $record['transaction_code'] }}</td>
                <td>
                    @php
                        $typeClass = match($record['transaction_type']) {
                            'Product Information' => 'type-product',
                            'Inventory Update' => 'type-inventory',
                            'Stock Addition' => 'type-stock',
                            'Selling Product' => 'type-selling',
                            'Menu Management' => 'type-menu',
                            'Order Processing' => 'type-order',
                            'Void Order' => 'type-void',
                            'User Management' => 'type-user',
                            'CCMS User Management' => 'type-ccms',
                            'CCMS Target Setting' => 'type-target',
                            'Customer Assessment' => 'type-rating',
                            default => 'type-product'
                        };
                    @endphp
                    <span class="transaction-type {{ $typeClass }}">
                        {{ $record['transaction_type'] }}
                    </span>
                </td>
                <td>{{ $record['description'] }}</td>
                <td>{{ $record['user_name'] }}</td>
                <td>{{ $record['created_at'] }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>

    <div class="footer">
        <p>This report contains {{ count($auditData) }} transaction records.</p>
        <p>Generated by System Audit Trail Module - {{ config('app.name') }}</p>
        <p>Page generated on {{ $generated_at }}</p>
    </div>
</body>
</html>