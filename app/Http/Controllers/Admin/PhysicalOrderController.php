<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PhysicalOrder;
use App\Services\PhysicalOrderService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class PhysicalOrderController extends Controller
{
    public function index(Request $request)
    {
        $q = PhysicalOrder::with('order.businessAccount', 'campaign', 'product')->latest();
        if ($s = $request->query('status')) {
            $q->where('status', $s);
        }

        return view('admin.physical.index', ['orders' => $q->paginate(40)->withQueryString(), 'statuses' => array_keys(PhysicalOrderService::FLOW)]);
    }

    public function show(PhysicalOrder $physicalOrder)
    {
        return view('admin.physical.show', ['po' => $physicalOrder->load('order.items', 'campaign', 'design', 'shipments', 'product'), 'next' => PhysicalOrderService::FLOW[$physicalOrder->status] ?? []]);
    }

    public function status(Request $request, PhysicalOrder $physicalOrder, PhysicalOrderService $service)
    {
        try {
            $service->transition($physicalOrder, $request->validate(['status' => 'required|string'])['status']);
        } catch (\DomainException $e) {
            return back()->withErrors(['status' => $e->getMessage()]);
        }

        return back()->with('status', 'Status updated.');
    }

    public function shipment(Request $request, PhysicalOrder $physicalOrder, PhysicalOrderService $service)
    {
        $data = $request->validate([
            'shipment_id' => 'nullable|integer', 'courier' => 'required|string|max:80', 'tracking_number' => 'required|string|max:80',
            'tracking_url' => 'nullable|url|max:500', 'dispatched_on' => 'nullable|date', 'estimated_delivery' => 'nullable|date', 'delivered_on' => 'nullable|date',
            'shipping_cost' => ['nullable', 'regex:/^\d+(\.\d{1,2})?$/'],
        ]);
        $data['shipping_cost'] = isset($data['shipping_cost']) ? \App\Support\Money::fromRupees($data['shipping_cost']) : 0;
        $service->recordShipment($physicalOrder, $data);

        return back()->with('status', 'Shipment saved.');
    }

    public function artwork(PhysicalOrder $physicalOrder)
    {
        $path = $physicalOrder->design?->artwork_path;
        abort_unless($path && Storage::disk(config('apollo.documents_disk'))->exists($path), 404);

        return Storage::disk(config('apollo.documents_disk'))->download($path, 'artwork-order-'.$physicalOrder->order->number.'.pdf');
    }
}
