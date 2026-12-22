<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Server-side validation. Rules are pipe-separated strings; every user-facing
 * form and JSON payload validates against an explicit rule set before use.
 */
class Validator
{
    public array $errors = [];
    public array $data;

    private const MESSAGES = [
        'required' => 'This field is required.',
        'email'    => 'Enter a valid email address.',
        'max'      => 'Must be no longer than :max characters.',
        'min'      => 'Must be at least :min characters.',
        'in'       => 'Choose one of the allowed values.',
        'hex'      => 'Enter a valid hex color such as #1a2b3c.',
        'alpha'    => 'Use letters, numbers, spaces and basic punctuation only.',
        'same'     => 'The two values do not match.',
        'int'      => 'Enter a whole number.',
        'bool'     => 'Invalid choice.',
        'url'      => 'Enter a valid URL.',
    ];

    public function __construct(array $data, array $rules)
    {
        $this->data = $data;
        $this->validate($rules);
    }

    public static function make(array $data, array $rules): self
    {
        return new self($data, $rules);
    }

    public function passes(): bool
    {
        return $this->errors === [];
    }

    public function fails(): bool
    {
        return !$this->passes();
    }

    public function errors(): array
    {
        return $this->errors;
    }

    public function validated(): array
    {
        return $this->data;
    }

    private function validate(array $rules): void
    {
        foreach ($rules as $field => $ruleSet) {
            foreach (explode('|', (string)$ruleSet) as $rule) {
                [$name, $arg] = array_pad(explode(':', $rule, 2), 2, null);
                $value = $this->data[$field] ?? null;
                $this->apply($name, $arg, $field, $value);
            }
        }
    }

    private function apply(string $name, ?string $arg, string $field, $value): void
    {
        $isEmpty = $value === null || $value === '' || (is_array($value) && $value === []);
        if ($name === 'required' && $isEmpty) {
            $this->add($field, self::MESSAGES['required']);
            return;
        }
        if ($isEmpty || $name === 'required') {
            return;
        }
        switch ($name) {
            case 'email':
                if (!filter_var(is_string($value) ? $value : '', FILTER_VALIDATE_EMAIL)) {
                    $this->add($field, self::MESSAGES['email']);
                }
                break;
            case 'max':
                if (is_string($value) && mb_strlen($value) > (int)$arg) {
                    $this->add($field, str_replace(':max', (string)$arg, self::MESSAGES['max']));
                }
                break;
            case 'min':
                if (is_string($value) && mb_strlen($value) < (int)$arg) {
                    $this->add($field, str_replace(':min', (string)$arg, self::MESSAGES['min']));
                }
                break;
            case 'in':
                $allowed = explode(',', (string)$arg);
                if (!in_array((string)$value, $allowed, true)) {
                    $this->add($field, self::MESSAGES['in']);
                }
                break;
            case 'hex':
                if (!Security::hexColor((string)$value)) {
                    $this->add($field, self::MESSAGES['hex']);
                }
                break;
            case 'alpha':
                if (!preg_match("/^[\p{L}0-9 _&'.,!?-]+$/u", (string)$value)) {
                    $this->add($field, self::MESSAGES['alpha']);
                }
                break;
            case 'same':
                if (($this->data[$arg] ?? null) !== $value) {
                    $this->add($field, self::MESSAGES['same']);
                }
                break;
            case 'int':
                if (!ctype_digit((string)$value)) {
                    $this->add($field, self::MESSAGES['int']);
                }
                break;
            case 'bool':
                if (!in_array($value, [0, 1, '0', '1', true, false], true)) {
                    $this->add($field, self::MESSAGES['bool']);
                }
                break;
            case 'url':
                if (!filter_var((string)$value, FILTER_VALIDATE_URL)) {
                    $this->add($field, self::MESSAGES['url']);
                }
                break;
        }
    }

    private function add(string $field, string $message): void
    {
        $this->errors[$field][] = $message;
    }
}
