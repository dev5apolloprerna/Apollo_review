<a href="{{ route('blog.show', $post->slug) }}"
   class="group block overflow-hidden rounded-xl ring-1 ring-slate-200">

    @if ($post->featured_image)
        <img
            src="{{ asset('storage/'.$post->featured_image) }}"
            alt="{{ $post->title }}"
            loading="lazy"
            class="aspect-video w-full object-cover"
        >
    @else
        <div class="aspect-video bg-brand-50"></div>
    @endif

    <div class="p-5">

        <div class="text-xs text-slate-500">
            {{ $post->published_at?->format('d M Y') }}
        </div>

        <h3 class="mt-1 font-semibold group-hover:text-brand-700">
            {{ $post->title }}
        </h3>

        @if ($post->excerpt)
            <p class="mt-2 line-clamp-3 text-sm text-slate-600">
                {{ $post->excerpt }}
            </p>
        @endif

    </div>

</a>
