<?php

declare(strict_types=1);

namespace App\Interfaces\Http\Requests\Profile;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\PostTooLargeException;
use Illuminate\Http\UploadedFile;

final class UploadMyAvatarRequest extends FormRequest
{
    private const string FIELD = 'avatar';
    private const array MIME_TYPES = ['image/jpeg', 'image/png', 'image/webp'];


    public function rules(): array
    {
        return [
            self::FIELD => ['bail', 'required', 'file', 'mimetypes:'.implode(',', self::MIME_TYPES)],
        ];
    }

    public function contents(): string
    {
        return $this->file(self::FIELD)->getContent();
    }


    protected function prepareForValidation(): void
    {
        $file = $this->file(self::FIELD);

        if ($file instanceof UploadedFile && self::isTooLarge($file)) {
            throw new PostTooLargeException;
        }
    }


    private static function isTooLarge(UploadedFile $file): bool
    {
        if (!$file->isValid()) {
            return in_array($file->getError(), [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true);
        }

        return $file->getSize() > (int) config('profile.avatar_max_bytes');
    }
}
