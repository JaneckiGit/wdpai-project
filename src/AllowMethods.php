<?php

declare(strict_types=1);

namespace App;

use Attribute;

/*
Security Bingo A2 (Laboratorium 12): adnotacja nad akcją kontrolera mówi, którymi metodami HTTP wolno ją wywołać,
np. #[AllowMethods(['GET', 'POST'])]. Routing czyta ją przez Reflection przed utworzeniem kontrolera, a na inną
metodę odpowiada 405 z nagłówkiem Allow, nawet gdyby tabela tras w index.php przypadkiem ją dopuściła.
*/
#[Attribute(Attribute::TARGET_METHOD)]
final class AllowMethods
{
    /** @param list<string> $methods */
    public function __construct(public readonly array $methods)
    {
    }
}
