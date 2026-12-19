<?php

namespace App\Exceptions;

use Illuminate\Http\Request;
use RuntimeException;

/** Le produit ne répond pas (arrêté, mauvaise adresse, mauvais jeton…). */
class ProductUnavailable extends RuntimeException
{
    public function __construct(public string $product, string $message)
    {
        parent::__construct($message);
    }

    public function render(Request $request)
    {
        $text = "{$this->product} : {$this->getMessage()}";

        return $request->isMethod('GET')
            ? response()->view('errors.product', ['message' => $text], 502)
            : back()->withInput()->with('error', $text);
    }
}
