<?php

namespace App\Http\Controllers\Admin;

use App\Core\AdminMenu;
use App\Core\PostType;
use App\Core\ScriptManager;
use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Comment;
use App\Models\Media;
use App\Models\Post;
use App\Models\PostRevision;
use App\Models\PostType as PostTypeModel;
use App\Models\Setting;
use App\Models\Tag;
use Exception;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

// use Plugins\ValPressI18n\Models\Translation; // Removed for decoupling

class PostController extends Controller
{
    public function index( Request $request )
    {
        $post_type = $request->get( 'post_type', 'post' );
        AdminMenu::setActive( "post_type_{$post_type}_all" );
        $default_lang = get_option( 'site_language', config( 'app.locale' ) );
        $lang = $request->get( 'lang', $default_lang );

        ScriptManager::enqueueScript( 'post-index', asset( 'admin-resources/posts/js/post-index.js' ), [ 'jquery' ] );

        $cacheKey = 'valpress_post_counts_' . $post_type . '_' . $lang . '_' . $request->get( 's' ) . '_' . $request->get( 'page', 1 );

        $query = Post::with( [ 'author', 'categories', 'tags' ] )->where( 'post_type', $post_type );

        if ( $request->has( 's' ) && !empty( $request->get( 's' ) ) ) {
            $search = $request->get( 's' );
            $query->where( function ( $q ) use ( $search ) {
                $like = DB::connection()->getDriverName() === 'pgsql' ? 'ILIKE' : 'like';
                $q->where( 'post_title', $like, "%{$search}%" )
                    ->orWhere( 'post_content', $like, "%{$search}%" );
            } );
        }

        if ( $lang !== 'all' ) {
            $query = apply_filters( 'valpress_filter_by_locale', $query, 'post', $lang );
        }

        $posts = $query->latest()->paginate( 20 );

        // Cache the approved comment counts for the current posts
        $postIds = $posts->pluck( 'id' )->toArray();
        if ( !empty( $postIds ) ) {
            $commentCounts = Cache::remember( 'comment_counts_' . md5( implode( ',', $postIds ) ), 3600, function () use ( $postIds ) {
                return Comment::whereIn( 'post_id', $postIds )
                    ->where( 'status', 'approved' )
                    ->select( 'post_id', DB::raw( 'count(*) as total' ) )
                    ->groupBy( 'post_id' )
                    ->pluck( 'total', 'post_id' )
                    ->toArray();
            } );

            foreach ( $posts as $post ) {
                $post->approved_comments_count = $commentCounts[ $post->id ] ?? 0;
            }
        }

        return view( 'admin.posts.index', compact( 'posts', 'post_type' ) );
    }

    public function create( Request $request )
    {
        $post_type = $request->get( 'post_type', 'post' );
        AdminMenu::setActive( "post_type_{$post_type}_add" );

        ScriptManager::enqueueScript( 'hooks-system', asset( 'admin-resources/globals/hooks-system.js' ) );
        ScriptManager::enqueueScript( 'valpress-i18n', asset( 'admin-resources/globals/i18n.js' ) );
        ScriptManager::enqueueScript( 'featured-image', asset( 'admin-resources/posts/js/featured-image.js' ), [
            'valpress-i18n',
        ] );
        ScriptManager::enqueueScript( 'editor-scripts', asset( 'admin-resources/posts/js/editor-scripts.js' ), [
            'valpress-i18n',
            'featured-image',
        ] );
        ScriptManager::enqueueStyle( 'editor-styles', asset( 'admin-resources/posts/css/editor-styles.css' ) );

        do_action( 'valpress_admin_edit_post_scripts', null );

        $postTypeModel = PostTypeModel::query()->where( 'slug', $post_type )->first();
        $categoriesQuery = Category::query()->where( 'post_type_id', $postTypeModel?->id );
        $tagsQuery = Tag::query()->where( 'post_type_id', $postTypeModel?->id );

        $lang = $request->get( 'lang', App::getLocale() );
        $categoriesQuery = apply_filters( 'valpress_filter_by_locale', $categoriesQuery, 'category', $lang );
        $tagsQuery = apply_filters( 'valpress_filter_by_locale', $tagsQuery, 'tag', $lang );

        $categories = $categoriesQuery->get();
        $tags = $tagsQuery->get();

        $default_category = Setting::get( 'default_post_category' );

        $source_id = $request->get( 'source' );
        $lang = $request->get( 'lang' );
        $post = null;

        if ( $source_id ) {
            $sourcePost = Post::find( $source_id );
            if ( $sourcePost ) {
                $title = $request->get( 'auto_title', $sourcePost->post_title . ' (' . strtoupper( $lang ) . ')' );
                $post = new Post( [
                    'post_title' => $title,
                    'post_content' => $sourcePost->post_content,
                    'post_excerpt' => $sourcePost->post_excerpt,
                    'post_type' => $sourcePost->post_type,
                    'post_status' => 'draft',
                ] );
                // Copy meta
                $post->save(); // Save to get an ID for meta
                foreach ( $sourcePost->meta as $meta ) {
                    $post->meta()->create( [
                        'meta_key' => $meta->meta_key,
                        'meta_value' => $meta->meta_value,
                    ] );
                }
                // Copy categories and tags
                $post->categories()->sync( $sourcePost->categories->pluck( 'id' ) );
                $post->tags()->sync( $sourcePost->tags->pluck( 'id' ) );

                // Link translations if i18n is enabled
                do_action( 'valpress_after_save_post', $post, $request );
            }
        }

        if ( !$post ) {
            $post = Post::create( [
                'post_title' => __( 'Auto Draft' ),
                'post_type' => $post_type,
                'post_type_id' => $postTypeModel?->id,
                'post_content' => '[]',
                'post_status' => 'draft',
                'post_slug' => $this->generateUniqueSlug( __( 'Auto Draft' ), $postTypeModel?->id ),
                'comment_status' => Setting::get( 'default_comment_status', 'open' ),
                'author_id' => auth()->id() ?: 1,
            ] );
        }

        $contentBlocks = ( !empty( $post->post_content ) ? json_decode( $post->post_content, true ) : [] );

        return view( 'admin.posts.edit', compact( 'post_type', 'categories', 'tags', 'post', 'contentBlocks', 'default_category' ) );
    }

    public function edit( $id )
    {
        $post = Post::with( [ 'revisions' => function ( $q ) {
            $q->latest();
        }, 'categories', 'tags' ] )->findOrFail( $id );

        // Authorization check
        if ( !auth()->user()->hasRole( 'administrator' ) ) {
            if ( auth()->id() !== (int)$post->author_id && !auth()->user()->hasPermission( 'edit_others_posts' ) ) {
                abort( 403, __( 'You do not have permission to edit this post.' ) );
            }
        }

        $post_type = $post->post_type;

        AdminMenu::setActive( "post_type_{$post_type}_all" );

        $postTypeModel = PostTypeModel::query()->where( 'slug', $post_type )->first();
        $categoriesQuery = Category::query()->where( 'post_type_id', $postTypeModel?->id );
        $tagsQuery = Tag::query()->where( 'post_type_id', $postTypeModel?->id );

        // Determine locale for categories/tags
        $lang = apply_filters( 'valpress_get_locale', App::getLocale(), 'post', $id );
        $categoriesQuery = apply_filters( 'valpress_filter_by_locale', $categoriesQuery, 'category', $lang );
        $tagsQuery = apply_filters( 'valpress_filter_by_locale', $tagsQuery, 'tag', $lang );

        $categories = $categoriesQuery->get();
        $tags = $tagsQuery->get();

        $contentBlocks = ( !empty( $post->post_content ) ? json_decode( $post->post_content, true ) : [] );

        ScriptManager::enqueueScript( 'hooks-system', asset( 'admin-resources/globals/hooks-system.js' ) );
        ScriptManager::enqueueScript( 'valpress-i18n', asset( 'admin-resources/globals/i18n.js' ) );
        ScriptManager::enqueueScript( 'featured-image', asset( 'admin-resources/posts/js/featured-image.js' ), [
            'valpress-i18n',
        ] );
        ScriptManager::enqueueScript( 'editor-scripts', asset( 'admin-resources/posts/js/editor-scripts.js' ), [
            'valpress-i18n',
            'featured-image',
        ] );
        ScriptManager::enqueueStyle( 'editor-styles', asset( 'admin-resources/posts/css/editor-styles.css' ) );

        do_action( 'valpress_admin_edit_post_scripts', $post );

        return view( 'admin.posts.edit' )->with( [
            'post' => $post,
            'post_type' => $post_type,
            'categories' => $categories,
            'tags' => $tags,
            'contentBlocks' => $contentBlocks,
        ] );
    }

    public function store( Request $request )
    {
        $data = $request->validate( [
            'id' => 'nullable|integer',
            'post_title' => 'required|string|max:255',
            'post_type' => 'required|string',
            'post_status' => 'required|string',
            'comment_status' => 'required|string',
            'post_slug' => 'nullable|string|max:255',
            'post_content_blocks' => 'nullable|string',
            'post_excerpt' => 'nullable|string',
            'seo_title' => 'nullable|string|max:255',
            'seo_description' => 'nullable|string',
            'categories' => 'nullable|array',
            'tags' => 'nullable|array',
            'published_at' => 'nullable|date',
            'is_archive' => 'nullable|boolean',
            'archive_post_type' => 'nullable|string',
        ] );

        $postType = PostTypeModel::query()->where( 'slug', $data[ 'post_type' ] )->first();

        $postData = [
            'post_title' => $data[ 'post_title' ],
            'post_type' => $data[ 'post_type' ],
            'post_type_id' => $postType?->id,
            'post_status' => $data[ 'post_status' ],
            'comment_status' => $data[ 'comment_status' ] ?? 'open',
            'post_slug' => $this->generateUniqueSlug( ( $data[ 'post_slug' ] ?? null ) ?: $data[ 'post_title' ], $postType?->id, $data[ 'id' ] ?? null ),
            'post_content' => ( $data[ 'post_content_blocks' ] === '[]' || empty( $data[ 'post_content_blocks' ] ) ) ? '[]' : $data[ 'post_content_blocks' ],
            'post_excerpt' => $data[ 'post_excerpt' ] ?? null,
            'author_id' => auth()->id() ?: 1, // Fallback for development
            'published_at' => ( $data[ 'published_at' ] ?? null ) ? Carbon::parse( $data[ 'published_at' ] ) : now(),
        ];

        // Automatically set status to 'future' if published_at is in the future and status is 'future'
        if ( $postData[ 'published_at' ]->isFuture() && $postData[ 'post_status' ] === 'future' ) {
            $postData[ 'post_status' ] = 'future';
        }
        // If the date is in the future but the status is 'publish', we force it to 'now'
        // to ensure it is published immediately as intended by the user selection.
        elseif ( $postData[ 'published_at' ]->isFuture() && $postData[ 'post_status' ] === 'publish' ) {
            $postData[ 'published_at' ] = now();
        }
        // If it's not in the future but status is 'future', set it back to 'publish'
        elseif ( !$postData[ 'published_at' ]->isFuture() && $postData[ 'post_status' ] === 'future' ) {
            $postData[ 'post_status' ] = 'publish';
        }

        if ( !empty( $data[ 'id' ] ) ) {
            $post = Post::findOrFail( $data[ 'id' ] );

            // If it was an auto-draft, we might want to update the created_at to now
            if ( $post->post_title === __( 'Auto Draft' ) && $post->post_status === 'draft' ) {
                $postData[ 'created_at' ] = now();
            }

            // Save revision before update if table exists
            try {
                if ( Schema::hasTable( 'post_revisions' ) ) {
                    PostRevision::create( [
                        'post_id' => $post->id,
                        'author_id' => $post->author_id,
                        'post_content' => $post->post_content,
                        'post_title' => $post->post_title,
                        'post_excerpt' => $post->post_excerpt,
                    ] );
                }
            }
            catch ( Throwable $e ) {
                // Ignore if table not ready
            }

            try {
                $post->update( $postData );
            }
            catch ( UniqueConstraintViolationException $e ) {
                return back()->withErrors( [ 'post_slug' => __( 'This slug is already in use by another post or a deleted draft.' ) ] )->withInput();
            }
        }
        else {
            try {
                $post = Post::create( $postData );
            }
            catch ( UniqueConstraintViolationException $e ) {
                return back()->withErrors( [ 'post_slug' => __( 'This slug is already in use by another post or a deleted draft.' ) ] )->withInput();
            }
        }

        // Save SEO meta
        if ( $request->has( 'seo_title' ) ) {
            $post->updateMeta( '_seo_title', $data[ 'seo_title' ] );
        }
        if ( $request->has( 'seo_description' ) ) {
            $post->updateMeta( '_seo_description', $data[ 'seo_description' ] );
        }
        if ( $request->has( '_featured_image' ) ) {
            $post->updateMeta( '_featured_image', $request->get( '_featured_image' ) );
        }

        $post->updateMeta( '_is_archive', $request->has( 'is_archive' ) );
        if ( $request->has( 'archive_post_type' ) ) {
            $post->updateMeta( '_archive_post_type', $data[ 'archive_post_type' ] );
        }

        $categories_enabled = apply_filters( 'valpress_categories_enabled', true, $post->post_type );
        if ( $categories_enabled ) {
            $categories = $data[ 'categories' ] ?? [];
            if ( empty( $categories ) && empty( $data[ 'id' ] ) ) {
                $default_category = Setting::get( 'default_post_category' );
                if ( $default_category ) {
                    $categories = [ $default_category ];
                }
            }
            $post->categories()->sync( $categories );
        }
        $tags_enabled = apply_filters( 'valpress_tags_enabled', true, $post->post_type );
        if ( $tags_enabled ) {
            $post->tags()->sync( $data[ 'tags' ] ?? [] );
        }

        // Allow plugins to save extra data
        do_action( 'valpress_after_save_post', $post, $request );

        if ( $request->has( 'source_id' ) && $request->has( 'lang' ) ) {
            do_action( 'valpress_link_translations', 'post', [
                $request->get( 'lang' ) => $post->id,
                App::getLocale() => $request->get( 'source_id' ),
            ] );
        }

        $post_type_obj = PostType::get( $post->post_type );
        $singular_label = $post_type_obj[ 'labels' ][ 'singular_name' ] ?? ucfirst( $post->post_type );

        return redirect()->route( 'admin.posts.edit', $post->id )
            ->with( 'success', __( ':type saved successfully.', [ 'type' => __( $singular_label ) ] ) );
    }

    public function autosave( Request $request )
    {
        $data = $request->validate( [
            'id' => 'nullable|integer',
            'post_title' => 'required|string|max:255',
            'post_type' => 'required|string',
            'post_content_blocks' => 'nullable|string',
            'post_excerpt' => 'nullable|string',
        ] );

        $authorId = auth()->id() ?: 1;

        if ( empty( $data[ 'id' ] ) ) {
            // Check if a draft with the same title and author was recently created (within last 5 minutes)
            // to avoid duplicates from concurrent/rapid autosave requests
            $existingDraft = Post::query()->where( 'post_title', $data[ 'post_title' ] )
                ->where( 'author_id', $authorId )
                ->where( 'post_status', 'draft' )
                ->where( 'post_type', $data[ 'post_type' ] )
                ->where( 'created_at', '>=', now()->subMinutes( 5 ) )
                ->first();

            if ( $existingDraft ) {
                $post = $existingDraft;
                $postType = PostTypeModel::query()->where( 'slug', $data[ 'post_type' ] )->first();
                $post->update( [
                    'post_type_id' => $postType?->id,
                    'post_content' => $data[ 'post_content_blocks' ] ?? $post->post_content ?? '[]',
                    'post_excerpt' => $data[ 'post_excerpt' ] ?? $post->post_excerpt,
                ] );
            }
            else {
                $postType = PostTypeModel::query()->where( 'slug', $data[ 'post_type' ] )->first();
                $post = Post::create( [
                    'post_title' => $data[ 'post_title' ],
                    'post_type' => $data[ 'post_type' ],
                    'post_type_id' => $postType?->id,
                    'post_status' => 'draft',
                    'post_content' => $data[ 'post_content_blocks' ] ?? '[]',
                    'post_excerpt' => $data[ 'post_excerpt' ] ?? null,
                    'author_id' => $authorId,
                    'post_slug' => $this->generateUniqueSlug( $data[ 'post_title' ], $postType?->id ),
                ] );
            }
            return response()->json( [ 'success' => true, 'id' => $post->id, 'message' => __( 'Autosaved as draft.' ) ] );
        }

        $post = Post::findOrFail( $data[ 'id' ] );
        $post_content = $data[ 'post_content_blocks' ] ?? $post->post_content ?? '[]';
        if ( empty( $post_content ) ) {
            $post_content = '[]';
        }

        $postType = PostTypeModel::query()->where( 'slug', $data[ 'post_type' ] )->first();
        $post->update( [
            'post_title' => $data[ 'post_title' ],
            'post_type_id' => $postType?->id,
            'post_content' => $post_content,
            'post_excerpt' => $data[ 'post_excerpt' ] ?? $post->post_excerpt,
        ] );

        return response()->json( [ 'success' => true, 'id' => $post->id, 'message' => __( 'Autosaved.' ) ] );
    }

    public function bulk( Request $request )
    {
        $action = $request->get( 'action' );
        $ids = $request->get( 'ids', [] );

        if ( empty( $ids ) || empty( $action ) ) {
            return redirect()->back()->with( 'error', __( 'Please select items and an action.' ) );
        }

        if ( $action === 'delete' ) {
            Post::query()->whereIn( 'id', $ids )->delete();
            return redirect()->back()->with( 'success', __( 'Selected items deleted.' ) );
        }

        // Allow plugins to handle custom bulk actions
        do_action( 'valpress_post_bulk_action_handler', $action, $ids );

        return redirect()->back()->with( 'success', __( 'Bulk action applied.' ) );
    }

    public function destroy( Request $request, $id )
    {
        $post = Post::query()->where( 'id', $id )->first();

        if ( !$post ) {
            return redirect()->back();
        }

        // Authorization check
        if ( !auth()->user()->hasRole( 'administrator' ) ) {
            if ( auth()->id() !== (int)$post->author_id && !auth()->user()->hasPermission( 'delete_others_posts' ) ) {
                // If they can't delete others, check if they can delete their own
                if ( !auth()->user()->hasPermission( 'delete_posts' ) ) {
                    abort( 403, __( 'You do not have permission to delete this post.' ) );
                }
            }
        }

        $post_type = $post->post_type;

        try {
            // Clean up media files if it's a post/page or other CPT
            $mediaPath = 'posts/' . $id;
            // Also clean up entries in the media table
            $mediaEntries = Media::query()->where( 'post_id', $id )->get();
            foreach ( $mediaEntries as $media ) {
                if ( Storage::disk( $media->disk )->exists( $media->path ) ) {
                    Storage::disk( $media->disk )->delete( $media->path );
                }
                $media->delete();
            }

            if ( Storage::disk( 'public' )->exists( $mediaPath ) ) {
                Storage::disk( 'public' )->deleteDirectory( $mediaPath );
            }

            // Cleanup if it's an attachment (backward compatibility)
            if ( $post_type === 'attachment' && !empty( $post->post_content ) ) {
                // post_content stores the relative path: uploads/folder/filename.ext
                // Disk 'public' root is public/uploads, so we remove 'uploads/' prefix
                $filePath = str_replace( 'uploads/', '', $post->post_content );
                if ( Storage::disk( 'public' )->exists( $filePath ) ) {
                    Storage::disk( 'public' )->delete( $filePath );
                }
            }
        }
        catch ( Exception $e ) {
            Log::error( "Error deleting file for post {$id}: " . $e->getMessage() );
        }

        $post->delete();

        do_action( 'valpress_post_deleted', $id );

        $post_type_obj = PostType::get( $post_type );
        $singular_label = $post_type_obj[ 'labels' ][ 'singular_name' ] ?? ucfirst( $post_type );

        return redirect()->route( 'admin.posts.index', [ 'post_type' => $post_type ] )
            ->with( 'success', __( ':type deleted successfully.', [ 'type' => __( $singular_label ) ] ) );
    }

    public function generateUniqueSlug( $title, $postTypeId, $id = null )
    {
        $slug = Str::slug( $title );
        $originalSlug = $slug;
        $count = 1;

        while ( Post::withTrashed()->where( 'post_slug', $slug )->where( 'post_type_id', $postTypeId )->where( 'id', '!=', $id )->exists() ) {
            $slug = $originalSlug . '-' . $count;
            $count++;
        }

        return $slug;
    }
}
