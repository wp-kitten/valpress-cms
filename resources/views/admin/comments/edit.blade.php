@extends('layouts.admin')

@section('title', __('Edit Comment') . ' - ValPress')
@section('page_title', __('Edit Comment'))

@section('content')
    <div class="row">
        <div class="col-md-9">
            <div class="card shadow-sm border-0">
                <div class="card-body">
                    <form action="{{ route('admin.comments.update', $comment->id) }}" method="POST">
                        @csrf
                        <input type="hidden" name="status" value="{{ $comment->status }}">
                        <div class="mb-3">
                            <label for="author_name" class="form-label fw-bold">{{ __('Author Name') }}</label>
                            <input type="text" name="author_name" id="author_name" class="form-control @error('author_name') is-invalid @enderror" value="{{ old('author_name', $comment->author_name) }}" required>
                            @error('author_name')
                            <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="mb-3">
                            <label for="author_email" class="form-label fw-bold">{{ __('Author Email') }}</label>
                            <input type="email" name="author_email" id="author_email" class="form-control @error('author_email') is-invalid @enderror" value="{{ old('author_email', $comment->author_email) }}" required>
                            @error('author_email')
                            <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="mb-3">
                            <label for="author_url" class="form-label fw-bold">{{ __('Author URL') }}</label>
                            <input type="url" name="author_url" id="author_url" class="form-control" value="{{ old('author_url', $comment->author_url) }}">
                        </div>

                        <div class="mb-3">
                            <label for="content" class="form-label fw-bold">{{ __('Comment') }}</label>
                            <textarea name="content" id="content" rows="10" class="form-control @error('content') is-invalid @enderror" required>{{ old('content', $comment->content) }}</textarea>
                            @error('content')
                            <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="d-flex justify-content-between align-items-center mt-4">
                            <button type="submit" class="btn btn-primary px-4">{{ __('Update Comment') }}</button>
                            <a href="{{ route('admin.comments.index') }}" class="btn btn-outline-secondary px-4">{{ __('Cancel') }}</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <form action="{{ route('admin.comments.update', $comment->id) }}" method="POST">
                @csrf
                <div class="card shadow-sm border-0 mb-4">
                    <div class="card-header bg-white fw-bold">
                        {{ __('Status') }}
                    </div>
                    <div class="card-body">
                        <input type="hidden" name="author_name" value="{{ $comment->author_name }}">
                        <input type="hidden" name="author_email" value="{{ $comment->author_email }}">
                        <input type="hidden" name="content" value="{{ $comment->content }}">
                        <select name="status" class="form-select mb-3">
                            <option value="approved" {{ old('status', $comment->status) == 'approved' ? 'selected' : '' }}>{{ __('Approved') }}</option>
                            <option value="pending" {{ old('status', $comment->status) == 'pending' ? 'selected' : '' }}>{{ __('Pending') }}</option>
                            <option value="spam" {{ old('status', $comment->status) == 'spam' ? 'selected' : '' }}>{{ __('Spam') }}</option>
                            <option value="trash" {{ old('status', $comment->status) == 'trash' ? 'selected' : '' }}>{{ __('Trash') }}</option>
                        </select>
                        <button type="submit" class="btn btn-sm btn-primary w-100">{{ __('Update Status') }}</button>
                    </div>
                </div>
            </form>

            <div class="card shadow-sm border-0">
                <div class="card-header bg-white fw-bold">
                    {{ __('Details') }}
                </div>
                <div class="card-body small">
                    <div class="mb-2">
                        <span class="text-muted">{{ __('In response to:') }}</span><br>
                        @if($comment->post)
                            <a href="{{ valpress_get_permalink($comment->post) }}" target="_blank" class="text-decoration-none fw-bold">{{ $comment->post->post_title }}</a>
                        @else
                            <span class="text-muted">{{ __('Post not found') }}</span>
                        @endif
                    </div>
                    <div class="mb-2">
                        <span class="text-muted">{{ __('Submitted on:') }}</span><br>
                        <span class="fw-bold">{{ $comment->created_at->format('M d, Y @ g:i a') }}</span>
                    </div>
                    @if($comment->author_ip)
                        <div class="mb-0">
                            <span class="text-muted">{{ __('Author IP:') }}</span><br>
                            <span class="fw-bold">{{ $comment->author_ip }}</span>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection
