<?php

namespace App\Support;

use Illuminate\Support\HtmlString;

/** Existing views use this small adapter while HTML generation is maintained by Spatie. */
class Form
{
    public static function __callStatic($method, $arguments)
    {
        if (!in_array($method, ['text', 'email', 'hidden', 'date', 'time', 'number'], true)) {
            throw new \BadMethodCallException('Unsupported form field: '.$method);
        }
        [$name, $value, $attributes] = array_pad($arguments, 3, null);
        return html()->input($method, $name, $value)->attributes($attributes ?? []);
    }

    public static function textarea($name, $value = null, array $attributes = [])
    {
        return html()->textarea($name, $value)->attributes($attributes);
    }

    public static function select($name, $options = [], $selected = null, array $attributes = [])
    {
        $placeholder = $attributes['placeholder'] ?? null;
        unset($attributes['placeholder']);
        $element = html()->select($name, $options, $selected)->attributes($attributes);
        return $placeholder !== null ? $element->placeholder($placeholder) : $element;
    }

    public static function open(array $options = [])
    {
        $method = $options['method'] ?? 'POST';
        $action = isset($options['route']) ? route($options['route']) : url($options['url'] ?? request()->path());
        unset($options['method'], $options['route'], $options['url']);
        return html()->form($method, $action)->attributes($options)->open();
    }

    public static function close(): HtmlString
    {
        return new HtmlString('</form>');
    }
}
