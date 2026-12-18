{{-- "Share review link" popup of one business profile. $p: profile, $share: ['campaign' => ?, 'google' => bool], $credits: WhatsappCredits::customerSummary() --}}
@php $mine = (int) old('share_profile') === $p->id && $errors->getBag('whatsapp')->any(); @endphp
<dialog x-ref="share" class="m-auto w-full max-w-md rounded-2xl p-0 shadow-xl backdrop:bg-black/50" aria-labelledby="share-title-{{ $p->id }}" @if ($mine) x-init="$el.showModal()" @endif @click.self="$el.close()">
    <div class="p-6 text-left">
        <div class="flex items-start justify-between gap-3">
            <div><h3 id="share-title-{{ $p->id }}" class="h2">Share review link</h3><p class="muted">{{ $p->name }}</p></div>
            <button type="button" class="px-2 text-2xl leading-none text-slate-500" aria-label="Close" @click="$refs.share.close()">&times;</button>
        </div>
        @include('customer.profiles._share-form', ['p' => $p, 'share' => $share, 'credits' => $credits])
    </div>
</dialog>
