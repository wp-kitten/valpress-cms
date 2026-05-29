<?php

namespace App\Core;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use ZipArchive;

class BackupManager
{
    /**
     * Export all posts and meta to a JSON file.
     */
    public static function exportDatabase()
    {
        $data = [
            'posts' => DB::table( 'posts' )->get(),
            'postmeta' => DB::table( 'postmeta' )->get(),
            'categories' => DB::table( 'categories' )->get(),
            'tags' => DB::table( 'tags' )->get(),
            'category_post' => DB::table( 'category_post' )->get(),
            'post_tag' => DB::table( 'post_tag' )->get(),
        ];

        $filename = 'backup_' . date( 'Y-m-d_H-i-s' ) . '.json';
        Storage::put( 'backups/' . $filename, json_encode( $data, JSON_PRETTY_PRINT ) );

        return storage_path( 'app/backups/' . $filename );
    }

    /**
     * Export all media files to a ZIP.
     */
    public static function exportMedia()
    {
        $zip = new ZipArchive();
        $filename = 'media_backup_' . date( 'Y-m-d_H-i-s' ) . '.zip';
        $zipPath = storage_path( 'app/backups/' . $filename );

        if ( !File::exists( storage_path( 'app/backups' ) ) ) {
            File::makeDirectory( storage_path( 'app/backups' ), 0755, true );
        }

        if ( $zip->open( $zipPath, ZipArchive::CREATE ) === true ) {
            $files = File::allFiles( public_path( 'uploads' ) );
            foreach ( $files as $file ) {
                $zip->addFile( $file->getRealPath(), 'uploads/' . $file->getRelativePathname() );
            }
            $zip->close();
        }

        return $zipPath;
    }
}
