# F03. Аутентификация: регистрация, вход, токены, секретная фраза

Дата: 2026-11-19. Идентификаторы кода — на английском, пояснения — на русском.

Статус: реализовано, кроме пунктов, помеченных «Не сделано» ниже. Ветка `c95d018`, документ актуализирован
2026-12-23 по коду. Отличия от исходной спеки (ветка `doc_for_tasks`) собраны в разделе 15, итоги проверки —
в разделе 13.

### Статус выполнения

Отметки: **Сделано** — как в спеке; **Сделано иначе** — требование выполнено, но не так, как в исходной спеке
(причина — в разделе 15); **Не сделано** — требование не выполнено.

| Раздел | Требование | Статус |
| --- | --- | --- |
| 1 | Цели 1–8 | Сделано |
| 3 | Подключение пакета через VCS, `auth.json`, `autoload-dev` | Сделано |
| 3 | Версия пакета `^1.0` | Не сделано: `dev-first-stage`, тег не опубликован (вопрос 4) |
| 3.1 | `config/jwt.php`, тестовые ключи, `.env.example` | Сделано |
| 3.1 | Отсутствие ключей — ошибка при старте, а не на первом запросе | Сделано иначе: проверка в `boot()` только для HTTP |
| 3.2 | `AuthServiceProvider`, `PackageClockAdapter`, порт `TokenIssuerContract` | Сделано |
| 4.1 | Регистрация | Сделано |
| 4.2 | Вход, фиктивный хеш, подсказка сброса, блокировка | Сделано; дополнительно перепроверка пароля под `FOR SHARE` перед выдачей сессии |
| 4.3 | `PasswordPolicy` | Сделано иначе: папка `Policies` |
| 4.4 | `NicknamePolicy` | Сделано иначе: ник ≥ 5, папка `Policies` |
| 4.5 | `MinimumAgePolicy` | Сделано иначе: папка `Policies` |
| 4.6 | Контракт хеширования | Сделано иначе: `CredentialHasherContract` со строками |
| 4.7 | Секретная фраза | Сделано иначе: словари `ru` и `en`, хеш через SHA-256 |
| 4.8 | Устройство, событие нового устройства | Сделано |
| 4.9 | Блокировка попыток | Сделано иначе: `CacheLoginThrottle`, попытка считается до проверки |
| 4.10 | Refresh | Сделано |
| 4.11 | Logout, logout-all | Сделано; дополнительно `POST /auth/revoke` |
| 4.11 | Удаление push-токенов и кеша пользователя при выходе | Не делается в F03: событие `UserLoggedOut` отправляется, подписчики — в F04, F14, F17 |
| 4.12 | Сброс пароля | Сделано иначе: `get` + `forget` вместо `GETDEL`, шаги в одной транзакции |
| 4.13 | Список сессий, отзыв по id | Сделано |
| 4.14 | `TouchLastActiveAt` | Сделано |
| 5.1 | Миграция сессий | Сделано иначе: добавлена колонка `expires_at` |
| 5.2 | `PostgresSessionStore`, контрактный тест | Сделано |
| 5.3 | `CachedSessionStateChecker` | Сделано иначе: проверка по `expires_at` |
| 5.4 | Чистка сессий | Сделано иначе: 180 дней вместо 30 |
| 6.1–6.3 | `auth.jwt`, `role`, группы middleware | Сделано |
| 6.4.1 | Пользователь виден через `$request->user()` | Сделано |
| 6.4.2 | Лимитер после авторизации | Сделано иначе: список приоритетов вместо `AuthenticatesRequests` |
| 6.4.3 | Язык после авторизации | Сделано иначе: язык выбирается повторно в `auth.jwt` |
| 6.4.4 | Язык пользователя без лишнего запроса | Не сделано (вопрос 5) |
| 6.4.5 | Падение БД при загрузке пользователя не ломает репорт | Сделано |
| 7 | Порты, use cases, `RevokeUserSessionsHandler`, события, `User::changePassword` | Сделано |
| 7.3 | Массовый отзыв | Сделано иначе: сессии отзываются по одной до пустого списка, без `revokeAllSessions` |
| 8 | HTTP API | Сделано; дополнительно `POST /auth/revoke` |
| 9 | Коды ошибок | Сделано; дополнительно `UserExceptionMapping` |
| 10 | Логирование без секретов | Сделано |
| 11 | Обязательные тесты 1–4, 6–7, 9–23 | Сделано |
| 11 | Unit-тесты 5 и 8 | Сделано иначе: проверены feature-тестами |
| 12 | Критерии приёмки | Сделано |
| 14 | Открытые вопросы 1–5 | Не решены |

Связанные документы: [docs/TZ.md](../../TZ.md) — 4.1.1.1, 4.1.1.13, 6.1.1, 6.1.13, 6.2.6, 7.3.2;
[How_infrastructure_works](../../How_infrastructure_works.md) (раздел «Репозиторий пользователей»).
На ветке `doc_for_tasks`: Roadmap, F01 `api_foundation`, F02 `jwt_library`.

Зависимости: F01 (каркас API), F02 (пакет `filmhelper/jwt-auth`).

---

## 1. Цель

1. Регистрация по нику, email, паролю и дате рождения с генерацией секретной фразы — **Сделано.**
2. Вход по email **или** нику и паролю; блокировка входа на 1 час после 5 неудачных попыток — **Сделано.**
3. Выдача пары access/refresh через пакет F02, обновление, выход с одного устройства и со всех — **Сделано.**
4. Сброс пароля по секретной фразе — **Сделано.**
5. Список активных сессий (устройств) и завершение чужой сессии — **Сделано.**
6. Middleware аутентификации и ролей для остальных фич — **Сделано.**
7. Событие «вход с нового устройства» для уведомлений (F17) — **Сделано.**
8. Обновление `users.last_active_at` — **Сделано.**

### 1.1. Не входит

- OAuth2 (Яндекс, VK) — после MVP. Точка расширения: выдача токенов вынесена в `IssueSessionTokens` (раздел 7.2),
  OAuth-вход позже переиспользует его.
- Смена пароля и email авторизованным пользователем — F04.
- Удаление аккаунта — F20, блокировка админом — F18 (отзыв сессий при блокировке — через `RevokeUserSessionsHandler`).
- Подтверждение email письмом — не требуется ТЗ.

---

## 2. Исходное состояние

- Доменная модель: `App\Domain\Users\Entities\User` (`register()`, `reconstitute()`), VO `Email`, `Nickname`,
  `PasswordHash`, `SecretPhraseHash`, `Birthday`, политики `BirthdayPolicy`, `TimezonePolicy`, репозитории
  `UserRepository`, `UserPreferenceRepository` и их Eloquent-реализации.
- Email уникален без учёта регистра (`citext`), ник — с учётом. Мягко удалённые email и ник остаются занятыми.
- В `users` есть `status` (`valid`, `blocked`), `role` (`user`, `moderator`, `admin`), `secret_phrase_hash`,
  `last_active_at`, `version` (оптимистичная блокировка).
- Таблицы Laravel `sessions` и `password_reset_tokens` фичей не используются. `EloquentUserRepository::forceDelete()`
  их чистит — не трогали.
- Стандартный guard `web` в `config/auth.php` не используется и не менялся. В этот файл добавлены только
  параметры фичи (раздел 4.15).

---

## 3. Подключение пакета F02

1. `composer.json`: репозиторий VCS `git@github.com:FilmHeplerApp/jwt-auth.git` и
   `"filmhelper/jwt-auth": "dev-first-stage"`. Тег `v1.0.0` пакета ещё не опубликован, после публикации
   ограничение меняется на `^1.0` (открытый вопрос 4).
2. Для Docker-сборки — `auth.json` с токеном GitHub (в `.gitignore`, пример в `auth.json.example`). Шаг описан
   в README в разделе «First Run».
3. В `autoload-dev` подключён контрактный набор тестов пакета: `FilmHelper\JwtAuth\Tests\Support\` →
   `vendor/filmhelper/jwt-auth/tests/Support/`.

### 3.1. Конфигурация `config/jwt.php`

```php
return [
    'issuer' => env('JWT_ISSUER', 'filmhelper-api'),
    'audience' => env('JWT_AUDIENCE', 'filmhelper-mobile'),
    'access_ttl' => (int) env('JWT_ACCESS_TTL', 900),
    'refresh_ttl' => (int) env('JWT_REFRESH_TTL', 2592000),
    'session_absolute_ttl' => (int) env('JWT_SESSION_ABSOLUTE_TTL', 7776000),
    'leeway' => (int) env('JWT_LEEWAY', 30),
    'reuse_grace' => (int) env('JWT_REUSE_GRACE', 10),
    'signing_key' => [
        'kid' => env('JWT_SIGNING_KEY_ID'),
        'secret' => env('JWT_SIGNING_SECRET_KEY'),
    ],
    'verification_keys' => array_filter([
        env('JWT_SIGNING_KEY_ID', '') => env('JWT_VERIFICATION_PUBLIC_KEY'),
        env('JWT_PREVIOUS_KEY_ID', '') => env('JWT_PREVIOUS_PUBLIC_KEY'),
    ], static fn (?string $key, string $kid): bool => $kid !== '' && $key !== null && $key !== '', ARRAY_FILTER_USE_BOTH),
    'session_state_cache_ttl' => (int) env('JWT_SESSION_STATE_CACHE_TTL', 900),
];
```

- Алгоритм — `EdDSA`. Ключи генерируются `vendor/bin/jwt-keygen eddsa --kid=<kid>`, порядок генерации
  и ротации ключей описан в README, раздел «Authentication».
- Колбэк `array_filter` отбрасывает пару, у которой пуст `kid` или ключ: предыдущий ключ при ротации необязателен.
- В `phpunit.xml` задана фиксированная тестовая пара ключей.
- Ключи проверяются при старте HTTP-приложения: `AuthServiceProvider::boot()` собирает `KeySet`, и без ключей
  приложение падает сразу, а не на первом запросе к авторизации. Консоль (`artisan`, очереди, миграции)
  стартует без ключей.
- Переменные есть в `.env.example` с пустыми значениями ключей.

### 3.2. Сборка `TokenService`

`app/Infrastructure/ServiceProviders/AuthServiceProvider.php` (зарегистрирован в `bootstrap/providers.php`):

- singleton `KeySet` из `config/jwt.php` и singleton `TokenService` на нём;
- `SessionStoreInterface` → `PostgresSessionStore` (раздел 5.2);
- `SessionStateCheckerInterface` → `CachedSessionStateChecker` (раздел 5.3);
- `ClockInterface` пакета → `PackageClockAdapter`, который делегирует в `ClockContract` F01: в тестах одно
  замороженное время (`FrozenClock`) и для приложения, и для пакета;
- порты Application из раздела 7.1 и `AuthSettings` из `config/auth.php`.

Use case не вызывает `TokenService` напрямую: он зависит от порта `TokenIssuerContract`, реализация —
адаптер `JwtTokenIssuer`. Application от пакета не зависит.

---

## 4. Бизнес-правила

### 4.1. Регистрация (TZ 6.1.1, сценарий 1)

Поля запроса:

| Поле | Обязательно | Правила |
| --- | --- | --- |
| `nickname` | да | `Nickname` VO (непустой после trim, ≤ 32) + `NicknamePolicy` (4.4) |
| `email` | да | `Email` VO (формат, ≤ 254) |
| `password` | да | `PasswordPolicy` (4.3) |
| `password_confirmation` | да | равно `password` |
| `birthday` | да | `YYYY-MM-DD`, `Birthday` VO + `BirthdayPolicy` (не из будущего, не раньше 1950) + `MinimumAgePolicy` (4.5) |
| `device` | да | объект устройства (4.8) |

Язык пользователя берётся из `Accept-Language` (`RequestLocale`, `ru` или `en`, по умолчанию `ru`). От него
зависят язык словаря секретной фразы и `user_preferences.language`.

Алгоритм `RegisterUserHandler`:

1. Валидация формы (FormRequest) и VO. Ошибка формата — 422.
2. `existsByEmail` → `AUTH_EMAIL_TAKEN` (409); `existsByNickname` → `AUTH_NICKNAME_TAKEN` (409).
   Гонку закрывает уникальный индекс: репозиторий переводит её в `UserAlreadyExistsException`, которая
   мапится в тот же код.
3. Захешировать пароль через `CredentialHasherContract` (4.6).
4. Сгенерировать секретную фразу на языке пользователя (4.7), нормализовать и захешировать её дайджест.
5. В одной транзакции (`TransactionRunnerContract`):
   - `User::register(...)`, `users->save()`;
   - `UserPreference::create(userId, timezone, Theme::SYSTEM, language, InterfaceType::SWIPE, TimezonePolicy)`
     и сохранение. Часовой пояс — `device.timezone`, если он проходит `TimezonePolicy`; иначе `Europe/Moscow`
     и warning в лог, регистрация не падает;
   - выпуск токенов через `IssueSessionTokens` без проверки нового устройства (сессия пишется в ту же БД
     и в ту же транзакцию).
6. Ответ `201`:

```json
{
  "data": {
    "user": { "id": 42, "nickname": "anton", "email": "anton@example.com", "role": "user" },
    "tokens": {
      "token_type": "Bearer",
      "access_token": "eyJ...",
      "access_token_expires_at": "2026-11-19T12:15:00Z",
      "refresh_token": "rt1.01JD....",
      "refresh_token_expires_at": "2026-12-19T12:00:00Z"
    },
    "secret_phrase": "дом облако ручка ..."
  }
}
```

Секретная фраза возвращается **один раз**, только в этом ответе. Нигде не логируется и не хранится в открытом виде.

Событие `UserRegistered(userId)` — после commit.

### 4.2. Вход (TZ 6.1.1, сценарий 2)

Поля: `login` (email или ник, ≤ 254), `password`, `device`.

1. Нормализовать `login`: `trim`.
2. Проверить блокировку (4.9). Активна → `423 AUTH_LOGIN_LOCKED`, `details.locked_until`,
   `details.retry_after_seconds`, заголовок `Retry-After`.
3. Засчитать попытку **до** проверки пароля (4.9). Попытка сверх лимита сразу получает `423`, пароль не проверяется.
4. Найти пользователя (`UserByLoginFinder`): логин с `@` — по email без учёта регистра, иначе по нику с учётом
   регистра. Логин с управляющими символами (`\p{Cc}`, например NUL) или не проходящий VO считается
   ненайденным. Иначе PostgreSQL обрезал бы строку на NUL и нашёл бы пользователя под логином, у которого
   отдельный счётчик попыток.
5. Пользователь не найден или пароль неверен → `401 AUTH_INVALID_CREDENTIALS` с `details.failed_attempts`
   и `details.suggest_password_reset: true` при неудачах ≥ 3 (TZ 6.1.13, шаг 2). Ответ одинаковый для обоих
   случаев. Если пользователя нет, пароль всё равно проверяется против фиктивного хеша
   (`LoginHandler::DUMMY_PASSWORD_HASH`, bcrypt с теми же параметрами), чтобы время ответа не выдавало аккаунт.
6. `status = blocked` → сбросить счётчик (пароль был верным) и вернуть `403 AUTH_ACCOUNT_BLOCKED`.
7. `needsRehash()` → перехешировать и сохранить; конфликт версии здесь пропускается с warning. Это последняя
   запись в `users` при входе.
8. В транзакции перечитать пользователя с разделяемой блокировкой строки
   (`UserRepository::findByIdForShare`, `SELECT ... FOR SHARE`) и убедиться, что проверенный пароль всё ещё
   действует. Проверка пароля длится около 200 мс, и за это время пароль могли сменить:
   - пользователя нет, или хеш изменился и пароль к новому хешу не подходит → `401 AUTH_INVALID_CREDENTIALS`,
     попытка остаётся засчитанной;
   - хеш тот же → bcrypt повторно не вызывается; хеш другой (например, параллельное перехеширование того же
     пароля) → пароль проверяется по новому хешу;
   - `status = blocked` → `403 AUTH_ACCOUNT_BLOCKED`.

   Блокировка строки нужна, потому что простое чтение до коммита сброса увидело бы старый хеш. Пока вход держит
   `FOR SHARE`, `UPDATE users` из сброса пароля ждёт. Сброс сначала меняет пароль и только потом отзывает
   сессии, поэтому сессия, выданная до смены пароля, будет отозвана. Внутри этой транзакции `users`
   не обновляется: два параллельных входа с `FOR SHARE` и последующим `UPDATE` получили бы дедлок.
9. Выпустить токены (`IssueSessionTokens`) по перечитанному пользователю, с актуальной ролью и метаданными
   устройства.
10. Устройство новое (4.8) → событие `UserLoggedInFromNewDevice(userId, sessionId, deviceName, platform, occurredAt)`;
    всегда — `UserLoggedIn(userId, sessionId)`. Оба после commit.
11. После commit сбросить счётчик попыток и блокировку.
12. Ответ `200` — как при регистрации, без `secret_phrase`.

### 4.3. Политика пароля `PasswordPolicy` (TZ 6.1.1, п. 7.3)

`app/Domain/Users/Policies/PasswordPolicy.php`, `assertAllowed(string $plainPassword): void`. Порядок проверок:

1. невалидный UTF-8 или управляющие символы (`\p{Cc}`) → `passwordInvalidCharacter`;
2. пробельный символ (`\s`, `\p{Z}`) в начале или в конце → `passwordInvalidCharacter`;
3. любой из `$`, `£`, `@`, `#` (требование ТЗ) → `passwordForbiddenCharacter`;
4. длина < 7 символов (`mb_strlen`) → `passwordTooShort`;
5. длина > 72 **байт** (`strlen`, ограничение bcrypt) → `passwordTooLong`.

Буквы любых алфавитов, цифры, пробел внутри и остальная пунктуация допускаются. Ошибки —
`InvalidUserValueException`, мэппинг — 422 с полем `password` (`UserExceptionMapping`).

Пароль в открытом виде — только строка в use case, без VO, который мог бы утечь в дамп. Параметры с паролем,
фразой и токенами помечены `#[SensitiveParameter]`.

### 4.4. Политика ника `NicknamePolicy`

`Nickname` VO проверяет пустоту и длину ≤ 32. `app/Domain/Users/Policies/NicknamePolicy.php`:

- длина ≥ 5 символов;
- только `[\p{L}\p{N}_.\-]`, без пробелов;
- **символ `@` запрещён** (следует из правила выше): иначе вход по нику нельзя отличить от входа по email;
- нельзя целиком из цифр.

Применяется при регистрации (и в F04 при смене ника). Существующих данных не касается.

### 4.5. Минимальный возраст `MinimumAgePolicy`

`app/Domain/Users/Policies/MinimumAgePolicy.php`: возраст на сегодня по UTC ≥ `config('auth.minimum_age')`
(по умолчанию 0 — ограничения нет, открытый вопрос 1). `ageOn()` пригодится F08 (18+) и F13.

### 4.6. Хеширование

`App\Application\Users\Contracts\CredentialHasherContract`: `hash(string $plain): string`,
`verify(string $plain, string $hash): bool`, `needsRehash(string $hash): bool`. Реализация —
`Infrastructure/Users/LaravelCredentialHasher` на фасаде `Hash` (bcrypt, `BCRYPT_ROUNDS=12`).

Контракт работает со строками и не знает, что хеширует. Вызывающий код оборачивает результат в
`PasswordHash::createFromHash()` или `SecretPhraseHash::createFromHash()`. Один и тот же хешер нужен и паролю,
и секретной фразе.

### 4.7. Секретная фраза (TZ 6.1.1, 6.1.13)

- 12 слов из словаря на языке пользователя: `resources/secret_phrase/ru.txt` или `en.txt`
  (`config('auth.secret_phrase_dictionaries')`).
- Каждый словарь — ровно 2048 уникальных слов по одному на строку, отсортирован. Русский: `^[а-я]{3,8}$`,
  без `ё`. Английский: `^[a-z]{4,8}$`. Словари не пересекаются, поэтому фраза однозначно относится к одному
  языку. Эти правила проверяет тест; отсутствие омографов и обсценной лексики тестом не проверяется.
  Энтропия 12 × 11 = 132 бита.
- Генерация: `random_int(0, 2047)` 12 раз (`SecretPhraseGeneratorContract`, реализация
  `Infrastructure/Users/DictionarySecretPhraseGenerator`). Повторы слов внутри фразы допускаются.
- Нормализация перед хешированием и перед проверкой (`Domain/Users/Services/SecretPhraseNormalizer`):
  невалидный UTF-8 → неуспех; `mb_strtolower`, `ё → е`, любые последовательности пробелов и запятых — один пробел,
  `trim`. Не ровно 12 слов → при проверке сразу неуспех, без вызова `verify`.
- Хеш: `bcrypt(sha256_hex(normalized))`. Русская фраза в UTF-8 бывает длиннее 72 байт, а bcrypt молча
  отбрасывает всё после 72-го байта. Дайджест SHA-256 (64 символа) учитывает фразу целиком. Результат пишется
  в `users.secret_phrase_hash` через `SecretPhraseHash`.

### 4.8. Устройство и новая сессия

Объект `device` в регистрации и входе (`Requests/Concerns/ValidatesDevice`). Неизвестные ключи внутри `device` → 422.

| Поле | Обязательно | Правила |
| --- | --- | --- |
| `device_id` | да | UUID, который приложение генерирует при установке и хранит |
| `device_name` | нет | ≤ 100 символов, например `iPhone 15` |
| `platform` | да | `ios`, `android` |
| `app_version` | нет | ≤ 32 символа |
| `timezone` | нет | ≤ 64, имя IANA (используется только при регистрации) |

IP и `User-Agent` (обрезается до 255) берутся из запроса и сохраняются в сессии.

«Новое устройство» — у пользователя нет ни одной сессии с этим `device_id`, в том числе отозванной, за последние
`auth.new_device_window_days` (180) дней (`DeviceHistoryContract`). При регистрации событие не генерируется.
Завершённые сессии хранятся столько же (5.4), иначе после очистки известное устройство снова считалось бы новым.

### 4.9. Блокировка попыток (TZ 6.1.1, п. 9)

Порт `LoginThrottleContract`, реализация `Infrastructure/Auth/CacheLoginThrottle` на кеш-хранилище приложения
(в проде Redis). Обёртка `Application/Auth/Services/ThrottleGuard` нормализует логин, бросает
`AttemptsLockedException` и пишет логи.

- Две области (`ThrottleScope`): вход (`login`) и сброс пароля (`reset`).
- Субъект: `trim(login)`; email (содержит `@`) приводится к нижнему регистру, ник — нет, как и при поиске
  пользователя. Иначе `Anton` и `anton` — разные аккаунты с общим счётчиком.
- Ключи: `auth:{scope}_failures:{sha256(субъект)}` и `auth:{scope}_lock:{sha256(субъект)}` (хеш — чтобы в кеше
  не лежали email).
- `registerAttempt` вызывается **до** проверки пароля или фразы: `add(счётчик, 0, 3600)` + `increment`. Если
  `increment` вернул 1, TTL выставляется заново (`touch`): ключ мог истечь между `add` и `increment`
  и создаться без срока жизни.
  - попытки 1–4 проходят;
  - 5-я проходит, но сразу ставит блокировку (`add`, значение — unix-время окончания, TTL 3600);
  - 6-я и дальше отклоняются с `423`, даже если блокировка ещё не записана: тогда её ставит сама эта попытка.
    Счётчик при этом не сбрасывается, иначе параллельные запросы обходили бы лимит.
- Перед `registerAttempt` проверяется уже стоящая блокировка (`lockedUntil`).
- Успех (верный пароль, в том числе у заблокированного пользователя; верная фраза) удаляет счётчик и блокировку.
- Счёт идёт по логину, а не по пользователю: неудачи по несуществующему логину тоже ограничены, и ответ
  не раскрывает существование аккаунта.

Параметры — `config/auth.php`: `login_max_attempts` (5), `login_lock_seconds` (3600),
`suggest_reset_after_attempts` (3). Обе области используют одни и те же значения.

Дополнительно на публичные `/auth/*` действует лимитер `auth` из F01 (20 запросов в минуту с IP).

Уведомление «исчерпаны попытки» (TZ 6.1.1, п. 9) — это ответ `423` клиенту. Push владельцу аккаунта
не отправляется: злоумышленник мог бы спамить им.

### 4.10. Обновление токенов (сценарий 3)

`POST /auth/refresh` с `refresh_token`. Ротацию делает пакет: сначала проверяется абсолютный срок сессии
(90 дней), затем refresh-токен. Перед выдачей новой пары `RefreshTokensHandler`:

- загружает пользователя по `sub`; не найден, удалён или `blocked` → отзыв сессии с причиной `account_unavailable`,
  событие `UserLoggedOut`, `401 AUTH_SESSION_REVOKED`;
- заново собирает custom claims из текущего состояния пользователя (`role`).

Повтор старого refresh-токена:

- в пределах `reuse_grace` (10 с) → `409 AUTH_REFRESH_TOKEN_ALREADY_ROTATED`, клиент берёт последнюю сохранённую
  пару;
- позже → пакет отзывает всю сессию с причиной `reuse_detected`, warning в лог, событие `UserLoggedOut`,
  `401 AUTH_REFRESH_TOKEN_REUSED`.

Остальные ошибки пакета → коды из раздела 9.

### 4.11. Выход (сценарий 4)

`POST /auth/logout` (access-токен в заголовке): отозвать текущую сессию (`sid` из access) с причиной `logout`,
событие `UserLoggedOut(userId, sessionId)` после commit, `204`.

По `UserLoggedOut` F17 удаляет push-токены сессии, а F04 и F14 — кеш пользователя (TZ требует очистить
рекомендации и настройки). Здесь кеш напрямую не трогается.

`POST /auth/logout-all` — отозвать все сессии, кроме текущей, с причиной `logout_all`. `include_current` —
в query или теле, `true`/`false`, `1`/`0` или JSON-булево; `true` отзывает и текущую. Ответ
`200 {"data": {"revoked_sessions": 3}}`, `UserLoggedOut` на каждую отозванную.

`POST /auth/revoke` `{refresh_token}` — без access-токена, отзывает сессию этого refresh-токена (причина `logout`),
`204`. Нужен клиенту, у которого access уже истёк, а выйти надо. Повторный вызов с тем же токеном тоже отвечает
`204` и снова отправляет `UserLoggedOut`, поэтому обработчики события должны быть идемпотентными. Неизвестный
токен → `401 AUTH_REFRESH_TOKEN_INVALID`.

### 4.12. Сброс пароля по фразе (TZ 6.1.13)

Двухшаговый, чтобы пароль менялся только тем, кто прошёл проверку фразы.

**Шаг 1.** `POST /auth/password-reset/verify` `{login, secret_phrase}` (`VerifySecretPhraseHandler`):

1. Блокировка и учёт попытки — как в 4.9, область `reset`. Лимит → `423 AUTH_PASSWORD_RESET_LOCKED`.
2. Найти пользователя как в 4.2. Не найден, `secret_phrase_hash` пуст, фраза не нормализуется или не совпала →
   `401 AUTH_INVALID_SECRET_PHRASE`. Ответ одинаковый; без пользователя или без фразы `verify` выполняется
   против фиктивного хеша.
3. Успех → сбросить счётчик, сгенерировать `reset_token = Base64Url(random_bytes(32))`, сохранить в кеше
   `auth:password_reset:{sha256(reset_token)}` = `user_id` на `auth.password_reset_ttl` (600 с). Ответ
   `200 {"data": {"reset_token": "...", "expires_at": "..."}}`.

**Шаг 2.** `POST /auth/password-reset/complete` `{reset_token, password, password_confirmation}`
(`CompletePasswordResetHandler`):

1. `PasswordPolicy` (422 до траты токена).
2. Забрать токен: `get` + `forget`. Токен действует, только если `forget` удалил ключ, поэтому из двух
   параллельных запросов проходит один. Нет → `401 AUTH_INVALID_RESET_TOKEN`.
3. Хеш нового пароля, затем в одной транзакции:
   - `User::changePassword(PasswordHash)` и `save()`. При `UserConcurrentModificationException` пользователь
     перечитывается и смена повторяется один раз; второй конфликт → `409 CONFLICT`;
   - отзыв **всех** сессий с причиной `password_changed` (`RevokeUserSessionsHandler`, `UserLoggedOut` на каждую);
   - событие `UserPasswordChanged(userId)` после commit.
   Если отзыв сессий упал, пароль остаётся прежним.
4. Сбросить счётчики обеих областей для email **и** ника пользователя.
5. `204`. Клиент отправляет пользователя на экран входа (TZ 6.1.13, шаг 10).

Секретная фраза после сброса **не меняется** (открытый вопрос 3).

### 4.13. Список сессий

- `GET /auth/sessions` — активные сессии пользователя: `id`, `device_name`, `platform`, `app_version`,
  `created_at`, `last_used_at`, `is_current`. IP не отдаётся.
- `DELETE /auth/sessions/{id}` — отозвать свою сессию по id (причина `logout`), `UserLoggedOut`, `204`.
  Чужая или несуществующая → `404 NOT_FOUND`.

### 4.14. Активность пользователя

Middleware `TouchLastActiveAt` в группе `user`. Работает в `terminate`, после отправки ответа: `add` ключа
`auth:last_active_touch:{user_id}` на `auth.last_active_touch_seconds` (300). Если ключ добавлен —
`UserRepository::touchLastActiveAt`. Так `UPDATE` выполняется не чаще раза в 5 минут на пользователя. Сбой кеша
или БД — warning, запрос не страдает.

`last_active_at` используется в F12, F14, F17 для «активный / пассивный пользователь».

### 4.15. Параметры `config/auth.php`

| Ключ | Переменная | По умолчанию |
| --- | --- | --- |
| `minimum_age` | `AUTH_MINIMUM_AGE` | 0 |
| `login_max_attempts` | `AUTH_LOGIN_MAX_ATTEMPTS` | 5 |
| `login_lock_seconds` | `AUTH_LOGIN_LOCK_SECONDS` | 3600 |
| `suggest_reset_after_attempts` | `AUTH_SUGGEST_RESET_AFTER_ATTEMPTS` | 3 |
| `password_reset_ttl` | `AUTH_PASSWORD_RESET_TTL` | 600 |
| `new_device_window_days` | `AUTH_NEW_DEVICE_WINDOW_DAYS` | 180 |
| `last_active_touch_seconds` | `AUTH_LAST_ACTIVE_TOUCH_SECONDS` | 300 |
| `secret_phrase_dictionaries` | — | `ru`, `en` → `resources/secret_phrase/*.txt` |

`suggest_reset_after_attempts` и `new_device_window_days` попадают в use case через DTO `AuthSettings`.

---

## 5. Хранение сессий (реализация интерфейсов F02)

### 5.1. Миграция `create_auth_sessions_and_refresh_tokens_tables`

`auth_sessions`:

| Колонка | Тип | Описание |
| --- | --- | --- |
| `id` | `char(26)` PK | ULID от пакета |
| `user_id` | `bigint` FK → `users.id`, `ON DELETE CASCADE` | |
| `device_id` | `uuid` | |
| `device_name` | `string(100)` nullable | |
| `platform` | `string(16)` | `ios`, `android` |
| `app_version` | `string(32)` nullable | |
| `ip_address` | `string(45)` nullable | IP при создании |
| `user_agent` | `string(255)` nullable | обрезается до 255 |
| `created_at` | `timestamp` | |
| `last_used_at` | `timestamp` | обновляется при refresh |
| `expires_at` | `timestamp` | срок текущего refresh-токена: после него сессию нельзя продлить |
| `absolute_expires_at` | `timestamp` | 90 дней с создания, не позже — ни при каком refresh |
| `revoked_at` | `timestamp` nullable | |
| `revoke_reason` | `string(32)` nullable | `RevokeReason` или `reuse_detected` от пакета |

Индексы: `(user_id, revoked_at)`, `(user_id, device_id, created_at)`.

`auth_refresh_tokens`:

| Колонка | Тип | Описание |
| --- | --- | --- |
| `id` | `char(26)` PK | |
| `session_id` | `char(26)` FK → `auth_sessions.id`, `ON DELETE CASCADE`, индекс | |
| `token_hash` | `char(64)` unique | |
| `issued_at` | `timestamp` | |
| `expires_at` | `timestamp` | |
| `rotated_at` | `timestamp` nullable | |
| `replaced_by_id` | `char(26)` nullable | |

Даты пишутся и читаются через `Infrastructure/Auth/DateColumns` в UTC.

### 5.2. `PostgresSessionStore`

`app/Infrastructure/Auth/PostgresSessionStore.php`, реализует `SessionStoreInterface`.

- `rotate()`: транзакция (savepoint, если уже внутри транзакции), `SELECT ... FOR UPDATE` по `token_hash`, затем
  по строке сессии, логика F02. Обновляет `last_used_at` и `expires_at` сессии.
- `revokeSession`, `revokeAllForSubject`: `UPDATE ... SET revoked_at, revoke_reason WHERE revoked_at IS NULL`,
  после commit — пометка в кеше состояния (5.3).
- Тест — `tests/Feature/Auth/PostgresSessionStoreTest`, наследник контрактного набора пакета, группа `pgsql`,
  плюс параллельная ротация одного токена через два соединения.

### 5.3. `CachedSessionStateChecker`

- `isSessionActive(sid)`: кеш `auth:session_state:{sid}` (`SessionStateCache`): `1` — активна, `0` — отозвана,
  TTL `session_state_cache_ttl` (900, время жизни access). Промах → запрос в БД
  (`revoked_at IS NULL AND expires_at > now`), результат кладётся через `add`, чтобы не затереть
  параллельную пометку об отзыве.
- При отзыве — сразу `put(auth:session_state:{sid}, 0, 900)`.
- Кеш недоступен — читается БД (graceful degradation, TZ 5.3.2), warning в лог.

`expires_at` не позже `absolute_expires_at`, поэтому истёкшая по любому сроку сессия неактивна.

### 5.4. Чистка

Команда `auth:prune-sessions` (ежедневно, 04:30 UTC, `onOneServer`) удаляет сессии, у которых `revoked_at` или
`absolute_expires_at` старше `auth.new_device_window_days` (180 дней). Refresh-токены удаляются каскадом.
Срок совпадает с окном нового устройства (4.8).

---

## 6. Middleware

### 6.1. `AuthenticateWithJwt` (алиас `auth.jwt`)

1. Заголовок `Authorization: Bearer <token>`. Нет → `401 AUTH_TOKEN_MISSING`.
2. `TokenIssuerContract::validateAccess(token)`: подпись, claims, состояние сессии через
   `CachedSessionStateChecker`. `sub` не похож на id пользователя (`UserSubject`: десятичное число 1…PHP_INT_MAX
   без ведущих нулей) → `AUTH_TOKEN_INVALID`. Остальные ошибки → раздел 9.
3. `UserRepository::findById(sub)`. Нет или удалён → `401 AUTH_SESSION_REVOKED`; `blocked` →
   `403 AUTH_ACCOUNT_BLOCKED`.
4. Атрибут запроса `AuthenticatedUser` (`userId`, `role`, `sessionId`, `birthday`) и
   `setUserResolver()` с `GenericUser(['id' => ...])`: `$request->user()` и `AuthenticatedUserId` F01 видят
   пользователя.
5. Язык запроса определяется заново с учётом пользователя (`RequestLocale::apply`).
6. Контроллеры берут пользователя через `Interfaces/Http/Auth/CurrentUser::from(Request)`; без атрибута —
   Laravel `AuthenticationException` → `401 UNAUTHENTICATED`.

Роль берётся из БД, а не из claim: смена роли и блокировка применяются со следующего запроса. Загрузка
пользователя на каждый запрос допустима при пиковых 30 RPS.

### 6.2. `RequireRole` (алиас `role`)

`role:admin` или `role:admin,moderator`. Роль не подходит → `403 FORBIDDEN`. Применяется после `auth.jwt`.

### 6.3. Регистрация в `bootstrap/app.php`

- алиасы `auth.jwt` и `role`;
- группа `user` → `[auth.jwt, TouchLastActiveAt]`, группа `admin` → `[auth.jwt, role:admin,moderator]`;
- `prependToPriorityList(before: ThrottleRequests, prepend: AuthenticateWithJwt)`: авторизация выполняется
  раньше лимитера `throttle:api` из группы `api`.

### 6.4. Совместимость с каркасом F01

Каркас F01 берёт текущего пользователя через `$request->user()` (`AuthenticatedUserId`) в трёх местах: ключ
лимитеров (`user:{id}` или `ip:{адрес}`), язык (`SetLocaleFromRequest`), `user_id` в логе ошибок.

1. **Пользователь виден через `$request->user()`** — **Сделано**: `setUserResolver()` в 6.1.
2. **Лимитер после авторизации** — **Сделано иначе**: через список приоритетов (6.3) вместо интерфейса
   `AuthenticatesRequests`. Результат тот же: лимитер `api` считает запросы вошедшего пользователя по `user:{id}`.
3. **Язык после авторизации** — **Сделано иначе**. `SetLocaleFromRequest` остался в группе `api` и выбирает
   язык по заголовку; `AuthenticateWithJwt` после загрузки пользователя выбирает язык заново
   из `user_preferences.language`.
4. **Язык без лишнего запроса** — **Не сделано**. `FindUserLanguageHandler` по-прежнему делает запрос
   в `user_preferences` на каждый авторизованный запрос (открытый вопрос 5).
5. **Падение БД при загрузке пользователя** — **Сделано**: `AuthenticatedUserId::of()` по-прежнему глотает
   исключения.

---

## 7. Компоненты Application

### 7.1. Порты

```text
app/Application/Auth/Contracts/
├─ TokenIssuerContract.php              issue(User, DeviceInfo): IssuedTokens
│                                       refresh(string, Closure $resolveUser): IssuedTokens
│                                       validateAccess(string): AccessTokenPayload
│                                       revokeSession(string, RevokeReason)
│                                       revokeSessionByRefreshToken(string, RevokeReason): SessionOwner
│                                       revokeUserSession(int, string, RevokeReason): bool
│                                       listActiveSessions(int): list<SessionView>
├─ DeviceHistoryContract.php            hasSessionSince(int, string, DateTimeImmutable): bool
├─ LoginThrottleContract.php            lockedUntil, registerAttempt, clear
├─ PasswordResetTokenStoreContract.php  issue(int): PasswordResetToken, consume(string): ?int
└─ SecretPhraseGeneratorContract.php    generate(Language): string
app/Application/Users/Contracts/CredentialHasherContract.php
```

`refresh` получает колбэк `$resolveUser(int $userId, string $sessionId): User`: пакет вызывает его внутри ротации,
и use case может отозвать сессию недоступного пользователя.

`Infrastructure/Auth/JwtTokenIssuer` — адаптер над `TokenService`. Исключения пакета он переводит
в `AuthTokenException` с тем же `reason()`. Для повтора refresh-токена исключение несёт владельца отозванной сессии,
чтобы use case отправил `UserLoggedOut`.

### 7.2. Use cases и сервисы

```text
app/Application/Auth/UseCases/
├─ RegisterUserHandler.php
├─ LoginHandler.php
├─ RefreshTokensHandler.php
├─ LogoutHandler.php
├─ LogoutAllHandler.php
├─ RevokeRefreshTokenHandler.php      POST /auth/revoke
├─ VerifySecretPhraseHandler.php
├─ CompletePasswordResetHandler.php
├─ ListSessionsHandler.php
├─ RevokeSessionHandler.php
├─ RevokeUserSessionsHandler.php      отзыв всех сессий для других фич (7.3)
└─ IssueSessionTokens.php             выдача токенов и проверка нового устройства
app/Application/Auth/Services/
├─ ThrottleGuard.php                  нормализация логина, исключение блокировки, логи попыток
└─ UserByLoginFinder.php              поиск по email или нику (4.2)
```

### 7.3. Сервис отзыва для других фич

`RevokeUserSessionsHandler::handle(int $userId, RevokeReason $reason, ?string $exceptSessionId = null): int` — для
F04 (смена пароля), F18 (блокировка, смена роли, причина `admin`), F20 (удаление). Отзывает все активные сессии,
кроме `$exceptSessionId`, и после commit отправляет `UserLoggedOut` для каждой. Им же пользуются logout-all
и сброс пароля.

Сессии отзываются по одной (`revokeUserSession`), а список активных сессий перечитывается, пока в нём не останется
ни одной, которую ещё не пробовали отозвать. Поэтому сессия, открытая прямо во время отзыва, тоже закрывается
и тоже получает `UserLoggedOut`. Сессия, созданная уже после последнего чтения списка, считается входом после
отзыва и остаётся активной. При сбросе пароля такой вход со старым паролем невозможен: вход перепроверяет пароль
под `FOR SHARE` (4.2, шаг 8) и после смены пароля получает `401`.

### 7.4. События

`app/Application/Auth/Events/`: `UserRegistered`, `UserLoggedIn`, `UserLoggedInFromNewDevice`, `UserLoggedOut`,
`UserPasswordChanged`. Обычные Laravel-события (`Dispatchable`). Внутри транзакции — через
`TransactionRunner::afterCommit`.

`UserLoggedOut(userId, sessionId)` отправляется при каждом отзыве сессии: logout, logout-all, `DELETE /auth/sessions/{id}`,
`/auth/revoke`, сброс пароля, `RevokeUserSessionsHandler`, refresh недоступного пользователя, обнаруженный повтор
refresh-токена. Не отправляется, если refresh просто отклонён (`already_rotated`, неизвестный или истёкший токен).
Сессии, открытые во время массового отзыва, тоже получают событие (7.3).

### 7.5. Изменения сущности `User`

Добавлен `changePassword(PasswordHash $password): self`: новый экземпляр с тем же `id` и `version`, меняется
только пароль.

---

## 8. HTTP API

Все пути относительно `/api/v1`. Маршруты — `routes/api/public.php` и `routes/api/user.php`.

| Метод | Путь | Авторизация | Лимитер | Успех |
| --- | --- | --- | --- | --- |
| POST | `/auth/register` | нет | `auth` | 201 |
| POST | `/auth/login` | нет | `auth` | 200 |
| POST | `/auth/refresh` | нет | `auth` | 200 |
| POST | `/auth/revoke` | нет | `auth` | 204 |
| POST | `/auth/logout` | да | `api` | 204 |
| POST | `/auth/logout-all` | да | `api` | 200 |
| POST | `/auth/password-reset/verify` | нет | `auth` | 200 |
| POST | `/auth/password-reset/complete` | нет | `auth` | 204 |
| GET | `/auth/sessions` | да | `api` | 200 |
| DELETE | `/auth/sessions/{id}` | да | `api` | 204 |

Контроллеры — `app/Interfaces/Http/Controllers/Auth/*Controller.php`, по одному invokable-контроллеру на эндпоинт.
FormRequest — `app/Interfaces/Http/Requests/Auth/*Request.php`. Ресурсы — `app/Interfaces/Http/Resources/Auth`
(`AuthResultResource`, `AuthUserResource`, `TokenPairResource`, `SessionResource`).

Ответ `refresh` — `{"data": {"tokens": {...}}}`, формат объекта `tokens` как в 4.1.

---

## 9. Коды ошибок

| HTTP | code | Источник |
| --- | --- | --- |
| 401 | `AUTH_TOKEN_MISSING` | Нет заголовка |
| 401 | `AUTH_TOKEN_INVALID` | `malformed`, `unsupported_header`, `unsupported_algorithm`, `unknown_key`, `invalid_signature`, `missing_claim`, `invalid_issuer`, `invalid_audience`, `invalid_token_type`, `not_yet_valid`, `invalid_subject` |
| 401 | `AUTH_TOKEN_EXPIRED` | `expired` — клиент должен вызвать refresh |
| 401 | `AUTH_SESSION_REVOKED` | `session_revoked`, `session_expired`, пользователь удалён или недоступен при refresh |
| 401 | `AUTH_REFRESH_TOKEN_INVALID` | `invalid_refresh_token`, `refresh_token_expired` |
| 409 | `AUTH_REFRESH_TOKEN_ALREADY_ROTATED` | Гонка: клиент должен взять последнюю сохранённую пару |
| 401 | `AUTH_REFRESH_TOKEN_REUSED` | Повторное использование, сессия отозвана, нужен повторный вход |
| 401 | `AUTH_INVALID_CREDENTIALS` | Неверный логин или пароль; `details.failed_attempts`, `details.suggest_password_reset` |
| 423 | `AUTH_LOGIN_LOCKED` | `details.locked_until`, `details.retry_after_seconds`, заголовок `Retry-After` |
| 403 | `AUTH_ACCOUNT_BLOCKED` | `users.status = blocked` |
| 409 | `AUTH_EMAIL_TAKEN` | |
| 409 | `AUTH_NICKNAME_TAKEN` | |
| 401 | `AUTH_INVALID_SECRET_PHRASE` | |
| 423 | `AUTH_PASSWORD_RESET_LOCKED` | как `AUTH_LOGIN_LOCKED` |
| 401 | `AUTH_INVALID_RESET_TOKEN` | |
| 401 | `UNAUTHENTICATED` | `CurrentUser::from()` без авторизации |
| 404 | `NOT_FOUND` | Чужая или несуществующая сессия |
| 409 | `CONFLICT` | Повторный конфликт версии пользователя при сбросе пароля |
| 422 | `VALIDATION_FAILED` | Форма или `InvalidUserValueException` с полем |

Мэппинг — `app/Interfaces/Http/Errors/Mappings/AuthExceptionMapping.php` (ошибки авторизации) и
`UserExceptionMapping.php` (`InvalidUserValueException` → 422, `UserConcurrentModificationException` → 409),
подключены тегом `ApiExceptionMapping::TAG`. `message` у `AUTH_TOKEN_*` общий и не раскрывает причину.

---

## 10. Логирование

| Событие | Уровень | Контекст |
| --- | --- | --- |
| Успешная регистрация | info | `user_id`, `platform` |
| Невалидный часовой пояс при регистрации | warning | `timezone` |
| Успешный вход | info | `user_id`, `session_id`, `platform`, `new_device` |
| Неудачная попытка входа или фразы | notice | `scope`, `login_hash` (первые 12 символов sha256 субъекта), `ip`, `failed_attempts` |
| Блокировка попыток | warning | `scope`, `login_hash`, `ip` |
| Повторное использование refresh | warning | `user_id`, `session_id` |
| Подписанный access-токен с некорректным `sub` | warning | `session_id` |
| Перехеширование пропущено из-за конфликта | warning | `user_id` |
| Сброс пароля | info | `user_id` |
| Кеш состояния сессий недоступен | warning | `operation`, `exception` |
| Не удалось обновить `last_active_at` | warning | `user_id`, `exception` |

Никогда: пароль, фраза, токены, reset-токен, полный email.

---

## 11. Тесты

Требования исходной спеки и где они проверяются:

| № | Что | Где |
| --- | --- | --- |
| 1 | `PasswordPolicy`: границы 7 символов и 72 байт, `$ £ @ #`, пробелы по краям, кириллица, `\x00`, невалидный UTF-8 | `Unit/Domain/Users/Policies/PasswordPolicyTest` |
| 2 | `NicknamePolicy`: длина < 5, `@`, пунктуация, только цифры, кириллица | `Unit/Domain/Users/Policies/NicknamePolicyTest` |
| 3 | `SecretPhraseNormalizer`: регистр, `ё`, запятые, 11 и 13 слов, дайджест для bcrypt | `Unit/Domain/Users/Services/SecretPhraseNormalizerTest` |
| 4 | Словари `ru` и `en`: 2048, уникальны, формат, отсортированы, не пересекаются | `Unit/Infrastructure/Users/DictionarySecretPhraseGeneratorTest` |
| 5 | Регистрация в одной транзакции, откат, событие после commit | `Feature/Http/Auth/RegisterTest` |
| 6 | 5 неудач → 423 даже с верным паролем; после блокировки снова можно; успех сбрасывает счётчик; параллельная попытка сверх лимита | `Unit/Application/Auth/UseCases/LoginHandlerTest`, `Unit/Application/Auth/Services/ThrottleGuardTest`, `Feature/Http/Auth/LoginTest` |
| 7 | Несуществующий логин считает попытку и проверяет фиктивный хеш | `LoginHandlerTest` |
| 8 | Событие нового устройства: новое — есть, известное — нет, регистрация — нет, после очистки устройство известно | `Feature/Http/Auth/LoginTest`, `RegisterTest` |
| 9–11 | Регистрация: ответ, фраза, умолчания, язык `en`, часовой пояс, занятые email и ник, невалидные поля | `RegisterTest` |
| 12–13 | Вход по email в любом регистре, по нику с учётом регистра, заблокированный, NUL-байт в логине; сброс пароля и блокировка во время проверки пароля, параллельное перехеширование | `LoginTest`, `LoginHandlerTest` |
| 14 | Нет токена, просроченный, чужой ключ, невалидный `sub`, 500 пишется с `user_id` | `Feature/Http/Auth/AccessTokenTest` |
| 15 | Refresh: ротация, `already_rotated`, `reused`, недоступный пользователь, 90 дней, события выхода, `/auth/revoke` | `Feature/Http/Auth/RefreshTokensTest` |
| 16–17 | Logout, logout-all (query и JSON-булево, сессия, открытая во время отзыва), сессии, 404 на чужую | `Feature/Http/Auth/SessionsTest` |
| 18–19 | Сброс пароля: фраза в другом регистре и с `ё`, одноразовость, TTL, блокировка, повтор при конфликте, 409, атомарность, NUL-байт | `Feature/Http/Auth/PasswordResetTest`, `Unit/Application/Auth/UseCases/VerifySecretPhraseHandlerTest` |
| 20 | `role:admin`, смена роли действует сразу | `Feature/Http/Auth/RequireRoleTest` |
| 21 | `TouchLastActiveAt`: один `UPDATE` на два запроса | `Feature/Http/Auth/TouchLastActiveAtTest` |
| 22 | `PostgresSessionStore`: контрактный набор пакета, параллельная ротация | `Feature/Auth/PostgresSessionStoreTest` (`pgsql`) |
| — | `FOR SHARE` при входе: смена пароля ждёт вход, вход ждёт незакоммиченную смену пароля, HTTP-вход не проходит мимо незакоммиченной смены пароля | `Feature/Auth/LoginPasswordLockTest` (`pgsql`) |
| 23 | Совместимость с F01: язык пользователя, лимитер по `user:{id}`, `user_id` в логе | `Feature/Http/Auth/AuthenticatedRateLimitTest`, `AccessTokenTest`, `SessionsTest`, `Feature/Http/System/LocaleTest` |

Дополнительно:

- `Unit/Infrastructure/Auth/CacheLoginThrottleTest` — счётчик, блокировка на 5-й попытке, отклонение сверх
  лимита до записи блокировки, восстановление TTL, `clear`, раздельные области.
- `Unit/Infrastructure/Auth/UserSubjectTest` — допустимые и недопустимые `sub`, включая переполнение int.
- `Feature/Interfaces/Console/PruneAuthSessionsCommandTest` — границы 180 дней, каскад токенов, расписание.
- `Feature/Infrastructure/ServiceProviders/AuthServiceProviderTest` — HTTP без ключей падает при старте,
  консоль стартует.

Feature-тесты авторизации наследуют `AuthApiTestCase`: схема создаётся в тесте, токены настоящие через
`TokenIssuerContract`. На PostgreSQL каждый тест работает в своей схеме (`UsesIsolatedPostgresSchema`).

---

## 12. Критерии приёмки

- **Сделано.** Все эндпоинты раздела 8 работают по сценариям TZ 6.1.1 и 6.1.13.
- **Сделано.** Пароль, фраза, токены нигде не логируются — проверено прогоном auth-тестов с `LOG_CHANNEL=single`: в логах
  нет паролей, фраз, токенов и email.
- **Сделано.** Отозванная сессия перестаёт работать на следующем запросе, а не через 15 минут.
- **Сделано.** Тесты раздела 11 проходят на SQLite и на PostgreSQL (полный Feature-набор на PostgreSQL
  падает на старых тестах каталога и импорта, раздел 13).

---

## 13. Проверка

2026-12-23, после исправлений по ревью и перепроверки пароля при входе:

- Весь набор на SQLite (`php artisan test`): 1331 passed, 30 skipped (из них 3 — тесты `FOR SHARE`, которым нужен
  PostgreSQL).
- PostgreSQL, и на базе `filmhelper_test`, и на чистой базе: `tests/Feature/Auth tests/Feature/Http` — 148 passed;
  `--group=pgsql` — 29 passed. Полный Feature-набор на PostgreSQL падает на старых тестах каталога и импорта,
  которые создают таблицы в схеме `public`; к этой задаче это не относится.
- Pint — без замечаний.
- Гонка блокировки на настоящем Redis: 20 одновременных попыток на один логин, 50 раундов — лимит не превышен
  ни разу, максимум 5 прошедших (до исправления — 38 раундов из 50 с превышением, до 20 прошедших).
- Для каждого исправления по ревью тест проверен на падение при откате правки.

---

## 14. Открытые вопросы

1. **Минимальный возраст регистрации.** ТЗ его не задаёт. По умолчанию 0. Порог (например, 12 или 14 лет)
   задаётся `AUTH_MINIMUM_AGE`.
2. **Обязательность даты рождения.** ТЗ: «запрашивает возраст (альтернативно дату рождения)». Принято: дата рождения
   обязательна — без неё не работают возрастные ограничения (F08).
3. **Новая фраза после сброса.** Сейчас фраза остаётся прежней. Альтернатива — выдать новую фразу в ответе
   `complete`; тогда утечка старой фразы перестаёт быть опасной.
4. **Версия пакета.** `dev-first-stage` вместо `^1.0`: тег пакета не опубликован. Сменить после публикации.
5. **Запрос языка на каждый запрос.** Язык пользователя читается из `user_preferences` отдельным запросом. Варианты —
   загружать вместе с пользователем в `AuthenticateWithJwt` или кешировать по `user_id` со сбросом в F04.

---

## 15. Отличия от исходной спеки

| Место | Было в спеке | Сделано | Почему |
| --- | --- | --- | --- |
| 3 | `"filmhelper/jwt-auth": "^1.0"` | `dev-first-stage` | Тег пакета не опубликован (вопрос 4) |
| 3.1 | Проверка ключей при сборке `TokenService` | Проверка в `boot()` только для HTTP | Консоль и миграции должны работать без ключей |
| 4.4 | Ник ≥ 3 | Ник ≥ 5 | Решение по продукту |
| 4.3–4.5 | Политики в `Domain/Users/Services` | `Domain/Users/Policies` | Политики собраны в одной папке; `How_infrastructure_works` обновлён |
| 4.6 | `PasswordHasherContract` с VO | `CredentialHasherContract` со строками | Тот же хешер нужен паролю и фразе |
| 4.7 | Только русский словарь, 4–8 букв | Словари `ru` и `en` по языку запроса, русские слова 3–8 букв | Англоязычным пользователям нужна фраза на их языке |
| 4.7 | `bcrypt(фраза)` | `bcrypt(sha256_hex(фраза))` | Русская фраза длиннее 72 байт, bcrypt обрезал бы её |
| 4.9 | `RedisLoginThrottle`, ключ от `lowercase(login)`, неудача считается после проверки пароля | `CacheLoginThrottle`, нижний регистр только для email, попытка считается до проверки, сверх лимита — отказ | Ник чувствителен к регистру; учёт после проверки пропускал параллельные попытки |
| 4.2 | — | Логин с управляющими символами не ищется | NUL-байт обходил блокировку на PostgreSQL |
| 4.2 | Сессия выдаётся сразу после проверки пароля | Перед выдачей пароль перепроверяется по пользователю, прочитанному с `FOR SHARE`; добавлен `UserRepository::findByIdForShare` | Вход со старым паролем, начатый до сброса, иначе получал сессию, которую сброс уже не отзывал |
| 4.11 | `include_current` в query | Query или тело, включая JSON-булево | `false` в JSON-теле давал 422 |
| 4.11 | — | `POST /auth/revoke` | Выход с истёкшим access-токеном |
| 4.10, 7.4 | `UserLoggedOut` при logout и logout-all | При любом отзыве сессии, включая refresh недоступного пользователя и повтор refresh-токена | F17 должен удалить push-токены при любом отзыве |
| 4.12 | `GETDEL` | `get` + `forget`, засчитывается только при удалении ключа | Работает на любом кеш-хранилище, одноразовость сохраняется |
| 4.12 | Шаги без транзакции | Смена пароля, отзыв сессий и событие в одной транзакции | Сбой отзыва не должен оставлять новый пароль при живых сессиях |
| 5.1 | — | Колонка `auth_sessions.expires_at` | Её требует `Session` пакета F02 |
| 5.3 | `absolute_expires_at > now` | `expires_at > now` | `expires_at` не позже абсолютного срока и учитывает истёкший refresh |
| 5.4 | Хранить 30 дней | 180 дней = `new_device_window_days` | Иначе ложные уведомления о новом устройстве |
| 6.4 | `AuthenticatesRequests` | Список приоритетов middleware | Тот же порядок без лишнего интерфейса |
| 6.4 | `SetLocaleFromRequest` перенести в группы | Остался в `api`, `AuthenticateWithJwt` выбирает язык повторно | Язык для публичных маршрутов и ошибок 404/405 не меняется |
| 6.4 | Язык без лишнего запроса | Не сделано | Вопрос 5 |
| 7.1, 7.3 | `revokeAllSessions` в порте, массовый `UPDATE` | Отзыв по одной сессии с перечитыванием списка, метода в порте нет | Массовый `UPDATE` закрывал сессии, открытые во время отзыва, без `UserLoggedOut` |
| 9 | Ошибки только в `AuthExceptionMapping` | Плюс `UserExceptionMapping` | Ошибки пользователя нужны не только авторизации |
| 11 | Unit-тесты №5 и №8 | Проверены feature-тестами | Транзакция и событие нового устройства проверяются с настоящей БД |
