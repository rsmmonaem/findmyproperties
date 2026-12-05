<?php

namespace App\Modules\AgentCustomers\Controllers;

use App\Http\Controllers\Controller;
use App\Models\AgentCustomer;
use App\Models\Area;
use App\Modules\AgentCustomers\Requests\StoreAgentCustomerRequest;
use App\Modules\AgentCustomers\Requests\UpdateAgentCustomerRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class AgentCustomerController extends Controller
{
    public function index(Request $request): View
    {
        $agent = $request->user();
        $search = trim((string) $request->query('search', ''));
        $customerType = (string) $request->query('customer_type', '');
        $status = (string) $request->query('status', '');

        $customers = AgentCustomer::query()
            ->where('agent_user_id', $agent->id)
            ->with(['preferredArea.district', 'buyer'])
            ->when($customerType !== '', fn ($q) => $q->where('customer_type', $customerType))
            ->when($status !== '', fn ($q) => $q->where('status', $status))
            ->when($search !== '', function ($q) use ($search): void {
                $q->where(function ($inner) use ($search): void {
                    $inner->where('name', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('requirements_notes', 'like', "%{$search}%");
                });
            })
            ->latest()
            ->paginate(12)
            ->withQueryString();

        $areas = Area::with('district')->where('is_active', true)->orderBy('name_en')->get();

        return view('agent.customers.index', [
            'customers' => $customers,
            'areas' => $areas,
            'search' => $search,
            'customerType' => $customerType,
            'status' => $status,
        ]);
    }

    public function store(StoreAgentCustomerRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $customer = AgentCustomer::create([
            'agent_user_id' => $request->user()->id,
            'customer_type' => $validated['customer_type'],
            'name' => $validated['name'],
            'phone' => $validated['phone'],
            'email' => $validated['email'] ?? null,
            'budget_min' => $validated['budget_min'] ?? null,
            'budget_max' => $validated['budget_max'] ?? null,
            'preferred_area_id' => $validated['preferred_area_id'] ?? null,
            'requirements_notes' => $validated['requirements_notes'] ?? null,
            'is_shared_with_seller' => (bool) ($validated['is_shared_with_seller'] ?? false),
            'status' => $validated['status'] ?? 'active',
        ]);

        return back()->with('status', "Private customer {$customer->name} added to your Agent CRM.");
    }

    public function update(UpdateAgentCustomerRequest $request, AgentCustomer $customer): RedirectResponse
    {
        Gate::authorize('update', $customer);

        $validated = $request->validated();
        $customer->update([
            'customer_type' => $validated['customer_type'],
            'name' => $validated['name'],
            'phone' => $validated['phone'],
            'email' => $validated['email'] ?? null,
            'budget_min' => $validated['budget_min'] ?? null,
            'budget_max' => $validated['budget_max'] ?? null,
            'preferred_area_id' => $validated['preferred_area_id'] ?? null,
            'requirements_notes' => $validated['requirements_notes'] ?? null,
            'is_shared_with_seller' => (bool) ($validated['is_shared_with_seller'] ?? false),
            'status' => $validated['status'] ?? $customer->status,
        ]);

        return back()->with('status', "Updated customer {$customer->name}.");
    }

    public function destroy(AgentCustomer $customer): RedirectResponse
    {
        Gate::authorize('delete', $customer);

        $name = $customer->name;
        $customer->delete();

        return back()->with('status', "Removed {$name} from your private customer list.");
    }
}
