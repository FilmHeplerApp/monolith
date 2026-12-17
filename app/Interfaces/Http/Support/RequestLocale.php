<?php

declare(strict_types=1);

namespace App\Interfaces\Http\Support;

use App\Application\Users\UseCases\FindUserLanguageHandler;
use App\Domain\Users\Enums\UserPreference\Language;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;

final readonly class RequestLocale
{
    public const string ATTRIBUTE = 'locale';


    public function __construct(private FindUserLanguageHandler $userLanguage) {}

    public function apply(Request $request): void
    {
        $userId = AuthenticatedUserId::of($request);
        $language = $userId === null ? null : $this->userLanguage->handle($userId);

        $this->set($request, $language?->value ?? self::fromHeader($request));
    }

    public function applyIfMissing(Request $request): void
    {
        if (!$request->attributes->has(self::ATTRIBUTE)) {
            $this->set($request, self::fromHeader($request));
        }
    }


    private function set(Request $request, string $locale): void
    {
        $request->attributes->set(self::ATTRIBUTE, $locale);
        App::setLocale($locale);
    }

    private static function fromHeader(Request $request): string
    {
        foreach ($request->getLanguages() as $candidate) {
            $language = Language::tryFrom(strtolower(substr($candidate, 0, 2)));

            if ($language !== null) {
                return $language->value;
            }
        }

        return (string) config('app.locale');
    }
}
