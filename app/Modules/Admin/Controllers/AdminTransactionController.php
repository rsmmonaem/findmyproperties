<?php

namespace App\Modules\Admin\Controllers;

use App\Http\Controllers\Controller;
use App\Models\BusinessTransaction;
use App\Models\User;
use App\Modules\Admin\Services\TransactionGovernanceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminTransactionController extends Controller
{
    public function __construct(
        private readonly TransactionGovernanceService $txService,
    ) {}

    public function index(Request $request): View
    {
        $status = $request->string('status')->toString();
        $module = $request->string('module')->toString();
        $search = trim($request->string('q')->toString());

        $query = BusinessTransaction::query()
            ->with(['user:id,name,email', 'organization:id,name', 'ledgerEntries'])
            ->orderByDesc('transacted_at');

        if ($status !== '') {
            $query->where('status', $status);
        }
        if ($module !== '') {
            $query->where('source_module', $module);
        }
        if ($search !== '') {
            $needle = '%'.mb_strtolower($search).'%';
            $query->whereRaw('LOWER(reference) LIKE ?', [$needle]);
        }

        $summary = [
            'succeeded_total' => (float) BusinessTransaction::where('status', 'succeeded')->where('direction', 'credit')->sum('amount'),
            'reversed_total' => (float) BusinessTransaction::whereIn('status', ['reversed', 'refunded'])->sum('amount'),
            'pending_count' => BusinessTransaction::where('status', 'pending')->count(),
            'failed_count' => BusinessTransaction::where('status', 'failed')->count(),
        ];

        return view('admin.transactions', [
            'transactions' => $query->paginate(15)->withQueryString(),
            'summary' => $summary,
            'filters' => [
                'status' => $status,
                'module' => $module,
                'q' => $search,
            ],
        ]);
    }

    public function reverse(Request $request, BusinessTransaction $transaction): RedirectResponse
    {
        $validated = $request->validate([
            'reason' => ['required', 'string', 'min:5', 'max:500'],
        ]);

        /** @var User $admin */
        $admin = $request->user();
        $reversal = $this->txService->reverseTransaction($transaction, $validated['reason'], $admin, $request);

        return back()->with('status', "Transaction {$transaction->reference} reversed cleanly (Reversal ID: {$reversal->id}).");
    }
}
