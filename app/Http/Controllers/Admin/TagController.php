<?php

namespace App\Http\Controllers\Admin;

use App\Core\AdminMenu;
use App\Core\ScriptManager;
use App\Http\Controllers\Controller;
use App\Models\PostType;
use App\Models\Tag;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Log;

class TagController extends Controller
{
    public function index( Request $request )
    {
        ScriptManager::enqueueScript( 'tags', asset( 'admin-resources/tags/js/tags.js' ), [ 'jquery' ] );
        $for = $request->get( 'for', 'post' );
        $postType = PostType::query()->where( 'slug', $for )->first();
        $postTypes = PostType::query()->where( 'enabled', true )
            ->where( 'slug', '!=', 'page' )
            ->get();

        $source_id = $request->get( 'source' );
        $lang = $request->get( 'locale' );

        if ( $source_id && $lang ) {
            $sourceTag = Tag::find( $source_id );
            if ( $sourceTag ) {
                $newTag = $sourceTag->replicate();
                $newTag->name = $sourceTag->name . ' (' . strtoupper( $lang ) . ')';
                $newTag->slug = $this->generateUniqueSlug( $newTag->name, $sourceTag->post_type_id );
                $newTag->save();

                // Link translations
                $request->merge( [ 'i18n_translations' => [ $lang => $newTag->id ] ] );
                do_action( 'valpress_admin_save_tag', $newTag, $request );

                return redirect()->route( 'admin.tags.edit', [ 'tag' => $newTag->id, 'for' => $for ] )
                    ->with( 'success', __( 'Tag duplicated for :lang successfully.', [ 'lang' => strtoupper( $lang ) ] ) );
            }
        }

        $tags = Tag::with( 'postType' )
            ->withCount( 'posts' )
            ->where( 'post_type_id', $postType?->id )->latest()->paginate( 20 );
        return view( 'admin.tags.index', compact( 'tags', 'for', 'postTypes' ) );
    }

    public function store( Request $request )
    {
        $data = $request->validate( [
            'name' => 'required|string|max:255',
            'slug' => 'nullable|string|max:255',
            'post_type_id' => 'nullable|exists:post_types,id',
        ] );

        $for = $request->get( 'for', 'post' );
        $postType = null;
        if ( isset( $data[ 'post_type_id' ] ) ) {
            $postType = PostType::find( $data[ 'post_type_id' ] );
            $for = $postType->slug;
        }
        else {
            $postType = PostType::query()->where( 'slug', $for )->first();
        }

        $data[ 'slug' ] = $this->generateUniqueSlug( $data[ 'slug' ] ?: $data[ 'name' ], $postType?->id );
        $data[ 'post_type_id' ] = $postType?->id;

        $tag = Tag::create( $data );

        return redirect()->route( 'admin.tags.edit', [ 'tag' => $tag->id, 'for' => $for ] )->with( 'success', __( 'Tag created successfully.' ) );
    }

    public function ajaxStore( Request $request )
    {
        $data = $request->validate( [
            'name' => 'required|string|max:255',
            'for' => 'nullable|string',
        ] );

        $for = $data[ 'for' ] ?? 'post';
        $postType = PostType::query()->where( 'slug', $for )->first();

        $data[ 'slug' ] = $this->generateUniqueSlug( $data[ 'name' ], $postType?->id );
        $data[ 'post_type_id' ] = $postType?->id;

        $tag = Tag::create( $data );

        return response()->json( [
            'success' => true,
            'tag' => $tag,
        ] );
    }

    public function ajaxUpdate( Request $request, Tag $tag )
    {
        $data = $request->validate( [
            'name' => 'required|string|max:255',
        ] );

        $data[ 'slug' ] = $this->generateUniqueSlug( $data[ 'name' ], $tag->post_type_id, $tag->id );

        $tag->update( $data );

        return response()->json( [
            'success' => true,
            'tag' => $tag,
        ] );
    }

    public function ajaxDestroy( Tag $tag )
    {
        $tag->delete();
        return response()->json( [
            'success' => true,
        ] );
    }

    public function suggest( Request $request )
    {
        $content = $request->get( 'content', '' );
        if ( empty( trim( $content ) ) ) {
            return response()->json( [] );
        }

        // Simple tag suggestion logic:
        // 1. Extract words from content
        // 2. Find existing tags that match these words
        // 3. (Optional) Suggest new tags based on common words

        // Decode URL-encoded content if it looks like it (e.g. from rich-text block)
        if ( str_contains( $content, '%' ) ) {
            $decoded = rawurldecode( $content );
            // If it was already partially plain text + encoded parts, rawurldecode handles it.
            // If it was fully encoded, it works too.
            $content = $decoded;
        }

        // Replace HTML entities like &nbsp; or &amp; with spaces/characters
        $content = html_entity_decode( $content, ENT_QUOTES | ENT_HTML5, 'UTF-8' );

        // Replace HTML tags with spaces to avoid words getting stuck together (e.g. </li><li>)
        $contentWithSpaces = preg_replace( '/<[^>]+>/', ' ', $content );

        // Extract words, including those with numbers (e.g. "paragraph 1")
        // Also keep the original case for some matching scenarios if needed, but for now we focus on lower
        $normalizedContent = strtolower( $contentWithSpaces );

        // Use a more comprehensive regex to split by any non-alphanumeric character
        $words = preg_split( '/[^a-z0-9]+/i', $normalizedContent );
        $words = array_filter( $words, function ( $word ) {
            return strlen( $word ) >= 2; // Lowered to 2 to catch more potential matches
        } );

        $words = array_unique( $words );

        if ( empty( $words ) ) {
            return response()->json( [] );
        }

        $exclude = (array)$request->get( 'exclude' );
        // Ensure exclude is an array of IDs
        if ( count( $exclude ) === 1 && str_contains( $exclude[ 0 ], ',' ) ) {
            $exclude = explode( ',', $exclude[ 0 ] );
        }
        $exclude = array_filter( array_map( 'intval', $exclude ) );

        $for = $request->get( 'for', 'post' );
        $postType = PostType::query()->where( 'slug', $for )->first();

        $suggestions = Tag::query()->where( 'post_type_id', $postType?->id )
            ->where( function ( $query ) use ( $words ) {
                $like = DB::connection()->getDriverName() === 'pgsql' ? 'ILIKE' : 'LIKE';
                foreach ( array_slice( $words, 0, 50 ) as $word ) {
                    $query->orWhere( 'name', $like, '%' . $word . '%' );
                    $query->orWhere( 'slug', $like, '%' . $word . '%' );
                }
            } )
            ->when( !empty( $exclude ), function ( $query ) use ( $exclude ) {
                $query->whereNotIn( 'id', $exclude );
            } )
            ->limit( 10 )->get();

        // If still no suggestions, try exact word matches (case-insensitive)
        if ( $suggestions->isEmpty() && !empty( $words ) ) {
            $suggestions = Tag::query()->where( function ( $query ) use ( $words ) {
                if ( DB::connection()->getDriverName() === 'pgsql' ) {
                    foreach ( array_slice( $words, 0, 50 ) as $word ) {
                        $query->orWhere( 'name', 'ILIKE', $word );
                        $query->orWhere( 'slug', 'ILIKE', $word );
                    }
                }
                else {
                    $query->whereIn( 'name', $words )
                        ->orWhereIn( 'slug', $words );
                }
            } )
                ->when( !empty( $exclude ), function ( $query ) use ( $exclude ) {
                    $query->whereNotIn( 'id', $exclude );
                } )
                ->limit( 10 )->get();
        }

        // If still no suggestions, try case-insensitive LIKE (especially for SQLite/Postgres)
        if ( $suggestions->isEmpty() && !empty( $words ) ) {
            $suggestions = Tag::query()->where( function ( $query ) use ( $words ) {
                $like = DB::connection()->getDriverName() === 'pgsql' ? 'ILIKE' : 'LIKE';
                foreach ( array_slice( $words, 0, 50 ) as $word ) {
                    $query->orWhere( 'name', $like, '%' . strtolower( $word ) . '%' );
                    $query->orWhere( 'slug', $like, '%' . strtolower( $word ) . '%' );
                }
            } )
                ->when( !empty( $exclude ), function ( $query ) use ( $exclude ) {
                    $query->whereNotIn( 'id', $exclude );
                } )
                ->limit( 10 )->get();
        }

        // Final Fallback: if STILL no suggestions, return some popular or recent tags
        if ( $suggestions->isEmpty() ) {
            $suggestions = Tag::latest()
                ->when( !empty( $exclude ), function ( $query ) use ( $exclude ) {
                    $query->whereNotIn( 'id', $exclude );
                } )
                ->limit( 5 )->get();
        }

        // Convert existing suggestions to a standard format
        $results = $suggestions->map( function ( $tag ) {
            return [
                'id' => $tag->id,
                'name' => $tag->name,
                'exists' => true,
            ];
        } )->toArray();

        // New Logic: Suggest new tags from content words
        // 1. Filter out words that are already suggested or excluded
        $existingNames = $suggestions->pluck( 'name' )->map( 'strtolower' )->toArray();
        $excludedIds = $exclude;
        $excludedNames = Tag::query()->whereIn( 'id', $excludedIds )->pluck( 'name' )->map( 'strtolower' )->toArray();

        $stopWords = [ 'the', 'and', 'for', 'with', 'that', 'this', 'from', 'have', 'were', 'your', 'will', 'some', 'they', 'been', 'would', 'there', 'their', 'which', 'about', 'when', 'make', 'into', 'than', 'only', 'other', 'them', 'could', 'good', 'some', 'even', 'over', 'well', 'also', 'most', 'very', 'many', 'does', 'should', 'might' ];

        $newPotentialTags = [];
        foreach ( $words as $word ) {
            $wordLower = strtolower( $word );
            if ( strlen( $wordLower ) < 3 ) {
                continue;
            }
            if ( in_array( $wordLower, $stopWords ) ) {
                continue;
            }
            if ( in_array( $wordLower, $existingNames ) ) {
                continue;
            }
            if ( in_array( $wordLower, $excludedNames ) ) {
                continue;
            }

            $newPotentialTags[] = [
                'id' => null,
                'name' => ucwords( $wordLower ),
                'exists' => false,
            ];

            if ( count( $newPotentialTags ) >= 10 ) {
                break;
            }
        }

        $finalResults = array_merge( $results, $newPotentialTags );

        if ( empty( $finalResults ) ) {
            $totalTagsCount = Tag::count();
        }

        return response()->json( $finalResults );
    }

    public function edit( Request $request, Tag $tag )
    {
        ScriptManager::enqueueScript( 'tags', asset( 'admin-resources/tags/js/tags.js' ), [ 'jquery' ] );
        AdminMenu::setActive( 'tags' );
        $for = $request->get( 'for', 'post' );
        $postTypes = PostType::query()->where( 'enabled', true )
            ->where( 'slug', '!=', 'page' )
            ->get();
        return view( 'admin.tags.edit', compact( 'tag', 'for', 'postTypes' ) );
    }

    public function update( Request $request, Tag $tag )
    {
        $data = $request->validate( [
            'name' => 'required|string|max:255',
            'slug' => 'nullable|string|max:255',
            'post_type_id' => 'nullable|exists:post_types,id',
        ] );

        if ( isset( $data[ 'post_type_id' ] ) ) {
            $tag->post_type_id = $data[ 'post_type_id' ];
        }

        $data[ 'slug' ] = $this->generateUniqueSlug( $data[ 'slug' ] ?: $data[ 'name' ], $tag->post_type_id, $tag->id );

        $tag->update( $data );

        // Allow plugins to save extra data
        do_action( 'valpress_admin_save_tag', $tag, $request );

        return redirect()->route( 'admin.tags.edit', [ 'tag' => $tag->id, 'for' => $request->get( 'for', 'post' ) ] )->with( 'success', __( 'Tag updated successfully.' ) );
    }

    public function generateUniqueSlug( $title, $postTypeId, $id = null )
    {
        $slug = Str::slug( $title );
        $originalSlug = $slug;
        $count = 1;

        while ( Tag::query()->where( 'slug', $slug )->where( 'post_type_id', $postTypeId )->where( 'id', '!=', $id )->exists() ) {
            $slug = $originalSlug . '-' . $count;
            $count++;
        }

        return $slug;
    }

    public function checkSlug( Request $request )
    {
        $title = $request->get( 'title' );
        $id = $request->get( 'id' );
        $for = $request->get( 'for', 'post' );
        $postType = PostType::query()->where( 'slug', $for )->first();

        return response()->json( [ 'slug' => $this->generateUniqueSlug( $title, $postType?->id, $id ) ] );
    }

    public function destroy( Request $request, Tag $tag )
    {
        $id = $tag->id;
        $tag->delete();
        do_action( 'valpress_tag_deleted', $id );
        return redirect()->route( 'admin.tags.index', [ 'for' => $request->get( 'for', 'post' ) ] )->with( 'success', __( 'Tag deleted successfully.' ) );
    }
}
