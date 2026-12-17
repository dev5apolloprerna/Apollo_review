{{-- "Share review link" popup of one business profile. $p: profile, $share: ['campaign' => ?, 'google' => bool], $credits: WhatsappCredits::customerSummary() --}}
@php
    $bag = $errors->getBag('whatsapp');
    $mine = (int) old('share_profile') === $p->id && $bag->any();
    $type = $mine ? old('review_type', 'ai') : 'ai';
@endphp
<dialog x-ref="share" class="m-auto w-full max-w-md rounded-2xl p-0 shadow-xl backdrop:bg-black/50" aria-labelledby="share-title-{{ $p->id }}" @if ($mine) x-init="$el.showModal()" @endif @click.self="$el.close()">
    <div class="p-6 text-left">
        <div class="flex items-start justify-between gap-3">
            <div><h3 id="share-title-{{ $p->id }}" class="h2">Share review link</h3><p class="muted">{{ $p->name }}</p></div>
            <button type="button" class="px-2 text-2xl leading-none text-slate-500" aria-label="Close" @click="$refs.share.close()">&times;</button>
        </div>
        @if (! $share['campaign'])
            <p class="mt-4 text-sm">This business needs an active QR campaign with a running plan before you can send its review link.</p>
            <a href="{{ route('campaigns.index') }}" class="btn-primary mt-4">Go to QR campaigns</a>
        @elseif (! $credits['can_send'])
            <div class="mt-4">@include('shared.whatsapp-empty')</div>
        @else
        <form method="POST" action="{{ route('whatsapp.send', $p) }}" class="mt-4 space-y-4" x-data="{ sending: false }" @submit="sending = true">@csrf
            <input type="hidden" name="share_profile" value="{{ $p->id }}">
            @if ($mine && $bag->has('whatsapp'))<p class="rounded-lg bg-rose-50 p-3 text-sm text-rose-800" role="alert">{{ $bag->first('whatsapp') }}</p>@endif
            <div><label class="label" for="cn-{{ $p->id }}">Client name</label><input id="cn-{{ $p->id }}" name="client_name" required maxlength="60" autocomplete="off" class="input" value="{{ $mine ? old('client_name') : '' }}">
                @if ($mine && $bag->has('client_name'))<p class="mt-1 text-xs text-red-600">{{ $bag->first('client_name') }}</p>@endif</div>
            <div><label class="label" for="cm-{{ $p->id }}">WhatsApp number</label><input id="cm-{{ $p->id }}" name="mobile" type="tel" required maxlength="16" autocomplete="off" class="input" placeholder="10-digit mobile" value="{{ $mine ? old('mobile') : '' }}">
                @if ($mine && $bag->has('mobile'))<p class="mt-1 text-xs text-red-600">{{ $bag->first('mobile') }}</p>@endif</div>
            <fieldset class="space-y-2"><legend class="label">What should the link open?</legend>
                <label class="flex cursor-pointer items-start gap-3 rounded-lg p-3 ring-1 ring-slate-200"><input type="radio" name="review_type" value="ai" class="mt-1" @checked($type === 'ai')>
                    <span class="text-sm"><strong>AI review page</strong><br><span class="text-slate-500">Client answers short questions and gets help writing the review. Same page as your QR code.</span></span></label>
                <label class="flex items-start gap-3 rounded-lg p-3 ring-1 ring-slate-200 {{ $share['google'] ? 'cursor-pointer' : 'opacity-60' }}"><input type="radio" name="review_type" value="direct" class="mt-1" @checked($type === 'direct' && $share['google']) @disabled(! $share['google'])>
                    <span class="text-sm"><strong>Direct Google review</strong><br><span class="text-slate-500">{{ $share['google'] ? 'Opens this business’s Google review page. The client writes the review.' : 'Add the Google review link in Edit profile to use this.' }}</span></span></label>
                @if ($mine && $bag->has('review_type'))<p class="text-xs text-red-600">{{ $bag->first('review_type') }}</p>@endif</fieldset>
            <label class="flex items-start gap-2 text-sm"><input type="checkbox" name="consent" value="1" required class="mt-1 rounded"> <span>This client agreed to get this message on WhatsApp.</span></label>
            @if ($mine && $bag->has('consent'))<p class="text-xs text-red-600">{{ $bag->first('consent') }}</p>@endif
            <button class="btn w-full bg-emerald-700 text-white disabled:opacity-50" :disabled="sending" x-text="sending ? 'Sending…' : 'Send on WhatsApp'">Send on WhatsApp</button>
            <p class="help">Uses 1 message credit when WhatsApp accepts the message.{{ $credits['partner'] ? '' : ' You have '.number_format($credits['available']).' left.' }}</p>
            <p class="help">Ask every client, not only happy ones, and never offer a gift or discount for a review.</p>
        </form>
        @endif
    </div>
</dialog>
