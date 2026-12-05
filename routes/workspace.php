<?php

use App\Modules\AgentCustomers\Controllers\AgentCustomerController;
use App\Modules\Agents\Controllers\AgentAgreementController;
use App\Modules\Agents\Controllers\AgentDashboardController;
use App\Modules\Agents\Controllers\AgentMatchingController;
use App\Modules\BuyerRequirements\Controllers\BuyerWorkspaceController;
use App\Modules\CallsFollowups\Controllers\CallConsoleController;
use App\Modules\Deals\Controllers\AgentCommissionDealController;
use App\Modules\Employees\Controllers\EmployeeController;
use App\Modules\IdentityAuth\Controllers\AuthController;
use App\Modules\IdentityAuth\Controllers\NotificationController;
use App\Modules\Leads\Controllers\LeadController;
use App\Modules\Organizations\Controllers\OrganizationController;
use App\Modules\Organizations\Middleware\ResolveTenantOrganization;
use App\Modules\Personas\Controllers\PersonaController;
use App\Modules\Personas\Middleware\EnsureActivePersona;
use App\Modules\SellerCrm\Controllers\SellerCommissionController;
use App\Modules\SellerCrm\Controllers\SellerDashboardController;
use App\Modules\SellerCrm\Controllers\SellerPropertyController;
use Illuminate\Support\Facades\Route;

// Authentication
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1')->name('login.store');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:5,1')->name('register.store');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::post('/persona/switch', [PersonaController::class, 'switch'])->name('persona.switch');

    // Workspace Notifications
    Route::patch('/workspace/notifications/read-all', [NotificationController::class, 'markAllRead'])->name('workspace.notifications.read-all');
    Route::patch('/workspace/notifications/{notification}/read', [NotificationController::class, 'markRead'])->name('workspace.notifications.read');

    // Buyer Workspace
    Route::prefix('buyer')->name('buyer.')->group(function () {
        Route::get('/dashboard', [BuyerWorkspaceController::class, 'dashboard'])->name('dashboard');
        Route::post('/requirements', [BuyerWorkspaceController::class, 'storeRequirement'])->name('requirements.store');
        Route::patch('/requirements/{requirement}', [BuyerWorkspaceController::class, 'updateRequirement'])->name('requirements.update');
        Route::delete('/saved/{savedProperty}', [BuyerWorkspaceController::class, 'removeSavedProperty'])->name('saved.destroy');
    });

    // Multi-Tenant Seller CRM
    Route::prefix('crm')->name('crm.')
        ->middleware([EnsureActivePersona::class.':seller', ResolveTenantOrganization::class])
        ->group(function () {
            Route::post('/organization/switch', [OrganizationController::class, 'switch'])->name('organization.switch');
            Route::get('/dashboard', [SellerDashboardController::class, 'index'])->name('dashboard');

            // Seller Properties
            Route::get('/properties', [SellerPropertyController::class, 'index'])->name('properties.index');
            Route::get('/properties/create', [SellerPropertyController::class, 'create'])->name('properties.create');
            Route::post('/properties', [SellerPropertyController::class, 'store'])->name('properties.store');
            Route::get('/properties/{property}/edit', [SellerPropertyController::class, 'edit'])->name('properties.edit');
            Route::match(['put', 'patch'], '/properties/{property}', [SellerPropertyController::class, 'update'])->name('properties.update');
            Route::patch('/properties/{property}/status', [SellerPropertyController::class, 'updateStatus'])->name('properties.status');

            // Lead Pipeline
            Route::get('/leads', [LeadController::class, 'index'])->name('leads.index');
            Route::post('/leads', [LeadController::class, 'store'])->name('leads.store');
            Route::get('/leads/{lead}', [LeadController::class, 'show'])->name('leads.show');
            Route::patch('/leads/{lead}/stage', [LeadController::class, 'updateStage'])->name('leads.stage');
            Route::patch('/leads/{lead}/priority', [LeadController::class, 'updatePriority'])->name('leads.priority');
            Route::patch('/leads/{lead}/reassign', [LeadController::class, 'reassign'])->name('leads.reassign');
            Route::post('/leads/{lead}/notes', [LeadController::class, 'addNote'])->name('leads.notes');

            // Call & Follow-up Console
            Route::get('/calls', [CallConsoleController::class, 'index'])->name('calls.index');
            Route::post('/calls', [CallConsoleController::class, 'store'])->name('calls.store');
            Route::patch('/calls/{callTask}', [CallConsoleController::class, 'update'])->name('calls.update');
            Route::post('/appointments', [CallConsoleController::class, 'storeAppointment'])->name('appointments.store');
            Route::patch('/appointments/{appointment}', [CallConsoleController::class, 'updateAppointment'])->name('appointments.update');
            Route::patch('/followups/{followUpTask}', [CallConsoleController::class, 'updateFollowUp'])->name('followups.update');

            // Employees & RBAC
            Route::get('/employees', [EmployeeController::class, 'index'])->name('employees.index');
            Route::post('/employees', [EmployeeController::class, 'store'])->name('employees.store');
            Route::patch('/employees/{memberRecord}', [EmployeeController::class, 'update'])->name('employees.update');

            // Seller Commissions & Agreements
            Route::get('/commissions', [SellerCommissionController::class, 'index'])->name('commissions.index');
            Route::patch('/commissions/agreements/{agreement}/approve', [SellerCommissionController::class, 'approveAgreement'])->name('commissions.agreements.approve');
            Route::patch('/commissions/ledger/{entry}/approve', [SellerCommissionController::class, 'approveLedger'])->name('commissions.ledger.approve');
            Route::patch('/commissions/ledger/{entry}/pay', [SellerCommissionController::class, 'markPaidLedger'])->name('commissions.ledger.pay');
        });

    // Agent & Broker Workspace
    Route::prefix('agent')->name('agent.')
        ->middleware([EnsureActivePersona::class.':agent'])
        ->group(function () {
            Route::get('/dashboard', [AgentDashboardController::class, 'index'])->name('dashboard');
            Route::patch('/profile', [AgentDashboardController::class, 'updateProfile'])->name('profile.update');

            Route::get('/customers', [AgentCustomerController::class, 'index'])->name('customers.index');
            Route::post('/customers', [AgentCustomerController::class, 'store'])->name('customers.store');
            Route::patch('/customers/{customer}', [AgentCustomerController::class, 'update'])->name('customers.update');
            Route::delete('/customers/{customer}', [AgentCustomerController::class, 'destroy'])->name('customers.destroy');

            Route::get('/matching', [AgentMatchingController::class, 'index'])->name('matching.index');

            Route::get('/agreements', [AgentAgreementController::class, 'index'])->name('agreements.index');
            Route::post('/agreements/relationships', [AgentAgreementController::class, 'storeRelationship'])->name('agreements.relationships.store');
            Route::post('/agreements', [AgentAgreementController::class, 'storeAgreement'])->name('agreements.store');

            Route::get('/commissions', [AgentCommissionDealController::class, 'index'])->name('commissions.index');
            Route::post('/deals', [AgentCommissionDealController::class, 'storeDeal'])->name('deals.store');
            Route::patch('/deals/{deal}/status', [AgentCommissionDealController::class, 'updateDealStatus'])->name('deals.status');
        });

    // Smart Dashboard & Convenience Route Aliases
    Route::get('/dashboard', function (\Illuminate\Http\Request $request) {
        $user = $request->user();
        if ($user->is_platform_admin) {
            return redirect()->route('admin.dashboard');
        }

        return match ($user->active_persona) {
            'seller' => redirect()->route('crm.dashboard'),
            'agent' => redirect()->route('agent.dashboard'),
            default => redirect()->route('buyer.dashboard'),
        };
    })->name('dashboard');

    Route::get('/seller/properties/create', fn () => redirect()->route('crm.properties.create'))->name('seller.properties.create');
});

// Public Convenience Aliases
Route::get('/ads', fn () => redirect()->route('ads.campaigns.index'))->name('ads.index');
Route::get('/agents', fn () => redirect()->route('listings.index'))->name('agents.index');
Route::get('/p/{property:slug}', fn (\App\Models\Property $property) => redirect()->route('listings.show', $property))->name('properties.show');
