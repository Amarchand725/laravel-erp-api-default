<?php

namespace App\Helpers;

use App\Models\Attachment;
use Exception;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Imagine\Gd\Imagine;
use Imagine\Image\Box;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\File;

class FileUploader
{
    public static function uploadFile(
        $file,
        Model|null $parentModel,
        $uploadPath = null,
        $filename = null,
        $oldAttachment = null,
        $comment = null,
        $status = 0,
        $size = null,
        $disk = null,
        $attachmentId = null
    ) {

        // ✅ default disk = s3
        $disk = $disk ?: 's3';

        if ($oldAttachment) {
            self::deleteFile($oldAttachment);
        }

        $uploadPath = $uploadPath ? 'uploads/' . $uploadPath : 'uploads';

        $md5 = null;

        if($parentModel->getMorphClass()=="App\Models\ImportBusiness"){
            $md5 = md5_file($file->getPathname());

            if ($attachment = Attachment::where('md5', $md5)->first()) {
                return $attachment;
            }
        }

        $filename = $filename ?: Str::random(10);
        $originalExtension = strtolower($file->getClientOriginalExtension());

        $serverPath = null;
        $imageWidth = null;
        $imageHeight = null;
        $imageOrientation = null;

        if (self::isImageFile($originalExtension)) {
            try {
                $result = self::convertImageToWebp(
                    $file,
                    $uploadPath,
                    $filename,
                    $size,
                    80,
                    $disk
                );

                if ($result) {
                    [$serverPath, $imageWidth, $imageHeight, $imageOrientation] = $result;
                }
            } catch (Exception $e) {
                Log::error('Image conversion failed: ' . $e->getMessage());
            }
        }

        if (empty($serverPath)) {

            $originalFilename = $filename . '.' . $originalExtension;

            if (in_array($disk, ['s3', 'nyc3'])) {

                $serverPath = Storage::disk($disk)->putFileAs(
                    $uploadPath,
                    $file,
                    $originalFilename,
                    'private'
                );

            } else {

                $file->storeAs($uploadPath, $originalFilename, 'public');
                $serverPath = $uploadPath . '/' . $originalFilename;
            }
        }

        try {
            if(!empty($attachmentId)){
                return self::updateAttachmentRecord([
                    'attachment_id' => $attachmentId,
                    'md5' => $md5,
                    // 'title' => $filename ?? $file->getClientOriginalName(),
                    'type' => $file->getMimeType(),
                    'comment' => $comment,
                    'status' => $status ?? null,
                    'parentModel' => $parentModel,
                    'path' => $serverPath,
                    'width' => $imageWidth,
                    'height' => $imageHeight,
                    'orientation' => $imageOrientation,
                    'disk' => $disk, // ✅ REQUIRED
                ]);
            }else{
                return self::createAttachmentRecord([
                    'md5' => $md5,
                    'title' => $filename ?? $file->getClientOriginalName(),
                    'type' => $file->getMimeType(),
                    'comment' => $comment,
                    'status' => $status,
                    'parentModel' => $parentModel,
                    'path' => $serverPath,
                    'width' => $imageWidth,
                    'height' => $imageHeight,
                    'orientation' => $imageOrientation,
                    'disk' => $disk, // ✅ REQUIRED
                ]);
            }
        } catch (Exception $e) {
            self::deleteUploadedFile($serverPath, $disk);
            throw $e;
        }
    }

    private static function convertImageToWebp(
        string|UploadedFile $source,
        string $uploadPath,
        string $filename,
        ?int $targetSize = null,
        int $quality = 80,
        string $disk = 's3'
    ): ?array {

        $imagine = new Imagine();
        $sourcePath = $source instanceof UploadedFile ? $source->getPathname() : $source;

        $image = $imagine->open($sourcePath);

        $originalSize = $image->getSize();
        $width = $originalSize->getWidth();
        $height = $originalSize->getHeight();

        $exif = @exif_read_data($sourcePath);
        $orientation = $exif['Orientation'] ?? null;

        if ($targetSize && ($width > $targetSize || $height > $targetSize)) {
            if ($width > $height) {
                $newWidth = $targetSize;
                $newHeight = (int) ($height * $targetSize / $width);
            } else {
                $newHeight = $targetSize;
                $newWidth = (int) ($width * $targetSize / $height);
            }

            $image->resize(new Box($newWidth, $newHeight));
            $width = $newWidth;
            $height = $newHeight;
        }

        $webpFilename = $filename . '.webp';

        if (in_array($disk, ['s3', 'nyc3'])) {

            $tempPath = sys_get_temp_dir() . '/' . $webpFilename;

            $image->save($tempPath, [
                'format' => 'webp',
                'quality' => $quality
            ]);

            $cloudPath = $uploadPath . '/' . $webpFilename;

            Storage::disk($disk)->put(
                $cloudPath,
                file_get_contents($tempPath),
                'public'
            );

            unlink($tempPath);

            return [$cloudPath, $width, $height, $orientation];
        }

        $storageFullPath = storage_path('app/public/' . $uploadPath);

        if (!File::exists($storageFullPath)) {
            File::makeDirectory($storageFullPath, 0755, true);
        }

        $webpPath = $storageFullPath . '/' . $webpFilename;

        $image->save($webpPath, [
            'format' => 'webp',
            'quality' => $quality
        ]);

        return [$uploadPath . '/' . $webpFilename, $width, $height, $orientation];
    }

    private static function isImageFile(string $extension): bool
    {
        return in_array($extension, ['jpg', 'jpeg', 'png', 'gif', 'bmp', 'webp']);
    }

    private static function createAttachmentRecord(array $data): Attachment
    {
        $user = Auth::user();

        $attachment = new Attachment();
        $attachment->md5 = $data['md5'];
        $attachment->title = $data['title'];
        $attachment->type = $data['type'];
        $attachment->comment = $data['comment'] ?? null;
        $attachment->status = $data['status'] ?? null;
        $attachment->model_id = $data['parentModel']?->id ?? null;
        $attachment->model_type = $data['parentModel']?->getMorphClass() ?? null;
        $attachment->path = $data['path'];
        $attachment->height = $data['height'];
        $attachment->width = $data['width'];
        $attachment->orientation = $data['orientation'];
        $attachment->author_id = $user?->id;
        $attachment->disk = $data['disk'] ?? 's3'; // ADD
        $attachment->save();

        return $attachment;
    }

    private static function updateAttachmentRecord(array $data): Attachment
    {
        $user = Auth::user();

        $attachment = Attachment::where('id', $data['attachment_id'])->first();
        $attachment->md5 = $data['md5'];
        // $attachment->title = $data['title'];
        $attachment->type = $data['type'];
        $attachment->comment = $data['comment'] ?? null;
        $attachment->status = $data['status'] ?? null;
        $attachment->model_id = $data['parentModel']?->id ?? null;
        $attachment->model_type = $data['parentModel']?->getMorphClass() ?? null;
        $attachment->path = $data['path'];
        $attachment->height = $data['height'];
        $attachment->width = $data['width'];
        $attachment->orientation = $data['orientation'];
        $attachment->author_id = $user?->id;
        $attachment->disk = $data['disk'] ?? 's3'; // ADD
        $attachment->save();

        return $attachment;
    }

    private static function deleteUploadedFile(string $path, string $disk = 's3'): void
    {
        if (in_array($disk, ['s3', 'nyc3'])) {
            Storage::disk($disk)->delete($path);
            return;
        }

        $fullPath = storage_path('app/public/' . $path);

        if (File::exists($fullPath)) {
            File::delete($fullPath);
        }
    }

    public static function deleteFile($path): void
    {
        if (is_numeric($path)) {

            $attachment = Attachment::find($path);

            if ($attachment) {
                self::deleteUploadedFile(
                    $attachment->path,
                    $attachment->disk ?? 's3'
                );

                $attachment->delete();
            }

            return;
        }

        $attachment = Attachment::where('path', $path)->first();

        if ($attachment) {
            self::deleteUploadedFile(
                $attachment->path,
                $attachment->disk ?? 's3'
            );

            $attachment->delete();
        }
    }

    public static function getFileUrl(?string $path, string $disk = 's3'): ?string
    {
        if (empty($path)) {
            return null;
        }

        if (in_array($disk, ['s3', 'nyc3'])) {
            return Storage::disk($disk)->url($path);
        }

        return Storage::disk('public')->url($path);
    }

    /**
     * Get temporary URL for private files (valid for specified minutes)
     */
    public static function getTemporaryUrl(?string $path, string $disk = 's3', int $minutes = 60): ?string
    {
        if (empty($path)) {
            return null;
        }

        $disk = $disk ?? config('filesystems.default', 's3');

        if (in_array($disk, ['s3', 'nyc3'])) {
            return Storage::disk($disk)->temporaryUrl(
                $path,
                now()->addMinutes($minutes)
            );
        }

        return self::getFileUrl($path, $disk);
    }
}
