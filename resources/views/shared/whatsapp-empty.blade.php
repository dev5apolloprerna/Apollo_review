<div class="mb-4 flex flex-wrap items-center justify-between gap-3 rounded-xl bg-rose-50 p-4 text-sm text-rose-900 ring-1 ring-rose-200" role="alert">
    <span>{{ \App\Services\Whatsapp\WhatsappCredits::EMPTY_MESSAGE }}</span>
    <a href="{{ route('whatsapp.plans') }}" class="btn-primary btn-sm">Purchase / Renew Plan</a>
</div>
