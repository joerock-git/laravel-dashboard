<?php

namespace App\Http\Controllers;

use App\Models\PurchaseOrder;
use App\Services\Auditor;
use App\Support\DataScope;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PurchaseOrderController extends Controller
{
    public function index(Request $request): Response
    {
        $q = $request->string('q')->trim()->value();
        $status = $request->string('status')->value();

        $base = DataScope::purchaseOrder(PurchaseOrder::query(), $request->user());

        $orders = (clone $base)->with('department:id,name')
            ->when($q !== '', fn ($w) => $w->where('title', 'like', "%{$q}%"))
            ->when($status !== '', fn ($w) => $w->where('status', $status))
            ->latest('id')->get();

        return Inertia::render('PurchaseOrder/Index', [
            'orders'  => $orders,
            'filters' => ['q' => $q, 'status' => $status],
            'summary' => [
                'total'    => (clone $base)->count(),
                'approved' => (clone $base)->where('status', 'approved')->count(),
            ],
        ]);
    }

    public function store(Request $request)
    {
        $order = PurchaseOrder::create($this->validated($request) + ['department_id' => $request->user()->department_id]);
        Auditor::log('purchase_order.create', $order, null, $order->toArray());

        return back()->with('success', 'เพิ่มใบสั่งซื้อเรียบร้อย');
    }

    public function update(Request $request, PurchaseOrder $order)
    {
        $this->authorizeRow($request, $order);
        $old = $order->toArray();
        $order->update($this->validated($request));
        Auditor::log('purchase_order.update', $order, $old, $order->getChanges());

        return back()->with('success', 'แก้ไขใบสั่งซื้อเรียบร้อย');
    }

    public function destroy(Request $request, PurchaseOrder $order)
    {
        $this->authorizeRow($request, $order);
        Auditor::log('purchase_order.delete', $order, $order->toArray());
        $order->delete();

        return back()->with('success', 'ลบใบสั่งซื้อเรียบร้อย');
    }

    public function approve(Request $request, PurchaseOrder $order)
    {
        $this->authorizeRow($request, $order);
        $order->update(['status' => 'approved']);
        Auditor::log('purchase_order.approve', $order);

        return back()->with('success', 'อนุมัติใบสั่งซื้อเรียบร้อย');
    }

    public function export(Request $request)
    {
        $rows = DataScope::purchaseOrder(PurchaseOrder::query(), $request->user())->orderBy('id')->get();

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['รายการ', 'จำนวนเงิน', 'สถานะ']);
            foreach ($rows as $r) {
                fputcsv($out, [$r->title, $r->amount, $r->status]);
            }
            fclose($out);
        }, 'purchase-orders.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function authorizeRow(Request $request, PurchaseOrder $order): void
    {
        abort_unless(DataScope::ownsPurchaseOrder($request->user(), $order->department_id), 403);
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'title'  => ['required', 'string', 'max:255'],
            'amount' => ['required', 'numeric', 'min:0'],
        ], [], ['title' => 'ชื่อรายการ', 'amount' => 'จำนวนเงิน']);
    }
}
