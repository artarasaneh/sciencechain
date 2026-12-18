@if($academyComments !== null)
    <section class="mt-4 rounded border bg-white p-3 p-md-4" id="academy-comments" aria-labelledby="academy-comments-title">
        <h2 class="h5 mb-3" id="academy-comments-title">نظرات دوره</h2>
        @forelse($academyComments as $comment)
            <article class="border-bottom py-3">
                <div class="d-flex flex-wrap gap-2 align-items-center">
                    <strong>{{ $comment->author_name }}</strong>
                    <time datetime="{{ $comment->created_at->toAtomString() }}" class="small text-secondary">{{ \App\Support\JalaliDate::format($comment->created_at) }}</time>
                </div>
                <p class="mb-0 mt-2 text-break" style="white-space: pre-wrap">{{ $comment->body }}</p>
            </article>
        @empty
            <p class="text-secondary">هنوز نظری ثبت نشده است.</p>
        @endforelse
        {{ $academyComments->links('pagination::simple-bootstrap-5') }}

        @if(session('academy_comment_success'))
            <p class="alert alert-success mt-3">{{ session('academy_comment_success') }}</p>
        @endif
        @auth
            <form method="POST" action="{{ route('academy.comments.store', $course->slug) }}" class="mt-3">
                @csrf
                @include('partials._spam_fields')
                @foreach($errors->getBag('academyComment')->all() as $error)
                    <p class="text-danger small">{{ $error }}</p>
                @endforeach
                <label for="academy-comment-body" class="form-label">نظر شما</label>
                <textarea id="academy-comment-body" name="academy_comment" class="form-control mb-2" rows="4" minlength="5" maxlength="2000" required>{{ old('academy_comment') }}</textarea>
                <button type="submit" class="btn btn-primary">ارسال نظر</button>
            </form>
        @else
            <a href="{{ route('login') }}" class="btn btn-outline-primary btn-sm">ورود برای ارسال نظر</a>
        @endauth
    </section>
@endif
