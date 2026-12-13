<?php

namespace Wruczek\TSWebsite\Utils;

/**
 * Stores uploaded images in /uploads.
 * The file extension is derived from the detected content type, never from the
 * client-supplied name, so an upload can not end up as an executable script.
 */
class ImageUpload {

    private const EXTENSIONS = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/gif'  => 'gif',
        'image/webp' => 'webp',
    ];

    /**
     * @param array $file Single entry of $_FILES
     * @return string Path relative to the website root, e.g. "uploads/img_abc.jpg"
     * @throws \RuntimeException with a message that can be shown to the admin
     */
    public static function store(array $file, string $folder = 'uploads', string $prefix = 'img_'): string {
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            throw new \RuntimeException(\Wruczek\TSWebsite\I18n::t('ADMIN_UPLOAD_FAILED', 'admin'));
        }

        $mime = mime_content_type($file['tmp_name']);
        $extension = self::EXTENSIONS[$mime] ?? null;

        if ($extension === null || @getimagesize($file['tmp_name']) === false) {
            throw new \RuntimeException(\Wruczek\TSWebsite\I18n::t('ADMIN_UPLOAD_FORMAT', 'admin'));
        }

        $dir = __BASE_DIR . '/' . $folder;
        if (!is_dir($dir) && !mkdir($dir, 0755, true)) {
            throw new \RuntimeException(\Wruczek\TSWebsite\I18n::t('ADMIN_UPLOAD_FOLDER', 'admin'));
        }

        $name = $prefix . bin2hex(random_bytes(12)) . '.' . $extension;
        if (!move_uploaded_file($file['tmp_name'], "$dir/$name")) {
            throw new \RuntimeException(\Wruczek\TSWebsite\I18n::t('ADMIN_UPLOAD_SAVE', 'admin'));
        }

        return "$folder/$name";
    }
}
