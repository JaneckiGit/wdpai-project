<?php

declare(strict_types=1);

namespace App;

use App\Controller\AppController;
use Closure;
use ReflectionMethod;

final class Routing
{
    private array $routes = [];

    /** @var array<class-string, Closure(): AppController> kontrolery, które dostają zależności z public/index.php */
    private array $controllerFactories = [];

    /** @var list<string> metody, którymi można wywołać znaleziony adres, gdy metoda żądania do niego nie pasuje */
    private array $allowedMethods = [];

    public function get(string $path, string $controller, string $action): void
    {
        $this->add('GET', $path, $controller, $action);
    }

    public function post(string $path, string $controller, string $action): void
    {
        $this->add('POST', $path, $controller, $action);
    }

    public function patch(string $path, string $controller, string $action): void
    {
        $this->add('PATCH', $path, $controller, $action);
    }

    public function delete(string $path, string $controller, string $action): void
    {
        $this->add('DELETE', $path, $controller, $action);
    }

    /* Laboratorium 13: zależności kontrolera (np. MailService) tworzy brzeg aplikacji – public/index.php – i przekazuje
       je przez tę funkcję. Router wywołuje ją dopiero dla pasującej trasy, więc inne strony nie tworzą tych obiektów.
       Kontroler bez fabryki router tworzy jak dotąd przez new. */
    public function controllerFactory(string $controller, Closure $factory): void
    {
        $this->controllerFactories[$controller] = $factory;
    }

    private function add(
        string $method,
        string $path,
        string $controller,
        string $action,
    ): void {
        $this->routes[] = [
            'method' => $method,
            'pattern' => $this->createPattern($path),
            'controller' => $controller,
            'action' => $action,
        ];
    }

	/* 
	Funkcja dzieli ścieżkę na fragmenty. Zwykłe fragmenty pozostawia bez zmian, 
	a fragment zapisany w klamrach, na przykład {id}, zamienia na nazwany 
	parametr przyjmujący cyfry. Następnie ponownie składa ścieżkę w wyrażenie regularne.
	*/
    private function createPattern(string $path): string
    {
        $parts = explode('/', $path);

        foreach ($parts as &$part) {
            if (str_starts_with($part, '{') && str_ends_with($part, '}')) {
                $parameterName = trim($part, '{}');
                $part = '(?P<' . $parameterName . '>\d+)';
                continue;
            }

            $part = preg_quote($part, '~');
        }
        unset($part);

        return '~^' . implode('/', $parts) . '$~';
    }

    public function dispatch(string $method, string $uri): bool
    {
        $path = parse_url($uri, PHP_URL_PATH) ?: '/';
        $this->allowedMethods = [];

        foreach ($this->routes as $route) {
            if (!preg_match($route['pattern'], $path, $matches)) {
                continue;
            }

            // Adres istnieje, ale dla innej metody: index.php odpowie 405 z listą dozwolonych metod zamiast 404.
            if ($route['method'] !== $method) {
                $this->allowedMethods[] = $route['method'];
                continue;
            }

            // Adnotacja #[AllowMethods] jest sprawdzana przed utworzeniem kontrolera, który otwiera połączenie z bazą.
            $declaredMethods = $this->declaredMethods($route['controller'], $route['action']);

            if ($declaredMethods !== null && !in_array($method, $declaredMethods, true)) {
                $this->allowedMethods = $declaredMethods;

                return false;
            }

            $parameters = array_filter(
                $matches,
                static fn (int|string $key): bool => is_string($key),
                ARRAY_FILTER_USE_KEY,
            );

            $parameters = array_map(
                static fn (string $value): int|string =>
                    ctype_digit($value) ? (int) $value : $value,
                $parameters,
            );

            $controllerClass = $route['controller'];
            $controller = isset($this->controllerFactories[$controllerClass])
                ? ($this->controllerFactories[$controllerClass])()
                : new $controllerClass();

            if (!$controller instanceof AppController) {
                throw new \RuntimeException('Invalid controller');
            }

            $controller->{$route['action']}(...$parameters);

            return true;
        }

        return false;
    }

    /** @return list<string> metody dozwolone dla adresu z ostatniego dispatch(); pusta lista – adresu nie ma (404) */
    public function allowedMethods(): array
    {
        return array_values(array_unique($this->allowedMethods));
    }

    /** @return list<string>|null metody z adnotacji #[AllowMethods] nad akcją albo null, gdy akcja jej nie ma */
    private function declaredMethods(string $controllerClass, string $action): ?array
    {
        $attributes = (new ReflectionMethod($controllerClass, $action))->getAttributes(AllowMethods::class);

        return $attributes === [] ? null : $attributes[0]->newInstance()->methods;
    }
}
