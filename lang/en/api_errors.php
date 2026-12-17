<?php

return [
    'auth_token_missing' => 'Authentication is required.',
    'auth_token_invalid' => 'The token is invalid.',
    'auth_token_expired' => 'The token has expired.',
    'auth_session_revoked' => 'The session has ended, sign in again.',
    'auth_refresh_token_invalid' => 'The refresh token is invalid.',
    'auth_refresh_token_already_rotated' => 'The tokens were already refreshed, use the latest pair.',
    'auth_refresh_token_reused' => 'The session was ended for security reasons, sign in again.',
    'auth_invalid_credentials' => 'Invalid login or password.',
    'auth_login_locked' => 'Sign-in is temporarily locked. Try again in :retry_after_seconds s.',
    'auth_account_blocked' => 'The account is blocked.',
    'auth_email_taken' => 'This email is already taken.',
    'auth_nickname_taken' => 'This nickname is already taken.',
    'auth_invalid_secret_phrase' => 'Invalid login or secret phrase.',
    'auth_password_reset_locked' => 'Password reset is temporarily locked. Try again in :retry_after_seconds s.',
    'auth_invalid_reset_token' => 'The password reset token is invalid or expired.',
];
