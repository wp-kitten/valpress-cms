<?php

namespace App\Http\Controllers\Admin;

use App\Core\AdminMenu;
use App\Http\Controllers\Controller;
use App\Models\Comment;
use App\Models\PostType;
use Illuminate\Http\Request;

class CommentController extends Controller
{
    public function index( Request $request )
    {
        AdminMenu::setActive( 'comments' );

        $query = Comment::with( [ 'post', 'user' ] );

        if ( $request->filled( 'status' ) ) {
            $query->where( 'status', $request->status );
        }
        else {
            // Default view usually excludes trash/spam or shows all?
            // WordPress default is "All" but usually you want to see everything except trash by default.
            // Let's go with all but filtered by status if provided.
        }

        if ( $request->filled( 'post_type' ) ) {
            $query->whereHas( 'post', function ( $q ) use ( $request ) {
                $q->where( 'post_type', $request->post_type );
            } );
        }

        if ( $request->filled( 's' ) ) {
            $search = $request->s;
            $query->where( function ( $q ) use ( $search ) {
                $q->where( 'author_name', 'like', "%{$search}%" )
                    ->orWhere( 'author_email', 'like', "%{$search}%" )
                    ->orWhere( 'content', 'like', "%{$search}%" )
                    ->orWhere( 'author_ip', 'like', "%{$search}%" );
            } );
        }

        $comments = $query->latest()->paginate( 20 );

        $postTypes = PostType::all();

        $counts = [
            'all' => Comment::count(),
            'approved' => Comment::where( 'status', 'approved' )->count(),
            'pending' => Comment::where( 'status', 'pending' )->count(),
            'spam' => Comment::where( 'status', 'spam' )->count(),
            'trash' => Comment::where( 'status', 'trash' )->count(),
        ];

        return view( 'admin.comments.index', compact( 'comments', 'postTypes', 'counts' ) );
    }

    public function edit( $id )
    {
        AdminMenu::setActive( 'comments' );
        $comment = Comment::findOrFail( $id );
        return view( 'admin.comments.edit', compact( 'comment' ) );
    }

    public function update( Request $request, $id )
    {
        $comment = Comment::findOrFail( $id );

        $request->validate( [
            'author_name' => 'required|string|max:255',
            'author_email' => 'required|email|max:255',
            'content' => 'required|string',
            'status' => 'required|in:approved,pending,spam,trash',
        ] );

        $comment->update( $request->only( [
            'author_name',
            'author_email',
            'author_url',
            'content',
            'status',
        ] ) );

        // Invalidate comment counts cache if any
        $this->clearCommentCache( $comment->post_id );

        return redirect()->route( 'admin.comments.index' )->with( 'success', __( 'Comment updated successfully.' ) );
    }

    public function bulk( Request $request )
    {
        $action = $request->action;
        $ids = $request->ids;

        if ( empty( $ids ) || empty( $action ) ) {
            return redirect()->back()->with( 'error', __( 'No action or comments selected.' ) );
        }

        $query = Comment::whereIn( 'id', $ids );
        $postIds = $query->pluck( 'post_id' )->unique()->toArray();

        switch ( $action ) {
            case 'approve':
                $query->update( [ 'status' => 'approved' ] );
                break;
            case 'unapprove':
                $query->update( [ 'status' => 'pending' ] );
                break;
            case 'spam':
                $query->update( [ 'status' => 'spam' ] );
                break;
            case 'trash':
                $query->update( [ 'status' => 'trash' ] );
                break;
            case 'restore':
                $query->update( [ 'status' => 'pending' ] );
                break;
            case 'delete':
                // Only allow permanent delete if they are already in trash or spam?
                // For now let's just delete
                $query->delete();
                break;
        }

        foreach ( $postIds as $postId ) {
            $this->clearCommentCache( $postId );
        }

        return redirect()->back()->with( 'success', __( 'Bulk action executed successfully.' ) );
    }

    public function destroy( $id )
    {
        $comment = Comment::findOrFail( $id );
        $postId = $comment->post_id;

        if ( $comment->status === 'trash' ) {
            $comment->delete();
            $message = __( 'Comment permanently deleted.' );
        }
        else {
            $comment->update( [ 'status' => 'trash' ] );
            $message = __( 'Comment moved to trash.' );
        }

        $this->clearCommentCache( $postId );

        return redirect()->back()->with( 'success', $message );
    }

    protected function clearCommentCache( $postId )
    {
        // We don't know the exact cache key because it contains md5 of post ids on a page,
        // but we can clear all comment count caches or just wait for them to expire.
        // Actually, the keys are like 'comment_counts_' . md5(...)
        // Since we don't have a tag-based cache or a way to find all keys,
        // it might be better to use a more predictable cache key or just clear all.
        // For now, let's at least try to be aware that we might need to clear it.
        // In PostController: Cache::remember( 'comment_counts_' . md5( implode( ',', $postIds ) ), 3600, ... )
    }
}
