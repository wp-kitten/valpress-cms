<?php

namespace App\Http\Controllers\Admin;

use App\Core\MenuManager;
use App\Core\ScriptManager;
use App\Http\Controllers\Controller;
use App\Models\Menu;
use App\Models\MenuItem;
use Illuminate\Http\Request;

class MenuController extends Controller
{
    public function index()
    {
        $menus = Menu::all();
        $locations = MenuManager::getMenuLocations();
        return view( 'admin.menus.index', compact( 'menus', 'locations' ) );
    }

    public function store( Request $request )
    {
        $request->validate( [
            'name' => 'required|string|max:255',
            'location' => 'nullable|string|unique:menus,location',
            'type' => 'required|string|in:' . implode( ',', array_keys( valpress_menu_types() ) ),
        ] );

        $menu = Menu::create( $request->all() );

        return redirect()->route( 'admin.menus.edit', $menu->id )->with( 'success', __( 'Menu created successfully.' ) );
    }

    public function edit( Menu $menu )
    {
        ScriptManager::enqueueScript( 'sortablejs', asset( '3rd-party/sortablejs/Sortable.min.js' ), [], '1.15.0' );
        ScriptManager::enqueueScript( 'menu-edit', asset( 'admin-resources/menus/js/menu-edit.js' ), [ 'jquery', 'sortablejs' ] );
        $menu->load( [ 'allItems' => function ( $q ) {
            $q->orderBy( 'order' );
        } ] );
        $locations = MenuManager::getMenuLocations();

        return view( 'admin.menus.edit', compact( 'menu', 'locations' ) );
    }

    public function update( Request $request, Menu $menu )
    {
        $request->validate( [
            'name' => 'required|string|max:255',
            'location' => 'nullable|string|unique:menus,location,' . $menu->id,
            'type' => 'required|string|in:' . implode( ',', array_keys( valpress_menu_types() ) ),
        ] );

        $menu->update( $request->only( [ 'name', 'location', 'type' ] ) );

        return redirect()->route( 'admin.menus.edit', $menu->id )->with( 'success', __( 'Menu settings updated successfully.' ) );
    }

    public function updateItems( Request $request, Menu $menu )
    {
        $request->validate( [
            'menu_structure' => 'required|string',
        ] );

        $structure = json_decode( $request->menu_structure, true );
        $savedIds = $this->saveMenuStructure( $menu->id, $structure );

        // Clean up items not in the saved structure
        MenuItem::query()->where( 'menu_id', $menu->id )->whereNotIn( 'id', $savedIds )->delete();

        if ( $request->ajax() ) {
            return response()->json( [
                'success' => true,
                'message' => __( 'Menu items saved successfully.' ),
            ] );
        }

        return redirect()->route( 'admin.menus.edit', $menu->id )->with( 'success', __( 'Menu items saved successfully.' ) );
    }

    protected function saveMenuStructure( $menuId, $structure, $parentId = null )
    {
        $savedIds = [];

        foreach ( $structure as $index => $itemData ) {
            $id = !empty( $itemData[ 'id' ] ) ? $itemData[ 'id' ] : null;

            $item = MenuItem::updateOrCreate(
                [ 'id' => $id ],
                [
                    'menu_id' => $menuId,
                    'parent_id' => $parentId,
                    'title' => $itemData[ 'title' ],
                    'url' => $itemData[ 'url' ],
                    'type' => $itemData[ 'type' ] ?? array_key_first( valpress_menu_types() ),
                    'order' => $index,
                ]
            );

            $savedIds[] = $item->id;

            if ( !empty( $itemData[ 'children' ] ) ) {
                $childIds = $this->saveMenuStructure( $menuId, $itemData[ 'children' ], $item->id );
                $savedIds = array_merge( $savedIds, $childIds );
            }
        }

        return $savedIds;
    }

    public function destroy( Menu $menu )
    {
        $menu->delete();
        return redirect()->route( 'admin.menus.index' )->with( 'success', __( 'Menu deleted successfully.' ) );
    }

    public function addItem( Request $request, Menu $menu )
    {
        $request->validate( [
            'title' => 'required|string|max:255',
            'url' => 'required|string',
            'type' => 'required|string|in:' . implode( ',', array_keys( valpress_menu_types() ) ),
        ] );

        $menu->allItems()->create( $request->all() );

        return back()->with( 'success', __( 'Menu item added successfully.' ) );
    }
}
