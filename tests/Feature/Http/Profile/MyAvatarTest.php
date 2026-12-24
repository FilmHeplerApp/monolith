<?php

declare(strict_types=1);

namespace Tests\Feature\Http\Profile;

use App\Application\Media\Contracts\ImageStorageContract;
use App\Application\Media\Exceptions\ImageStorageException;
use App\Domain\Users\Entities\User;
use App\Domain\Users\Repositories\UserRepository;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Mockery;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\Auth\ConflictingUserRepository;

final class MyAvatarTest extends ProfileApiTestCase
{
    private array $files = [];


    public static function otherFormats(): iterable
    {
        yield 'png' => ['png', IMAGETYPE_PNG];
        yield 'webp' => ['webp', IMAGETYPE_WEBP];
    }

    public static function uploadLimitErrors(): iterable
    {
        yield 'upload_max_filesize' => [UPLOAD_ERR_INI_SIZE];
        yield 'MAX_FILE_SIZE of the form' => [UPLOAD_ERR_FORM_SIZE];
    }

    public static function forbiddenDimensions(): iterable
    {
        yield 'both sides are too small' => [100, 100];
        yield 'one side is too small' => [1000, 127];
        yield 'one side is too large' => [8001, 128];
        yield 'too many pixels' => [5001, 5000];
    }

    #[Test]
    public function it_stores_a_compressed_avatar_and_returns_the_profile(): void
    {
        $user = $this->signIn();
        $this->getJson(route('profile.show'))->assertOk()->assertJsonPath('data.avatar', null);

        $response = $this->upload($this->image(1000, 800))->assertOk();

        $key = $this->avatarKey($user);
        self::assertMatchesRegularExpression('#\Ausers/avatars/[0-9a-f\-]{36}/avatar\.webp\z#', (string) $key);
        self::assertSame('https://cdn.example.com/'.$key, $response->json('data.avatar.url'));
        [$width, $height, $type] = getimagesizefromstring((string) Storage::disk('s3')->get((string) $key));
        self::assertSame([256, 256, IMAGETYPE_WEBP], [$width, $height, $type]);
        $this->getJson(route('profile.show'))->assertJsonPath('data.avatar.url', 'https://cdn.example.com/'.$key);
    }

    #[Test]
    #[DataProvider('otherFormats')]
    public function it_accepts_other_supported_formats(string $format, int $type): void
    {
        $user = $this->signIn();
        $file = $this->image(300, 200, $format, 'avatar.'.$format);
        self::assertSame($type, getimagesizefromstring($file->getContent())[2]);

        $this->upload($file)->assertOk();

        $stored = getimagesizefromstring((string) Storage::disk('s3')->get((string) $this->avatarKey($user)));
        self::assertSame(IMAGETYPE_WEBP, $stored[2]);
    }

    #[Test]
    public function a_new_avatar_replaces_the_previous_object(): void
    {
        $user = $this->signIn();
        $this->upload($this->image(200, 200))->assertOk();
        $previous = $this->avatarKey($user);

        $this->upload($this->image(300, 300))->assertOk();

        self::assertNotSame($previous, $this->avatarKey($user));
        self::assertSame([$this->avatarKey($user)], Storage::disk('s3')->allFiles());
    }

    #[Test]
    public function a_failed_deletion_of_the_previous_object_keeps_the_new_avatar(): void
    {
        $user = $this->signIn();
        $this->upload($this->image(200, 200))->assertOk();
        $previous = $this->avatarKey($user);
        $inner = $this->app->make(ImageStorageContract::class);
        $storage = Mockery::mock(ImageStorageContract::class);
        $storage->shouldReceive('put')->once()->andReturnUsing($inner->put(...));
        $storage->shouldReceive('delete')->once()->with($previous)->andThrow(new ImageStorageException('S3 is unavailable.'));
        $this->app->instance(ImageStorageContract::class, $storage);

        $response = $this->upload($this->image(300, 300))->assertOk();

        $key = $this->avatarKey($user);
        self::assertNotSame($previous, $key);
        self::assertSame('https://cdn.example.com/'.$key, $response->json('data.avatar.url'));
        self::assertTrue(Storage::disk('s3')->exists((string) $key));
    }

    #[Test]
    public function it_rejects_an_unsupported_format_by_content(): void
    {
        $this->signIn();

        $this->assertApiError($this->upload($this->image(200, 200, 'gif', 'avatar.jpg')), 422, 'VALIDATION_FAILED')
            ->assertJsonStructure(['error' => ['details' => ['fields' => ['avatar']]]]);
        $this->assertApiError($this->postJson(route('profile.avatar.store')), 422, 'VALIDATION_FAILED');
    }

    #[Test]
    public function it_rejects_a_file_over_the_limit(): void
    {
        $this->signIn();

        $this->assertApiError($this->upload($this->file(str_repeat('a', 6 * 1024 * 1024))), 413, 'PAYLOAD_TOO_LARGE');
    }

    #[Test]
    public function the_size_limit_is_inclusive(): void
    {
        $limit = 5 * 1024 * 1024;
        $contents = str_pad($this->image(200, 200)->getContent(), $limit, "\0");
        $this->signIn();

        $this->upload($this->file($contents))->assertOk();
        $this->assertApiError($this->upload($this->file($contents."\0")), 413, 'PAYLOAD_TOO_LARGE');
    }

    #[Test]
    #[DataProvider('uploadLimitErrors')]
    public function it_reports_a_file_rejected_by_php_as_too_large(int $error): void
    {
        $this->signIn();
        $path = $this->file('')->getPathname();

        $this->assertApiError(
            $this->upload(new UploadedFile($path, 'avatar.jpg', error: $error, test: true)),
            413,
            'PAYLOAD_TOO_LARGE',
        );
    }

    #[Test]
    #[DataProvider('forbiddenDimensions')]
    public function it_rejects_forbidden_dimensions(int $width, int $height): void
    {
        $this->signIn();

        $this->assertApiError($this->upload($this->file($this->pngHeader($width, $height))), 422, 'PROFILE_AVATAR_INVALID_DIMENSIONS')
            ->assertJsonPath('error.details.width', $width)
            ->assertJsonPath('error.details.max_megapixels', 25);
        self::assertSame([], Storage::disk('s3')->allFiles());
    }

    #[Test]
    public function it_rejects_a_broken_image(): void
    {
        $this->signIn();

        $this->assertApiError($this->upload($this->file($this->pngHeader(500, 500))), 422, 'PROFILE_AVATAR_UNPROCESSABLE');
    }

    #[Test]
    public function it_rejects_an_image_with_unreadable_dimensions(): void
    {
        $user = $this->signIn();

        $this->assertApiError($this->upload($this->file("\xFF\xD8\xFF\xE0")), 422, 'PROFILE_AVATAR_UNPROCESSABLE');

        self::assertNull($this->avatarKey($user));
        self::assertSame([], Storage::disk('s3')->allFiles());
    }

    #[Test]
    public function a_failed_save_removes_the_new_object_and_keeps_the_previous_one(): void
    {
        $user = $this->signIn();
        $this->upload($this->image(200, 200))->assertOk();
        $previous = $this->avatarKey($user);
        $this->app->instance(UserRepository::class, new ConflictingUserRepository($this->app->make(UserRepository::class), 2));

        $this->assertApiError($this->upload($this->image(300, 300)), 409, 'CONFLICT');

        self::assertSame($previous, $this->avatarKey($user));
        self::assertSame([$previous], Storage::disk('s3')->allFiles());
    }

    #[Test]
    public function an_unavailable_storage_is_reported_as_503(): void
    {
        $user = $this->signIn();
        $storage = Mockery::mock(ImageStorageContract::class);
        $storage->shouldReceive('put')->once()->andThrow(new ImageStorageException('S3 is unavailable.'));
        $this->app->instance(ImageStorageContract::class, $storage);

        $this->assertApiError($this->upload($this->image(200, 200)), 503, 'SERVICE_UNAVAILABLE');

        self::assertNull($this->avatarKey($user));
    }

    #[Test]
    public function it_deletes_the_avatar_and_repeats_safely(): void
    {
        $user = $this->signIn();
        $this->upload($this->image(200, 200))->assertOk();

        $this->deleteJson(route('profile.avatar.destroy'))->assertNoContent();
        $this->deleteJson(route('profile.avatar.destroy'))->assertNoContent();

        self::assertNull($this->avatarKey($user));
        self::assertSame([], Storage::disk('s3')->allFiles());
        $this->getJson(route('profile.show'))->assertJsonPath('data.avatar', null);
    }

    #[Test]
    public function a_failed_object_deletion_does_not_fail_the_request(): void
    {
        $user = $this->signIn();
        $this->upload($this->image(200, 200))->assertOk();
        $storage = Mockery::mock(ImageStorageContract::class);
        $storage->shouldReceive('delete')->once()->andThrow(new ImageStorageException('S3 is unavailable.'));
        $this->app->instance(ImageStorageContract::class, $storage);

        $this->deleteJson(route('profile.avatar.destroy'))->assertNoContent();

        self::assertNull($this->avatarKey($user));
    }


    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('s3', ['url' => 'https://cdn.example.com']);
    }

    protected function tearDown(): void
    {
        array_map(unlink(...), $this->files);

        parent::tearDown();
    }


    private function upload(UploadedFile $file): TestResponse
    {
        return $this->post(route('profile.avatar.store'), ['avatar' => $file]);
    }

    private function avatarKey(User $user): ?string
    {
        return $this->app->make(UserRepository::class)->findById((int) $user->id)?->avatarKey;
    }

    private function image(
        int    $width,
        int    $height,
        string $format = 'jpeg',
        string $name = 'avatar.jpg',
    ): UploadedFile {
        $image = imagecreatetruecolor($width, $height);
        ob_start();
        match ($format) {
            'jpeg' => imagejpeg($image),
            'png' => imagepng($image),
            'webp' => imagewebp($image),
            'gif' => imagegif($image),
        };

        return $this->file((string) ob_get_clean(), $name);
    }

    private function pngHeader(int $width, int $height): string
    {
        $header = 'IHDR'.pack('NNCCCCC', $width, $height, 8, 2, 0, 0, 0);

        return "\x89PNG\r\n\x1a\n".pack('N', 13).$header.pack('N', crc32($header));
    }

    private function file(string $contents, string $name = 'avatar.jpg'): UploadedFile
    {
        $path = (string) tempnam(sys_get_temp_dir(), 'avatar');
        file_put_contents($path, $contents);
        $this->files[] = $path;

        return new UploadedFile($path, $name, test: true);
    }
}
