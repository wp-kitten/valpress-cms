<?php

namespace App\Http\Controllers\Admin;

use App\Core\AdminMenu;
use App\Core\ScriptManager;
use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\PostType;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class CategoryController extends Controller
{
    public function index( Request $request )
    {
        ScriptManager::enqueueScript( 'categories', asset( 'admin-resources/categories/js/categories.js' ), [ 'jquery' ] );
        $for = $request->get( 'for', 'post' );
        $postType = PostType::query()->where( 'slug', $for )->first();
        $postTypes = PostType::query()->where( 'enabled', true )
            ->where( 'slug', '!=', 'page' )
            ->get();

        $source_id = $request->get( 'source' );
        $lang = $request->get( 'locale' ); // valpress_get_create_route uses 'locale' for categories/tags

        if ( $source_id && $lang ) {
            $sourceCategory = Category::find( $source_id );
            if ( $sourceCategory ) {
                $newCategory = $sourceCategory->replicate();
                $newCategory->name = $sourceCategory->name . ' (' . strtoupper( $lang ) . ')';
                $newCategory->slug = $this->generateUniqueSlug( $newCategory->name, $sourceCategory->post_type_id );
                $newCategory->save();

                // Link translations
                $request->merge( [ 'i18n_translations' => [ $lang => $newCategory->id ] ] );
                do_action( 'valpress_admin_save_category', $newCategory, $request );

                return redirect()->route( 'admin.categories.edit', [ 'category' => $newCategory->id, 'for' => $for ] )
                    ->with( 'success', __( 'Category duplicated for :lang successfully.', [ 'lang' => strtoupper( $lang ) ] ) );
            }
        }

        $categories = Category::with( 'parent', 'postType' )
            ->withCount( 'posts' )
            ->where( 'post_type_id', $postType?->id )
            ->latest()->paginate( 20 );
        $allCategories = Category::query()->where( 'post_type_id', $postType?->id )->get();
        return view( 'admin.categories.index', compact( 'categories', 'allCategories', 'for', 'postTypes' ) );
    }

    public function store( Request $request )
    {
        $data = $request->validate( [
            'name' => 'required|string|max:255',
            'slug' => 'nullable|string|max:255',
            'description' => 'nullable|string',
            'parent_id' => 'nullable|exists:categories,id',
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

        $category = Category::create( $data );

        return redirect()->route( 'admin.categories.edit', [ 'category' => $category->id, 'for' => $for ] )->with( 'success', __( 'Category created successfully.' ) );
    }

    public function ajaxStore( Request $request )
    {
        $data = $request->validate( [
            'name' => 'required|string|max:255',
            'parent_id' => 'nullable|exists:categories,id',
            'for' => 'nullable|string',
        ] );

        $for = $data[ 'for' ] ?? 'post';
        $postType = PostType::query()->where( 'slug', $for )->first();

        $data[ 'slug' ] = $this->generateUniqueSlug( $data[ 'name' ], $postType?->id );
        $data[ 'post_type_id' ] = $postType?->id;

        $category = Category::create( $data );

        return response()->json( [
            'success' => true,
            'category' => $category,
        ] );
    }

    public function ajaxUpdate( Request $request, Category $category )
    {
        $data = $request->validate( [
            'name' => 'required|string|max:255',
            'parent_id' => 'nullable|exists:categories,id',
        ] );

        $data[ 'slug' ] = $this->generateUniqueSlug( $data[ 'name' ], $category->post_type_id, $category->id );

        // Prevent setting a child as parent (simple check)
        if ( isset( $data[ 'parent_id' ] ) && $data[ 'parent_id' ] == $category->id ) {
            $data[ 'parent_id' ] = null;
        }

        $category->update( $data );

        return response()->json( [
            'success' => true,
            'category' => $category,
        ] );
    }

    public function ajaxDestroy( Category $category )
    {
        $category->delete();
        return response()->json( [
            'success' => true,
        ] );
    }

    public function edit( Request $request, Category $category )
    {
        ScriptManager::enqueueScript( 'categories-edit', asset( 'admin-resources/categories/js/categories-edit.js' ), [ 'jquery' ] );
        AdminMenu::setActive( 'categories' );
        $categories = Category::query()->where( 'id', '!=', $category->id )->get();
        $for = $request->get( 'for', 'post' );
        $postTypes = PostType::query()->where( 'enabled', true )
            ->where( 'slug', '!=', 'page' )
            ->get();
        return view( 'admin.categories.edit', compact( 'category', 'categories', 'for', 'postTypes' ) );
    }

    public function update( Request $request, Category $category )
    {
        $data = $request->validate( [
            'name' => 'required|string|max:255',
            'slug' => 'nullable|string|max:255',
            'description' => 'nullable|string',
            'parent_id' => 'nullable|exists:categories,id',
            'post_type_id' => 'nullable|exists:post_types,id',
        ] );

        if ( isset( $data[ 'post_type_id' ] ) ) {
            $category->post_type_id = $data[ 'post_type_id' ];
        }

        $data[ 'slug' ] = $this->generateUniqueSlug( $data[ 'slug' ] ?: $data[ 'name' ], $category->post_type_id, $category->id );

        // Prevent setting a child as parent (simple check)
        if ( isset( $data[ 'parent_id' ] ) && $data[ 'parent_id' ] == $category->id ) {
            $data[ 'parent_id' ] = null;
        }

        $category->update( $data );

        // Allow plugins to save extra data
        do_action( 'valpress_admin_save_category', $category, $request );

        return redirect()->route( 'admin.categories.edit', [ 'category' => $category->id, 'for' => $request->get( 'for', 'post' ) ] )->with( 'success', __( 'Category updated successfully.' ) );
    }

    public function generateUniqueSlug( $title, $postTypeId, $id = null )
    {
        $slug = Str::slug( $title );
        $originalSlug = $slug;
        $count = 1;

        while ( Category::query()->where( 'slug', $slug )->where( 'post_type_id', $postTypeId )->where( 'id', '!=', $id )->exists() ) {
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

    public function destroy( Request $request, Category $category )
    {
        $id = $category->id;
        $category->delete();
        do_action( 'valpress_category_deleted', $id );
        return redirect()->route( 'admin.categories.index', [ 'for' => $request->get( 'for', 'post' ) ] )->with( 'success', __( 'Category deleted successfully.' ) );
    }
}
