<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Application exceptions carry an HTTP status, optional field errors and an
 * optional redirect target so the error layer can render UI or JSON uniformly.
 */
class AppException extends \Exception
{
    public int $httpStatus;
    public ?array $errors;
    public ?string $redirectTo;

    public function __construct(string $message = '', int $status = 400, ?array $errors = null, ?string $redirectTo = null)
    {
        parent::__construct($message);
        $this->httpStatus = $status;
        $this->errors = $errors;
        $this->redirectTo = $redirectTo;
    }
}

class ValidationException extends AppException
{
    public function __construct(string $message = 'Please correct the highlighted fields.', ?array $errors = null)
    {
        parent::__construct($message, 422, $errors);
    }
}

class PermissionException extends AppException
{
    public function __construct(string $message = 'You do not have permission to do that.', ?string $redirectTo = null)
    {
        parent::__construct($message, 403, null, $redirectTo);
    }
}

class LoginRequiredException extends AppException
{
    public function __construct(?string $redirectTo = null)
    {
        parent::__construct('Please sign in to continue.', 401, null, $redirectTo ?? '/auth/login');
    }
}

class NotFoundException extends AppException
{
    public function __construct(string $message = 'The requested page was not found.')
    {
        parent::__construct($message, 404);
    }
}

class QuotaException extends AppException
{
    public ?array $context;

    public function __construct(string $message = 'You have reached your current plan limit.', int $status = 402, ?array $context = null)
    {
        parent::__construct($message, $status);
        $this->context = $context;
    }
}

class RateLimitException extends AppException
{
    public function __construct(string $message = 'Too many attempts. Please wait a moment and try again.')
    {
        parent::__construct($message, 429);
    }
}

class CsrfException extends AppException
{
    public function __construct()
    {
        parent::__construct('Your session expired or the form could not be verified. Please reload and try again.', 419);
    }
}

class InstallException extends AppException
{
    public function __construct(string $message = 'Application is not installed or the database is unavailable.')
    {
        parent::__construct($message, 503);
    }
}
