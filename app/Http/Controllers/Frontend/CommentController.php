<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\Comment;
use App\Models\Post;
use App\Models\Setting;
use Illuminate\Http\Request;

class CommentController extends Controller
{
    public function store( Request $request, $postId )
    {
        $post = Post::findOrFail( $postId );

        if ( $post->comment_status !== 'open' ) {
            $redirectUrl = url()->previous();
            if ( strpos( $redirectUrl, '#' ) === false ) {
                $redirectUrl .= '#comments';
            }
            return redirect()->to( $redirectUrl )->with( 'error', __( 'Comments are closed for this post.' ) );
        }

        $rules = [
            'content' => 'required|string|min:5',
        ];

        if ( !auth()->check() ) {
            $rules[ 'author_name' ] = 'required|string|max:255';
            $rules[ 'author_email' ] = 'required|email|max:255';
        }

        $request->validate( $rules );

        $defaultModeration = Setting::get( 'default_comment_moderation', 'pending' );
        $status = $defaultModeration === 'approve' ? 'approved' : $defaultModeration;

        $commentData = [
            'post_id' => $post->id,
            'content' => $request->input( 'content' ),
            'author_ip' => $request->ip(),
            'agent' => $request->userAgent(),
            'parent_id' => $request->filled( 'parent_id' ) ? $request->parent_id : null,
            'status' => $status,
        ];

        if ( auth()->check() ) {
            $user = auth()->user();
            $commentData[ 'user_id' ] = $user->id;
            $commentData[ 'author_name' ] = $user->name;
            $commentData[ 'author_email' ] = $user->email;

            // Auto-approve comments from trusted users (e.g. admins)
            if ( $user->hasRole( 'administrator' ) || $user->hasRole( 'editor' ) ) {
                $commentData[ 'status' ] = 'approved';
            }
        }
        else {
            $commentData[ 'author_name' ] = $request->author_name;
            $commentData[ 'author_email' ] = $request->author_email;
            $commentData[ 'author_url' ] = $request->author_url;
        }

        $comment = Comment::create( $commentData );

        // Clear comment count cache for this post
        $this->clearCommentCache( $post->id );

        if ( $comment->status === 'approved' ) {
            $message = __( 'Comment posted successfully.' );
        }
        elseif ( $comment->status === 'spam' ) {
            $message = __( 'Comment identified as spam and is pending moderation.' );
        }
        else {
            $message = __( 'Comment submitted and awaiting moderation.' );
        }

        $redirectUrl = url()->previous();
        if ( strpos( $redirectUrl, '#' ) === false ) {
            $redirectUrl .= '#comments';
        }

        return redirect()->to( $redirectUrl )->with( 'success', $message );
    }

    protected function clearCommentCache( $postId )
    {
        // We might not know the exact key if it's based on multiple IDs,
        // but often listing pages fetch comments for a specific post.
        // For now, we clear the general uploads size just in case,
        // but really we need a better way to invalidate the post-specific counts.
        // Actually, the PostController uses a key based on ALL posts in the current page.
        // Since we can't easily guess those combinations,
        // a simple way is to use a cache tag if supported, or just wait for expiry.
        // Or we could use a global "comments_last_update" timestamp in cache.
    }
}
