<?php
/**
 * Base controller. Provides view rendering, redirect, JSON and validation
 * helpers shared by all controllers.
 */

declare(strict_types=1);

namespace App\Core;

abstract class Controller
{
    protected Request $request;

    public function __construct(Request $request)
    {
        $this->request = $request;
    }

    protected function view(string $view, array $data = [], ?string $layout = 'layouts/app'): string
    {
        return View::render($view, $data, $layout);
    }

    protected function adminView(string $view, array $data = []): string
    {
        return View::render($view, $data, 'admin/layouts/app');
    }

    protected function redirect(string $url): never
    {
        Response::redirect(base_url($url));
    }

    protected function back(): never
    {
        $ref = $this->request->header('Referer') ?? base_url('/');
        Response::redirect($ref);
    }

    protected function json(mixed $data, int $status = 200): never
    {
        Response::json($data, $status);
    }

    /**
     * Very small validation helper.
     * @param array<string,string> $rules  field => "required|email|min:3|max:255|numeric"
     * @return array<string,string> list of field => error (empty if valid)
     */
    protected function validate(array $data, array $rules): array
    {
        $errors = [];
        foreach ($rules as $field => $ruleStr) {
            $value = $data[$field] ?? null;
            foreach (explode('|', $ruleStr) as $rule) {
                [$name, $param] = array_pad(explode(':', $rule, 2), 2, null);
                switch ($name) {
                    case 'required':
                        if ($value === null || $value === '' || (is_array($value) && count($value) === 0)) {
                            $errors[$field] = ucfirst($field) . ' is required.';
                        }
                        break;
                    case 'email':
                        if ($value && !Security::isEmail((string) $value)) {
                            $errors[$field] = 'Enter a valid email address.';
                        }
                        break;
                    case 'numeric':
                        if ($value !== null && $value !== '' && !is_numeric($value)) {
                            $errors[$field] = ucfirst($field) . ' must be a number.';
                        }
                        break;
                    case 'min':
                        if ($value !== null && mb_strlen((string) $value) < (int) $param) {
                            $errors[$field] = ucfirst($field) . " must be at least {$param} characters.";
                        }
                        break;
                    case 'max':
                        if ($value !== null && mb_strlen((string) $value) > (int) $param) {
                            $errors[$field] = ucfirst($field) . " must not exceed {$param} characters.";
                        }
                        break;
                }
                if (isset($errors[$field])) {
                    break;
                }
            }
        }
        return $errors;
    }
}
