<?php
namespace App\Core;

/**
 * Input Validator
 */
class Validator
{
    private array $errors = [];
    private array $data;

    public function __construct(array $data)
    {
        $this->data = $data;
    }

    public static function make(array $data): self
    {
        return new self($data);
    }

    /**
     * Check if a label looks like a full sentence/custom error message.
     */
    private function isFullMessage(string $label): bool
    {
        return count(explode(' ', $label)) > 2 || 
               stripos($label, 'is ') !== false || 
               stripos($label, 'must ') !== false || 
               stripos($label, 'invalid') !== false ||
               stripos($label, 'cannot') !== false ||
               stripos($label, 'should') !== false;
    }

    public function required(string $field, string $label = ''): self
    {
        $label = $label ?: ucfirst(str_replace('_', ' ', $field));
        if (!isset($this->data[$field]) || trim($this->data[$field]) === '') {
            if ($this->isFullMessage($label)) {
                $this->errors[$field] = $label;
            } else {
                $this->errors[$field] = "{$label} is required.";
            }
        }
        return $this;
    }

    public function email(string $field, string $label = ''): self
    {
        $label = $label ?: ucfirst(str_replace('_', ' ', $field));
        if (isset($this->data[$field]) && $this->data[$field] !== '' && !filter_var($this->data[$field], FILTER_VALIDATE_EMAIL)) {
            if ($this->isFullMessage($label)) {
                $this->errors[$field] = $label;
            } else {
                $this->errors[$field] = "{$label} must be a valid email address.";
            }
        }
        return $this;
    }

    public function mobile(string $field, string $label = ''): self
    {
        $label = $label ?: ucfirst(str_replace('_', ' ', $field));
        if (isset($this->data[$field]) && $this->data[$field] !== '') {
            if (!preg_match('/^[6-9]\d{9}$/', $this->data[$field])) {
                if ($this->isFullMessage($label)) {
                    $this->errors[$field] = $label;
                } else {
                    $this->errors[$field] = "{$label} must be a valid 10-digit Indian mobile number.";
                }
            }
        }
        return $this;
    }

    public function minLength(string $field, int $min, string $label = ''): self
    {
        $label = $label ?: ucfirst(str_replace('_', ' ', $field));
        if (isset($this->data[$field]) && strlen($this->data[$field]) < $min) {
            if ($this->isFullMessage($label)) {
                $this->errors[$field] = $label;
            } else {
                $this->errors[$field] = "{$label} must be at least {$min} characters.";
            }
        }
        return $this;
    }

    public function maxLength(string $field, int $max, string $label = ''): self
    {
        $label = $label ?: ucfirst(str_replace('_', ' ', $field));
        if (isset($this->data[$field]) && strlen($this->data[$field]) > $max) {
            if ($this->isFullMessage($label)) {
                $this->errors[$field] = $label;
            } else {
                $this->errors[$field] = "{$label} cannot exceed {$max} characters.";
            }
        }
        return $this;
    }

    public function numeric(string $field, string $label = ''): self
    {
        $label = $label ?: ucfirst(str_replace('_', ' ', $field));
        if (isset($this->data[$field]) && $this->data[$field] !== '' && !is_numeric($this->data[$field])) {
            if ($this->isFullMessage($label)) {
                $this->errors[$field] = $label;
            } else {
                $this->errors[$field] = "{$label} must be a number.";
            }
        }
        return $this;
    }

    public function min(string $field, float $min, string $label = ''): self
    {
        if (!isset($this->data[$field]) || $this->data[$field] === '') {
            return $this;
        }

        $value = $this->data[$field];
        if (is_numeric($value)) {
            if ((float)$value < $min) {
                if ($this->isFullMessage($label)) {
                    $this->errors[$field] = $label;
                } else {
                    $label = $label ?: ucfirst(str_replace('_', ' ', $field));
                    $this->errors[$field] = "{$label} must be at least {$min}.";
                }
            }
        } else {
            // It's a string, so validate its length
            if (mb_strlen($value) < $min) {
                if ($this->isFullMessage($label)) {
                    $this->errors[$field] = $label;
                } else {
                    $label = $label ?: ucfirst(str_replace('_', ' ', $field));
                    $this->errors[$field] = "{$label} must be at least {$min} characters.";
                }
            }
        }
        return $this;
    }

    public function max(string $field, float $max, string $label = ''): self
    {
        if (!isset($this->data[$field]) || $this->data[$field] === '') {
            return $this;
        }

        $value = $this->data[$field];
        if (is_numeric($value)) {
            if ((float)$value > $max) {
                if ($this->isFullMessage($label)) {
                    $this->errors[$field] = $label;
                } else {
                    $label = $label ?: ucfirst(str_replace('_', ' ', $field));
                    $this->errors[$field] = "{$label} cannot exceed {$max}.";
                }
            }
        } else {
            // It's a string, so validate its length
            if (mb_strlen($value) > $max) {
                if ($this->isFullMessage($label)) {
                    $this->errors[$field] = $label;
                } else {
                    $label = $label ?: ucfirst(str_replace('_', ' ', $field));
                    $this->errors[$field] = "{$label} cannot exceed {$max} characters.";
                }
            }
        }
        return $this;
    }

    public function date(string $field, string $label = ''): self
    {
        $label = $label ?: ucfirst(str_replace('_', ' ', $field));
        if (isset($this->data[$field]) && $this->data[$field] !== '') {
            $d = \DateTime::createFromFormat('Y-m-d', $this->data[$field]);
            if (!$d || $d->format('Y-m-d') !== $this->data[$field]) {
                if ($this->isFullMessage($label)) {
                    $this->errors[$field] = $label;
                } else {
                    $this->errors[$field] = "{$label} must be a valid date (YYYY-MM-DD).";
                }
            }
        }
        return $this;
    }

    public function in(string $field, array $allowed, string $label = ''): self
    {
        $label = $label ?: ucfirst(str_replace('_', ' ', $field));
        if (isset($this->data[$field]) && $this->data[$field] !== '' && !in_array($this->data[$field], $allowed)) {
            if ($this->isFullMessage($label)) {
                $this->errors[$field] = $label;
            } else {
                $this->errors[$field] = "{$label} must be one of: " . implode(', ', $allowed);
            }
        }
        return $this;
    }

    public function pincode(string $field, string $label = ''): self
    {
        $label = $label ?: 'Pincode';
        if (isset($this->data[$field]) && $this->data[$field] !== '') {
            if (!preg_match('/^\d{6}$/', $this->data[$field])) {
                if ($this->isFullMessage($label)) {
                    $this->errors[$field] = $label;
                } else {
                    $this->errors[$field] = "{$label} must be exactly 6 digits.";
                }
            }
        }
        return $this;
    }

    public function alphaNum(string $field, string $label = ''): self
    {
        $label = $label ?: ucfirst(str_replace('_', ' ', $field));
        if (isset($this->data[$field]) && $this->data[$field] !== '') {
            if (!preg_match('/^[a-zA-Z0-9]+$/', $this->data[$field])) {
                if ($this->isFullMessage($label)) {
                    $this->errors[$field] = $label;
                } else {
                    $this->errors[$field] = "{$label} must contain only letters and numbers.";
                }
            }
        }
        return $this;
    }

    public function regex(string $field, string $pattern, string $message): self
    {
        if (isset($this->data[$field]) && $this->data[$field] !== '') {
            if (!preg_match($pattern, $this->data[$field])) {
                $this->errors[$field] = $message;
            }
        }
        return $this;
    }

    public function url(string $field, string $message): self
    {
        if (isset($this->data[$field]) && $this->data[$field] !== '') {
            if (!filter_var($this->data[$field], FILTER_VALIDATE_URL)) {
                $this->errors[$field] = $message;
            }
        }
        return $this;
    }

    public function integer(string $field, string $message): self
    {
        if (isset($this->data[$field]) && $this->data[$field] !== '') {
            // Check if it represents an integer (including string representations of ints)
            if (filter_var($this->data[$field], FILTER_VALIDATE_INT) === false) {
                $this->errors[$field] = $message;
            }
        }
        return $this;
    }

    public function addError(string $field, string $message): self
    {
        $this->errors[$field] = $message;
        return $this;
    }

    /**
     * Check if validation passed
     */
    public function passes(): bool
    {
        return empty($this->errors);
    }

    public function isValid(): bool
    {
        return $this->passes();
    }

    public function fails(): bool
    {
        return !$this->passes();
    }

    public function errors(): array
    {
        return $this->errors;
    }

    public function getErrors(): array
    {
        return $this->errors();
    }

    public function firstError(): string
    {
        return reset($this->errors) ?: '';
    }
}
