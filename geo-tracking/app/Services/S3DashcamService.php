<?php

namespace App\Services;

use Aws\S3\S3Client;
use Illuminate\Support\Facades\Log;

class S3DashcamService
{
    public function __construct(private readonly S3Client $client) {}

    public function upload(string $key, string $binary, string $ext): ?string
    {
        $bucket = trim((string) config('filesystems.disks.s3.bucket', ''));
        if ($bucket === '') {
            Log::warning('DASHCAM_USE_S3 is enabled but AWS_BUCKET is not configured.');

            return null;
        }

        $cleanKey = ltrim($key, '/');
        $params = [
            'Bucket' => $bucket,
            'Key' => $cleanKey,
            'Body' => $binary,
            'ContentType' => $this->mimeTypeForExtension($ext),
        ];

        $acl = trim((string) config('filesystems.dashcam_s3_acl', 'public-read'));
        if ($acl !== '') {
            $params['ACL'] = $acl;
        }

        $result = $this->client->putObject($params);

        $customUrl = rtrim((string) config('filesystems.disks.s3.url', ''), '/');
        if ($customUrl !== '') {
            return $customUrl.'/'.$cleanKey;
        }

        $objectUrl = isset($result['ObjectURL']) ? trim((string) $result['ObjectURL']) : '';
        if ($objectUrl !== '') {
            return $objectUrl;
        }

        return $this->client->getObjectUrl($bucket, $cleanKey);
    }

    /**
     * Delete object keys from the configured S3 bucket.
     *
     * @param  array<int, string>  $keys
     */
    public function deleteKeys(array $keys): void
    {
        $bucket = trim((string) config('filesystems.disks.s3.bucket', ''));
        if ($bucket === '' || empty($keys)) {
            return;
        }

        foreach ($keys as $key) {
            $cleanKey = ltrim((string) $key, '/');
            if ($cleanKey === '') {
                continue;
            }

            $this->client->deleteObject([
                'Bucket' => $bucket,
                'Key' => $cleanKey,
            ]);
        }
    }

    private function mimeTypeForExtension(string $ext): string
    {
        return match (strtolower($ext)) {
            'png' => 'image/png',
            'gif' => 'image/gif',
            'webp' => 'image/webp',
            default => 'image/jpeg',
        };
    }
}
