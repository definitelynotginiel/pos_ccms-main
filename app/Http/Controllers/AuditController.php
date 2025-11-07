<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Inertia\Inertia;
use App\Models\AuditLog;
use App\Models\User;
use App\Models\CcmsRating;

class AuditController extends Controller
{
    public function index(Request $request)
    {
        // Get filter parameters
        $startDate = $request->get('start_date');
        $endDate = $request->get('end_date');
        $userId = $request->get('user_id');
        $transactionType = $request->get('transaction_type');
        $action = $request->get('action');
        // Build query using the new AuditLog model
        $query = AuditLog::with('user:id,name')
            ->dateRange($startDate, $endDate)
            ->byUser($userId);

        // Filter by transaction type if specified
        if ($transactionType) {
            $query->ofType($this->getTransactionTypeLabel($transactionType));
        }

        if ($action) {
            $query->where('action', $action);
        }

        // Get audit data
        $auditData = $query->latest()->get()->map(function($log) {
            return [
                'id' => $log->id,
                'transaction_code' => $log->transaction_code,
                'transaction_type' => $log->transaction_type,
                'description' => $log->description,
                'details' => $log->details, // ← This is now immutable snapshot!
                'user_name' => $log->user->name ?? 'System',
                'user_id' => $log->user_id,
                'created_at' => $log->created_at,
                'updated_at' => $log->updated_at,
                'action' => $log->action,
                'old_values' => $log->old_values,
                'new_values' => $log->new_values,
            ];
        });

        // Handle Customer Assessments separately (they don't use the trait)
        if (!$transactionType || $transactionType === 'ccms_rating') {
            $ccmsRatings = CcmsRating::with('ccmsUser:id,name')
                ->when($startDate, fn($q) => $q->whereDate('created_at', '>=', $startDate))
                ->when($endDate, fn($q) => $q->whereDate('created_at', '<=', $endDate))
                ->latest()
                ->get()
                ->map(function($item) {
                    $ratedUserName = $item->ccmsUser->name ?? 'Unknown User';
                    return [
                        'id' => $item->id,
                        'transaction_code' => "RATING-{$item->id}",
                        'transaction_type' => 'Customer Assessment',
                        'description' => "Customer rated '{$ratedUserName}'",
                        'details' => [
                            'customer_name' => $item->name,
                            'rated_user' => $ratedUserName,
                            'rating' => "{$item->rating}/5",
                            'comment' => $item->comment ?? 'No comment provided'
                        ],
                        'user_name' => $item->name,
                        'user_id' => null,
                        'created_at' => $item->created_at,
                        'updated_at' => $item->updated_at,
                        'action' => 'created',
                        'old_values' => null,
                        'new_values' => null,
                    ];
                });
            
            $auditData = $auditData->concat($ccmsRatings)->sortByDesc('created_at')->values();
        }

        // Get all users for filter dropdown
        $users = User::select('id', 'name')->orderBy('name')->get();

        // Get transaction types for filter
        $transactionTypes = [
            'product_information' => 'Product Information',
            'inventory' => 'Inventory Updates',
            'addstack' => 'Stock Additions',
            'selling_product' => 'Selling Products',
            'menu' => 'Menu Management',
            'order' => 'Order Processing',
            'void_order' => 'Void/Cancelled Orders',
            'user' => 'User Management',
            'ccms_user' => 'CCMS User Management',
            'ccms_target' => 'CCMS Target Setting',
            'ccms_rating' => 'Customer Assessments'
        ];

        // Summary statistics
        $summary = [
            'total_transactions' => $auditData->count(),
            'total_users_involved' => $auditData->pluck('user_id')->filter()->unique()->count(),
            'total_customer_assessments' => $auditData->where('transaction_type', 'Customer Assessment')->count(),
            'date_range' => [
                'start' => $startDate,
                'end' => $endDate
            ],
            'transaction_breakdown' => $auditData->groupBy('transaction_type')
                ->map(fn($group) => $group->count())
                ->toArray()
        ];

        return Inertia::render('audit/Index', [
            'auditData' => $auditData,
            'users' => $users,
            'transactionTypes' => $transactionTypes,
            'filters' => [
                'start_date' => $startDate,
                'end_date' => $endDate,
                'user_id' => $userId,
                'transaction_type' => $transactionType,
                'action' => $action
            ],
            'summary' => $summary
        ]);
    }

    public function export(Request $request)
    {
        // Get filter parameters
        $startDate = $request->get('start_date');
        $endDate = $request->get('end_date');
        $userId = $request->get('user_id');
        $transactionType = $request->get('transaction_type');
        $action = $request->get('action');

        // Build query
        $query = AuditLog::with('user:id,name')
            ->dateRange($startDate, $endDate)
            ->byUser($userId);

        if ($transactionType) {
            $query->ofType($this->getTransactionTypeLabel($transactionType));
        }

        if ($action) {
            $query->where('action', $action);
        }

        $auditData = $query->latest()->get()->map(function($log) {
            return [
                'transaction_code' => $log->transaction_code,
                'transaction_type' => $log->transaction_type,
                'description' => $log->description,
                'user_name' => $log->user->name ?? 'System',
                'created_at' => $log->created_at->format('Y-m-d H:i:s'),
                'action' => ucfirst($log->action),
            ];
        });

        // Handle Customer Assessments
        if (!$transactionType || $transactionType === 'ccms_rating') {
            $ccmsRatings = CcmsRating::with('ccmsUser:id,name')
                ->when($startDate, fn($q) => $q->whereDate('created_at', '>=', $startDate))
                ->when($endDate, fn($q) => $q->whereDate('created_at', '<=', $endDate))
                ->latest()
                ->get()
                ->map(function($item) {
                    $ratedUserName = $item->ccmsUser->name ?? 'Unknown User';
                    return [
                        'transaction_code' => "RATING-{$item->id}",
                        'transaction_type' => 'Customer Assessment',
                        'description' => "Customer rated '{$ratedUserName}'",
                        'user_name' => $item->name,
                        'created_at' => $item->created_at->format('Y-m-d H:i:s'),
                        'action' => 'Created',
                    ];
                });
            
            $auditData = $auditData->concat($ccmsRatings)->sortByDesc('created_at')->values();
        }

        // Generate PDF
        $pdf = app('dompdf.wrapper');
        
        $html = view()->file(resource_path('views/audit/pdf.blade.php'), [
            'auditData' => $auditData,
            'filters' => [
                'start_date' => $startDate,
                'end_date' => $endDate,
                'user_id' => $userId,
                'transaction_type' => $transactionType,
                'action' => $action
            ],
            'generated_at' => now()->format('Y-m-d H:i:s')
        ])->render();

        $pdf->loadHTML($html);
        $pdf->setPaper('A4', 'portrait');
        $pdf->setOption('enable-local-file-access', true);
        
        $filename = 'audit_trail_' . now()->format('Y-m-d_His') . '.pdf';
        
        return $pdf->download($filename);
    }

    /**
     * Helper method to convert filter key to transaction type label
     */
    private function getTransactionTypeLabel(string $key): string
    {
        $map = [
            'product_information' => 'Product Information',
            'inventory' => 'Inventory Update',
            'addstack' => 'Stock Addition',
            'selling_product' => 'Selling Product',
            'menu' => 'Menu Management',
            'order' => 'Order Processing',
            'void_order' => 'Void Order',
            'user' => 'User Management',
            'ccms_user' => 'CCMS User Management',
            'ccms_target' => 'CCMS Target Setting',
            'ccms_rating' => 'Customer Assessment'
        ];

        return $map[$key] ?? $key;
    }
}