{{--
    Where the draft questions came from, and what to do when no default template exists.
    Expects: $draft (QuestionnaireVersion|null), $suggested (QuestionTemplate|null), $templates (Collection), $aiReady (bool)
--}}
@php $applied = $draft?->template; @endphp
@if ($draft && $draft->isAutoTemplate() && $applied)
    <div class="mb-4 rounded-lg bg-emerald-50 p-3 text-sm text-emerald-800 ring-1 ring-emerald-200">
        ✅ The default template <strong>“{{ $applied->name }}”</strong> ({{ $applied->targetLabel() }}) was applied automatically for this business.
        Check the questions, edit them if you like, then publish.
    </div>
@elseif ($draft && $applied && $draft->template_mode === 'manual')
    <div class="mb-4 rounded-lg bg-slate-50 p-3 text-sm text-slate-700 ring-1 ring-slate-200">
        Started from the template <strong>“{{ $applied->name }}”</strong>.
        @if ($suggested && $suggested->id != $applied->id) The recommended template for this business is “{{ $suggested->name }}”. @endif
    </div>
@elseif ($draft && ! $suggested && $draft->questions->isEmpty())
    <div class="mb-4 rounded-lg bg-amber-50 p-3 text-sm text-amber-800 ring-1 ring-amber-200">
        No default question template is set up for this business's category or services yet.
        @if ($templates->isNotEmpty()) Choose a template, @endif
        @if ($aiReady) generate questions with AI, @endif
        or add the recommended rating questions and edit them.
    </div>
@endif
@unless ($aiReady)
    <p class="mb-4 text-xs text-slate-500">AI question generation is not available right now. Templates and manual questions still work.</p>
@endunless
