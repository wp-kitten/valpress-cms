@php use Illuminate\Support\Str; @endphp
@extends('layouts.frontend')

@section('content')
    <!-- THE HOMEPAGE IS RENDERING -->
    <div class="row">
        <div class="col-md-8">
            @forelse($posts as $post)
                <article class="mb-5">
                    <h2><a href="{{ route('post.show', $post->post_slug) }}">{{ $post->post_title }}</a></h2>
                    <div class="d-flex align-items-center mb-2">
                        <p class="text-muted mb-0 me-3">{{ __('Posted on :date by :author', ['date' => valpress_format_date($post->created_at), 'author' => $post->author->name ?? __('Admin')]) }}</p>
                        @php
                            $user = auth()->user();
                            $canEdit = $user && ($user->hasRole('administrator') || ($user->hasRole('author') && $user->id === $post->author_id));
                        @endphp
                        @if($canEdit)
                            <a href="{{ route('admin.posts.edit', $post->id) }}" class="btn btn-sm btn-outline-secondary">
                                <i class="bi bi-pencil"></i> {{ __('Edit') }}
                            </a>
                        @endif
                    </div>
                    <div>
                        {{ valpress_get_post_excerpt($post) }}
                    </div>
                    <a href="{{ route('post.show', $post->post_slug) }}" class="btn btn-link px-0">{{ __('Read more') }}</a>
                </article>
            @empty
                <p>{{ __('No posts found.') }}</p>
            @endforelse

            {{ $posts->links() }}
        </div>
        <div class="col-md-4">
            <div class="card">
                <div class="card-header">{{ __('Sidebar') }}</div>
                <div class="card-body">
                    <p>{{ __('Welcome to ValPress! This is your frontend home page.') }}</p>
                </div>
            </div>
        </div>
    </div>
@endsection
