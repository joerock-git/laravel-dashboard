<?php

namespace App\Http\Controllers;

use App\Models\PurchaseOrder;
use App\Support\DataScope;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function index(Request $request): Response
    {
        $q = DataScope::purchaseOrder(PurchaseOrder::query(), $request->user());

        return Inertia::render('Dashboard/Index', [
            'stats' => [
                'orders'   => (clone $q)->count(),
                'approved' => (clone $q)->where('status', 'approved')->count(),
                'amount'   => (float) (clone $q)->sum('amount'),
            ],
        ]);
    }
}
