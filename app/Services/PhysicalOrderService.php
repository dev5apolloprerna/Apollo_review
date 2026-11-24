<?php

namespace App\Services;

use App\Models\ApprovedPrintDesign;
use App\Models\PhysicalOrder;
use App\Models\ReviewCampaign;
use App\Models\Shipment;
use App\Services\Qr\QrCodeService;
use Illuminate\Support\Facades\Storage;

class PhysicalOrderService
{
    public const FLOW = [
        'payment_pending' => ['payment_confirmed', 'cancelled'],
        'payment_confirmed' => ['order_received', 'cancelled'],
        'order_received' => ['design_approved', 'printing', 'cancelled', 'refund_requested'],
        'design_approved' => ['printing', 'cancelled', 'refund_requested'],
        'printing' => ['quality_check'],
        'quality_check' => ['packed', 'printing'],
        'packed' => ['dispatched'],
        'dispatched' => ['delivered'],
        'delivered' => ['refund_requested'],
        'refund_requested' => ['refunded', 'partially_refunded', 'order_received', 'delivered'],
    ];

    public function __construct(private QrCodeService $qr, private Notifier $notifier, private AuditLogger $audit) {}

    /** Customer approves the artwork: the exact snapshot (name, logo, QR URL, wording) is frozen and a print PDF stored. */
    public function approveDesign(ReviewCampaign $campaign, array $choices): ApprovedPrintDesign
    {
        $profile = $campaign->profile;
        $snapshot = [
            'business_name' => $profile->name, 'logo_path' => $profile->logo_path, 'qr_url' => $campaign->publicUrl(),
            'headline' => $choices['headline'] ?? 'Share Your Experience',
            'subline' => $choices['subline'] ?? 'Scan to tell us how we did',
            'template' => $choices['template'] ?? 'classic', 'brand_color' => $campaign->brand_color,
        ];
        $design = ApprovedPrintDesign::create(['review_campaign_id' => $campaign->id, 'snapshot' => $snapshot, 'approved_at' => now()]);
        $path = "artwork/{$campaign->public_id}/design-{$design->id}.pdf";
        Storage::disk(config('apollo.documents_disk'))->put($path, $this->qr->printArtworkPdf($campaign, $snapshot));
        $design->update(['artwork_path' => $path]);

        return $design;
    }

    public function transition(PhysicalOrder $po, string $to): void
    {
        if (! in_array($to, self::FLOW[$po->status] ?? [], true)) {
            throw new \DomainException("Cannot move order from {$po->status} to {$to}.");
        }
        $before = $po->status;
        $po->update(['status' => $to]);
        $this->audit->log('physical_order.status', $po, ['status' => $before], ['status' => $to]);
        $owner = $po->order->businessAccount?->owner;
        $key = ['dispatched' => 'stand_dispatched', 'delivered' => 'stand_delivered'][$to] ?? null;
        if ($key) {
            $s = $po->shipments()->latest()->first();
            $this->notifier->send($key, $owner, ['name' => $owner?->name, 'order' => $po->order->number, 'courier' => $s?->courier, 'tracking' => $s?->tracking_number, 'tracking_url' => $s?->tracking_url, 'action_url' => route('orders.index')], "stand_{$to}:{$po->id}");
        }
    }

    public function recordShipment(PhysicalOrder $po, array $data): Shipment
    {
        $s = $po->shipments()->updateOrCreate(['id' => $data['shipment_id'] ?? null], collect($data)->only([
            'courier', 'tracking_number', 'tracking_url', 'dispatched_on', 'estimated_delivery', 'delivered_on', 'shipping_cost',
        ])->all());
        if (! empty($data['dispatched_on']) && $po->status === 'packed') {
            $this->transition($po, 'dispatched');
        }
        if (! empty($data['delivered_on']) && $po->fresh()->status === 'dispatched') {
            $this->transition($po->fresh(), 'delivered');
        }

        return $s;
    }
}
