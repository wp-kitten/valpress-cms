<?php

namespace App\Http\Controllers\Admin;

use App\Core\ScriptManager;
use App\Http\Controllers\Controller;
use App\Models\Media;
use App\Models\Post;
use App\Models\Setting;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Intervention\Image\Facades\Image;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

class MediaController extends Controller
{
    public function index()
    {
        ScriptManager::enqueueScript( 'media-index', asset( 'admin-resources/media/js/media-index.js' ), [ 'jquery' ] );

        $disk = Setting::get( 'filesystem_disk', 'public' );
        $uploadsSize = null;

        if ( $disk === 'public' ) {
            $uploadsSize = Cache::remember( 'valpress_uploads_size', 15 * 60, function () {
                return $this->getDirectorySize( public_path( 'uploads' ) );
            } );
        }

        return view( 'admin.media.index', compact( 'disk', 'uploadsSize' ) );
    }

    private function getDirectorySize( $path )
    {
        $size = 0;
        if ( !file_exists( $path ) ) {
            return $size;
        }

        foreach ( new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $path ) ) as $file ) {
            if ( $file->isFile() ) {
                $size += $file->getSize();
            }
        }
        return $size;
    }

    public function list( Request $request )
    {
        $query = Media::query();

        // Filtering by post_id (folder organization)
        if ( $request->has( 'post_id' ) ) {
            $postId = $request->get( 'post_id' );
            $query->where( function ( $q ) use ( $postId ) {
                $q->where( 'post_id', $postId )
                    ->orWhereNull( 'post_id' );
            } );
        }

        // Filtering by file type
        if ( $request->has( 'type' ) && $request->get( 'type' ) !== 'all' ) {
            $type = $request->get( 'type' );
            if ( $type === 'image' ) {
                $query->where( 'mime_type', 'like', 'image/%' );
            }
            elseif ( $type === 'video' ) {
                $query->where( 'mime_type', 'like', 'video/%' );
            }
            elseif ( $type === 'document' ) {
                $query->whereIn( 'mime_type', [ 'application/pdf', 'application/msword', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document' ] );
            }
        }

        // Search by name
        if ( $request->has( 's' ) && !empty( $request->get( 's' ) ) ) {
            $s = $request->get( 's' );
            $query->where( 'filename', 'like', "%{$s}%" )
                ->orWhere( 'original_name', 'like', "%{$s}%" );
        }

        $media = $query->latest()->paginate( 24 );

        // Add metadata to items
        $media->getCollection()->transform( function ( $item ) {
            $item->upload_date = $item->created_at->format( 'Y-m-d H:i' );
            $item->full_url = $item->url;

            // Generate thumbnail URL
            $thumbnailUrl = $item->url;
            if ( isset( $item->metadata[ 'sizes' ][ 'thumbnail' ] ) ) {
                $thumbData = $item->metadata[ 'sizes' ][ 'thumbnail' ];
                $folder = dirname( $item->path );
                $thumbPath = $folder . '/' . $thumbData[ 'file' ];
                $thumbnailUrl = Storage::disk( $item->disk )->url( $thumbPath );
            }
            $item->thumbnail_url = $thumbnailUrl;

            // Map new table fields to what JS expects if needed, or update JS
            $item->post_title = $item->original_name;
            $item->post_mime_type = $item->mime_type;
            $item->post_content = $item->path;
            $item->file_size = $item->size;
            // For dimensions, we might need to store them in media table or use meta
            return $item;
        } );

        // If no media found in new table, fallback to old post-based attachments for listing (backward compatibility)
        if ( $media->isEmpty() && !$request->has( 's' ) && $request->get( 'type' ) === 'all' ) {
            $oldMedia = Post::query()->where( 'post_type', 'attachment' )->latest()->paginate( 24 );
            if ( $oldMedia->isNotEmpty() ) {
                $oldMedia->getCollection()->transform( function ( $item ) {
                    $item->file_size = $item->getMeta( '_file_size' );
                    $item->dimensions = $item->getMeta( '_dimensions' );
                    $item->upload_date = $item->created_at->format( 'Y-m-d H:i' );
                    $url = $item->post_content;
                    $fullUrl = str_starts_with( $url, 'http' ) ? $url : asset( 'uploads/' . $url );
                    $item->full_url = $fullUrl;
                    $item->thumbnail_url = $fullUrl; // Fallback for old media
                    // Map to common fields
                    $item->original_name = $item->post_title;
                    $item->mime_type = $item->post_mime_type;
                    $item->path = $item->post_content;
                    $item->is_old = true; // Mark as old for deletion logic
                    return $item;
                } );
                return response()->json( $oldMedia );
            }
        }

        return response()->json( $media );
    }

    public function upload( Request $request )
    {
        try {
            $request->validate( [
                'file' => 'required|file|mimes:jpeg,png,jpg,gif,svg,mp4,mov,pdf,doc,docx,xls,xlsx,zip|max:10240',
                'post_id' => 'nullable|integer',
            ] );
        }
        catch ( ValidationException $e ) {
            Log::error( 'Media upload validation failed', [
                'errors' => $e->errors(),
                'request' => $request->all(),
            ] );
            return response()->json( [
                'success' => false,
                'message' => __( 'Validation failed' ),
                'errors' => $e->errors(),
            ], 422 );
        }

        if ( $request->hasFile( 'file' ) ) {
            $file = $request->file( 'file' );
            $originalName = $file->getClientOriginalName();
            $extension = $file->getClientOriginalExtension();
            $baseName = pathinfo( $originalName, PATHINFO_FILENAME );

            // Generate hash based on name + timestamp
            $hash = md5( $baseName . time() );
            $fileName = $hash . '.' . $extension;

            // Determine folder
            $postId = $request->get( 'post_id' );
            $folder = 'general';
            if ( $postId ) {
                $folder = 'posts/' . $postId;
            }

            // Get configured disk
            $disk = Setting::get( 'filesystem_disk', 'public' );

            // Update config if s3 settings are present in DB (already handled in AppServiceProvider, but redundant check here for immediate apply)
            if ( $disk === 's3' ) {
                config( [
                    'filesystems.disks.s3.key' => Setting::get( 'aws_access_key_id' ),
                    'filesystems.disks.s3.secret' => Setting::get( 'aws_secret_access_key' ),
                    'filesystems.disks.s3.region' => Setting::get( 'aws_default_region' ),
                    'filesystems.disks.s3.bucket' => Setting::get( 'aws_bucket' ),
                    'filesystems.disks.s3.url' => Setting::get( 'aws_url' ),
                ] );
            }

            // Path relative to disk root
            $path = $file->store( $folder, $disk );

            $metadata = [];
            $mimeType = $file->getClientMimeType();

            // Handle image resizing if supported
            if ( in_array( $mimeType, config( 'valpress.media.resizable_mimes', [] ) ) ) {
                try {
                    $sizes = config( 'valpress.media.sizes', [] );
                    $image = Image::make( $file->getRealPath() );

                    // Store original dimensions in metadata
                    $metadata[ 'width' ] = $image->width();
                    $metadata[ 'height' ] = $image->height();
                    $metadata[ 'sizes' ] = [];

                    foreach ( $sizes as $sizeName => $dimensions ) {
                        $tempImage = clone $image;
                        $width = $dimensions[ 'width' ];
                        $height = $dimensions[ 'height' ];
                        $crop = $dimensions[ 'crop' ] ?? false;

                        if ( $crop && $width && $height ) {
                            $tempImage->fit( $width, $height );
                        }
                        else {
                            $tempImage->resize( $width, $height, function ( $constraint ) {
                                $constraint->aspectRatio();
                                $constraint->upsize();
                            } );
                        }

                        $sizeFileName = $hash . '-' . $sizeName . '.' . $extension;
                        $sizePath = $folder . '/' . $sizeFileName;

                        Storage::disk( $disk )->put( $sizePath, (string)$tempImage->encode() );

                        $metadata[ 'sizes' ][ $sizeName ] = [
                            'file' => $sizeFileName,
                            'width' => $tempImage->width(),
                            'height' => $tempImage->height(),
                            'mime-type' => $mimeType,
                        ];
                    }
                }
                catch ( Exception $e ) {
                    Log::error( 'Error generating image sizes: ' . $e->getMessage() );
                }
            }

            try {
                $media = Media::create( [
                    'filename' => basename( $path ),
                    'path' => $path,
                    'disk' => $disk,
                    'size' => $file->getSize(),
                    'mime_type' => $mimeType,
                    'author_id' => auth()->id() ?: 1,
                    'post_id' => $postId,
                    'original_name' => $originalName,
                    'metadata' => $metadata,
                ] );

                // For backward compatibility with post-based attachments (optional but helps)
                // Actually, let's NOT create Post entries anymore if we are moving to Media table.
                // But we need to make sure featured images and other parts use Media IDs or paths.

                return response()->json( [ 'success' => true, 'media' => $media, 'attachment' => $media ] ); // 'attachment' for JS compatibility
            }
            catch ( Exception $e ) {
                Log::error( 'Media database insertion failed', [
                    'error' => $e->getMessage(),
                    'trace' => $e->getTraceAsString(),
                ] );
                return response()->json( [
                    'success' => false,
                    'message' => __( 'Database error: :error', [ 'error' => $e->getMessage() ] ),
                ], 500 );
            }
        }

        return response()->json( [ 'success' => false, 'message' => __( 'No file uploaded' ) ], 400 );
    }

    public function destroy( $id )
    {
        // Try finding in Media table first
        $media = Media::find( $id );
        if ( $media ) {
            try {
                // Delete original file
                if ( Storage::disk( $media->disk )->exists( $media->path ) ) {
                    Storage::disk( $media->disk )->delete( $media->path );
                }

                // Delete generated sizes
                if ( !empty( $media->metadata ) && isset( $media->metadata[ 'sizes' ] ) ) {
                    $folder = dirname( $media->path );
                    foreach ( $media->metadata[ 'sizes' ] as $size ) {
                        $sizePath = $folder . '/' . $size[ 'file' ];
                        if ( Storage::disk( $media->disk )->exists( $sizePath ) ) {
                            Storage::disk( $media->disk )->delete( $sizePath );
                        }
                    }
                }
            }
            catch ( Exception $e ) {
                Log::error( "Error deleting file for media {$id}: " . $e->getMessage() );
            }
            $media->delete();
            return response()->json( [ 'success' => true ] );
        }

        // Fallback to Post table (backward compatibility)
        $post = Post::query()->where( 'id', $id )->where( 'post_type', 'attachment' )->first();
        if ( $post ) {
            // Use PostController logic for physical file deletion
            try {
                if ( !empty( $post->post_content ) ) {
                    $filePath = str_replace( 'uploads/', '', $post->post_content );
                    if ( Storage::disk( 'public' )->exists( $filePath ) ) {
                        Storage::disk( 'public' )->delete( $filePath );
                    }
                }
            }
            catch ( Exception $e ) {
                Log::error( "Error deleting file for post {$id}: " . $e->getMessage() );
            }
            $post->forceDelete();
            return response()->json( [ 'success' => true ] );
        }

        return response()->json( [ 'success' => false, 'message' => 'Media not found' ], 404 );
    }

    public function migrate()
    {
        $posts = Post::query()->where( 'post_type', 'attachment' )->get();
        $count = 0;

        foreach ( $posts as $post ) {
            // Check if already migrated (by a path)
            if ( Media::query()->where( 'path', $post->post_content )->exists() ) {
                continue;
            }

            // Extract filename from a path
            $filename = basename( $post->post_content );

            Media::query()->create( [
                'filename' => $filename,
                'path' => $post->post_content,
                'disk' => 'public', // Assume public for old ones
                'size' => $post->getMeta( '_file_size' ) ?? 0,
                'mime_type' => $post->post_mime_type,
                'author_id' => $post->author_id,
                'post_id' => null, // We don't easily know which post it belongs to from the attachment entry itself if not set
                'original_name' => $post->post_title,
            ] );

            $count++;
        }

        return response()->json( [
            'success' => true,
            'message' => __( 'Successfully migrated :count media items.', [ 'count' => $count ] ),
        ] );
    }
}
