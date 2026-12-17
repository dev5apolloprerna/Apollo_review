{{--
  Product-wise reseller discount table.
  Expects: $products (['plan'=>..., 'ai_package'=>..., 'whatsapp_package'=>..., 'physical_product'=>...]), $discounts (keyed "type:id").
  Value blank = no reseller-specific discount for that product (generic Commission Rules apply).
--}}
@php
    $groups = ['plan' => 'Subscription plans (new, renewal & additional QR)', 'ai_package' => 'AI generation packages', 'whatsapp_package' => 'WhatsApp message packages', 'physical_product' => 'Acrylic stand'];
    $price = fn ($p) => inr($p->offer_price ?? $p->regular_price ?? $p->price ?? 0);
@endphp
<div class="overflow-x-auto">
<table class="w-full text-sm">
    <thead><tr class="text-left text-slate-500">
        <th class="py-2 pr-3">Product</th><th class="py-2 pr-3">Customer price</th><th class="py-2 pr-3">Discount type</th>
        <th class="py-2 pr-3">Value</th><th class="py-2">Also on renewals</th>
    </tr></thead>
    <tbody>
    @foreach ($groups as $type => $heading)
        @if ($products[$type]->isNotEmpty())
            <tr><td colspan="5" class="pt-4 pb-1 font-semibold text-slate-700">{{ $heading }}</td></tr>
            @foreach ($products[$type] as $p)
                @php
                    $d = $discounts->get($type.':'.$p->id);
                    $old = "discounts.{$type}.{$p->id}";
                @endphp
                <tr class="border-t border-slate-100">
                    <td class="py-2 pr-3">{{ $p->name }}</td>
                    <td class="py-2 pr-3 text-slate-500">{{ $price($p) }}</td>
                    <td class="py-2 pr-3">
                        <select name="discounts[{{ $type }}][{{ $p->id }}][type]" class="input w-auto">
                            <option value="percent" @selected(old("$old.type", $d?->discount_type) !== 'fixed')>% of sale value</option>
                            <option value="fixed" @selected(old("$old.type", $d?->discount_type) === 'fixed')>₹ fixed per unit</option>
                        </select>
                    </td>
                    <td class="py-2 pr-3"><input name="discounts[{{ $type }}][{{ $p->id }}][value]" value="{{ old("$old.value", $d?->value) }}" type="number" step="0.01" min="0" class="input w-28" placeholder="—"></td>
                    <td class="py-2">
                        @if ($type === 'plan')
                            <input type="hidden" name="discounts[{{ $type }}][{{ $p->id }}][renewal]" value="0">
                            <input type="checkbox" name="discounts[{{ $type }}][{{ $p->id }}][renewal]" value="1" @checked(old("$old.renewal", $d?->applies_to_renewal ?? true))>
                        @else
                            <span class="text-slate-400">n/a</span>
                        @endif
                    </td>
                </tr>
                @error("$old.value")<tr><td colspan="5" class="text-xs text-red-600">{{ $message }}</td></tr>@enderror
            @endforeach
        @endif
    @endforeach
    </tbody>
</table>
</div>
<p class="help mt-2">The discount is the reseller's share of each sale of that product to <em>their</em> customers. It is calculated on the GST-exclusive value after coupons and paid as commission (after the hold period). Leave blank to use the standard Commission Rules. Changes apply to new sales only — commission already earned keeps its original rate.</p>
